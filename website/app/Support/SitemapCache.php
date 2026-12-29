<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Building the URL list takes seconds, and a crawler asks for it once per
 * section. Keep one compressed copy for a few minutes; a new page is announced
 * at most TTL seconds late. Follows the page-cache switch.
 */
final class SitemapCache
{
    private const TTL = 600;

    /** @template T of array|string @param callable(): T $build @return T */
    public static function remember(string $kind, callable $build): array|string
    {
        // URLs carry the request origin, so only the canonical one may share a copy.
        if (! config('pagecache.enabled', true)
            || request()->getSchemeAndHttpHost() !== rtrim((string) config('app.url'), '/')) {
            return $build();
        }
        $key = 'sitemap:v1:'.$kind;
        try {
            $hit = Cache::get($key);
            $kept = is_string($hit) ? json_decode((string) @gzuncompress((string) base64_decode($hit, true)), true) : null;
        } catch (\Throwable) {
            $kept = null;
        }
        if ((is_array($kept) || is_string($kept)) && $kept !== [] && $kept !== '') {
            return $kept;
        }
        $fresh = $build();
        try {
            // Text, because a database cache column rejects raw compressed bytes.
            Cache::put($key, base64_encode(gzcompress(json_encode($fresh, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES), 6)), self::TTL);
        } catch (\Throwable) {
            // Storage trouble only costs speed.
        }

        return $fresh;
    }
}
