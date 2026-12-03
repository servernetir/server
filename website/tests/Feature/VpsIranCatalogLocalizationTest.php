<?php

namespace Tests\Feature;

use App\Http\Controllers\CountryVpsController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VpsIranCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::ALL_LOCALES as $locale) {
            $name = 'test.vps-iran-catalog.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/vps-iran-catalog/'.$locale, fn () => app(CountryVpsController::class)->show('IR'))
                    ->name($name);
            }
        }
    }

    public function test_iran_vps_maps_have_all_seven_native_locales(): void
    {
        $product = config('catalog.vps.iran');
        $maps = [
            'iran' => $product,
            'iran.signature' => $product['signature'],
        ];
        foreach ($product['signature']['items'] as $index => $item) {
            $maps['iran.signature.items.'.$index] = $item;
        }

        $this->assertCount(7, $maps);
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

    public function test_locale_loader_selects_reviewed_iran_copy_without_fallback(): void
    {
        $expected = [
            'ru' => ['VPS в Иране', 'Пинг из городов Ирана', 'Тегеран'],
            'az' => ['İran VPS-i', 'İran şəhərlərindən ping', 'Tehran şəhəri'],
            'fr' => ['VPS en Iran', 'Ping depuis les villes iraniennes', 'Téhéran'],
            'ar' => ['خادم VPS في إيران', 'زمن الاستجابة من المدن الإيرانية', 'طهران'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            $product = config('catalog.vps.iran');
            $copy = lc($product);
            $signature = lc($product['signature']);
            $city = lc($product['signature']['items'][0]);

            $this->assertSame($expected[$locale], [$copy['t'], $signature['t'], $city], $locale);
            $this->assertNotSame($product['en']['hero_d'], $copy['hero_d'], $locale);
            $this->assertStringContainsString('1', $copy['seo_t'], $locale.' must preserve the 1 ms claim.');
            $this->assertStringContainsString('NVMe', $copy['seo_d'], $locale.' must preserve the storage claim.');
        }
    }

    public function test_plan_identity_prices_and_network_measurements_are_unchanged(): void
    {
        $product = config('catalog.vps.iran');

        $this->assertSame(['IR-1', 'IR-2', 'IR-3', 'IR-4'], array_column($product['plans'], 'name'));
        $this->assertSame([70, 71, 72, 73], array_column($product['plans'], 'pid'));
        $this->assertSame([490000, 990000, 1890000, 3490000], array_column($product['plans'], 'irt'));
        $this->assertSame([4.9, 9.9, 18.9, 34.9], array_column($product['plans'], 'eur'));
        $this->assertSame(['1 ms', '8 ms', '14 ms', '12 ms', '10 ms'], array_column($product['signature']['items'], 'ms'));
        $this->assertSame(['NVMe RAID-10', 'Tehran DC', '1 Gbit Port', 'IPv4 + IPv6', 'Anti-DDoS'], $product['chips']);
        $this->assertSame(['instant', 'root', 'scale', 'ddos', 'uptime', 'support'], $product['features']);
        $this->assertSame(['activation', 'os', 'manage', 'refund'], $product['faqs']);
        $this->assertTrue($product['plans'][1]['popular']);
    }

    public function test_existing_iran_public_gate_and_persian_shared_layout_are_unchanged(): void
    {
        $html = $this->get('/__test/vps-iran-catalog/fa')->assertOk()->getContent();

        $this->assertStringContainsString('<html lang="fa" dir="rtl">', $html);
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('id="pricing"', $html);
        $this->assertStringContainsString('id="country-selection"', $html);
        $this->assertStringContainsString('id="vps-country-faq"', $html);

        foreach (['en', 'tr', ...self::NEW_LOCALES] as $locale) {
            $this->get('/__test/vps-iran-catalog/'.$locale)->assertNotFound();
        }
    }

    private function text(mixed $value): string
    {
        return is_array($value) ? implode("\n", array_map(fn ($part) => $this->text($part), $value)) : (string) $value;
    }
}
