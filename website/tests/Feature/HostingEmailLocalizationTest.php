<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Guards the complete config-driven email product and its shared storefront render. */
class HostingEmailLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-email.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-email/'.$locale, function () {
                    $product = config('hosting.products.email');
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
                        'slug' => 'email',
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

    public function test_every_email_locale_map_has_native_seven_language_parity(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('hosting.products.email'), 'email', $maps);

        $this->assertCount(26, $maps, 'Keep every locale map in the email-hosting product inside this audit.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame($this->shape($map['en']), $this->shape($map[$locale]), $path.'/'.$locale.' shape differs.');
                $this->assertNonEmptyStrings($map[$locale], $path.'/'.$locale);
            }

            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($map['en'], $map[$locale], $path.'/'.$locale.' copies English.');
                $this->assertSame($this->urls($map['en']), $this->urls($map[$locale]), $path.'/'.$locale.' changes a URL or email domain.');
                $this->assertSame($this->placeholders($map['en']), $this->placeholders($map[$locale]), $path.'/'.$locale.' changes a placeholder.');
                $this->assertSame($this->htmlTags($map['en']), $this->htmlTags($map[$locale]), $path.'/'.$locale.' changes HTML structure.');
                $this->assertSame($this->numbers($map['en']), $this->numbers($map[$locale]), $path.'/'.$locale.' changes a numeric contract.');
            }
        }

        foreach (self::NEW_LOCALES as $locale) {
            $copy = implode("\n", $this->strings(config('hosting.products.email.'.$locale)));
            $copy .= "\n".implode("\n", $this->strings(config('hosting.products.email.signature.'.$locale)));
            $copy .= "\n".implode("\n", $this->strings(config('hosting.products.email.band.'.$locale)));

            foreach (['DKIM', 'SPF', 'DMARC', 'SMTP', 'API', 'Amazon SES'] as $literal) {
                $this->assertStringContainsString($literal, $copy, $locale.' lost the technical literal '.$literal);
            }
        }
    }

    public function test_email_plan_identity_and_commercial_values_are_unchanged(): void
    {
        $plans = config('hosting.products.email.plans');
        $identity = array_map(fn (array $plan): array => [
            'name' => $plan['name'],
            'pid' => $plan['pid'],
            'irt' => $plan['irt'],
            'eur' => $plan['eur'],
        ], $plans);

        $this->assertSame([
            ['name' => 'Mail-10', 'pid' => 37, 'irt' => 390000, 'eur' => 3.90],
            ['name' => 'Mail-25', 'pid' => 38, 'irt' => 690000, 'eur' => 6.90],
            ['name' => 'Mail-50', 'pid' => 39, 'irt' => 1090000, 'eur' => 10.90],
            ['name' => 'Mail-100', 'pid' => 40, 'irt' => 1790000, 'eur' => 17.90],
        ], $identity);
    }

    public function test_real_email_page_uses_the_shared_template_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Деловая почта,', 'на вашем домене.', 'Подтвердите подлинность почтового домена', 'Входящие вашего клиента', 'Счёт-проформа #1024', 'Инструменты доставки почты', 'Зачем отделять почту от хостинга сайта?'],
            'az' => ['Korporativ e-poçt,', 'öz domeninizdə.', 'E-poçt domeninizi təsdiqləyin', 'Müştərinizin gələnlər qutusu', 'Proforma hesab-faktura #1024', 'E-poçt çatdırılma alətləri', 'E-poçtu sayt hostinqindən niyə ayırım?'],
            'fr' => ['Votre messagerie professionnelle,', 'sur votre propre domaine.', 'Authentifiez votre domaine de messagerie', 'Boîte de réception de votre client', 'Facture pro forma n° 1024', 'Outils de distribution des e-mails', 'Pourquoi séparer la messagerie de l’hébergement de mon site ?'],
            'ar' => ['بريد أعمال،', 'على نطاقك الخاص.', 'وثّق نطاق بريدك الإلكتروني', 'صندوق وارد عميلك', 'فاتورة أولية #1024', 'أدوات تسليم البريد الإلكتروني', 'لماذا أفصل البريد الإلكتروني عن استضافة موقعي؟'],
        ];
        $englishFallback = [
            'Business email,',
            'on your own domain.',
            'Authenticate Your Email Domain',
            'Your customer’s inbox',
            'Proforma invoice #1024',
            'Email Delivery Tools',
            'Why separate email from my website hosting?',
            'Blacklist: Clean',
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-email/'.$locale)->assertOk();
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertSame(4, substr_count($html, '<article class="plan '));
            $this->assertSame(6, substr_count($html, '<div class="witem reveal"'));
            $this->assertSame(5, substr_count($html, '<details class="faq">'));
            $this->assertSame(3, substr_count($html, '<div class="mail-row">'));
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
