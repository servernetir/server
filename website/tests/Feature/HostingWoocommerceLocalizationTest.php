<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HostingWoocommerceLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-woocommerce.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-woocommerce/'.$locale, function () {
                    $product = config('hosting.products.woocommerce');
                    $featurePool = config('hosting.feature_pool');
                    $faqPool = config('hosting.faq_pool');

                    $features = array_values(array_map(
                        fn ($feature): array => is_array($feature) ? $feature : $featurePool[$feature],
                        $product['features']
                    ));
                    $faqs = array_values(array_map(
                        fn ($faq): array => is_array($faq) ? $faq : $faqPool[$faq],
                        $product['faqs']
                    ));

                    return view('pages.hosting', [
                        'category' => 'hosting',
                        'slug' => 'woocommerce',
                        'product' => $product,
                        'features' => $features,
                        'faqs' => $faqs,
                        'related' => [],
                        'tlds' => [],
                        'cloudStoreHref' => null,
                        'planHrefs' => [],
                        'liveStock' => null,
                        'orderable' => [],
                    ]);
                })->name($name);
        }
    }

    public function test_every_woocommerce_locale_map_has_native_seven_language_parity(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('hosting.products.woocommerce'), 'woocommerce', $maps);

        $this->assertCount(23, $maps, 'Keep every locale map in the WooCommerce product inside this audit.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame(gettype($map['en']), gettype($map[$locale]), $path.'/'.$locale.' type differs.');

                if (is_array($map['en'])) {
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $path.'/'.$locale.' shape differs.');
                    foreach ($map[$locale] as $leaf => $value) {
                        $this->assertIsString($value, $path.'/'.$locale.'/'.$leaf.' must remain a string.');
                        $this->assertNotSame('', trim($value), $path.'/'.$locale.'/'.$leaf.' is empty.');
                    }
                } else {
                    $this->assertIsString($map[$locale], $path.'/'.$locale.' must remain a string.');
                    $this->assertNotSame('', trim($map[$locale]), $path.'/'.$locale.' is empty.');
                }
            }

            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($map['en'], $map[$locale], $path.'/'.$locale.' copies English.');
                $this->assertSame($this->urls($map['en']), $this->urls($map[$locale]), $path.'/'.$locale.' changes a URL.');
                $this->assertSame($this->placeholders($map['en']), $this->placeholders($map[$locale]), $path.'/'.$locale.' changes a placeholder.');
                $this->assertSame($this->htmlTags($map['en']), $this->htmlTags($map[$locale]), $path.'/'.$locale.' changes HTML structure.');
            }
        }
    }

    public function test_woocommerce_plan_identity_and_commercial_values_are_unchanged(): void
    {
        $plans = config('hosting.products.woocommerce.plans');
        $identity = array_map(fn (array $plan): array => [
            'name' => $plan['name'],
            'pid' => $plan['pid'],
            'irt' => $plan['irt'],
            'eur' => $plan['eur'],
        ], $plans);

        $this->assertSame([
            ['name' => 'Store-10', 'pid' => 25, 'irt' => 890000, 'eur' => 8.90],
            ['name' => 'Store-25', 'pid' => 26, 'irt' => 1390000, 'eur' => 13.90],
            ['name' => 'Store-50', 'pid' => 27, 'irt' => 1990000, 'eur' => 19.90],
            ['name' => 'Store-100', 'pid' => 28, 'irt' => 2990000, 'eur' => 29.90],
            ['name' => 'Store-250', 'pid' => 66, 'irt' => 4990000, 'eur' => 49.90],
        ], $identity);
    }

    public function test_real_woocommerce_page_uses_the_shared_template_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Хостинг WooCommerce', 'никогда не замедляется.', 'Ваш магазин выдержит любой пик кампании', 'Хостинг WordPress без объектного кэша', 'Неограниченное число товаров', 'Масштабирование для кампаний', 'Сколько товаров может быть в моем магазине?'],
            'az' => ['WooCommerce hostinqi', 'Heç vaxt yavaşlamayan', 'Mağazanız hər kampaniya pikində dayanıqlı qalır', 'Obyekt keşi olmayan WordPress hostinqi', 'Limitsiz sayda məhsul', 'Kampaniyalara hazır miqyaslama', 'Mağazamda neçə məhsul ola bilər?'],
            'fr' => ['Hébergement WooCommerce', 'ne ralentit jamais.', 'Votre boutique résiste à chaque pic de campagne', 'Hébergement WordPress sans cache objet', 'Nombre de produits illimité', 'Mise à l’échelle prête pour les campagnes', 'Combien de produits ma boutique peut-elle contenir ?'],
            'ar' => ['استضافة WooCommerce', 'لا يتباطأ أبدًا.', 'متجرك يصمد أمام كل ذروة في الحملات', 'استضافة WordPress من دون تخزين مؤقت للكائنات', 'عدد غير محدود من المنتجات', 'توسع جاهز للحملات', 'كم منتجًا يمكن أن يضم متجري؟'],
        ];
        $englishFallback = [
            'never slows down.',
            'Your store survives every campaign peak',
            'WP host without object cache',
            'Unlimited products',
            'Campaign-Ready Scaling',
            'How many products can my store have?',
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-woocommerce/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertSame(5, substr_count($html, '<article class="plan '));
            $this->assertSame(6, substr_count($html, '<div class="witem reveal"'));
            $this->assertSame(5, substr_count($html, '<details class="faq">'));
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, $decoded, $locale.' did not render '.$copy);
            }
            foreach ($englishFallback as $copy) {
                $this->assertStringNotContainsString($copy, $decoded, $locale.' rendered English fallback '.$copy);
            }
        }
    }

    private function collectLocaleMaps(array $node, string $path, array &$maps): void
    {
        if (array_key_exists('fa', $node) || array_key_exists('en', $node) || array_key_exists('tr', $node)) {
            $maps[$path] = $node;
        }

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $this->collectLocaleMaps($value, $path.'/'.$key, $maps);
            }
        }
    }

    private function strings(mixed $value): array
    {
        if (is_string($value)) {
            return [$value];
        }

        $strings = [];
        foreach ((array) $value as $leaf) {
            array_push($strings, ...$this->strings($leaf));
        }

        return $strings;
    }

    private function urls(mixed $value): array
    {
        preg_match_all('~(?:https?://)?(?:[a-z0-9-]+\.)+[a-z]{2,}(?:/[a-z0-9_./-]*)?~iu', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }

    private function placeholders(mixed $value): array
    {
        preg_match_all('/(?::[a-z_][a-z0-9_]*|\{\{[^}]+\}\})/iu', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }

    private function htmlTags(mixed $value): array
    {
        preg_match_all('/<\/?[a-z][^>]*>/iu', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }
}
