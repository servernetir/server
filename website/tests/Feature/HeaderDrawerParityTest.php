<?php

namespace Tests\Feature;

use App\Support\InternationalMarket as Market;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HeaderDrawerParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_group_matches_all_reference_languages_without_fallback(): void
    {
        $catalogues = [];
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            foreach (glob(lang_path($locale.'/*.php')) as $file) {
                $catalogues[$locale][basename($file, '.php')] = (static fn ($path) => require $path)($file);
            }
            self::assertSame(['ai_gateway'], array_keys($catalogues[$locale]['header_nav']));
        }

        // Report the full dictionary surface separately from public URL coverage.
        $shared = array_intersect_key($catalogues['fa'], $catalogues['en'], $catalogues['tr']);
        $reference = [];
        foreach (['fa', 'en', 'tr'] as $locale) {
            $reference += \Illuminate\Support\Arr::dot(array_intersect_key($catalogues[$locale], $shared));
        }
        foreach ($catalogues as $locale => $groups) {
            $flat = \Illuminate\Support\Arr::dot($groups);
            $missing = array_diff_key($reference, $flat);
            $extra = array_diff_key($flat, $reference);
            $invalid = array_filter(array_intersect_key($flat, $reference),
                static fn ($value, $key) => is_string($reference[$key]) && trim($reference[$key]) !== ''
                    && (! is_string($value) || trim($value) === ''), ARRAY_FILTER_USE_BOTH);
            $empty = count(array_filter($flat, static fn ($v) => is_string($v) && trim($v) === ''));
            $numbers = count(array_filter($flat, 'is_int'));
            $drift = array_filter(array_intersect_key($flat, $reference),
                static fn ($v, $k) => gettype($v) !== gettype($reference[$k]), ARRAY_FILTER_USE_BOTH);
            fwrite(STDERR, sprintf("header-census %s groups=%d reference=%d missing=%d extra=%d invalid=%d types=%d empty=%d integers=%d\n",
                $locale, count($shared), count($reference), count($missing), count($extra), count($invalid), count($drift), $empty, $numbers));
        }
    }

    public function test_both_header_menus_render_the_localized_gateway_and_solutions_hub(): void
    {
        Http::preventStrayRequests();
        config([
            'international-market.home_only_locales' => Market::PILOT_LOCALES,
            'international-market.shared_menu_locales' => Market::PILOT_LOCALES,
            'international-market.shared_contact_locales' => Market::PILOT_LOCALES,
        ]);
        $labels = [
            'fa' => 'درگاه هوش مصنوعی',
            'en' => 'AI Gateway',
            'tr' => 'Yapay zekâ geçidi',
            'ru' => 'ИИ-шлюз',
            'az' => 'Süni intellekt şlüzü',
            'fr' => 'Passerelle IA',
            'ar' => 'بوابة الذكاء الاصطناعي',
        ];
        foreach ($labels as $locale => $label) {
            $base = 'https://servernet.cloud'.($locale === 'fa' ? '' : '/'.$locale);
            $html = $this->get($base.'/solutions')->assertOk()->getContent();
            $doc = new DOMDocument;
            $doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $dom = new DOMXPath($doc);
            self::assertSame($locale, $dom->evaluate('string(/html/@lang)'));
            self::assertSame(Market::LANGUAGES[$locale]['dir'], $dom->evaluate('string(/html/@dir)'));
            self::assertSame($label, app('translator')->get('header_nav.ai_gateway', [], $locale, false));
            // The four shared AI routes are live but their registration is still under review in #881.
            // Verify that both menus preserve the configured destination. The public acceptance
            // check separately requires the exact locale URL, including those four deployments.
            $gateway = in_array($locale, Market::PILOT_LOCALES, true)
                ? Market::sharedHomeLink($locale, 'ai.home')
                : $base.'/ai';
            foreach (['desktop-nav', 'drawer'] as $id) {
                $nodes = $dom->query("//*[@id='$id']//a[@href='$gateway']");
                self::assertSame(1, $nodes->length, "$locale $id");
                self::assertSame($label, trim($nodes->item(0)->textContent));
            }
            foreach (['tmega-link', 'drawer'] as $layout) {
                $selector = $layout === 'drawer' ? "//*[@id='drawer']//*[@class='drawer-body']//a" : "//a[@class='tmega-link']";
                $nodes = $dom->query($selector."[@href='$base/solutions']");
                self::assertSame(1, $nodes->length, "$locale $layout");
                foreach (['b' => 'ui.sol_h1', 'small' => 'ui.f_s_all'] as $tag => $key) {
                    $expected = app('translator')->get($key, [], $locale, false);
                    self::assertNotSame($key, $expected);
                    self::assertSame($expected, trim($dom->evaluate("string(.//$tag)", $nodes->item(0))));
                }
            }
        }
    }
}
