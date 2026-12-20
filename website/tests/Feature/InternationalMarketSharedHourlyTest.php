<?php

namespace Tests\Feature;

use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Support\InternationalMarket;
use Tests\Support\SeedsCatalogPricing;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternationalMarketSharedHourlyTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    private const PATHS = ['fa' => '/vps/hourly', 'en' => '/en/vps/hourly', 'tr' => '/tr/vps/hourly',
        'ru' => '/ru/vps/hourly', 'az' => '/az/vps/hourly', 'fr' => '/fr/vps/hourly', 'ar' => '/ar/vps/hourly'];

    private function enable(array $hourly = ['ru', 'az', 'fr', 'ar']): void
    {
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_home_locales' => ['ru', 'az', 'fr', 'ar'],
            'international-market.home_only_locales' => ['fr', 'ar'],
            'international-market.shared_hourly_locales' => $hourly,
        ]);
    }

    public function test_every_language_renders_the_real_hourly_page_with_reciprocal_alternates(): void
    {
        $this->enable();
        // The range control is rendered only with a priced, available hourly plan.
        $this->seedCatalogPricing();
        CloudLocation::create(['code' => 'de-frankfurt', 'country' => 'DE', 'city' => 'Frankfurt', 'is_active' => true, 'sort' => 1]);
        CloudPlan::create([
            'provider' => 'hetzner', 'provider_ref' => 'cx22', 'location_code' => 'de-frankfurt',
            'public_name' => 'CV-2-4', 'slug' => 'cv-2c-4g-40d-de',
            'vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40, 'disk_type' => 'nvme',
            'cost_eur_cents' => 379, 'price_eur_cents' => 570, 'price_irt' => 1440000,
            'is_active' => true, 'in_stock' => true,
        ]);
        $alternate = array_map(fn ($path) => url($path), self::PATHS) + ['x-default' => url('/vps/hourly')];

        foreach (self::PATHS as $locale => $path) {
            $response = $this->get($path)->assertOk()->assertViewIs('pages.vps-hourly');
            $dom = $this->dom($response->getContent());
            $this->assertSame($locale, $dom->evaluate('string(/html/@lang)'), $path);
            $this->assertSame(in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $path);
            $this->assertSame(url($path), $dom->evaluate('string(//head/link[@rel="canonical"]/@href)'), $path);
            $actual = [];
            foreach ($dom->query('//head/link[@rel="alternate" and @hreflang]') as $node) {
                $this->assertArrayNotHasKey($node->getAttribute('hreflang'), $actual, $path);
                $actual[$node->getAttribute('hreflang')] = $node->getAttribute('href');
            }
            $this->assertEquals($alternate, $actual, $path);
            $this->assertStringContainsString(trans('ui.hv_h1', [], $locale), $dom->evaluate('string(//main//h1)'), $path);
            $this->assertSame(1, $dom->query('//*[@id="hourly-range"]')->length, $path);
            $this->assertSame(1, $dom->query('//*[@id="linux-hourly-guide"]')->length, $path);
            $this->assertDoesNotMatchRegularExpression('~\b(?:ui|hourly|vps-catalog)\.[a-z][a-z0-9_.-]*~', $dom->evaluate('string(//main)'), $path);

            if (in_array($locale, ['ru', 'az', 'fr', 'ar'], true)) {
                $response->assertViewHas('marketFullHome', true);
                // Ordering and sign-in hand off to the English site.
                $this->assertSame('https://console.servernet.cloud/en/login?panel_lang='.$locale, $dom->evaluate('string(//a[@class="login-btn"]/@href)'));
                $this->assertSame(0, $dom->query('//main//a[starts-with(@href,"'.url('/'.$locale.'/account').'")]')->length);
            }
        }
    }

    public function test_compact_guide_stays_until_the_full_page_is_enabled(): void
    {
        $this->enable([]);
        $this->get('/ru/vps/hourly')->assertOk()->assertViewIs('pages.international-market');
        $this->get('/fr/vps/hourly')->assertNotFound();
        $this->get('/en/vps/hourly')->assertOk()->assertDontSee('hreflang="ru"', false);
    }

    public function test_sitemap_and_published_paths_include_shared_hourly_pages(): void
    {
        $this->enable();
        $locs = array_column(InternationalMarket::sitemapEntries(), 'loc');
        foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
            $this->assertSame(1, count(array_keys($locs, url('/'.$locale.'/vps/hourly'), true)), $locale);
            $this->assertTrue(InternationalMarket::isPublishedPath('/'.$locale.'/vps/hourly'), $locale);
        }
        $this->assertFalse(InternationalMarket::isPublishedPath('/fr/gpu'));
    }

    private function dom(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($document);
    }
}
