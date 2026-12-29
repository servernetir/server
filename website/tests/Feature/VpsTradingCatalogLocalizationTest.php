<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VpsTradingCatalogLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::ALL_LOCALES as $locale) {
            $name = 'test.vps-trading-catalog.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/vps-trading-catalog/'.$locale, fn () => app(CatalogController::class)->show('vps', 'trading'))
                    ->name($name);
            }
        }
    }

    public function test_every_trading_vps_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.vps.trading'), 'trading', $maps);

        $this->assertCount(15, $maps, 'The whole trading VPS product, including repeated plan specs, must be audited.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertNotSame('', trim($this->text($map[$locale])), $path.'/'.$locale.' is empty.');
                $this->assertSame(is_array($map['en']), is_array($map[$locale]), $path.'/'.$locale.' type differs.');
                if (is_array($map['en'])) {
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $path.'/'.$locale.' shape differs.');
                }
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($this->text($map['en']), $this->text($map[$locale]), $path.'/'.$locale.' copies English.');
            }
        }
    }

    public function test_shared_features_and_faqs_used_by_trading_vps_are_native(): void
    {
        $product = config('catalog.vps.trading');
        $featureKeys = array_values(array_filter($product['features'], 'is_string'));
        $faqKeys = array_values(array_filter($product['faqs'], 'is_string'));

        $this->assertSame(['uptime', 'instant', 'support', 'backup'], $featureKeys);
        $this->assertSame(['activation', 'upgrade', 'refund'], $faqKeys);

        foreach (['feature_pool' => $featureKeys, 'faq_pool' => $faqKeys] as $pool => $keys) {
            foreach ($keys as $key) {
                $map = config('hosting.'.$pool.'.'.$key);
                foreach (self::ALL_LOCALES as $locale) {
                    $this->assertArrayHasKey($locale, $map, $pool.'/'.$key.'/'.$locale.' must not fall back.');
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $pool.'/'.$key.'/'.$locale.' shape differs.');
                    $this->assertNotSame('', trim(implode(' ', $map[$locale])), $pool.'/'.$key.'/'.$locale.' is empty.');
                }
                foreach (self::NEW_LOCALES as $locale) {
                    $this->assertNotSame($map['en'], $map[$locale], $pool.'/'.$key.'/'.$locale.' copies English.');
                }
            }
        }
    }

    public function test_locale_loader_selects_reviewed_trading_copy_and_preserves_terms(): void
    {
        $expected = [
            'ru' => ['Торговый VPS', 'Задержка до серверов брокеров', 'ServerNet — внутри LD4'],
            'az' => ['Ticarət VPS-i', 'Broker serverlərinə gecikmə', 'ServerNet — LD4 daxilində'],
            'fr' => ['VPS de trading', 'Latence vers les serveurs de courtiers', 'ServerNet — à l’intérieur de LD4'],
            'ar' => ['خادم VPS للتداول', 'زمن الاستجابة إلى خوادم الوسطاء', 'ServerNet — داخل LD4'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            $product = config('catalog.vps.trading');
            $copy = lc($product);
            $signature = lc($product['signature']);
            $bar = lc($product['signature']['items'][0]);

            $this->assertSame($expected[$locale], [$copy['t'], $signature['t'], $bar], $locale);
            foreach (['LD4', 'NY4', 'MetaTrader', 'Windows Server', '99.99%'] as $term) {
                $this->assertStringContainsString($term, $copy['seo_d'].$copy['hero_d'], $locale.'/'.$term);
            }
            $this->assertSame('MetaTrader', substr(lc($product['plans'][0]['specs'][3]), 0, 10), $locale);
        }
    }

    public function test_plan_identity_prices_measurements_and_product_contract_are_unchanged(): void
    {
        $product = config('catalog.vps.trading');

        $this->assertSame(['TR-1', 'TR-2', 'TR-3'], array_column($product['plans'], 'name'));
        $this->assertSame([90, 91, 92], array_column($product['plans'], 'pid'));
        $this->assertSame([890000, 1490000, 2690000], array_column($product['plans'], 'irt'));
        $this->assertSame([8.9, 14.9, 26.9], array_column($product['plans'], 'eur'));
        $this->assertSame(['0.9 ms', '25 ms', '180 ms'], array_column($product['signature']['items'], 'val'));
        $this->assertSame(['100%', '12%', '3%'], array_column($product['signature']['items'], 'w'));
        $this->assertTrue($product['signature']['items'][0]['hl']);
        $this->assertSame(['LD4 / NY4', 'MT4 / MT5 Ready', 'Windows Server', '99.99% SLA', 'Low-Latency Network'], $product['chips']);
        $this->assertSame(['uptime', 'instant', 'support', 'backup'], array_slice($product['features'], 0, 4));
        $this->assertSame('activation', $product['faqs'][0]);
        $this->assertSame(['upgrade', 'refund'], array_slice($product['faqs'], -2));
        $this->assertTrue($product['plans'][1]['popular']);
    }

    public function test_shared_catalog_template_renders_trading_page_in_each_new_language(): void
    {
        $titles = [];
        foreach (self::ALL_LOCALES as $locale) {
            $copy = require lang_path($locale.'/trading.php');
            $this->assertNotContains($copy['title'], $titles);
            $titles[] = $copy['title'];
            $response = $this->get('/__test/vps-trading-catalog/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = in_array($locale, ['ar','fa'], true) ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString('id="pricing"', $html);
            $this->assertStringContainsString('id="faq"', $html);
            $this->assertSame(3, substr_count($html, '<article class="plan'));
            foreach (['title','description','q1','a1','q2','a2','terms','waiting'] as $key) {
                $this->assertStringContainsString($copy[$key], $decoded, $locale.'/'.$key);
            }
            $this->assertStringContainsString('data-ordering="closed"', $html);
            $this->assertStringNotContainsString('LD4', $decoded);
            $this->assertStringNotContainsString('NY4', $decoded);
            $this->assertStringNotContainsString('data-profile="TR-4"', $html);
            foreach ([1=>1280000,2=>2480000,3=>4880000] as $n=>$price) {
                $this->assertStringContainsString('data-profile="TR-'.$n.'"', $html);
                $this->assertSame($locale === 'fa', str_contains($html, 'data-irt="'.$price.'"'));
            }
            if ($locale === 'fa') {
                foreach ([1408000,2728000,5368000] as $total) {
                    $this->assertStringContainsString(fa_num(number_format($total)), $decoded);
                }
            }
        }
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
