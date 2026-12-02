<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudBmaasLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.cloud-bmaas.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/cloud-bmaas/'.$locale, fn () => app(CatalogController::class)->show('cloud', 'bmaas'))
                    ->name($name);
            }
        }
    }

    public function test_every_bmaas_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.cloud.bmaas'), 'bmaas', $maps);

        $this->assertCount(8, $maps, 'The whole BMaaS core, including repeated plan specifications, must be audited.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertNotSame('', trim($this->text($map[$locale])), $path.'/'.$locale.' is empty.');
                if (is_array($map['en'])) {
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $path.'/'.$locale.' shape differs.');
                }
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($this->text($map['en']), $this->text($map[$locale]), $path.'/'.$locale.' copies English.');
            }
        }
    }

    public function test_shared_features_and_faqs_used_by_bmaas_are_native(): void
    {
        $featureKeys = config('catalog.cloud.bmaas.features');
        $faqKeys = array_values(array_filter(config('catalog.cloud.bmaas.faqs'), 'is_string'));
        $this->assertSame(['hourly', 'root', 'instant', 'net10', 'scale', 'support'], $featureKeys);
        $this->assertSame(['activation', 'os', 'refund'], $faqKeys);

        foreach (['feature_pool' => $featureKeys, 'faq_pool' => $faqKeys] as $pool => $keys) {
            foreach ($keys as $key) {
                $map = config('hosting.'.$pool.'.'.$key);
                foreach (self::ALL_LOCALES as $locale) {
                    $this->assertArrayHasKey($locale, $map, $pool.'/'.$key.'/'.$locale.' must not fall back.');
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $pool.'/'.$key.'/'.$locale.' shape differs.');
                    $this->assertNotSame('', trim(implode(' ', $map[$locale])), $pool.'/'.$key.'/'.$locale.' is empty.');
                }
                foreach (self::NEW_LOCALES as $locale) {
                    $this->assertNotSame($map['en'], $map[$locale], $pool.'/'.$key.'/'.$locale.' copies English.');
                }
            }
        }
    }

    public function test_plan_identity_prices_and_fixed_specs_are_unchanged(): void
    {
        $bmaas = config('catalog.cloud.bmaas');
        $this->assertSame(['BM-1', 'BM-2', 'BM-XL'], array_column($bmaas['plans'], 'name'));
        $this->assertSame([177, 178, 179], array_column($bmaas['plans'], 'pid'));
        $this->assertSame([6900000, 9900000], array_column($bmaas['plans'], 'irt'));
        $this->assertSame([69.0, 99.0], array_column($bmaas['plans'], 'eur'));
        $this->assertArrayNotHasKey('irt', $bmaas['plans'][2]);
        $this->assertArrayNotHasKey('eur', $bmaas['plans'][2]);
        $this->assertSame(['No Hypervisor', 'Hourly Billing', 'API Provisioning', 'NVMe Gen4', '2h Delivery'], $bmaas['chips']);
        $this->assertTrue($bmaas['plans'][2]['contact']);
        $this->assertSame('Ryzen 7 7700 · 8c/16t', $bmaas['plans'][0]['specs'][0]);
        $this->assertSame('Ryzen 9 7950X · 16c/32t', $bmaas['plans'][1]['specs'][0]);
        $this->assertSame('EPYC · up to 96 cores', $bmaas['plans'][2]['specs'][0]);
    }

    public function test_shared_catalog_template_renders_each_new_language_core_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Облако Bare Metal', 'Почасовая оплата', 'Чем BMaaS отличается от обычного выделенного сервера?'],
            'az' => ['Bare Metal buludu', 'Saatlıq ödəniş', 'BMaaS adi dedicated serverdən nə ilə fərqlənir?'],
            'fr' => ['Cloud Bare Metal', 'Facturation horaire', 'En quoi BMaaS diffère-t-il d’un serveur dédié classique ?'],
            'ar' => ['السحابة المعدنية المجردة', 'فوترة بالساعة', 'ما الفرق بين BMaaS والخادم المخصص التقليدي؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/cloud-bmaas/'.$locale)->assertOk();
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
            $this->assertStringNotContainsString('How is BMaaS different from regular dedicated?', $decoded);
            $this->assertStringNotContainsString('Server Administration Access', $decoded);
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
