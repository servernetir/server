<?php

namespace App\Http\Controllers;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Services\Cloud\PublicVpsCatalog;
use App\Services\Payment\CryptoIssuer;
use App\Support\InternationalMarket;
use App\Support\LocalizedPublicDetails;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

final class CryptoVpsController extends Controller
{
    /** Editorial shelf only. All pricing, languages and stock remain live. */
    private const FEATURED_CITIES = [
        'fi-helsinki', 'de-falkenstein', 'sg-singapore',
        'ar-buenos-aires', 'bd-dhaka', 'bh-bahrain',
    ];

    /** English is the international default. Omit unpublished translations. */
    public static function alternates(): array
    {
        $urls = [];
        foreach (['en', 'tr', ...InternationalMarket::PILOT_LOCALES] as $code) {
            if (in_array($code, InternationalMarket::PILOT_LOCALES, true)
                && ! InternationalMarket::isSharedHomeLocale($code)) {
                continue;
            }
            if (is_file(lang_path($code.'/crypto-vps.php'))) {
                $urls[$code] = route($code.'.vps.crypto');
            }
        }

        return $urls;
    }

    public function show(PublicVpsCatalog $catalog, CryptoIssuer $issuer): View
    {
        $locale = app()->getLocale();
        $links = self::alternates();
        abort_unless(isset($links[$locale]), 404);
        if (in_array($locale, InternationalMarket::PILOT_LOCALES, true)) {
            request()->attributes->set(LocalizedPublicDetails::class.'.locale', $locale);
        }

        // Compare one entry plan per location, with both order modes. The
        // catalogue already enforces availability, Iran rules and public names.
        $plans = [];
        foreach ($this->comparison($catalog) as $row) {
            if (! $row['hourly_url'] || ! $row['monthly_url'] || ! $row['hourly_label']
                || $row['country'] === 'IR' || isset($plans[$row['country']])) {
                continue;
            }
            $params = ['location' => $row['location'], 'plan' => $row['slug']];
            if ($locale === 'en' || (in_array($locale, InternationalMarket::PILOT_LOCALES, true)
                    && ! in_array($locale, InternationalMarket::consoleStoreLocales(), true))) {
                $params['panel_lang'] = $locale;
            }
            $row['hourly_url'] = console_lroute('account.cloud.store', $params + ['billing_mode' => 'hourly']);
            $row['monthly_url'] = console_lroute('account.cloud.store', $params + ['cycle' => 'monthly']);
            $plans[$row['country']] = $row;
            if (count($plans) === count(self::FEATURED_CITIES)) {
                break;
            }
        }

        // Cached rates and active networks only. Never reserve a wallet or
        // create a payment for public traffic. The invoice is authoritative.
        $networks = [];
        foreach ($issuer->available('IRT') as $asset) {
            $networks[] = $asset['asset'] === 'TRX' ? 'TRX · TRON' : $asset['asset'].' · '.$asset['network'];
        }

        return view('pages.crypto-vps', [
            'plans' => array_values($plans), 'networks' => $networks,
            'altUrls' => $links, 'cryptoLanguageUrls' => $links,
            'pageUrl' => $links[$locale], 'copy' => trans('crypto-vps'),
        ]);
    }
    /**
     * Avoid pricing every city on an uncached request. Select representatives
     * via the store's city API (including aliases), then use the same public
     * pruning and quotes. Never cache checkout links, prices or eligibility.
     */
    private function comparison(PublicVpsCatalog $catalog): array
    {
        if (! Schema::hasTable('cloud_locations') || ! Schema::hasTable('cloud_plans')) {
            return [];
        }

        $locations = CloudLocation::where('is_active', true)->get()->keyBy('code');
        if (array_diff(self::FEATURED_CITIES, $locations->keys()->all()) !== []) {
            return $catalog->rows(locations: $locations);
        }

        $monthly = collect();
        $hourly = collect();
        foreach (self::FEATURED_CITIES as $city) {
            $monthly = $monthly->union(CloudPlan::offers($city));
            $hourly = $hourly->union(CloudPlan::offers($city, hourly: true));
        }

        $rows = $catalog->rows(offers: $monthly, hourlyOffers: $hourly, locations: $locations);
        $countries = [];
        foreach ($rows as $row) {
            if ($row['country'] !== 'IR' && $row['hourly_url'] && $row['monthly_url'] && $row['hourly_label']) {
                $countries[$row['country']] = true;
            }
        }

        // If a location no longer has a suitable offer, find alternatives
        // in the complete catalogue rather than advertising unavailable plans.
        return count($countries) === count(self::FEATURED_CITIES)
            ? $rows : $catalog->rows(locations: $locations);
    }
}
