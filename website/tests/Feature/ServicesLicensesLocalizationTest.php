<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ServicesLicensesLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.services-licenses.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/services-licenses/'.$locale, fn () => app(CatalogController::class)->show('services', 'licenses'))
                    ->name($name);
            }
        }
    }

    public function test_every_licenses_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.services.licenses'), 'licenses', $maps);

        $this->assertCount(37, $maps, 'Audit the hero, every plan spec, three local features and one local FAQ.');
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

    public function test_shared_features_and_faqs_keep_manual_license_delivery_contract(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.services.licenses.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.services.licenses.faqs'), 'is_string'));
        $this->assertSame(['support'], $featureKeys);
        $this->assertSame(['upgrade', 'refund'], $faqKeys);
        $this->assertNotContains('instant', $featureKeys);
        $this->assertNotContains('activation', $faqKeys);
        $this->assertCount(4, config('catalog.services.licenses.features'));
        $this->assertCount(3, config('catalog.services.licenses.faqs'));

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

    public function test_plan_identity_prices_products_and_manual_delivery_flags_are_unchanged(): void
    {
        $product = config('catalog.services.licenses');
        $plans = $product['plans'];

        $this->assertArrayNotHasKey('billing', $product);
        $this->assertFalse($product['inc_strip']);
        $this->assertSame([
            'DirectAdmin — VPS', 'DirectAdmin — Dedicated', 'cPanel/WHM — VPS', 'cPanel/WHM — Dedicated',
            'Plesk — VPS', 'Plesk — Dedicated', 'LiteSpeed Enterprise', 'CloudLinux',
        ], array_column($plans, 'name'));
        $this->assertSame([229, 233, 230, 234, 231, 235, 232, 236], array_column($plans, 'pid'));
        $this->assertSame([350000, 590000, 390000, 740000, 450000, 690000, 390000, 390000], array_column($plans, 'irt'));
        $this->assertSame([3.50, 5.90, 3.90, 7.40, 4.50, 6.90, 3.90, 3.90], array_column($plans, 'eur'));
        $this->assertSame([
            'license-directadmin', 'license-directadmin-ded', 'license-cpanel', 'license-cpanel-ded',
            'license-plesk', 'license-plesk-ded', 'license-litespeed', 'license-cloudlinux',
        ], array_column($plans, 'product'));
        $this->assertTrue($plans[0]['popular']);
        foreach (array_slice($plans, 1) as $plan) {
            $this->assertArrayNotHasKey('popular', $plan);
        }
        $this->assertSame(['Monthly Licenses', 'Local Billing', 'Auto-Renew', 'Any Server IP'], $product['chips']);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Лицензии', 'без сложностей с зарубежной оплатой.', 'Ежемесячная лицензия', 'Местная оплата и автопродление', 'Можно ли активировать лицензию на сервере любого провайдера?'],
            'az' => ['Lisenziyalar', 'xarici ödəniş çətinliyi olmadan.', 'Aylıq lisenziya', 'Yerli ödəniş və avtomatik yenilənmə', 'Lisenziyanı istənilən provayderin serverində aktivləşdirə bilərəm?'],
            'fr' => ['Licences', 'sans les contraintes du paiement en devises.', 'Licence mensuelle', 'Paiement local et renouvellement automatique', 'Puis-je activer la licence sur le serveur de n’importe quel fournisseur ?'],
            'ar' => ['التراخيص', 'من دون تعقيدات الدفع بالعملات الأجنبية.', 'ترخيص شهري', 'دفع محلي وتجديد تلقائي', 'هل يمكنني تفعيل الترخيص على خادم تابع لأي مزود؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/services-licenses/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString('id="pricing"', $html);
            $this->assertStringContainsString('id="faq"', $html);
            $this->assertSame(8, substr_count($html, '<article class="plan'));
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, $decoded);
            }
            foreach (['Software licenses', 'without the forex hassle.', 'Monthly license', 'Local Billing, Auto-Renew', 'Can I activate on a server from any provider?'] as $fallback) {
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
