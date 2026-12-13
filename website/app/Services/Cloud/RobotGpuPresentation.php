<?php

namespace App\Services\Cloud;

use App\Http\Controllers\Account\CloudStoreController;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\Product;
use Illuminate\Support\Facades\Schema;

/** Public, white-labelled physical GPU cards; no supplier identifiers or costs. */
final class RobotGpuPresentation
{
    public function cards(bool $allowOrderLinks = true): array
    {
        $rows = Schema::hasTable('cloud_plans') && Schema::hasColumn('cloud_plans', 'network_terms')
            ? CloudPlan::where('provider', 'hetzner-robot')->whereIn('provider_ref', RobotGpuCatalog::ids())
                ->get()->keyBy(fn (CloudPlan $plan) => $plan->provider_ref.'@'.$plan->location_code)
            : collect();
        $locations = Schema::hasTable('cloud_locations')
            ? CloudLocation::whereIn('code', ['fi-helsinki', 'de-falkenstein'])->get()->keyBy('code') : collect();
        $sales = app(RobotGpuSales::class);
        $pricing = app(CloudPricingSnapshot::class);
        $current = Schema::hasTable('settings') && $pricing->current('hetzner-robot');
        $eligibleIds = $allowOrderLinks && Schema::hasTable('cloud_plans') && Schema::hasColumn('cloud_plans', 'network_terms')
            ? CloudPlan::where('provider', 'hetzner-robot')->whereIn('provider_ref', RobotGpuCatalog::ids())
                ->sellable()->pluck('id')->all() : [];
        $tax = Schema::hasTable('settings') ? CloudStoreController::taxPercent() : 0;
        $cards = [];
        $locale = app()->getLocale();
        $useCatalogLocation = in_array($locale, ['ru', 'az', 'fr', 'ar'], true);
        foreach (RobotGpuCatalog::ids() as $id) {
            $spec = RobotGpuCatalog::specs($id);
            $offers = [];
            foreach ($spec['locations'] as $site) {
                $code = HetznerRobotClient::DC_MAP[$site]['code'];
                $plan = $rows->get($id.'@'.$code);
                // A quote can be displayed without implying a deliverable
                // order (owner hold or a product with only a rescue image).
                $verified = $plan && $plan->is_active && $plan->in_stock
                    && ! CloudPlan::providerIsDisabled('hetzner-robot') && $current && $sales->freshQuote($plan)
                    && ! in_array((int) $plan->id, CloudPricingSnapshot::excludedPlanIds(), true)
                    && (int) $plan->price_irt > 0;
                // Dedicated catalog prices already include the verified 31-day
                // supplier floor, currency conversion and markup. This is also
                // the exact undiscounted monthly checkout rounding; the public
                // price phase does not depend on deploying a payment controller.
                $month = $verified ? Product::roundUpToman((int) $plan->price_irt) : 0;
                $setup = $verified ? $plan->setupIrt() : 0;
                $first = $month + $setup;
                $first += (int) round($first * $tax / 100);
                $loc = $locations->get($code);
                $locationLabel = __('dedicated_gpu.location_'.$site);

                if (! $useCatalogLocation) {
                    $locationLabel = $loc?->label() ?: $locationLabel;
                } elseif (filled($manualLabel = $loc?->getAttribute('label_'.$locale))) {
                    $locationLabel = $manualLabel;
                }
                // These are fixed sites. A provider's raw city or a country
                // capital placeholder is not a localized name for this offer.
                $canOrder = $verified && in_array($plan->id, $eligibleIds, true);
                $offers[] = [
                    'location' => $locationLabel,
                    'monthly' => $month > 0 ? cloud_price($month) : null,
                    'setup' => $month > 0 ? cloud_price($setup) : null,
                    'first' => $month > 0 ? cloud_price($first) : null,
                    'delivery_unavailable' => $verified && ! $sales->freshPlan($plan),
                    'url' => $canOrder ? lroute('account.cloud.store', [
                        'location' => $code, 'plan' => $plan->slug, 'cycle' => 'monthly', 'billing_mode' => 'cycle',
                    ]) : null,
                ];
            }
            $cards[] = [
                'name' => 'BM-'.$spec['vcpu'].'-'.(int) ($spec['ram_mb'] / 1024),
                'gpu' => $spec['gpu_model'], 'count' => $spec['gpu_count'],
                'vram' => (int) ($spec['gpu_vram_mb'] / 1024), 'cores' => $spec['vcpu'],
                'cpu' => $spec['cpu_label'], 'ram' => (int) ($spec['ram_mb'] / 1024),
                'disk' => $spec['disk_label'], 'offers' => $offers,
            ];
        }
        return $cards;
    }
}
