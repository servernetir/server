<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

class VpsCloudOsCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUCTS = ['cloud', 'linux', 'windows'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::PRODUCTS as $product) {
            foreach (self::NEW_LOCALES as $locale) {
                $name = 'test.vps-cloud-os-catalog.'.$product.'.'.$locale;
                if (! Route::has($name)) {
                    Route::middleware(['web', 'locale:'.$locale])
                        ->get('/__test/vps-cloud-os-catalog/'.$product.'/'.$locale, function () use ($product) {
                            $render = new ReflectionMethod(CatalogController::class, 'render');

                            return $render->invoke(app(CatalogController::class), 'vps', $product);
                        })
                        ->name($name);
                }
            }
        }
    }

    public function test_all_remaining_cloud_linux_and_windows_locale_maps_are_native_and_shape_equal(): void
    {
        $maps = [];
        foreach (self::PRODUCTS as $product) {
            $this->collectLocaleMaps(config('catalog.vps.'.$product), $product, $maps);
        }

        $this->assertCount(32, $maps, 'The three roots, repeated plan specs, shared traffic/root specs and two custom FAQs must all be audited.');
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

    public function test_locale_loader_selects_reviewed_copy_and_preserves_technical_terms(): void
    {
        $expected = [
            'ru' => ['Облачный VPS', 'или ~€0,016/час', 'Как именно работает почасовая оплата?', 'Linux VPS', 'Иран или Европа', 'Windows VPS', 'Лицензия Windows оплачивается отдельно?'],
            'az' => ['Bulud VPS-i', 'və ya ~€0,016/saat', 'Saatlıq ödəniş dəqiq necə işləyir?', 'Linux VPS-i', 'İran və ya Avropa', 'Windows VPS-i', 'Windows lisenziyası ayrıca ödənilir?'],
            'fr' => ['VPS cloud', 'ou ~0,016 €/heure', 'Comment fonctionne exactement la facturation horaire ?', 'VPS Linux', 'Iran ou Europe', 'VPS Windows', 'La licence Windows est-elle facturée séparément ?'],
            'ar' => ['خادم VPS سحابي', 'أو نحو €0.016/ساعة', 'كيف يعمل الدفع الساعي بالتحديد؟', 'خادم Linux VPS', 'إيران أو أوروبا', 'خادم Windows VPS', 'هل تُحتسب رخصة Windows بشكل منفصل؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            $cloud = config('catalog.vps.cloud');
            $linux = config('catalog.vps.linux');
            $windows = config('catalog.vps.windows');

            $this->assertSame($expected[$locale], [
                lc($cloud)['t'],
                lc($cloud['plans'][1]['specs'][2]),
                lc($cloud['faqs'][2])['q'],
                lc($linux)['t'],
                lc($linux['plans'][0]['specs'][2]),
                lc($windows)['t'],
                lc($windows['faqs'][1])['q'],
            ], $locale);

            $copy = $this->text(lc($cloud)).$this->text(lc($linux)).$this->text(lc($windows));
            foreach (['VPS', 'NVMe', 'IP', 'Ubuntu', 'Debian', 'Windows', 'RDP'] as $term) {
                $this->assertStringContainsString($term, $copy, $locale.'/'.$term);
            }
        }
    }

    public function test_plan_identity_prices_resources_and_product_contracts_are_unchanged(): void
    {
        $expected = [
            'cloud' => [
                'names' => ['CV-1', 'CV-2', 'CV-4'], 'pids' => [96, 97, 98],
                'irt' => [590000, 1090000, 1990000], 'eur' => [5.9, 10.9, 19.9],
                'resources' => ['1 vCPU / 2 GB RAM', '2 vCPU / 4 GB RAM', '4 vCPU / 8 GB RAM'],
                'features' => ['hourly', 'scale', 'instant', 'net10', 'backup', 'support'],
            ],
            'linux' => [
                'names' => ['LNX-1', 'LNX-2', 'LNX-4'], 'pids' => [99, 100, 101],
                'irt' => [490000, 990000, 1890000], 'eur' => [4.9, 9.9, 18.9],
                'resources' => ['1 vCPU / 2 GB RAM', '2 vCPU / 4 GB RAM', '4 vCPU / 8 GB RAM'],
                'features' => ['instant', 'root', 'scale', 'net10', 'backup', 'support'],
            ],
            'windows' => [
                'names' => ['WVP-1', 'WVP-2', 'WVP-3'], 'pids' => [102, 103, 104],
                'irt' => [890000, 1490000, 2690000], 'eur' => [8.9, 14.9, 26.9],
                'resources' => ['2 vCPU / 4 GB RAM', '4 vCPU / 8 GB RAM', '8 vCPU / 16 GB RAM'],
                'features' => ['instant', 'scale', 'backup', 'ddos', 'uptime', 'support'],
            ],
        ];

        foreach ($expected as $slug => $contract) {
            $product = config('catalog.vps.'.$slug);
            $this->assertSame($contract['names'], array_column($product['plans'], 'name'), $slug.'/names');
            $this->assertSame($contract['pids'], array_column($product['plans'], 'pid'), $slug.'/pids');
            $this->assertSame($contract['irt'], array_column($product['plans'], 'irt'), $slug.'/irt');
            $this->assertSame($contract['eur'], array_column($product['plans'], 'eur'), $slug.'/eur');
            $this->assertSame($contract['resources'], array_column(array_column($product['plans'], 'specs'), 0), $slug.'/resources');
            $this->assertSame($contract['features'], $product['features'], $slug.'/features');
            $this->assertTrue($product['plans'][1]['popular'], $slug.'/popular');
        }
    }

    public function test_shared_catalog_template_renders_each_product_in_each_new_language(): void
    {
        $expected = [
            'cloud' => [
                'ru' => ['Облачный VPS', 'или ~€0,016/час', 'Как именно работает почасовая оплата?'],
                'az' => ['Bulud VPS-i', 'və ya ~€0,016/saat', 'Saatlıq ödəniş dəqiq necə işləyir?'],
                'fr' => ['VPS cloud', 'ou ~0,016 €/heure', 'Comment fonctionne exactement la facturation horaire ?'],
                'ar' => ['خادم VPS سحابي', 'أو نحو €0.016/ساعة', 'كيف يعمل الدفع الساعي بالتحديد؟'],
            ],
            'linux' => [
                'ru' => ['Linux VPS', 'Иран или Европа', 'выбор разработчиков.'],
                'az' => ['Linux VPS-i', 'İran və ya Avropa', 'tərtibatçıların seçimi.'],
                'fr' => ['VPS Linux', 'Iran ou Europe', 'le choix des développeurs.'],
                'ar' => ['خادم Linux VPS', 'إيران أو أوروبا', 'خيار المطوّرين.'],
            ],
            'windows' => [
                'ru' => ['Windows VPS', 'Проверьте условия лицензии Windows', 'Лицензия Windows оплачивается отдельно?'],
                'az' => ['Windows VPS-i', 'Windows lisenziyasının şərtlərini yoxlayın', 'Windows lisenziyası ayrıca ödənilir?'],
                'fr' => ['VPS Windows', 'Vérifiez les conditions de licence Windows', 'La licence Windows est-elle facturée séparément ?'],
                'ar' => ['خادم Windows VPS', 'راجع شروط ترخيص Windows', 'هل تُحتسب رخصة Windows بشكل منفصل؟'],
            ],
        ];

        foreach (self::PRODUCTS as $product) {
            foreach (self::NEW_LOCALES as $locale) {
                $response = $this->get('/__test/vps-cloud-os-catalog/'.$product.'/'.$locale)->assertOk();
                $html = $response->getContent();
                $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $direction = $locale === 'ar' ? 'rtl' : 'ltr';

                $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
                $this->assertSame(1, substr_count($html, '<h1'));
                $this->assertStringContainsString('id="pricing"', $html);
                $this->assertStringContainsString('id="faq"', $html);
                $this->assertSame(3, substr_count($html, '<article class="plan'));
                foreach ($expected[$product][$locale] as $copy) {
                    $this->assertStringContainsString($copy, $decoded, $product.'/'.$locale.'/'.$copy);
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
