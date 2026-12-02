<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HostingWordpressLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-wordpress.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-wordpress/'.$locale, function () {
                    $product = config('hosting.products.wordpress');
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
                        'slug' => 'wordpress',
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

    public function test_every_wordpress_locale_map_has_native_seven_language_parity(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('hosting.products.wordpress'), 'wordpress', $maps);

        $this->assertCount(26, $maps, 'Keep every locale map in the WordPress product inside this audit.');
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

    public function test_wordpress_plan_identity_and_commercial_values_are_unchanged(): void
    {
        $plans = config('hosting.products.wordpress.plans');
        $identity = array_map(fn (array $plan): array => [
            'name' => $plan['name'],
            'pid' => $plan['pid'],
            'irt' => $plan['irt'],
            'eur' => $plan['eur'],
        ], $plans);

        $this->assertSame([
            ['name' => 'WP-5', 'pid' => 20, 'irt' => 250000, 'eur' => 2.49],
            ['name' => 'WP-10', 'pid' => 21, 'irt' => 350000, 'eur' => 3.49],
            ['name' => 'WP-25', 'pid' => 22, 'irt' => 690000, 'eur' => 6.90],
            ['name' => 'WP-50', 'pid' => 23, 'irt' => 1190000, 'eur' => 11.90],
            ['name' => 'WP-100', 'pid' => 24, 'irt' => 1990000, 'eur' => 19.90],
            ['name' => 'WP-200', 'pid' => 65, 'irt' => 2990000, 'eur' => 29.90],
        ], $identity);
    }

    public function test_real_wordpress_page_uses_the_shared_template_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Хостинг WordPress', 'быстрее, чем когда-либо.', 'Измеренная скорость, а не обещание', 'Страница из кэша (HIT)', '3 сайта на WordPress', 'Защита специально для WordPress', 'Чем этот хостинг отличается от обычного?'],
            'az' => ['WordPress hostinqi', 'həmişəkindən daha sürətli.', 'İddia deyil, ölçdüyümüz sürət', 'Keşlənmiş səhifə (HIT)', '3 WordPress saytı', 'WordPress üçün xüsusi təhlükəsizlik', 'Bu xidmət adi hostinqdən nə ilə fərqlənir?'],
            'fr' => ['Hébergement WordPress', 'plus rapide que jamais.', 'Une vitesse mesurée, pas revendiquée', 'Page mise en cache (HIT)', '3 sites WordPress', 'Sécurité conçue pour WordPress', 'Quelle est la différence avec un hébergement classique ?'],
            'ar' => ['استضافة ووردبريس', 'أسرع من أي وقت مضى.', 'سرعة قسناها وليست مجرد ادعاء', 'صفحة مخزنة مؤقتًا (HIT)', '3 مواقع ووردبريس', 'حماية مخصصة لووردبريس', 'ما الفرق بين هذه الخدمة والاستضافة العادية؟'],
        ];
        $englishFallback = [
            'faster than ever.',
            'Speed we measured, not claimed',
            'Cached page (HIT)',
            '3 WordPress sites',
            'WordPress-Specific Security',
            'How is this different from regular hosting?',
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-wordpress/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertSame(6, substr_count($html, '<article class="plan '));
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
