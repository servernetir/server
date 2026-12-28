<?php

namespace App\Support;

use App\Models\Product;
use App\Models\Service;
use Illuminate\View\View;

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

    public static function supports(string $sku): bool
    {
        return self::plan($sku) !== null;
    }

    public static function summaryLink(string $sku): string
    {
        $url = lroute('order.summary', $sku);
        $locale = app()->getLocale();
        if (in_array($locale, InternationalMarket::PILOT_LOCALES, true) && self::plan($sku)
            && InternationalMarket::isSharedPageLocale($locale, 'contact')) {
            return url()->query($url, ['quote_lang' => $locale]);
        }

        return $url;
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

    /** Only decorate an already computed quote. No changes to sellable or blocked orders. */
    public static function present(View $view): View
    {
        $data = $view->getData();
        if (($data['sells'] ?? true) || ($data['iranPurchaseRestricted'] ?? false)
            || !request()->isMethod('GET') || !request()->routeIs('en.order.summary', 'tr.order.summary')) {
            return $view;
        }
        $sku = $data['product']->slug;
        $plan = self::plan($sku);
        if (!$plan || empty($data['rows'])) {
            return $view;
        }
        $rows = $data['rows'];
        $original = lroute('contact');
        foreach ($rows as $row) {
            if ($row['href'] !== $original || !in_array($row['cycle'], self::TERMS, true)) {
                return $view;
            }
        }

        $display = request()->query('quote_lang');
        if (request()->routeIs('en.order.summary') && in_array($display, InternationalMarket::PILOT_LOCALES, true)
            && InternationalMarket::isSharedPageLocale($display, 'contact')) {
            request()->attributes->set(LocalizedPublicDetails::class.'.locale', $display);
            app()->setLocale($display);
        }

        $contact = lroute('contact');
        foreach ($rows as $index => $row) {
            $rows[$index]['label'] = Service::labelFor($row['cycle']);
            $rows[$index]['href'] = url()->query($contact, [
                'hosting_plan' => $sku, 'term' => $row['cycle'],
            ]).'#ct-form';
            if ($row['cycle'] === $data['default']) {
                $defaultRow = $rows[$index];
            }
        }

        $name = self::label($plan);
        $schema = $data['schema'];
        $schema['name'] = $name;
        foreach ($schema['offers']['offers'] ?? [] as $i => $offer) {
            if (isset($rows[$i])) {
                $schema['offers']['offers'][$i]['name'] = $rows[$i]['label'];
            }
        }

        return $view->with([
            'schema' => $schema,
            'hostingQuote' => true,
            'rows' => $rows,
            'defaultRow' => $defaultRow ?? $rows[0],
            'metaTitle' => __('hosting-quote.title', ['plan' => $name]),
            'metaDesc' => __('hosting-quote.lead'),
        ]);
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
