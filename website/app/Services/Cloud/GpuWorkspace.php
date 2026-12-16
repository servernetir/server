<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\Service;

/** Access policy for the managed notebook. A provider SSH address never grants access. */
final class GpuWorkspace
{
    /** Legacy API-only ComfyUI groups have no notebook password. */
    public static function isFullComfy(?CloudInstance $instance): bool
    {
        return $instance?->provider === 'salad'
            && (($instance->image_key === 'gpu-comfyui' && $instance->hasPassword())
                || ($instance->image_key === 'gpu-jupyter' && data_get($instance->meta, 'gpu_app_ui') === 'comfyui-full'));
    }

    public static function isNotebook(?CloudInstance $instance): bool
    {
        return $instance?->provider === 'salad'
            && ($instance->image_key === 'gpu-jupyter' || self::isFullComfy($instance));
    }

    /** Do not send a gateway credential to a raw, stale or configurable foreign origin. */
    public static function origin(Service $service, ?CloudInstance $instance): ?string
    {
        if (! self::isNotebook($instance) || $instance->service_id != $service->id
            || $service->status !== 'active' || $service->provision_status !== 'done'
            || $instance->status !== 'running' || ! $instance->isDelivered()) {
            return null;
        }

        return self::gatewayOrigin($service, $instance);
    }

    /** Validate the same target before charging and when opening the workspace. */
    public static function gatewayOrigin(Service $service, CloudInstance $instance): ?string
    {
        if ($instance->provider_ref !== 'sn-svc-'.$service->id
            || ! preg_match('/\A([a-z0-9](?:[a-z0-9-]{0,59}[a-z0-9])?)\.salad\.cloud\z/', (string) $instance->hostname, $m)) {
            return null;
        }
        $host = 'g-'.$m[1].'.servernet.cloud';

        return $instance->accessHost() === $host ? 'https://'.$host : null;
    }

    /** Keep missing samples null and never forward raw provider/SSH fields to the browser. */
    public static function usage(array $node): array
    {
        $number = static fn ($value) => (is_int($value) || is_float($value)) && is_finite($value) && $value >= 0
            ? round($value, 1) : null;

        return [
            'cpu' => $number($node['cpu_percent'] ?? null),
            'ram_mb' => $number($node['memory_usage_mb'] ?? null),
            'ram_percent' => $number($node['memory_usage_percent'] ?? null),
        ];
    }

    /** Private connection metadata for a future broker. Never serialize it in a customer response. */
    public static function sshTarget(array $nodes): ?array
    {
        if (! array_is_list($nodes) || count($nodes) !== 1 || ! is_array($node = $nodes[0])
            || ($node['state'] ?? null) !== 'running' || ($node['ready'] ?? false) !== true
            || ($node['started'] ?? false) !== true
            || ! is_string($node['id'] ?? null) || ! \Illuminate\Support\Str::isUuid($node['id'])
            || ! is_string($node['ssh_ip'] ?? null)
            || ! filter_var($node['ssh_ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)
            || ! is_int($node['ssh_port'] ?? null) || $node['ssh_port'] < 1 || $node['ssh_port'] > 65535
            || ! is_string($node['ssh_host_key_fingerprint'] ?? null)
            || ! preg_match('~\A(SHA256:[A-Za-z0-9+/]{43})(?: \(ED25519\))?\z~', $node['ssh_host_key_fingerprint'], $pin)) {
            return null;
        }

        return ['instance' => $node['id'], 'ip' => $node['ssh_ip'], 'port' => $node['ssh_port'],
            'fingerprint' => $pin[1]];
    }
}
