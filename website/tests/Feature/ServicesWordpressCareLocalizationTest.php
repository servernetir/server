<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ServicesWordpressCareLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.services-wordpress-care.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/services-wordpress-care/'.$locale, fn () => app(CatalogController::class)->show('services', 'wordpress-care'))
                    ->name($name);
            }
        }
    }

    public function test_every_wordpress_care_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.services.wordpress-care'), 'wordpress-care', $maps);

        $this->assertCount(22, $maps, 'Audit the hero, signature, comparison items, all plan specs, three features and two FAQs.');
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

    public function test_shared_features_and_faqs_used_by_wordpress_care_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.services.wordpress-care.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.services.wordpress-care.faqs'), 'is_string'));
        $this->assertSame(['backup', 'support', 'uptime'], $featureKeys);
        $this->assertSame(['activation', 'refund'], $faqKeys);
        $this->assertCount(6, config('catalog.services.wordpress-care.features'));
        $this->assertCount(4, config('catalog.services.wordpress-care.faqs'));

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

    public function test_plan_identity_prices_comparison_contract_and_literals_are_unchanged(): void
    {
        $product = config('catalog.services.wordpress-care');
        $plans = $product['plans'];

        $this->assertArrayNotHasKey('billing', $product);
        $this->assertSame(['Solo', 'Studio', 'Agency'], array_column($plans, 'name'));
        $this->assertSame([222, 223, 224], array_column($plans, 'pid'));
        $this->assertSame([490000, 1490000, 3900000], array_column($plans, 'irt'));
        $this->assertSame([4.90, 14.90, 39.00], array_column($plans, 'eur'));
        $this->assertTrue($plans[1]['popular']);
        $this->assertSame(['Safe Updates', 'Malware Cleanup', 'Speed Optimization', 'Uptime Watch', 'Emergency Fixes'], $product['chips']);
        $this->assertSame('bars', $product['signature']['type']);
        $this->assertSame(['< 1 h', '~1 day', '~3 days'], array_column($product['signature']['items'], 'val'));
        $this->assertSame(['100%', '9%', '3%'], array_column($product['signature']['items'], 'w'));
        $this->assertTrue($product['signature']['items'][0]['hl']);
        $this->assertArrayNotHasKey('hl', $product['signature']['items'][1]);
        $this->assertArrayNotHasKey('hl', $product['signature']['items'][2]);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Поддержка WordPress', 'и верните себе спокойствие.', 'Еженедельные безопасные обновления + резервные копии', 'Обновления с подстраховкой', 'Мой сайт размещён не у вас — это возможно?'],
            'az' => ['WordPress dəstəyi', 'rahatlığınızı geri qazanın.', 'Həftəlik təhlükəsiz yeniləmə + ehtiyat nüsxəsi', 'Sığortalı yeniləmələr', 'Saytım sizdə host olunmur — mümkündür?'],
            'fr' => ['Maintenance WordPress', 'retrouvez votre tranquillité.', 'Mises à jour sécurisées hebdomadaires + sauvegardes', 'Des mises à jour sans risque', 'Mon site n’est pas hébergé chez vous — est-ce possible ?'],
            'ar' => ['صيانة ووردبريس', 'واستعد راحة بالك.', 'تحديثات آمنة أسبوعية + نسخ احتياطية', 'تحديثات بشبكة أمان', 'موقعي غير مستضاف لديكم — هل يمكنكم دعمه؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/services-wordpress-care/'.$locale)->assertOk();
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
            foreach (['WordPress Care', 'take back your peace of mind.', 'Weekly safe updates + backups', 'Updates With a Safety Net', 'My site isn\'t hosted with you — is that OK?'] as $fallback) {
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
