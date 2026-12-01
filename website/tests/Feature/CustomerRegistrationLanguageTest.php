<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\Customer;
use App\Models\Setting;
use App\Services\Legal\LegalDocuments;
use App\Services\Notify\AdminNotifier;
use App\Services\Notify\Notifier;
use App\Services\Sms\SnsSender;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CustomerRegistrationLanguageTest extends TestCase
{
    use RefreshDatabase;

    private const CONSOLE = 'https://console.servernet.cloud';
    private const EMAIL = 'registration-fixture@example.test';
    private const PHONE = '+447700900123';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        $this->mock(AdminNotifier::class)->shouldReceive('event')->andReturnNull();
        $this->mock(Notifier::class)->shouldReceive('fire')->andReturnNull();
    }

    private function enable(): void
    {
        config([
            'international-market.customer_registration_locales' => ['ru', 'az'],
            'international-market.customer_login_locales' => ['ru', 'az'],
            'international-market.customer_dashboard_locales' => ['ru', 'az'],
        ]);
    }

    public function test_flags_and_incomplete_copy_do_not_change_legacy_forms_or_iranian_eligibility(): void
    {
        $path = self::CONSOLE.'/en/register?display=ru';
        $this->get($path)->assertOk()->assertDontSee(__('ui.auth_reg_title', [], 'ru'))->assertDontSee('display=ru', false);
        $this->enable();
        Lang::addLines(['customer-registration.legal_english' => ''], 'az');
        $this->get($path)->assertOk()->assertSee(__('ui.auth_reg_title', [], 'ru'))->assertDontSee('display=az', false);
        $this->get(self::CONSOLE.'/en/register?display%5B%5D=ru')->assertOk()->assertDontSee(__('ui.auth_reg_title', [], 'ru'));
        $this->get(self::CONSOLE.'/register?display=ru')->assertOk()->assertDontSee('name="first_name"', false)
            ->assertDontSee(__('ui.auth_reg_title', [], 'ru'));
        $this->withSession(['reg' => ['email' => self::EMAIL, 'phone' => '09121234567',
            'iranian' => true, 'channel' => 'sms', 'verified' => true]])
            ->get(self::CONSOLE.'/en/register/finish?display=ru')->assertRedirect(self::CONSOLE.'/en/register/identity');
        $this->assertFalse(Route::has('ru.register'));
        $this->assertFalse(Route::has('az.register.finish'));
        $this->assertDatabaseEmpty('customers');
        $this->assertDatabaseEmpty('legal_acceptances');
        Mail::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_switching_languages_preserves_email_then_sms_gates_and_exact_english_consent(): void
    {
        $this->enable();
        $sms = new class extends SnsSender {
            public array $sent = [];
            public function enabled(): bool { return true; }
            public function sandboxMode(): bool { return false; }
            public function sendOtp(string $m, string $code): bool
            {
                $this->sent[] = [$m, $code];
                return true;
            }
        };
        $this->app->instance(SnsSender::class, $sms);
        $begin = self::CONSOLE.'/en/register?display=ru';
        $ruVerify = self::CONSOLE.'/en/register/verify?display=ru';
        $azVerify = self::CONSOLE.'/en/register/verify?display=az';
        $azFinish = self::CONSOLE.'/en/register/finish?display=az';
        $this->get(self::CONSOLE.'/en/login?display=ru')->assertOk()->assertSee($begin, false);
        $this->get($begin)->assertOk()->assertSee(__('ui.auth_s_contact', [], 'ru'))
            ->assertSee(__('customer-registration.legal_english', [], 'ru'));
        $this->from($begin)->post($begin, ['email' => self::EMAIL])->assertRedirect($begin)
            ->assertSessionHasErrors(['phone' => __('customer-registration.validation.required', ['attribute' => __('ui.auth_mobile', [], 'ru')], 'ru')]);
        $this->post($begin, $this->contact())->assertRedirect($ruVerify);
        $this->assertSame([], $sms->sent);
        Mail::assertSent(OtpMail::class, 1);
        $mail = Mail::sent(OtpMail::class)->first();
        $this->assertSame('en', $mail->locale);
        $this->get($azFinish)->assertRedirect(self::CONSOLE.'/en/register?display=az');
        $page = $this->get($ruVerify)->assertOk()->assertSee($azVerify, false)->assertDontSee(self::EMAIL);
        $doc = $this->document($page->getContent());
        $this->assertSame(3, $doc->query('//div[@class="topbar-side"]/nav/a')->length);
        $this->assertSame(0, $doc->query('//div[@class="topbar-side"]/nav/a[@lang="fa" or @lang="tr"]')->length);
        $this->get($azVerify)->assertOk()->assertSee(__('ui.auth_code_title', [], 'az'));
        Mail::assertSent(OtpMail::class, 1);
        $this->post($azVerify, ['code' => $mail->code])->assertRedirect($azVerify)
            ->assertSessionHas('reg_notice', __('ui.auth_sms_stage_sent', [], 'az'));
        $this->assertCount(1, $sms->sent);
        $this->assertSame(self::PHONE, $sms->sent[0][0]);
        $this->assertGuest('customer');
        $this->get($azFinish)->assertRedirect(self::CONSOLE.'/en/register?display=az');
        $this->post($azVerify, ['code' => $sms->sent[0][1]])->assertRedirect($azFinish);
        $this->post(self::CONSOLE.'/en/register/identity?display=az', ['national_id' => 'synthetic'])->assertRedirect($azFinish);

        $finishPage = $this->get($azFinish)->assertOk()->assertSee(__('customer-registration.legal_english', [], 'az'));
        $finish = $this->document($finishPage->getContent());
        $this->assertSame('az', $finish->evaluate('string(//section[@class="auth-wrap"]/@lang)'));
        $this->assertSame($azFinish, $finish->evaluate('string(//form[@id="pwf"]/@action)'));
        $this->assertSame(1, $finish->query('//form[@id="pwf"]/input[@name="_token"]')->length);
        $this->assertSame(1, $finish->query('//input[@name="terms" and @required and not(@checked)]')->length);
        foreach (['terms', 'privacy'] as $kind) {
            $this->assertSame(1, $finish->query('//label[@class="auth-check"]//a[@hreflang="en" and @href="https://servernet.cloud/en/'.$kind.'"]')->length);
        }
        $this->from($azFinish)->post($azFinish, $this->password())
            ->assertRedirect($azFinish)->assertSessionHasErrors(['terms' => __('google.terms_required', [], 'az')]);
        $this->assertDatabaseEmpty('legal_acceptances');
        $this->assertGuest('customer');
        $this->post($azFinish, $this->password() + ['terms' => '1'])->assertRedirect(self::CONSOLE.'/en/account?display=az');
        $customer = Customer::where('email', self::EMAIL)->firstOrFail();
        $this->assertAuthenticatedAs($customer, 'customer');
        $this->assertSame('en', $customer->locale);
        $this->assertSame('UTC', $customer->timezone);
        $this->assertNotNull($customer->email_verified_at);
        $this->assertNotNull($customer->phone_verified_at);
        $this->assertDatabaseCount('legal_acceptances', 2);
        foreach (DB::table('legal_documents')->get() as $document) {
            $this->assertSame('en', $document->locale);
            $this->assertSame(hash('sha256', app(LegalDocuments::class)->body($document->kind, 'en')), $document->sha256);
        }
        $this->assertDatabaseCount('otp_challenges', 2);
        Http::assertNothingSent();
    }

    public function test_optional_phone_stage_stays_optional_and_checkout_intent_survives(): void
    {
        $this->enable();
        Setting::put('foreign_phone_stage_off', '1');
        $this->mock(SnsSender::class)->shouldNotReceive('sendOtp');
        $target = self::CONSOLE.'/en/account/builder-checkout?plan=demo';
        $this->get($target)->assertRedirect()->assertSessionHas('url.intended', $target);
        $begin = self::CONSOLE.'/en/register?display=az';
        $this->post($begin, $this->contact())->assertRedirect(self::CONSOLE.'/en/register/verify?display=az');
        $code = Mail::sent(OtpMail::class)->first()->code;
        $this->post(self::CONSOLE.'/en/register/verify?display=ru', ['code' => $code])->assertRedirect(self::CONSOLE.'/en/register/finish?display=ru');
        $this->post(self::CONSOLE.'/en/register/finish?display=ru&next=https%3A%2F%2Fexample.test', $this->password() + ['terms' => '1'])
            ->assertRedirect($target);
        $customer = Customer::where('email', self::EMAIL)->firstOrFail();
        $this->assertNotNull($customer->email_verified_at);
        $this->assertNull($customer->phone_verified_at);
        $this->assertSame('en', $customer->locale);
        $this->assertDatabaseCount('otp_challenges', 1);
        Http::assertNothingSent();
    }

    public function test_google_signup_carries_only_the_verified_display_context(): void
    {
        $this->enable();
        config(['google-auth.enabled' => true, 'google-auth.phone_enabled' => false,
            'google-auth.client_id' => 'synthetic-client', 'google-auth.client_secret' => 'synthetic-secret']);
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'synthetic']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => '100200300', 'email' => self::EMAIL, 'email_verified' => true,
                'given_name' => 'Test', 'family_name' => 'User', 'hd' => 'example.test',
            ]),
        ]);
        $begin = self::CONSOLE.'/en/register?display=az';
        $entry = self::CONSOLE.'/en/login/google?display=az&entry=register';
        $this->get($begin)->assertOk()->assertSee('display=az&amp;entry=register', false);
        $this->get($entry)->assertRedirect()->assertSessionHas('google_oauth.display', 'az')
            ->assertSessionHas('google_oauth.display_surface', 'registration');
        $callback = self::CONSOLE.'/en/login/google/callback?'.http_build_query([
            'state' => session('google_oauth.state'), 'code' => 'synthetic', 'display' => 'ru',
        ]);
        $this->get($callback)->assertRedirect($begin)->assertSessionHas('google_registration.locale', 'en')
            ->assertSessionHas('reg_notice', __('google.verified', [], 'az'));
        $this->assertGuest('customer');
        $this->get($begin)->assertOk()->assertSee(__('google.continue_registration', [], 'az'));
        $this->assertDatabaseEmpty('customers');
        Mail::assertNothingSent();
        Http::assertSentCount(2);
    }

    private function contact(): array
    {
        return ['email' => self::EMAIL, 'phone' => self::PHONE, 'type' => 'individual',
            'first_name' => 'Synthetic', 'last_name' => 'Registrant'];
    }

    private function password(): array
    {
        return ['password' => 'fixture-password-21', 'password_confirmation' => 'fixture-password-21'];
    }

    private function document(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        @$doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($doc);
    }
}
