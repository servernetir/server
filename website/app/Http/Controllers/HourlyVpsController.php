<?php

namespace App\Http\Controllers;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Services\Cloud\CloudCountry;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * صفحهٔ فرودِ «سرور مجازی ساعتی» — /vps/hourly (fa / en / tr).
 *
 * ═══ چرا این صفحه وجود دارد ═══
 *
 * فروشِ ساعتی از مرداد ۱۴۰۵ یک محصولِ **واقعی و زنده** است (`CloudPlan::hourlyIrt()`،
 * مترِ `cloud:meter`، تیکِ «ساعتی» در فروشگاه)، ولی تا امروز هیچ صفحهٔ عمومی‌ای
 * نداشت: عبارتِ «سرور مجازی ساعتی» حتی یک بار در سایتِ بازاریابی نیامده بود.
 * Search Console همان عبارت را با ۷۵٪ CTR در جایگاهِ ۶ نشان می‌داد — با فقط ۴
 * نمایش در سه ماه، چون صفحه‌ای برای رتبه‌گرفتن نبود. رقبا (server.ir، آروان،
 * کلون، کایا) هر کدام صفحهٔ اختصاصی دارند.
 *
 * ═══ قاعده‌ها ═══
 *
 * ۱) **هیچ عددی این‌جا ساخته نمی‌شود.** نرخِ ساعتی، کفِ اعتبارِ شروع و قیمتِ
 *    ماهانه همه از همان مدلی می‌آیند که فروشگاه و مترِ ساعتی از آن می‌خوانند.
 *    اگر روزی ضریبِ ۷۲۰ یا کفِ ۲۴ ساعت عوض شود، این صفحه خودبه‌خود درست می‌مانَد.
 *
 * ۲) **کاتالوگِ خالی خطا نیست.** روی سرورِ مهاجرت‌نخورده یا پیش از همگام‌سازی،
 *    صفحه با متنِ توضیحی و لینک به فروشگاه بالا می‌آید، نه ۵۰۰.
 *
 * ۳) **سفیدبرچسبی.** هیچ نامِ زیرساختی به ویو نمی‌رسد (ستون‌های provider در
 *    `$hidden` مدل‌اند و این‌جا فقط اعدادِ نمایشی ساخته می‌شود).
 *
 * ۴) لینکِ خرید مستقیم به فروشگاهِ کنسول می‌رود با `billing_mode=hourly` تا
 *    تیکِ ساعتی از پیش خورده باشد — مشتری که از صفحهٔ «ساعتی» آمده نباید دوباره
 *    دنبالِ گزینهٔ ساعتی بگردد.
 */
class HourlyVpsController extends Controller
{
    /**
     * کارتِ «ارزان‌ترین سرور ساعتیِ هر کشور»: از **همهٔ** کشورهای دارای پلنِ ساعتیِ
     * زنده یک کارت (ایران اول، بعد به ترتیبِ نرخِ ساعتی). پیش‌تر فقط IR/DE/FI/NL
     * نشان داده می‌شد و کاربر خیال می‌کرد ساعتی فقط در دو کشور هست.
     */
    private const FEATURED_PER_COUNTRY = 1;

    /**
     * ماشین‌حساب: از هر کشور تا این تعداد پلنِ ساعتی با منابعِ متفاوت (vCPU/RAM)،
     * ارزان‌ترین اول — تا کاربر بتواند هر کشوری را با چند اندازه حساب کند.
     */
    private const CALCULATOR_PER_COUNTRY = 6;

    /** فروشگاهِ ساعتیِ بالای صفحه: از هر شهر تا این تعداد اندازهٔ متفاوت */
    private const STORE_PER_CITY = 6;

    /**
     * منطقهٔ هر کشور برای تب‌های فروشگاهِ ساعتی (همان دسته‌بندیِ فروشگاهِ کنسول).
     * کشورِ ناشناخته در «سایر» می‌افتد، پس کشورِ تازه بی‌صدا گم نمی‌شود.
     */
    private const REGIONS = [
        'me' => ['IR', 'TR', 'AE', 'SA', 'QA', 'KW', 'BH', 'OM', 'IQ', 'EG', 'IL', 'JO'],
        'eu' => ['DE', 'FI', 'FR', 'NL', 'GB', 'SE', 'AT', 'RU', 'BG', 'RO', 'GR', 'IT', 'ES', 'PT', 'PL', 'CZ', 'CH', 'IE', 'BE', 'DK', 'NO', 'HU', 'UA'],
        'asia' => ['SG', 'JP', 'KR', 'HK', 'TW', 'TH', 'VN', 'MY', 'ID', 'PH', 'KH', 'MM', 'NP', 'BD', 'IN', 'PK', 'CN'],
        'am' => ['US', 'CA', 'MX', 'BR', 'AR', 'CL', 'CO', 'EC', 'PE'],
    ];

