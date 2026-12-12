<?php

namespace Tests\Feature;

use App\Support\InternationalMarket as Market;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuProductLanguagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unavailable_translations_are_not_advertised(): void
    {
        config(['international-market.home_only_locales' => ['fr']]);
        $url = 'https://servernet.cloud/fr/hosting/linux';
        $this->get($url)->assertNotFound();
        config(['international-market.shared_products_locales' => ['fr'], 'hosting.products.linux.fr.hero_d' => '']);
        $this->get($url)->assertNotFound();
        self::assertNotContains($url, array_column(Market::sitemapEntries(), 'loc'));
        self::assertSame('https://servernet.cloud/en/hosting/linux', Market::sharedHomeLink('fr', 'hosting', 'linux'));
        $this->get('https://servernet.cloud/fr/hosting/windows')->assertOk();
    }

    public function test_country_pages_keep_localized_copy_and_exclude_iran(): void
    {
        config(['international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_countries_locales' => Market::PILOT_LOCALES]);
        self::assertNotEmpty(Market::countryPages());
        foreach (Market::PILOT_LOCALES as $locale) {
            $this->get('https://servernet.cloud/'.$locale.'/vps/iran')->assertNotFound();
        }
        foreach (Market::countryPages() as $page => $definition) {
            $links = Market::sharedPageAlternateUrls($page);
            self::assertCount(7, $links);
            foreach ($links as $locale => $link) {
                $response = $this->get($link)->assertOk()->assertViewIs('pages.vps-country');
                $doc = new DOMDocument;
                $doc->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                $dom = new DOMXPath($doc);
                self::assertSame($locale, $dom->evaluate('string(/html/@lang)'), $link);
                self::assertSame('noindex,follow', $dom->evaluate('string(//meta[@name="robots"]/@content)'), $link);
                self::assertStringContainsString($response->viewData('country'), $dom->evaluate('string(//main//h1)'), $link);
                foreach ($links as $lang => $url) {
                    self::assertGreaterThan(0, $dom->evaluate('count(//nav[contains(@class,"lang-links")]/a[@href="'.$url.'"])'), $link.' '.$lang);
                }
                if (in_array($locale, Market::PILOT_LOCALES, true)) {
                    self::assertSame($link, Market::sharedHomeLink($locale, 'catalog', $definition['params']));
                }
            }
        }
    }

    public function test_storage_links_use_the_real_catalog(): void
    {
        config(['international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_storage_locales' => Market::PILOT_LOCALES]);
        $this->get('https://servernet.cloud/fr/cloud/object-storage')->assertOk();
        foreach (Market::storagePages() as $page => $definition) {
            $links = Market::sharedPageAlternateUrls($page);
            self::assertCount(7, $links);
            foreach ($links as $locale => $url) {
                $response = $this->get($url)->assertOk()->assertViewIs('pages.storage-catalog');
                $response->assertSeeText(trans('storage.'.$definition['storage'].'_title', [], $locale));
                foreach ($links as $target => $destination) {
                    $response->assertSee('hreflang="'.$target.'" href="'.$destination.'"', false);
                }
                if (in_array($locale, Market::PILOT_LOCALES, true)) {
                    self::assertSame($url, Market::sharedHomeLink($locale, 'catalog', ['category' => 'cloud', 'slug' => $definition['storage']]));
                }
            }
        }
    }

    public function test_product_labels_match_in_all_languages(): void
    {
        $base = require base_path('lang/en/product-labels.php');
        foreach (array_keys(Market::LANGUAGES) as $locale) {
            $labels = require base_path("lang/$locale/product-labels.php");
            self::assertSame(array_keys($base), array_keys($labels));
            self::assertNotContains('', array_map('trim', $labels));
        }
    }

    public function test_public_product_equivalents_and_menu(): void
    {
        config(['international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_products_locales' => Market::PILOT_LOCALES]);
        $pages = Market::menuProducts();
        self::assertCount(31, $pages);
        $this->get('https://servernet.cloud/fr/hosting/linux')->assertOk();
        $sitemap = array_column(Market::sitemapEntries(), 'loc');
        foreach (array_keys(Market::LANGUAGES) as $locale) {
            $origin = 'https://servernet.cloud'.($locale === 'fa' ? '' : '/'.$locale);
            foreach ($pages as $page => $product) {
                $url = $origin.$product['path'];
                $response = $this->get($url)->assertOk()->assertViewIs('pages.hosting');
                $doc = new DOMDocument;
                $doc->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                $dom = new DOMXPath($doc);
                if (in_array($locale, Market::PILOT_LOCALES, true)) {
                    if ($page === 'domainreseller') {
                        self::assertStringContainsString(trans('product-labels.شروع'), $dom->evaluate('string(//main)'));
                        self::assertStringNotContainsString('تخفیف پلکانی', $dom->evaluate('string(//main)'));
                    }
                    if ($page === 'hostingwordpress') {
                        foreach ($pages as $item) {
                            foreach (['header-wrap', 'drawer'] as $id) {
                                self::assertGreaterThan(0, $dom->evaluate('count(//*[@id="'.$id.'"]//a[@href="'.$origin.$item['path'].'"])'), $id.$origin.$item['path']);
                            }
                        }
                    }
                }
                self::assertSame($locale, $dom->evaluate('string(/html/@lang)'), $url);
                self::assertSame(Market::LANGUAGES[$locale]['dir'], $dom->evaluate('string(/html/@dir)'), $url);
                self::assertStringContainsString($response->viewData('product')[$locale]['hero_t'], $dom->evaluate('normalize-space(//main//h1)'), $url);
                self::assertSame($url, $dom->evaluate('string(//link[@rel="canonical"]/@href)'), $url);
                if (in_array($locale, Market::PILOT_LOCALES, true)) {
                    self::assertContains($url, $sitemap);
                    self::assertSame($url, Market::sharedHomeLink($locale, substr($product['catalog'], 3), $product['params']));
                }
                foreach (array_keys(Market::LANGUAGES) as $target) {
                    $link = 'https://servernet.cloud'.($target === 'fa' ? '' : '/'.$target).$product['path'];
                    self::assertSame($link, $dom->evaluate('string(//link[@rel="alternate" and @hreflang="'.$target.'"]/@href)'), $url);
                    self::assertGreaterThan(0, $dom->evaluate('count(//nav[contains(@class,"lang-links")]/a[@href="'.$link.'"])'), $url);
                }
            }
        }
    }
}
