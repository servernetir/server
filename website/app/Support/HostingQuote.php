<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Service;

/** Presentation for public hosting quotes. The existing order policy owns eligibility and all amounts. */
final class HostingQuote
{
    private const TERMS = ['monthly', 'quarterly', 'semiannual', 'yearly'];

    /** Resolve the same catalogue index used by the hosting plan cards. */
    private static function plan(mixed $sku): ?array
    {
        if (!is_string($sku) || !preg_match('/\A(python|linux|wordpress|woocommerce|email|backup|windows)-([1-9][0-9]?)\z/', $sku, $m)) {
            return null;
        }
        $plan = config('hosting.products.'.$m[1].'.plans.'.((int) $m[2] - 1));
        if (!is_array($plan) || empty($plan['name']) || !is_string($plan['name'])) {
            return null;
        }

        return ['family' => $m[1], 'name' => $plan['name']];
    }

    /** Display only live, selectable monthly base prices. No estimate from annual discounts. */
    public static function pythonPrice(array $catalogue, array $orderable, array $restricted): ?string
    {
        $fa = app()->getLocale() === 'fa';
        if (($catalogue['billing'] ?? '') === 'yearly' || ($catalogue['quote_only'] ?? false)
            || (!$fa && cloud_eur_rate() <= 0)) {
            return null;
        }
        $min = null;
        foreach ($catalogue['plans'] ?? [] as $i => $plan) {
            $sku = 'python-'.($i + 1);
            if (!isset($orderable[$sku]) || isset($restricted[$sku]) || ($plan['iran_restricted'] ?? false)
                || ($plan['contact'] ?? false) || ($plan['quote'] ?? false) || isset($plan['route'])
                || !empty($plan['search_btn']) || !isset($plan['irt']) || ($plan['final_irt'] ?? false) !== true) {
                continue;
            }
            $amount = site_price_toman($plan);
            if ($amount > 0 && ($min === null || $amount < $min)) {
                $min = $amount;
            }
        }

        if ($min === null || (!$fa && round($min / cloud_eur_rate(), 2) <= 0)) {
            return null;
        }

        return cloud_price($min);
    }

    private static function label(array $plan): string
    {
        return __('hosting-quote.'.$plan['family']).' · '.$plan['name'];
    }

    /** Only catalogue identifiers and a fixed billing term may prefill the editable request. */
    public static function draft(): ?string
    {
        if (app()->getLocale() === 'fa' || !request()->isMethod('GET')) {
            return null;
        }
        $sku = request()->query('hosting_plan');
        $term = request()->query('term');
        if (!in_array($term, self::TERMS, true) || !($plan = self::plan($sku))
            || !Product::where('slug', $sku)->where('is_active', true)->exists()) {
            return null;
        }

        return __('hosting-quote.message', ['plan' => self::label($plan), 'term' => Service::labelFor($term)]);
    }
}
