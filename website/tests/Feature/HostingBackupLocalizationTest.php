<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Guards the complete config-driven backup product and its shared storefront render. */
class HostingBackupLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-backup.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-backup/'.$locale, function () {
                    $product = config('hosting.products.backup');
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
                        'slug' => 'backup',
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

    public function test_every_backup_locale_map_has_native_seven_language_parity(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('hosting.products.backup'), 'backup', $maps);

        $this->assertCount(22, $maps, 'Keep every locale map in the backup-hosting product inside this audit.');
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
            $copy = implode("\n", $this->strings(config('hosting.products.backup.'.$locale)));
            $copy .= "\n".implode("\n", $this->strings(config('hosting.products.backup.signature.'.$locale)));
            foreach (config('hosting.products.backup.features') as $feature) {
                if (is_array($feature)) {
                    $copy .= "\n".implode("\n", $this->strings($feature[$locale]));
                }
            }
            foreach (config('hosting.products.backup.faqs') as $faq) {
                if (is_array($faq)) {
                    $copy .= "\n".implode("\n", $this->strings($faq[$locale]));
                }
            }

            foreach (['FTP', 'SFTP', 'rsync', 'WebDAV', 'Borg', 'Restic', 'Tier III+', 'RAID'] as $literal) {
                $this->assertStringContainsString($literal, $copy, $locale.' lost the technical literal '.$literal);
            }
        }
    }

    public function test_backup_plan_identity_and_commercial_values_are_unchanged(): void
    {
        $identity = array_map(fn (array $plan): array => [
            'name' => $plan['name'],
            'pid' => $plan['pid'],
            'irt' => $plan['irt'],
            'eur' => $plan['eur'],
        ], config('hosting.products.backup.plans'));

        $this->assertSame([
            ['name' => 'BK-100', 'pid' => 41, 'irt' => 190000, 'eur' => 1.90],
            ['name' => 'BK-500', 'pid' => 42, 'irt' => 390000, 'eur' => 3.90],
            ['name' => 'BK-1T', 'pid' => 43, 'irt' => 690000, 'eur' => 6.90],
            ['name' => 'BK-5T', 'pid' => 44, 'irt' => 2490000, 'eur' => 24.90],
            ['name' => 'BK-10T', 'pid' => 69, 'irt' => 4490000, 'eur' => 44.90],
        ], $identity);
    }

    public function test_real_backup_page_uses_the_shared_template_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Цифровая страховка', 'для ваших данных.', 'Настройте один раз и спите спокойно', 'Сквозное шифрование', 'Географически разнесённое хранение', 'Что можно резервировать?'],
            'az' => ['Rəqəmsal sığorta', 'məlumatlarınız üçün.', 'Bir dəfə quraşdırın və həmişə rahat olun', 'Ucdan-uca şifrələmə', 'Coğrafi cəhətdən ayrılmış saxlama', 'Nələrin yedəyini çıxara bilərəm?'],
            'fr' => ['Une assurance numérique', 'pour vos données.', 'Configurez une fois et dormez tranquille', 'Chiffrement de bout en bout', 'Stockage géographiquement séparé', 'Que puis-je sauvegarder ?'],
            'ar' => ['بوليصة تأمين رقمية', 'لبياناتك.', 'اضبطه مرة واحدة واطمئن دائمًا', 'تشفير من طرف إلى طرف', 'تخزين منفصل جغرافيًا', 'ما الذي يمكنني نسخه احتياطيًا؟'],
        ];
        $englishFallback = [
            'A digital insurance policy',
            'for your data.',
            'Set it once, sleep easy forever',
            'End-to-End Encryption',
            'Geo-Separated Storage',
            'Scheduled Auto-Backups',
            'What can I back up?',
            'Where is my data kept and how safe is it?',
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-backup/'.$locale)->assertOk();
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
