<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StudioLanguageHandoffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'international-market.home_only_locales' => InternationalMarket::PILOT_LOCALES,
            'international-market.shared_home_locales' => InternationalMarket::PILOT_LOCALES,
            'studio.enabled' => true, 'studio.client_id' => 'servernet-studio',
            'studio.client_secret' => str_repeat('s', 48),
            'studio.redirect_uri' => 'https://studio.servernet.test/auth/callback',
            'studio.downloads_enabled' => false,
        ]);
    }

    public static function languages(): array
    {
        $cases = [];
        foreach (['fa', 'en', 'tr', 'az', 'ru', 'fr', 'ar'] as $language) {
            $cases[$language] = [$language, $language === 'fa' ? '' : '/'.$language,
                match ($language) {'fa' => '', 'tr' => '/tr', default => '/en'},
                in_array($language, ['fa','tr'], true) ? '' : '?panel_lang='.$language,
                in_array($language, ['fa','ar'], true) ? 'rtl' : 'ltr'];
        }
        return $cases;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('languages')]
    public function test_download_and_console_in_the_selected_language(
        string $language, string $prefix, string $panel, string $query, string $dir
    ): void {
        $html = '<html lang="'.$language.'" dir="'.$dir.'"';
        $download = $prefix.'/studio/download';
        $account = $panel.'/account/ai'.$query;
        $console = 'https://console.servernet.cloud';
        $this->assertTrue(trans()->hasForLocale('studio_download.title', $language));
        $response = $this->get('https://servernet.cloud'.$download)->assertOk()
            ->assertSee($html, false)
            ->assertSeeText(trans('studio_download.title', [], $language))
            ->assertSeeText(trans('studio_download.install_web', [], $language))
            ->assertSee('id="studio-web-install"', false)
            ->assertSee('href="https://servernet.cloud'.$download.'"', false)
            ->assertSee($account.'"', false);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        foreach (self::languages() as [$target, $path]) {
            $this->assertStringContainsString('href="https://servernet.cloud'.$path.'/studio/download"', $response->getContent());
        }
        $this->assertSame('https://servernet.cloud'.$download, lroute('studio.download'));
        $this->assertStringEndsWith($account, lroute('account.ai'));

        // Real guest middleware on the console host must keep the intended page.
        $this->get($console.$account)
            ->assertRedirect($console.$panel.'/login'.$query)
            ->assertSessionHas('url.intended', $console.$account)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get($console.$panel.'/login'.$query)->assertOk()
            ->assertSee($html, false)
            ->assertSeeText(trans('ui.auth_login_title', [], $language));

        $customer = Customer::create(['email'=>'studio-lang@example.test', 'phone'=>'09123456789',
            'password'=>'test-only', 'status'=>'active', 'locale'=>'fa']);
        $this->actingAs($customer, 'customer');
        $this->get($console.$account)->assertOk()
            ->assertSee($html, false)
            ->assertSeeText(trans('ai.usage', [], $language))
            ->assertSeeText(trans('ai.key', [], $language))
            ->assertSee($panel.'/account/security'.$query.'#sec-ai', false);
        $this->get($console.$panel.'/account/security'.$query)->assertOk()
            ->assertSee($html, false)
            ->assertSee('id="sec-ai"', false)
            ->assertSeeText(trans('ui.sec_ai_h', [], $language));
        $this->assertSame('fa', $customer->fresh()->locale);
        Http::assertNothingSent();
    }

    public function test_disabled_locales_and_unrelated_query_values_are_not_forwarded(): void
    {
        config(['international-market.shared_home_locales' => []]);
        $this->get('/fr/studio/download')->assertNotFound();
        $console = 'https://console.servernet.cloud';
        $this->get($console.'/en/account/ai?panel_lang=invalid&extra=ignored')
            ->assertRedirect($console.'/en/login');
        $this->get($console.'/en/account/security?panel_lang=ar&extra=ignored')
            ->assertRedirect($console.'/en/login?panel_lang=ar');
        $this->get($console.'/tr/account/ai?panel_lang=fr')->assertRedirect($console.'/tr/login');
    }

    public function test_explicit_choice_supersedes_an_older_console_language(): void
    {
        $customer = Customer::create(['email'=>'studio-switch@example.test', 'phone'=>'09123456789',
            'password'=>'test-only', 'status'=>'active', 'locale'=>'fa']);
        $this->actingAs($customer, 'customer');
        foreach (['fr', 'ar', 'ru', 'az', 'en'] as $language) {
            $this->get('/en/account/ai?panel_lang='.$language)->assertOk()->assertSee('<html lang="'.$language.'"', false);
            $this->get('/en/account/security')->assertOk()->assertSee('<html lang="'.$language.'"', false);
        }
    }
}
