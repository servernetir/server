<?php

namespace Tests\Feature;

use App\Http\Controllers\CountryVpsController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VpsGermanyCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.vps-germany-catalog.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/vps-germany-catalog/'.$locale, fn () => app(CountryVpsController::class)->show('DE'))
                    ->name($name);
            }
        }
    }

    public function test_germany_and_shared_vps_maps_have_all_seven_native_locales(): void
    {
        $product = config('catalog.vps.germany');
        $maps = [
            'shared.traffic' => config('catalog.vps.iran.plans.0.specs.2'),
            'shared.root' => $product['plans'][0]['specs'][3],
            'shared.snapshots' => $product['plans'][0]['specs'][4],
            'germany' => $product,
            'germany.signature' => $product['signature'],
        ];
        foreach ($product['signature']['items'] as $index => $item) {
            $maps['germany.signature.items.'.$index] = $item;
        }

        $this->assertCount(9, $maps);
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

    public function test_locale_loader_selects_reviewed_germany_copy_without_fallback(): void
    {
        $expected = [
            'ru' => ['VPS в Германии', 'Франкфурт с точки зрения сети', 'Тегеран', 'Безлимитный трафик'],
            'az' => ['Almaniya VPS-i', 'Şəbəkə baxımından Frankfurt', 'Tehran şəhəri', 'Limitsiz trafik'],
            'fr' => ['VPS en Allemagne', 'Francfort côté réseau', 'Téhéran', 'Trafic illimité'],
            'ar' => ['خادم VPS في ألمانيا', 'فرانكفورت من منظور الشبكة', 'طهران', 'حركة مرور غير محدودة'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            $product = config('catalog.vps.germany');
            $copy = lc($product);
            $signature = lc($product['signature']);
            $city = lc($product['signature']['items'][0]);
            $traffic = lc(config('catalog.vps.iran.plans.0.specs.2'));

            $this->assertSame($expected[$locale], [$copy['t'], $signature['t'], $city, $traffic], $locale);
            $this->assertNotSame($product['en']['hero_d'], $copy['hero_d'], $locale);
            $this->assertStringContainsString('10', $copy['seo_t'], $locale.' must preserve the 10 Gbit claim.');
        }
    }

    public function test_plan_identity_prices_and_network_measurements_are_unchanged(): void
    {
        $product = config('catalog.vps.germany');

        $this->assertSame(['DE-1', 'DE-2', 'DE-3'], array_column($product['plans'], 'name'));
        $this->assertSame([81, 82, 83], array_column($product['plans'], 'pid'));
        $this->assertSame([590000, 1190000, 2190000], array_column($product['plans'], 'irt'));
        $this->assertSame([5.9, 11.9, 21.9], array_column($product['plans'], 'eur'));
        $this->assertSame(['45 ms', '28 ms', '11 ms', '88 ms'], array_column($product['signature']['items'], 'ms'));
        $this->assertSame(['Frankfurt DC', 'DE-CIX', 'NVMe RAID-10', '10 Gbit', 'GDPR-Ready'], $product['chips']);
        $this->assertSame(['instant', 'root', 'net10', 'ddos', 'uptime', 'support'], $product['features']);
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
            $html = $this->get('/__test/vps-germany-catalog/'.$locale)->assertOk()->getContent();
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
