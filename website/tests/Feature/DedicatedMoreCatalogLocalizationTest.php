<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

class DedicatedMoreCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUCTS = ['cloud', 'custom', 'ecommerce', 'budget', 'managed'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NESTED_MAPS = [
        'cloud' => ['plans.0.specs.3', 'plans.1.specs.3', 'plans.2.specs.0', 'plans.2.specs.1', 'plans.2.specs.2', 'plans.2.specs.3'],
        'custom' => [
            'plans.0.specs.0', 'plans.0.specs.1', 'plans.0.specs.2',
            'plans.1.specs.0', 'plans.1.specs.1', 'plans.1.specs.2',
            'plans.2.specs.0', 'plans.2.specs.1', 'plans.2.specs.2',
            'features.4', 'faqs.3',
        ],
        'ecommerce' => [
            'plans.0.specs.3', 'plans.0.specs.4',
            'plans.1.specs.3', 'plans.1.specs.4',
            'plans.2.specs.0', 'plans.2.specs.3', 'plans.2.specs.4',
            'features.5',
        ],
        'budget' => ['faqs.1'],
        'managed' => [
            'plans.0.specs.2', 'plans.0.specs.3', 'plans.0.specs.4',
            'plans.1.specs.2', 'plans.1.specs.3', 'plans.1.specs.4',
            'plans.2.specs.0', 'plans.2.specs.1', 'plans.2.specs.2', 'plans.2.specs.3', 'plans.2.specs.4',
            'features.4', 'features.5', 'faqs.1',
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::PRODUCTS as $product) {
            foreach (self::NEW_LOCALES as $locale) {
                $name = 'test.dedicated-more-catalog.'.$product.'.'.$locale;
                if (! Route::has($name)) {
                    Route::middleware(['web', 'locale:'.$locale])
                        ->get('/__test/dedicated-more-catalog/'.$product.'/'.$locale, function () use ($product) {
                            $render = new ReflectionMethod(CatalogController::class, 'render');

                            return $render->invoke(app(CatalogController::class), 'dedicated', $product);
                        })
                        ->name($name);
                }
            }
        }
    }

    public function test_dedicated_catalog_maps_have_native_equal_locale_shapes(): void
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

        $this->assertSame(45, $maps);
        $this->assertSame(288, $translatedFields, 'Expected 72 reviewed texts in each target locale.');
    }

    public function test_locale_loader_selects_every_nested_map_and_preserves_contract_literals(): void
    {
        $expectedTitles = [
            'ru' => ['cloud' => 'Облачный выделенный сервер', 'custom' => 'Выделенный сервер на заказ', 'ecommerce' => 'Выделенные серверы для интернет-магазинов', 'budget' => 'Бюджетный выделенный сервер', 'managed' => 'Управляемый выделенный сервер'],
            'az' => ['cloud' => 'Bulud dedicated serveri', 'custom' => 'Fərdi dedicated server', 'ecommerce' => 'E-ticarət üçün dedicated server', 'budget' => 'Ekonomik dedicated server', 'managed' => 'İdarə olunan dedicated server'],
            'fr' => ['cloud' => 'Serveur dédié cloud', 'custom' => 'Serveur dédié sur mesure', 'ecommerce' => 'Serveur dédié e-commerce', 'budget' => 'Serveur dédié économique', 'managed' => 'Serveur dédié infogéré'],
            'ar' => ['cloud' => 'خادم مخصص سحابي', 'custom' => 'خادم مخصص حسب الطلب', 'ecommerce' => 'خادم مخصص للتجارة الإلكترونية', 'budget' => 'خادم مخصص اقتصادي', 'managed' => 'خادم مخصص مُدار'],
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

            $all = '';
            foreach (self::PRODUCTS as $slug) {
                foreach ($this->localeMaps($slug) as $map) {
                    $all .= $this->text(lc($map));
                }
            }
            foreach (['Bare Metal', '2', 'CPU', 'RAM', 'GPU', 'NVMe', 'RAID', 'SLA', 'MySQL/MariaDB', 'Redis', 'LB', '4', '24/7', '30', '15', '6', '5', 'DR', 'HA'] as $literal) {
                $this->assertStringContainsString($literal, $all, $locale.'/'.$literal);
            }
        }
    }

    public function test_plan_identity_prices_resources_flags_and_features_are_unchanged(): void
    {
        $expected = [
            'cloud' => [
                ['BM-S', 'BM-M', 'BM-XL'], [147, 148, 149], [6900000, 9900000], [69.0, 99.0],
                ['Ryzen 7 7700 · 8c/16t', 'Ryzen 9 7950X · 16c/32t', 'EPYC · up to 96 cores'], [false, true, false], [false, false, true], ['hourly', 'instant', 'root', 'scale', 'net10', 'support'],
            ],
            'custom' => [
                ['CUS-BASE', 'CUS-PRO', 'CUS-ENT'], [150, 151, 152], [6900000, 12900000], [69.0, 129.0],
                ['Base: 8-core CPU', 'Pro: 16–32-core CPU', 'Enterprise: multi-node cluster'], [false, true, false], [false, false, true], ['support', 'uptime', 'root', 'net10'],
            ],
            'ecommerce' => [
                ['SHOP-S', 'SHOP-M', 'SHOP-L'], [153, 154, 155], [7900000, 12900000, 19900000], [79.0, 129.0, 199.0],
                ['Ryzen 9 7950X · 16c/32t', 'EPYC 7443P · 24c/48t', '3-node cluster + LB'], [false, true, false], [false, false, false], ['redis', 'ddos', 'uptime', 'support', 'backup'],
            ],
            'budget' => [
                ['ECO-1', 'ECO-2', 'ECO-3'], [156, 157, 158], [2900000, 3900000, 4900000], [29.0, 39.0, 49.0],
                ['Xeon E3-1245 v6 · 4c/8t', 'Xeon E5-1650 v4 · 6c/12t', 'Ryzen 5 5600 · 6c/12t'], [false, true, false], [false, false, false], ['root', 'uptime', 'instant', 'support', 'net10'],
            ],
            'managed' => [
                ['MGD-S', 'MGD-M', 'MGD-L'], [159, 160, 161], [9900000, 16900000, 29900000], [99.0, 169.0, 299.0],
                ['Ryzen 7 7700 · 64 GB ECC', 'Ryzen 9 7950X · 128 GB ECC', 'Multi-server HA cluster'], [false, true, false], [false, false, false], ['support', 'uptime', 'backup', 'ddos'],
            ],
        ];

        foreach ($expected as $slug => [$names, $pids, $irt, $eur, $resources, $popular, $contact, $features]) {
            $product = config('catalog.dedicated.'.$slug);
            $this->assertSame($names, array_column($product['plans'], 'name'), $slug.'/names');
            $this->assertSame($pids, array_column($product['plans'], 'pid'), $slug.'/pids');
            $this->assertSame($irt, array_column($product['plans'], 'irt'), $slug.'/irt');
            $this->assertSame($eur, array_column($product['plans'], 'eur'), $slug.'/eur');
            $this->assertSame($resources, array_map(fn (array $plan) => is_array($plan['specs'][0]) ? $plan['specs'][0]['en'] : $plan['specs'][0], $product['plans']), $slug.'/resources');
            $this->assertSame($popular, array_map(fn (array $plan) => $plan['popular'] ?? false, $product['plans']), $slug.'/popular');
            $this->assertSame($contact, array_map(fn (array $plan) => $plan['contact'] ?? false, $product['plans']), $slug.'/contact');
            $this->assertSame($features, array_slice($product['features'], 0, count($features)), $slug.'/features');
        }
    }

    public function test_shared_catalog_template_renders_all_five_products_with_native_copy_and_direction(): void
    {
        $markers = [
            'ru' => [
                'cloud' => ['с гибкостью облака.', 'Почасовая оплата', 'EPYC · до 96 ядер', 'до 1 ТБ оперативной памяти ECC', 'Массив NVMe по индивидуальной конфигурации'],
                'custom' => ['который вы задумали.', 'Базовый: 8-ядерный CPU', 'Совместное проектирование с вашей командой', 'Каков минимальный срок?'],
                'ecommerce' => ['готовы к распродаже.', 'Настроенные MySQL/MariaDB', 'Дежурная команда на время кампании'],
                'budget' => ['по цене VPS.', 'Не станет ли старое оборудование проблемой?'],
                'managed' => ['мы — сервером.', 'Мониторинг + ежемесячные обновления', 'Прозрачные ежемесячные отчёты', 'Чем именно вы управляете?'],
            ],
            'az' => [
                'cloud' => ['bulud çevikliyi ilə.', 'Saatlıq ödəniş', 'EPYC · 96 nüvəyədək', '1 TB-dək ECC operativ yaddaş', 'Fərdi konfiqurasiyalı NVMe massivi'],
                'custom' => ['tam özü.', 'Baza: 8 nüvəli CPU', 'Komandanızla birgə mühəndislik', 'Minimum müddət nə qədərdir?'],
                'ecommerce' => ['endirim gününə hazır.', 'Sazlanmış MySQL/MariaDB', 'Kampaniya növbətçi komandası'],
                'budget' => ['VPS qiymətinə.', 'Köhnə avadanlıq problem yaratmır?'],
                'managed' => ['server bizdədir.', 'Monitorinq + aylıq yeniləmələr', 'Şəffaf aylıq hesabatlar', 'Dəqiq olaraq nələri idarə edirsiniz?'],
            ],
            'fr' => [
                'cloud' => ['avec l’agilité du cloud.', 'Facturation horaire', 'EPYC · jusqu’à 96 cœurs', 'jusqu’à 1 To de RAM ECC', 'Ensemble de disques NVMe personnalisé'],
                'custom' => ['que vous avez en tête.', 'Base : CPU 8 cœurs', 'Co-ingénierie avec votre équipe', 'Quelle est la durée minimale ?'],
                'ecommerce' => ['prêts pour les jours de promotion.', 'MySQL/MariaDB optimisés', 'Équipe d’astreinte pour les campagnes'],
                'budget' => ['au prix d’un VPS.', 'Un matériel plus ancien pose-t-il problème ?'],
                'managed' => ['nous gérons le serveur.', 'Supervision + correctifs mensuels', 'Rapports mensuels transparents', 'Que gérez-vous exactement ?'],
            ],
            'ar' => [
                'cloud' => ['بمرونة السحابة.', 'فوترة بالساعة', 'EPYC · حتى 96 نواة', 'حتى 1 تيرابايت من ذاكرة ECC', 'مصفوفة أقراص NVMe مخصصة'],
                'custom' => ['الذي تتصوره.', 'أساسي: CPU من 8 أنوية', 'هندسة مشتركة مع فريقك', 'ما الحد الأدنى للمدة؟'],
                'ecommerce' => ['جاهزة ليوم العروض.', 'MySQL/MariaDB مضبوطان', 'فريق مناوب للحملات'],
                'budget' => ['بسعر VPS.', 'هل يسبب العتاد الأقدم مشكلة؟'],
                'managed' => ['ونحن ندير الخادم.', 'مراقبة + تحديثات شهرية', 'تقارير شهرية شفافة', 'ما الذي تديرونه تحديداً؟'],
            ],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            foreach (self::PRODUCTS as $slug) {
                $response = $this->get('/__test/dedicated-more-catalog/'.$slug.'/'.$locale)->assertOk();
                $html = $response->getContent();
                $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $direction = $locale === 'ar' ? 'rtl' : 'ltr';

                $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html, $slug.'/'.$locale.'/direction');
                $this->assertSame(1, substr_count($html, '<h1'), $slug.'/'.$locale.'/h1');
                $this->assertStringContainsString('id="pricing"', $html, $slug.'/'.$locale.'/pricing');
                $this->assertStringContainsString('id="faq"', $html, $slug.'/'.$locale.'/faq');
                foreach ($markers[$locale][$slug] as $copy) {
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
