<?php

namespace Tests\Feature;

use App\Http\Controllers\CountryVpsController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VpsEnglandCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.vps-england-catalog.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/vps-england-catalog/'.$locale, fn () => app(CountryVpsController::class)->show('GB'))
                    ->name($name);
            }
        }
    }

    public function test_england_vps_maps_have_all_seven_native_locales(): void
    {
        $product = config('catalog.vps.england');
        $maps = [
            'england' => $product,
            'england.signature' => $product['signature'],
        ];
        foreach ($product['signature']['items'] as $index => $item) {
            $maps['england.signature.items.'.$index] = $item;
        }

        $this->assertCount(6, $maps);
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

    public function test_locale_loader_selects_reviewed_england_copy_without_fallback(): void
    {
        $expected = [
            'ru' => ['VPS в Великобритании', 'Задержка из ключевых точек', 'Амстердам'],
            'az' => ['Böyük Britaniya VPS-i', 'Əsas məkanlardan gecikmə', 'Amsterdam şəhəri'],
            'fr' => ['VPS au Royaume-Uni', 'Latence depuis les emplacements clés', 'Amsterdam, Pays-Bas'],
            'ar' => ['خادم VPS في المملكة المتحدة', 'زمن الاستجابة من المواقع الرئيسية', 'أمستردام'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            $product = config('catalog.vps.england');
            $copy = lc($product);
            $signature = lc($product['signature']);
            $city = lc($product['signature']['items'][0]);

            $this->assertSame($expected[$locale], [$copy['t'], $signature['t'], $city], $locale);
            $this->assertNotSame($product['en']['hero_d'], $copy['hero_d'], $locale);
            $this->assertStringContainsString('LINX', $copy['seo_t'], $locale.' must preserve the exchange claim.');
            $this->assertStringContainsString('NVMe', $copy['seo_d'], $locale.' must preserve the storage claim.');
            $this->assertStringContainsString('IP', $copy['seo_d'], $locale.' must preserve the dedicated-IP claim.');
        }
    }

    public function test_plan_identity_prices_and_network_measurements_are_unchanged(): void
    {
        $product = config('catalog.vps.england');

        $this->assertSame(['GB-1', 'GB-2', 'GB-3'], array_column($product['plans'], 'name'));
        $this->assertSame([145, 146, 147], array_column($product['plans'], 'pid'));
        $this->assertSame([650000, 1290000, 2390000], array_column($product['plans'], 'irt'));
        $this->assertSame([6.5, 12.9, 23.9], array_column($product['plans'], 'eur'));
        $this->assertSame(['9 ms', '15 ms', '8 ms', '90 ms'], array_column($product['signature']['items'], 'ms'));
        $this->assertSame(['London DC', 'LINX', 'NVMe RAID-10', '10 Gbit', 'IPv4 + IPv6'], $product['chips']);
        $this->assertSame(['instant', 'root', 'net10', 'scale', 'uptime', 'support'], $product['features']);
        $this->assertSame(['activation', 'os', 'manage', 'refund'], $product['faqs']);
        $this->assertTrue($product['plans'][1]['popular']);
    }

    public function test_real_country_template_keeps_native_lang_direction_and_shared_layout(): void
    {
        $catalogLabels = [
            'ru' => 'Виртуальные серверы',
            'az' => 'Virtual serverlər',
            'fr' => 'Serveurs virtuels',
            'ar' => 'الخوادم الافتراضية',
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $html = $this->get('/__test/vps-england-catalog/'.$locale)->assertOk()->getContent();
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html, $locale);
            $this->assertSame(1, substr_count($html, '<h1'), $locale);
            $this->assertStringContainsString('id="pricing"', $html, $locale);
            $this->assertStringContainsString('id="country-selection"', $html, $locale);
            $this->assertStringContainsString('id="vps-country-faq"', $html, $locale);
            $this->assertStringContainsString($catalogLabels[$locale], html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $locale);
            $this->assertStringNotContainsString('Virtual servers', $html, $locale.' must not fall back to English navigation.');
        }
    }

    private function text(mixed $value): string
    {
        return is_array($value) ? implode("\n", array_map(fn ($part) => $this->text($part), $value)) : (string) $value;
    }
}
