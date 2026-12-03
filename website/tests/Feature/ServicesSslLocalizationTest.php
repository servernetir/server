<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ServicesSslLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.services-ssl.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/services-ssl/'.$locale, fn () => app(CatalogController::class)->show('services', 'ssl'))
                    ->name($name);
            }
        }
    }

    public function test_every_ssl_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.services.ssl'), 'ssl', $maps);

        $this->assertCount(22, $maps, 'Audit the hero, every plan spec, three features and two FAQs.');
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

    public function test_shared_features_and_faqs_used_by_ssl_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.services.ssl.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.services.ssl.faqs'), 'is_string'));
        $this->assertSame(['instant', 'support'], $featureKeys);
        $this->assertSame(['activation'], $faqKeys);
        $this->assertCount(5, config('catalog.services.ssl.features'));
        $this->assertCount(3, config('catalog.services.ssl.faqs'));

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

    public function test_plan_identity_prices_and_catalog_contract_are_unchanged(): void
    {
        $product = config('catalog.services.ssl');
        $plans = $product['plans'];

        $this->assertSame('yearly', $product['billing']);
        $this->assertSame(['DV Basic', 'DV Wildcard', 'OV Business', 'EV Enterprise'], array_column($plans, 'name'));
        $this->assertSame([225, 226, 227, 228], array_column($plans, 'pid'));
        $this->assertSame([490000, 2490000, 3900000, 7900000], array_column($plans, 'irt'));
        $this->assertSame([4.90, 24.90, 39.00, 79.00], array_column($plans, 'eur'));
        $this->assertTrue($plans[1]['popular']);
        $this->assertSame(['Sectigo / DigiCert', '5-min Issuance (DV)', 'Free Installation', 'Up to $1.75M Warranty', 'SHA-256 / TLS 1.3'], $product['chips']);
        $this->assertArrayNotHasKey('signature', $product);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['SSL-сертификаты', 'за несколько минут.', 'Выпуск за 5 минут', 'Установка и продление — на нас', 'У меня есть бесплатный SSL — зачем покупать сертификат?'],
            'az' => ['SSL sertifikatları', 'bir neçə dəqiqəyə.', '5 dəqiqəyə buraxılış', 'Quraşdırma və yeniləmə bizdən', 'Pulsuz SSL-im var — niyə sertifikat alım?'],
            'fr' => ['Certificats SSL', 'en quelques minutes.', 'Émission en 5 minutes', 'Installation et renouvellement inclus', 'J’ai déjà un SSL gratuit — pourquoi en acheter un ?'],
            'ar' => ['شهادات SSL', 'خلال دقائق.', 'إصدار خلال 5 دقائق', 'نتولى التركيب والتجديد', 'لدي SSL مجاني — لماذا أشتري شهادة؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/services-ssl/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString('id="pricing"', $html);
            $this->assertStringContainsString('id="faq"', $html);
            $this->assertSame(4, substr_count($html, '<article class="plan'));
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, $decoded);
            }
            foreach (['SSL Certificates', 'in minutes.', '5-minute issuance', 'We Install & Renew', 'I have free SSL — why buy one?'] as $fallback) {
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
