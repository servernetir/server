<?php

namespace App\Support;

/**
 * Bound aggregate work from observed crawler bursts on the public catalogue.
 * No sessions, per-IP keys, database, or shared page cache are involved.
 */
final class PublicCrawlBudget
{
    public static function lane(array $server): ?string
    {
        if (!in_array($server['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)
            || !in_array(strtolower($server['HTTP_HOST'] ?? ''), ['servernet.cloud', 'servernet.cloud:443'], true)
            || !empty($server['HTTP_COOKIE']) || !empty($server['HTTP_AUTHORIZATION'])
            || !empty($server['REDIRECT_HTTP_AUTHORIZATION']) || !empty($server['PHP_AUTH_USER'])) {
            return null;
        }

        $ua = $server['HTTP_USER_AGENT'] ?? '';
        if (!preg_match('~\b(ShapBot|MirendilBot|SERankingBacklinksBot|PerplexityBot)(?:/|\b)~i', $ua, $match)) {
            return null;
        }
        $uri = explode('?', $server['REQUEST_URI'] ?? '', 2);
        if (!preg_match('~^/(?:index\.php/)?(?:(?:fa|en|tr|az|ru|fr|ar)/)?(parts|services|contact|ai/models|blog|docs|servers|vps|cloud)(?:/[\w.-]+)*/?$~D', $uri[0], $route)
            || preg_match('~/(?:checkout|order|buy|login|cart|pay|payment|callback|account|api|admin|auth|renew|register)(?:/|$)~i', $uri[0])
            || ($route[1] === 'contact' && !preg_match('~(?:^|&)part=~', $uri[1] ?? ''))) {
            return null;
        }

        // Reserve a separate quota for search discovery, independent of SEO audits.
        return strcasecmp($match[1], 'PerplexityBot') === 0 ? 'search' : 'bulk';
    }

    public static function retryAfter(array $server, string $dir, ?float $now = null, ?float $load = null): int
    {
        $lane = self::lane($server);
        if ($lane === null) {
            return 0;
        }

        $busy = ($load ?? (function_exists('sys_getloadavg') ? (sys_getloadavg()[0] ?? 0) : 0)) >= 4.0;
        [$rate, $burst] = $lane === 'search' ? [$busy ? 0.75 : 1.5, 6] : [$busy ? 0.33 : 0.75, 3];
        $file = $dir.'/public-crawl-v1-'.$lane;
        if (is_link($file) || !($fp = @fopen($file, 'c+'))) {
            return 0;
        }
        try {
            // Never queue PHP workers waiting for the budget file.
            if (!@flock($fp, LOCK_EX | LOCK_NB, $contended)) {
                return $contended ? 5 : 0;
            }
            $now ??= microtime(true);
            $state = json_decode((string) @fread($fp, 128), true);
            $tokens = (float) $burst;
            if (is_array($state) && is_numeric($state[0] ?? null) && is_numeric($state[1] ?? null)
                && $state[0] <= $now && $state[1] >= 0) {
                $tokens = min($burst, $state[1] + ($now - $state[0]) * $rate);
            }
            if ($tokens < 1) {
                return $busy ? 10 : 5;
            }
            if (@rewind($fp) && @ftruncate($fp, 0)) {
                @fwrite($fp, json_encode([$now, $tokens - 1]));
                @fflush($fp);
            }
            return 0;
        } finally {
            fclose($fp);
        }
    }
}
