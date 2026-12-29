<?php

namespace App\Http\Controllers;

use App\Models\CloudLocation;
use App\Services\Cloud\CountryLandingSeo;
use App\Services\Cloud\CountryVpsEligibility;
use App\Services\Cloud\PublicVpsCatalog;
use App\Support\InternationalMarket;
use Illuminate\View\View;

class CountryVpsController extends Controller
{
    public function show(string $iso): View
    {
        abort_unless(isset(CloudLocation::COUNTRIES[$iso]) && $iso !== 'XX', 404);

        // This is a public price shelf, not an ordering authorization decision.
        // Keep its locale rule independent of the legacy purchase-navigation helper.
        abort_if($iso === 'IR' && app()->getLocale() !== 'fa', 404);
        $rows = app(PublicVpsCatalog::class)->rows($iso);
        $catalogRestricted = false;
        $indexable = $rows !== [] || app(CountryVpsEligibility::class)->heldByPricing($iso);
        $url = \App\Services\Cloud\CloudCountry::url($iso);
        $country = CloudLocation::COUNTRIES[$iso][app()->getLocale()] ?? CloudLocation::COUNTRIES[$iso]['en'];
        $items = [];
        $rate = cloud_eur_rate();
        foreach ($rows as $row) {
            $price = app()->getLocale() === 'fa' ? schema_price_irr($row['monthly'])
                : ($rate > 0 ? round($row['monthly'] / $rate, 2) : null);
            if ($price === null || $price <= 0) { continue; }
            $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'item' => [
                '@type' => 'Service', 'name' => $row['name'].' — '.$country.' — '.$row['city'],
                'offers' => ['@type' => 'Offer', 'price' => $price,
                    'priceCurrency' => app()->getLocale() === 'fa' ? 'IRR' : 'EUR',
                    'url' => $url, 'availability' => 'https://schema.org/InStock'],
            ]];
        }

        $page = 'country'.strtolower($iso);
        $alternates = isset(InternationalMarket::countryPages()[$page]) && InternationalMarket::sharedPageLocales($page) !== []
            ? ['altUrls' => InternationalMarket::sharedPageAlternateUrls($page)] : [];

        return view('pages.vps-country', $alternates + [
            'iso' => $iso,
            'country' => $country,
            'flag' => CloudLocation::COUNTRIES[$iso]['flag'],
            'flag_svg' => CloudLocation::flagSvgFor($iso),
            'seo' => app(CountryLandingSeo::class)->content($iso, catalogRestricted: $catalogRestricted),
            'catalogRestricted' => $catalogRestricted,
            'indexable' => $indexable,
            'vpsRows' => $rows,
            'ld' => [
                'list' => ['itemListElement' => $items],
                'crumbs' => ['itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => __('ui.brand'), 'item' => lroute('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => __('vps-catalog.catalog'), 'item' => lroute('cloud.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $country, 'item' => $url],
                ]],
            ],
        ]);
    }
}
