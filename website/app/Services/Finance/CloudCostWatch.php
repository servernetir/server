<?php

namespace App\Services\Finance;

use App\Models\CloudInstance;
use App\Models\Customer;
use App\Services\Billing\ManagedVmBilling;
use Illuminate\Support\Facades\Schema;
use App\Models\Invoice;
use App\Models\InfraAsset;
use App\Services\Cloud\ArvanMonitoringHealth;
use App\Services\Cloud\CloudSuspensionAudit;
use Illuminate\Support\Carbon;

/** Current operational exposure only. Never settle or contact a provider during rendering. */
final class CloudCostWatch
{
    public function report(): array
    {
        $audit = app(CloudSuspensionAudit::class)->receipts();
        $monitor = app(ArvanMonitoringHealth::class)->inspect();
        $fleet = CloudInstance::where(function ($q) {
            $q->whereNotIn('status', ['deleted', 'terminated'])
                ->orWhereHas('service', fn ($s) => $s->whereIn('status', ['active', 'suspended']));
        })->with(['service.customer:id,code', 'service.cloudPlan'])->get();
        $managed = ManagedVmBilling::owners($fleet);
        $serviceIds = $fleet->pluck('service_id')->concat($managed->pluck('id'))->filter()->unique();
        $bills = Invoice::whereIn('service_id', $serviceIds)
            ->where('kind', 'service')->whereIn('status', ['paid', 'unpaid', 'partial', 'overdue'])
            ->latest('id')->get(['id','service_id','customer_id','status','paid','total','currency_code','due_at'])->groupBy('service_id');
        $rows = $internal = $ledger = $conflicts = [];
        $monthly = $missing = $exposed = 0;
        $key = static fn ($row) => $row->provider.'|'.$row->provider_ref;
        $links = $fleet->filter(fn ($vm) => filled($vm->provider_ref))->groupBy($key);
        $assets = Schema::hasTable('infra_assets')
            ? InfraAsset::get(['id', 'provider', 'provider_ref', 'role', 'name', 'provider_status',
                'service_id', 'customer_id', 'cost_eur_cents', 'link_state', 'ip_mismatch', 'last_seen_at', 'missing_since'])
                ->filter(fn ($asset) => filled($asset->provider_ref))->groupBy($key)
            : collect();
        // Customer codes protect manually delivered guests before a billing link is recorded.
        $names = $assets->flatten(1)->whereIn('role', InfraAsset::OWNED_ROLES)->pluck('name')->filter();
        $knownCodes = Customer::whereIn('code', $names)->pluck('code')->map(fn ($v) => strtolower($v))->flip();
        $today = now('Asia/Tehran')->toDateString();
        foreach ($fleet as $vm) {
            $s = $vm->service ?? $managed->get($vm->id);
            $id = $s?->id ?? $vm->service_id;
            $group = $assets->get($key($vm), collect());
            $unique = $links->get($key($vm), collect())->count() === 1 && $group->count() === 1;
            $asset = $unique ? $group->first() : null;
            $role = $asset && in_array($asset->role, InfraAsset::OWNED_ROLES, true);
            $pinned = $s?->isInternalInfrastructure() ?? false;
            $claim = data_get($vm->meta, 'billing_service_id') !== null;
            $unassigned = ! $s && $id === null && ! $claim;
            $consistent = $unassigned && $role && $this->unassignedAsset($asset, $knownCodes)
                && filled($vm->hostname) && strcasecmp($vm->hostname, (string) $asset->name) === 0;
            if ($pinned || $consistent) {
                $internal[] = $this->internalRow($asset, $vm, $s);
                continue;
            }
            $receipt = $audit[$vm->id] ?? [];
            $codes = $receipt['issues'] ?? [];
            if (($claim && ! $managed->has($vm->id)) || $role || $group->count() > 1
                || ($asset && (($asset->customer_id && $asset->customer_id !== $s?->customer_id)
                    || ($asset->service_id && $asset->service_id !== $id)))) {
                $codes[] = 'ownership';
            }
            if ($asset?->ip_mismatch) { $codes[] = 'address'; }
            $power = $receipt['power'] ?? null;
            $owned = $s && $s->customer;
            $due = $s?->next_due_at?->toDateString();
            $history = $owned ? ($bills[$id] ?? collect())->where('customer_id', $s->customer_id) : collect();
            $bill = $history->first();
            $suspended = $s?->status === 'suspended';
            if (! $owned) { $codes[] = 'orphan'; }
            if ($suspended) { $codes[] = 'hold'; }
            if ($s && $s->isDead() && ! in_array($vm->status, ['deleted', 'terminated'], true)) { $codes[] = 'closed'; }
            $running = $power === 'running' || (! $receipt && $vm->status === 'running');
            $uncovered = false;
            if ($owned && ! $s->isHourly() && ! $s->isInternalInfrastructure() && $s->price > 0) {
                if (! $bill && ! $s->isDead()) { $codes[] = 'no_bill'; }
                if ($running && $due && $due < $today && $bill && $bill->status !== 'paid' && $bill->total > $bill->paid) {
                    $codes[] = 'overdue';
                    $uncovered = true;
                }
                if ($due && $due >= $today && $history->contains('status', 'paid')
                    && ($suspended || in_array($vm->status, ['deleted','terminated','error'], true))) {
                    $codes[] = 'paid_check';
                }
            }
            $remote = $receipt['due'] ?? null;
            $expiry = data_get($vm->meta, 'provider_billing_observation.expires_at');
            if (! $remote && $expiry) {
                try { $remote = Carbon::parse($expiry)->toDateString(); } catch (\Throwable) { $codes[] = 'unverified'; }
            }
            if ($remote && $due && $remote < $due && ! $s->isHourly() && ! $s->isDead()) { $codes[] = 'short'; }
            if (isset($monitor['issues'][$id]) && $vm->provider === 'arvan') { $codes[] = 'monitor'; }
            $risk = $power === 'running' && ($uncovered || $suspended || ! $owned);
            if ($running && ! $power && ($uncovered || ! $owned || $s?->isDead())) { $codes[] = 'local_only'; }
            $cost = $s?->cloudPlan?->provider === $vm->provider ? (int) $s->cloudPlan->cost_eur_cents : 0;
            if ($risk) {
                $exposed++;
                if ($cost > 0) { $monthly += $cost; } else { $missing++; }
            }
            $priority = $risk || array_intersect($codes, ['advanced','short','paid_check','urgent','orphan','overdue']) ? 0 : ($codes === ['hold'] ? 2 : 1);
            $line = ['ref' => $vm->provider_ref, 'instance' => $vm->id, 'service' => $id, 'customer' => $owned ? $s->customer_id : null, 'provider' => $vm->provider,
                'state' => $s?->status, 'local' => $vm->status, 'receipt' => $receipt, 'monitor' => $monitor['issues'][$id] ?? null,
                'bill' => $bill, 'due' => $due, 'remote' => $remote, 'codes' => array_unique($codes),
                'risk' => $risk, 'priority' => $priority, 'cost' => $cost, 'managed' => $managed->has($vm->id),
                'mode' => $s?->billing_mode, 'observed' => $asset?->last_seen_at, 'snapshot' => $asset?->provider_status];
            $ledger[] = $line;
            if ($codes) { $rows[] = $line; }
        }
        // Include explicitly owned machines that have never had a local cloud row.
        foreach ($assets as $identity => $group) {
            if ($links->has($identity)) { continue; }
            foreach ($group as $asset) {
                if (! in_array($asset->role, InfraAsset::OWNED_ROLES, true)) { continue; }
                if ($group->count() === 1 && $this->unassignedAsset($asset, $knownCodes)) {
                    $internal[] = $this->internalRow($asset, null, null);
                } else {
                    $conflicts[] = $asset;
                }
            }
        }
        $internalMonthly = (int) collect($internal)->sum('cost');
        $internalMissing = collect($internal)->whereNull('cost')->count();
        usort($rows, fn ($a,$b) => [$a['priority'],$a['service']] <=> [$b['priority'],$b['service']]);
        return compact('rows', 'ledger', 'internal', 'conflicts', 'monthly', 'missing', 'exposed',
            'internalMonthly', 'internalMissing', 'monitor') + ['checked' => $fleet->count(), 'internal_count' => count($internal)];
    }

