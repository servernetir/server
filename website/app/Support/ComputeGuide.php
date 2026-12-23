<?php

namespace App\Support;

use App\Http\Controllers\CryptoVpsController;
use App\Models\CloudLocation;
use App\Services\Cloud\CountryVpsEligibility;
use Illuminate\Support\Facades\Cache;

final class ComputeGuide
{
    public const REGIONS = ['DE', 'FI', 'TW', 'ID', 'EG'];

    public static function active(): bool
    {
        $locale = app()->getLocale();

        return in_array($locale, ['en', 'tr', 'az', 'ar', 'ru', 'fr'], true)
            && is_file(lang_path($locale.'/compute-guide.php'));
    }

    public static function cryptoUrl(): ?string
    {
        return CryptoVpsController::alternates()[app()->getLocale()] ?? null;
    }

    public static function destination(string $page): ?string
    {
        $locale = app()->getLocale();
        if (in_array($locale, InternationalMarket::PILOT_LOCALES, true)) {
            return InternationalMarket::isSharedPageLocale($locale, $page)
                ? InternationalMarket::url($locale, $page) : null;
        }

        return InternationalMarket::establishedSwitcher($page)[$locale] ?? null;
    }

    /** Short cache of ISO codes only. No cookie, URL, price or customer state. */
    public static function regions(?array $rows = null): array
    {
        $countries = $rows === null
            ? Cache::remember('compute-guide.countries.v1', 300, static fn () => app(CountryVpsEligibility::class)->countries())
            : array_fill_keys(array_column($rows, 'country'), true);
        $links = [];
        foreach (self::REGIONS as $iso) {
            $page = 'country'.strtolower($iso);
            if (isset($countries[$iso], InternationalMarket::countryPages()[$page])
                && ($url = self::destination($page))) {
                $links[$url] = CloudLocation::COUNTRIES[$iso][app()->getLocale()];
            }
        }

        return $links;
    }

    /** Preserve each catalogue permission. Only change the host and language of links that already exist. */
    public static function checkout(array $row): array
    {
        if (! self::active() || $row['country'] === 'IR' || empty($row['hourly_url']) || empty($row['monthly_url'])
            || ($row['hourly_eur_cents'] ?? 0) <= 0 || ! empty($row['verification_url'])) {
            return [];
        }
        $locale = app()->getLocale();
        $params = ['location' => $row['location'], 'plan' => $row['slug']];
        if ($locale === 'en' || (in_array($locale, InternationalMarket::PILOT_LOCALES, true)
            && ! in_array($locale, InternationalMarket::consoleStoreLocales(), true))) {
            $params['panel_lang'] = $locale;
        }

        return [
            'hourly' => console_lroute('account.cloud.store', $params + ['billing_mode' => 'hourly']),
            'monthly' => console_lroute('account.cloud.store', $params + ['cycle' => 'monthly']),
        ];
    }

    /** Exact displayed EUR amounts. Do not mix the provider's cost with the customer's quote. */
    public static function rates(array $row): array
    {
        $hour = $row['hourly_eur_cents'] ?? 0;
        $fx = cloud_eur_rate();
        if ($hour <= 0 || $fx <= 0 || empty($row['hourly_url']) || empty($row['monthly_url'])) {
            return [];
        }
        $month = (int) round($row['monthly'] / $fx * 100);

        return $month > 0 ? ['hourly' => $hour, 'monthly' => $month] : [];
    }

    public static function decimal(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /** One offer per visible time unit. Skip incomplete quotes instead of emitting a zero price. */
    public static function service(array $plans, string $url, array $copy): array
    {
        $offers = [];
        foreach ($plans as $plan) {
            foreach (self::rates($plan) as $mode => $cents) {
                $offers[] = [
                    '@type' => 'Offer',
                    'name' => $plan['city'].' · '.$plan['name'].' · '.$copy[$mode],
                    'url' => $url.'#plan-'.$plan['country'],
                    'priceSpecification' => [
                        '@type' => 'UnitPriceSpecification', 'priceCurrency' => 'EUR',
                        'price' => self::decimal($cents), 'unitCode' => $mode === 'hourly' ? 'HUR' : 'MON',
                    ],
                ];
            }
        }

        return [
            '@context' => 'https://schema.org', '@type' => 'Service', '@id' => $url.'#service',
            'name' => $copy['heading'], 'url' => $url, 'serviceType' => 'VPS',
            'provider' => ['@type' => 'Organization', 'name' => 'ServerNet'],
        ] + ($offers ? ['offers' => $offers] : []);
    }
}
