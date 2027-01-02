<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Select a transport for the existing Flow hostname. Only anonymous readiness
 * GETs race. The original signed webhook or MCP request is made exactly once.
 */
final class FlowRoute
{
    private const ORIGIN = 'https://flow.servernet.cloud';
    private const READY = self::ORIGIN.'/healthz/readiness';
    // Reviewed zone edge addresses. These hints never replace the TLS name.
    private const EDGES = ['104.21.64.202', '172.67.136.53'];
    private const KEY = 'flow:route:v2';
    private const LAST_EDGE = 'flow:recent-edge:v2';
    private const RELAY = 'flow:relay:v1';

    public static function options(string $url): array
    {
        if (!str_starts_with($url, self::ORIGIN.'/') || !app()->environment('production')
            || !function_exists('curl_multi_init')) {
            return [];
        }
        try {
            return self::resolve(self::select(...));
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * The reviewed relay in Iran, only when no known route to n8n answers and the relay says n8n is ready.
     * Null keeps the normal URL. Call this after options(), which fills the route cache on success.
     */
    public static function relayFor(string $url, ?string $relay): ?string
    {
        if (!app()->environment('production') || !str_starts_with($url, self::ORIGIN.'/')
            || !is_string($relay) || !preg_match('~^https://[a-z0-9.-]+/[A-Za-z0-9/_.-]+$~D', $relay)) {
            return null;
        }
        try {
            if (in_array(Cache::get(self::KEY), ['direct', ...self::EDGES], true)) {
                return null;
            }
            if (Cache::get(self::RELAY) === $relay) {
                return $relay;
            }
            $ready = Http::acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(4)->get($relay);
            if ($ready->status() !== 200 || $ready->json('status') !== 'ok') {
                return null;
            }
            Cache::put(self::RELAY, $relay, 30);
            return $relay;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function resolve(callable $probe): array
    {
        try {
            $cached = Cache::get(self::KEY);
            if ($cached !== null) {
                return self::transport($cached);
            }
        } catch (\Throwable) {
            // Cache unavailability must not disable live route selection.
        }

        [$healthy, $timedOut] = $probe();
        if ($healthy !== null) {
            try {
                Cache::put(self::KEY, $healthy, 12);
                if (in_array($healthy, self::EDGES, true)) {
                    Cache::put(self::LAST_EDGE, $healthy, 300);
                }
            } catch (\Throwable) {
                // Use the live result even if the cache cannot retain it.
            }
            return self::transport($healthy);
        }

        // A slow readiness response is not proof of a healthy direct route.
        // Reuse a recently verified edge only on a timeout after TLS. Never
        // extend its lifetime, retry the POST, or cache a failed probe.
        $recent = Cache::get(self::LAST_EDGE);
        return in_array($recent, $timedOut, true) ? self::transport($recent) : [];
    }

    private static function transport(mixed $route): array
    {
        if (!in_array($route, self::EDGES, true)) {
            return [];
        }
        return ['verify' => true, 'allow_redirects' => false, 'curl' => [
            CURLOPT_RESOLVE => ['flow.servernet.cloud:443:'.$route],
        ]];
    }

    /** @return array{?string, list<string>} Verified route and edges waiting on HTTP after TLS. */
    private static function select(): array
    {
        $pool = curl_multi_init();
        $handles = [];
        $edge = null;
        $timedOut = [];
        $directPending = true;
        $deadline = hrtime(true) + 4_100_000_000;
        try {
            foreach (['direct', ...self::EDGES] as $route) {
                $ch = curl_init(self::READY);
                $handles[spl_object_id($ch)] = [$route, $ch];
                $options = [
                    CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_CONNECTTIMEOUT_MS => 1400, CURLOPT_TIMEOUT_MS => 4000,
                    CURLOPT_MAXFILESIZE => 8192, CURLOPT_HTTPHEADER => ['Accept: application/json'],
                ];
                if ($route !== 'direct') {
                    // A multi handle shares its DNS cache. CONNECT_TO keeps the
                    // direct probe independent while preserving SNI and Host.
                    $options[CURLOPT_CONNECT_TO] = ['flow.servernet.cloud:443:'.$route.':443'];
                }
                curl_setopt_array($ch, $options);
                curl_multi_add_handle($pool, $ch);
            }
            do {
                if (curl_multi_exec($pool, $running) !== CURLM_OK) {
                    break;
                }
                while ($info = curl_multi_info_read($pool)) {
                    [$name, $ch] = $handles[spl_object_id($info['handle'])];
                    if ($name === 'direct') {
                        $directPending = false;
                    } elseif ($info['result'] === CURLE_OPERATION_TIMEDOUT
                        && curl_getinfo($ch, CURLINFO_APPCONNECT_TIME) > 0
                        && curl_getinfo($ch, CURLINFO_RESPONSE_CODE) === 0) {
                        $timedOut[] = $name;
                    }
                    if ($info['result'] !== CURLE_OK || curl_getinfo($ch, CURLINFO_RESPONSE_CODE) !== 200
                        || (json_decode((string) curl_multi_getcontent($ch), true)['status'] ?? null) !== 'ok') {
                        continue;
                    }
                    if ($name === 'direct') {
                        return ['direct', []];
                    }
                    // Give a healthy direct connection priority, without waiting
                    // for its full network timeout during a regional outage.
                    if ($edge === null) {
                        $edge = $name;
                        $deadline = min($deadline, hrtime(true) + 200000000);
                    }
                }
                if (!$running || (!$directPending && $edge !== null) || hrtime(true) >= $deadline) {
                    break;
                }
                if (curl_multi_select($pool, 0.05) === -1) {
                    usleep(10000);
                }
            } while (hrtime(true) < $deadline);
            return [$edge, $timedOut];
        } finally {
            foreach ($handles as [, $ch]) {
                curl_multi_remove_handle($pool, $ch);
            }
            curl_multi_close($pool);
        }
    }
}