    public function show(): View
    {
        // Reuse a single validated batch for this public catalogue only.
        // Leave legacy keys and last-known fallback to the normal pricing path.
        $rates = app(\App\Services\ExchangeRate::class);
        $batch = [];
        foreach (['USD', 'EUR', 'USDT', 'TRY'] as $currency) {
            $row = $rates->current($currency);
            if ($row !== null) {
                $batch[$currency] = $row;
            }
        }

        $started = false;
        try {
            return \App\Services\ExchangeRate::withPreparedRates($batch, function () use (&$started): View {
                $started = true;

                return $this->catalogue();
            });
        } catch (\InvalidArgumentException $exception) {
            // Never retry rendering when the exception came from the catalogue.
            if ($started) {
                throw $exception;
            }

            return $this->catalogue();
        }
    }

    private function catalogue(): View
    {
        $locale = app()->getLocale();
        $isFa = $locale === 'fa';

        $catalogRows = [];
        $unavailableCountries = [];
        $countries = [];     // iso => ردیفِ جدولِ نرخ‌ها
        $featured = [];      // کارت‌های نمونه
        $calcSamples = [];   // پلن‌های ماشین‌حساب (همهٔ کشورها، چند اندازه)
        $store = [];         // فروشگاهِ ساعتیِ بالای صفحه: کشور ← شهر ← اندازه‌ها
        $fromHourly = null;  // ارزان‌ترین نرخِ ساعتیِ کلِ کاتالوگ (برچسب)
        $fromHourlyRaw = 0;
        $minStart = null;    // کفِ اعتبارِ شروع برای ارزان‌ترین پلن (برچسب)
        $costExamples = [];
        $irCities = [];      // شهرهای ایران — برای پاسخِ «سرور ساعتی ایران دارید؟»

        if (Schema::hasTable('cloud_plans') && Schema::hasTable('cloud_locations')) {
            $allOffers = CloudPlan::sellable()->forStorefront()->orderBy('cost_eur_cents')->get();
            $selection = new \App\Services\Cloud\CloudOfferSelection;
            $offers = $allOffers->filter(fn (CloudPlan $p) => $p->supportsHourly() && ! $p->isMetal())
                ->groupBy('slug')->map(fn ($rows) => $selection->representative($rows, true))
                ->sortBy([['vcpu', 'asc'], ['ram_mb', 'asc'], ['disk_gb', 'asc']])->values();
            $locations = CloudLocation::query()
                ->where('is_active', true)
                ->orderBy('sort')
                ->orderBy('code')
                ->get()
                ->keyBy('code');

            $cheapestAll = null;
            $cheapestHourly = 0;
            $hourlyRates = [];

            foreach ($offers as $offer) {
                $loc = $locations->get($offer->location_code);

                if ($loc === null) {
                    continue;
                }

                $hourly = $offer->hourlyIrt();
                $hourlyRates[(int) $offer->getKey()] = $hourly;

                if ($hourly <= 0) {
                    continue;
                }

                $iso = strtoupper((string) $loc->country);

                if ($iso === '') {
                    continue;
                }

                if ($cheapestAll === null || $hourly < $cheapestHourly) {
                    $cheapestAll = $offer;
                    $cheapestHourly = $hourly;
                }

                if ($iso === 'IR') {
                    $city = $loc->cityLabel();

                    if ($city !== '' && ! in_array($city, $irCities, true)) {
                        $irCities[] = $city;
                    }
                }

                if (! isset($countries[$iso])) {
                    $countries[$iso] = [
                        'iso' => $iso,
                        'label' => $loc->countryLabel(),
                        'flag' => $loc->flagEmoji(),
                        'flag_svg' => $loc->flagSvg(),
                        'url' => CloudCountry::url($iso, $locations),
                        'plans' => 0,
                        'hourly_raw' => PHP_INT_MAX,
                        'hourly' => '',
                        'monthly' => '',
                        'ld_low' => null,
                        'ld_high' => null,
                    ];
                }

                $countries[$iso]['plans']++;

                // عددِ خامِ نشانه‌گذاری (ریال برای fa، یورو برای بقیه) برای AggregateOffer
                $ld = $isFa ? (int) schema_price_irr($hourly) : ($offer->hourlyEurCents() > 0 ? $offer->hourlyEurCents() / 100 : null);
                if ($ld !== null) {
                    $countries[$iso]['ld_low'] = $countries[$iso]['ld_low'] === null ? $ld : min($countries[$iso]['ld_low'], $ld);
                    $countries[$iso]['ld_high'] = $countries[$iso]['ld_high'] === null ? $ld : max($countries[$iso]['ld_high'], $ld);
                }

                if ($hourly < $countries[$iso]['hourly_raw']) {
                    $countries[$iso]['hourly_raw'] = $hourly;
                    $countries[$iso]['hourly'] = $this->hourlyLabel($offer, $locale, $hourly);
                    $countries[$iso]['monthly'] = $offer->priceLabel($locale);
                }
            }

            if ($cheapestAll !== null) {
                $fromHourly = $this->hourlyLabel($cheapestAll, $locale, $cheapestHourly);
                $fromHourlyRaw = $cheapestHourly;
                $minStart = $isFa
                    ? fa_num(number_format($cheapestHourly * CloudPlan::HOURLY_VPS_START_MIN_HOURS)).' تومان'
                    : '€'.number_format($cheapestAll->hourlyEurCents() * CloudPlan::HOURLY_VPS_START_MIN_HOURS / 100, 2);

                // Use the displayed plan quote in the current currency. Converting
                // the IRT total again can disagree with the rounded EUR hourly quote.
                foreach ([6, 24, 72] as $hours) {
                    $costExamples[$hours] = $isFa
                        ? fa_num(number_format($cheapestHourly * $hours)).' تومان'
                        : '€'.number_format($cheapestAll->hourlyEurCents() * $hours / 100, 2, '.', '');
                }
            }

            foreach ($allOffers as $offer) {
                $loc = $locations->get(\App\Models\CloudLocation::canonicalCode($offer->location_code));
                if (! $loc || $loc->country === 'XX') { continue; }
                $iso = strtoupper((string) $loc->country);
                if (isset($countries[$iso]) || isset($unavailableCountries[$iso])) { continue; }
                $unavailableCountries[$iso] = ['iso' => $iso, 'label' => $loc->countryLabel(),
                    'flag' => $loc->flagEmoji(), 'flag_svg' => $loc->flagSvg(),
                    'url' => CloudCountry::url($iso, $locations)];
            }

            // ایران اول (کاربرِ فارسی بیشتر همین را می‌خواهد)، بعد ارزان‌ترین‌ها
            uasort($countries, function (array $a, array $b) {
                if ($a['iso'] === 'IR') {
                    return -1;
                }
                if ($b['iso'] === 'IR') {
                    return 1;
                }

                return $a['hourly_raw'] <=> $b['hourly_raw'];
            });

            $featured = $this->featured($offers, $locations, $locale, $hourlyRates);
            $calcSamples = $this->featured($offers, $locations, $locale, $hourlyRates, self::CALCULATOR_PER_COUNTRY);
            $store = $this->store($offers, $locations, $locale, $hourlyRates, $countries);
            $monthlyOffers = $allOffers->groupBy('slug')->map(fn ($rows) => $selection->representative($rows));
            $catalogRows = app(\App\Services\Cloud\PublicVpsCatalog::class)->rows(
                offers: $monthlyOffers, hourlyOffers: $offers->keyBy('slug'), locations: $locations, hourlyRates: $hourlyRates,
            );
        }

        $countries = array_values($countries);

        return view('pages.vps-hourly', [
            'vpsRows' => $catalogRows,
            'costExamples' => $costExamples,
            'countries' => $countries,
            'unavailableCountries' => array_values($unavailableCountries),
            'featured' => $featured,
            'calcSamples' => $calcSamples,
            'store' => $store,
            'fromHourly' => $fromHourly,
            'fromHourlyRaw' => $fromHourlyRaw,
            'minStart' => $minStart,
            'minHours' => CloudPlan::HOURLY_VPS_START_MIN_HOURS,
            'irCities' => $irCities,
            'storeUrl' => lroute('account.cloud.store').'?billing_mode=hourly',
            'cloudUrl' => lroute('cloud.index'),
        ]);
    }

