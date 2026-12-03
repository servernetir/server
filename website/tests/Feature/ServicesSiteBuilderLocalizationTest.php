<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ServicesSiteBuilderLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.services-site-builder.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/services-site-builder/'.$locale, fn () => app(CatalogController::class)->show('services', 'site-builder'))
                    ->name($name);
            }
        }
    }

    public function test_every_site_builder_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.services.site-builder'), 'site-builder', $maps);

        $this->assertCount(15, $maps, 'Audit the hero, all 12 plan specifications, feature and FAQ.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame(is_array($map['en']), is_array($map[$locale]), $path.'/'.$locale.' type differs.');
                if (is_array($map['en'])) {
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $path.'/'.$locale.' shape differs.');
                }
                $this->assertNotSame('', trim($this->text($map[$locale])), $path.'/'.$locale.' is empty.');
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($this->text($map['en']), $this->text($map[$locale]), $path.'/'.$locale.' copies English.');
            }
        }
    }

    public function test_shared_features_and_faqs_used_by_site_builder_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.services.site-builder.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.services.site-builder.faqs'), 'is_string'));
        $this->assertSame(['instant', 'ssl', 'backup', 'support', 'uptime'], $featureKeys);
        $this->assertSame(['activation', 'upgrade', 'refund'], $faqKeys);
        $this->assertCount(6, config('catalog.services.site-builder.features'));
        $this->assertCount(4, config('catalog.services.site-builder.faqs'));

        foreach (['feature_pool' => $featureKeys, 'faq_pool' => $faqKeys] as $pool => $keys) {
            foreach ($keys as $key) {
                $map = config('hosting.'.$pool.'.'.$key);
                foreach (self::ALL_LOCALES as $locale) {
                    $this->assertArrayHasKey($locale, $map, $pool.'/'.$key.'/'.$locale.' must not fall back.');
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $pool.'/'.$key.'/'.$locale.' shape differs.');
                    $this->assertNotSame('', trim($this->text($map[$locale])), $pool.'/'.$key.'/'.$locale.' is empty.');
                }
                foreach (self::NEW_LOCALES as $locale) {
                    $this->assertNotSame($map['en'], $map[$locale], $pool.'/'.$key.'/'.$locale.' copies English.');
                }
            }
        }
    }

    public function test_plan_identity_prices_and_builder_contract_are_unchanged(): void
    {
        $product = config('catalog.services.site-builder');
        $plans = $product['plans'];

        $this->assertSame(['Personal', 'Business', 'Shop'], array_column($plans, 'name'));
        $this->assertSame([210, 211, 212], array_column($plans, 'pid'));
        $this->assertSame([290000, 590000, 990000], array_column($plans, 'irt'));
        $this->assertSame([2.9, 5.9, 9.9], array_column($plans, 'eur'));
        $this->assertTrue($plans[1]['popular']);
        $this->assertSame(['AI Builder', 'Drag & Drop', '100+ RTL Templates', 'SEO-Ready', 'Free SSL + Hosting'], $product['chips']);
        $this->assertSame(['type' => 'ai-builder'], $product['signature']);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Профессиональный сайт,', 'без единой строки кода.', 'Личные шаблоны и шаблоны резюме', 'Визуальный редактор в реальном времени', 'Смогу ли я позже перейти на WordPress?'],
            'az' => ['Peşəkar sayt,', 'bir sətir kod yazmadan.', 'Şəxsi və CV şablonları', 'Canlı vizual redaktor', 'Sonradan WordPress-ə keçə bilərəm?'],
            'fr' => ['Un site professionnel,', 'sans une seule ligne de code.', 'Modèles personnels et de CV', 'Éditeur visuel en direct', 'Puis-je migrer vers WordPress plus tard ?'],
            'ar' => ['موقع احترافي،', 'من دون كتابة سطر برمجي واحد.', 'قوالب شخصية وللسيرة الذاتية', 'محرر مرئي مباشر', 'هل يمكنني الانتقال إلى WordPress لاحقًا؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/services-site-builder/'.$locale)->assertOk();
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
            foreach (['A professional website,', 'Personal & resume templates', 'Live Visual Editor', 'Can I migrate to WordPress later?'] as $fallback) {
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

    private function text(mixed $value): string
    {
        return is_array($value) ? implode("\n", array_map(fn ($part) => $this->text($part), $value)) : (string) $value;
    }
}
