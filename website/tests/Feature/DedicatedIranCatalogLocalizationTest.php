<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

class DedicatedIranCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.dedicated-iran-catalog.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/dedicated-iran-catalog/'.$locale, function () {
                        $render = new ReflectionMethod(CatalogController::class, 'render');

                        return $render->invoke(app(CatalogController::class), 'dedicated', 'iran');
                    })
                    ->name($name);
            }
        }
    }

    public function test_iran_and_shared_dedicated_locale_maps_have_native_equal_shapes(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.dedicated.iran'), 'iran', $maps);

        $this->assertCount(10, $maps, 'Root copy, repeated traffic/IPMI specs, support and two shared FAQs must all be audited.');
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

        $setup = config('catalog.dedicated.iran-infrastructure.plans.0.specs.4');
        foreach (self::ALL_LOCALES as $locale) {
            $this->assertArrayHasKey($locale, $setup, 'Shared setup copy is missing '.$locale.'.');
        }
        foreach (self::NEW_LOCALES as $locale) {
            $this->assertNotSame($setup['en'], $setup[$locale], 'Shared setup copy falls back to English for '.$locale.'.');
        }
    }

    public function test_locale_loader_selects_reviewed_copy_and_preserves_contract_literals(): void
    {
        $expected = [
            'ru' => ['Выделенный сервер в Иране', 'Неограниченный трафик', 'Консоль IPMI / KVM', 'Бесплатная установка', 'Сколько времени занимает выдача выделенного сервера?', 'Поддержка на месте в дата-центре'],
            'az' => ['İran dedicated serveri', 'Limitsiz trafik', 'IPMI / KVM konsolu', 'Pulsuz quraşdırma', 'Dedicated serverin təhvil verilməsi nə qədər çəkir?', 'Data mərkəzində yerində dəstək'],
            'fr' => ['Serveur dédié en Iran', 'Trafic illimité', 'Console IPMI / KVM', 'Installation gratuite', 'Quel est le délai de livraison d’un serveur dédié ?', 'Assistance sur site au datacenter'],
            'ar' => ['خادم مخصص في إيران', 'نقل بيانات غير محدود', 'وحدة تحكم IPMI / KVM', 'إعداد مجاني', 'كم يستغرق تسليم الخادم المخصص؟', 'دعم ميداني داخل مركز البيانات'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            $product = config('catalog.dedicated.iran');

            $this->assertSame($expected[$locale], [
                lc($product)['t'],
                lc($product['plans'][0]['specs'][3]),
                lc($product['plans'][0]['specs'][4]),
                lc(config('catalog.dedicated.iran-infrastructure.plans.0.specs.4')),
                lc($product['faqs'][1])['q'],
                lc($product['features'][5])['t'],
            ], $locale);

            $copy = $this->text(lc($product))
                .$this->text(lc($product['plans'][0]['specs'][3]))
                .$this->text(lc($product['plans'][0]['specs'][4]))
                .$this->text(lc($product['faqs'][0]))
                .$this->text(lc($product['faqs'][1]));
            foreach (['Tier III', '1 ms', 'IPMI', 'KVM', 'CPU', 'RAM', '1–24', '2–7'] as $literal) {
                $this->assertStringContainsString($literal, $copy, $locale.'/'.$literal);
            }
        }
    }

    public function test_plan_identity_prices_resources_and_features_are_unchanged(): void
    {
        $product = config('catalog.dedicated.iran');

        $this->assertSame(['T-1236', 'T-2388', 'T-4314'], array_column($product['plans'], 'name'));
        $this->assertSame([120, 121, 122], array_column($product['plans'], 'pid'));
        $this->assertSame([4900000, 7900000, 14900000], array_column($product['plans'], 'irt'));
        $this->assertSame([49.0, 79.0, 149.0], array_column($product['plans'], 'eur'));
        $this->assertSame(['Xeon E-2236 · 6c/12t', 'Xeon E-2388G · 8c/16t', '2× Xeon Silver 4314 · 32c/64t'], array_column(array_column($product['plans'], 'specs'), 0));
        $this->assertSame(['32 GB DDR4 ECC', '64 GB DDR4 ECC', '128 GB DDR4 ECC'], array_column(array_column($product['plans'], 'specs'), 1));
        $this->assertSame(['2 × 480 GB NVMe (RAID-1)', '2 × 960 GB NVMe (RAID-1)', '2 × 1.92 TB NVMe (RAID-1)'], array_column(array_column($product['plans'], 'specs'), 2));
        $this->assertSame(['root', 'net10', 'ddos', 'uptime', 'support'], array_slice($product['features'], 0, 5));
        $this->assertTrue($product['plans'][1]['popular']);
    }

    public function test_shared_catalog_template_renders_iran_copy_in_each_new_language(): void
    {
        $expected = [
            'ru' => ['Выделенный сервер в Иране', 'мощность без посредников.', 'Аппаратные ресурсы действительно выделены только мне?', 'Поддержка на месте в дата-центре'],
            'az' => ['İran dedicated serveri', 'vasitəçisiz güc.', 'Avadanlıq həqiqətən yalnız mənə ayrılır?', 'Data mərkəzində yerində dəstək'],
            'fr' => ['Serveur dédié en Iran', 'la puissance sans intermédiaire.', 'Le matériel m’est-il réellement dédié ?', 'Assistance sur site au datacenter'],
            'ar' => ['خادم مخصص في إيران', 'قوة مباشرة بلا وسطاء.', 'هل العتاد مخصص لي بالكامل؟', 'دعم ميداني داخل مركز البيانات'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/dedicated-iran-catalog/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString('id="pricing"', $html);
            $this->assertStringContainsString('id="faq"', $html);
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, $decoded, $locale.'/'.$copy);
            }
            $this->assertStringNotContainsString('Is the hardware truly dedicated to me?', $decoded, $locale);
            $this->assertStringNotContainsString('On-Site Datacenter Support', $decoded, $locale);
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
