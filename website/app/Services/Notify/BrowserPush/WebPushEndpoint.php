<?php

namespace App\Services\Notify\BrowserPush;

/**
 * Browser endpoints are credentials and destinations, not arbitrary callback URLs.
 * Accept only the supported HTTPS push services; re-check before every outbound send.
 */
final class WebPushEndpoint
{
    public static function validKey(mixed $value, int $bytes, bool $uncompressedPoint = false): bool
    {
        if (! is_string($value) || strlen($value) > 100
            || ! preg_match('/^[A-Za-z0-9_-]+={0,2}$/D', $value)) {
            return false;
        }

        $encoded = rtrim($value, '=');
        $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);

        return $decoded !== false
            && strlen($decoded) === $bytes
            && rtrim(strtr(base64_encode($decoded), '+/', '-_'), '=') === $encoded
            && (! $uncompressedPoint || $decoded[0] === "\x04");
    }

    public static function allowed(mixed $endpoint): bool
    {
        if (! is_string($endpoint) || strlen($endpoint) > 2048
            || ! preg_match('~^https://[\x21-\x7e]+$~D', $endpoint)
            || str_contains($endpoint, '\\') || ! filter_var($endpoint, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($endpoint);
        if ($parts === false || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || ($parts['port'] ?? 443) !== 443
            || ! isset($parts['path']) || $parts['path'] === '/') {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        if (! preg_match('/^[a-z0-9.-]+$/D', $host)) {
            return false;
        }

        return in_array($host, [
            'fcm.googleapis.com', 'android.googleapis.com',
            'updates.push.services.mozilla.com', 'push.services.mozilla.com',
            'push.apple.com', 'web.push.apple.com',
        ], true) || str_ends_with($host, '.push.apple.com')
            || str_ends_with($host, '.notify.windows.com');
    }

    public static function normalize(array $input): ?array
    {
        $endpoint = $input['endpoint'] ?? null;
        $keys = $input['keys'] ?? null;
        if (! self::allowed($endpoint) || ! is_array($keys)
            || ! self::validKey($keys['p256dh'] ?? null, 65, true)
            || ! self::validKey($keys['auth'] ?? null, 16)) {
            return null;
        }

        return [
            'endpoint' => $endpoint,
            'keys' => [
                'p256dh' => rtrim($keys['p256dh'], '='),
                'auth' => rtrim($keys['auth'], '='),
            ],
            'contentEncoding' => 'aes128gcm',
        ];
    }
}
