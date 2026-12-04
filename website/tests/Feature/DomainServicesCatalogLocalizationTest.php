<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use App\Services\Domain\TldPriceBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

class DomainServicesCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUCTS = ['reseller', 'backorder'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(TldPriceBook::class, fn () => new class
        {
            public function cachedFullForTlds(array $tlds): array
            {
                return [];
            }
        });

        foreach (self::PRODUCTS as $product) {
            foreach (self::NEW_LOCALES as $locale) {
                $name = 'test.domain-services-catalog.'.$product.'.'.$locale;
                if (! Route::has($name)) {
                    Route::middleware(['web', 'locale:'.$locale])
                        ->get('/__test/domain-services-catalog/'.$product.'/'.$locale, function () use ($product) {
                            $render = new ReflectionMethod(CatalogController::class, 'render');

                            return $render->invoke(app(CatalogController::class), 'domain', $product);
                        })
                        ->name($name);
                }
            }
        }
    }

    public function test_all_forty_six_service_maps_have_native_equal_locale_shapes(): void
    {
        $maps = 0;
        $translatedFields = 0;

        foreach ($this->localeMaps() as $path => $map) {
            $maps++;
            $this->assertIsArray($map, $path);
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use fallback.');
                $this->assertNotSame('', trim($this->text($map[$locale])), $path.'/'.$locale.' is empty.');
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertSame($this->shape($map['en']), $this->shape($map[$locale]), $path.'/'.$locale.' shape differs.');
                $this->assertNotSame($this->text($map['en']), $this->text($map[$locale]), $path.'/'.$locale.' copies English.');
                $translatedFields += $this->countStrings($map[$locale]);
            }
        }

        $this->assertSame(46, $maps);
        $this->assertSame(308, $translatedFields, 'Service scope must add 77 reviewed texts to each target locale.');
    }

    public function test_locale_loader_selects_service_copy_and_preserves_domain_literals(): void
    {
        $expectedTitles = [
            'ru' => ['reseller' => 'Реселлинг доменов', 'backorder' => 'Бэкордер домена'],
            'az' => ['reseller' => 'Domen resellerliyi', 'backorder' => 'Domen backorder xidməti'],
            'fr' => ['reseller' => 'Revendeur de domaines', 'backorder' => 'Backorder de domaine'],
            'ar' => ['reseller' => 'إعادة بيع النطاقات', 'backorder' => 'حجز النطاقات المنتهية'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            foreach ($this->localeMaps() as $path => $map) {
                $this->assertSame($map[$locale], lc($map), $path.'/'.$locale.' did not select the native value.');
            }
            foreach (self::PRODUCTS as $product) {
                $this->assertSame($expectedTitles[$locale][$product], lc(config('catalog.domain.'.$product))['t']);
            }

            $all = implode("\n", array_map(fn (array $map) => $this->text(lc($map)), $this->localeMaps()));
            foreach (['API', 'REST', 'WHMCS', 'WordPress', 'WooCommerce', '12', '30', 'IP', 'WHOIS', '.ir', 'IRNIC', 'Pending Delete', '80', '50', '5', '1'] as $literal) {
                $this->assertStringContainsString($literal, $all, $locale.'/'.$literal);
            }
        }
    }

    public function test_service_plan_identity_prices_routes_and_catalog_contract_are_unchanged(): void
    {
        $reseller = config('catalog.domain.reseller');
        $this->assertSame('services', $reseller['group']);
        $this->assertSame('yearly', $reseller['billing']);
        $this->assertSame(['شروع', 'حرفه‌ای', 'سازمانی'], array_column($reseller['plans'], 'name'));
        $this->assertSame([5000000, 20000000], array_column($reseller['plans'], 'irt'));
        $this->assertSame([49.0, 199.0], array_column($reseller['plans'], 'eur'));
        $this->assertArrayNotHasKey('irt', $reseller['plans'][2]);
        $this->assertArrayNotHasKey('eur', $reseller['plans'][2]);
        $this->assertSame(['account.reseller'], $reseller['plans'][0]['route']);
        $this->assertSame(['account.reseller'], $reseller['plans'][1]['route']);
        $this->assertNull($reseller['plans'][0]['url']);
        $this->assertNull($reseller['plans'][1]['url']);
        $this->assertTrue($reseller['plans'][1]['popular']);
        $this->assertTrue($reseller['plans'][2]['contact']);
        $this->assertSame(
            [['account.reseller'], ['account.security'], ['developers'], ['account.topup']],
            array_column($reseller['howto']['steps'], 'route')
        );
        $this->assertSame(['code', 'coins', 'shield', 'coins'], array_column(array_slice($reseller['features'], 2), 'icon'));

        $backorder = config('catalog.domain.backorder');
        $this->assertSame('services', $backorder['group']);
        $this->assertSame('yearly', $backorder['billing']);
        $this->assertSame(['Single', 'Pack ×5', 'Monitor'], array_column($backorder['plans'], 'name'));
        $this->assertSame([490000, 1990000, 990000], array_column($backorder['plans'], 'irt'));
        $this->assertSame([4.9, 19.9, 9.9], array_column($backorder['plans'], 'eur'));
        $this->assertTrue($backorder['plans'][0]['popular']);
        $this->assertSame(['search', 'coins'], array_column(array_slice($backorder['features'], 2), 'icon'));
    }

    public function test_shared_catalog_template_renders_service_pages_with_native_copy_and_direction(): void
    {
        $markers = [
            'ru' => [
                'reseller' => ['из собственной панели.', 'Приоритетная поддержка реселлера', 'Кто указан владельцем в WHOIS?'],
                'backorder' => ['перехватить его для вас.', 'Мониторинг 50 доменов', 'Что, если домен так и не освободится?'],
            ],
            'az' => [
                'reseller' => ['öz panelinizdən satın.', 'Prioritet reseller dəstəyi', 'WHOIS-də qeydiyyat sahibi kimdir?'],
                'backorder' => ['sizin üçün tutmağa çalışarıq.', '50 domenin monitorinqi', 'Domen heç vaxt azad olunmasa'],
            ],
            'fr' => [
                'reseller' => ['depuis votre propre espace.', 'Support revendeur prioritaire', 'Qui est le titulaire enregistré dans le WHOIS ?'],
                'backorder' => ['récupérer pour vous.', 'Surveillance de 50 domaines', 'Et si le domaine n’est jamais libéré ?'],
            ],
            'ar' => [
                'reseller' => ['من لوحتك الخاصة.', 'دعم ذو أولوية للموزعين', 'من هو المالك المسجّل في WHOIS؟'],
                'backorder' => ['سنحاول اقتناصه لك.', 'مراقبة 50 نطاقاً', 'ماذا لو لم يتحرر النطاق أبداً؟'],
            ],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            foreach (self::PRODUCTS as $slug) {
                $response = $this->get('/__test/domain-services-catalog/'.$slug.'/'.$locale)->assertOk();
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
                $this->assertStringNotContainsString(config('catalog.domain.'.$slug.'.en.t'), $decoded, $slug.'/'.$locale.'/english-title');
                $this->assertStringNotContainsString(config('catalog.domain.'.$slug.'.en.hero_g'), $decoded, $slug.'/'.$locale.'/english-hero');
            }
        }
    }

    /** @return array<string,array<string,mixed>> */
    private function localeMaps(): array
    {
        $paths = [
            'reseller' => [
                'unit',
                'plans.0.specs.0', 'plans.0.specs.1', 'plans.0.specs.2',
                'plans.1.specs.0', 'plans.1.specs.1', 'plans.1.specs.2',
                'plans.2.specs.0', 'plans.2.specs.1', 'plans.2.specs.2',
                'howto',
                'howto.steps.0', 'howto.steps.0.cta',
                'howto.steps.1', 'howto.steps.1.cta',
                'howto.steps.2', 'howto.steps.2.cta',
                'howto.steps.3', 'howto.steps.3.cta',
                'signature',
                'features.2', 'features.3', 'features.4', 'features.5',
                'faqs.0', 'faqs.1', 'faqs.2', 'faqs.3', 'faqs.4', 'faqs.5', 'faqs.6',
            ],
            'backorder' => [
                'plans.0.specs.0', 'plans.0.specs.1', 'plans.0.specs.2',
                'plans.1.specs.0', 'plans.1.specs.1', 'plans.1.specs.2',
                'plans.2.specs.0', 'plans.2.specs.1', 'plans.2.specs.2',
                'features.2', 'features.3', 'faqs.0', 'faqs.1',
            ],
        ];

        $maps = [];
        foreach ($paths as $slug => $nested) {
            $product = config('catalog.domain.'.$slug);
            $maps[$slug.'/root'] = $product;
            foreach ($nested as $path) {
                $maps[$slug.'/'.$path] = data_get($product, $path);
            }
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
