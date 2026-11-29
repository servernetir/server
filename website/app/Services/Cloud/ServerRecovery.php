<?php

namespace App\Services\Cloud;

use App\Models\ActivityLog;
use App\Models\CloudInstance;
use App\Models\Service;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** No schema change: durable operation state lives in the existing service JSON. */
class ServerRecovery
{
    public function __construct(private ProxmoxClient $client) {}

    public static function pending(Service $service): bool
    {
        return in_array(data_get($service->provision_meta, 'recovery_operation.state'),
            ['dispatching', 'processing', 'uncertain'], true);
    }

    public function context(Service $service): ?CloudInstance
    {
        if ($service->status !== 'active' || $service->billing_mode === 'hourly'
            || $service->customer?->status !== 'active') { return null; }
        $instance = CloudInstance::where('service_id', $service->id)->first();
        if (! $instance || $instance->provider !== 'proxmox' || ! $instance->isDelivered()
            || blank($instance->provider_ref)
            || CloudInstance::where('provider', 'proxmox')->where('provider_ref', $instance->provider_ref)->count() !== 1) {
            return null;
        }
        return $instance;
    }

    private function identity(Service $s, CloudInstance $i): array
    {
        return [(int) $s->customer_id, (int) $i->id, (string) $i->provider_ref];
    }

    private function save(Service $s, array $operation): void
    {
        // A locked read/merge is portable across SQLite, MySQL and MariaDB,
        // including installations using the mysql connection for MariaDB.
        DB::transaction(function () use ($s, $operation) {
            $row = Service::whereKey($s->id)->lockForUpdate()->firstOrFail();
            $meta = (array) $row->provision_meta;
            $meta['recovery_operation'] = $operation;
            $row->forceFill(['provision_meta' => $meta])->save();
        });
        $s->refresh();
    }

    public function observe(Service $s): array
    {
        $i = $this->context($s);
        abort_unless($i, 404);
        $op = data_get($s->provision_meta, 'recovery_operation', []);
        if (($op['state'] ?? '') === 'processing' && ($op['identity'] ?? []) === $this->identity($s, $i)) {
            $task = $this->client->dailyRecoveryTask((string) $i->provider_ref, (string) ($op['task'] ?? ''));
            if (($task['ok'] ?? false) && ($task['finished'] ?? false)) {
                $lock = Cache::lock('cloud-power:'.$s->id, 300);
                if ($lock->get()) {
                    try {
                        $s->refresh();
                        $current = data_get($s->provision_meta, 'recovery_operation', []);
                        $currentInstance = $this->context($s);
                        if ($currentInstance && $this->identity($s, $currentInstance) === ($op['identity'] ?? [])
                            && ($current['request'] ?? '') === ($op['request'] ?? '') && ($current['state'] ?? '') === 'processing') {
                            // A failed provider rollback may have changed only some disks.
                            // Keep power and repeat recovery fenced until support reconciles it.
                            $op['state'] = $task['success'] ? 'done' : 'uncertain';
                            $op['finished_at'] = now()->toIso8601String();
                            $this->save($s, $op);
                            ActivityLog::forService($s, 'recovery:'.$op['state'], 'Disk recovery task '.$op['state'], 'system');
                        }
                    } finally { $lock->release(); }
                }
            }
        }
        $result = $this->client->dailyRecoveryPoints((string) $i->provider_ref);
        return ['available' => $result['ok'], 'points' => array_map(fn ($p) =>
            ['key' => hash('sha256', $p['name']), 'time' => $p['time']], $result['points']),
            'state' => data_get($s->provision_meta, 'recovery_operation.state'), 'pending' => self::pending($s)];
    }

    public function restore(Service $s, string $pointKey, string $request): bool
    {
        $identity = $this->context($s);
        if (! $identity) { return false; }
        $expected = $this->identity($s, $identity);
        $lock = Cache::lock('cloud-power:'.$s->id, 300);
        if (! $lock->get()) { return false; }
        try {
            $s->refresh();
            $i = $this->context($s);
            if (! $i || $expected !== $this->identity($s, $i)) { return false; }
            $previous = data_get($s->provision_meta, 'recovery_operation', []);
            if (($previous['request'] ?? '') === $request) { return true; }
            if (self::pending($s)) { return false; }
            if (Schema::hasTable('customer_api_operations') && DB::table('customer_api_operations')
                ->where('service_id', $s->id)->whereIn('state', ['processing', 'uncertain'])->exists()) {
                return false;
            }
            $result = $this->client->dailyRecoveryPoints((string) $i->provider_ref);
            $point = collect($result['points'])->first(fn ($p) => hash_equals(hash('sha256', $p['name']), $pointKey));
            if (! $result['ok'] || ! $point) { return false; }
            // Persist before dispatch. A worker crash cannot permit another rollback.
            $op = ['state' => 'dispatching', 'request' => $request, 'identity' => $expected,
                'point_time' => $point['time'], 'requested_at' => now()->toIso8601String()];
            DB::transaction(function () use ($s, $expected, $op) {
                $row = Service::whereKey($s->id)->lockForUpdate()->firstOrFail();
                $instance = $this->context($row);
                abort_unless((int) $row->customer_id === $expected[0] && $row->status === 'active'
                    && $instance && $this->identity($row, $instance) === $expected
                    && ! self::pending($row), 409);
                $this->save($row, $op);
            });
            try { $r = $this->client->restoreDailyRecoveryPoint((string) $i->provider_ref, $point['name']); }
            catch (\Throwable) { $r = ['ok' => false, 'uncertain' => true]; }
            $op['state'] = $r['ok'] ? 'processing' : (! empty($r['uncertain']) ? 'uncertain' : 'failed');
            if ($r['ok']) { $op['task'] = $r['task']; }
            $this->save($s, $op);
            ActivityLog::forService($s, 'recovery:requested', 'Owner requested disk recovery to UTC '.gmdate('c', $point['time']), 'customer');
            return $r['ok'];
        } finally { $lock->release(); }
    }
}
