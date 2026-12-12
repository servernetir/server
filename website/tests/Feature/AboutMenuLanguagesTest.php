<?php

namespace Tests\Feature;

use App\Support\InternationalMarket as Market;
use App\Support\PublicMenuPages;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AboutMenuLanguagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_about_page_uses_native_content_and_preserves_every_destination(): void
    {
        Http::preventStrayRequests();
        config(['international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_menu_locales' => Market::PILOT_LOCALES,
            'international-market.shared_contact_locales' => Market::PILOT_LOCALES]);

        // Use the public request origin before Laravel generates absolute alternate URLs.
        $this->get('https://servernet.cloud/about')->assertOk();
        $urls = Market::sharedPageAlternateUrls('about');
        self::assertCount(7, $urls);
        foreach ($urls as $locale => $url) {
            $prefix = $locale === 'fa' ? '' : '/'.$locale;
            self::assertSame('https://servernet.cloud'.$prefix.'/about', $url);
            $response = $this->get($url)->assertOk()->assertViewIs('pages.content');
            $doc = new DOMDocument;
            $doc->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $dom = new DOMXPath($doc);
            self::assertSame($locale, $dom->evaluate('string(/html/@lang)'));
            self::assertSame(Market::LANGUAGES[$locale]['dir'], $dom->evaluate('string(/html/@dir)'));
            self::assertSame($url, $dom->evaluate('string(//link[@rel="canonical"]/@href)'));
            foreach ($urls as $language => $to) {
                self::assertGreaterThan(0, $dom->evaluate('count(//nav[contains(@class,"lang-links")]/a[@href="'.$to.'"])'), $url.' '.$language);
                self::assertSame($to, $dom->evaluate('string(//link[@rel="alternate" and @hreflang="'.$language.'"]/@href)'), $url);
            }
            self::assertSame(4.0, $dom->evaluate('count(//div[contains(@class,"about-stats")]/div)'));
            self::assertSame(2.0, $dom->evaluate('count(//div[contains(@class,"about-story")]/div)'));
            self::assertSame(4.0, $dom->evaluate('count(//div[contains(@class,"why-grid")]/div)'));
            if (in_array($locale, Market::PILOT_LOCALES, true)) {
                $copy = config('menu-about.'.$locale);
                foreach (\Illuminate\Support\Arr::dot($copy) as $value) {
                    self::assertStringContainsString($value, $doc->textContent, $url);
                }
                self::assertStringNotContainsString('Our values', $doc->textContent);
                self::assertSame($url, Market::sharedHomeLink($locale, 'about'));
                self::assertGreaterThan(0, $dom->evaluate('count(//footer//a[@href="'.$url.'"])'));
                self::assertGreaterThan(0, $dom->evaluate('count(//main//a[@href="https://servernet.cloud'.$prefix.'/contact"])'));
            }
        }
    }

    public function test_unpublished_or_incomplete_about_pages_are_not_switched_to(): void
    {
        config(['international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_menu_locales' => []]);
        $this->get('https://servernet.cloud/fr/about')->assertNotFound();
        config(['international-market.shared_menu_locales' => Market::PILOT_LOCALES]);
        foreach ([null, ' ', config('pages.about.story.0.en.b')] as $value) {
            config(['menu-about.fr.story.0.b' => $value]);
            self::assertFalse(PublicMenuPages::ready('about', 'fr'));
            self::assertArrayNotHasKey('fr', Market::switcher('en.about'));
            $this->get('https://servernet.cloud/fr/about')->assertNotFound();
        }
        self::assertTrue(PublicMenuPages::ready('about', 'ar'));
    }
}
