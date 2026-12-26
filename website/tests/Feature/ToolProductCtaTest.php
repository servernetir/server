<?php

namespace Tests\Feature;

use App\Http\Controllers\WebToolsController;
use App\Support\InternationalMarket;
use App\Support\PublicMenuPages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ToolProductCtaTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_eligible_tool_renders_localized_product_links_without_changing_its_free_offer(): void
    {
        Http::preventStrayRequests();
        $paths = array_merge(
            array_map(fn ($slug) => '/tools/'.$slug, ['seo', 'whois', 'ip', 'domain-ideas', 'speedtest']),
            array_map(fn ($slug) => '/webtools/'.$slug, WebToolsController::slugs()),
        );

        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            foreach ($paths as $path) {
                $response = $this->get($prefix.$path)->assertOk();
                $html = $response->getContent();
                $xpath = $this->document($html);
                $cta = $xpath->query('//section[@aria-labelledby="tool-next-step-title"]');
                $this->assertSame(1, $cta->length, $prefix.$path);
                $links = $xpath->query('.//a[@data-tool-product]', $cta->item(0));
                if ($path === '/webtools/age-calculator') {
                    self::assertSame(0, $links->length);
                    self::assertSame(url($prefix.'/webtools/date-difference'), $xpath->evaluate('string(.//a/@href)', $cta->item(0)));
                } else {
                    $this->assertSame(1, $links->length, $prefix.$path);
                    $this->assertContains($links->item(0)->getAttribute('href'), [
                        url($prefix.'/domains'), url($prefix.'/vps/hourly'), url($prefix.'/hosting/linux'),
                        url($prefix.'/cloud/n8n'), url($prefix.'/cloud'), url($prefix.'/gpu'), url($prefix.'/ai/compare'),
                    ]);
                    $this->assertSame(basename($path), $links->item(0)->getAttribute('data-tool-slug'));
                    foreach (['/status', '/sla'] as $target) {
                        $this->assertSame(1, $xpath->query('.//a[@href="'.url($prefix.$target).'"]', $cta->item(0))->length);
                    }
                }
                $this->assertStringNotContainsString('tool-next-step.', $cta->item(0)->textContent);
                $this->assertSame(1, $xpath->query('//h1')->length);
                $this->assertSame(url($prefix.$path), $xpath->evaluate('string(//link[@rel="canonical"]/@href)'));
                $this->assertSame(40, strlen($xpath->evaluate('string(//meta[@name="csrf-token"]/@content)')));

                $apps = [];
                foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
                    $schema = json_decode($script->textContent, true, flags: JSON_THROW_ON_ERROR);
                    if (($schema['@type'] ?? '') === 'WebApplication') $apps[] = $schema;
                }
                $this->assertCount(1, $apps);
                $this->assertSame($locale, $apps[0]['inLanguage']);
                $this->assertEquals(0, $apps[0]['offers']['price']);
                $this->assertSame('IRR', $apps[0]['offers']['priceCurrency']);
            }
        }
        Http::assertNothingSent();
    }

    public function test_representative_tools_link_to_the_matching_product_family_in_every_locale(): void
    {
        $expectations = [
            '/tools/whois' => ['domain', '/domains'],
            '/tools/domain-ideas' => ['domain', '/domains'],
            '/tools/ip' => ['vps', '/vps/hourly'],
            '/tools/seo' => ['hosting', '/hosting/linux'],
            '/webtools/qr-generator' => ['domain', '/domains'],
            '/webtools/json-formatter' => ['vps', '/vps/hourly'],
            '/webtools/meta-tag-generator' => ['hosting', '/hosting/linux'],
            '/webtools/text-counter' => ['project', '/hosting/linux'],
        ];
        foreach (['', '/en', '/tr'] as $prefix) {
            foreach ($expectations as $path => [$family, $target]) {
                $xpath = $this->document($this->get($prefix.$path)->assertOk()->getContent());
                $this->assertSame(1, $xpath->query('//section[@aria-labelledby="tool-next-step-title"]//a[@data-tool-product="'.$family.'" and @href="'.url($prefix.$target).'"]')->length);
            }
        }
    }

    public function test_contextual_links_are_native_specific_and_independent_of_tool_inputs(): void
    {
        Http::preventStrayRequests();
        foreach (['home_only', 'shared_home', 'shared_hourly', 'shared_vps', 'shared_gpu', 'shared_products',
            'shared_python', 'shared_n8n', 'shared_menu'] as $setting) {
            config(['international-market.'.$setting.'_locales' => InternationalMarket::PILOT_LOCALES]);
        }
        config(['international-market.enabled_locales' => implode(',', InternationalMarket::PILOT_LOCALES)]);
        $menuPaths = array_column(PublicMenuPages::definitions(), 'path');
        $topics = [
            'calendar' => [['jalali-converter', 'date-difference', 'date-calculator', 'timestamp-converter'], '/cloud/n8n', '/blog/n8n-automation-for-business'],
            'birthday' => [['age-calculator'], '/webtools/date-difference', null],
            'latency' => [['ping', 'global-ping', 'speedtest', 'ip'], '/vps/hourly', '/webtools/vps-hourly-vs-monthly'],
            'payload' => [['json-formatter', 'json-tree'], '/vps/hourly', '/hosting/python'],
            'compute' => [['vps-hourly-vs-monthly'], '/cloud', '/blog/hourly-vs-monthly-billing'],
            'render' => [['comfyui-gpu-cost'], '/gpu', '/blog/comfyui-hourly-gpu-guide'],
            'tokens' => [['ai-token-cost'], '/ai/compare', '/ai/docs'],
            'names' => [['domain-ideas', 'whois'], '/domains', '/blog/choosing-a-domain-extension'],
        ];
        $titles = [];
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            app()->setLocale($locale);
            $copy = require lang_path($locale.'/tool-next-step.php');
            $prefix = $locale === 'fa' ? '' : '/'.$locale;
            foreach ($topics as $topic => [$slugs, $primary, $secondary]) {
                $titles[$topic][] = $copy[$topic]['title'];
                foreach ($slugs as $slug) {
                    $html = view('partials.tool-next-step', compact('slug'))->render();
                    $label = $locale.'/'.$slug;
                    // Some new calculator routes are only present in the deployed
                    // seven-language catalog. No cross-language fallback is allowed.
                    $nativeRoute = in_array($locale, ['fa', 'en', 'tr'], true);
                    if (! $nativeRoute && (
                        (in_array($topic, ['birthday', 'tokens'], true) && ! in_array($primary, $menuPaths, true))
                        || ($topic === 'compute' && ! InternationalMarket::isPublished($locale) && ! InternationalMarket::isSharedPageLocale($locale, 'vps'))
                    )) {
                        self::assertSame('', trim($html), $label);
                        continue;
                    }
                    $dom = $this->document('<meta charset="UTF-8">'.$html);
                    $links = $dom->query('//section/div/a | //section/div/p/a');
                    $actual = [];
                    foreach ($links as $link) {
                        $target = parse_url($link->getAttribute('href'), PHP_URL_PATH);
                        self::assertStringStartsWith($prefix.'/', $target, $label);
                        self::assertNull(parse_url($link->getAttribute('href'), PHP_URL_QUERY));
                        self::assertNotContains($target, $actual, $label);
                        $actual[] = $target;
                        $field = $target === $prefix.$primary ? 'action' : 'related';
                        self::assertSame($copy[$topic][$field], trim($link->textContent), $label);
                    }
                    self::assertContains($prefix.$primary, $actual, $label);
                    if ($secondary && ($nativeRoute || $secondary === '/hosting/python' || in_array($secondary, $menuPaths, true) || count($actual) > 1)) {
                        self::assertContains($prefix.$secondary, $actual, $label);
                    }
                    self::assertSame($copy[$topic]['title'], $dom->evaluate('string(//h2)'), $label);
                    self::assertSame($topic === 'birthday' ? 0 : 1, $dom->query('//*[@data-tool-product]')->length);
                    self::assertStringNotContainsString('/hosting/linux', $html);
                    self::assertStringNotContainsString('tool-next-step.', strip_tags($html));
                }
            }
        }
        foreach ($titles as $variants) {
            self::assertCount(7, array_unique($variants));
        }
        Http::assertNothingSent();
    }

    private function document(string $html): \DOMXPath
    {
        $document = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new \DOMXPath($document);
    }
}
