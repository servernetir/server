<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use App\Services\Domain\TldPriceBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

class DomainRegisterCatalogLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const PRODUCTS = ['popular-tlds', 'ir', 'persian', 'premium'];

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
                $name = 'test.domain-register-catalog.'.$product.'.'.$locale;
                if (! Route::has($name)) {
                    Route::middleware(['web', 'locale:'.$locale])
                        ->get('/__test/domain-register-catalog/'.$product.'/'.$locale, function () use ($product) {
                            $render = new ReflectionMethod(CatalogController::class, 'render');

                            return $render->invoke(app(CatalogController::class), 'domain', $product);
                        })
                        ->name($name);
                }
            }
        }
    }

    public function test_all_thirty_one_register_maps_have_native_equal_locale_shapes(): void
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

        $this->assertSame(31, $maps);
        $this->assertSame(260, $translatedFields, 'Register scope must add 65 reviewed texts to each target locale.');
    }

    public function test_locale_loader_selects_every_map_and_preserves_domain_literals(): void
    {
        $expectedTitles = [
            'ru' => ['popular-tlds' => 'Популярные доменные зоны', 'ir' => 'Домены .ir', 'persian' => 'Домены на персидском (IDN)', 'premium' => 'Премиальные доменные зоны'],
            'az' => ['popular-tlds' => 'Populyar domen zonaları', 'ir' => '.ir domenləri', 'persian' => 'Farsca IDN domenləri', 'premium' => 'Premium domen zonaları'],
            'fr' => ['popular-tlds' => 'Extensions populaires', 'ir' => 'Domaines .ir', 'persian' => 'Domaines persans (IDN)', 'premium' => 'Extensions premium'],
            'ar' => ['popular-tlds' => 'امتدادات النطاق الشائعة', 'ir' => 'نطاقات .ir', 'persian' => 'نطاقات فارسية (IDN)', 'premium' => 'امتدادات مميزة'],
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
            foreach (['EPP', '21', '5', '7', '.com', '.net', '.org', '.ir', 'IRNIC', 'IDN', 'Punycode', '.ai', '.io', '.dev', 'SaaS'] as $literal) {
                $this->assertStringContainsString($literal, $all, $locale.'/'.$literal);
            }
        }
    }

    public function test_plan_identity_prices_tlds_and_catalog_contract_are_unchanged(): void
    {
        $expected = [
            'popular-tlds' => [
                ['.com', '.net', '.org', '.shop'],
                [1290000, 1590000, 1490000, 490000],
                [12.90, 14.90, 13.90, 4.90],
                [true, false, false, false],
            ],
            'ir' => [
                ['.ir', '.ir ×5', '.co.ir'],
                [165000, 490000, 120000],
                [3.90, 11.90, 2.90],
                [true, false, false],
            ],
            'persian' => [
                ['.ایران', 'IDN .com'],
                [190000, 1290000],
                [4.50, 12.90],
                [true, false],
            ],
            'premium' => [
                ['.ai', '.io', '.dev', '.cloud'],
                [9800000, 4900000, 1690000, 990000],
                [95.00, 49.00, 16.90, 9.90],
                [true, false, false, false],
            ],
        ];

        foreach ($expected as $slug => [$names, $irt, $eur, $popular]) {
            $product = config('catalog.domain.'.$slug);
            $this->assertSame('register', $product['group'], $slug.'/group');
            $this->assertSame('yearly', $product['billing'], $slug.'/billing');
            $this->assertSame($names, array_column($product['plans'], 'name'), $slug.'/names');
            $this->assertSame($irt, array_column($product['plans'], 'irt'), $slug.'/irt');
            $this->assertSame($eur, array_column($product['plans'], 'eur'), $slug.'/eur');
            $this->assertSame($popular, array_map(fn (array $plan) => $plan['popular'] ?? false, $product['plans']), $slug.'/popular');
        }

        $this->assertSame('com', config('catalog.domain.persian.plans.1.tld'));
        $this->assertSame(['layout', 'lock', 'shield'], array_column(config('catalog.domain.popular-tlds.features'), 'icon'));
    }

    public function test_shared_catalog_template_renders_register_pages_with_native_copy_and_direction(): void
    {
        $markers = [
            'ru' => [
                'popular-tlds' => ['сегодня, пока его не заняли.', 'Самая популярная доменная зона в мире'],
                'ir' => ['с доменом .ir.', 'Регистрация на 1 год', 'У меня нет профиля IRNIC'],
                'persian' => ['на родном языке.', 'Национальная зона на персидском письме', 'Корректно ли персидские домены'],
                'premium' => ['ваш бренд узнаваемым.', 'Идентичность AI-стартапов', 'Что такое премиальный домен'],
            ],
            'az' => [
                'popular-tlds' => ['başqası almadan bu gün qeydiyyatdan keçirin.', 'Dünyanın ən populyar domen zonası'],
                'ir' => ['.ir domeni ilə.', '1 illik qeydiyyat', 'IRNIC profilim yoxdur'],
                'persian' => ['ana dilinizdə.', 'Fars əlifbası ilə milli domen zonası', 'Farsca domenlər brauzerlərdə'],
                'premium' => ['domen zonaları.', 'AI startaplarının kimliyi', 'Premium domen nədir'],
            ],
            'fr' => [
                'popular-tlds' => ['dès aujourd’hui, avant qu’il ne soit pris.', 'L’extension la plus populaire au monde'],
                'ir' => ['avec un domaine .ir.', 'Enregistrement pour 1 an', 'Je n’ai pas d’identifiant IRNIC'],
                'persian' => ['dans votre langue maternelle.', 'Extension nationale en écriture persane', 'Les domaines persans fonctionnent-ils'],
                'premium' => ['votre marque unique.', 'L’identité des start-up d’IA', 'Qu’est-ce qu’un domaine premium'],
            ],
            'ar' => [
                'popular-tlds' => ['اليوم قبل أن يسبِقك إليه غيرك.', 'امتداد النطاق الأكثر شعبية'],
                'ir' => ['مع نطاق .ir.', 'تسجيل لمدة سنة', 'ليس لدي معرّف IRNIC'],
                'persian' => ['بلغتك الأم.', 'امتداد وطني بالكتابة الفارسية', 'هل تعمل النطاقات الفارسية'],
                'premium' => ['علامتك لا تُنسى.', 'هوية الشركات الناشئة في AI', 'ما النطاق المميز'],
            ],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            foreach (self::PRODUCTS as $slug) {
                $response = $this->get('/__test/domain-register-catalog/'.$slug.'/'.$locale)->assertOk();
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
        $popular = config('catalog.domain.popular-tlds');
        $maps = [
            'shared/dns' => $popular['plans'][0]['specs'][1],
            'shared/lock' => $popular['plans'][0]['specs'][2],
            'shared/features.0' => $popular['features'][0],
            'shared/features.1' => $popular['features'][1],
            'shared/features.2' => $popular['features'][2],
            'shared/renew-faq' => $popular['faqs'][0],
            'shared/transfer-faq' => $popular['faqs'][1],
        ];

        $paths = [
            'popular-tlds' => ['signature', 'plans.0.specs.0', 'plans.1.specs.0', 'plans.2.specs.0', 'plans.3.specs.0'],
            'ir' => ['signature', 'plans.0.specs.0', 'plans.1.specs.0', 'plans.2.specs.0', 'faqs.0'],
            'persian' => ['signature', 'plans.0.specs.0', 'plans.1.specs.0', 'faqs.0'],
            'premium' => ['signature', 'plans.0.specs.0', 'plans.1.specs.0', 'plans.2.specs.0', 'plans.3.specs.0', 'faqs.2'],
        ];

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
