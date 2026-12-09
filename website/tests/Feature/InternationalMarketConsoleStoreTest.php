<?php

namespace Tests\Feature;

use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InternationalMarketConsoleStoreTest extends TestCase
{
    use RefreshDatabase;

    private const CONSOLE = 'https://console.servernet.cloud';

    private const PATHS = ['fa' => '/account/cloud-store', 'en' => '/en/account/cloud-store', 'tr' => '/tr/account/cloud-store',
        'ru' => '/ru/account/cloud-store', 'az' => '/az/account/cloud-store', 'fr' => '/fr/account/cloud-store', 'ar' => '/ar/account/cloud-store'];

    public function test_console_store_opens_in_every_language_with_a_seven_language_switcher(): void
    {
        config(['international-market.console_store_locales' => ['ru', 'az', 'fr', 'ar']]);
        $expected = array_map(fn ($path) => self::CONSOLE.$path, self::PATHS);

        foreach (self::PATHS as $locale => $path) {
            $html = $this->get(self::CONSOLE.$path)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~<html[^>]*lang="'.$locale.'"~', $html, $path);
            foreach ($expected as $url) {
                $this->assertStringContainsString('href="'.$url.'"', $html, $path);
            }
            if (in_array($locale, ['ru', 'az', 'fr', 'ar'], true)) {
                $this->assertStringContainsString(e(trans('cloud-store.location_title', [], $locale)), $html, $path);
                // Ordering stays on the English console routes.
                $this->assertStringContainsString('action="'.self::CONSOLE.'/en/account/cloud-store/continue"', $html, $path);
                $this->assertStringNotContainsString('action="'.self::CONSOLE.'/account/cloud-store', $html, $path);
            }
        }
        $this->assertSame(array_keys(self::PATHS), array_keys(InternationalMarket::switcher('console-store.ar')));
    }

    public function test_console_store_stays_closed_until_enabled(): void
    {
        config(['international-market.console_store_locales' => []]);
        $this->get(self::CONSOLE.'/ru/account/cloud-store')->assertNotFound();
        $this->assertSame([], InternationalMarket::switcher('en.account.cloud.store'));
    }

    public function test_main_site_sends_the_store_to_the_console(): void
    {
        config(['international-market.console_store_locales' => ['ru']]);
        $this->get('https://servernet.cloud/ru/account/cloud-store')->assertRedirect(self::CONSOLE.'/ru/account/cloud-store');
    }
}
