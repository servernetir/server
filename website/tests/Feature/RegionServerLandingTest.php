<?php

namespace Tests\Feature;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class RegionServerLandingTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    public function test_country_hubs_preserve_their_market_and_separate_catalogues(): void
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
        $places = ['DE:Frankfurt','DE:Berlin','FI:Helsinki'];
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
            foreach (['germany' => 'de', 'finland' => 'fi'] as $slug => $code) {
                $path = $prefix.'/vps/'.$slug;
                $html = $this->get('https://servernet.cloud'.$path)->assertOk()->getContent();
                $other = $code === 'de' ? 'finland' : 'germany';
                foreach (['lang="'.$locale.'"', 'data-region-hero', 'id="pricing"', 'id="dedicated"',
                          $prefix.'/vps/'.$other, $prefix.'/dedicated/'.$slug.'#pricing',
                          $prefix.'/dedicated/auction?country='.$code, 'FAQPage',
                          e(trans('region.finder', [], $locale))] as $needle) {
                    self::assertStringContainsString($needle, $html, $path);
                }
                self::assertSame(1, preg_match_all('~<h1\b~i', $html), $path);
                if ($dir = getenv('REGION_SCREEN_DIR')) {
                    file_put_contents($dir.'/'.$locale.'-'.$slug.'.html', $html, LOCK_EX);
                }
            }
        }
    }
}
