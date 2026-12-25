<?php

namespace Tests\Feature;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Support\InternationalMarket;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

class InternationalMarketSharedGpuTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    private const PATHS = ['fa' => '/gpu', 'en' => '/en/gpu', 'tr' => '/tr/gpu',
        'ru' => '/ru/gpu', 'az' => '/az/gpu', 'fr' => '/fr/gpu', 'ar' => '/ar/gpu'];

    private function enable(array $gpu = ['ru', 'az', 'fr', 'ar']): void
    {
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_home_locales' => ['ru', 'az', 'fr', 'ar'],
            'international-market.home_only_locales' => ['fr', 'ar'],
            'international-market.shared_hourly_locales' => ['ru', 'az', 'fr', 'ar'],
            'international-market.shared_gpu_locales' => $gpu,
        ]);
    }

    public function test_every_language_renders_the_real_gpu_page_with_all_languages_in_the_switcher(): void
    {
        $this->enable();
        $alternate = array_map(fn ($path) => url($path), self::PATHS) + ['x-default' => url('/gpu')];

        foreach (self::PATHS as $locale => $path) {
            $response = $this->get($path)->assertOk()->assertViewIs('pages.gpu');
            $dom = $this->dom($response->getContent());
            $this->assertSame($locale, $dom->evaluate('string(/html/@lang)'), $path);
            $this->assertSame(in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $path);
            $this->assertSame(url($path), $dom->evaluate('string(//head/link[@rel="canonical"]/@href)'), $path);
            $actual = [];
            foreach ($dom->query('//head/link[@rel="alternate" and @hreflang]') as $node) {
                $actual[$node->getAttribute('hreflang')] = $node->getAttribute('href');
            }
            $this->assertEquals($alternate, $actual, $path);

            // The top switcher offers every language, each pointing at its GPU page.
            $switcher = [];
            foreach ($dom->query('//div[contains(@class,"topbar")]//nav[contains(@class,"lang-links")]/a') as $node) {
                $switcher[] = $node->getAttribute('href');
            }
            $this->assertEqualsCanonicalizing(array_values(array_map(fn ($p) => url($p), self::PATHS)), $switcher, $path);

            $this->assertStringContainsString(trans('ui.gpu_h1', [], $locale), $dom->evaluate('string(//main//h1)'), $path);
            $this->assertStringContainsString(trans('gpu.faq_title', [], $locale), $dom->evaluate('string(//main)'), $path);
            $this->assertDoesNotMatchRegularExpression('~\b(?:ui|gpu|dedicated_gpu)\.[a-z][a-z0-9_.-]*~', $dom->evaluate('string(//main//section[@id="gpu-decision-guide"])'), $path);

            if (in_array($locale, ['ru', 'az', 'fr', 'ar'], true)) {
                $response->assertViewHas('marketFullHome', true);
                $this->assertSame(0, $dom->query('//main//a[starts-with(@href,"'.url('/'.$locale.'/account').'")]')->length);
            }
        }
    }

    public function test_catalog_compatibility_label_is_localized_without_changing_the_order_value(): void
    {
        $this->enable();
        $this->seedCatalogPricing();

        CloudLocation::firstOrCreate(
            ['code' => 'global-gpu'],
            ['country' => 'XX', 'is_active' => true, 'sort' => 1],
        );
        $common = [
            'provider' => 'salad',
            'provider_location' => 'global',
            'location_code' => 'global-gpu',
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
            'gpu_count' => 1,
            'is_interruptible' => true,
        ];
        $compatibility = 'Stable Diffusion Compatible';
        foreach (['compatibility' => $compatibility, 'rtx-4090' => 'RTX 4090'] as $slug => $model) {
            CloudPlan::create([
                'slug' => 'cv-8c-30g-100d-global-gpu-'.$slug,
                'provider_ref' => 'gc-'.$slug,
                'public_name' => $model,
                'gpu_model' => $model,
            ] + $common);
        }

        foreach (self::PATHS as $locale => $path) {
            $dom = $this->dom($this->get($path)->assertOk()->getContent());
            $card = '//form[@id="gpu-configure"]//input[@name="plan"]';
            $label = trans()->get('gpu.stable_diffusion_compatible', [], $locale, fallback: false);
            $this->assertStringContainsString('Stable Diffusion', $label, $locale);
            if ($locale !== 'en') {
                $this->assertNotSame($compatibility, $label, $locale);
            }
            $this->assertSame(
                $label,
                $dom->evaluate('string('.$card.'[@value="cv-8c-30g-100d-global-gpu-compatibility"]/@data-gpu)'),
                $locale,
            );
            $this->assertSame(
                'RTX 4090',
                $dom->evaluate('string('.$card.'[@value="cv-8c-30g-100d-global-gpu-rtx-4090"]/@data-gpu)'),
                $locale,
            );
        }
    }

    public function test_shared_hourly_page_switcher_lists_all_languages(): void
    {
        $this->enable();
        $links = InternationalMarket::switcher('international.ar.hourly');
        $this->assertSame(['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'], array_keys($links));
        $this->assertSame(url('/ru/vps/hourly'), $links['ru']);

        $html = $this->get('/ar/vps/hourly')->assertOk()->getContent();
        foreach (['ru', 'az', 'fr', 'en', 'tr'] as $locale) {
            $this->assertStringContainsString('href="'.url('/'.$locale.'/vps/hourly').'"', $html, $locale);
        }
    }

    public function test_compact_guide_stays_until_the_full_gpu_page_is_enabled(): void
    {
        $this->enable([]);
        $this->get('/ru/gpu')->assertOk()->assertViewIs('pages.international-market');
        $this->get('/fr/gpu')->assertNotFound();
        $this->assertFalse(InternationalMarket::isPublishedPath('/fr/gpu'));
    }

    public function test_sitemap_lists_each_shared_gpu_page_once(): void
    {
        $this->enable();
        $locs = array_column(InternationalMarket::sitemapEntries(), 'loc');
        foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
            $this->assertSame(1, count(array_keys($locs, url('/'.$locale.'/gpu'), true)), $locale);
            $this->assertTrue(InternationalMarket::isPublishedPath('/'.$locale.'/gpu'), $locale);
        }
    }

    private function dom(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($document);
    }
}
