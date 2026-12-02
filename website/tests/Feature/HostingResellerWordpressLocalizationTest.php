<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Guards the complete config-driven WordPress-reseller product and shared storefront render. */
class HostingResellerWordpressLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-reseller-wordpress.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-reseller-wordpress/'.$locale, function () {
                    $product = config('hosting.products.reseller-wordpress');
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
                        'slug' => 'reseller-wordpress',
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

    public function test_every_wordpress_reseller_locale_map_has_native_seven_language_parity(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('hosting.products.reseller-wordpress'), 'reseller-wordpress', $maps);

        $this->assertCount(21, $maps, 'Keep every locale map in the WordPress-reseller product inside this audit.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame($this->shape($map['en']), $this->shape($map[$locale]), $path.'/'.$locale.' shape differs.');
                $this->assertNonEmptyStrings($map[$locale], $path.'/'.$locale);
            }

            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($map['en'], $map[$locale], $path.'/'.$locale.' copies English.');
                $this->assertSame($this->urls($map['en']), $this->urls($map[$locale]), $path.'/'.$locale.' changes a URL.');
                $this->assertSame($this->placeholders($map['en']), $this->placeholders($map[$locale]), $path.'/'.$locale.' changes a placeholder.');
                $this->assertSame($this->htmlTags($map['en']), $this->htmlTags($map[$locale]), $path.'/'.$locale.' changes HTML structure.');
                $this->assertSame($this->numbers($map['en']), $this->numbers($map[$locale]), $path.'/'.$locale.' changes a numeric contract.');
            }
        }

        foreach (self::NEW_LOCALES as $locale) {
            $copy = implode("\n", $this->strings(config('hosting.products.reseller-wordpress.'.$locale)));
            $copy .= "\n".implode("\n", $this->strings(config('hosting.products.reseller-wordpress.signature.'.$locale)));
            foreach (config('hosting.products.reseller-wordpress.plans') as $plan) {
                foreach ($plan['specs'] as $spec) {
                    if (is_array($spec)) {
                        $copy .= "\n".$spec[$locale];
                    }
                }
            }
            foreach (config('hosting.products.reseller-wordpress.features') as $feature) {
                if (is_array($feature)) {
                    $copy .= "\n".implode("\n", $this->strings($feature[$locale]));
                }
            }
            foreach (config('hosting.products.reseller-wordpress.faqs') as $faq) {
                if (is_array($faq)) {
                    $copy .= "\n".implode("\n", $this->strings($faq[$locale]));
                }
            }

            foreach (['WordPress', 'NVMe', 'LiteSpeed', 'WHM', 'White-Label', 'ServerNet', 'DNS', 'RWP-50', 'IP', 'NS'] as $literal) {
                $this->assertStringContainsString($literal, $copy, $locale.' lost the technical literal '.$literal);
            }
        }

        $this->assertSame(
            ['LiteSpeed + NVMe', 'White-Label', 'White-Label Billing', 'Private Nameservers', 'WHM / cPanel'],
            config('hosting.products.reseller-wordpress.chips')
        );
    }

    public function test_wordpress_reseller_commercial_values_are_unchanged(): void
    {
        $signature = config('hosting.products.reseller-wordpress.signature');
        $this->assertSame([
            'cost_irt' => 36000,
            'cost_eur' => 0.36,
            'def_price_irt' => 350000,
            'def_price_eur' => 7,
            'max' => 100,
            'def_accounts' => 30,
        ], array_intersect_key($signature, array_flip(['cost_irt', 'cost_eur', 'def_price_irt', 'def_price_eur', 'max', 'def_accounts'])));

        $identity = array_map(fn (array $plan): array => [
            'name' => $plan['name'],
            'pid' => $plan['pid'],
            'irt' => $plan['irt'],
            'eur' => $plan['eur'],
        ], config('hosting.products.reseller-wordpress.plans'));

        $this->assertSame([
            ['name' => 'RWP-25', 'pid' => 57, 'irt' => 1190000, 'eur' => 11.90],
            ['name' => 'RWP-50', 'pid' => 58, 'irt' => 1790000, 'eur' => 17.90],
            ['name' => 'RWP-100', 'pid' => 59, 'irt' => 2690000, 'eur' => 26.90],
            ['name' => 'RWP-250', 'pid' => 111, 'irt' => 3990000, 'eur' => 39.90],
        ], $identity);
    }

    public function test_real_wordpress_reseller_page_uses_shared_template_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Реселлинг WordPress', 'под своим брендом.', 'Рассчитайте ежемесячную прибыль прямо сейчас', 'Биллинг White-Label включён', 'Увидят ли мои клиенты название ServerNet?', 'Как назначить цену, чтобы получать прибыль?'],
            'az' => ['WordPress resellerliyi', 'öz brendinizlə satın.', 'Aylıq mənfəətinizi elə indi hesablayın', 'White-Label hesablaşma daxildir', 'Müştərilərim ServerNet adını görəcəkmi?', 'Mənfəət əldə etmək üçün qiyməti necə müəyyənləşdirim?'],
            'fr' => ['Revendeur WordPress', 'sous votre propre marque.', 'Calculez dès maintenant votre bénéfice mensuel', 'Facturation White-Label incluse', 'Mes clients verront-ils le nom ServerNet ?', 'Comment fixer mes prix pour être rentable ?'],
            'ar' => ['استضافة WordPress للموزعين', 'بعلامتك التجارية.', 'احسب ربحك الشهري الآن', 'فوترة White-Label مشمولة', 'هل سيرى عملائي اسم ServerNet؟', 'كيف أحدد السعر لتحقيق الربح؟'],
        ];
        $englishFallback = [
            'WordPress Reseller',
            'Your own hosting business',
            'Sell WordPress hosting',
            'under your own brand.',
            'Calculate your monthly profit right now',
            'White-Label Billing, Included',
            'Will my clients ever see ServerNet',
            'How should I price to make a profit?',
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-reseller-wordpress/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertSame(4, substr_count($html, '<article class="plan '));
            $this->assertSame(6, substr_count($html, '<div class="witem reveal"'));
            $this->assertSame(5, substr_count($html, '<details class="faq">'));
            $this->assertStringContainsString('id="reseller-calc"', $html);
            $this->assertStringContainsString('data-cost="0.36"', $html);
            $this->assertStringContainsString('data-fa="0"', $html);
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

    private function shape(mixed $value): mixed
    {
        if (! is_array($value)) {
            return gettype($value);
        }

        return array_map(fn (mixed $leaf): mixed => $this->shape($leaf), $value);
    }

    private function assertNonEmptyStrings(mixed $value, string $path): void
    {
        if (! is_array($value)) {
            $this->assertIsString($value, $path.' must remain a string.');
            $this->assertNotSame('', trim($value), $path.' is empty.');

            return;
        }

        foreach ($value as $key => $leaf) {
            $this->assertNonEmptyStrings($leaf, $path.'/'.$key);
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

    private function numbers(mixed $value): array
    {
        preg_match_all('/\d+(?:[.,]\d+)?/u', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }
}