    /**
     * کارت‌های نمونه: از هر کشورِ اولویت‌دار که پلنِ زنده دارد، چند پلنِ ارزان
     * (از کوچک به بزرگ) با نرخِ ساعتی و لینکِ خریدِ ساعتی.
     *
     * @param  Collection<string, CloudPlan>  $offers
     * @param  Collection<string, CloudLocation>  $locations
     * @param  array<int, int>  $hourlyRates Rates computed once from CloudPlan::hourlyIrt().
     * @return array<int, array<string, mixed>>
     */
    private function featured($offers, $locations, string $locale, array $hourlyRates, int $perCountry = self::FEATURED_PER_COUNTRY): array
    {
        $isFa = $locale === 'fa';
        $byCountry = [];

        foreach ($offers as $offer) {
            $loc = $locations->get($offer->location_code);

            $hourly = $hourlyRates[(int) $offer->getKey()] ?? 0;

            if ($loc === null || $hourly <= 0) {
                continue;
            }

            $iso = strtoupper((string) $loc->country);

            if ($iso === '' || $iso === 'XX') {
                continue;
            }

            $byCountry[$iso][] = [$offer, $loc, $hourly];
        }

        // ارزان‌ترین نرخِ ساعتی اول؛ ایران همیشه کارتِ اول
        foreach ($byCountry as &$rows) {
            usort($rows, fn (array $a, array $b) => [$a[2], (int) $a[0]->price_irt] <=> [$b[2], (int) $b[0]->price_irt]);
        }
        unset($rows);

        uksort($byCountry, function (string $a, string $b) use ($byCountry) {
            if ($a === $b) {
                return 0;
            }
            if ($a === 'IR') {
                return -1;
            }
            if ($b === 'IR') {
                return 1;
            }

            return $byCountry[$a][0][2] <=> $byCountry[$b][0][2] ?: strcmp($a, $b);
        });

        $out = [];

        foreach ($byCountry as $rows) {
            // بیش از یک پلن در هر کشور: فقط اندازه‌های متفاوت (ارزان‌ترینِ هر vCPU/RAM)
            $seen = [];
            $rows = array_values(array_filter($rows, function (array $row) use (&$seen) {
                $size = $row[0]->vcpu.'/'.$row[0]->ram_mb;
                if (isset($seen[$size])) {
                    return false;
                }
                $seen[$size] = true;

                return true;
            }));
            $rows = array_slice($rows, 0, $perCountry);

            foreach ($rows as $pair) {
                /** @var CloudPlan $offer */
                [$offer, $loc, $hourly] = $pair;

                $out[] = [
                    'key' => $loc->code.'|'.$offer->slug,
                    'iso' => strtoupper((string) $loc->country),
                    'ram_mb' => (int) $offer->ram_mb,
                    'disk_type' => strtoupper((string) $offer->disk_type),
                    'hourly_minor' => $isFa ? $hourly : $offer->hourlyEurCents(),
                    'monthly_minor' => $isFa ? (int) $offer->price_irt : (int) $offer->price_eur_cents,
                    'country' => $loc->countryLabel(),
                    'flag' => $loc->flagEmoji(),
                    'flag_svg' => $loc->flagSvg(),
                    'city' => $loc->cityLabel() !== '' ? $loc->cityLabel() : $loc->countryLabel(),
                    'name' => $offer->storefrontName(),
                    'vcpu' => (int) $offer->vcpu,
                    'ram' => $offer->ramLabel(),
                    'disk' => $offer->diskLabel(),
                    'traffic' => $offer->trafficLabel($locale),
                    'unmetered' => $offer->hasUnmeteredTraffic(),
                    'cpu_kind' => $offer->cpuKindLabel($locale),
                    'hourly' => $this->hourlyLabel($offer, $locale, $hourly),
                    // عددِ خامِ نشانه‌گذاری: ریال برای fa (IRR = ریال، نه تومان)، یورو
                    // برای بقیه؛ نبودِ قیمتِ ارزی یعنی null و ویو Offer نمی‌سازد.
                    'ld_price' => $isFa
                        ? (int) schema_price_irr($hourly)
                        : ($offer->hourlyEurCents() > 0 ? $offer->hourlyEurCents() / 100 : null),
                    'monthly' => $offer->priceLabel($locale),
                    'min_start' => $isFa
                        ? fa_num(number_format($hourly * CloudPlan::HOURLY_VPS_START_MIN_HOURS)).' تومان'
                        : '€'.number_format($offer->hourlyEurCents() * CloudPlan::HOURLY_VPS_START_MIN_HOURS / 100, 2),
                    'buy_url' => lroute('account.cloud.store')
                        .'?location='.urlencode((string) $loc->code)
                        .'&plan='.urlencode((string) $offer->slug)
                        .'&billing_mode=hourly',
                    // همان پلن با صورت‌حسابِ ماهانه (الگوی لینکِ جدولِ پلن‌ها)
                    'monthly_url' => lroute('account.cloud.store')
                        .'?location='.urlencode((string) $loc->code)
                        .'&plan='.urlencode((string) $offer->slug)
                        .'&cycle=monthly',
                ];
            }
        }

        return $out;
    }

