<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Building the URL list takes seconds, and a crawler asks for it once per
 * section. Keep one compressed copy; once it is older than TTL, the next request
 * still gets it at once and rebuilds it after the response, so no crawler waits.
 * Follows the page-cache switch.
 */
final class SitemapCache
{
    private const TTL = 600;

    private const KEEP = 86400;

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
            self::refreshWhenOld($key, $build);

            return $kept;
        }

        return self::store($key, $build());
    }

    /** The marker doubles as a lock: only one request per TTL rebuilds the copy. */
    private static function refreshWhenOld(string $key, callable $build): void
    {
        try {
            if (! Cache::add($key.':fresh', 1, self::TTL)) {
                return;
            }
        } catch (\Throwable) {
            return;
        }
        $done = false;
        app()->terminating(function () use ($key, $build, &$done): void {
            if (! $done) {
                $done = true;
                self::store($key, $build());
            }
        });
    }

    private static function store(string $key, array|string $fresh): array|string
    {
        if ($fresh === [] || $fresh === '') {
            return $fresh;
        }
        try {
            // Text, because a database cache column rejects raw compressed bytes.
            Cache::put($key, base64_encode(gzcompress(json_encode($fresh, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES), 6)), self::KEEP);
            Cache::put($key.':fresh', 1, self::TTL);
        } catch (\Throwable) {
            // Storage trouble only costs speed.
        }

        return $fresh;
    }
}
