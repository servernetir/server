<?php

namespace Tests\Feature;

use App\Http\Controllers\Account\ResellerController;
use App\Http\Controllers\CatalogController;
use App\Models\Customer;
use App\Services\Domain\TldPriceBook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use ReflectionMethod;
use Tests\TestCase;

class DomainResellerLevelLocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const LABELS = [
        'ru' => ['Стартовый', 'Бронзовый', 'Серебряный', 'Золотой'],
        'az' => ['Başlanğıc', 'Bürünc', 'Gümüş', 'Qızıl'],
        'fr' => ['Débutant', 'Niveau bronze', 'Argent', 'Or'],
        'ar' => ['مبتدئ', 'برونزي', 'فضي', 'ذهبي'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(TldPriceBook::class, fn () => new class
        {
            public function cachedFullForTlds(array $tlds): array
            {
                return [];
            }
        });

        foreach (self::NEW_LOCALES as $locale) {
            $publicName = 'test.domain-reseller-level.public.'.$locale;
            if (! Route::has($publicName)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/domain-reseller-level/public/'.$locale, function () {
                        $render = new ReflectionMethod(CatalogController::class, 'render');

                        return $render->invoke(app(CatalogController::class), 'domain', 'reseller');
                    })
                    ->name($publicName);
            }

            $panelName = 'test.domain-reseller-level.panel.'.$locale;
            if (! Route::has($panelName)) {
                Route::middleware(['web', 'locale:'.$locale])
                    ->get('/__test/domain-reseller-level/panel/'.$locale, function () {
                        return app(ResellerController::class)->index(request());
                    })
                    ->name($panelName);
            }
        }
    }

    public function test_all_four_level_names_have_native_seven_locale_maps(): void
    {
        $levels = config('domain_reseller.levels');

        $this->assertCount(4, $levels);
        $this->assertSame(['starter', 'bronze', 'silver', 'gold'], array_column($levels, 'key'));

        $translated = 0;
        foreach ($levels as $level) {
            $name = $level['name'];
            $this->assertSame(self::ALL_LOCALES, array_keys($name), $level['key'].' locale order/shape differs.');
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertIsString($name[$locale]);
                $this->assertNotSame('', trim($name[$locale]));
            }
            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($name['en'], $name[$locale], $level['key'].'/'.$locale.' copies English.');
                $this->assertNotSame($name['fa'], $name[$locale], $level['key'].'/'.$locale.' copies Persian.');
                $translated++;
            }
        }

        $this->assertSame(16, $translated, 'Four reviewed labels must be added to every target locale.');
    }

    public function test_locale_loader_selects_the_reviewed_level_names_directly(): void
    {
        foreach (self::NEW_LOCALES as $locale) {
            app()->setLocale($locale);
            foreach (config('domain_reseller.levels') as $index => $level) {
                $this->assertSame(self::LABELS[$locale][$index], lc($level['name']), $level['key'].'/'.$locale);
            }
        }
    }

    public function test_financial_security_and_operational_level_contract_is_unchanged(): void
    {
        $config = config('domain_reseller');
        $levels = $config['levels'];

        $this->assertSame('spend', $config['metric']);
        $this->assertSame(12, $config['window_months']);
        $this->assertSame('2026-09-26', $config['thresholds_reviewed_at']);
        $this->assertSame(8, $config['min_margin_pct']);
        $this->assertSame([0, 50_000_000, 250_000_000, 1_000_000_000], array_column($levels, 'min_spend_irt'));
        $this->assertSame([0, 15, 60, 200], array_column($levels, 'min_active_domains'));
        $this->assertSame([0, 5, 10, 15], array_column($levels, 'discount_pct'));
        $this->assertTrue($config['promote_instantly']);
        $this->assertSame(30, $config['demote_grace_days']);
        $this->assertSame(1, $config['demote_max_steps']);
        $this->assertSame(6, $config['poaching_window_months']);
        $this->assertSame(200_000_000, $config['limits']['daily_spend_irt']);
        $this->assertSame(10, $config['limits']['max_years']);
        $this->assertSame(['read' => '120,1', 'check' => '60,1', 'write' => '20,1'], $config['limits']['rate']);
        $this->assertSame(365, $config['limits']['token_default_days']);
        $this->assertSame(['auth_code', 'transfer_unlock', 'registrant_change'], array_keys($config['panel_only_operations']));
        $this->assertSame(['servernet-domains', '1.0.0', '6.0', '7.0', '8.0'], array_values($config['wordpress']));
        $this->assertSame(['servernet', '1.0.0', '8.0', '8.1'], array_values($config['whmcs']));
    }

    public function test_public_catalog_and_customer_panel_render_native_level_names(): void
    {
        foreach (self::NEW_LOCALES as $locale) {
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $public = $this->get('/__test/domain-reseller-level/public/'.$locale)->assertOk();
            $publicHtml = html_entity_decode($public->getContent(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $publicHtml);
            $this->assertStringContainsString('id="pricing"', $publicHtml);
            $this->assertStringContainsString('id="faq"', $publicHtml);

            $customer = Customer::create([
                'email' => 'level-'.$locale.'@example.test',
                'phone' => '09000000'.str_pad((string) array_search($locale, self::NEW_LOCALES, true), 3, '0', STR_PAD_LEFT),
                'password' => bcrypt('not-used'),
                'status' => 'active',
                'locale' => $locale,
            ]);
            $panel = $this->actingAs($customer, 'customer')
                ->get('/__test/domain-reseller-level/panel/'.$locale)
                ->assertOk();
            $panelHtml = html_entity_decode($panel->getContent(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $panelHtml);

            foreach (self::LABELS[$locale] as $label) {
                $this->assertStringContainsString($label, $publicHtml, 'public/'.$locale.'/'.$label);
                $this->assertStringContainsString($label, $panelHtml, 'panel/'.$locale.'/'.$label);
            }
            foreach (['آغازین', 'برنز', 'نقره‌ای', 'طلایی'] as $persian) {
                $this->assertStringNotContainsString('>'.$persian.'<', $publicHtml, 'public/'.$locale.'/persian-fallback');
                $this->assertStringNotContainsString('>'.$persian.'<', $panelHtml, 'panel/'.$locale.'/persian-fallback');
            }
        }
    }
}
