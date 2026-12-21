<?php

namespace App\Services\Finance;

use App\Models\CloudInstance;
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
        })->with(['service.customer:id', 'service.cloudPlan'])->get();
        $bills = Invoice::whereIn('service_id', $fleet->pluck('service_id')->filter()->unique())
            ->where('kind', 'service')->whereIn('status', ['paid', 'unpaid', 'partial'])
            ->latest('id')->get(['id','service_id','customer_id','status','paid','total','currency_code','due_at'])->groupBy('service_id');
        $rows = [];
        $internal = [];
        $monthly = $missing = $exposed = $internalMonthly = 0;
        $assetRoles = InfraAsset::query()
            ->whereIn('provider', $fleet->pluck('provider')->unique())
            ->whereIn('provider_ref', $fleet->pluck('provider_ref')->filter()->unique())
            ->get(['provider', 'provider_ref', 'role', 'name', 'provider_status', 'cost_eur_cents'])
            ->keyBy(fn ($asset) => $asset->provider.'|'.$asset->provider_ref);
        $today = now('Asia/Tehran')->toDateString();
        foreach ($fleet as $vm) {
            $s = $vm->service;
            $id = $vm->service_id;
            $asset = $assetRoles->get($vm->provider.'|'.$vm->provider_ref);
            $internalOwner = ($s && $s->isInternalInfrastructure())
                || ($asset && in_array($asset->role, InfraAsset::OWNED_ROLES, true));
            if ($internalOwner) {
                $internalCost = (int) ($asset?->cost_eur_cents
                    ?: ($s?->cloudPlan?->provider === $vm->provider ? $s->cloudPlan->cost_eur_cents : 0));
                $internal[] = [
                    'instance' => $vm->id,
                    'service' => $id,
                    'provider' => $vm->provider,
                    'name' => $asset?->name ?: $vm->hostname,
                    'role' => $asset?->role ?: 'internal',
                    'state' => $vm->status,
                    'cost' => $internalCost,
                ];
                $internalMonthly += $internalCost;
                continue;
            }
            $receipt = $audit[$vm->id] ?? [];
            $codes = $receipt['issues'] ?? [];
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
            if (! $codes) { continue; }
            $risk = $power === 'running' && ($uncovered || $suspended || ! $owned);
            if ($running && ! $power && ($uncovered || ! $owned || $s?->isDead())) { $codes[] = 'local_only'; }
            $cost = $s?->cloudPlan?->provider === $vm->provider ? (int) $s->cloudPlan->cost_eur_cents : 0;
            if ($risk) {
                $exposed++;
                if ($cost > 0) { $monthly += $cost; } else { $missing++; }
            }
            $priority = $risk || array_intersect($codes, ['advanced','short','paid_check','urgent','orphan','overdue']) ? 0 : ($codes === ['hold'] ? 2 : 1);
            $rows[] = ['instance' => $vm->id, 'service' => $id, 'customer' => $owned ? $s->customer_id : null, 'provider' => $vm->provider,
                'state' => $s?->status, 'local' => $vm->status, 'receipt' => $receipt, 'monitor' => $monitor['issues'][$id] ?? null,
                'bill' => $bill, 'due' => $due, 'remote' => $remote, 'codes' => array_unique($codes),
                'risk' => $risk, 'priority' => $priority, 'cost' => $cost];
        }
        usort($rows, fn ($a,$b) => [$a['priority'],$a['service']] <=> [$b['priority'],$b['service']]);
        return compact('rows','internal','monthly','missing','exposed','internalMonthly','monitor') + ['checked' => $fleet->count(), 'internal_count' => count($internal)];
    }
}
