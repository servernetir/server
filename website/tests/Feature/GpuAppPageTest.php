<?php

namespace Tests\Feature;

use App\Http\Controllers\GpuAppController;
use App\Models\CloudImage;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\Setting;
use App\Services\Cloud\SaladClient;
use App\Support\InternationalMarket as Market;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

class GpuAppPageTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalogPricing();
        foreach (GpuAppController::APPS as $app) {
            CloudImage::create(['provider' => 'salad', 'key' => $app['key'], 'family' => $app['key'], 'kind' => 'app',
                'provider_ref' => SaladClient::APPS[$app['key']]['ref'], 'label' => $app['name'], 'arch' => 'x86', 'is_active' => true]);
        }
    }

    public function test_every_language_has_the_same_complete_copy(): void
    {
        $keys = array_keys(Arr::dot(require lang_path('en/gpu-app.php')));
        foreach (['fa', 'tr', ...Market::PILOT_LOCALES] as $locale) {
            $copy = Arr::dot(require lang_path($locale.'/gpu-app.php'));
            $this->assertSame($keys, array_keys($copy), $locale);
            $this->assertNotContains('', array_map('trim', $copy), $locale);
        }
        foreach (array_keys(GpuAppController::APPS) as $app) {
            $this->assertContains($app.'.title', $keys);
        }
    }

    public function test_page_without_cards_has_no_price_or_order_link_and_is_in_the_sitemap(): void
    {
        $this->get('/en/gpu/ollama')->assertOk()
            ->assertSee(__('gpu-app.unlisted', [], 'en'))->assertDontSee('?card=', false);
        $this->get('/gpu/unknown-app')->assertNotFound();
        $this->get('/llms.txt')->assertOk()->assertSee('/en/gpu/jupyter)', false)->assertSee('/en/gpu/rtx-4090)', false);
        $this->get('/sitemap.xml')->assertOk()
            ->assertSee('/en/gpu/ollama<', false)->assertSee('/en/gpu/comfyui<', false);
    }

    public function test_rows_come_from_the_catalogue_and_open_the_order_page_on_that_card_and_app(): void
    {
        $this->plan(['provider_ref' => 'gc-dear', 'slug' => 'dearer-12', 'gpu_model' => 'RTX 4070 (12 GB)', 'price_eur_cents' => 9000, 'price_irt' => 11_000_000]);
        $plan = $this->plan();
        $hourly = $plan->hourlyIrt();
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            foreach (array_keys(GpuAppController::APPS) as $app) {
                $html = $this->get($prefix.'/gpu/'.$app)->assertOk()->getContent();
                app()->setLocale($locale);
                $this->assertStringContainsString('<b>'.e(cloud_price($hourly)).'</b>', $html);
                $this->assertStringContainsString(e(cloud_price($hourly * 24)), $html);
                $this->assertStringContainsString('/gpu?card='.$plan->slug.'&amp;app='.$app.'#gpu-configure', $html);
                $this->assertStringNotContainsString('dearer-12', $html);
                $this->assertStringContainsString('"FAQPage"', $html);
                $this->assertDoesNotMatchRegularExpression('/gpu-app\.[a-z]|:model|:hours|:price/', strip_tags(explode('<main', $html)[1]));
                preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $blocks);
                foreach ($blocks[1] as $block) {
                    $this->assertIsArray(json_decode($block, true));
                    $this->assertStringNotContainsString(':model', $block);
                }
            }
        }
        $this->assertStringContainsString('14B', $this->get('/en/gpu/ollama')->getContent());
        foreach (array_keys(GpuAppController::APPS) as $app) {
            $this->assertMatchesRegularExpression('/name="image" value="gpu-'.$app.'"\s+checked/', $this->get('/en/gpu?card='.$plan->slug.'&app='.$app)->assertOk()->getContent());
        }
        $this->get('/en/gpu?app[]=x')->assertOk()->assertSee('/en/gpu/ollama"', false);
    }

    public function test_all_seven_languages_render_and_link_to_each_other(): void
    {
        config(['international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_menu_locales' => Market::PILOT_LOCALES]);
        $this->plan();
        foreach (array_keys(GpuAppController::APPS) as $app) {
            foreach (['fa', 'en', 'tr', ...Market::PILOT_LOCALES] as $locale) {
                $path = ($locale === 'fa' ? '' : '/'.$locale).'/gpu/'.$app;
                $html = $this->get('https://servernet.cloud'.$path)->assertOk()->getContent();
                $this->assertStringContainsString(e(__('gpu-app.'.$app.'.h1', [], $locale)), $html, $path);
                $this->assertStringContainsString('rel="canonical" href="https://servernet.cloud'.$path.'"', $html);
                $this->assertSame(7, preg_match_all('~hreflang="(?:fa|en|tr|ru|az|fr|ar)" href="https://servernet\.cloud[^"]*/gpu/'.$app.'"~', $html), $path);
                $this->assertDoesNotMatchRegularExpression('/gpu-app\.[a-z]|:model|:hours|:price/', strip_tags(explode('<main', $html)[1]));
            }
        }
    }

    public function test_paused_app_offers_no_order(): void
    {
        $this->plan();
        Setting::put('salad_ollama_sales_paused', '1');
        $this->get('/en/gpu/ollama')->assertOk()->assertDontSee('&amp;app=ollama', false);
        $this->get('/en/gpu/comfyui')->assertOk()->assertSee('&amp;app=comfyui', false);
    }

    public function test_vps_address_reaches_the_cloud_page_in_every_language(): void
    {
        foreach (['en', 'tr', ...Market::PILOT_LOCALES] as $locale) {
            $this->get('/'.$locale.'/vps')->assertStatus(301)->assertRedirect('/'.$locale.'/cloud');
        }
    }

    private function plan(array $over = []): CloudPlan
    {
        CloudLocation::firstOrCreate(['code' => 'global-gpu'], ['country' => 'XX', 'is_active' => true, 'sort' => 1]);

        return CloudPlan::create(array_merge([
            'provider' => 'salad', 'provider_ref' => 'gc-3060', 'provider_location' => 'global', 'location_code' => 'global-gpu',
            'public_name' => 'RTX 3060', 'slug' => 'cv-8c-30g-150d-global-gpu-rtx-3060-12-gb',
            'vcpu' => 8, 'ram_mb' => 30720, 'disk_gb' => 150, 'disk_type' => 'ssd', 'traffic_gb' => 0,
            'cpu_kind' => 'shared', 'arch' => 'x86', 'cost_eur_cents' => 4000, 'price_eur_cents' => 6000, 'price_irt' => 7_200_000,
            'is_active' => true, 'in_stock' => true, 'admin_disabled' => false,
            'gpu_model' => 'RTX 3060 (12 GB)', 'gpu_count' => 1, 'is_interruptible' => true,
        ], $over));
    }
}
