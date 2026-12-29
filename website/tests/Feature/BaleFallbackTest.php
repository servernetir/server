<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\OtpChallenge;
use App\Services\Bale\BaleSafirSender;
use App\Services\Otp\OtpService;
use App\Services\Sms\SmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

final class BaleFallbackTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '09121234567';
    public array $codes = [];
    public bool $sent = false;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
        $this->app->instance(BaleSafirSender::class, new BaleSafirSender('test', 1, 'https://test.invalid'));
        $this->app->instance(SmsSender::class, new class($this) implements SmsSender {
            public function __construct(private BaleFallbackTest $test) {}
            public function enabled(): bool { return true; }
            public function name(): string { return 'fake'; }
            public function send(string $m, string $text): bool { return false; }
            public function sendOtp(string $m, string $code): bool
            {
                $this->test->codes[] = $code;
                return $this->test->sent;
            }
        });
    }

    private function success(): void
    {
        Http::fake(['test.invalid/*' => Http::response(['message_id' => 'accepted'])]);
    }

    private function login(): void
    {
        Customer::create(['email'=>'fake@example.com', 'phone'=>self::PHONE, 'password'=>bcrypt('x'),
            'status'=>'active', 'locale'=>'fa']);
        $this->post('/login', ['method'=>'mobile','identifier'=>self::PHONE])->assertRedirect('/login/code');
    }

    private function register(): void
    {
        $this->post('/register', ['email'=>'fake@example.com','phone'=>self::PHONE,'type'=>'individual'])
            ->assertRedirect('/register/verify');
    }

    public function test_login_uses_same_code_once_and_preserves_cooldown(): void
    {
        $this->success();
        $this->login();
        $this->get('/login/code')->assertOk()->assertSee(__('auth_delivery.bale'))->assertDontSee($this->codes[0]);
        $this->post('/login/resend')->assertRedirect();
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r['phone_number'] === '989121234567'
            && $r['message_data']['otp_message']['otp'] === $this->codes[0]);
        $this->post('/login/verify', ['code'=>$this->codes[0]])->assertRedirect();
        $this->assertAuthenticated('customer');
        $this->assertFalse(app(OtpService::class)->verify('sms', self::PHONE, 'login', $this->codes[0])->ok);
    }

    public function test_register_and_resend(): void
    {
        $this->success();
        $this->register();
        $this->get('/register/verify')->assertOk()->assertSee(__('auth_delivery.bale'));
        $this->travel(65)->seconds();
        $this->from('/register/verify')->post('/register/resend')->assertRedirect('/register/verify');
        $this->get('/register/verify')->assertSee(__('auth_delivery.bale'));
        Http::assertSentCount(2);
        Mail::assertNothingSent();
        $this->post('/register/verify', ['code'=>$this->codes[1]])->assertRedirect('/register/identity');
    }

    public function test_login_resend_after_sms_recovers(): void
    {
        $this->success();
        $this->login();
        $this->travel(65)->seconds();
        $this->sent = true;
        $this->post('/login/resend')->assertRedirect('/login/code');
        $this->get('/login/code')->assertDontSee(__('auth_delivery.bale'));
        $this->assertCount(2, $this->codes);
    }

    public function test_uncertain_or_rejected_results_expire_and_count(): void
    {
        Http::fakeSequence()->push([])->push('processed request id', 400)
            ->push(['error_data'=>[['code'=>17]],'message_id'=>12])
            ->push(['message_id'=>false])->push(['message_id'=>1], 500);
        $otp = app(OtpService::class);
        for ($i=0; $i<5; ++$i) {
            $issue = $otp->issue('sms', self::PHONE, 'register', '127.0.0.1');
            $this->assertFalse($issue->ok);
            $this->assertFalse($issue->viaBale);
            $this->assertFalse($otp->verify('sms', self::PHONE, 'register', $this->codes[$i])->ok);
        }
        $this->assertFalse($otp->issue('sms', self::PHONE, 'register', '127.0.0.1')->ok);
        $this->assertSame(5, OtpChallenge::count());
        Http::assertSentCount(5);
    }

    public function test_private_and_non_auth_codes_are_excluded(): void
    {
        $this->success();
        $otp = app(OtpService::class);
        $this->assertFalse($otp->issue('sms', self::PHONE, 'login', null, true)->ok);
        $this->assertFalse($otp->issue('sms', self::PHONE, 'service_terminate', null)->ok);
        $this->assertFalse($otp->issue('sms', self::PHONE, 'password_change', null)->ok);
        Http::assertNothingSent();
    }

    public function test_expiry_and_languages(): void
    {
        $this->success();
        $this->login();
        $this->travel(181)->seconds();
        $this->get('/login/code')->assertDontSee(__('auth_delivery.bale'));
        $this->post('/login/verify', ['code'=>$this->codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest('customer');
        foreach (['fa','en','tr','az','ar','ru','fr'] as $locale) {
            $this->assertTrue(app('translator')->hasForLocale('auth_delivery.bale', $locale));
        }
    }

    public function test_failed_login_and_registration_do_not_claim_success(): void
    {
        Http::fake(['test.invalid/*' => Http::response(['error_data'=>[['code'=>17]]], 400)]);
        $this->post('/register', ['email'=>'fake@example.com','phone'=>self::PHONE,'type'=>'individual'])
            ->assertSessionHasErrors('phone')->assertSessionMissing('reg');
        Customer::create(['email'=>'fake@example.com', 'phone'=>self::PHONE, 'password'=>bcrypt('x'),
            'status'=>'active', 'locale'=>'fa']);
        $this->post('/login', ['method'=>'mobile','identifier'=>self::PHONE])
            ->assertSessionHasErrors('identifier')->assertSessionMissing('login_otp');
        $this->assertGuest('customer');
    }

    public function test_login_switches_to_bale_on_resend(): void
    {
        $this->success();
        $this->sent = true;
        $this->login();
        $this->travel(65)->seconds();
        $this->sent = false;
        $this->post('/login/resend')->assertRedirect('/login/code');
        $this->get('/login/code')->assertOk()->assertSee(__('auth_delivery.bale'));
        $this->post('/login/verify', ['code'=>$this->codes[1]])->assertRedirect();
        $this->assertAuthenticated('customer');
    }

    public function test_register_recovers_from_real_relay_connection_exception(): void
    {
        $this->app->instance(SmsSender::class,
            new \App\Services\Sms\N8nRelaySender('https://unreachable.invalid/relay', str_repeat('t', 40)));
        Http::fake(['unreachable.invalid/*'=>Http::failedConnection(),
            'test.invalid/*'=>Http::response(['message_id'=>42])]);
        $this->register();
        $this->get('/register/verify')->assertOk()->assertSee(__('auth_delivery.bale'));
        Http::assertSentCount(2);
        $this->assertSame(1, OtpChallenge::count());
    }

    public function test_disabled_safir_never_promises_a_message(): void
    {
        $this->app->instance(BaleSafirSender::class, new BaleSafirSender(null, null));
        $issue = app(OtpService::class)->issue('sms', self::PHONE, 'register', null);
        $this->assertFalse($issue->ok);
        $this->assertFalse($issue->viaBale);
        Http::assertNothingSent();
    }
}