    private function unassignedAsset(InfraAsset $asset, $knownCodes): bool
    {
        $age = now()->timestamp - ($asset->last_seen_at?->timestamp ?? 0);
        // Fleet is scanned hourly. Stale, missing, reassigned or ambiguous assets need review.
        return $age >= 0 && $age <= 7200 && ! $asset->missing_since
            && $asset->customer_id === null && $asset->service_id === null
            && in_array($asset->link_state, InfraAsset::LEAKING_STATES, true)
            && filled($asset->name) && ! $knownCodes->has(strtolower($asset->name))
            && ! in_array($asset->provider_status, ['deleted', 'terminated'], true);
    }

    private function internalRow(?InfraAsset $asset, ?CloudInstance $vm, $service): array
    {
        $rate = (int) ($asset?->cost_eur_cents ?: ($service?->cloudPlan?->provider === $vm?->provider
            ? $service?->cloudPlan?->cost_eur_cents : null));
        $age = now()->timestamp - ($asset?->last_seen_at?->timestamp ?? 0);
        $current = $asset && ! $asset->missing_since && $age >= 0 && $age <= 7200
            && in_array($asset->link_state, InfraAsset::BILLABLE_STATES, true)
            && ! in_array($asset->provider_status, ['deleted', 'terminated'], true);
        $cost = $current && $rate > 0 && ! ($asset->provider === 'salad' && $asset->provider_status === 'off') ? $rate : null;

        return ['instance' => $vm?->id, 'service' => $service?->id, 'provider' => $vm?->provider ?? $asset?->provider,
            'ref' => $vm?->provider_ref ?? $asset?->provider_ref, 'name' => $asset?->name ?: $vm?->hostname,
            'role' => in_array($asset?->role, InfraAsset::OWNED_ROLES, true) ? $asset->role : 'internal',
            'state' => $current ? $asset->provider_status : 'unknown', 'observed' => $asset?->last_seen_at,
            'mismatch' => (bool) $asset?->ip_mismatch, 'cost' => $cost];
    }
}
