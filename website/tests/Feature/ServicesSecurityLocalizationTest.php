<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ServicesSecurityLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.services-security.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/services-security/'.$locale, fn () => app(CatalogController::class)->show('services', 'security'))
                    ->name($name);
            }
        }
    }

    public function test_every_security_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.services.security'), 'security', $maps);

        $this->assertCount(20, $maps, 'Audit the unit, hero, signature, all plan specs, three features and two FAQs.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame(is_array($map['en']), is_array($map[$locale]), $path.'/'.$locale.' type differs.');
                if (is_array($map['en'])) {
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $path.'/'.$locale.' shape differs.');
                }
                $this->assertNotSame('', trim($this->text($map[$locale])), $path.'/'.$locale.' is empty.');
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($this->text($map['en']), $this->text($map[$locale]), $path.'/'.$locale.' copies English.');
            }
        }
    }

    public function test_shared_features_and_faqs_used_by_security_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.services.security.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.services.security.faqs'), 'is_string'));
        $this->assertSame(['ddos', 'support'], $featureKeys);
        $this->assertSame(['activation'], $faqKeys);
        $this->assertCount(5, config('catalog.services.security.features'));
        $this->assertCount(3, config('catalog.services.security.faqs'));

        foreach (['feature_pool' => $featureKeys, 'faq_pool' => $faqKeys] as $pool => $keys) {
            foreach ($keys as $key) {
                $map = config('hosting.'.$pool.'.'.$key);
                foreach (self::ALL_LOCALES as $locale) {
                    $this->assertArrayHasKey($locale, $map, $pool.'/'.$key.'/'.$locale.' must not fall back.');
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $pool.'/'.$key.'/'.$locale.' shape differs.');
                    $this->assertNotSame('', trim($this->text($map[$locale])), $pool.'/'.$key.'/'.$locale.' is empty.');
                }
                foreach (self::NEW_LOCALES as $locale) {
                    $this->assertNotSame($map['en'], $map[$locale], $pool.'/'.$key.'/'.$locale.' copies English.');
                }
            }
        }
    }

    public function test_plan_identity_prices_terminal_contract_and_security_literals_are_unchanged(): void
    {
        $product = config('catalog.services.security');
        $plans = $product['plans'];

        $this->assertSame('yearly', $product['billing']);
        $this->assertSame(['Scan', 'Pentest', 'SOC'], array_column($plans, 'name'));
        $this->assertSame([219, 220, 221], array_column($plans, 'pid'));
        $this->assertSame([2900000, 9900000], array_column($plans, 'irt'));
        $this->assertSame([29.0, 99.0], array_column($plans, 'eur'));
        $this->assertArrayNotHasKey('irt', $plans[2]);
        $this->assertArrayNotHasKey('eur', $plans[2]);
        $this->assertTrue($plans[1]['popular']);
        $this->assertTrue($plans[2]['contact']);
        $this->assertSame(['OSCP Certified', 'OWASP Top 10', 'SIEM / SOC', 'Incident Response', 'Compliance Reports'], $product['chips']);
        $this->assertSame('term', $product['signature']['type']);
        $this->assertSame([
            ['p', '$ snet-sec scan --target app.example.ir --profile deep'],
            ['w', '▸ 2,148 endpoints crawled · 96 tests per endpoint'],
            ['w', '[HIGH]   SQLi on /api/orders?id= — PoC attached'],
            ['w', '[MEDIUM] Session cookie missing SameSite=Strict'],
            ['w', '[LOW]    Server version disclosed in headers'],
            ['ok', '✔ report ready → 3 findings, 3 fixes, retest included'],
        ], $product['signature']['lines']);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Услуги безопасности', 'раньше злоумышленников.', 'Полное сканирование уязвимостей', 'Взгляд атакующего, этика защитника', 'Может ли пентест навредить нашему сервису?'],
            'az' => ['Təhlükəsizlik xidmətləri', 'biz tapırıq.', 'Tam zəiflik skanı', 'Hücumçunun baxışı, müdafiəçinin etikası', 'Pentest xidmətimizə zərər verə bilər?'],
            'fr' => ['Services de sécurité', 'avant les pirates.', 'Analyse complète des vulnérabilités', 'Le regard de l’attaquant, l’éthique du défenseur', 'Un pentest peut-il endommager notre service ?'],
            'ar' => ['خدمات الأمن السيبراني', 'قبل المهاجمين.', 'فحص شامل للثغرات', 'نظرة المهاجم وأخلاق المدافع', 'هل يمكن أن يضر اختبار الاختراق بخدمتنا؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/services-security/'.$locale)->assertOk();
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
            foreach (['Security Services', 'before the hackers do.', 'Full vulnerability scan', 'Attacker\'s Eye, Defender\'s Ethics', 'Can a pentest harm our service?'] as $fallback) {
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

    private function text(mixed $value): string
    {
        return is_array($value) ? implode("\n", array_map(fn ($part) => $this->text($part), $value)) : (string) $value;
    }
}
