<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\Customer;
use App\Services\Security\Totp;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CustomerLoginLanguageTest extends TestCase
{
    use RefreshDatabase;

    private const CONSOLE = 'https://console.servernet.cloud';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
    }

    private function enable(): void
    {
        config(['international-market.customer_login_locales' => ['ru', 'az'],
            'international-market.customer_dashboard_locales' => ['ru', 'az']]);
    }

    public function test_only_reviewed_complete_copy_reaches_the_existing_console_routes(): void
    {
        $path = '/en/login?display=ru';
        $this->get(self::CONSOLE.$path)->assertOk()->assertSee('Sign in to your console')->assertDontSee('Вход в личный кабинет');
        $this->enable();
        $this->get('https://servernet.cloud'.$path)->assertRedirect(self::CONSOLE.$path);
        $this->get(self::CONSOLE.'/ru/login')->assertRedirect('https://servernet.cloud/ru/login');
        $this->assertFalse(Route::has('ru.login'));
        $this->assertFalse(Route::has('az.login.start'));
        $this->get(self::CONSOLE.'/en/login?display%5B%5D=ru')->assertOk()->assertSee('Sign in to your console');
        Lang::addLines(['customer-login.validation.method' => ''], 'az');
        $this->get(self::CONSOLE.'/en/login?display=az')->assertOk()->assertSee('Sign in to your console')->assertDontSee('display=az', false);
        $this->get(self::CONSOLE.$path)->assertOk()->assertSee('Вход в личный кабинет');
        $this->get('/tr/login?display=ru')->assertOk()->assertDontSee('Вход в личный кабинет');
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_market_header_and_dashboard_keep_the_existing_signin_handoff(): void
    {
        $this->enable();
        config(['international-market.enabled_locales' => 'ru,az']);
        foreach (['ru', 'az'] as $locale) {
            $this->get('https://servernet.cloud/'.$locale)->assertOk()
                ->assertSee('href="'.self::CONSOLE.'/en/login?display='.$locale.'"', false)
                ->assertSee('hreflang="'.$locale.'"', false);
            $dashboard = self::CONSOLE.'/en/account?display='.$locale;
            $this->get($dashboard)->assertRedirect(self::CONSOLE.'/en/login')->assertSessionHas('url.intended', $dashboard);
            $page = $this->get(self::CONSOLE.'/en/login')->assertOk()->assertHeader('X-Cache', 'BYPASS');
            $doc = $this->document($page->getContent());
            $this->assertSame('en', $doc->evaluate('string(/html/@lang)'));
            $this->assertSame($locale, $doc->evaluate('string(//section[@class="auth-wrap"]/@lang)'));
            $this->assertSame(self::CONSOLE.'/en/login?display='.$locale, $doc->evaluate('string(//form[@id="lf"]/@action)'));
            $this->assertSame(1, $doc->query('//form[@id="lf"]/input[@name="_token"]')->length);
            $this->assertSame(self::CONSOLE.'/en/register', $doc->evaluate('string(//p[@class="auth-alt"]/a[@hreflang="en"]/@href)'));
            $this->assertStringContainsString('noindex', $doc->evaluate('string(//meta[@name="robots"]/@content)'));
        }
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_email_otp_and_two_factor_preserve_switch_and_only_authenticate_after_both_codes(): void
    {
        $this->enable();
        $customer = $this->customer();
        $secret = $customer->startTwoFactorSetup();
        $customer->forceFill(['two_factor_confirmed_at' => now()])->save();
        $ruDash = self::CONSOLE.'/en/account?display=ru';
        $azDash = self::CONSOLE.'/en/account?display=az';
        $begin = self::CONSOLE.'/en/login?display=ru';
        $ruCode = self::CONSOLE.'/en/login/code?display=ru';
        $azCode = self::CONSOLE.'/en/login/code?display=az';
        $azTwo = self::CONSOLE.'/en/login/2fa?display=az';
        $this->get($ruDash)->assertRedirect(self::CONSOLE.'/en/login');
        $this->from($begin)->post($begin, ['method' => 'email', 'identifier' => 'not-an-email'])
            ->assertRedirect($begin)->assertSessionHasErrors(['identifier' => __('activity.login_email_invalid', [], 'ru')]);
        $this->post($begin, ['method' => 'email', 'identifier' => $customer->email])->assertRedirect($ruCode);
        Mail::assertSent(OtpMail::class, 1);
        $mail = Mail::sent(OtpMail::class)->first();
        $this->assertSame('en', $mail->locale);
        $code = $mail->code;
        $this->get($ruCode)->assertOk()->assertSee(__('ui.auth_code_title', [], 'ru'))
            ->assertSee($azCode, false)->assertDontSee($customer->email);
        $this->get($azCode)->assertOk()->assertSee(__('ui.auth_code_title', [], 'az'))->assertSee('aria-label="Rəqəm 1"', false);
        $this->post(self::CONSOLE.'/en/login/resend?display=az')->assertRedirect($azCode);
        $this->assertStringContainsString('Əvvəlki kod hələ etibarlıdır.', session('ok'));
        Mail::assertSent(OtpMail::class, 1);
        $wrong = $code === '111111' ? '222222' : '111111';
        $verify = self::CONSOLE.'/en/login/verify?display=az';
        $this->post($verify, ['code' => $wrong])->assertRedirect($azCode)
            ->assertSessionHasErrors(['code' => __('customer-login.otp.invalid_code', [], 'az')]);
        $this->assertGuest('customer');
        $this->post($verify, ['code' => $code, 'identifier' => 'not-the-account@example.test'])->assertRedirect($azTwo);
        $this->assertGuest('customer');
        $this->get($azTwo)->assertOk()->assertSee(__('ui.tfa_login_note', [], 'az'));
        $this->post($azTwo, ['code' => 'invalid-totp'])->assertRedirect($azTwo)
            ->assertSessionHasErrors(['code' => __('ui.tfa_code_wrong', [], 'az')]);
        $this->assertGuest('customer');
        $this->post($azTwo, ['code' => Totp::code($secret)])->assertRedirect($azDash);
        $this->assertAuthenticatedAs($customer, 'customer');
        $this->assertSame('tr', $customer->fresh()->locale);
        $this->assertDatabaseCount('otp_challenges', 1);
        $this->get($azDash)->assertOk()->assertSee(__('ui.pnl_dash_hi', [], 'az'));
        Http::assertNothingSent();
    }

    public function test_a_purchase_destination_is_not_replaced_by_the_display_preference_or_next_parameter(): void
    {
        $this->enable();
        $customer = $this->customer();
        $target = self::CONSOLE.'/en/account/builder-checkout?plan=plan-demo';
        $this->get($target)->assertRedirect()->assertSessionHas('url.intended', $target);
        $this->post(self::CONSOLE.'/en/login?display=ru', ['method' => 'email', 'identifier' => $customer->email])
            ->assertRedirect(self::CONSOLE.'/en/login/code?display=ru');
        $code = Mail::sent(OtpMail::class)->first()->code;
        $this->post(self::CONSOLE.'/en/login/verify?display=ru&next=https%3A%2F%2Fexample.test',
            ['code' => $code])->assertRedirect($target);
        $this->assertAuthenticatedAs($customer, 'customer');
        Http::assertNothingSent();
    }

    public function test_google_only_uses_display_from_verified_oauth_context(): void
    {
        $this->enable();
        config(['google-auth.enabled' => true, 'google-auth.client_id' => 'synthetic-client',
            'google-auth.client_secret' => 'synthetic-secret']);
        $customer = $this->customer();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'synthetic-access']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => '100200300', 'email' => $customer->email, 'email_verified' => true,
                'given_name' => 'Test', 'family_name' => 'User', 'hd' => 'example.test',
            ]),
        ]);
        $start = self::CONSOLE.'/en/login/google?display=ru';
        $callback = self::CONSOLE.'/en/login/google/callback';
        $this->get($start)->assertRedirect()->assertSessionHas('google_oauth.display', 'ru');
        $this->get($callback.'?state=bogus&code=fake&display=az')->assertRedirect(self::CONSOLE.'/en/login');
        $this->assertGuest('customer');
        Http::assertNothingSent();
        $this->get($start)->assertRedirect();
        $this->get($callback.'?'.http_build_query(['state' => session('google_oauth.state'), 'code' => 'fake', 'display' => 'az']))
            ->assertRedirect(self::CONSOLE.'/en/account?display=ru')->assertSessionMissing('google_oauth');
        $this->assertAuthenticatedAs($customer, 'customer');
        Mail::assertNothingSent();
        Http::assertSentCount(2);
    }

    private function customer(): Customer
    {
        return Customer::create(['email' => 'demo-console@example.test', 'password' => bcrypt('synthetic'),
            'status' => 'active', 'locale' => 'tr']);
    }

    private function document(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        @$doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($doc);
    }
}
