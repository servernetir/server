<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudBlockStorageLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.cloud-block-storage.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/cloud-block-storage/'.$locale, fn () => app(CatalogController::class)->show('cloud', 'block-storage'))
                    ->name($name);
            }
        }
    }

    public function test_every_block_storage_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.cloud.block-storage'), 'block-storage', $maps);

        $this->assertCount(14, $maps, 'Audit the Block Storage core, all plan specs and its custom FAQ.');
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

    public function test_shared_features_and_faqs_used_by_block_storage_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.cloud.block-storage.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.cloud.block-storage.faqs'), 'is_string'));
        $this->assertSame(['scale', 'instant', 'backup', 'uptime', 'support'], $featureKeys);
        $this->assertSame(['activation', 'upgrade', 'refund'], $faqKeys);
        $this->assertCount(5, config('catalog.cloud.block-storage.features'));
        $this->assertCount(4, config('catalog.cloud.block-storage.faqs'));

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
        $product = config('catalog.cloud.block-storage');
        $plans = $product['plans'];
        $this->assertSame(['VOL-100', 'VOL-500', 'VOL-1T'], array_column($plans, 'name'));
        $this->assertSame([190, 191, 192], array_column($plans, 'pid'));
        $this->assertSame([190000, 790000, 1390000], array_column($plans, 'irt'));
        $this->assertSame([1.9, 7.9, 13.9], array_column($plans, 'eur'));
        $this->assertArrayNotHasKey('popular', $plans[0]);
        $this->assertTrue($plans[1]['popular']);
        $this->assertArrayNotHasKey('popular', $plans[2]);
        $this->assertSame(['NVMe-Backed', 'Attach in Seconds', 'Live Resize', 'Snapshots', '3× Replication'], $product['chips']);
        $this->assertSame('100 GB NVMe Volume', $plans[0]['specs'][0]);
        $this->assertSame('500 GB NVMe Volume', $plans[1]['specs'][0]);
        $this->assertSame('1 TB NVMe Volume', $plans[2]['specs'][0]);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Дополнительные диски,', 'когда не хватает места.', 'Мгновенное подключение к любому серверу', 'Трёхкратная репликация', 'Что произойдёт с томом, если я удалю сервер?', 'Тома существуют независимо'],
            'az' => ['Əlavə disklər,', 'yeriniz tükənəndə.', 'İstənilən serverə ani qoşulma', '3× replikasiya', 'Serverimi silsəm, həcmə nə olacaq?', 'Həcmlər serverdən müstəqil saxlanılır'],
            'fr' => ['Des disques supplémentaires,', 'dès que l’espace vient à manquer.', 'Connexion instantanée à tout serveur', 'Réplication 3×', 'Que devient le volume si je supprime mon serveur ?', 'Les volumes sont indépendants'],
            'ar' => ['أقراص إضافية،', 'كلما نفدت المساحة.', 'إرفاق فوري بأي خادم', 'نسخ متماثل بثلاث نسخ', 'ماذا يحدث لوحدة التخزين إذا حذفت خادمي؟', 'تعمل وحدات التخزين باستقلال عن الخادم'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/cloud-block-storage/'.$locale)->assertOk();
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
            foreach (['Extra disks,', 'whenever you run out.', 'Instant attach to any server', '3× replication', 'What happens to the volume if I delete my server?', 'Volumes live independently'] as $fallback) {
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
