<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Service;
use App\Services\Customer\IranSalesGate;
use App\Services\Customer\IranSalesVisibility;
use Illuminate\View\View;

/** Shared hosting uses the same signed order and paid provisioning queue in every language. */
final class HostingCheckout
{
    public static function family(string $sku): ?string
    {
        if (! preg_match('/\A(python|linux|wordpress|woocommerce|email|backup|windows|reseller-(?:wordpress|linux|windows|directadmin))-([1-9][0-9]?)\z/', $sku, $match)) {
            return null;
        }
        $plan = config('hosting.products.'.$match[1].'.plans.'.((int) $match[2] - 1));
        return is_array($plan) && filled($plan['name'] ?? null) && empty($plan['contact'])
            && empty($plan['quote']) && empty($plan['route']) ? $match[1] : null;
    }

    public static function managed(Product $product): bool
    {
        $family = self::family((string) $product->slug);
        return $family !== null && $family === $product->group
            && (str_starts_with($family, 'reseller-') ? $product->category === 'reseller'
                : in_array($product->category, ['shared', 'plesk', 'directadmin'], true));
    }

    /** Filter the public list by actual panel capacity. Recheck it at checkout. */
    public static function readyPlans(string $family, array $orderable): array
    {
        $ids = array_filter(array_keys($orderable), fn ($key) => self::family((string) $key) === $family);
        if (! $ids) {
            return [];
        }

        $result = [];
        $pools = [];
        foreach (Product::with('server')->whereIn('slug', $ids)->where('is_active', true)->get() as $row) {
            if (! self::managed($row) || blank($row->plan)) {
                continue;
            }
            $pool = $family === 'backup' ? $row->slug : json_encode([$row->hostingServerType(), $row->locations]);
            if ($pools[$pool] ??= self::available($row)) {
                $result[$row->slug] = $orderable[$row->slug];
            }
        }

        return $result;
    }

    public static function summaryLink(string $sku): string
    {
        $link = lroute('order.summary', $sku);
        $language = app()->getLocale();
        if (self::family($sku) && in_array($language, InternationalMarket::PILOT_LOCALES, true)) {
            return url()->query($link, ['panel_lang' => $language]);
        }

        return $link;
    }

    /** Language selection never changes the billing route, price, tax or eligibility. */
    public static function language(): ?string
    {
        $lang = request()->query('panel_lang', request()->query('quote_lang'));
        return request()->routeIs('en.order.summary', 'en.go.pay')
            && in_array($lang, InternationalMarket::PILOT_LOCALES, true) ? $lang : null;
    }

    public static function available(Product $product): bool
    {
        if (! $product->is_active || blank($product->plan)
            || (app()->getLocale() !== 'fa' && cloud_eur_rate() <= 0)) {
            return false;
        }

        foreach ($product->availableCountries() as $country) {
            if (IranSalesVisibility::allowsCountry($country) && ! IranSalesGate::blocks(auth('customer')->user(), $country)) {
                return true;
            }
        }

        return false;
    }

    /** Prices are already computed in the route's billing context. Reuse them verbatim. */
    public static function present(View $view): View
    {
        $data = $view->getData();
        $product = $data['product'];
        if (! self::managed($product)) {
            return $view;
        }

        $language = self::language();
        $rows = $data['rows'];
        $allowed = empty($data['iranPurchaseRestricted']) && self::available($product) && $rows !== [];
        foreach ($rows as $row) {
            $allowed = $allowed && $row['total'] > 0 && $row['grand'] > 0
                && in_array($row['cycle'], $product->orderCycles(), true);
        }
        foreach ($rows as $i => $row) {
            $params = ['sku' => $product->slug, 'cycle' => $row['cycle'], 'src' => 'order'];
            if ($language) {
                $params['panel_lang'] = $language;
            }
            $rows[$i]['href'] = $allowed ? lroute('go.pay', $params) : null;
        }
        if ($language) {
            request()->attributes->set(LocalizedPublicDetails::class.'.locale', $language);
            app()->setLocale($language);
        }

        $schema = $data['schema'];
        $name = $product->displayName();
        $schema['name'] = $name;
        foreach ($rows as $i => $row) {
            $label = Service::labelFor($row['cycle']);
            $rows[$i]['label'] = $label;
            if (isset($schema['offers']['offers'][$i])) {
                $schema['offers']['offers'][$i]['name'] = $label;
                $schema['offers']['offers'][$i]['availability'] = $allowed
                    ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';
            }
        }
        $requested = request()->query('term', 'monthly');
        $default = in_array($requested, array_column($rows, 'cycle'), true) ? $requested : $data['default'];

        return $view->with([
            'sells' => $allowed, 'hostingCheckout' => true, 'schema' => $schema, 'rows' => $rows,
            'default' => $default, 'defaultRow' => collect($rows)->firstWhere('cycle', $default) ?? $rows[0],
            'metaTitle' => __('ui.os_h1', ['name' => $name]), 'metaDesc' => __('hosting-store.delivery'),
        ]);
    }
}
