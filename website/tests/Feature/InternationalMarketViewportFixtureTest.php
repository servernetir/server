<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InternationalMarketViewportFixtureTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_actual_public_market_responses_for_viewport_tests(): void
    {
        $directory = getenv('INTERNATIONAL_MARKET_BROWSER_FIXTURES');
        if ($directory === false || $directory === '') {
            $this->markTestSkipped('Viewport CI supplies the temporary fixture directory.');
        }
        $this->assertDirectoryIsWritable($directory);

        Http::preventStrayRequests();
        config(['international-market.enabled_locales' => 'ru,az', 'international-market.shared_home_locales' => []]);

        $paths = [
            'home' => '', 'vps' => '/cloud', 'hourly' => '/vps/hourly',
            'n8n' => '/cloud/n8n', 'gpu' => '/gpu', 'ai' => '/ai', 'crypto' => '/crypto-hosting',
        ];
        foreach (['ru', 'az'] as $locale) {
            foreach ($paths as $page => $suffix) {
                $response = $this->get('http://localhost/'.$locale.$suffix)->assertOk();
                $response->assertSee('class="site-header-wrap market-site-header"', false);
                $html = $response->getContent();
                $this->assertSame(strlen($html), file_put_contents($directory.'/'.$locale.'-'.$page.'.html', $html));
            }
        }

        Http::assertNothingSent();
    }

    public function test_export_the_real_market_homepages_for_the_shared_carousel_browser_suite(): void
    {
        $directory = getenv('INTERNATIONAL_MARKET_BROWSER_FIXTURES');
        if ($directory === false || $directory === '') {
            $this->markTestSkipped('Viewport CI supplies the temporary fixture directory.');
        }
        $this->assertDirectoryIsWritable($directory);
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az,fr,ar',
            'international-market.shared_home_locales' => ['ru', 'az', 'fr', 'ar'],
            'studio.enabled' => true,
            'studio.client_secret' => str_repeat('s', 48),
            'studio.redirect_uri' => 'https://studio.servernet.test/auth/callback',
        ]);

        foreach (['ru', 'az', 'fr', 'ar'] as $locale) {
            $html = $this->get('http://localhost/'.$locale)->assertOk()->assertViewIs('pages.home')->getContent();
            $this->assertSame(strlen($html), file_put_contents($directory.'/'.$locale.'.html', $html));
        }
        Http::assertNothingSent();
    }

    public function test_export_the_real_market_domain_pages(): void
    {
        $directory = getenv('INTERNATIONAL_MARKET_BROWSER_FIXTURES');
        if ($directory === false || $directory === '') {
            $this->markTestSkipped('Viewport CI supplies the temporary fixture directory.');
        }
        $this->assertDirectoryIsWritable($directory);
        Http::preventStrayRequests();
        config([
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => [
                'ru' => ['domains', 'domain-transfer'], 'az' => ['domains', 'domain-transfer'],
            ],
        ]);
        foreach (['ru', 'az'] as $locale) {
            foreach (['domains' => '/domains', 'domain-transfer' => '/domains/transfer'] as $page => $suffix) {
                $view = $page === 'domains' ? 'pages.domain-search' : 'pages.domain-transfer';
                $html = $this->get('http://localhost/'.$locale.$suffix)->assertOk()->assertViewIs($view)->getContent();
                $this->assertSame(strlen($html), file_put_contents($directory.'/'.$locale.'-'.$page.'.html', $html));
            }
        }
        Http::assertNothingSent();
    }

    public function test_export_the_customer_dashboard_for_a_synthetic_account_only(): void
    {
        $directory = getenv('INTERNATIONAL_MARKET_BROWSER_FIXTURES');
        if ($directory === false || $directory === '') {
            $this->markTestSkipped('Viewport CI supplies the temporary fixture directory.');
        }
        $this->assertDirectoryIsWritable($directory);
        Http::preventStrayRequests();
        config(['international-market.customer_dashboard_locales' => ['ru', 'az']]);
        $customer = Customer::create(['email' => 'synthetic-account@example.test', 'status' => 'active',
            'password' => bcrypt('synthetic'), 'locale' => 'en']);
        $this->actingAs($customer, 'customer');
        foreach (['ru', 'az'] as $locale) {
            $html = $this->get('http://localhost/en/account?display='.$locale)->assertOk()
                ->assertViewIs('account.home')->getContent();
            $this->assertSame(strlen($html), file_put_contents($directory.'/'.$locale.'-customer-dashboard.html', $html));
        }
        Http::assertNothingSent();
    }

    public function test_export_the_customer_login_pages_without_sending_a_code(): void
    {
        $directory = getenv('INTERNATIONAL_MARKET_BROWSER_FIXTURES');
        if ($directory === false || $directory === '') {
            $this->markTestSkipped('Viewport CI supplies the temporary fixture directory.');
        }
        $this->assertDirectoryIsWritable($directory);
        Http::preventStrayRequests();
        config(['international-market.customer_login_locales' => ['ru', 'az']]);
        $this->withSession(['login_otp' => ['channel' => 'email', 'destination' => 'synthetic@example.test'],
            'login_2fa' => ['customer_id' => 1, 'channel' => 'email']]);
        foreach (['ru', 'az'] as $locale) {
            foreach (['login' => '', 'login-code' => '/code', 'login-2fa' => '/2fa'] as $view => $suffix) {
                $html = $this->get('http://localhost/en/login'.$suffix.'?display='.$locale)->assertOk()
                    ->assertViewIs('auth.'.$view)->getContent();
                $this->assertSame(strlen($html), file_put_contents($directory.'/'.$locale.'-'.$view.'.html', $html));
            }
        }
        $this->assertDatabaseEmpty('otp_challenges');
        Http::assertNothingSent();
    }

    public function test_export_the_existing_international_signup_steps_without_writes(): void
    {
        $directory = getenv('INTERNATIONAL_MARKET_BROWSER_FIXTURES');
        if ($directory === false || $directory === '') {
            $this->markTestSkipped('Viewport CI supplies the temporary fixture directory.');
        }
        $this->assertDirectoryIsWritable($directory);
        Http::preventStrayRequests();
        config(['international-market.customer_registration_locales' => ['ru', 'az']]);
        $registration = ['email' => 'synthetic@example.test', 'phone' => '+447700900123', 'iranian' => false,
            'type' => 'individual', 'channel' => 'sms', 'email_ok' => true];
        foreach (['ru', 'az'] as $locale) {
            foreach (['start' => ['', null], 'verify' => ['/verify', $registration],
                'finish' => ['/finish', $registration + ['verified' => true, 'phone_ok' => true]]] as $view => [$suffix, $context]) {
                $html = $this->withSession(['reg' => $context])->get('http://localhost/en/register'.$suffix.'?display='.$locale)
                    ->assertOk()->assertViewIs('auth.register.'.$view)->getContent();
                $this->assertSame(strlen($html), file_put_contents($directory.'/'.$locale.'-register-'.$view.'.html', $html));
            }
        }
        $this->assertDatabaseEmpty('otp_challenges');
        $this->assertDatabaseEmpty('customers');
        $this->assertDatabaseEmpty('legal_acceptances');
        Http::assertNothingSent();
    }
}
