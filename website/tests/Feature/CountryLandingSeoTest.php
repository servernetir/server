<?php

namespace Tests\Feature;

use App\Services\Cloud\CountryLandingSeo;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class CountryLandingSeoTest extends TestCase
{
    use \Illuminate\Foundation\Testing\RefreshDatabase;

    public function test_country_marketing_renders_localized_guidance_and_schema_without_changing_other_products(): void
    {
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            app()->setLocale($locale);
            $html = $this->get($prefix.'/vps/germany')->assertOk()->getContent();
            $seo = app(CountryLandingSeo::class)->content('DE');
            $this->assertStringContainsString(e($seo['title']), $html);
            $this->assertStringContainsString(e($seo['network_title']), $html);
            $this->assertStringContainsString('id="country-selection-styles"', explode('</head>', $html)[0]);
            $this->assertStringContainsString(e($seo['faq'][0]['q']), $html);
            $this->assertLessThan(strpos($html, 'id="country-selection"'), strpos($html, 'id="pricing"'));
            preg_match_all('~<script type="application/ld\\+json">(.*?)</script>~s', $html, $scripts);
            $faq = null;
            foreach ($scripts[1] as $json) {
                $schema = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
                if (($schema['@type'] ?? '') === 'FAQPage') $faq = $schema;
            }
            $this->assertSame($seo['faq_ld']['mainEntity'], $faq['mainEntity']);
            $this->assertStringNotContainsString('infra-panel', $html);
        }
        $control = $this->get('/hosting/linux')->assertOk()->getContent();
        $this->assertStringNotContainsString('id="country-selection"', $control);
        $this->assertStringContainsString('infra-panel', $control);
    }

    public function test_all_locales_have_complete_profiles_and_no_fabricated_network_numbers(): void
    {
        $keys = null;
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            app()->setLocale($locale);
            $copy = Lang::get('country-seo', [], $locale, false);
            $this->assertIsArray($copy);
            $this->assertCount(42, $copy['profiles']);
            $keys ??= array_keys($copy);
            $this->assertSame($keys, array_keys($copy));
            foreach (array_keys($copy['profiles']) as $iso) {
                $seo = app(CountryLandingSeo::class)->content($iso, 'Test City');
                $this->assertStringContainsString('Test City', $seo['title']);
                $this->assertStringNotContainsString(':country', implode(' ', array_filter($seo, 'is_string')));
                $this->assertDoesNotMatchRegularExpression('/\d+\s*(ms|میلی|milisaniye)/u', $seo['network']);
                $this->assertSame($seo['faq'][0]['a'], $seo['faq_ld']['mainEntity'][0]['acceptedAnswer']['text']);
                $this->assertCount(5, $seo['checks']);
            }
        }
    }

    public function test_shared_country_guidance_uses_native_dictionary_for_each_locale(): void
    {
        $english = Lang::get('country-seo', [], 'en', false);
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            app()->setLocale($locale);
            $copy = Lang::get('country-seo', [], $locale, false);
            $service = app(CountryLandingSeo::class);
            $seo = $service->content('DE', locationLabel: 'Fixture City');
            $this->assertSame(str_replace(':place', 'Fixture City', $copy['title']), $seo['title'], $locale);
            $this->assertSame($copy['profiles']['DE'], $seo['profile'], $locale);
            $this->assertSame($copy['network_title'], $seo['network_title'], $locale);
            $this->assertSame($copy['network'], $seo['network'], $locale);
            $this->assertSame($copy['checks'], $seo['checks'], $locale);
            if ($locale !== 'en') {
                $this->assertNotSame($english['network_title'], $seo['network_title'], $locale);
            }

            // Exercise the real shared section, without registering extra
            // routes, enabling sales, or asserting full country-label parity.
            $html = view('partials.country-selection-guide', ['countrySeo' => $seo, 'hasHourlyPlans' => false])->render();
            $this->assertStringContainsString('id="country-selection"', $html, $locale);
            foreach ([$seo['check_title'], $seo['profile'], $seo['network_title'], $seo['network'], ...$seo['checks']] as $text) {
                $this->assertStringContainsString(e($text), $html, $locale);
            }
            $this->assertStringNotContainsString('country-seo.', $html, $locale);
            $this->assertStringNotContainsString(':country', $html, $locale);

            $restricted = $service->content('IR', catalogRestricted: true);
            $this->assertSame($copy['restricted']['title'], $restricted['title'], $locale);
            $this->assertSame($copy['restricted']['intro'], $restricted['intro'], $locale);
            $this->assertSame($copy['restricted']['faq'], $restricted['faq'], $locale);
        }
    }

    public function test_context_distinguishes_priority_markets_without_guaranteed_latency(): void
    {
        app()->setLocale('en');
        $s = app(CountryLandingSeo::class);
        $this->assertStringContainsString('Istanbul', $s->content('AE')['profile']);
        $this->assertStringContainsString('regulatory', $s->content('SA')['profile']);
        $this->assertStringContainsString('database', $s->content('PH')['profile']);
        $this->assertStringContainsString('Hanoi', $s->content('VN')['profile']);
        $this->assertStringNotContainsString('95 ms', $s->content('DE')['intro']);
    }

    public function test_editorial_partial_escapes_untrusted_location_names(): void
    {
        app()->setLocale('en');
        $seo = app(CountryLandingSeo::class)->content('<script>bad</script>');
        $html = view('partials.country-selection-guide', ['countrySeo' => $seo])->render();
        $this->assertStringNotContainsString('<script>bad</script>', $html);
        $this->assertStringContainsString('&lt;SCRIPT&gt;', $html);
        $this->assertStringContainsString('network', strtolower($html));
    }

    public function test_country_workload_links_keep_the_locale_and_only_offer_hourly_comparison_when_available(): void
    {
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            $html = $this->get($prefix.'/vps/germany')->assertOk()->getContent();
            $this->assertSame(1, preg_match('~<section[^>]+id="vps-use-cases"[^>]*>(.*?)</section>~s', $html, $guide));
            foreach (['/hosting/linux', '/docs/connecting-to-linux-server-ssh', '/gpu', '/cloud'] as $target) {
                $this->assertStringContainsString('href="'.url($prefix.$target).'"', $guide[1]);
            }
            $this->assertStringNotContainsString('hourly-calculator', $guide[1]);
            $this->assertStringNotContainsString('vps-guide.', $guide[1]);
            $this->assertStringContainsString('id="vps-country-faq"', $html);
            $this->assertStringContainsString('href="#vps-country-faq"', $html);

            $withHourly = view('partials.country-workloads', ['country' => 'Test Country', 'hasHourlyPlans' => true])->render();
            $this->assertStringContainsString('href="'.url($prefix.'/vps/hourly').'#hourly-calculator"', $withHourly);
        }
    }
}
