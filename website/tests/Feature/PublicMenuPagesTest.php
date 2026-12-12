<?php

namespace Tests\Feature;

use App\Support\InternationalMarket as Market;
use App\Support\PublicMenuPages;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PublicMenuPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_destinations_are_reciprocal_and_read_only(): void
    {
        Http::fake();
        config(['international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_menu_locales' => Market::PILOT_LOCALES]);
        $this->get('https://servernet.cloud/fr/domains')->assertOk();
        foreach (PublicMenuPages::definitions() as $id => $page) {
            $urls = Market::sharedPageAlternateUrls($id);
            self::assertCount(7, $urls, $id);
            foreach ($urls as $locale => $url) {
                $response = $this->get($url)->assertOk();
                $document = new DOMDocument;
                $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                $dom = new DOMXPath($document);
                self::assertSame($locale, $dom->evaluate('string(/html/@lang)'), $url);
                self::assertSame(Market::LANGUAGES[$locale]['dir'], $dom->evaluate('string(/html/@dir)'), $url);
                self::assertNotEmpty($dom->evaluate('normalize-space(//main//h1)'), $url);
                self::assertSame($url, $dom->evaluate('string(//link[@rel="canonical"]/@href)'), $url);
                foreach ($urls as $lang => $to) {
                    self::assertSame($to, $dom->evaluate('string(//link[@rel="alternate" and @hreflang="'.$lang.'"]/@href)'), $url);
                    self::assertGreaterThan(0, $dom->evaluate('count(//nav[contains(@class,"lang-links")]/a[@href="'.$to.'"])'), $url);
                }
            }
        }
    }
}
