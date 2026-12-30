<?php

namespace App\Console\Commands;

use App\Services\Bale\Admin\HermesMiniAppStore;
use App\Services\Hermes\HermesConversationMemory;
use App\Services\Hermes\HermesKnowledge;
use App\Services\Hermes\HermesOperations;
use App\Services\Hermes\HermesOperationsStore;
use App\Services\Hermes\HermesRepositoryKnowledge;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use App\Support\ErrorTracker;

final class HermesKnowledgeRefresh extends Command
{
    protected $signature = 'hermes:knowledge-refresh';
    protected $description = 'Refresh owner knowledge from recorded operations and selected official feeds';

    public function handle(HermesOperations $operations, HermesOperationsStore $store, HermesMiniAppStore $chat): int
    {
        $stage = 'preconditions'; $lock = null; $locked = false;
        try {
            if (! $operations->enabled() || ! ($owner = $operations->owner())) { $this->line('disabled'); return self::SUCCESS; }
            $stage = 'lock';
            $lock = Cache::lock('hermes:knowledge-refresh', 600);
            if (! $lock->get()) { $this->line('busy'); return self::SUCCESS; }
            $locked = true;
            $stage = 'owner_memory';
            // Retained owner statements only; customer messages and assistant guesses are not owner facts.
            $chat->transact($owner, static function (array &$state): void { HermesConversationMemory::observe($state); });
            $now = time();
            $stage = 'internal_knowledge';
            $store->change($owner, static function (array &$state) use ($now): void {
                $knowledge = $state['knowledge'] ?? [];
                HermesKnowledge::observe($knowledge, $state, $now);
                $state['knowledge'] = $knowledge;
            });
            $stage = 'knowledge_read';
            $knowledge = $store->read($owner)['knowledge'];
            $summary = ['internal_updated' => true, 'feeds_ok' => 0, 'feeds_unavailable' => 0, 'feeds_skipped' => 0, 'source_results' => []];
            // Reuse this hourly scheduler and lock. Only public fixed-source Git
            // reads; no credentials, redirects or operational commands.
            if (HermesRepositoryKnowledge::due($knowledge, $now)) {
                $stage = 'repository_fetch'; $parsed = null; $repositoryFailure = null; $repositoryPhase = 'fetch';
                try {
                    $branchBody = self::repositoryBody(HermesRepositoryKnowledge::BRANCH_URL, 65536);
                    $repositoryPhase = 'parse'; $sha = HermesRepositoryKnowledge::commit($branchBody);
                    $repositoryPhase = 'fetch';
                    $body = self::repositoryBody(HermesRepositoryKnowledge::RAW_PREFIX.$sha.'/'.HermesRepositoryKnowledge::INDEX, HermesRepositoryKnowledge::MAX_BYTES);
                    $repositoryPhase = 'parse';
                    $parsed = HermesRepositoryKnowledge::parse($body, $sha, $now);
                } catch (\Throwable) {
                    $repositoryFailure = $repositoryPhase === 'parse' ? 'invalid_source' : 'connection_error';
                }
                $stage = 'repository_record';
                $knowledge = $store->change($owner, static function (array &$state) use ($parsed, $now, $repositoryFailure): array {
                    HermesRepositoryKnowledge::record($state['knowledge'], $parsed, $now, $repositoryFailure);
                    return $state['knowledge'];
                });
                if (($knowledge['repository_source']['status'] ?? '') !== 'ok') {
                    ErrorTracker::noteOnce('hermes_knowledge', 'Repository knowledge refresh unavailable; previous references retained', 21600,
                        ['source' => 'public_develop_project_index', 'reason' => $knowledge['repository_source']['failure'] ?? 'unknown']);
                }
            }
            $summary['repository_source'] = HermesRepositoryKnowledge::context($knowledge, $now);
            foreach (HermesKnowledge::SOURCES as $key => $source) {
                if (! HermesKnowledge::due($knowledge, $key, $now)) {
                    $summary['feeds_skipped']++;
                    $summary['source_results'][$key] = ['status' => $knowledge['sources'][$key]['status'] ?? 'not_checked',
                        'skipped' => true, 'next_attempt_at' => $knowledge['sources'][$key]['next_attempt_at'] ?? null];
                    continue;
                }
                $previousSource = $knowledge['sources'][$key] ?? [];
                $items = null; $stream = null; $failure = null; $httpStatus = null; $phase = 'fetch';
                $stage = 'official_feed';
                try {
                    // Fixed HTTPS destinations only. No redirects, article fetching, cookies or credentials.
                    $response = Http::withHeaders(['User-Agent' => 'ServerNet-Hermes-Knowledge/1.0',
                        'Accept' => 'application/atom+xml, application/rss+xml, application/xml, text/xml'])
                        ->connectTimeout(5)->timeout(15)->withOptions(['allow_redirects' => false, 'stream' => true])->get($source['url']);
                    $httpStatus = $response->status();
                    if (! $response->successful()) { throw new \RuntimeException('Feed HTTP unavailable'); }
                    $phase = 'read';
                    $stream = $response->toPsrResponse()->getBody();
                    $body = '';
                    while (! $stream->eof() && strlen($body) <= 1048576) {
                        $chunk = $stream->read(min(65536, 1048577 - strlen($body)));
                        if ($chunk === '' && ! $stream->eof()) { throw new \RuntimeException('Incomplete feed'); }
                        $body .= $chunk;
                    }
                    $phase = 'parse';
                    $items = HermesKnowledge::parse($key, $body, $now);
                } catch (\Throwable $error) {
                    $reason = $httpStatus !== null && ($httpStatus < 200 || $httpStatus >= 300) ? 'http_error'
                        : ($phase === 'parse' ? 'invalid_feed' : ($phase === 'read' ? 'read_error' : 'connection_error'));
                    $failure = ['reason' => $reason, 'http_status' => $httpStatus, 'exception_class' => $error::class];
                    // Never publish the exception message, response body or URL arguments.
                }
                finally { if ($stream) { $stream->close(); } }
                // Keep the original incident and try a fixed official version inventory.
                // This does not convert an unavailable release feed to a successful one.
                $versions = null;
                if ($key === 'cpanel' && $failure !== null) {
                    $fallbackStream = null;
                    try {
                        $tiers = Http::connectTimeout(4)->timeout(9)
                            ->withOptions(['allow_redirects' => false, 'stream' => true])
                            ->get(HermesKnowledge::TIERS_URL);
                        $fallbackStream = $tiers->toPsrResponse()->getBody();
                        if ($tiers->status() !== 200) { throw new \RuntimeException('Tiers unavailable'); }
                        $raw = '';
                        while (! $fallbackStream->eof() && strlen($raw) < 65537) {
                            $chunk = $fallbackStream->read(65537 - strlen($raw));
                            if ($chunk === '' && ! $fallbackStream->eof()) { throw new \RuntimeException('Incomplete tiers'); }
                            $raw .= $chunk;
                        }
                        $versions = ['observed_at' => $now, 'source' => HermesKnowledge::TIERS_URL,
                            'versions' => HermesKnowledge::tiers($raw)];
                    } catch (\Throwable) {
                        $versions = null;
                    } finally {
                        $fallbackStream?->close();
                    }
                }
                $stage = 'source_record';
                $knowledge = $store->change($owner, static function (array &$state) use ($key, $items, $now, $failure, $versions): array {
                    HermesKnowledge::record($state['knowledge'], $key, $items, $now);
                    if ($versions !== null) { $state['knowledge']['sources'][$key]['versions_only'] = $versions; }
                    if ($failure !== null) { $state['knowledge']['sources'][$key]['failure'] = $failure; }
                    return $state['knowledge'];
                });
                if ($failure !== null) {
                    $signature = implode('|', [$failure['reason'], $failure['http_status'] ?? 0, $failure['exception_class']]);
                    if (ErrorTracker::throttlePassed('hermes-feed-'.$key, 21600, $signature)) {
                        ErrorTracker::note('hermes_knowledge', 'Official feed unavailable: '.$key.' ('.$failure['reason'].'_'.($httpStatus ?? 0).')',
                            ['source' => $key, 'versions_only' => $versions !== null] + $failure);
                    }
                } elseif (($previousSource['status'] ?? '') === 'unavailable') {
                    // Reset the incident gate so a later relapse is a new event.
                    ErrorTracker::throttlePassed('hermes-feed-'.$key, 0, 'recovered');
                    ErrorTracker::note('hermes_knowledge', 'Official feed recovered: '.$key, ['source' => $key]);
                }
                $summary['source_results'][$key] = ['status' => $items === null ? 'unavailable' : 'ok'] + ($failure ?? []);
                $summary[$items === null ? 'feeds_unavailable' : 'feeds_ok']++;
            }
            $stage = 'refresh_record';
            // SUCCESS means this refresh completed and retained usable verified
            // observations, not that every optional external feed is healthy.
            $finished = time();
            $summary += HermesKnowledge::availability($knowledge, $finished);
            if ($summary['status'] === 'complete' && (($summary['repository_source']['status'] ?? '') !== 'ok'
                || ($summary['repository_source']['stale'] ?? true))) { $summary['status'] = 'degraded'; }
            $summary['finished_at'] = $finished;
            $store->change($owner, static function (array &$state) use ($summary): void {
                $state['knowledge']['refresh'] = $summary;
            });
            $this->line(json_encode($summary, JSON_THROW_ON_ERROR));
            return $summary['status'] === 'unavailable' ? self::FAILURE : self::SUCCESS;
        } catch (\Throwable $error) {
            ErrorTracker::noteOnce('hermes_knowledge', 'Knowledge refresh unavailable at '.$stage, 3600,
                ['stage' => $stage, 'exception_class' => $error::class]);
            $this->error('Knowledge refresh unavailable; previous dated observations retained'); return self::FAILURE;
        } finally {
            if ($locked) {
                try { $lock->release(); }
                catch (\Throwable $error) { ErrorTracker::noteOnce('hermes_knowledge', 'Knowledge refresh lock release unavailable', 3600, ['exception_class' => $error::class]); }
            }
        }
    }

    /** Bounded public HTTPS response; the caller supplies one of the two fixed repository destinations. */
    private static function repositoryBody(string $url, int $limit): string
    {
        $response = Http::withHeaders(['User-Agent' => 'ServerNet-Hermes-Knowledge/1.0', 'Accept' => 'application/vnd.github+json, text/plain'])
            ->connectTimeout(5)->timeout(15)->withOptions(['allow_redirects' => false, 'stream' => true])->get($url);
        $stream = $response->toPsrResponse()->getBody();
        try {
            if (! $response->successful()) { throw new \RuntimeException('Repository HTTP unavailable'); }
            $body = '';
            while (! $stream->eof() && strlen($body) <= $limit) {
                $chunk = $stream->read(min(65536, $limit + 1 - strlen($body)));
                if ($chunk === '' && ! $stream->eof()) { throw new \RuntimeException('Incomplete repository response'); }
                $body .= $chunk;
            }
            if (strlen($body) > $limit) { throw new \RuntimeException('Repository response too large'); }
            return $body;
        } finally { $stream->close(); }
    }
}
