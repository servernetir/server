<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ServicesMoreLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.services-more.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/services-more/'.$locale, fn () => app(CatalogController::class)->show('services', 'more'))
                    ->name($name);
            }
        }
    }

    public function test_every_more_services_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.services.more'), 'more', $maps);

        $this->assertCount(17, $maps, 'Audit the unit, hero, every plan spec, two local features and one local FAQ.');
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

    public function test_shared_features_and_faqs_used_by_more_services_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.services.more.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.services.more.faqs'), 'is_string'));
        $this->assertSame(['support', 'instant'], $featureKeys);
        $this->assertSame(['refund', 'activation'], $faqKeys);
        $this->assertCount(4, config('catalog.services.more.features'));
        $this->assertCount(3, config('catalog.services.more.faqs'));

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

    public function test_plan_identity_prices_and_order_contract_are_unchanged(): void
    {
        $product = config('catalog.services.more');
        $plans = $product['plans'];

        $this->assertSame('yearly', $product['billing']);
        $this->assertSame(['Migration', 'Speed Boost', 'Custom Job'], array_column($plans, 'name'));
        $this->assertSame([233, 234, 235], array_column($plans, 'pid'));
        $this->assertSame([1900000, 2900000], array_column($plans, 'irt'));
        $this->assertSame([19.00, 29.00], array_column($plans, 'eur'));
        $this->assertArrayNotHasKey('irt', $plans[2]);
        $this->assertArrayNotHasKey('eur', $plans[2]);
        $this->assertTrue($plans[1]['popular']);
        $this->assertArrayNotHasKey('popular', $plans[0]);
        $this->assertArrayNotHasKey('popular', $plans[2]);
        $this->assertTrue($plans[2]['contact']);
        $this->assertArrayNotHasKey('contact', $plans[0]);
        $this->assertArrayNotHasKey('contact', $plans[1]);
        $this->assertSame(['Fixed-Price Quotes', 'NDA On Request', 'Senior Engineers', 'Post-Job Support', 'Any Stack'], $product['chips']);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Дополнительные услуги', 'Именно поэтому мы здесь.', 'Полная миграция сервера/сайта', 'Фиксированная цена без сюрпризов', 'Как оформить заказ?'],
            'az' => ['Əlavə xidmətlər', 'Biz məhz bunun üçün buradayıq.', 'Serverin/saytın tam köçürülməsi', 'Sabit qiymət, sürpriz yoxdur', 'Necə sifariş verə bilərəm?'],
            'fr' => ['Services complémentaires', 'C’est précisément pour cela que nous sommes là.', 'Migration complète du serveur/site', 'Prix fixe, sans surprise', 'Comment passer commande ?'],
            'ar' => ['خدمات إضافية', 'لهذا نحن هنا بالضبط.', 'نقل كامل للخادم/الموقع', 'سعر ثابت بلا مفاجآت', 'كيف أطلب الخدمة؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/services-more/'.$locale)->assertOk();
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
            foreach (['Any technical job you can think of', 'That\'s exactly why we\'re here.', 'Full server/site migration', 'Fixed Price, No Surprises', 'How do I order?'] as $fallback) {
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
