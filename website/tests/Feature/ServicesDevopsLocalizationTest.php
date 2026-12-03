<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ServicesDevopsLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.services-devops.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/services-devops/'.$locale, fn () => app(CatalogController::class)->show('services', 'devops'))
                    ->name($name);
            }
        }
    }

    public function test_every_devops_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.services.devops'), 'devops', $maps);

        $this->assertCount(19, $maps, 'Audit the hero, signature, all plan specs, three features and two FAQs.');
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

    public function test_shared_features_and_faqs_used_by_devops_are_native(): void
    {
        $featureKeys = array_values(array_filter(config('catalog.services.devops.features'), 'is_string'));
        $faqKeys = array_values(array_filter(config('catalog.services.devops.faqs'), 'is_string'));
        $this->assertSame(['support', 'uptime', 'ddos'], $featureKeys);
        $this->assertSame(['manage', 'refund'], $faqKeys);
        $this->assertCount(6, config('catalog.services.devops.features'));
        $this->assertCount(4, config('catalog.services.devops.faqs'));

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

    public function test_plan_identity_prices_terminal_contract_and_metrics_are_unchanged(): void
    {
        $product = config('catalog.services.devops');
        $plans = $product['plans'];

        $this->assertSame(['Launch', 'Scale', 'Enterprise'], array_column($plans, 'name'));
        $this->assertSame([216, 217, 218], array_column($plans, 'pid'));
        $this->assertSame([4900000, 9900000], array_column($plans, 'irt'));
        $this->assertSame([49.0, 99.0], array_column($plans, 'eur'));
        $this->assertArrayNotHasKey('irt', $plans[2]);
        $this->assertArrayNotHasKey('eur', $plans[2]);
        $this->assertTrue($plans[1]['popular']);
        $this->assertTrue($plans[2]['contact']);
        $this->assertSame(['GitLab / GitHub CI', 'Docker + K8s', 'Terraform IaC', 'Grafana Monitoring', 'Zero-Downtime Deploys'], $product['chips']);
        $this->assertSame('term', $product['signature']['type']);
        $this->assertSame([
            ['p', '$ git push origin main'],
            ['c', '── ServerNet CI/CD pipeline ──'],
            ['w', '▸ tests ............ 214 passed (41s)'],
            ['w', '▸ build image ...... registry.acme.ir/app:v2.4.1'],
            ['w', '▸ deploy canary .... 10% traffic, error rate 0.00%'],
            ['ok', '✔ rolled out to production — zero downtime (2m 12s)'],
        ], $product['signature']['lines']);
    }

    public function test_shared_catalog_template_renders_each_new_language_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Ваша команда DevOps,', 'без найма DevOps.', 'Полная настройка CI/CD', 'Развёртывание без простоя', 'Что происходит с неиспользованными часами?'],
            'az' => ['DevOps işə götürmədən', 'öz DevOps komandanız.', 'Tam CI/CD qurulması', 'Dayanmasız deploy', 'İstifadə olunmayan saatlar nə olur?'],
            'fr' => ['Votre équipe DevOps,', 'sans recruter de DevOps.', 'Mise en place complète du CI/CD', 'Déploiements sans interruption', 'Que deviennent les heures non utilisées ?'],
            'ar' => ['فريق DevOps الخاص بك،', 'من دون توظيف فريق جديد.', 'إعداد CI/CD متكامل', 'نشر بلا انقطاع', 'ماذا يحدث للساعات غير المستخدمة؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/services-devops/'.$locale)->assertOk();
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
            foreach (['Your DevOps team,', 'Full CI/CD setup', 'Zero-Downtime Deployments', 'What happens to unused hours?'] as $fallback) {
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
