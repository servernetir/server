<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

class VpsGpuCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.vps-gpu-catalog.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/vps-gpu-catalog/'.$locale, function () {
                        $render = new ReflectionMethod(CatalogController::class, 'render');

                        return $render->invoke(app(CatalogController::class), 'vps', 'gpu');
                    })
                    ->name($name);
            }
        }
    }

    public function test_every_gpu_vps_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.vps.gpu'), 'gpu', $maps);

        $this->assertCount(13, $maps, 'The root, note, repeated plan specs, features and FAQs must all be audited.');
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

    public function test_locale_loader_selects_reviewed_gpu_copy_and_preserves_technical_terms(): void
    {
        $expected = [
            'ru' => ['VPS с GPU', 'Укажите необходимый доступ', 'Чем это отличается от почасового GPU?', 'Совместимость драйвера и CUDA подтверждается в предложении'],
            'az' => ['GPU VPS-i', 'Tələb olunan girişi göstərin', 'Bu, saatlıq GPU-dan nə ilə fərqlənir?', 'Drayver və CUDA uyğunluğu təklifdə təsdiqlənir'],
            'fr' => ['VPS GPU', 'Précisez les accès nécessaires', 'Quelle différence avec le GPU horaire ?', 'Compatibilité du pilote et de CUDA confirmée dans le devis'],
            'ar' => ['خادم VPS بوحدة GPU', 'حدّد الوصول المطلوب', 'ما الفرق بين هذه الخدمة وGPU الساعي؟', 'يتم تأكيد توافق برنامج التشغيل وCUDA في عرض السعر'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            $product = config('catalog.vps.gpu');

            $this->assertSame($expected[$locale], [
                lc($product)['t'],
                lc($product['features'][0])['t'],
                lc($product['faqs'][0])['q'],
                lc($product['plans'][0]['specs'][3]),
            ], $locale);

            $copy = $this->text(lc($product))
                .$this->text(lc($product['features'][0]))
                .$this->text(lc($product['faqs'][0]))
                .$this->text($product['chips'])
                .$this->text(array_column($product['plans'], 'specs'));
            foreach (['GPU', 'VPS', 'VRAM', 'SSH', 'root', 'ComfyUI', 'Jupyter', '/gpu'] as $term) {
                $this->assertStringContainsString($term, $copy, $locale.'/'.$term);
            }
        }
    }

    public function test_quote_plan_identity_resources_and_safety_contract_are_unchanged(): void
    {
        $product = config('catalog.vps.gpu');

        $this->assertTrue($product['quote_only']);
        $this->assertFalse($product['inc_strip']);
        $this->assertFalse($product['show_infra']);
        $this->assertFalse($product['offer_schema']);
        $this->assertSame(['GPU VPS', 'VRAM', 'OS & Access', 'Storage Scope'], $product['chips']);
        $this->assertSame(['G-4000', 'G-A5000', 'G-A100'], array_column($product['plans'], 'name'));
        $this->assertSame(['RTX 4000 Ada · 20 GB', 'RTX A5000 · 24 GB', 'A100 · 40 GB HBM2e'], array_column(array_column($product['plans'], 'specs'), 0));
        $this->assertSame(['8 vCPU / 32 GB RAM', '12 vCPU / 64 GB RAM', '16 vCPU / 128 GB RAM'], array_column(array_column($product['plans'], 'specs'), 1));
        $this->assertSame(['250 GB NVMe', '500 GB NVMe', '1 TB NVMe'], array_column(array_column($product['plans'], 'specs'), 2));
        $this->assertSame(['key', 'cpu', 'database'], array_column($product['features'], 'icon'));
        $this->assertCount(2, $product['faqs']);
        $this->assertTrue($product['plans'][1]['popular']);
        foreach ($product['plans'] as $plan) {
            $this->assertTrue($plan['contact']);
            $this->assertArrayNotHasKey('pid', $plan);
            $this->assertArrayNotHasKey('irt', $plan);
            $this->assertArrayNotHasKey('eur', $plan);
        }
    }

    public function test_public_legacy_gpu_vps_endpoint_keeps_the_existing_hourly_gpu_redirect(): void
    {
        $response = app(CatalogController::class)->show('vps', 'gpu');

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame(301, $response->getStatusCode());
        $this->assertSame(lroute('gpu'), $response->getTargetUrl());
    }

    public function test_shared_catalog_template_renders_quote_only_gpu_content_in_each_new_language(): void
    {
        $expected = [
            'ru' => ['VPS с GPU', 'Укажите необходимый доступ', 'Чем это отличается от почасового GPU?', 'Совместимость драйвера и CUDA подтверждается в предложении'],
            'az' => ['GPU VPS-i', 'Tələb olunan girişi göstərin', 'Bu, saatlıq GPU-dan nə ilə fərqlənir?', 'Drayver və CUDA uyğunluğu təklifdə təsdiqlənir'],
            'fr' => ['VPS GPU', 'Précisez les accès nécessaires', 'Quelle différence avec le GPU horaire ?', 'Compatibilité du pilote et de CUDA confirmée dans le devis'],
            'ar' => ['خادم VPS بوحدة GPU', 'حدّد الوصول المطلوب', 'ما الفرق بين هذه الخدمة وGPU الساعي؟', 'يتم تأكيد توافق برنامج التشغيل وCUDA في عرض السعر'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/vps-gpu-catalog/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString('id="pricing"', $html);
            $this->assertStringContainsString('id="faq"', $html);
            $this->assertSame(3, substr_count($html, '<article class="plan'));
            $this->assertStringContainsString('data-growth-cta="consultation"', $html);
            $this->assertStringNotContainsString('"@type":"Offer"', $html);
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, $decoded, $locale.'/'.$copy);
            }
            $this->assertStringNotContainsString('Specify required access', $decoded, $locale);
            $this->assertStringNotContainsString('How does this differ from hourly GPU?', $decoded, $locale);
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
