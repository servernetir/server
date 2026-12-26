<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\Service;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/** Re-read power even after a confirmed stop. Never run provisioning, renewals or power commands. */
final class CloudSuspensionAudit
{
    private function candidates()
    {
        return CloudInstance::whereNotIn('status', ['deleted', 'terminated', 'deleting'])
            ->whereHas('service', fn ($s) => $s->whereIn('status', ['active', 'suspended']))
            ->where(fn ($q) => $q->where('provider', 'vpstc')
                ->orWhere(fn ($a) => $a->where('provider', 'arvan')->whereIn('status', ['off', 'stopped']))
                ->orWhereHas('service', fn ($s) => $s->where('status', 'suspended')))
            ->with('service')->orderBy('id');
    }

    private function key(CloudInstance $vm, bool $review = false): string
    {
        $s = $vm->service;
        $binding = [$vm->id, $vm->provider, $vm->provider_ref, $vm->ipv4, $vm->service_id, $s->customer_id];
        if ($vm->provider === 'vpstc') { $binding[] = app(VpsTcApi::class)->accountFingerprint(); }
        if (! $review) {
            $binding[] = [$vm->status, $vm->synced_at?->timestamp, $s->status, $s->suspended_at?->timestamp, $s->next_due_at?->timestamp,
                data_get($vm->meta, 'vpstc_supplier_due_at')];
        }
        return ($review ? 'portal-off:' : 'power-watch:').hash('sha256', json_encode($binding, JSON_THROW_ON_ERROR));
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $m)) { return null; }
        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }

    /** Per-cycle HUMAN observation. Never infer the switch from power, expiry or global credit preferences. */
    public function recordOff(int $service, string $parent, string $due): bool
    {
        $vm = $this->candidates()->where('provider', 'vpstc')->where('service_id', $service)->first();
        if (! $vm || (string) $vm->provider_ref !== $parent || ! $this->date($due)) { return false; }
        $r = $this->probe($vm);
        if (($r['due'] ?? null) !== $due || ! isset($r['vm'], $r['power'])) { return false; }
        return Cache::put($this->key($vm, true), [$due, $r['vm']], now()->addDays(32));
    }

    private function probe(CloudInstance $vm): array
    {
        $ref = (string) $vm->provider_ref;
        if (blank($ref) || ! filled($vm->ipv4)
            || CloudInstance::where('provider', $vm->provider)->where('provider_ref', $ref)->count() !== 1) { return []; }
        if ($vm->provider === 'vpstc') { return app(VpsTcClient::class)->inspectSubscription($vm); }
        if ($vm->provider === 'salad') {
            if ($ref !== 'sn-svc-'.$vm->service_id) { return []; }
            $group = app(SaladClient::class)->closedBillingState($ref);
            if (($group['ok'] ?? false) !== true) { return []; }
            if (($group['outcome'] ?? null) === 'stopped_empty' && ($group['state'] ?? null) === 'stopped'
                && ($group['instance_count'] ?? null) === 0) { return ['power' => 'off']; }
            return ($group['state'] ?? null) === 'running' ? ['power' => 'running'] : [];
        }
        if ($vm->provider === 'lightnode') {
            // Some driver versions only have serverStatus(), which can reconcile a pending operation.
            $driver = app(LightNodeClient::class);
            if (! method_exists($driver, 'radarPower')) { return []; }
            $state = $driver->radarPower($ref);
            return in_array($state, ['off', 'running'], true) ? ['power' => $state] : [];
        }
        // Only drivers with a pure detail read and a strict remote identity/stop receipt.
        if (! in_array($vm->provider, ['arvan', 'hetzner'], true)) { return []; }
        $row = app(CloudManager::class)->forInstance($vm)?->serverStatus($ref);
        if (! ($row['ok'] ?? false) || ($row['provider_ref'] ?? null) !== $ref
            || ($row['ipv4'] ?? null) !== $vm->ipv4) { return []; }
        return ['power' => match ($row['status'] ?? '') {
            'running' => 'running', 'off' => ($row['confirmed_power_off'] ?? false) === true ? 'off' : null,
            default => null,
        }];
    }

    public function observe(CloudInstance $vm): array
    {
        try { $r = $this->probe($vm); } catch (\Throwable) { $r = []; }
        $power = $r['power'] ?? null;
        $issues = [];
        if (! $power) { $issues[] = 'unknown'; }
        if ($vm->provider === 'arvan' && $vm->service->status === 'active' && $power === 'running'
            && in_array($vm->status, ['off', 'stopped'], true)) { $issues[] = 'resumed'; }
        if ($vm->service->status === 'suspended' && $power === 'running') { $issues[] = 'running'; }
        $due = $this->date($r['due'] ?? null);
        $invoice = $this->date($r['invoice'] ?? null);
        if ($vm->provider === 'vpstc') {
            $anchor = $this->date(data_get($vm->meta, 'vpstc_supplier_due_at'));
            if (! $due || ! $anchor) { $issues[] = 'unverified'; }
            elseif ($due !== $anchor) { $issues[] = $due > $anchor ? 'advanced' : 'short'; }
            if (($r['active'] ?? null) === false && $vm->service->status === 'active') { $issues[] = 'inactive'; }
            if (! isset($r['vm']) || ! $due || Cache::get($this->key($vm, true)) !== [$due, $r['vm']]) {
                $cutoff = $invoice && $due && $invoice <= $due ? $invoice : ($due ? Carbon::parse($due)->subDays(7)->toDateString() : null);
                $issues[] = ! $cutoff || $cutoff <= now('Europe/Istanbul')->addDays(3)->toDateString() ? 'urgent' : 'review';
            }
        }
        return compact('power', 'due', 'invoice', 'issues') + ['at' => now()->timestamp];
    }

    /** Existing authenticated guest only. No provider I/O or lifecycle writes under row locks. */
    public function confirmsArvanResume(CloudInstance $vm, Service $service): bool
    {
        if ($vm->provider !== 'arvan' || ! in_array($vm->status, ['off', 'stopped'], true)
            || $vm->service_id !== $service->id || $service->status !== 'active'
            || $service->suspended_at !== null || $service->hourlyBillingHeld()) {
            return false;
        }

        // Use the locked owner and instance, including their sync epoch, as in tick().
        $bound = (clone $vm)->setRelation('service', $service);
        try {
            $row = Cache::get($this->key($bound));
        } catch (\Throwable) {
            return false;
        }
        if (! is_array($row) || ! is_int($row['at'] ?? null)
            || ($row['power'] ?? null) !== 'running' || ($row['issues'] ?? null) !== ['resumed']) {
            return false;
        }
        // The audit throttles each identity for 240s, with a minute between worker ticks.
        $age = now()->timestamp - $row['at'];

        return $age >= 0 && $age <= 360;
    }

    /** Monitoring only. Never alter the billing clock or authoritative instance row. */
    public function runningDespiteOff(): array
    {
        $ids = [];
        foreach ($this->candidates()->where('provider', 'arvan')->whereIn('status', ['off', 'stopped'])->get() as $vm) {
            if (! $vm->service) { continue; }
            $row = Cache::get($this->key($vm));
            $age = now()->timestamp - (int) ($row['at'] ?? 0);
            if ($age >= 0 && $age <= 900 && ($row['power'] ?? null) === 'running') {
                $ids[$vm->id] = [(int) $vm->service_id, (int) $vm->service->customer_id, (string) $vm->provider_ref];
            }
        }
        return $ids;
    }

    public function tick(): int
    {
        return (int) Cache::lock('power-watch-worker', 240)->get(function () {
            $cursor = (int) Cache::get('power-watch-position', 0);
            $start = microtime(true);
            $batch = $this->candidates()->where('id', '>', $cursor)->limit(40)->get();
            if ($batch->isEmpty()) { $batch = $this->candidates()->limit(40)->get(); }
            $count = 0;
            foreach ($batch as $vm) {
                if (microtime(true) - $start >= 45) { break; }
                Cache::put('power-watch-position', $vm->id, 86400);
                if (! $vm->service) { continue; }
                $key = $this->key($vm);
                if (Cache::get($key.'.throttle')) { continue; }
                Cache::put($key, $this->observe($vm), 3600);
                Cache::put($key.'.throttle', true, 240);
                $count++;
            }
            return $count;
        });
    }

    public function receipts(): array
    {
        $rows = [];
        foreach ($this->candidates()->get() as $vm) {
            if (! $vm->service) { continue; }
            $row = Cache::get($this->key($vm));
            $age = now()->timestamp - (int) ($row['at'] ?? 0);
            $rows[$vm->id] = $age < 0 || $age > 900 || ! is_array($row['issues'] ?? null)
                ? ['issues' => ['stale']] : $row;
        }
        return $rows;
    }

    /** Local only. A stale or missing receipt is never green. */
    public function issues(): array
    {
        $result = [];
        foreach ($this->candidates()->get() as $vm) {
            if (! $vm->service) { continue; }
            $row = Cache::get($this->key($vm));
            $age = now()->timestamp - (int) ($row['at'] ?? 0);
            $issues = $age < 0 || $age > 900 || ! is_array($row['issues'] ?? null) ? ['stale'] : $row['issues'];
            if ($issues) { $result[$vm->service_id] = $issues; }
        }
        return $result;
    }
}
