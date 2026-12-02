<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HostingDownloadLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-download.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-download/'.$locale, function () {
                    $product = config('hosting.products.download');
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
                        'slug' => 'download',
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

    public function test_every_download_locale_map_has_native_seven_language_parity(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('hosting.products.download'), 'download', $maps);

        $this->assertCount(24, $maps, 'Keep every locale map in the download-hosting product inside this audit.');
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

    public function test_download_plan_identity_and_commercial_values_are_unchanged(): void
    {
        $plans = config('hosting.products.download.plans');
        $identity = array_map(fn (array $plan): array => [
            'name' => $plan['name'],
            'pid' => $plan['pid'],
            'irt' => $plan['irt'],
            'eur' => $plan['eur'],
        ], $plans);

        $this->assertSame([
            ['name' => 'DL-25', 'pid' => 33, 'irt' => 290000, 'eur' => 2.90],
            ['name' => 'DL-75', 'pid' => 34, 'irt' => 490000, 'eur' => 4.90],
            ['name' => 'DL-150', 'pid' => 35, 'irt' => 790000, 'eur' => 7.90],
            ['name' => 'DL-500', 'pid' => 36, 'irt' => 1490000, 'eur' => 14.90],
            ['name' => 'DL-1T', 'pid' => 68, 'irt' => 2490000, 'eur' => 24.90],
        ], $identity);
    }

    public function test_real_download_page_uses_the_shared_template_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Хостинг для загрузок', 'на порту 10 Гбит/с.', 'Пропускная способность, которую замечают пользователи', 'Обычный виртуальный хостинг', 'Подключение собственного домена', 'Непревзойдённая скорость загрузки', 'Трафик действительно безлимитный?'],
            'az' => ['Yükləmə hostinqi', '10 Gbit portda yerləşdirin.', 'İstifadəçilərinizin həqiqətən hiss etdiyi bant genişliyi', 'Adi paylaşılan hostinq', 'Fərdi domen dəstəyi', 'Rəqibsiz yükləmə sürəti', 'Trafik həqiqətən limitsizdir?'],
            'fr' => ['Hébergement de téléchargement', 'sur un port 10 Gbit/s.', 'Une bande passante que vos utilisateurs ressentent', 'Hébergement mutualisé classique', 'Prise en charge d’un domaine personnalisé', 'Une vitesse de téléchargement inégalée', 'Le trafic est-il vraiment illimité ?'],
            'ar' => ['استضافة التنزيلات', 'عبر منفذ بسرعة 10 جيجابت/ث.', 'سعة اتصال يلمسها مستخدموك فعليًا', 'استضافة مشتركة تقليدية', 'دعم النطاق المخصص', 'سرعة تنزيل لا تضاهى', 'هل نقل البيانات غير محدود فعلًا؟'],
        ];
        $englishFallback = [
            'Download Hosting',
            'on a 10-Gbit port.',
            'Bandwidth your users actually feel',
            'Typical shared host',
            'Custom domain support',
            'Unmatched Download Speed',
            'Is traffic really unmetered?',
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-download/'.$locale)->assertOk();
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
