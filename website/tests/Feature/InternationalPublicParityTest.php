<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InternationalPublicParityTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = ['about' => 'about', 'speed' => 'speed', 'official' => 'official-channels'];

    private const LANGUAGES = ['fa', 'en', 'tr', 'ru', 'az'];

    public function test_public_information_uses_the_same_view_and_exact_reciprocal_links(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => [
                'ru' => array_keys(self::PAGES),
                'az' => array_keys(self::PAGES),
            ],
        ]);

        foreach (self::PAGES as $slug) {
            $urls = $this->pageUrls($slug, self::LANGUAGES);
            $alternates = $urls + ['x-default' => $urls['fa']];
            $titles = [];
            $counts = null;

            foreach (self::LANGUAGES as $locale) {
                $path = $this->path($locale, $slug);
                $html = $this->get($path.'?utm_source=parity-test')->assertOk()
                    ->assertViewIs('pages.content')->assertViewHas('slug', $slug)->getContent();
                $dom = $this->document($html);
                $this->assertSame($locale, $dom->evaluate('string(/html/@lang)'), $path);
                $this->assertSame($locale === 'fa' ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'), $path);
                $this->assertSame(1, $dom->query('//head/link[@rel="canonical"]')->length, $path);
                $this->assertSame($urls[$locale], $dom->evaluate('string(//head/link[@rel="canonical"]/@href)'), $path);
                $this->assertSame($urls[$locale], $dom->evaluate('string(//head/meta[@property="og:url"]/@content)'), $path);
                $this->assertEquals($alternates, $this->alternates($dom), $path);

                $switchers = $dom->query('//nav[contains(concat(" ", normalize-space(@class), " "), " lang-links ")]');
                $this->assertGreaterThan(0, $switchers->length, $path);
                foreach ($switchers as $switcher) {
                    $links = [];
                    foreach ($dom->query('.//a', $switcher) as $link) {
                        $code = $link->getAttribute('lang');
                        $this->assertArrayNotHasKey($code, $links, $path);
                        $links[$code] = $link->getAttribute('href');
                    }
                    $this->assertEquals($urls, $links, $path);
                }

                $this->assertSame(1, $dom->query('//main[@id="main"]//h1')->length, $path);
                $titles[$locale] = trim($dom->evaluate('string(//main//h1)'));
                $this->assertNotSame('', $titles[$locale], $path);
                $shape = $this->contentShape($dom, $slug);
                $counts ??= $shape;
                $this->assertSame($counts, $shape, $path);

                if (in_array($locale, ['ru', 'az'], true)) {
                    $this->assertDoesNotMatchRegularExpression('~\b(?:ui|public-information)\.[a-z][a-z0-9_.-]*~i', $dom->evaluate('string(//main)'), $path);
                    $this->assertSame(0, $dom->query('//main//form')->length, $path);
                }
            }

            $this->assertCount(5, array_unique($titles), $slug.' headings must not fall back to another language');
        }

        foreach (['/sitemap.xml', '/sitemaps/pages.xml'] as $path) {
            $sitemap = $this->get($path)->assertOk()->getContent();
            foreach (self::PAGES as $slug) {
                foreach ($this->pageUrls($slug, ['ru', 'az']) as $canonical) {
                    $this->assertSame(1, substr_count($sitemap, '<loc>'.$canonical.'</loc>'), $canonical.' in '.$path);
                }
            }
        }
        Http::assertNothingSent();
    }

    public function test_shared_information_is_unpublished_by_default_even_when_the_pilot_is_enabled(): void
    {
        Http::preventStrayRequests();
        config(['international-market.enabled_locales' => 'ru,az']);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        foreach (self::PAGES as $slug) {
            foreach (['ru', 'az'] as $locale) {
                $path = $this->path($locale, $slug);
                $this->get($path)->assertNotFound();
                $this->assertStringNotContainsString('<loc>'.url($path).'</loc>', $sitemap);
            }
        }

        $legacy = $this->get('/en/about')->assertOk()->assertViewIs('pages.content')->getContent();
        $legacyUrls = $this->pageUrls('about', ['fa', 'en', 'tr']);
        $this->assertEquals($legacyUrls + ['x-default' => $legacyUrls['fa']], $this->alternates($this->document($legacy)));
        $this->get('/ru/vps/hourly')->assertOk()->assertViewIs('pages.international-market');
    }

    public function test_partial_scope_does_not_pair_inexact_pages_or_open_private_routes(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => [
                'ru' => ['about', 'login', 'account', 'admin', 'gpu/order'],
                'az' => ['speed', 'ai.models', 'payments'],
            ],
        ]);

        foreach (['about' => 'ru', 'speed' => 'az'] as $slug => $active) {
            $equivalents = $this->pageUrls($slug, ['fa', 'en', 'tr', $active]);
            foreach ($equivalents as $locale => $url) {
                $dom = $this->document($this->get($url)->assertOk()->assertViewIs('pages.content')->getContent());
                $this->assertEquals($equivalents + ['x-default' => $equivalents['fa']], $this->alternates($dom), $url);
            }
            $this->get($this->path($active === 'ru' ? 'az' : 'ru', $slug))->assertNotFound();
        }

        $englishHourly = $this->get('/en/vps/hourly')->assertOk()->assertViewIs('pages.vps-hourly')->getContent();
        $hourlyUrls = $this->pageUrls('vps/hourly', ['fa', 'en', 'tr']);
        $this->assertEquals($hourlyUrls + ['x-default' => $hourlyUrls['fa']], $this->alternates($this->document($englishHourly)));
        foreach (['ru', 'az'] as $locale) {
            $guide = $this->get($this->path($locale, 'vps/hourly'))->assertOk()->assertViewIs('pages.international-market')->getContent();
            $this->assertEquals($this->pageUrls('vps/hourly', ['ru', 'az']), $this->alternates($this->document($guide)));
            foreach (['account', 'login', 'register', 'admin', 'gpu/order'] as $slug) {
                $path = $this->path($locale, $slug);
                $this->get($path)->assertNotFound();
                // The existing catch-all GET returns 404 inside its handler,
                // while Laravel may reject POST at method matching with 405.
                $blocked = $this->post($path);
                $this->assertContains($blocked->getStatusCode(), [404, 405], $path);
                $this->assertDoesNotMatchRegularExpression('/\bPOST\b/i', (string) $blocked->headers->get('Allow'), $path);
            }
        }
        $this->post('/ru/about')->assertStatus(405);
        $this->post('/az/speed')->assertStatus(405);
        $this->get('/ru/gpu')->assertOk()->assertViewIs('pages.international-market');
        $this->get('/az/ai')->assertOk()->assertViewIs('pages.international-market');
        $this->assertSame(['fa', 'en', 'tr'], array_keys(AppServiceProvider::LOCALES));

        config(['international-market.enabled_locales' => 'az']);
        $this->get('/ru/about')->assertNotFound();
        $this->get('/az/speed')->assertOk()->assertViewIs('pages.content');
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('<loc>'.url('/ru/about').'</loc>', false);
        Http::assertNothingSent();
    }

    public function test_incomplete_content_is_not_advertised_or_served_when_flagged(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => ['ru' => ['about'], 'az' => ['about']],
            'pages.about.story.0.ru' => ['t' => 'Наша история'],
        ]);

        $this->get('/ru/about')->assertNotFound();
        $this->get('/az/about')->assertOk()->assertViewIs('pages.content');
        $this->get('/en/about')->assertOk()->assertDontSee('hreflang="ru"', false);
        $this->get('/sitemaps/pages.xml')->assertOk()->assertDontSee('<loc>'.url('/ru/about').'</loc>', false);
        Http::assertNothingSent();
    }

    public function test_hourly_copy_draft_preserves_shared_dictionary_shape_and_placeholders(): void
    {
        foreach (['hourly', 'ui'] as $group) {
            $source = $this->hourlyCopy($group, 'en');
            $this->assertGreaterThan(70, count($source));
            foreach (['ru', 'az'] as $locale) {
                $translation = $this->hourlyCopy($group, $locale);
                $this->assertEqualsCanonicalizing(array_keys($source), array_keys($translation));
                foreach ($source as $key => $value) {
                    if (! is_string($value)) {
                        $this->assertSame($value, $translation[$key], $group.'.'.$key);

                        continue;
                    }
                    $this->assertIsString($translation[$key], $group.'.'.$key);
                    $this->assertNotSame('', trim($translation[$key]), $group.'.'.$key);
                    preg_match_all('/(?<!\w):([a-z][a-z0-9_]*)\b/i', $value, $sourceTokens);
                    preg_match_all('/(?<!\w):([a-z][a-z0-9_]*)\b/i', $translation[$key], $translatedTokens);
                    $this->assertEqualsCanonicalizing($sourceTokens[1], $translatedTokens[1], $group.'.'.$key);
                    if (str_ends_with($key, '.code')) {
                        $this->assertSame($value, $translation[$key], $group.'.'.$key);
                    }
                }
            }
        }
    }

    private function hourlyCopy(string $group, string $locale): array
    {
        $strings = require base_path('lang/'.$locale.'/'.$group.'.php');

        return $group === 'hourly' ? Arr::dot($strings)
            : array_filter($strings, fn ($key) => str_starts_with($key, 'hv_'), ARRAY_FILTER_USE_KEY);
    }

    /** @return array<string, int> */
    private function contentShape(DOMXPath $dom, string $slug): array
    {
        $classes = $slug === 'about' ? ['ast', 'story-block', 'witem'] : ['legal-sec'];
        $counts = [];
        foreach ($classes as $class) {
            $counts[$class] = $dom->query('//main//*[contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")]')->length;
            $this->assertGreaterThan(0, $counts[$class], $slug.' missing shared section '.$class);
        }

        return $counts;
    }

    /** @return array<string, string> */
    private function pageUrls(string $slug, array $locales): array
    {
        $urls = [];
        foreach ($locales as $locale) {
            $urls[$locale] = url($this->path($locale, $slug));
        }

        return $urls;
    }

    private function path(string $locale, string $slug): string
    {
        return ($locale === 'fa' ? '' : '/'.$locale).'/'.$slug;
    }

    /** @return array<string, string> */
    private function alternates(DOMXPath $dom): array
    {
        $links = [];
        foreach ($dom->query('//head/link[@rel="alternate" and @hreflang]') as $link) {
            $code = $link->getAttribute('hreflang');
            $this->assertArrayNotHasKey($code, $links, 'Repeated hreflang '.$code);
            $links[$code] = $link->getAttribute('href');
        }

        return $links;
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($document);
    }
}
