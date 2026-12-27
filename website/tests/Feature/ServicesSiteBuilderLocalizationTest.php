<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ServicesSiteBuilderLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.services-site-builder.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/services-site-builder/'.$locale, fn () => app(CatalogController::class)->show('services', 'site-builder'))
                    ->name($name);
            }
        }
    }

    public function test_every_site_builder_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.services.site-builder'), 'site-builder', $maps);

        $this->assertCount(15, $maps, 'Audit the hero, all 12 plan specifications, feature and FAQ.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame(is_array($map['en']), is_array($map[$locale]), $path.'/'.$locale.' type differs.');
                if (is_array($map['en'])) {
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $path.'/'.$locale.' shape differs.');
                }
                $this->assertNotSame('', trim($this->text($map[$locale])), $path.'/'.$locale.' is empty.');
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($this->text($map['en']), $this->text($map[$locale]), $path.'/'.$locale.' copies English.');
            }
        }
    }

    public function test_shared_features_and_faqs_used_by_site_builder_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.services.site-builder.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.services.site-builder.faqs'), 'is_string'));
        $this->assertSame(['instant', 'ssl', 'backup', 'support', 'uptime'], $featureKeys);
        $this->assertSame(['activation', 'upgrade', 'refund'], $faqKeys);
        $this->assertCount(6, config('catalog.services.site-builder.features'));
        $this->assertCount(4, config('catalog.services.site-builder.faqs'));

        foreach (['feature_pool' => $featureKeys, 'faq_pool' => $faqKeys] as $pool => $keys) {
            foreach ($keys as $key) {
                $map = config('hosting.'.$pool.'.'.$key);
                foreach (self::ALL_LOCALES as $locale) {
                    $this->assertArrayHasKey($locale, $map, $pool.'/'.$key.'/'.$locale.' must not fall back.');
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $pool.'/'.$key.'/'.$locale.' shape differs.');
                    $this->assertNotSame('', trim($this->text($map[$locale])), $pool.'/'.$key.'/'.$locale.' is empty.');
                }
                foreach (self::NEW_LOCALES as $locale) {
                    $this->assertNotSame($map['en'], $map[$locale], $pool.'/'.$key.'/'.$locale.' copies English.');
                }
            }
        }
    }

    public function test_plan_identity_prices_and_builder_contract_are_unchanged(): void
    {
        $product = config('catalog.services.site-builder');
        $plans = $product['plans'];

        $this->assertSame(['Personal', 'Business', 'Shop'], array_column($plans, 'name'));
        $this->assertSame([210, 211, 212], array_column($plans, 'pid'));
        $this->assertSame([290000, 590000, 990000], array_column($plans, 'irt'));
        $this->assertSame([2.9, 5.9, 9.9], array_column($plans, 'eur'));
        $this->assertTrue($plans[1]['popular']);
        $this->assertSame(['AI Builder', 'Drag & Drop', '100+ RTL Templates', 'SEO-Ready', 'Free SSL + Hosting'], $product['chips']);
        $this->assertSame(['type' => 'ai-builder'], $product['signature']);
    }

    public function test_studio_page_locales_render_native_demos_faq_and_service_links(): void
    {
        $english = require lang_path('en/studio-builder.php');
        foreach (self::ALL_LOCALES as $locale) {
            $copy = require lang_path($locale.'/studio-builder.php');
            $this->assertSame(array_keys($english), array_keys($copy));
            array_walk_recursive($copy, function ($value) use ($locale) {
                $this->assertIsString($value);
                $this->assertNotSame('', trim($value), $locale);
            });
            if ($locale !== 'en') {
                foreach (['title', 'description', 'h1', 'h2', 'body', 'primary', 'steps', 'demo', 'faq', 'demos'] as $key) {
                    $this->assertNotSame($english[$key], $copy[$key], $locale.'.'.$key);
                }
            }
            $prefix = $locale === 'fa' ? '' : '/'.$locale;
            $url = in_array($locale, self::NEW_LOCALES, true)
                ? '/__test/services-site-builder/'.$locale : $prefix.'/services/site-builder';
            $html = $this->get($url)->assertOk()->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr';
            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            foreach (['title', 'description', 'h1', 'h2', 'primary', 'secondary', 'q4', 'a4'] as $key) {
                $this->assertStringContainsString($copy[$key], $decoded, $locale.'.'.$key);
            }
            $this->assertSame(3, preg_match_all('~<a [^>]*href="https://studio\.servernet\.cloud/"[^>]*data-sb-link="studio"~', $html));
            $this->assertStringContainsString($prefix.'/hosting/linux" data-sb-link="hosting"', $html);
            $this->assertStringContainsString($prefix.'/domains" data-sb-link="domain"', $html);
            $this->assertStringNotContainsString('window.AIB_I18N', $html);
            $this->assertStringContainsString('site-studio-27.js', $html);
            $this->assertStringContainsString('site-studio-27.css', $html);
            $this->assertStringContainsString('product_page_view', $html);
            $this->assertSame(1, preg_match('~id="sb-data">([^<]+)</script>~', $html, $match));
            $this->assertSame($copy['demos'], json_decode($match[1], true, 32, JSON_THROW_ON_ERROR));
            $this->assertCount(3, $copy['demos']);
            foreach ($copy['demos'] as $demo) {
                $this->assertCount(7, $demo);
            }
            $this->assertSame(1, preg_match('~<script type="application/ld\+json">([^<]+)</script>\s*<div id="snb"~', $html, $schema));
            $graph = json_decode($schema[1], true, 32, JSON_THROW_ON_ERROR)['@graph'];
            $this->assertSame('Service', $graph[0]['@type']);
            $this->assertSame($locale, $graph[1]['inLanguage']);
            $this->assertCount(4, $graph[1]['mainEntity']);
            foreach ($graph[1]['mainEntity'] as $index => $entry) {
                $this->assertSame($copy['q'.($index + 1)], $entry['name']);
                $this->assertSame($copy['a'.($index + 1)], $entry['acceptedAnswer']['text']);
            }
        }
    }

    public function test_shared_hosting_page_keeps_its_original_flow(): void
    {
        $this->get('/hosting/linux')->assertOk()->assertDontSee('id="snb"', false)
            ->assertSee('id="pricing"', false)->assertDontSee('site-studio-27.js');
    }

    /** @param array<string,array<mixed>> $maps */
    private function collectLocaleMaps(array $value, string $path, array &$maps): void
    {
        if (isset($value['fa'], $value['en'], $value['tr'])) {
            $maps[$path] = $value;
        }
        foreach ($value as $key => $nested) {
            if (is_array($nested)) {
                $this->collectLocaleMaps($nested, $path.'.'.$key, $maps);
            }
        }
    }

    private function text(mixed $value): string
    {
        return is_array($value) ? implode("\n", array_map(fn ($part) => $this->text($part), $value)) : (string) $value;
    }
}
