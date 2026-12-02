<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Guards the complete config-driven Linux-hosting product and its shared storefront render. */
class HostingLinuxLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-linux.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-linux/'.$locale, function () {
                    $product = config('hosting.products.linux');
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
                        'slug' => 'linux',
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

    public function test_every_linux_locale_map_has_native_seven_language_parity(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('hosting.products.linux'), 'linux', $maps);

        $this->assertCount(22, $maps, 'Keep every locale map in the Linux-hosting product inside this audit.');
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
            $copy = implode("\n", $this->strings(config('hosting.products.linux.'.$locale)));
            $copy .= "\n".implode("\n", $this->strings(config('hosting.products.linux.signature.'.$locale)));
            foreach (config('hosting.products.linux.signature.items') as $item) {
                $copy .= "\n".$item[$locale];
            }
            foreach (config('hosting.products.linux.faqs') as $faq) {
                if (is_array($faq)) {
                    $copy .= "\n".implode("\n", $this->strings($faq[$locale]));
                }
            }

            foreach (['PHP', 'MySQL', 'NVMe RAID-10', 'LiteSpeed', 'cPanel', 'DirectAdmin', 'WordPress', 'Joomla', 'Laravel', 'CMS', 'ASP.NET', 'MSSQL'] as $literal) {
                $this->assertStringContainsString($literal, $copy, $locale.' lost the technical literal '.$literal);
            }
        }
    }

    public function test_linux_plan_identity_and_commercial_values_are_unchanged(): void
    {
        $identity = array_map(fn (array $plan): array => [
            'name' => $plan['name'],
            'pid' => $plan['pid'],
            'irt' => $plan['irt'],
            'eur' => $plan['eur'],
        ], config('hosting.products.linux.plans'));

        $this->assertSame([
            ['name' => 'LX-2', 'pid' => 45, 'irt' => 149000, 'eur' => 1.99],
            ['name' => 'LX-5', 'pid' => 46, 'irt' => 249000, 'eur' => 2.49],
            ['name' => 'LX-10', 'pid' => 47, 'irt' => 399000, 'eur' => 3.99],
            ['name' => 'LX-25', 'pid' => 48, 'irt' => 749000, 'eur' => 7.49],
            ['name' => 'LX-50', 'pid' => 63, 'irt' => 1290000, 'eur' => 12.90],
        ], $identity);
    }

    public function test_real_linux_page_uses_the_shared_template_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Linux-хостинг', 'мирового уровня.', 'Всё начинается с диска', 'Обычный хостинг — SATA SSD', 'Какой хостинг выбрать: Linux или Windows?', 'Какую панель управления вы предоставляете?'],
            'az' => ['Linux hostinqi', 'dünya səviyyəsində.', 'Hər şey diskdən başlayır', 'Adi hostinq — SATA SSD', 'Linux, yoxsa Windows hostinqi seçməliyəm?', 'Hansı idarəetmə panelini təqdim edirsiniz?'],
            'fr' => ['Hébergement Linux', 'de classe mondiale.', 'Tout commence par le disque', 'Hébergeur classique — SSD SATA', 'Dois-je choisir un hébergement Linux ou Windows ?', 'Quel panneau de contrôle proposez-vous ?'],
            'ar' => ['استضافة Linux', 'بمعايير عالمية.', 'كل شيء يبدأ من القرص', 'استضافة اعتيادية — SATA SSD', 'هل أختار استضافة Linux أم Windows؟', 'ما لوحة التحكم التي توفرونها؟'],
        ];
        $englishFallback = [
            'Linux Hosting,',
            'world-class.',
            'The disk is where everything starts',
            'Sequential read speed',
            'Typical host — SATA SSD',
            'Legacy host — HDD',
            'Should I choose Linux or Windows hosting?',
            'Which control panel do you provide?',
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-linux/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertSame(5, substr_count($html, '<article class="plan '));
            $this->assertSame(6, substr_count($html, '<div class="witem reveal"'));
            $this->assertSame(5, substr_count($html, '<details class="faq">'));
            $this->assertSame(3, substr_count($html, '<div class="bar-row '));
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
