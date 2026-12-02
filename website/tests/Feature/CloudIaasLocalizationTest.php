<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CloudIaasLocalizationTest extends TestCase
{
    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.cloud-iaas.'.$locale;
            if (! Route::has($name)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/cloud-iaas/'.$locale, fn () => app(CatalogController::class)->show('cloud', 'iaas'))
                    ->name($name);
            }
        }
    }

    public function test_every_iaas_locale_map_has_the_same_native_shape(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('catalog.cloud.iaas'), 'iaas', $maps);

        $this->assertCount(15, $maps, 'The whole IaaS page, including plan specifications, must be audited.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertNotSame('', trim($this->text($map[$locale])), $path.'/'.$locale.' is empty.');
                if (is_array($map['en'])) {
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $path.'/'.$locale.' shape differs.');
                }
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($this->text($map['en']), $this->text($map[$locale]), $path.'/'.$locale.' copies English.');
            }
        }
    }

    public function test_shared_features_and_faqs_used_by_iaas_are_native(): void
    {
        $featureKeys = config('catalog.cloud.iaas.features');
        $faqKeys = array_values(array_filter(config('catalog.cloud.iaas.faqs'), 'is_string'));
        $this->assertSame(['hourly', 'scale', 'instant', 'net10', 'backup', 'support'], $featureKeys);
        $this->assertSame(['activation', 'os', 'refund'], $faqKeys);

        foreach (['feature_pool' => $featureKeys, 'faq_pool' => $faqKeys] as $pool => $keys) {
            foreach ($keys as $key) {
                $map = config('hosting.'.$pool.'.'.$key);
                foreach (self::ALL_LOCALES as $locale) {
                    $this->assertArrayHasKey($locale, $map, $pool.'/'.$key.'/'.$locale.' must not fall back.');
                    $this->assertSame(array_keys($map['en']), array_keys($map[$locale]), $pool.'/'.$key.'/'.$locale.' shape differs.');
                    $this->assertNotSame('', trim(implode(' ', $map[$locale])), $pool.'/'.$key.'/'.$locale.' is empty.');
                }
                foreach (self::NEW_LOCALES as $locale) {
                    $this->assertNotSame($map['en'], $map[$locale], $pool.'/'.$key.'/'.$locale.' copies English.');
                }
            }
        }
    }

    public function test_plan_identity_prices_and_terminal_example_are_unchanged(): void
    {
        $iaas = config('catalog.cloud.iaas');
        $this->assertSame(['C-1', 'C-2', 'C-4', 'C-8'], array_column($iaas['plans'], 'name'));
        $this->assertSame([170, 171, 172, 173], array_column($iaas['plans'], 'pid'));
        $this->assertSame([590000, 1090000, 1990000, 3790000], array_column($iaas['plans'], 'irt'));
        $this->assertSame([5.9, 10.9, 19.9, 37.9], array_column($iaas['plans'], 'eur'));
        $this->assertSame(['Hourly Billing', 'REST API + CLI', 'Terraform Provider', 'Private Networking', 'NVMe RAID-10'], $iaas['chips']);
        $this->assertSame('$ snet server create --plan c-2 --image ubuntu-24.04 --region ir-thr', $iaas['signature']['lines'][1][1]);
        $this->assertSame('$ snet server resize srv-8f2a --plan c-4', $iaas['signature']['lines'][5][1]);

        foreach ($iaas['plans'] as $plan) {
            $hourly = $plan['specs'][2];
            foreach (self::NEW_LOCALES as $locale) {
                preg_match('/0\.\d{3}/', $hourly['en'], $englishNumber);
                preg_match('/0\.\d{3}/', $hourly[$locale], $localizedNumber);
                $this->assertSame($englishNumber, $localizedNumber, $plan['name'].'/'.$locale.' changed the hourly number.');
            }
        }
    }

    public function test_shared_catalog_template_renders_each_new_language_core_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Облачная инфраструктура', 'Почасовая оплата', 'Поддерживаются ли Terraform и Ansible?'],
            'az' => ['Bulud infrastrukturu', 'Saatlıq ödəniş', 'Terraform və Ansible dəstəklənir?'],
            'fr' => ['Infrastructure cloud', 'Facturation horaire', 'Prenez-vous en charge Terraform et Ansible ?'],
            'ar' => ['البنية التحتية السحابية', 'فوترة بالساعة', 'هل تدعمون Terraform وAnsible؟'],
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/cloud-iaas/'.$locale)->assertOk();
            $html = $response->getContent();
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertStringContainsString('id="pricing"', $html);
            $this->assertStringContainsString('id="faq"', $html);
            $this->assertSame(4, substr_count($html, '<article class="plan'));
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            $this->assertStringNotContainsString('Do you support Terraform and Ansible?', $html);
            $this->assertStringNotContainsString('Infrastructure in one command', $html);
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
