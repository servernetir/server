<?php

namespace App\Services\Cloud;

use App\Models\CloudPlan;
use Illuminate\Support\Facades\Schema;

/** Detect partially unavailable catalogues even while a valid peer plan is still on sale. */
class CatalogueQuarantineHealth
{
    /** Inventory evidence affects alerts and retries only. Keep the snapshot exclusions. */
    public static function pendingIds(bool $refresh = false): array
    {
        $ids = CloudPricingSnapshot::excludedPlanIds();
        if (! $ids || ! config('lightnode.public_pricing_enabled')) { return $ids; }
        $plans = CloudPlan::whereIn('id', $ids)->where('provider', 'lightnode')
            ->where('admin_disabled', false)->where('is_active', false);
        $candidates = (clone $plans)->get(['id', 'provider_location', 'provider_ref', 'in_stock']);
        if ($candidates->isEmpty()) { return $ids; }
        $key = 'lightnode:explicit-sold-out:v1';
        $proof = cache()->get($key);
        if ($refresh && ($proof['at'] ?? 0) <= now()->subMinutes(20)->timestamp) {
            try {
                $proof = ['at' => now()->timestamp, 'zones' => app(LightNodePublicPricing::class)->soldOutZones()];
                cache()->put($key, $proof, 2100);
            } catch (\Throwable) {
                cache()->forget($key);
                return $ids;
            }
        }
        $confirmed = [];
        foreach ($candidates as $plan) {
            if (! in_array($plan->provider_location, $proof['zones'] ?? [], true)
                || ! str_starts_with((string) $plan->provider_ref, $plan->provider_location.'|')) { continue; }
            if ($plan->in_stock && $refresh) {
                if (! (clone $plans)->whereKey($plan->id)->where('provider_ref', $plan->provider_ref)
                    ->where('provider_location', $plan->provider_location)->update(['in_stock' => false])) { continue; }
            } elseif ($plan->in_stock) { continue; }
            $confirmed[] = $plan->id;
        }
        return array_values(array_diff($ids, $confirmed));
    }

    /** @return array<string,array{quarantined:int,sellable:int}> Local data only; never reopens sales. */
    public function snapshot(): array
    {
        if (! Schema::hasTable('cloud_plans') || ! app(CloudPricingSnapshot::class)->current()) {
            return [];
        }

        $ids = self::pendingIds();
        if ($ids === []) {
            return [];
        }

        $quarantined = CloudPlan::query()->whereIntegerInRaw('id', $ids)
            ->where('admin_disabled', false)
            ->whereNotIn('provider', CloudPlan::disabledProviders())
            ->selectRaw('provider, count(*) as n')->groupBy('provider')->pluck('n', 'provider');
        if ($quarantined->isEmpty()) {
            return [];
        }

        $sellable = CloudPlan::sellable()->whereIn('provider', $quarantined->keys()->all())
            ->selectRaw('provider, count(*) as n')->groupBy('provider')->pluck('n', 'provider');
        $manager = app(CloudManager::class);
        $result = [];
        foreach ($quarantined as $provider => $count) {
            // Full outages have their own alert. A partial failure must not be
            // lost merely because one independently verified peer is still valid.
            $peers = (int) ($sellable[$provider] ?? 0);
            if ($peers > 0 && $manager->driver($provider)?->isConfigured()) {
                $result[$provider] = ['quarantined' => (int) $count, 'sellable' => $peers];
            }
        }
        ksort($result);

        return $result;
    }
}
