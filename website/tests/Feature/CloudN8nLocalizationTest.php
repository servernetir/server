<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Services\Cloud\ManagedN8nSeo;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudN8nLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.cloud-n8n.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/cloud-n8n/'.$locale, function () {
                        $cards = $this->cards();
                        $countries = ['DE', 'TR'];

                        return view('pages.n8n', [
                            'n8nCards' => $cards,
                            'n8nEnabled' => true,
                            'n8nCountries' => $countries,
                            'n8nIranRestricted' => true,
                            'n8nTax' => 0,
                            'n8nSeo' => app(ManagedN8nSeo::class)->present($cards, true, $countries),
                        ]);
                    })->name($name);
            }
        }
    }

    public function test_catalog_core_has_the_same_native_shape_for_all_languages(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.cloud.n8n'), 'n8n', $maps);

        $this->assertCount(1, $maps, 'The managed n8n catalogue currently has one direct locale map.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $path.'/'.$locale.' shape differs.');
                foreach ($map[$locale] as $leaf) {
                    $this->assertNotSame('', trim($leaf), $path.'/'.$locale.' has an empty leaf.');
                }
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($map['en'], $map[$locale], $path.'/'.$locale.' copies English.');
            }
        }
    }

    public function test_live_seo_guide_and_faq_array_is_complete_and_native(): void
    {
        $content = require resource_path('content/n8n-seo.php');
        $this->assertSame(self::ALL_LOCALES, array_keys($content));
        $english = $this->flattenStrings($content['en']);
        $this->assertCount(43, $english, 'Keep the live guide, sizing copy and all eight FAQs in the audit.');

        foreach (self::ALL_LOCALES as $locale) {
            $this->assertSame(array_keys($content['en']), array_keys($content[$locale]), 'n8n-seo/'.$locale.' top-level shape differs.');
            $flat = $this->flattenStrings($content[$locale]);
            $this->assertSame(array_keys($english), array_keys($flat), 'n8n-seo/'.$locale.' nested shape differs.');
            $this->assertCount(43, $flat);
            foreach ($flat as $path => $leaf) {
                $this->assertNotSame('', trim($leaf), 'n8n-seo/'.$locale.'/'.$path.' is empty.');
                if (in_array($locale, self::NEW_LOCALES, true)) {
                    $this->assertNotSame($english[$path], $leaf, 'n8n-seo/'.$locale.'/'.$path.' copies English.');
                }
            }
        }
    }

    public function test_customer_n8n_dictionary_is_complete_and_native(): void
    {
        $dictionaries = [];
        foreach (self::ALL_LOCALES as $locale) {
            $dictionaries[$locale] = require lang_path($locale.'/n8n.php');
        }

        $this->assertCount(92, $dictionaries['en']);
        foreach (self::ALL_LOCALES as $locale) {
            $this->assertSame(array_keys($dictionaries['en']), array_keys($dictionaries[$locale]), 'lang/'.$locale.'/n8n.php shape differs.');
            foreach ($dictionaries[$locale] as $key => $leaf) {
                $this->assertIsString($leaf, 'lang/'.$locale.'/n8n.'.$key.' must remain a string.');
                $this->assertNotSame('', trim($leaf), 'lang/'.$locale.'/n8n.'.$key.' is empty.');
                $approvedInvariant = $key === 'cpu'
                    || ($locale === 'az' && $key === 'plan')
                    || ($locale === 'fr' && $key === 'IR');
                if (in_array($locale, self::NEW_LOCALES, true) && ! $approvedInvariant) {
                    $this->assertNotSame($dictionaries['en'][$key], $leaf, 'lang/'.$locale.'/n8n.'.$key.' copies English.');
                }
            }
        }
    }

    public function test_real_shared_page_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Хостинг n8n', 'на отдельном виртуальном сервере.', 'Создайте собственный n8n', 'Хостинг n8n на собственном виртуальном сервере', 'Начальные цены n8n по странам', 'Что входит в заказ n8n у ServerNet?'],
            'az' => ['n8n hostinqi,', 'öz virtual serverinizdə.', 'Öz n8n-inizi qurun', 'Öz virtual serverinizdə n8n hostinqi', 'Ölkələr üzrə n8n başlanğıc qiymətləri', 'ServerNet n8n sifarişinə nələr daxildir?'],
            'fr' => ['Hébergement n8n,', 'sur votre propre serveur virtuel.', 'Créez votre propre n8n', 'Hébergement n8n sur votre propre serveur virtuel', 'Prix de départ de n8n par pays', 'Que comprend une commande n8n chez ServerNet ?'],
            'ar' => ['استضافة n8n،', 'على خادمك الافتراضي المستقل.', 'أنشئ مثيل n8n الخاص بك', 'استضافة n8n على خادمك الافتراضي الخاص', 'أسعار n8n الابتدائية حسب الدولة', 'ماذا يشمل طلب n8n من ServerNet؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/cloud-n8n/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString('data-n8n-config', $html);
            $this->assertStringContainsString('id="n8n-rates"', $html);
            $this->assertSame(8, substr_count($html, '<details>'));
            $this->assertSame(2, substr_count($html, 'data-n8n-country="'));
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, $decoded);
            }
            foreach (['n8n hosting,', 'on your own virtual server.', 'Build your own n8n', 'n8n hosting on your own virtual server', 'Starting n8n prices by country', 'What does a ServerNet n8n order include?'] as $fallback) {
                $this->assertStringNotContainsString($fallback, $decoded);
            }
        }
    }

    public function test_public_and_console_heroes_localize_canvas_nodes(): void
    {
        $expected = [
            'fa' => ['هوش مصنوعی', 'داده‌ها'],
            'en' => ['AI', 'Data'],
            'tr' => ['Yapay zekâ', 'Veri'],
            'ru' => ['ИИ', 'Данные'],
            'az' => ['Süni intellekt', 'Verilənlər'],
            'fr' => ['IA', 'Données'],
            'ar' => ['الذكاء الاصطناعي', 'البيانات'],
        ];

        foreach ($expected as $locale => [$ai, $data]) {
            app()->setLocale($locale);
            foreach ([false, true] as $n8nConsole) {
                $html = view('partials.n8n-hero', compact('n8nConsole'))->render();
                $this->assertStringContainsString('<div class="n8n-canvas" aria-hidden="true">', $html);
                $this->assertStringContainsString('<use href="#i-sparkles"/></svg><bdi>'.e($ai).'</bdi>', $html);
                $this->assertStringContainsString('<use href="#i-db"/></svg><bdi>'.e($data).'</bdi>', $html);
                $this->assertStringContainsString('<use href="#i-code"/></svg>API', $html);
            }
        }
    }

    public function test_real_customer_service_card_uses_each_new_language(): void
    {
        $expected = [
            'ru' => ['Готово к использованию', 'Ежемесячно', 'Электронная почта для входа в n8n', 'Начальный пароль', 'Управление сервисом'],
            'az' => ['İstifadəyə hazırdır', 'Aylıq', 'n8n giriş e-poçtu', 'İlkin parol', 'Xidməti idarə edin'],
            'fr' => ["Prêt à l'emploi", 'Mensuel', 'E-mail de connexion n8n', 'Mot de passe initial', 'Gérer le service'],
            'ar' => ['جاهز للاستخدام', 'شهريًا', 'البريد الإلكتروني للدخول إلى n8n', 'كلمة المرور الأولية', 'إدارة الخدمة'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            $service = (new Service)->forceFill([
                'name' => 'Automation workspace',
                'cycle' => 'monthly',
                'status' => 'active',
                'billing_mode' => 'prepaid',
                'next_due_at' => null,
            ]);
            $service->id = 4242;
            $service->exists = true;
            $service->setRelation('cloudPlan', null);
            $instance = (object) [
                'id' => 4343,
                'location_code' => 'de-fsn1',
                'status' => 'on',
                'meta' => ['n8n' => [
                    'state' => 'ready',
                    'hostname' => 'n8n-test.example.test',
                    'owner_email' => 'owner@example.test',
                ]],
            ];

            $html = view('account.partials.card-n8n', compact('service', 'instance'))->render();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, $decoded);
            }
            foreach (['Ready to use', 'Monthly', 'n8n login email', 'Initial password', 'Manage service'] as $fallback) {
                $this->assertStringNotContainsString($fallback, $decoded);
            }
        }
    }

    /** @return array<int,array<string,mixed>> */
    private function cards(): array
    {
        return [
            ['country' => 'DE', 'location' => 'de-fsn1', 'slug' => 'n8n-de-small', 'name' => 'DE Small',
                'cpu' => 2, 'ram' => '4 GB', 'disk' => '80 GB', 'hourly' => 2500, 'image' => 'ubuntu-24.04',
                'cycles' => ['monthly' => 1200000, 'quarterly' => 3600000, 'semiannual' => 7200000, 'yearly' => 14400000]],
            ['country' => 'TR', 'location' => 'tr-ist1', 'slug' => 'n8n-tr-small', 'name' => 'TR Small',
                'cpu' => 2, 'ram' => '4 GB', 'disk' => '80 GB', 'hourly' => 0, 'image' => 'ubuntu-24.04',
                'cycles' => ['monthly' => 1400000, 'quarterly' => 4200000, 'semiannual' => 8400000, 'yearly' => 16800000]],
        ];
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

    /** @return array<string,string> */
    private function flattenStrings(array $value, string $prefix = ''): array
    {
        $flat = [];
        foreach ($value as $key => $nested) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($nested)) {
                $flat += $this->flattenStrings($nested, $path);
            } else {
                $this->assertIsString($nested, $path.' must remain a string.');
                $flat[$path] = $nested;
            }
        }

        return $flat;
    }
}
