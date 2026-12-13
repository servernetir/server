<?php

namespace Tests\Feature;

use App\Support\InternationalMarket as Market;
use App\Support\PublicMenuPages;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoServicesSolutionLanguagesTest extends TestCase
{
    use RefreshDatabase;

    private const PAGE = 'solutionseo-services';

    public function test_shared_seo_services_page_preserves_the_full_template_and_native_copy(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_menu_locales' => Market::PILOT_LOCALES,
            'international-market.shared_contact_locales' => Market::PILOT_LOCALES,
        ]);

        $this->get('https://servernet.cloud/solutions/seo-services')->assertOk();
        $urls = Market::sharedPageAlternateUrls(self::PAGE);
        self::assertCount(7, $urls);

        $reference = Arr::dot(config('solutions.seo-services.en'));
        self::assertCount(66, $reference);
        foreach ($urls as $locale => $url) {
            $prefix = $locale === 'fa' ? '' : '/'.$locale;
            self::assertSame('https://servernet.cloud'.$prefix.'/solutions/seo-services', $url);

            $response = $this->get($url)->assertOk()->assertViewIs('pages.solution');
            self::assertSame('seo-services', $response->viewData('slug'));
            $doc = new DOMDocument;
            $doc->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $dom = new DOMXPath($doc);

            self::assertSame($locale, $dom->evaluate('string(/html/@lang)'));
            self::assertSame(Market::LANGUAGES[$locale]['dir'], $dom->evaluate('string(/html/@dir)'));
            self::assertSame($url, $dom->evaluate('string(//link[@rel="canonical"]/@href)'));
            self::assertStringContainsString(config('solutions.seo-services.'.$locale.'.meta_t'), $dom->evaluate('string(//title)'));
            self::assertSame(config('solutions.seo-services.'.$locale.'.meta_d'), $dom->evaluate('string(//meta[@name="description"]/@content)'));
            foreach ($urls as $language => $to) {
                self::assertGreaterThan(0, $dom->evaluate('count(//nav[contains(@class,"lang-links")]/a[@href="'.$to.'"])'), $url.' '.$language);
                self::assertSame($to, $dom->evaluate('string(//link[@rel="alternate" and @hreflang="'.$language.'"]/@href)'), $url);
            }

            self::assertGreaterThan(0, $dom->evaluate('count(//footer//a[@href="'.$url.'"])'));
            self::assertSame(4.0, $dom->evaluate('count(//main//div[contains(@class,"sol-stat")])'));
            self::assertSame(4.0, $dom->evaluate('count(//main//span[contains(@class,"sol-trust-item")])'));
            self::assertSame(6.0, $dom->evaluate('count(//main//div[contains(@class,"sol-feat reveal")])'));
            self::assertSame(3.0, $dom->evaluate('count(//main//div[contains(@class,"sol-step reveal")])'));
            self::assertSame(3.0, $dom->evaluate('count(//main//details[contains(@class,"lk-faq-item")])'));
            self::assertGreaterThan(0, $dom->evaluate('count(//main//a[@href="https://servernet.cloud'.$prefix.'/contact"])'));
            self::assertGreaterThan(0, $dom->evaluate('count(//main//a[@href="https://servernet.cloud'.$prefix.'/tools/seo"])'));

            $copy = Arr::dot(config('solutions.seo-services.'.$locale));
            self::assertSame(array_keys($reference), array_keys($copy));
            self::assertCount(66, $copy);
            foreach ($copy as $key => $value) {
                if (! is_string($reference[$key])) {
                    self::assertSame($reference[$key], $value, $locale.' '.$key);
                    continue;
                }
                self::assertIsString($value, $locale.' '.$key);
                self::assertNotSame('', trim($value), $locale.' '.$key);
                if (! str_ends_with($key, '.href') && ! str_ends_with($key, '.icon')) {
                    if (in_array($locale, Market::PILOT_LOCALES, true)) {
                        self::assertNotSame($reference[$key], $value, $locale.' '.$key);
                    }
                    if (! in_array($key, ['meta_t', 'meta_d'], true)) {
                        self::assertStringContainsString($value, $doc->textContent, $url.' '.$key);
                    }
                }
            }
        }
    }

    public function test_missing_blank_or_english_copy_keeps_the_pilot_page_closed(): void
    {
        config([
            'international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_menu_locales' => [],
        ]);
        $this->get('https://servernet.cloud/fr/solutions/seo-services')->assertNotFound();

        config(['international-market.shared_menu_locales' => Market::PILOT_LOCALES]);
        $original = config('solutions.seo-services.fr.features.0.t');
        foreach ([null, ' ', config('solutions.seo-services.en.features.0.t')] as $value) {
            config(['solutions.seo-services.fr.features.0.t' => $value]);
            self::assertFalse(PublicMenuPages::ready(self::PAGE, 'fr'));
            self::assertArrayNotHasKey('fr', Market::switcher('en.solution', ['slug' => 'seo-services']));
            $this->get('https://servernet.cloud/fr/solutions/seo-services')->assertNotFound();
        }
        config(['solutions.seo-services.fr.features.0.t' => $original]);
        self::assertTrue(PublicMenuPages::ready(self::PAGE, 'fr'));
        self::assertTrue(PublicMenuPages::ready(self::PAGE, 'ar'));
    }
}
