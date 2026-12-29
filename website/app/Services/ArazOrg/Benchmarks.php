<?php

namespace App\Services\ArazOrg;

use App\Services\Ai\{AiModelRegistry, OpenRouterCatalog};
use Illuminate\Support\Facades\{Cache, Http};

/**
 * https://openrouter.ai/docs/cookbook/administration/data-api#benchmarks
 * Source: Artificial Analysis (artificialanalysis.ai) via OpenRouter (openrouter.ai/rankings).
 * Design Arena scores: UI component win rate, models arena, via OpenRouter.
 * Feed content can supply observations only, never endpoints, models to enable, or prompts.
 */
final class Benchmarks
{
    private const PREFIX = 'araz:org:bench:v1:';
    private const FEEDS = [
        'artificial-analysis' => [],
        'design-arena' => ['arena'=>'models', 'category'=>'uicomponent'],
    ];
    private const WEIGHTS = [
        'renewals' => ['strategy_and_ops'=>4, 'decision'=>3, 'intelligence'=>3],
        'seo'      => ['multilingual'=>4, 'strategy_and_ops'=>3, 'intelligence'=>3],
        'support'  => ['multilingual'=>5, 'decision'=>2, 'intelligence'=>3],
        'finance'  => ['finance_and_accounting'=>5, 'legal'=>2, 'intelligence'=>3],
        'infra'    => ['engineering'=>4, 'cyber'=>3, 'intelligence'=>3],
        'social'   => ['multilingual'=>4, 'strategy_and_ops'=>4, 'intelligence'=>2],
        'media'    => ['design'=>5, 'multilingual'=>3, 'intelligence'=>2],
        'product'  => ['coding_agent'=>4, 'engineering'=>2, 'design'=>2, 'intelligence'=>2],
        'araz'     => ['decision'=>4, 'strategy_and_ops'=>3, 'intelligence'=>3],
    ];

    public function refresh(): array
    {
        $p = app(AiModelRegistry::class)->provider('openrouter');
        $key = $p?->enabled && !$p->isPaused() ? $p->apiKey() : null;
        $status = [];
        foreach (self::FEEDS as $feed=>$extra) {
            $status[$feed] = 'unavailable';
            if (blank($key)) continue;
            try {
                $reply = Http::acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(12)
                    ->withToken($key)->get(OpenRouterCatalog::BASE_URL.'/benchmarks',
                        ['source'=>$feed, 'max_results'=>100] + $extra);
                if (!$reply->ok() || strlen($reply->body()) > 2_000_000) continue;
                $next = self::parse($feed, $reply->json(), time());
                $cache = self::PREFIX.$feed;
                if (!$next || $next['time'] < (Cache::get($cache)['time'] ?? 0)) continue;
                if (Cache::put($cache, $next, 7*86400)) $status[$feed] = 'updated';
            } catch (\Throwable) {
                // Preserve the last unexpired observation. No headers or response dumps in diagnostics.
            }
        }

        return $status;
    }

    private static function fresh(int $at, int $now): bool
    {
        return $at >= $now - 7*86400 && $at <= $now + 300;
    }

    public static function parse(string $feed, array $response, int $now): ?array
    {
        $asOf = $response['meta']['as_of'] ?? null;
        $rows = $response['data'] ?? null;
        if (!isset(self::FEEDS[$feed]) || ($response['meta']['source'] ?? null) !== $feed
            || !is_string($asOf) || !preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:\d\d)$/D', $asOf)
            || !($at = strtotime($asOf)) || !self::fresh($at, $now)
            || !is_array($rows) || !array_is_list($rows) || count($rows) > 100) return null;
        $fields = array_merge(...array_values(self::WEIGHTS));
        unset($fields['design']);
        $observations = [];
        foreach ($rows as $item) {
            $id = $item['model_permaslug'] ?? null;
            if (($item['source'] ?? null) !== $feed || !is_string($id)
                || !preg_match('~^[a-zA-Z0-9._-]+/[a-zA-Z0-9_.-]+$~D', $id)) continue;
            if ($feed === 'design-arena') {
                if (($item['arena'] ?? null) !== 'models' || ($item['category'] ?? null) !== 'uicomponent') continue;
                $columns = ['design'=>'win_rate'];
            } else {
                $columns = [];
                foreach ($fields as $field=>$_) $columns[$field] = $field.'_index';
            }
            $id = strtolower($id);
            if (isset($observations[$id])) return null; // No ambiguous cross-configuration join.
            foreach ($columns as $field=>$column) {
                $v = $item[$column] ?? null;
                if ((is_float($v) || is_int($v)) && $v >= 0 && $v <= 100) {
                    $observations[$id][$field] = (float) $v;
                }
            }
        }

        return $observations ? ['time'=>$at, 'rows'=>$observations] : null;
    }

    public function snapshot(): array
    {
        $data = [];
        foreach (self::FEEDS as $key=>$_) {
            $entry = Cache::get(self::PREFIX.$key);
            if (is_array($entry) && self::fresh((int) ($entry['time'] ?? 0), time())) {
                $data[$key] = $entry;
            }
        }

        return $data;
    }

    /** 0–10 selection index. External observations weigh ten reviews, declining as evidence accrues. */
    public static function score(string $role, string $id, array $snapshot, array $reviews): array
    {
        $sum = $weight = $dimensions = 0;
        $sources = [];
        foreach (self::WEIGHTS[$role] ?? [] as $field=>$w) {
            $design = $field === 'design';
            $feed = $snapshot[$design ? 'design-arena' : 'artificial-analysis'] ?? [];
            $v = $feed['rows'][strtolower($id)][$field] ?? null;
            if ($v === null) continue;
            $dimensions++;
            $sum += $w*$v;
            $weight += $w;
            $sources[$design ? 'Design Arena' : 'Artificial Analysis'] = $feed['time'];
        }
        // Never promote a model solely on one narrowly measured dimension.
        if ($weight < 5 || $dimensions < 2) $sources = [];
        $score = $sources ? $sum/(10*$weight) : null;
        $asOf = $sources ? gmdate('c', min($sources)) : null;
        $label = $sources ? implode(' + ', array_keys($sources)).' · OpenRouter' : '';
        $count = $reviews['count'] ?? 0;
        $mean = $reviews['mean'] ?? null;
        if (is_int($count) && $count > 0 && (is_float($mean) || is_int($mean)) && $mean >= 0 && $mean <= 10) {
            $score = $score === null ? (float) $mean : ($score*10 + $mean*$count)/(10+$count);
            $label = ($label ? $label.' + ' : '').'ServerNet';
        }

        return ['source'=>$label ?: 'پیش‌فرض آراز', 'as_of'=>$asOf, 'score'=>$score === null ? null : round($score, 3)];
    }
}
