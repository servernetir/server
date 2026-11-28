<?php

namespace App\Services\Cloud;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

/** Narrow provider transport for the console-only checkpoint service. */
final class HetznerInternalCheckpointClient
{
    private const BASE = 'https://api.hetzner.cloud/v1';

    /** The manual backup path never shuts a server down or touches a target. */
    public function checkInternalColdSource(string $ref, string $ipv4, int $diskGb, int $ownerId, int $serviceId): bool
    {
        if (! preg_match('/\A[1-9][0-9]{0,19}\z/', $ref) || ! filter_var($ipv4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            || $diskGb < 1 || $diskGb > 40 || $ownerId < 1 || $serviceId < 1) {
            return false;
        }

        $r = $this->req('GET', '/servers/'.$ref);
        $s = $r['body']['server'] ?? [];

        // Do not use serverStatus(): it maps "stopping" to "off".
        return $r['ok'] && (string) ($s['id'] ?? '') === $ref
            && data_get($s, 'public_net.ipv4.ip') === $ipv4
            && ($s['status'] ?? null) === 'off' && ($s['locked'] ?? null) === false
            && ($s['volumes'] ?? null) === [] && ($s['private_net'] ?? null) === []
            && ($s['primary_disk_size'] ?? null) === $diskGb
            && data_get($s, 'server_type.architecture') === 'x86'
            && data_get($s, 'labels.sn-owner') === (string) $ownerId
            && data_get($s, 'labels.sn-service') === (string) $serviceId;
    }

    /** Reserve the whole disk at the current EUR gross tariff, rounding up to micro-euros. */
    public function internalCheckpointWithinBudget(int $diskGb, int $maxMonthlyMicro): bool
    {
        if ($diskGb < 1 || $diskGb > 40 || $maxMonthlyMicro < 1 || $maxMonthlyMicro > 1000000) {
            return false;
        }

        $r = $this->req('GET', '/pricing');
        $gross = data_get($r['body'], 'pricing.image.price_per_gb_month.gross');
        if (! $r['ok'] || data_get($r['body'], 'pricing.currency') !== 'EUR' || ! is_string($gross)
            || ! preg_match('/\A(0|[1-9][0-9]{0,3})(?:\.([0-9]{1,20}))?\z/', $gross, $parts)) {
            return false;
        }

        $fraction = $parts[2] ?? '';
        $unit = (int) $parts[1] * 1000000 + (int) str_pad(substr($fraction, 0, 6), 6, '0');
        $unit += strspn(substr($fraction, 6), '0') < strlen(substr($fraction, 6)) ? 1 : 0;

        return $unit > 0 && $unit * $diskGb <= $maxMonthlyMicro;
    }

    /** Called only after a unique, durable application checkpoint claim. Never retries POST. */
    public function submitInternalColdCheckpoint(string $ref, string $ipv4, int $diskGb, int $ownerId, int $serviceId, string $operation, int $maxMonthlyMicro, int $expiresAt): array
    {
        $labels = $this->internalCheckpointLabels($ref, $ownerId, $serviceId, $operation);

        if ($labels === null || ! $this->internalCheckpointWithinBudget($diskGb, $maxMonthlyMicro)
            || ! $this->checkInternalColdSource($ref, $ipv4, $diskGb, $ownerId, $serviceId) || time() >= $expiresAt) {
            return ['state' => 'not_submitted', 'image_id' => null, 'action_id' => null];
        }

        $r = $this->req('POST', '/servers/'.$ref.'/actions/create_image', [
            'type' => 'snapshot', 'description' => 'ServerNet protected checkpoint '.$operation, 'labels' => $labels,
        ]);
        $image = $r['body']['image'] ?? [];
        $action = $r['body']['action'] ?? [];
        $imageId = (string) ($image['id'] ?? '');
        $actionId = (string) ($action['id'] ?? '');

        if (! $r['ok'] || ! $this->internalCheckpointImageMatches($image, $ref, $labels)
            || ! preg_match('/\A[1-9][0-9]{0,19}\z/', $actionId)
            || ($action['command'] ?? null) !== 'create_image'
            || ! in_array($action['status'] ?? null, ['running', 'success'], true)) {
            return ['state' => 'unknown', 'image_id' => null, 'action_id' => null];
        }

        return ['state' => 'submitted', 'image_id' => $imageId, 'action_id' => $actionId];
    }

    /** Read back only images with the exact operation and source ownership. */
    public function inspectInternalColdCheckpoint(string $ref, int $diskGb, int $ownerId, int $serviceId, string $operation): array
    {
        $labels = $this->internalCheckpointLabels($ref, $ownerId, $serviceId, $operation);
        $unknown = ['state' => 'unknown', 'image_id' => null];

        if ($labels === null) {
            return $unknown;
        }

        $selector = implode(',', array_map(fn ($key, $value) => $key.'=='.$value, array_keys($labels), $labels));
        $r = $this->req('GET', '/images', ['type' => 'snapshot', 'label_selector' => $selector, 'per_page' => 50]);

        if (! $r['ok'] || (int) data_get($r['body'], 'meta.pagination.last_page', 0) !== 1
            || ! is_array($r['body']['images'] ?? null) || count($r['body']['images']) !== 1) {
            return $unknown;
        }

        $image = $r['body']['images'][0] ?? [];

        if (! $this->internalCheckpointImageMatches($image, $ref, $labels)) {
            return $unknown;
        }

        $known = ['state' => 'pending', 'image_id' => (string) $image['id']];
        if (($image['status'] ?? null) === 'available' && ($image['architecture'] ?? null) === 'x86'
            && ($image['disk_size'] ?? null) === $diskGb) {
            $known['state'] = 'available';
        }

        return $known;
    }

    private function internalCheckpointLabels(string $ref, int $ownerId, int $serviceId, string $operation): ?array
    {
        if (! preg_match('/\A[1-9][0-9]{0,19}\z/', $ref) || ! preg_match('/\A[a-f0-9]{32}\z/', $operation)
            || $ownerId < 1 || $serviceId < 1) {
            return null;
        }

        return ['snet-cold-checkpoint' => $operation, 'snet-owner' => (string) $ownerId,
            'snet-service' => (string) $serviceId, 'snet-source' => $ref];
    }

    private function internalCheckpointImageMatches(mixed $image, string $ref, array $labels): bool
    {
        if (! is_array($image) || ($image['type'] ?? null) !== 'snapshot'
            || (string) data_get($image, 'created_from.id') !== $ref
            || ! preg_match('/\A[1-9][0-9]{0,19}\z/', (string) ($image['id'] ?? ''))) {
            return false;
        }

        foreach ($labels as $key => $value) {
            if (($image['labels'][$key] ?? null) !== $value) {
                return false;
            }
        }

        return true;
    }

    /**
     * Every caller constructs a fixed, validated provider path. Never follow a
     * redirect or retry a write; avoid logging raw errors or response bodies.
     */
    private function req(string $method, string $path, array $payload = []): array
    {
        $unknown = ['ok' => false, 'body' => []];
        try {
            $token = Setting::getSecret('hetzner_api_token');
            if (! is_string($token) || trim($token) === '') {
                return $unknown;
            }
            $http = Http::withToken($token)->withOptions(['allow_redirects' => false])
                ->acceptJson()->timeout(25)->connectTimeout(10);
            $response = match ($method) {
                'GET' => $http->get(self::BASE.$path, $payload),
                'POST' => $http->post(self::BASE.$path, $payload),
                default => throw new \InvalidArgumentException('unsupported_method'),
            };
            $body = $response->json();
            return $response->successful() && is_array($body)
                ? ['ok' => true, 'body' => $body]
                : $unknown;
        } catch (\Throwable) {
            return $unknown;
        }
    }
}