    /**
     * دادهٔ فروشگاهِ ساعتی: برای هر کشور (به همان ترتیبِ جدولِ نرخ‌ها) شهرها و در
     * هر شهر تا STORE_PER_CITY اندازهٔ متفاوت، ارزان‌ترین اول. همه‌چیز همین‌جا
     * ساخته می‌شود تا انتخابِ کشور/شهر/اندازه در صفحه بی‌درنگ و بی‌درخواست باشد.
     *
     * @param  array<string, array<string, mixed>>  $countries  ردیف‌های مرتب‌شدهٔ جدولِ کشورها
     * @return array<int, array<string, mixed>>
     */
    private function store($offers, $locations, string $locale, array $hourlyRates, array $countries): array
    {
        $isFa = $locale === 'fa';
        $store = [];

        foreach ($countries as $iso => $country) {
            $region = 'other';
            foreach (self::REGIONS as $key => $isos) {
                if (in_array($iso, $isos, true)) {
                    $region = $key;
                    break;
                }
            }
            $store[$iso] = [
                'iso' => $iso, 'label' => $country['label'], 'flag' => img_url($country['flag_svg'] ?? null), 'flag_svg' => $country['flag_svg'] ?? null,
                'url' => $country['url'], 'region' => $region, 'from' => $country['hourly'],
                'plans' => $country['plans'], 'cities' => [],
            ];
        }

        $rows = [];
        foreach ($offers as $offer) {
            $loc = $locations->get($offer->location_code);
            $hourly = $hourlyRates[(int) $offer->getKey()] ?? 0;
            $iso = $loc ? strtoupper((string) $loc->country) : '';
            if ($loc === null || $hourly <= 0 || ! isset($store[$iso])) {
                continue;
            }
            $rows[$iso][(string) $loc->code][] = [$offer, $loc, $hourly];
        }

        foreach ($rows as $iso => $cities) {
            foreach ($cities as $code => $cityRows) {
                usort($cityRows, fn (array $a, array $b) => [$a[2], (int) $a[0]->price_irt] <=> [$b[2], (int) $b[0]->price_irt]);
                $seen = [];
                $plans = [];
                foreach ($cityRows as [$offer, $loc, $hourly]) {
                    $size = $offer->vcpu.'/'.$offer->ram_mb;
                    if (isset($seen[$size]) || count($plans) >= self::STORE_PER_CITY) {
                        continue;
                    }
                    $seen[$size] = true;
                    $base = lroute('account.cloud.store').'?location='.urlencode($code).'&plan='.urlencode((string) $offer->slug);
                    $plans[] = [
                        'name' => $offer->storefrontName(),
                        'cpu' => (int) $offer->vcpu,
                        'ram' => $offer->ramLabel(),
                        'disk' => $offer->diskLabel(),
                        'traffic' => $offer->trafficLabel($locale),
                        'hourly' => $isFa ? $hourly : $offer->hourlyEurCents(),
                        'monthly' => $isFa ? (int) $offer->price_irt : (int) $offer->price_eur_cents,
                        'buy' => $base.'&billing_mode=hourly',
                        'buy_monthly' => $base.'&cycle=monthly',
                    ];
                }
                $first = $cityRows[0][1];
                $store[$iso]['cities'][] = [
                    'code' => $code,
                    'label' => $first->cityLabel() !== '' ? $first->cityLabel() : $first->countryLabel(),
                    'from' => $plans[0]['hourly'] ?? 0,
                    'plans' => $plans,
                ];
            }
            usort($store[$iso]['cities'], fn (array $a, array $b) => $a['from'] <=> $b['from']);
        }

        return array_values(array_filter($store, fn (array $c) => $c['cities'] !== []));
    }

    /** برچسبِ نرخِ ساعتی در ارزِ زبانِ جاری — همان منطقِ `priceLabel()` ولی برای ساعت */
    private function hourlyLabel(CloudPlan $offer, string $locale, int $hourlyIrt): string
    {
        if ($locale === 'fa') {
            return fa_num(number_format($hourlyIrt)).' تومان';
        }

        $cents = $offer->hourlyEurCents();

        // زیرِ یک سنت هم باید خوانا باشد: €0.007 نه €0.01 (که گران‌تر نشان می‌دهد)
        return $cents < 100
            ? '€'.rtrim(rtrim(number_format($cents / 100, 3, '.', ''), '0'), '.')
            : '€'.number_format($cents / 100, 2);
    }
}
