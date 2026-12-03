<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ServicesPremiumSupportLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.services-premium-support.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/services-premium-support/'.$locale, fn () => app(CatalogController::class)->show('services', 'premium-support'))
                    ->name($name);
            }
        }
    }

    public function test_every_premium_support_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.services.premium-support'), 'premium-support', $maps);

        $this->assertCount(22, $maps, 'Audit the hero, comparison, all plan specs, three features and two FAQs.');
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

    public function test_shared_features_and_faqs_used_by_premium_support_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.services.premium-support.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.services.premium-support.faqs'), 'is_string'));
        $this->assertSame(['support', 'uptime'], $featureKeys);
        $this->assertSame(['activation', 'refund'], $faqKeys);
        $this->assertCount(5, config('catalog.services.premium-support.features'));
        $this->assertCount(4, config('catalog.services.premium-support.faqs'));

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

    public function test_plan_identity_prices_sla_metrics_and_contract_are_unchanged(): void
    {
        $product = config('catalog.services.premium-support');
        $plans = $product['plans'];

        $this->assertSame(['Care', 'Pro', 'Enterprise'], array_column($plans, 'name'));
        $this->assertSame([213, 214, 215], array_column($plans, 'pid'));
        $this->assertSame([990000, 2490000, 5900000], array_column($plans, 'irt'));
        $this->assertSame([9.9, 24.9, 59.0], array_column($plans, 'eur'));
        $this->assertTrue($plans[1]['popular']);
        $this->assertSame(['Direct Phone Line', 'Named Engineer', '5-min SLA', '24/7/365', 'Monthly Reports'], $product['chips']);
        $this->assertSame('bars', $product['signature']['type']);
        $this->assertSame([
            ['val' => '5 min', 'w' => '100%', 'hl' => true],
            ['val' => '~4 h', 'w' => '12%', 'hl' => false],
            ['val' => '~24 h', 'w' => '4%', 'hl' => false],
        ], array_map(static fn (array $item): array => [
            'val' => $item['val'],
            'w' => $item['w'],
            'hl' => $item['hl'] ?? false,
        ], $product['signature']['items']));
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Под синим зонтом', 'вы никогда не останетесь одни.', 'Ответ на тикет < 30 минут', 'Инженер, который вас знает', 'Чем это отличается от обычной поддержки?'],
            'az' => ['Mavi çətirin altında', 'heç vaxt tək deyilsiniz.', 'Ticketə cavab < 30 dəqiqə', 'Sizi tanıyan mühəndis', 'Bu, adi dəstəkdən nə ilə fərqlənir?'],
            'fr' => ['Sous le parapluie bleu,', 'vous n’êtes jamais seul.', 'Réponse au ticket < 30 min', 'Un ingénieur qui vous connaît', 'Quelle différence avec le support standard ?'],
            'ar' => ['تحت المظلة الزرقاء،', 'لن تكون وحدك أبدًا.', 'الرد على التذكرة خلال أقل من 30 دقيقة', 'مهندس يعرفك', 'ما الفرق بينه وبين الدعم العادي؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/services-premium-support/'.$locale)->assertOk();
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
            foreach (['Under the blue umbrella,', 'Ticket response < 30 min', 'An Engineer Who Knows You', 'How is this different from normal support?'] as $fallback) {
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
