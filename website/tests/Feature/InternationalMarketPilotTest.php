<?php

namespace Tests\Feature;

use App\Http\Controllers\SiteController;
use App\Providers\AppServiceProvider;
use App\Support\InternationalMarket;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InternationalMarketPilotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['international-market.shared_home_locales' => []]);
    }

    public function test_pilot_is_closed_by_default_and_unready_locales_cannot_be_enabled(): void
    {
        $this->assertSame([], InternationalMarket::publishedLocales());
        config(['international-market.enabled_locales' => 'fr,ar,unknown']);
        $this->assertSame([], InternationalMarket::publishedLocales());
        $this->get('/ru')->assertNotFound();
        $this->get('/az/gpu')->assertNotFound();
        $this->get('/fr')->assertNotFound();
        $this->get('/ar')->assertNotFound();
        $this->assertSame(['fa', 'en', 'tr'], array_keys(AppServiceProvider::LOCALES));
    }

    public function test_presentation_direction_is_independent_of_checkout_locale_registration(): void
    {
        foreach (['fa' => 'rtl', 'en' => 'ltr', 'tr' => 'ltr', 'ru' => 'ltr', 'az' => 'ltr', 'fr' => 'ltr', 'ar' => 'rtl', 'unknown' => 'ltr'] as $locale => $direction) {
            $this->assertSame($direction, locale_direction($locale));
        }

        $originalLocale = app()->getLocale();
        try {
            app()->setLocale('ar');
            $this->assertSame('rtl', locale_direction());
        } finally {
            app()->setLocale($originalLocale);
        }

        $this->assertSame(['fa', 'en', 'tr'], array_keys(AppServiceProvider::LOCALES));
        $this->assertSame([], InternationalMarket::publishedLocales());
    }

    public function test_all_ready_pages_have_complete_localized_text_and_reciprocal_metadata(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'services.gtm.enabled' => true,
            'services.gtm.id' => 'GTM-TEST123',
        ]);
        $ru = InternationalMarket::content('ru');
        $az = InternationalMarket::content('az');
        $pagePaths = ['home' => '', 'vps' => '/cloud', 'hourly' => '/vps/hourly', 'n8n' => '/cloud/n8n', 'gpu' => '/gpu', 'ai' => '/ai', 'crypto' => '/crypto-hosting'];
        $this->assertSame(array_keys($pagePaths), array_keys($ru['pages']));
        $this->assertSame(array_keys(Arr::dot($ru)), array_keys(Arr::dot($az)));
        foreach (array_keys($pagePaths) as $key) {
            $this->assertNotSame($ru['pages'][$key]['title'], $az['pages'][$key]['title'], $key.' must not reuse a fallback title');
        }

        foreach (InternationalMarket::publishedLocales() as $locale) {
            $content = InternationalMarket::content($locale);
            $titles = [];
            foreach (Arr::dot($content) as $value) {
                $this->assertIsString($value);
                $this->assertNotSame('', trim($value));
            }
            foreach (InternationalMarket::PAGES as $key => $definition) {
                $path = InternationalMarket::path($locale, $key);
                $this->assertSame('/'.$locale.$pagePaths[$key], $path);
                $res = $this->get($path)->assertOk();
                $html = $res->getContent();
                $xpath = $this->document($html);
                $canonical = InternationalMarket::url($locale, $key);
                $this->assertSame($locale, $xpath->evaluate('string(/html/@lang)'), $path);
                $this->assertSame('ltr', $xpath->evaluate('string(/html/@dir)'), $path);
                foreach (['html', 'body', 'main', 'h1'] as $element) {
                    $this->assertSame(1, preg_match_all('~<'.$element.'(?:\s|>)~i', $html), $path.' must have one '.$element);
                }
                $this->assertSame(1, $xpath->query('/html/body/main[@id="main"]//*[@id="market-content"]')->length, $path);
                $this->assertSame(1, $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " market-site-header ")]')->length);
                $this->assertSame(1, $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " market-site-footer ")]')->length);
                $this->assertSame(1, $xpath->query('//a[@class="skip-link" and @href="#main"]')->length);
                $this->assertSame(1, $xpath->query('//head/link[@rel="stylesheet" and (contains(@href, "/assets/css/site.css") or contains(@href, "/assets/css/site.min.css"))]')->length);
                $this->assertSame(1, $xpath->query('//head/link[@rel="stylesheet" and contains(@href, "/assets/css/international-market-shared.css")]')->length);
                $this->assertSame(1, $xpath->query('//script[contains(@src, "/assets/js/site.js")]')->length);

                $this->assertSame(1, $xpath->query('//head/link[@rel="canonical"]')->length);
                $this->assertSame($canonical, $xpath->evaluate('string(//head/link[@rel="canonical"]/@href)'), $path);
                $this->assertSame($canonical, $xpath->evaluate('string(//head/meta[@property="og:url"]/@content)'), $path);
                $this->assertSame(InternationalMarket::LANGUAGES[$locale]['og'], $xpath->evaluate('string(//head/meta[@property="og:locale"]/@content)'), $path);
                $this->assertSame(InternationalMarket::alternateUrls($key), $this->alternateLinks($xpath), $path);
                $switcher = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " market-site-language-switcher ")]//a[@lang]');
                $switcherUrls = [];
                foreach ($switcher as $link) {
                    $switcherUrls[$link->getAttribute('lang')] = $link->getAttribute('href');
                }
                $this->assertEquals([
                    'fa' => url($pagePaths[$key] ?: '/'),
                    'en' => url('/en'.$pagePaths[$key]),
                    'tr' => url('/tr'.$pagePaths[$key]),
                    ...InternationalMarket::alternateUrls($key),
                ], $switcherUrls, $path);

                $cta = $xpath->query('//main//a[contains(concat(" ", normalize-space(@class), " "), " market-cta ")]');
                $this->assertSame(1, $cta->length);
                $this->assertSame(route($definition['catalog'], $definition['params']), $cta->item(0)->getAttribute('href'));
                $this->assertSame(url('/en/login?panel_lang='.$locale), $xpath->evaluate('string(//header//a[@class="login-btn"]/@href)'));
                $this->assertSame(0, $xpath->query('//form')->length, $path.' must not embed an account or checkout form');
                $this->assertSame($content['pages'][$key]['title'], trim($xpath->evaluate('string(//main//h1)')));
                $this->assertSame($content['pages'][$key]['description'], $xpath->evaluate('string(//head/meta[@name="description"]/@content)'));
                $titles[] = $xpath->evaluate('string(//head/title)');
                $res->assertSee($content['catalog_note'])
                    ->assertDontSee('noindex', false)
                    ->assertDontSee('googletagmanager.com', false)
                    ->assertDontSee('GTM-TEST123', false)
                    ->assertDontSee('id="chat-panel"', false)
                    ->assertDontSee('chat-morph.js', false);
                $this->assertDoesNotMatchRegularExpression('~\b(?:ui|international-market)\.[a-z][a-z0-9_.]*~i', $xpath->evaluate('string(/html/body)'), $path);

                $entities = [];
                foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
                    $schema = json_decode($script->textContent, true, flags: JSON_THROW_ON_ERROR);
                    $entities[$schema['@type']][] = $schema;
                }
                $this->assertCount(1, $entities['WebPage'] ?? [], $path);
                $this->assertSame($canonical, $entities['WebPage'][0]['url']);
                $this->assertSame($locale, $entities['WebPage'][0]['inLanguage']);
                $this->assertSame($entities['Organization'][0]['@id'], $entities['WebPage'][0]['publisher']['@id']);
                $this->assertArrayHasKey('WebSite', $entities);
            }
            $this->assertCount(count(InternationalMarket::PAGES), array_unique($titles));
        }
    }

    public function test_public_pilot_gpu_discloses_temporary_storage_and_active_idle_policy(): void
    {
        Http::preventStrayRequests();
        config(['international-market.enabled_locales' => 'ru,az',
            'gpu_idle.enabled' => true, 'gpu_idle.enforce' => true]);
        foreach (['ru', 'az'] as $locale) {
            $this->get('/'.$locale.'/gpu')->assertOk()
                ->assertSee('id="gpu-storage-disclosure"', false)
                ->assertSee(__('gpu.faq6_q', [], $locale))
                ->assertSee(__('gpu.faq6_a', [], $locale))
                ->assertSee(__('gpu-idle.hourly_policy', [], $locale))
                ->assertDontSee('gpu.faq6_a');
            $this->get('/'.$locale.'/cloud')->assertOk()->assertDontSee('id="gpu-storage-disclosure"', false);
        }
        $this->get('/ar/gpu')->assertNotFound();
        $this->get('/fr/gpu')->assertNotFound();
    }

    public function test_pilot_gpu_preview_does_not_claim_enforcement(): void
    {
        Http::preventStrayRequests();
        config(['international-market.enabled_locales' => 'ru,az',
            'gpu_idle.enabled' => true, 'gpu_idle.enforce' => false]);
        foreach (['ru', 'az'] as $locale) {
            $this->get('/'.$locale.'/gpu')->assertOk()
                ->assertSee(__('gpu.faq6_a', [], $locale))
                ->assertSee(__('gpu-idle.preview_policy', [], $locale))
                ->assertDontSee(__('gpu-idle.hourly_policy', [], $locale));
        }
    }

    public function test_only_published_pages_are_discoverable_and_legacy_hreflang_is_unchanged(): void
    {
        Http::preventStrayRequests();
        config(['international-market.enabled_locales' => 'ru']);
        $ru = $this->get('/ru/cloud/n8n')->assertOk();
        $this->assertSame(['ru' => InternationalMarket::url('ru', 'n8n')], $this->alternateLinks($this->document($ru->getContent())));
        $this->get('/ru/cloud/n8n?utm_source=example')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/ru/cloud/n8n').'">', false);
        $this->get('/az/cloud/n8n')->assertNotFound();
        $this->get('/fr/cloud/n8n')->assertNotFound();
        $this->get('/ru/account')->assertNotFound();
        $this->get('/ru/login')->assertNotFound();

        $this->get('/en')
            ->assertOk()
            ->assertSee('href="'.url('/ru').'" lang="ru"', false)
            ->assertDontSee('rel="alternate" hreflang="ru"', false)
            ->assertDontSee('href="'.url('/az').'" lang="az"', false);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $products = $this->get('/sitemaps/products.xml')->assertOk()->getContent();
        $pages = $this->get('/sitemaps/pages.xml')->assertOk()->getContent();
        foreach (array_keys(InternationalMarket::PAGES) as $page) {
            $url = InternationalMarket::url('ru', $page);
            $this->assertStringContainsString('<loc>'.$url.'</loc>', $sitemap);
            $this->assertStringContainsString('<loc>'.$url.'</loc>', match ($page) {
                'home', 'crypto' => $pages,
                'ai' => $this->get('/sitemaps/ai.xml')->assertOk()->getContent(),
                default => $products,
            });
            $this->assertStringNotContainsString('<loc>'.InternationalMarket::url('az', $page).'</loc>', $sitemap);
        }
        $this->assertSame('products', SiteController::sitemapSectionFor(url('/ru/cloud/n8n')));
        $this->assertSame('ai', SiteController::sitemapSectionFor(url('/az/ai')));
        $this->assertSame('fa', InternationalMarket::localeFromPath('/cloud/ru'));
        $this->assertSame('ru', InternationalMarket::localeFromPath('/ru/cloud?source=campaign'));

        config(['international-market.enabled_locales' => '']);
        $this->get('/ru')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('<loc>'.url('/ru').'</loc>', false);
    }

    public function test_shared_shell_preserves_legacy_page_language_switcher_metadata_and_integrations(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'services.gtm.enabled' => true,
            'services.gtm.id' => 'GTM-TEST123',
        ]);
        $alternates = ['fa' => url('/about'), 'en' => url('/en/about'), 'tr' => url('/tr/about'), 'x-default' => url('/about')];
        foreach (['fa' => '/about', 'en' => '/en/about', 'tr' => '/tr/about'] as $locale => $path) {
            $response = $this->get($path)->assertOk();
            $xpath = $this->document($response->getContent());
            $this->assertSame($locale, $xpath->evaluate('string(/html/@lang)'));
            $this->assertSame($locale === 'fa' ? 'rtl' : 'ltr', $xpath->evaluate('string(/html/@dir)'));
            $this->assertSame($alternates, $this->alternateLinks($xpath));
            $this->assertSame(0, $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " market-site-header ")]')->length);
            $response->assertDontSee('href="'.InternationalMarket::url('ru', 'home').'" lang="ru"', false)
                ->assertDontSee('href="'.InternationalMarket::url('az', 'home').'" lang="az"', false)
                ->assertSee('GTM-TEST123', false)
                ->assertSee('id="chat-panel"', false);
        }
    }

    public function test_pilot_switcher_preserves_product_and_does_not_fake_unavailable_equivalents(): void
    {
        config(['international-market.enabled_locales' => 'ru,az']);
        foreach (InternationalMarket::PAGES as $page => $definition) {
            $expected = InternationalMarket::alternateUrls($page);
            foreach (AppServiceProvider::LOCALES as $prefix) {
                $this->assertSame($expected, InternationalMarket::switcher($prefix.substr($definition['catalog'], 3), $definition['params']));
            }
        }
        $this->assertSame([], InternationalMarket::switcher('en.cloud.location', ['location' => 'germany']));
        $this->assertSame([], InternationalMarket::switcher('en.account.home'));
        $this->assertSame([], InternationalMarket::switcher('en.about'));
        $this->assertSame([], InternationalMarket::switcher(null));
        // Older compiled header views may still call switcher() during a
        // sequential production rollout. They must not raise ArgumentCountError.
        $this->assertSame([], InternationalMarket::switcher());
        config(['international-market.enabled_locales' => 'az']);
        $this->assertSame(['az' => InternationalMarket::url('az', 'gpu')], InternationalMarket::switcher('en.gpu'));
    }

    public function test_publication_flag_is_checked_after_visiting_pages_with_cache_enabled(): void
    {
        Http::preventStrayRequests();
        config(['pagecache.enabled' => true, 'pagecache.mode' => 'denylist', 'international-market.enabled_locales' => 'ru,az']);
        $this->get('/ru/gpu')->assertOk()->assertHeader('X-Cache', 'BYPASS');
        $this->get('/ru/gpu')->assertOk()->assertHeader('X-Cache', 'BYPASS');

        config(['international-market.enabled_locales' => 'az']);
        $this->get('/ru/gpu')->assertNotFound();
        $this->get('/az/gpu')->assertOk()->assertHeader('X-Cache', 'BYPASS')->assertDontSee('hreflang="ru"', false);
    }

    public function test_new_routes_are_read_only_and_use_the_canonical_host(): void
    {
        config(['international-market.enabled_locales' => 'ru,az']);
        $routes = collect(Route::getRoutes()->getRoutes())->filter(fn ($route) => str_starts_with((string) $route->getName(), 'international.'));
        $paths = array_column(InternationalMarket::PAGES, 'path');
        array_push($paths, '/contact', '/hosting/python', '/cloud/community', '/developers/platform/openapi.json');
        array_push($paths, '/parts/{category}/{slug}', '/servers/{slug}', '/docs/{slug}', '/blog/{slug}', '/ai/models/{slug}');
        array_push($paths, ...array_column(InternationalMarket::menuProducts(), 'path'));
        array_push($paths, ...array_column(InternationalMarket::storagePages(), 'path'));
        array_push($paths, ...array_column(\App\Support\PublicMenuPages::definitions(), 'path'));
        array_push($paths, ...array_column(InternationalMarket::countryPages(), 'path'));
        $expected = [];
        foreach (InternationalMarket::PILOT_LOCALES as $locale) {
            foreach ($paths as $path) {
                $expected[] = $locale.rtrim($path, '/');
            }
        }
        $this->assertEqualsCanonicalizing($expected, $routes->map(fn ($route) => $route->uri())->values()->all());
        foreach ($routes as $route) {
            $this->assertEqualsCanonicalizing(['GET', 'HEAD'], $route->methods());
        }

        $this->get('https://mail.servernet.cloud/ru/gpu')->assertStatus(301)->assertRedirect('https://servernet.cloud/ru/gpu');
        $this->get('https://console.servernet.cloud/az/cloud/n8n')->assertStatus(301)->assertRedirect('https://servernet.cloud/az/cloud/n8n');
    }

    public function test_platform_docs_follow_menu_publication_and_advertise_the_same_schema(): void
    {
        $base = 'https://servernet.cloud/fr/developers/platform';
        $this->get($base)->assertNotFound();
        $this->get($base.'/openapi.json')->assertNotFound();
        config([
            'international-market.home_only_locales' => ['fr'],
            'international-market.shared_home_locales' => ['fr'],
            'international-market.shared_menu_locales' => ['fr'],
        ]);
        $this->get($base)->assertOk()->assertSeeText('API et espace développeurs')
            ->assertSee($base.'/openapi.json', false);
        $expected = $this->get('https://servernet.cloud/en/developers/platform/openapi.json')->assertOk()->json();
        self::assertSame($expected, $this->get($base.'/openapi.json')->assertOk()->json());
    }

    private function document(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($document);
    }

    private function alternateLinks(DOMXPath $xpath): array
    {
        $links = [];
        foreach ($xpath->query('//head/link[@rel="alternate" and @hreflang]') as $link) {
            $locale = $link->getAttribute('hreflang');
            $this->assertArrayNotHasKey($locale, $links, 'Repeated hreflang for '.$locale);
            $links[$locale] = $link->getAttribute('href');
        }

        return $links;
    }
}
