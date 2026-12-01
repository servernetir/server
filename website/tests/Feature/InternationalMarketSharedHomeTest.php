<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InternationalMarketSharedHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_market_homes_use_the_actual_homepage_and_preserve_foreign_checkout_boundaries(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az,fr,ar',
            'international-market.shared_home_locales' => ['ru', 'az', 'fr', 'ar'],
            'studio.enabled' => true,
            'studio.client_secret' => str_repeat('s', 48),
            'studio.redirect_uri' => 'https://studio.servernet.test/auth/callback',
        ]);

        $homes = ['fa' => '/', 'en' => '/en', 'tr' => '/tr', 'ru' => '/ru', 'az' => '/az', 'fr' => '/fr', 'ar' => '/ar'];
        $alternate = array_map(fn ($path) => url($path), $homes) + ['x-default' => url('/')];
        $englishHtml = $this->get('/en')->assertOk()->assertViewIs('pages.home')->getContent();
        $slides = ['infrastructure', 'gpu', 'studio', 'n8n', 'hosting', 'email', 'parts'];

        foreach ($homes as $locale => $path) {
            $response = $this->get($path)->assertOk()->assertViewIs('pages.home');
            $dom = $this->dom($response->getContent());
            $this->assertSame($locale, $dom->evaluate('string(/html/@lang)'));
            $this->assertSame(in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr', $dom->evaluate('string(/html/@dir)'));
            $this->assertSame(url($path), $dom->evaluate('string(//head/link[@rel="canonical"]/@href)'));
            $actual = [];
            foreach ($dom->query('//head/link[@rel="alternate" and @hreflang]') as $node) {
                $this->assertArrayNotHasKey($node->getAttribute('hreflang'), $actual);
                $actual[$node->getAttribute('hreflang')] = $node->getAttribute('href');
            }
            $this->assertEquals($alternate, $actual, $path);
            $this->assertSame($slides, $this->attributes($dom, '//*[@data-hero-slide]', 'data-hero-slide'));
            $this->assertSame($slides, $this->attributes($dom, '//*[@data-hero-target]', 'data-hero-target'));

            if (! in_array($locale, ['ru', 'az', 'fr', 'ar'], true)) {
                continue;
            }

            $response->assertViewHas('marketFullHome', true)
                ->assertDontSee('class="site-header-wrap market-site-header"', false)
                ->assertDontSee('id="chat-panel"', false)
                ->assertDontSee('id="usr-menu"', false);
            $this->assertSame(1, $dom->query('//*[@id="header-wrap"]')->length);
            $this->assertSame(1, $dom->query('//body/footer')->length);
            $this->assertSame('6000', $dom->evaluate('string(//*[@data-hero-carousel]/@data-interval)'));
            foreach (['service-directory', 'products', 'intelligence', 'pricing', 'enterprise', 'regions', 'faq', 'contact'] as $id) {
                $this->assertStringContainsString('id="'.$id.'"', $englishHtml);
                $this->assertSame(1, $dom->query('//main//*[@id="'.$id.'"]')->length, $id);
            }
            $this->assertSame(1, $dom->query('//script[contains(@src,"/assets/js/studio-carousel.js")]')->length);
            $this->assertSame(1, $dom->query('//head/link[contains(@href,"/assets/css/studio-carousel.css")]')->length);
            $this->assertSame(1, $dom->query('//head/link[contains(@href,"/assets/css/home-localization.css")]')->length);
            $this->assertSame('auto', $dom->evaluate('string(//*[@id="regions"]//*[contains(@class,"sn-eyebrow")]/@dir)'));
            $this->assertSame(1, $dom->query('//head/meta[@name="csrf-token"]')->length);
            $this->assertGreaterThan(0, $dom->query('//a[@aria-current="page" and @lang="'.$locale.'"]')->length);
            $localTitle = trans('ui.hero_h1a', [], $locale);
            $this->assertNotSame(trans('ui.hero_h1a', [], 'en'), $localTitle);
            $this->assertStringContainsString($localTitle, $dom->evaluate('string(//*[@id="hero-infrastructure"]//h1)'));
            $this->assertStringContainsString(trans('home_discovery.english_handoff', [], $locale), $dom->evaluate('string(//main)'));
            $this->assertDoesNotMatchRegularExpression('~\b(?:ui|home_slides|home_discovery|studio_carousel|transactional-email|server-menu)\.[a-z][a-z0-9_.-]*~i', $dom->evaluate('string(//main)'));
            $this->assertSame(url('/en/api/domain-check'), $dom->evaluate('string(//*[@id="discovery-domain-form"]/@data-endpoint)'));
            $this->assertSame('get', $dom->evaluate('string(//*[@id="discovery-domain-form"]/@method)'));
            $this->assertSame('https://console.servernet.cloud/en/login', $dom->evaluate('string(//a[@class="login-btn"]/@href)'));
            $this->assertSame(0, $dom->query('//form[translate(@method,"POST","post")="post"]')->length);
            foreach (['/account', '/login', '/admin', '/gpu/order'] as $unavailable) {
                $this->get($path.$unavailable)->assertNotFound();
            }
        }
        $this->assertSame(['fa', 'en', 'tr'], array_keys(AppServiceProvider::LOCALES));
        foreach (['fr', 'ar'] as $locale) {
            $this->get('/'.$locale.'/gpu')->assertNotFound();
        }
        Http::assertNothingSent();
    }

    public function test_home_alternates_only_include_equivalent_shared_homes(): void
    {
        config(['international-market.enabled_locales' => 'ru,az', 'international-market.shared_home_locales' => ['ru']]);
        $this->get('/az')->assertOk()->assertViewIs('pages.international-market')
            ->assertDontSee('rel="alternate" hreflang="ru"', false);
        $this->get('/en')->assertOk()->assertSee('rel="alternate" hreflang="ru"', false)
            ->assertDontSee('rel="alternate" hreflang="az"', false);
        $this->get('/ru/gpu')->assertOk()->assertViewIs('pages.international-market')
            ->assertDontSee('rel="alternate" hreflang="en"', false);
    }

    public function test_homepage_config_content_has_native_values_for_every_public_language(): void
    {
        $locales = array_keys(\App\Support\InternationalMarket::LANGUAGES);
        foreach (['products', 'enterprise', 'why', 'locations', 'faqs'] as $group) {
            foreach ((array) config('servernet.'.$group, []) as $index => $item) {
                foreach ($locales as $locale) {
                    $this->assertArrayHasKey($locale, $item, $group.'.'.$index.'.'.$locale);
                    $value = $item[$locale];
                    if (is_array($value)) {
                        $this->assertSame(array_keys($item['en']), array_keys($value), $group.'.'.$index.'.'.$locale);
                        foreach ($value as $field => $text) {
                            $this->assertIsString($text, $group.'.'.$index.'.'.$locale.'.'.$field);
                            $this->assertNotSame('', trim($text), $group.'.'.$index.'.'.$locale.'.'.$field);
                        }
                    } else {
                        $this->assertIsString($value, $group.'.'.$index.'.'.$locale);
                        $this->assertNotSame('', trim($value), $group.'.'.$index.'.'.$locale);
                    }
                }
            }
        }
        foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
            foreach (['.com', '.net', '.io', '.ir', '100', 'DNS'] as $term) {
                $this->assertStringContainsString($term, config('servernet.products.5.'.$locale.'.d'));
            }
            $this->assertStringContainsString('14', config('servernet.why.3.'.$locale.'.d'));
            $this->assertStringContainsString('24', config('servernet.faqs.0.'.$locale.'.a'));
        }
    }

    private function dom(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($document);
    }

    private function attributes(DOMXPath $dom, string $query, string $attribute): array
    {
        $values = [];
        foreach ($dom->query($query) as $element) {
            $values[] = $element->getAttribute($attribute);
        }

        return $values;
    }
}
