<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

class DedicatedProviderCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUCTS = ['iran-infrastructure', 'ovh', 'hetzner'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NESTED_MAPS = [
        'iran-infrastructure' => [
            'plans.0.specs.1', 'plans.0.specs.2', 'plans.0.specs.3',
            'plans.1.specs.1', 'plans.1.specs.2', 'plans.1.specs.3',
            'plans.2.specs.1', 'plans.2.specs.2', 'plans.2.specs.3',
            'features.3', 'features.4', 'faqs.0', 'faqs.1',
        ],
        'ovh' => ['plans.0.specs.3', 'plans.1.specs.3', 'plans.2.specs.3', 'faqs.0'],
        'hetzner' => ['plans.0.specs.3', 'plans.1.specs.3', 'plans.2.specs.3', 'faqs.0'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::PRODUCTS as $product) {
            foreach (self::NEW_LOCALES as $locale) {
                $name = 'test.dedicated-provider-catalog.'.$product.'.'.$locale;
                if (! Route::has($name)) {
                    Route::middleware(['web', 'locale:'.$locale])
                        ->get('/__test/dedicated-provider-catalog/'.$product.'/'.$locale, function () use ($product) {
                            $render = new ReflectionMethod(CatalogController::class, 'render');

                            return $render->invoke(app(CatalogController::class), 'dedicated', $product);
                        })
                        ->name($name);
                }
            }
        }
    }

    public function test_all_twenty_four_provider_maps_have_native_equal_locale_shapes(): void
    {
        $maps = 0;
        $translatedFields = 0;

        foreach (self::PRODUCTS as $slug) {
            foreach ($this->localeMaps($slug) as $path => $map) {
                $maps++;
                $this->assertIsArray($map, $slug.'/'.$path);
                foreach (self::ALL_LOCALES as $locale) {
                    $this->assertArrayHasKey($locale, $map, $slug.'/'.$path.'/'.$locale.' must not use fallback.');
                    $this->assertSame($this->shape($map['en']), $this->shape($map[$locale]), $slug.'/'.$path.'/'.$locale.' shape differs.');
                    $this->assertNotSame('', trim($this->text($map[$locale])), $slug.'/'.$path.'/'.$locale.' is empty.');
                }
                foreach (self::NEW_LOCALES as $locale) {
                    $this->assertNotSame($this->text($map['en']), $this->text($map[$locale]), $slug.'/'.$path.'/'.$locale.' copies English.');
                    $translatedFields += $this->countStrings($map[$locale]);
                }
            }
        }

        $this->assertSame(24, $maps);
        $this->assertSame(168, $translatedFields, 'Provider group must add 42 reviewed texts to each target locale.');
    }

    public function test_locale_loader_selects_every_nested_provider_map_and_preserves_literals(): void
    {
        $expectedTitles = [
            'ru' => ['iran-infrastructure' => 'Инфраструктура в Иране', 'ovh' => 'Серверы OVH', 'hetzner' => 'Серверы Hetzner'],
            'az' => ['iran-infrastructure' => 'İran infrastrukturu', 'ovh' => 'OVH serverləri', 'hetzner' => 'Hetzner serverləri'],
            'fr' => ['iran-infrastructure' => 'Infrastructure en Iran', 'ovh' => 'Serveurs OVH', 'hetzner' => 'Serveurs Hetzner'],
            'ar' => ['iran-infrastructure' => 'البنية التحتية في إيران', 'ovh' => 'خوادم OVH', 'hetzner' => 'خوادم Hetzner'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            foreach (self::PRODUCTS as $slug) {
                $maps = $this->localeMaps($slug);
                $this->assertSame($expectedTitles[$locale][$slug], lc($maps['root'])['t'], $slug.'/'.$locale.'/root');
                foreach ($maps as $path => $map) {
                    $this->assertSame($map[$locale], lc($map), $slug.'/'.$locale.'/'.$path.' did not select the native value.');
                }
            }

            $iran = $this->text(lc(config('catalog.dedicated.iran-infrastructure')));
            foreach (['Tier III', '24'] as $literal) {
                $this->assertStringContainsString($literal, $iran, $locale.'/'.$literal);
            }
            $this->assertStringContainsString('/30', lc(config('catalog.dedicated.iran-infrastructure.plans.0.specs.2')), $locale.'/30');
            $this->assertStringContainsString('/29', lc(config('catalog.dedicated.iran-infrastructure.plans.1.specs.2')), $locale.'/29');

            $providers = $this->text(lc(config('catalog.dedicated.ovh'))).$this->text(lc(config('catalog.dedicated.hetzner')));
            foreach (['OVH', 'DDoS', 'Hetzner', 'AX', 'EX', 'ServerNet'] as $literal) {
                $this->assertStringContainsString($literal, $providers, $locale.'/'.$literal);
            }
        }
    }

    public function test_plan_identity_prices_resources_flags_and_features_are_unchanged(): void
    {
        $expected = [
            'iran-infrastructure' => [
                ['COLO-1U', 'COLO-4U', 'RACK-42U'], [138, 139, 140], [2900000, 8900000], [29.0, 89.0],
                ['1U Rack Space', '4U Rack Space', '42U Private Rack'], [false, true, false], [false, false, true], ['uptime', 'net10', 'support'],
            ],
            'ovh' => [
                ['OVH-RISE', 'OVH-ADV', 'OVH-SCALE'], [141, 142, 143], [4400000, 6900000, 11900000], [44.0, 69.0, 119.0],
                ['Xeon-E 2386G · 6c/12t', 'Ryzen 9 5900X · 12c/24t', 'EPYC 7313 · 16c/32t'], [false, true, false], [false, false, false], ['ddos', 'root', 'net10', 'uptime', 'support', 'instant'],
            ],
            'hetzner' => [
                ['HZ-AX42', 'HZ-AX52', 'HZ-EX130'], [144, 145, 146], [4900000, 6900000, 12900000], [49.0, 69.0, 129.0],
                ['Ryzen 7 7700 · 8c/16t', 'Ryzen 9 7950X · 16c/32t', 'Xeon Gold 5412U · 24c/48t'], [false, true, false], [false, false, false], ['root', 'net10', 'uptime', 'instant', 'support', 'ddos'],
            ],
        ];

        foreach ($expected as $slug => [$names, $pids, $irt, $eur, $resources, $popular, $contact, $features]) {
            $product = config('catalog.dedicated.'.$slug);
            $this->assertSame($names, array_column($product['plans'], 'name'), $slug.'/names');
            $this->assertSame($pids, array_column($product['plans'], 'pid'), $slug.'/pids');
            $this->assertSame($irt, array_column($product['plans'], 'irt'), $slug.'/irt');
            $this->assertSame($eur, array_column($product['plans'], 'eur'), $slug.'/eur');
            $this->assertSame($resources, array_map(fn (array $plan) => $plan['specs'][0], $product['plans']), $slug.'/resources');
            $this->assertSame($popular, array_map(fn (array $plan) => $plan['popular'] ?? false, $product['plans']), $slug.'/popular');
            $this->assertSame($contact, array_map(fn (array $plan) => $plan['contact'] ?? false, $product['plans']), $slug.'/contact');
            $this->assertSame($features, array_slice($product['features'], 0, count($features)), $slug.'/features');
        }
    }

    public function test_shared_catalog_template_renders_provider_copy_specs_faq_and_direction(): void
    {
        $expected = [
            'ru' => [
                'iran-infrastructure' => ['Инфраструктура в Иране', 'в доме мирового уровня.', 'Питание 150 W + порт 1 Gbit', 'Какое оборудование можно разместить?'],
                'ovh' => ['Серверы OVH', 'с локальной поддержкой.', 'Франция или Канада', 'Зачем покупать у вас, а не напрямую у OVH?'],
                'hetzner' => ['Серверы Hetzner', 'с локальной оплатой.', 'Германия или Финляндия', 'Сервер действительно размещён в Hetzner?'],
            ],
            'az' => [
                'iran-infrastructure' => ['İran infrastrukturu', 'dünya səviyyəli məkan.', '150 W enerji + 1 Gbit port', 'Hansı avadanlığı yerləşdirə bilərəm?'],
                'ovh' => ['OVH serverləri', 'yerli dəstəklə.', 'Fransa və ya Kanada', 'Niyə OVH-dən birbaşa deyil, sizdən alım?'],
                'hetzner' => ['Hetzner serverləri', 'yerli ödənişlə.', 'Almaniya və ya Finlandiya', 'Server həqiqətən Hetzner data mərkəzindədir?'],
            ],
            'fr' => [
                'iran-infrastructure' => ['Infrastructure en Iran', 'hébergé dans un environnement de classe mondiale.', 'Alimentation 150 W + port 1 Gbit', 'Quel équipement puis-je installer ?'],
                'ovh' => ['Serveurs OVH', 'avec une assistance locale.', 'France ou Canada', 'Pourquoi acheter chez vous plutôt que directement auprès d’OVH ?'],
                'hetzner' => ['Serveurs Hetzner', 'avec paiement local.', 'Allemagne ou Finlande', 'Le serveur est-il réellement hébergé chez Hetzner ?'],
            ],
            'ar' => [
                'iran-infrastructure' => ['البنية التحتية في إيران', 'في بيئة عالمية المستوى.', 'طاقة 150 W + منفذ 1 Gbit', 'ما المعدات التي يمكنني وضعها؟'],
                'ovh' => ['خوادم OVH', 'مع دعم محلي.', 'فرنسا أو كندا', 'لماذا أشتري منكم بدلاً من الشراء مباشرة من OVH؟'],
                'hetzner' => ['خوادم Hetzner', 'مع دفع محلي.', 'ألمانيا أو فنلندا', 'هل الخادم موجود فعلاً في مركز بيانات Hetzner؟'],
            ],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            foreach (self::PRODUCTS as $slug) {
                $response = $this->get('/__test/dedicated-provider-catalog/'.$slug.'/'.$locale)->assertOk();
                $html = $response->getContent();
                $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $direction = $locale === 'ar' ? 'rtl' : 'ltr';

                $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html, $slug.'/'.$locale.'/direction');
                $this->assertSame(1, substr_count($html, '<h1'), $slug.'/'.$locale.'/h1');
                $this->assertStringContainsString('id="pricing"', $html, $slug.'/'.$locale.'/pricing');
                $this->assertStringContainsString('id="faq"', $html, $slug.'/'.$locale.'/faq');
                foreach ($expected[$locale][$slug] as $copy) {
                    $this->assertStringContainsString($copy, $decoded, $slug.'/'.$locale.'/'.$copy);
                }
                $this->assertStringNotContainsString(config('catalog.dedicated.'.$slug.'.en.t'), $decoded, $slug.'/'.$locale.'/english-title');
                $this->assertStringNotContainsString(config('catalog.dedicated.'.$slug.'.en.hero_g'), $decoded, $slug.'/'.$locale.'/english-hero');
            }
        }
    }

    private function localeMaps(string $slug): array
    {
        $product = config('catalog.dedicated.'.$slug);
        $maps = ['root' => $product];
        foreach (self::NESTED_MAPS[$slug] as $path) {
            $maps[$path] = data_get($product, $path);
        }

        return $maps;
    }

    private function shape(mixed $value): mixed
    {
        return is_array($value) ? array_map(fn ($part) => $this->shape($part), $value) : gettype($value);
    }

    private function countStrings(mixed $value): int
    {
        return is_array($value) ? array_sum(array_map(fn ($part) => $this->countStrings($part), $value)) : (is_string($value) ? 1 : 0);
    }

    private function text(mixed $value): string
    {
        return is_array($value) ? implode("\n", array_map(fn ($part) => $this->text($part), $value)) : (string) $value;
    }
}
