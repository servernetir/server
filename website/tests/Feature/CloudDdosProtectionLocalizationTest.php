<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudDdosProtectionLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.cloud-ddos-protection.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/cloud-ddos-protection/'.$locale, fn () => app(CatalogController::class)->show('cloud', 'ddos-protection'))
                    ->name($name);
            }
        }
    }

    public function test_every_ddos_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.cloud.ddos-protection'), 'ddos-protection', $maps);

        $this->assertCount(17, $maps, 'Audit the entire DDoS core, including plans, features and FAQs.');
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

    public function test_shared_features_and_faqs_used_by_ddos_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.cloud.ddos-protection.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.cloud.ddos-protection.faqs'), 'is_string'));
        $this->assertSame(['ddos', 'uptime', 'support', 'instant'], $featureKeys);
        $this->assertSame(['activation', 'refund'], $faqKeys);
        $this->assertCount(6, config('catalog.cloud.ddos-protection.features'));
        $this->assertCount(4, config('catalog.cloud.ddos-protection.faqs'));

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

    public function test_plan_identity_prices_and_fixed_specs_are_unchanged(): void
    {
        $product = config('catalog.cloud.ddos-protection');
        $plans = $product['plans'];
        $this->assertSame(['SHIELD-ADV', 'SHIELD-PRO', 'SHIELD-ENT'], array_column($plans, 'name'));
        $this->assertSame([187, 188, 189], array_column($plans, 'pid'));
        $this->assertSame([990000, 2490000], array_column($plans, 'irt'));
        $this->assertSame([9.9, 24.9], array_column($plans, 'eur'));
        $this->assertArrayNotHasKey('irt', $plans[2]);
        $this->assertArrayNotHasKey('eur', $plans[2]);
        $this->assertTrue($plans[1]['popular']);
        $this->assertTrue($plans[2]['contact']);
        $this->assertSame(['Always-On', '< 3s Detection', 'L7 WAF', 'BGP / GRE', 'Attack Reports'], $product['chips']);
        $this->assertSame('L3 / L4 / L7', $plans[0]['specs'][1]);
        $this->assertSame('L3 / L4 / L7 + Bot Management', $plans[1]['specs'][1]);
        $this->assertSame('BGP / GRE Tunnel', $plans[2]['specs'][1]);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Атаки неизбежны —', 'ваш сайт останется доступен.', 'Фильтрация до 100 Гбит/с', 'Обнаружение менее чем за 3 секунды', 'Есть ли бесплатная базовая защита?', 'Что происходит во время атаки?'],
            'az' => ['Hücumlar olacaq —', 'saytınız əlçatan qalacaq.', '100 Gbit-dək filtrasiya', '3 saniyədən az müddətdə aşkarlama', 'Pulsuz əsas mühafizə varmı?', 'Hücum zamanı nə baş verir?'],
            'fr' => ['Les attaques surviendront —', 'votre site restera en ligne.', 'Filtrage jusqu’à 100 Gbit', 'Détection en moins de 3 secondes', 'Une protection de base gratuite est-elle incluse ?', 'Que se passe-t-il pendant une attaque ?'],
            'ar' => ['قد تقع الهجمات،', 'لكن موقعك سيبقى متاحًا.', 'تصفية حتى 100 غيغابت', 'الكشف خلال أقل من 3 ثوانٍ', 'هل تتوفر حماية أساسية مجانية؟', 'ماذا يحدث أثناء الهجوم؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/cloud-ddos-protection/'.$locale)->assertOk();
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
            foreach (['Attacks will come —', 'your site won\'t go down.', 'Up to 100 Gbit scrubbing', 'Sub-3-Second Detection', 'Is there free basic protection?', 'What happens during an attack?'] as $fallback) {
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
