<?php

namespace Tests\Feature;

use App\Services\Cloud\ManagedN8nCatalog;
use App\Services\Cloud\ManagedN8nSeo;
use App\Support\InternationalMarket;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class N8nMenuLanguageParityTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    public function test_n8n_uses_the_same_configurator_and_switcher_in_every_ready_language(): void
    {
        $this->enablePreview(InternationalMarket::PILOT_LOCALES);
        $this->mock(ManagedN8nCatalog::class, function ($mock): void {
            $mock->shouldReceive('cards')->andReturn([]);
            $mock->shouldReceive('enabled')->andReturn(false);
        });

        $copy = require resource_path('content/n8n-seo.php');
        $reference = Lang::get('n8n', [], 'en', fallback: false);
        foreach (self::LOCALES as $locale) {
            $path = $locale === 'fa' ? '/cloud/n8n' : '/'.$locale.'/cloud/n8n';
            $response = $this->get('https://servernet.cloud'.$path)->assertOk()->assertViewIs('pages.n8n');
            $response->assertSee($copy[$locale]['heading'])->assertSee('data-n8n-config', false);
            self::assertEqualsCanonicalizing(array_keys($reference), array_keys(Lang::get('n8n', [], $locale, fallback: false)));
            self::assertTrue(app(ManagedN8nSeo::class)->hasLocalizedCopy($locale));

            $document = new DOMDocument;
            self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
            $dom = new DOMXPath($document);
            self::assertSame($locale, $dom->evaluate('string(/html/@lang)'));
            self::assertSame(in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'));
            foreach (self::LOCALES as $target) {
                $destination = 'https://servernet.cloud'.($target === 'fa' ? '' : '/'.$target).'/cloud/n8n';
                self::assertGreaterThan(0.0, $dom->evaluate('count(//*[@id="header-wrap"]//nav[contains(@class,"lang-links")]/a[@href="'.$destination.'"])'), $path.' → '.$target);
                self::assertSame($destination, $dom->evaluate('string(//link[@rel="alternate" and @hreflang="'.$target.'"]/@href)'));
            }
        }

        self::assertSame('https://servernet.cloud/ar/cloud/n8n?country=DE', InternationalMarket::sharedHomeLink('ar', 'catalog', ['category' => 'cloud', 'slug' => 'n8n', 'country' => 'DE']));
        self::assertNotContains('https://servernet.cloud/ar/cloud/n8n', array_column(InternationalMarket::sitemapEntries(), 'loc'));
    }

    public function test_missing_copy_keeps_an_unpublished_locale_closed_and_compact_separate(): void
    {
        $this->enablePreview(['ru', 'ar']);
        $this->partialMock(ManagedN8nSeo::class, function ($mock): void {
            $mock->shouldReceive('hasLocalizedCopy')->with('ar')->andReturn(false);
        });

        $this->get('https://servernet.cloud/ar/cloud/n8n')->assertNotFound();
        $this->get('https://servernet.cloud/az/cloud/n8n')->assertOk()->assertViewIs('pages.international-market');
        self::assertSame(['az' => 'https://servernet.cloud/az/cloud/n8n'], InternationalMarket::alternateUrls('n8n', 'az'));
        self::assertSame(['fa', 'en', 'tr', 'ru'], array_keys(InternationalMarket::alternateUrls('n8n')));
    }

    private function enablePreview(array $locales): void
    {
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.home_only_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_home_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_n8n_locales' => $locales,
        ]);
    }
}
