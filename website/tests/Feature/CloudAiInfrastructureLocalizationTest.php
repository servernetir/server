<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudAiInfrastructureLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.cloud-ai-infrastructure.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/cloud-ai-infrastructure/'.$locale, fn () => app(CatalogController::class)->show('cloud', 'ai-infrastructure'))
                    ->name($name);
            }
        }
    }

    public function test_every_ai_infrastructure_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.cloud.ai-infrastructure'), 'ai-infrastructure', $maps);

        $this->assertCount(19, $maps, 'Audit the AI Infrastructure core, all localized plan specs, features and FAQs.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame(is_array($map['en']), is_array($map[$locale]), $path.'/'.$locale.' type differs.');
                if (is_array($map['en'])) {
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $path.'/'.$locale.' shape differs.');
                    foreach ($map[$locale] as $leaf) {
                        $this->assertNotSame('', trim($leaf), $path.'/'.$locale.' has an empty leaf.');
                    }
                } else {
                    $this->assertNotSame('', trim($map[$locale]), $path.'/'.$locale.' is empty.');
                }
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($map['en'], $map[$locale], $path.'/'.$locale.' copies English.');
            }
        }
    }

    public function test_shared_features_and_faq_used_by_ai_infrastructure_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.cloud.ai-infrastructure.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.cloud.ai-infrastructure.faqs'), 'is_string'));
        $this->assertSame(['support', 'uptime', 'ddos'], $featureKeys);
        $this->assertSame(['manage'], $faqKeys);
        $this->assertCount(5, config('catalog.cloud.ai-infrastructure.features'));
        $this->assertCount(3, config('catalog.cloud.ai-infrastructure.faqs'));

        foreach (['feature_pool' => $featureKeys, 'faq_pool' => $faqKeys] as $pool => $keys) {
            foreach ($keys as $key) {
                $map = config('hosting.'.$pool.'.'.$key);
                foreach (self::ALL_LOCALES as $locale) {
                    $this->assertArrayHasKey($locale, $map, $pool.'/'.$key.'/'.$locale.' must not fall back.');
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $pool.'/'.$key.'/'.$locale.' shape differs.');
                    foreach ($map[$locale] as $leaf) {
                        $this->assertNotSame('', trim($leaf), $pool.'/'.$key.'/'.$locale.' has an empty leaf.');
                    }
                }
                foreach (self::NEW_LOCALES as $locale) {
                    $this->assertNotSame($map['en'], $map[$locale], $pool.'/'.$key.'/'.$locale.' copies English.');
                }
            }
        }
    }

    public function test_plan_identity_prices_contact_and_fixed_chips_are_unchanged(): void
    {
        $product = config('catalog.cloud.ai-infrastructure');
        $plans = $product['plans'];
        $this->assertSame(['AI-START', 'AI-SCALE', 'AI-ENT'], array_column($plans, 'name'));
        $this->assertSame([199, 200, 201], array_column($plans, 'pid'));
        $this->assertSame([19900000, 49900000], array_column($plans, 'irt'));
        $this->assertSame([199.0, 499.0], array_column($plans, 'eur'));
        $this->assertArrayNotHasKey('popular', $plans[0]);
        $this->assertTrue($plans[1]['popular']);
        $this->assertArrayNotHasKey('popular', $plans[2]);
        $this->assertArrayNotHasKey('contact', $plans[0]);
        $this->assertArrayNotHasKey('contact', $plans[1]);
        $this->assertArrayNotHasKey('irt', $plans[2]);
        $this->assertArrayNotHasKey('eur', $plans[2]);
        $this->assertTrue($plans[2]['contact']);
        $this->assertSame(['On-Prem / Private Cloud', 'RAG Pipelines', 'Custom Agents', 'Data Sovereignty', 'SLA-Backed'], $product['chips']);
        $this->assertCount(5, $plans[0]['specs']);
        $this->assertCount(5, $plans[1]['specs']);
        $this->assertCount(4, $plans[2]['specs']);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Корпоративный ИИ,', 'на вашей инфраструктуре.', 'Частная LLM на одном сервере (GPU)', 'Полный суверенитет данных', 'С чего начинается проект?', 'двухнедельный PoC'],
            'az' => ['Korporativ süni intellekt,', 'öz infrastrukturunuzda.', 'Tək serverli özəl LLM (GPU)', 'Tam məlumat suverenliyi', 'Layihə haradan başlayır?', 'iki həftəlik PoC'],
            'fr' => ['L’IA d’entreprise,', 'sur votre propre infrastructure.', 'LLM privé sur un seul serveur (GPU)', 'Souveraineté totale des données', 'Par où commence le projet ?', 'PoC de deux semaines'],
            'ar' => ['ذكاء اصطناعي للمؤسسات،', 'على بنيتكم التحتية.', 'نموذج LLM خاص على خادم واحد (GPU)', 'سيادة كاملة على البيانات', 'من أين يبدأ المشروع؟', 'PoC لمدة أسبوعين'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/cloud-ai-infrastructure/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString('id="pricing"', $html);
            $this->assertStringContainsString('id="faq"', $html);
            $this->assertSame(3, substr_count($html, '<article class="plan'));
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, $decoded);
            }
            foreach (['Enterprise AI,', 'on your own infrastructure.', 'Single-server private LLM (GPU)', 'Full Data Sovereignty', 'Where does the project start?', 'two-week PoC'] as $fallback) {
                $this->assertStringNotContainsString($fallback, $decoded);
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
}
