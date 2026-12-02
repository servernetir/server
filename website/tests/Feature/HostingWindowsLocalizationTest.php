<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Guards the complete config-driven Windows-hosting product and its shared storefront render. */
class HostingWindowsLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-windows.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-windows/'.$locale, function () {
                    $product = config('hosting.products.windows');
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
                        'slug' => 'windows',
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

    public function test_every_windows_locale_map_has_native_seven_language_parity(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('hosting.products.windows'), 'windows', $maps);

        $this->assertCount(20, $maps, 'Keep every locale map in the Windows-hosting product inside this audit.');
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
            $copy = implode("\n", $this->strings(config('hosting.products.windows.'.$locale)));
            $copy .= "\n".implode("\n", $this->strings(config('hosting.products.windows.signature.'.$locale)));
            foreach (config('hosting.products.windows.features') as $feature) {
                if (is_array($feature)) {
                    $copy .= "\n".implode("\n", $this->strings($feature[$locale]));
                }
            }
            foreach (config('hosting.products.windows.faqs') as $faq) {
                if (is_array($faq)) {
                    $copy .= "\n".implode("\n", $this->strings($faq[$locale]));
                }
            }

            foreach (['Windows', '.NET', 'ASP.NET Core', 'MS SQL Server', 'Plesk Obsidian', 'IIS 10', 'WebSocket', 'Self-Contained', 'MSSQL', 'Management Studio', 'SSL'] as $literal) {
                $this->assertStringContainsString($literal, $copy, $locale.' lost the technical literal '.$literal);
            }
        }

        $this->assertSame([
            ['c', '# Publish ASP.NET Core to ServerNet'],
            ['p', 'PS> dotnet publish -c Release -o ./publish'],
            ['ok', 'Build succeeded.  0 Warning(s)  0 Error(s)'],
            ['p', 'PS> Compress-Archive ./publish site.zip'],
            ['w', 'PS> curl.exe -T site.zip https://win.servernet.cloud/deploy'],
            ['ok', '✔ Site live on IIS 10 → https://app.example.ir'],
        ], config('hosting.products.windows.signature.lines'));
    }

    public function test_windows_plan_identity_and_commercial_values_are_unchanged(): void
    {
        $identity = array_map(fn (array $plan): array => [
            'name' => $plan['name'],
            'pid' => $plan['pid'],
            'irt' => $plan['irt'],
            'eur' => $plan['eur'],
        ], config('hosting.products.windows.plans'));

        $this->assertSame([
            ['name' => 'WIN-5', 'pid' => 49, 'irt' => 390000, 'eur' => 3.90],
            ['name' => 'WIN-10', 'pid' => 50, 'irt' => 590000, 'eur' => 5.90],
            ['name' => 'WIN-20', 'pid' => 51, 'irt' => 790000, 'eur' => 7.90],
            ['name' => 'WIN-50', 'pid' => 52, 'irt' => 1390000, 'eur' => 13.90],
            ['name' => 'WIN-100', 'pid' => 64, 'irt' => 2290000, 'eur' => 22.90],
        ], $identity);
    }

    public function test_real_windows_page_uses_the_shared_template_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Windows-хостинг', 'для мира .NET.', 'Из Visual Studio в рабочую среду за несколько минут', 'Панель Plesk Obsidian', 'Какие версии .NET поддерживаются?', 'Нужно ли доплачивать за MSSQL?'],
            'az' => ['Windows hostinqi', '.NET dünyası üçün.', 'Visual Studio-dan işlək sayta bir neçə dəqiqəyə', 'Plesk Obsidian paneli', 'Hansı .NET versiyaları dəstəklənir?', 'MSSQL üçün əlavə ödəniş varmı?'],
            'fr' => ['Hébergement Windows', 'pour l’univers .NET.', 'De Visual Studio à la mise en ligne en quelques minutes', 'Panneau Plesk Obsidian', 'Quelles versions de .NET sont prises en charge ?', 'MSSQL entraîne-t-il un coût supplémentaire ?'],
            'ar' => ['استضافة Windows', 'لعالم .NET.', 'من Visual Studio إلى التشغيل خلال دقائق', 'لوحة Plesk Obsidian', 'ما إصدارات .NET المدعومة؟', 'هل توجد تكلفة إضافية لـMSSQL؟'],
        ];
        $englishFallback = [
            'Windows Hosting for the .NET world.',
            'Professional ASP.NET Core and MS SQL Server hosting',
            'From Visual Studio to live, in minutes',
            'Deploying ASP.NET Core on IIS 10 — easier than you think',
            'Plesk Obsidian Panel',
            'Which .NET versions are supported?',
            'Does MSSQL cost extra?',
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-windows/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertSame(5, substr_count($html, '<article class="plan '));
            $this->assertSame(6, substr_count($html, '<div class="witem reveal"'));
            $this->assertSame(5, substr_count($html, '<details class="faq">'));
            $this->assertSame(6, substr_count($html, '<div class="ln '));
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
