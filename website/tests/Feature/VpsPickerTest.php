<?php

namespace Tests\Feature;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class VpsPickerTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    public function test_every_store_city_and_size_keeps_its_own_rate_and_order_link(): void
    {
        Http::preventStrayRequests();
        $pilots = ['ru', 'az', 'fr', 'ar'];
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_home_locales' => $pilots,
            'international-market.shared_hourly_locales' => $pilots,
            'international-market.shared_countries_locales' => $pilots,
            'international-market.console_store_locales' => $pilots,
            'international-market.home_only_locales' => ['fr', 'ar'],
        ]);
        $this->seedCatalogPricing();
        $places = ['DE:Frankfurt','DE:Berlin','FI:Helsinki','US:Chicago','NL:Amsterdam',
            'GB:London','SE:Stockholm','FR:Paris','CA:Toronto','TR:Istanbul'];
        foreach ($places as $i => $place) {
            [$country, $city] = explode(':', $place);
            $code = strtolower($country.'-'.$city);
            CloudLocation::create(['code' => $code, 'country' => $country, 'city' => $city, 'is_active' => true, 'sort' => $i + 1]);
            for ($j = 1; $j <= 6; $j++) {
                CloudPlan::create([
                    'provider' => 'hetzner', 'provider_ref' => 'cx'.$i.'x'.$j,
                    'location_code' => $code, 'public_name' => 'CV-'.$j.'-'.($j * 2),
                    'slug' => 'cv-'.$j.'c-'.($j * 2).'g-40d-'.$code,
                    'vcpu' => $j, 'ram_mb' => $j * 2048, 'disk_gb' => 40, 'disk_type' => 'nvme',
                    'cost_eur_cents' => 300, 'price_eur_cents' => 570 * $j + $i * 20, 'price_irt' => 1440000 * $j + $i * 30000,
                    'is_active' => true, 'in_stock' => true,
                ]);
            }
        }
        foreach (['fa','en','tr',...$pilots] as $locale) {
            $prefix = $locale === 'fa' ? '' : '/'.$locale;
            foreach (['hourly','germany'] as $slug) {
                $path = $prefix.'/vps/'.$slug;
                $html = $this->get('https://servernet.cloud'.$path)->assertOk()->getContent();
                self::assertStringContainsString('lang="'.$locale.'"', $html, $path);
                self::assertStringContainsString('data-vps-size="8"', $html, $path);
                self::assertStringContainsString(e(trans('vps-picker.clear', [], $locale)), $html, $path);
                self::assertStringNotContainsString('vps-picker.', $html, $path);
                self::assertGreaterThan(8, substr_count($html, '<tr data-vps-row'), $path);
                if ($dir = getenv('VPS_PICKER_PREVIEW_DIR')) {
                    file_put_contents($dir.'/'.$locale.'-'.$slug.'.html', $html, LOCK_EX);
                }
                if ($slug !== 'hourly') continue;
                $config = function ($id) use ($html) {
                    self::assertSame(1, preg_match('~<script type="application/json" id="'.$id.'">(.*?)</script>~s', $html, $m));
                    return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
                };
                $store = $config('hourly-store-config');
                $calc = $config('hourly-explorer-config');
                $quotes = array_column($calc['plans'], null, 'url');
                self::assertCount(count($calc['plans']), $quotes);
                self::assertSame($store['minHours'], $calc['minHours']);
                self::assertSame($store['minor'], $calc['minor']);
                self::assertSame(60, count($quotes), $path);
                foreach ($store['countries'] as $country) {
                    foreach ($country['cities'] as $city) {
                        foreach ($city['plans'] as $plan) {
                            $q = $quotes[$plan['buy']] ?? null;
                            self::assertNotNull($q, $path);
                            self::assertSame($q['hourly'], $plan['hourly']);
                            self::assertSame($q['monthly'], $plan['monthly']);
                            self::assertSame($q['monthlyUrl'], $plan['buy_monthly']);
                            self::assertSame($q['city'], $city['label']);
                            self::assertSame($q['country'], $country['iso']);
                        }
                    }
                }
            }
        }
    }
}
