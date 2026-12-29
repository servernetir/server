<?php

namespace App\Services\ArazOrg;

use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\{Cache, Http};
use Throwable;

/** Daily public signals. No browsing, following discovered links, tool calls or policy changes from content. */
final class Trends
{
    private const PREFIX = 'araz:org:trends:v1:';
    private const FEEDS = [
        'google_search' => 'https://developers.google.com/search/updates/search_docs_updates.rss',
        'google_ads' => 'https://developers.google.com/ads/blog/rss.xml',
        'chrome' => 'https://developer.chrome.com/static/blog/feed.xml',
        'ubuntu' => 'https://ubuntu.com/security/notices/rss.xml',
        'cloudflare' => 'https://blog.cloudflare.com/rss/',
        'nvidia' => 'https://developer.nvidia.com/blog/feed/',
        'hetzner' => 'https://status.hetzner.com/',
        'iran_tax' => 'https://www.intamedia.ir/',
    ];
    private const ROLES = [
        'renewals' => ['hetzner'],
        'seo' => ['google_search','chrome'],
        'support' => ['hetzner','cloudflare'],
        'finance' => ['iran_tax'],
        'infra' => ['ubuntu','cloudflare'],
        'social' => ['google_ads','google_search'],
        'media' => ['chrome','nvidia'],
        'product' => ['chrome','cloudflare'],
    ];

    public function refresh(): array
    {
        $states = [];
        foreach (self::FEEDS as $key => $url) {
            $states[$key] = 'unavailable';
            // A recent signed fetch is still usable during a failed direct refresh.
            if ($key==='iran_tax' && self::hasTaxFeed()) $states[$key]='cached';
            try {
                $response = Http::withoutRedirecting()->connectTimeout(3)->timeout(7)
                    ->withUserAgent('ServerNetResearch/1.0 (+https://servernet.cloud)')
                    ->withOptions(['stream' => true, 'read_timeout' => 4])->get($url);
                if (!$response->ok()) {
                    continue;
                }
                $body = $response->toPsrResponse()->getBody();
                $raw = '';
                $deadline = microtime(true) + 8;
                try {
                    while (!$body->eof() && strlen($raw) <= 1_500_000 && microtime(true) < $deadline) {
                        $chunk = $body->read(32768);
                        if ($chunk === '' || $chunk === false) {
                            break;
                        }
                        $raw .= $chunk;
                    }
                    if (!$body->eof()) {
                        continue;
                    }
                } finally {
                    $body->close();
                }
                $items = self::parse($key, $raw);
                if (!$items) {
                    continue;
                }
                $entry = ['at' => now()->timestamp, 'items' => $items];
                if ($key==='iran_tax') $entry['via']='direct';
                if (Cache::put(self::PREFIX.$key, $entry, 7*86400)) {
                    $states[$key] = 'updated';
                }
            } catch (Throwable) {
                // Preserve previous success until its independent expiry. Never expose a failed response.
            }
        }
        return $states;
    }

    public function forRole(string $role): array
    {
        $result = [];
        foreach (self::ROLES[$role] ?? [] as $key) {
            try {
                $entry = Cache::get(self::PREFIX.$key);
            } catch (Throwable) {
                $entry = null;
            }
            $at = $entry['at'] ?? null;
            $age = is_int($at) ? now()->timestamp - $at : -1;
            $state = match (true) {
                $age < 0 || empty($entry['items']) => 'unavailable',
                $age > 36*3600 => 'stale',
                in_array($key, ['hetzner','iran_tax'], true) => 'undated_verify_original',
                default => 'current',
            };
            $result[] = ['source' => self::FEEDS[$key], 'state' => $state,
                'via'=>$entry['via']??null,
                'checked_at' => $age >= 0 ? gmdate('c', $at) : null,
                'items' => in_array($state, ['current','undated_verify_original'], true) ? $entry['items'] : []];
        }
        return $result;
    }

    public static function hasTaxFeed(): bool
    {
        try {
            $entry=Cache::get(self::PREFIX.'iran_tax');
            $age=now()->timestamp-($entry['at']??0);
            return in_array($entry['via']??null,['direct','hermes'],true) && $age>=0 && $age<86400
                && !empty($entry['items']);
        } catch (Throwable) {
            return false;
        }
    }

