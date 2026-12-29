<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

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
    private const KEY = 'flow:route:v1';

    public static function options(string $url): array
    {
        if (!str_starts_with($url, self::ORIGIN.'/') || !app()->environment('production')
            || !function_exists('curl_multi_init')) {
            return [];
        }
        try {
            // Validate cached selections too. An arbitrary address can never
            // become a destination through an application cache entry.
            $route = Cache::remember(self::KEY, 12, fn () => self::select());
            return self::transport($route);
        } catch (\Throwable) {
            return [];
        }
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

    private static function select(): string
    {
        $pool = curl_multi_init();
        $handles = [];
        $edge = null;
        $directPending = true;
        $deadline = hrtime(true) + 2300000000;
        try {
            foreach (['direct', ...self::EDGES] as $route) {
                $ch = curl_init(self::READY);
                $handles[spl_object_id($ch)] = [$route, $ch];
                $options = [
                    CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_CONNECTTIMEOUT_MS => 1400, CURLOPT_TIMEOUT_MS => 2200,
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
                    }
                    if ($info['result'] !== CURLE_OK || curl_getinfo($ch, CURLINFO_RESPONSE_CODE) !== 200
                        || (json_decode((string) curl_multi_getcontent($ch), true)['status'] ?? null) !== 'ok') {
                        continue;
                    }
                    if ($name === 'direct') {
                        return 'direct';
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
            return $edge ?? 'direct';
        } finally {
            foreach ($handles as [, $ch]) {
                curl_multi_remove_handle($pool, $ch);
            }
            curl_multi_close($pool);
        }
    }
}
