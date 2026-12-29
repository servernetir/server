<?php

namespace App\Support;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Services\Cloud\RobotAuction;
use App\Services\Cloud\RobotCpuOrders;
use Illuminate\Support\Facades\Schema;

/** A short, public comparison of standard Linux-ready servers, never auction stock. */
final class CountryDedicated
{
    public static function section(string $market): ?array
    {
        $iso = match (strtolower($market)) {
            'de', 'germany' => 'DE',
            'fi', 'finland' => 'FI',
            default => null,
        };
        if (!$iso) {
            return null;
        }

        $lang = app()->getLocale();
        $index = ['fa'=>0, 'en'=>1, 'tr'=>2, 'ru'=>3, 'az'=>4, 'fr'=>5, 'ar'=>6][$lang] ?? 1;
        $labels = RobotAuctionCopy::forLocale($lang) + array_map(static fn ($row) => $row[$index], [
            'headline' => ['سرور اختصاصی :country', 'Dedicated servers in :country', ':country fiziksel sunucuları', 'Выделенные серверы · :country', ':country fiziki serverləri', 'Serveurs dédiés · :country', 'خوادم مخصصة في :country'],
            'full' => ['همه مدل‌های اختصاصی', 'All dedicated models', 'Tüm fiziksel sunucular', 'Все модели серверов', 'Bütün fiziki serverlər', 'Tous les serveurs dédiés', 'جميع الخوادم المخصصة'],
            'entry' => ['شروع اقتصادی', 'Low monthly cost', 'Ekonomik', 'Низкая цена', 'Sərfəli seçim', 'Petit budget', 'تكلفة شهرية منخفضة'],
            'compute' => ['پردازش موازی', 'Parallel workloads', 'Paralel işlem', 'Параллельные задачи', 'Paralel emal', 'Calcul parallèle', 'المعالجة المتوازية'],
            'memory' => ['حافظه بیشتر', 'More memory', 'Daha fazla bellek', 'Больше памяти', 'Daha çox yaddaş', 'Plus de mémoire', 'ذاكرة أكبر'],
            'os' => ['سیستم‌عامل', 'OS', 'İşletim sistemi', 'ОС', 'Əməliyyat sistemi', 'Système', 'نظام التشغيل'],
        ]);
        $prefix = $lang === 'fa' ? '' : '/'.$lang;
        $slug = $iso === 'DE' ? 'germany' : 'finland';
        try {
            $offers = self::offers($iso);
        } catch (\Throwable $error) {
            // A dedicated catalogue outage must not take down the VPS catalogue.
            report($error);
            $offers = [];
        }

        return [
            'heading' => str_replace(':country', $labels[strtolower($iso)], $labels['headline']),
            'labels' => $labels,
            'offers' => $offers,
            'all' => $prefix.'/dedicated/'.$slug.'#pricing',
            'auction' => $prefix.'/dedicated/auction?country='.strtolower($iso),
        ];
    }

    private static function offers(string $iso): array
    {
        if (!Schema::hasTable('cloud_plans') || !Schema::hasTable('cloud_locations')
            || !app(RobotCpuOrders::class)->enabled()) {
            return [];
        }

        $locations = CloudLocation::whereCountry($iso)->where('is_active', true)->get()->keyBy('code');
        if ($locations->isEmpty()) {
            return [];
        }
        $catalog = app(RobotAuction::class);
        $plans = CloudPlan::query()->sellable(true)
            ->where('provider', 'hetzner-robot')->where('provider_ref', 'not like', 'market-%')
            ->whereIn('location_code', $locations->keys()->all())
            ->orderByDesc('synced_at')->orderByDesc('id')->get();

        $available = [];
        foreach ($plans as $plan) {
            $sku = (string) $plan->provider_ref;
            if (!RobotCpuOrders::supported($sku) || str_starts_with($sku, 'market-')
                || !$plan->provider_location || !$plan->isMetal() || $plan->isGpuPlan()) {
                continue;
            }

            // Both calls share the same proof-checked, request-local catalogue.
            // Use the exact disk description and distribution list from this order,
            // not the generic disk total, which can omit secondary drives.
            $quote = $catalog->standard($plan);
            if (empty($quote['url']) || $quote['price_irt'] < 1 || $quote['setup_irt'] < 0
                || !preg_match('~/account/robot-order/([0-9a-f]{32})$~D', (string) parse_url($quote['url'], PHP_URL_PATH), $id)) {
                continue;
            }
            $row = $catalog->lookup($id[1]);
            if (!$row || $row['country'] !== strtolower($iso) || $row['location_code'] !== $plan->location_code
                || $row['provider_ref'] !== $sku || $row['provider_location'] !== $plan->provider_location) {
                continue;
            }
            $images = array_intersect(['Debian 13 base', 'Debian 12 base', 'Ubuntu 24.04 LTS base'], $row['dist']);
            if (!$images) {
                continue;
            }

            $available[] = [
                'model' => $sku,
                'city' => $locations[$plan->location_code]->cityLabel(),
                'cpu' => trim(preg_replace('/\s+"[^"]+".*$/u', '', $row['cpu']) ?? $row['cpu']),
                'cores' => (int) $row['cores'],
                'ram' => (int) $row['ram'],
                'disk' => $row['disk'],
                'images' => implode(' · ', str_replace(' base', '', $images)),
                'monthly' => (int) $quote['price_irt'],
                'setup' => (int) $quote['setup_irt'],
                'url' => $quote['url'],
            ];
        }

        // Compare different hardware, not the same server in multiple cities.
        $byPrice = collect($available)->sortBy([
            ['monthly', 'asc'], ['setup', 'asc'], ['model', 'asc'], ['url', 'asc'],
        ])->unique('model');
        if ($byPrice->isEmpty()) {
            return [];
        }

        $entry = $byPrice->first();
        $picks = ['entry' => $entry];
        $compute = $byPrice->where('cores', '>', $entry['cores'])
            ->sortBy(static fn ($item) => $item['monthly'] / $item['cores'])->first();
        if ($compute) {
            $picks['compute'] = $compute;
        }
        $memory = $byPrice->where('ram', '>', max(array_column($picks, 'ram')))->first();
        if ($memory) {
            $picks['memory'] = $memory;
        }

        return $picks;
    }
}