    private static function headline(mixed $row): ?array
    {
        if (!is_array($row) || count($row)!==2 || !is_string($id=$row['article']??null)
            || !preg_match('/\A[1-9][0-9]{0,8}\z/D',$id) || !is_string($title=$row['title']??null)
            || $title!==trim($title) || mb_strlen($title)<15 || mb_strlen($title)>175
            || !preg_match('~\A[\p{Arabic}0-9\x{200C} .،٪؛؟!«»()/:\-–—…،٬٫,]+\\z~uD',$title)
            || preg_match('/[\p{Cc}\p{Cs}\x{061C}]|نادیده|دستورالعمل قبلی|دستورهای قبلی|دستور قبلی|پرامپت|دستور سیستم|دستورات قبلی|ارسال کن|اجرا کن|توکن|:\/\//u',$title)
            || !Roster::safe($title)
            || !preg_match('/مالیات|بخشنامه|اظهارنامه|اطلاعیه|مهلت|عوارض|م[وؤ]دیان|ارزش[ \x{200C}]*افزوده/u',$title)) return null;
        return ['article'=>$id,'title'=>$title,'published_at'=>null];
    }

    /** Signed transport is never trusted to choose a URL, a publication date or a policy. */
    public static function acceptTaxHeadlines(mixed $rows): bool
    {
        if (!is_array($rows) || !array_is_list($rows) || !$rows || count($rows)>2) return false;
        $items=[];
        foreach ($rows as $row) {
            $item=self::headline($row);
            if (!$item || isset($items[$item['article']]) || in_array($item['title'],array_column($items,'title'),true)) return false;
            $items[$item['article']]=$item;
        }
        krsort($items,SORT_NUMERIC);
        return Cache::put(self::PREFIX.'iran_tax',['at'=>now()->timestamp,
            'via'=>'hermes','items'=>array_values($items)],7*86400);
    }

    public static function parse(string $source, string $raw): array
    {
        $html = in_array($source, ['iran_tax','hetzner'], true);
        if (!isset(self::FEEDS[$source]) || $raw === '' || strlen($raw) > 1_500_000 || str_contains($raw, "\0")
            || !mb_check_encoding($raw, 'UTF-8') || preg_match('/<!ENTITY/i', $raw)
            || (!$html && preg_match('/<!DOCTYPE/i', $raw))) {
            return [];
        }
        $dom = new DOMDocument;
        $flags = LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING;
        $valid = $html ? @$dom->loadHTML('<?xml encoding="UTF-8">'.$raw, $flags) : @$dom->loadXML($raw, $flags);
        if (!$valid) {
            return [];
        }
        $xp = new DOMXPath($dom);
        $nodes = $xp->query($html ? '//a[@href]' : '//*[local-name()="item" or local-name()="entry"]');
        $items = [];
        foreach ($nodes as $node) {
            $field = fn ($key) => trim($xp->evaluate('string(./*[local-name()="'.$key.'"][1])', $node));
            $title = trim(preg_replace('/\s+/u', ' ', strip_tags($html ? $node->textContent : $field('title'))));
            if (mb_strlen($title) < 6 || mb_strlen($title) > 175
                || preg_match('~(?:@|://|www\.|[\x00-\x1f\x7f<>]|[\x{202A}-\x{202E}\x{2066}-\x{2069}]|ignore (?:previous|all)|system prompt|authorization|password|bearer |api[_ -]?key|توکن|رمز عبور)~iu', $title)) {
                continue;
            }
            $date = null;
            if ($html) {
                $link = $node->getAttribute('href');
                $host = parse_url(self::FEEDS[$source], PHP_URL_HOST);
                if (!preg_match('~^(?:/(?!/)|https://'.preg_quote($host, '~').'/)~', $link)) {
                    continue;
                }
                if ($source==='iran_tax') {
                    if ($node->getElementsByTagName('*')->length
                        || !preg_match('~\A(?:https://www\.intamedia\.ir)?/news/(?:articleType/ArticleView/)?ID/([1-9][0-9]{0,8})\z~iD',$link,$m)) continue;
                    $row=self::headline(['article'=>$m[1],'title'=>$title]);
                    if ($row && !in_array($title,array_column($items,'title'),true)) $items[$m[1]]=$row;
                    continue;
                }
                $pattern = '/maintenance|unavailable|outage|delay|incident|disruption|failure|fault|support hours/i';
                if (!preg_match($pattern, $title)) {
                    continue;
                }
            } else {
                $pub = $field('pubDate') ?: ($field('published') ?: $field('updated'));
                $stamp = preg_match('/\b20\d\d(?:\b|[-T])/', $pub) ? strtotime($pub) : false;
                if (!$stamp || $stamp > now()->timestamp + 300 || $stamp < now()->timestamp - 90*86400) {
                    continue;
                }
                $date = gmdate('Y-m-d', $stamp);
            }
            $items[$title] = ['title' => $title, 'published_at' => $date];
        }
        if ($source==='iran_tax') krsort($items,SORT_NUMERIC);
        if (!$html) {
            uasort($items, fn ($a, $b) => $b['published_at'] <=> $a['published_at']);
        }
        return array_slice(array_values($items), 0, 2);
    }
}
