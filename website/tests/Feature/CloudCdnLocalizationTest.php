<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudCdnLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.cloud-cdn.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/cloud-cdn/'.$locale, fn () => app(CatalogController::class)->show('cloud', 'cdn'))
                    ->name($name);
            }
        }
    }

    public function test_every_cdn_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.cloud.cdn'), 'cdn', $maps);

        $this->assertCount(17, $maps, 'Audit the entire CDN core, including all three signature labels.');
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

    public function test_shared_features_and_faqs_used_by_cdn_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.cloud.cdn.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.cloud.cdn.faqs'), 'is_string'));
        $this->assertSame(['ddos', 'ssl', 'uptime', 'support', 'instant'], $featureKeys);
        $this->assertSame(['activation', 'upgrade', 'refund'], $faqKeys);
        $this->assertCount(6, config('catalog.cloud.cdn.features'));
        $this->assertCount(4, config('catalog.cloud.cdn.faqs'));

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

    public function test_plan_identity_prices_metrics_and_fixed_specs_are_unchanged(): void
    {
        $product = config('catalog.cloud.cdn');
        $plans = $product['plans'];
        $this->assertSame(['CDN-START', 'CDN-BIZ', 'CDN-ENT'], array_column($plans, 'name'));
        $this->assertSame([183, 184, 185], array_column($plans, 'pid'));
        $this->assertSame([290000, 990000], array_column($plans, 'irt'));
        $this->assertSame([2.9, 9.9], array_column($plans, 'eur'));
        $this->assertArrayNotHasKey('irt', $plans[2]);
        $this->assertArrayNotHasKey('eur', $plans[2]);
        $this->assertTrue($plans[1]['popular']);
        $this->assertTrue($plans[2]['contact']);
        $this->assertSame(['Iran PoPs', 'HTTP/3', 'Integrated WAF', 'Free SSL', 'Real-Time Analytics'], $product['chips']);
        $this->assertSame('500 GB Traffic / mo', $plans[0]['specs'][0]);
        $this->assertSame('5 TB Traffic / mo', $plans[1]['specs'][0]);
        $this->assertSame('HTTP/3 + Brotli', $plans[0]['specs'][4]);
        $this->assertSame('HTTP/3 + Brotli', $plans[1]['specs'][4]);
        $this->assertSame([
            ['val' => '28 ms', 'w' => '100%', 'hl' => true],
            ['val' => '190 ms', 'w' => '15%', 'hl' => false],
            ['val' => '450 ms', 'w' => '6%', 'hl' => false],
        ], array_map(static fn (array $item): array => [
            'val' => $item['val'],
            'w' => $item['w'],
            'hl' => $item['hl'] ?? false,
        ], $product['signature']['items']));
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Ваш контент,', 'повсюду за миллисекунды.', 'С CDN ServerNet (кеш в Тегеране)', 'PoP в Тегеране и Франкфурте', 'Интеллектуальное кеширование внутри страны', 'Насколько сложно настроить CDN?', 'Можно ли позже перейти на более высокий план?'],
            'az' => ['Məzmununuz,', 'millisaniyələr ərzində hər yerdə.', 'ServerNet CDN ilə (Tehran keşi)', 'Tehran və Frankfurt PoP-ları', 'Ölkədaxili ağıllı keşləmə', 'CDN quraşdırılması nə qədər iş tələb edir?', 'Planı sonradan yüksəldə bilərəm?'],
            'fr' => ['Votre contenu,', 'partout en quelques millisecondes.', 'Avec le CDN ServerNet (cache de Téhéran)', 'PoP à Téhéran et Francfort', 'Cache intelligent dans le pays', 'Quel travail demande la configuration du CDN ?', 'Puis-je passer à une offre supérieure plus tard ?'],
            'ar' => ['محتواك،', 'في كل مكان خلال أجزاء من الثانية.', 'مع شبكة ServerNet CDN (ذاكرة طهران المؤقتة)', 'نقطتا حضور في طهران وفرانكفورت', 'تخزين مؤقت ذكي داخل البلد', 'ما مقدار العمل المطلوب لإعداد شبكة CDN؟', 'هل يمكنني ترقية الخطة لاحقًا؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/cloud-cdn/'.$locale)->assertOk();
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
            foreach (['Your content,', 'With ServerNet CDN (Tehran cache)', 'Smart In-Country Caching', 'How much work is CDN setup?', 'Can I upgrade my plan later?'] as $fallback) {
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
