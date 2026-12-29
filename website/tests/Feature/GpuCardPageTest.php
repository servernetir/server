<?php

namespace Tests\Feature;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Support\InternationalMarket as Market;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

class GpuCardPageTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedCatalogPricing();
    }

    public function test_every_language_has_the_same_complete_copy(): void
    {
        $keys = array_keys(Arr::dot(require lang_path('en/gpu-card.php')));
        foreach (['fa', 'tr', ...Market::PILOT_LOCALES] as $locale) {
            $copy = Arr::dot(require lang_path($locale.'/gpu-card.php'));
            $this->assertSame($keys, array_keys($copy), $locale);
            $this->assertNotContains('', array_map('trim', $copy), $locale);
        }
        foreach (array_keys(config('gpu_cards')) as $card) {
            $this->assertContains('use.'.$card, $keys);
        }
    }

    public function test_unlisted_card_shows_no_price_and_unknown_card_is_not_found(): void
    {
        $this->get('/en/gpu/rtx-a6000')->assertOk()
            ->assertSee(__('gpu-card.unlisted', [], 'en'))->assertDontSee('?card=', false);
        $this->get('/gpu/rtx-9999')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/en/gpu/rtx-4090<', false);
    }

    public function test_price_comes_from_the_catalogue_and_the_order_page_opens_on_that_card(): void
    {
        $this->plan(['provider_ref' => 'gc-3060', 'slug' => 'cheaper', 'gpu_model' => 'RTX 3060 (12 GB)', 'price_eur_cents' => 1000, 'price_irt' => 1_000_000]);
        $plan = $this->plan();
        $hourly = $plan->hourlyIrt();
        $this->assertGreaterThan(0, $hourly);
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            $html = $this->get($prefix.'/gpu/rtx-4090')->assertOk()->getContent();
            app()->setLocale($locale);
            foreach ([1, 8, 24] as $hours) {
                $this->assertStringContainsString('<b>'.e(cloud_price($hourly * $hours)).'</b>', $html, $locale);
            }
            $this->assertStringContainsString('/gpu?card='.$plan->slug.'#gpu-configure', $html);
            $this->assertDoesNotMatchRegularExpression('/gpu-card\.[a-z]|:card|:vram|:price/', strip_tags(explode('<main', $html)[1]));
            $this->assertStringContainsString('BreadcrumbList', $html);
        }
        $this->get('/en/gpu?card='.$plan->slug)->assertOk()
            ->assertSee('<b id="gpu-selected-name" dir="ltr">RTX 4090 (24 GB)</b>', false)
            ->assertSee('/en/gpu/rtx-4090"', false)->assertDontSee('/en/gpu/rtx-5090"', false);
        $this->get('/en/gpu?card[]=x')->assertOk();
    }

    private function plan(array $over = []): CloudPlan
    {
        CloudLocation::firstOrCreate(
            ['code' => 'global-gpu'],
            ['country' => 'XX', 'is_active' => true, 'sort' => 1],
        );

        return CloudPlan::create(array_merge([
            'provider' => 'salad',
            'provider_ref' => 'gc-4090',
            'provider_location' => 'global',
            'location_code' => 'global-gpu',
            'public_name' => 'RTX 4090',
            'slug' => 'cv-8c-30g-100d-global-gpu-rtx-4090',
            'vcpu' => 8,
            'ram_mb' => 30720,
            'disk_gb' => 100,
            'disk_type' => 'ssd',
            'traffic_gb' => 0,
            'cpu_kind' => 'shared',
            'arch' => 'x86',
            'cost_eur_cents' => 4000,
            'price_eur_cents' => 6000,
            'price_irt' => 7_200_000,
            'is_active' => true,
            'in_stock' => true,
            'admin_disabled' => false,
            'gpu_model' => 'RTX 4090 (24 GB)',
            'gpu_count' => 1,
            'is_interruptible' => true,
        ], $over));
    }

}
