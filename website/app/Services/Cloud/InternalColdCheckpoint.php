<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\Service;
use App\Services\Billing\ComplimentaryServices;
use Illuminate\Support\Facades\DB;

/**
 * Independent operator backup only. No web route, shutdown, rebuild, claim of
 * consistency, or code path that marks an image as accepted by Relay Recovery.
 */
final class InternalColdCheckpoint
{
    private const TABLE = 'cloud_internal_checkpoints';

    public function __construct(
        private readonly CloudManager $manager,
        private readonly HetznerInternalCheckpointClient $checkpointClient,
    ) {
    }

    public function submit(string $operation): array
    {
        [$scope, $driver] = $this->scope($operation);
        $key = $this->key($scope);

        if (DB::table(self::TABLE)->where('service_id', $key['service_id'])->exists()) {
            return $this->observeScoped($key, $driver);
        }

        if (! $this->withinWindow($scope)) {
            return ['state' => 'checkpoint_window_closed', 'image_id' => null];
        }
        if (! $driver->internalCheckpointWithinBudget($key['disk_gb'], $key['max_monthly_micro'])) {
            return ['state' => 'snapshot_budget_not_proven', 'image_id' => null];
        }
        if (! $driver->checkInternalColdSource($key['provider_ref'], $key['ipv4'], $key['disk_gb'], $key['owner_id'], $key['service_id'])) {
            return ['state' => 'cold_source_not_proven', 'image_id' => null];
        }

        // Claim is committed before the non-idempotent provider request. Even
        // if the request times out or this process crashes, re-entry reads only.
        if (DB::transactionLevel() !== 0) {
            throw new \RuntimeException('checkpoint_requires_autocommit');
        }
        $claimed = DB::table(self::TABLE)->insertOrIgnore($key + ['state' => 'claimed', 'created_at' => now(), 'updated_at' => now()]);
        if ($claimed !== 1) {
            return $this->observeScoped($key, $driver);
        }

        if (! $this->withinWindow($scope)) {
            return ['state' => 'checkpoint_window_closed', 'image_id' => null];
        }
        $result = $driver->submitInternalColdCheckpoint($key['provider_ref'], $key['ipv4'], $key['disk_gb'],
            $key['owner_id'], $key['service_id'], $operation, $key['max_monthly_micro'], $scope['expires_at']);
        $state = in_array($result['state'], ['submitted', 'not_submitted'], true) ? $result['state'] : 'unknown';
        DB::table(self::TABLE)->where($key)->where('state', 'claimed')->update([
            'state' => $state, 'image_id' => $result['image_id'], 'action_id' => $result['action_id'], 'updated_at' => now(),
        ]);

        return ['state' => $state, 'image_id' => $result['image_id']];
    }

    public function observe(string $operation): array
    {
        [$scope, $driver] = $this->scope($operation);

        return $this->observeScoped($this->key($scope), $driver);
    }

    private function observeScoped(array $key, HetznerInternalCheckpointClient $driver): array
    {
        $row = DB::table(self::TABLE)->where($key)->first();
        if ($row === null) {
            return ['state' => 'exact_checkpoint_claim_missing', 'image_id' => null];
        }

        $result = $driver->inspectInternalColdCheckpoint($key['provider_ref'], $key['disk_gb'], $key['owner_id'],
            $key['service_id'], $key['operation']);
        if ($row->image_id !== null && $result['image_id'] !== null && $row->image_id !== $result['image_id']) {
            return ['state' => 'provider_image_identity_changed', 'image_id' => null];
        }

        return $result;
    }

    private function scope(string $operation): array
    {
        $s = config('internal_checkpoint', []);
        if (! app()->runningInConsole() || ($s['enabled'] ?? false) !== true
            || ! preg_match('/\A[a-f0-9]{32}\z/', $operation) || ($s['operation'] ?? null) !== $operation
            || ! is_int($s['service_id'] ?? null) || $s['service_id'] < 1 || ! is_int($s['owner_id'] ?? null) || $s['owner_id'] < 1
            || ! is_string($s['provider_ref'] ?? null) || ! preg_match('/\A[1-9][0-9]{0,19}\z/', $s['provider_ref'])
            || ! is_string($s['ipv4'] ?? null) || ! filter_var($s['ipv4'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            || ! is_int($s['disk_gb'] ?? null) || $s['disk_gb'] < 1 || $s['disk_gb'] > 40
            || ! is_int($s['max_monthly_micro'] ?? null) || $s['max_monthly_micro'] < 1 || $s['max_monthly_micro'] > 1000000
            || ! is_int($s['not_before'] ?? null) || ! is_int($s['expires_at'] ?? null)
            || $s['not_before'] < 1 || $s['expires_at'] <= $s['not_before'] || $s['expires_at'] - $s['not_before'] > 86400) {
            throw new \RuntimeException('checkpoint_scope_not_enabled');
        }

        $service = Service::query()->findOrFail($s['service_id']);
        $instance = CloudInstance::query()->where('service_id', $service->id)->sole();
        if (! $service->isCloud() || ! $service->isInternalInfrastructure() || (int) $service->customer_id !== $s['owner_id']
            || ! app(ComplimentaryServices::class)->customerExempt($service->customer)
            || $instance->provider !== 'hetzner' || (string) $instance->provider_ref !== $s['provider_ref']
            || (string) $instance->ipv4 !== $s['ipv4'] || $instance->status === 'deleted') {
            throw new \RuntimeException('checkpoint_scope_changed');
        }

        $driver = $this->manager->forInstance($instance);
        if (! $driver instanceof HetznerClient || ! $driver->isConfigured()) {
            throw new \RuntimeException('checkpoint_driver_unavailable');
        }

        return [$s, $this->checkpointClient];
    }

    private function key(array $s): array
    {
        return array_intersect_key($s, array_flip(['operation', 'service_id', 'owner_id', 'provider_ref', 'ipv4', 'disk_gb', 'max_monthly_micro']));
    }

    private function withinWindow(array $s): bool
    {
        $now = time();

        return $now >= $s['not_before'] && $now < $s['expires_at'];
    }
}
