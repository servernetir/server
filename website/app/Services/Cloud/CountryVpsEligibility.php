<?php

namespace App\Services\Cloud;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use Illuminate\Support\Facades\Schema;

/** Real country stock for public marketing and sitemaps, independent of visitor access. */
class CountryVpsEligibility
{
    /** @return array<string, true> */
    public function countries(): array
    {
        if (! Schema::hasTable('cloud_locations') || ! Schema::hasTable('cloud_plans')) {
            return [];
        }

        // A raw sellable row is insufficient: bare metal, GPU locations and
        // unusable monthly quotes are not VPS shelves. Never use gated rows here.
        $monthlyQuotes = app(CloudPublicQuote::class);
        $paused = $this->pricingPaused();
        $plans = $paused ? $this->plansHeldByPricing() : CloudPlan::query()->sellable()->get();
        $sellableLocs = $plans
            ->filter(fn (CloudPlan $plan) => ! $plan->isMetal()
                && ($paused || $monthlyQuotes->monthlyPrice($plan) > 0))
            ->pluck('location_code')->unique()->all();

        $countries = [];
        foreach (CloudLocation::where('is_active', true)
            ->whereIn('code', $sellableLocs)->get(['code', 'country']) as $location) {
            if (CloudLocation::isGpuCode((string) $location->code)) {
                continue;
            }
            $iso = strtoupper(trim((string) $location->country));
            if (CloudCountry::marketingSlug($iso) !== null) {
                $countries[$iso] = true;
            }
        }

        return $countries;
    }

    /**
     * An expired exchange rate hides every cloud quote at once. That is an outage of
     * prices, not of stock: dropping the pages from search for it costs weeks of recrawling.
     */
    public function pricingPaused(): bool
    {
        return ! app(CloudPricingSnapshot::class)->current();
    }

    /** Whether an empty shelf should stay indexable until prices return. */
    public function heldByPricing(string $iso): bool
    {
        return $this->pricingPaused() && isset($this->countries()[strtoupper($iso)]);
    }

    /** Everything the sales scope requires except a current exchange rate. Never used to sell. */
    private function plansHeldByPricing(): \Illuminate\Support\Collection
    {
        $snapshot = app(CloudPricingSnapshot::class);
        $off = [...CloudPlan::disabledProviders(), ...$snapshot->excludedProviders()];
        if (! app(VpsTcSales::class)->enabled()) {
            $off[] = 'vpstc';
        }

        return CloudPlan::query()
            ->whereNotIn('id', CloudPricingSnapshot::excludedPlanIds())
            ->where(fn ($q) => $q->where('provider', '!=', 'proxmox')
                ->orWhere('provider_ref', 'not like', ManagedN8nIranCatalog::PREFIX.'%'))
            ->where('is_active', true)->where('in_stock', true)->where('admin_disabled', false)
            ->where('cost_eur_cents', '>', 0)->where('price_irt', '>', 0)
            ->whereNotIn('provider', array_unique($off))
            ->get();
    }
}
