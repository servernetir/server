<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudObjectStorageLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.cloud-object-storage.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/cloud-object-storage/'.$locale, fn () => app(CatalogController::class)->show('cloud', 'object-storage'))
                    ->name($name);
            }
        }
    }

    public function test_every_object_storage_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.cloud.object-storage'), 'object-storage', $maps);

        $this->assertCount(11, $maps, 'Audit the Object Storage core, all localized plan specs and its custom FAQ.');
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

    public function test_shared_features_and_faqs_used_by_object_storage_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.cloud.object-storage.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.cloud.object-storage.faqs'), 'is_string'));
        $this->assertSame(['scale', 'uptime', 'instant', 'support', 'net10'], $featureKeys);
        $this->assertSame(['activation', 'upgrade', 'refund'], $faqKeys);
        $this->assertCount(5, config('catalog.cloud.object-storage.features'));
        $this->assertCount(4, config('catalog.cloud.object-storage.faqs'));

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
        $product = config('catalog.cloud.object-storage');
        $plans = $product['plans'];
        $this->assertSame(['OBJ-100', 'OBJ-1T', 'OBJ-10T'], array_column($plans, 'name'));
        $this->assertSame([193, 194, 195], array_column($plans, 'pid'));
        $this->assertSame([149000, 990000, 8900000], array_column($plans, 'irt'));
        $this->assertSame([1.49, 9.9, 89.0], array_column($plans, 'eur'));
        $this->assertArrayNotHasKey('popular', $plans[0]);
        $this->assertTrue($plans[1]['popular']);
        $this->assertArrayNotHasKey('popular', $plans[2]);
        $this->assertSame(['S3 API', 'Presigned URLs', 'Versioning', 'Lifecycle Rules', 'CDN Integration'], $product['chips']);
        $this->assertSame(['100 GB Storage', 'S3 API + Versioning'], [$plans[0]['specs'][0], $plans[0]['specs'][2]]);
        $this->assertSame(['1 TB Storage', 'S3 API + Lifecycle'], [$plans[1]['specs'][0], $plans[1]['specs'][2]]);
        $this->assertSame(['10 TB Storage', 'S3 API + Replication'], [$plans[2]['specs'][0], $plans[2]['specs'][2]]);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['S3-хранилище,', 'без границ.', 'Включено 200 GB исходящего трафика', 'Межрегиональная репликация', 'С какими инструментами оно совместимо?', 'достаточно изменить endpoint'],
            'az' => ['S3 saxlama,', 'sərhədsiz.', '200 GB çıxış trafiki daxildir', 'Regionlararası replikasiya', 'Hansı alətlərlə işləyir?', 'sadəcə endpoint-i dəyişin'],
            'fr' => ['Stockage S3,', 'sans frontières.', '200 GB de trafic sortant inclus', 'Réplication interrégionale', 'Avec quels outils ce service est-il compatible ?', 'il suffit de changer l’endpoint'],
            'ar' => ['تخزين S3،', 'بلا حدود.', 'يتضمن 200 GB من حركة الخروج', 'نسخ متماثل بين المناطق', 'ما الأدوات المتوافقة معه؟', 'تغيير نقطة النهاية (endpoint)'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/cloud-object-storage/'.$locale)->assertOk();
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
            foreach (['S3 storage,', 'without borders.', '200 GB egress included', 'Cross-region replication', 'Which tools does it work with?', 'just change the endpoint'] as $fallback) {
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
