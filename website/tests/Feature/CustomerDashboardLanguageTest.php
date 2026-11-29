<?php

namespace Tests\Feature;

use App\Mail\OtpMail;
use App\Models\ActivityLog;
use App\Models\BirthdayReward;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Setting;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CustomerDashboardLanguageTest extends TestCase
{
    use RefreshDatabase;

    private const CONSOLE = 'https://console.servernet.cloud';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['pagecache.enabled' => true, 'billing.order_expiry_hours' => 24]);
    }

    public function test_review_flag_and_exact_translation_are_required_on_the_existing_route(): void
    {
        $this->actingAs($this->customer('owner'), 'customer');
        $this->get('/en/account?display=ru')->assertOk()->assertDontSee('pnl-language-scope', false)
            ->assertDontSee('display=ru', false);
        config(['international-market.customer_dashboard_locales' => ['ru', 'az']]);
        Lang::addLines(['birthday.notice' => ''], 'az');
        $this->get('/en/account?display=az')->assertOk()->assertDontSee('pnl-language-scope', false)
            ->assertDontSee('display=az', false)->assertSee('display=ru', false);
        foreach (['display%5B0%5D=ru', 'display=ru-RU', 'display=fr'] as $invalid) {
            $this->get('/en/account?'.$invalid)->assertOk()->assertDontSee('pnl-language-scope', false);
        }
        $this->get('/tr/account?display=ru')->assertOk()->assertDontSee('pnl-language-scope', false);
        $this->get('/ru/account')->assertNotFound();
        $this->get('/az/account')->assertNotFound();
        $this->post('/en/account?display=ru')->assertStatus(405);
        Http::assertNothingSent();
    }

    public function test_guest_keeps_the_preview_destination_without_showing_any_account_data(): void
    {
        config(['international-market.customer_dashboard_locales' => ['ru', 'az']]);
        foreach (['ru', 'az'] as $locale) {
            $path = '/en/account?display='.$locale;
            $this->get('https://servernet.cloud'.$path)->assertStatus(301)->assertRedirect(self::CONSOLE.$path);
            $this->get(self::CONSOLE.$path)->assertRedirect(self::CONSOLE.'/en/login')
                ->assertSessionHas('url.intended', self::CONSOLE.$path)
                ->assertDontSee('pnl-wrap', false);
        }
        Http::assertNothingSent();
    }

    public function test_existing_email_otp_returns_to_the_selected_dashboard_language(): void
    {
        config(['international-market.customer_dashboard_locales' => ['ru', 'az']]);
        Mail::fake();
        $customer = $this->customer('sign-in');
        $destination = self::CONSOLE.'/en/account?display=az';
        $this->get($destination)->assertRedirect(self::CONSOLE.'/en/login');
        $this->post(self::CONSOLE.'/en/login', ['method' => 'email', 'identifier' => $customer->email])
            ->assertRedirect(self::CONSOLE.'/en/login/code');
        Mail::assertSent(OtpMail::class, 1);
        $code = Mail::sent(OtpMail::class)->first()->code;
        $this->post(self::CONSOLE.'/en/login/verify', ['code' => $code])->assertRedirect($destination);
        $this->assertAuthenticatedAs($customer, 'customer');
        $this->get($destination)->assertOk()->assertSee(__('ui.pnl_dash_hi', [], 'az'));
        $this->assertSame('tr', $customer->fresh()->locale);
        Http::assertNothingSent();
    }

    public function test_disabled_sessions_cannot_use_the_preview(): void
    {
        config(['international-market.customer_dashboard_locales' => ['ru', 'az']]);
        $customer = $this->customer('revoked');
        $customer->forceFill(['session_version' => 2])->save();
        $this->actingAs($customer, 'customer')->getJson(self::CONSOLE.'/en/account?display=ru')
            ->assertForbidden()->assertJsonPath('error', 'session_revoked')->assertDontSee('pnl-wrap', false);
        $this->assertGuest('customer');
        Http::assertNothingSent();
    }

    public function test_switching_display_language_localizes_an_existing_birthday_notice_without_extending_it(): void
    {
        config(['international-market.customer_dashboard_locales' => ['ru', 'az']]);
        Setting::put('birthday_offer_enabled', '1');
        $customer = $this->customer('birthday');
        $reward = BirthdayReward::create(['customer_id' => $customer->id, 'cycle_year' => 2026, 'calendar' => 'gregorian',
            'profile_fingerprint' => str_repeat('f', 64), 'starts_at' => now()->subHour(),
            'expires_at' => now()->addHours(23), 'sms_status' => 'pending_pattern']);
        $this->actingAs($customer, 'customer');
        foreach (['ru', 'az'] as $locale) {
            $this->get(self::CONSOLE.'/en/account?display='.$locale)->assertOk()
                ->assertSee('data-birthday-notice="'.$reward->id.'"', false)
                ->assertSee(__('birthday.title', ['name' => __('birthday.friend', [], $locale)], $locale))
                ->assertSee(__('birthday.valid_until', [], $locale));
        }
        $this->assertDatabaseCount('birthday_rewards', 1);
        $this->assertTrue($reward->expires_at->equalTo($reward->fresh()->expires_at));
        $this->assertSame('pending_pattern', $reward->fresh()->sms_status);
        Http::assertNothingSent();
    }

    public function test_same_dashboard_uses_owned_invoices_activity_and_existing_money_routes_in_both_languages(): void
    {
        config([
            'international-market.customer_dashboard_locales' => ['ru', 'az'],
            'international-market.enabled_locales' => 'ru,az',
            'international-market.shared_public_pages' => ['ru' => ['domains'], 'az' => ['domains']],
        ]);
        $owner = $this->customer('owner');
        $other = $this->customer('other');
        $order = $this->order($owner, 'Owned starter plan');
        $anotherOrder = $this->order($other, 'Other customer confidential plan');
        Payment::create(['invoice_id' => $order->id, 'customer_id' => $owner->id, 'gateway' => 'synthetic',
            'currency_code' => 'EUR', 'amount' => 1299, 'status' => 'failed', 'error_message' => 'secret supplier diagnostic']);
        ActivityLog::create(['customer_id' => $owner->id, 'action' => 'login', 'actor' => 'customer',
            'description' => 'Signed in with email', 'ip' => '192.0.2.51']);
        ActivityLog::create(['customer_id' => $other->id, 'action' => 'login', 'actor' => 'customer',
            'description' => 'Signed in with email', 'ip' => '192.0.2.52']);

        $this->actingAs($owner, 'customer');
        foreach (['ru', 'az'] as $locale) {
            $response = $this->get(self::CONSOLE.'/en/account?display='.$locale)
                ->assertOk()->assertViewIs('account.home')->assertHeader('X-Cache', 'BYPASS')
                ->assertSee('Owned starter plan')->assertSee('€12.99')
                ->assertSee($order->number)->assertSee('192.0.2.51')
                ->assertDontSee($anotherOrder->number)->assertDontSee('192.0.2.52')
                ->assertDontSee('Other customer confidential plan')->assertDontSee('secret supplier diagnostic')
                ->assertSee(__('ui.pay_desc_invoice', ['n' => $order->number], $locale))
                ->assertSee(__('ui.act_login', ['channel' => __('ui.act_ch_email', [], $locale)], $locale))
                ->assertSee(__('conversion.checkout_recovery.failed_payment', [], $locale))
                ->assertSee(__('customer-dashboard.cycles.yearly', [], $locale));
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('noindex', (string) $response->headers->get('X-Robots-Tag'));
            $doc = $this->document($response->getContent());
            $this->assertSame('en', $doc->evaluate('string(/html/@lang)'));
            $this->assertSame($locale, $doc->evaluate('string(//section[@class="pnl-wrap"]/@lang)'));
            $this->assertSame(__('ui.pnl_dash_hi', [], $locale), $doc->evaluate('string(//h1[@class="dash-h"])'));
            $this->assertSame(4, $doc->query('//*[contains(concat(" ",normalize-space(@class)," ")," pnl-stat ")]')->length);
            foreach (['topbar-side', 'drawer-meta'] as $container) {
                $switcher = '//div[@class="'.$container.'"]/nav[@class="lang-links"]';
                $this->assertSame(5, $doc->query($switcher.'/a')->length);
                $this->assertSame(self::CONSOLE.'/en/account?display='.$locale, $doc->evaluate('string('.$switcher.'/a[@aria-current="page"]/@href)'));
                $this->assertSame(self::CONSOLE.'/tr/account', $doc->evaluate('string('.$switcher.'/a[@lang="tr"]/@href)'));
            }
            $this->assertSame(self::CONSOLE.'/en/logout', $doc->evaluate('string(//form[@class="pnl-signout" and @method="POST"]/@action)'));
            $this->assertSame(1, $doc->query('//form[@class="pnl-signout"]//input[@name="_token"]')->length);
            $this->assertSame(self::CONSOLE.'/en/account/invoices/'.$order->id,
                $doc->evaluate('string(//section[@aria-label="'.__('conversion.checkout_recovery.title', [], $locale).'"]//a/@href)'));
            $this->assertSame('https://servernet.cloud/'.$locale.'/domains', $doc->evaluate('string(//div[@class="dash-quick"]/a[1]/@href)'));
            $this->assertSame('en', app()->getLocale());
            $this->assertSame('tr', $owner->fresh()->locale);
        }
        $this->actingAs($other, 'customer')->get(self::CONSOLE.'/en/account?display=ru')->assertOk()
            ->assertSee('Other customer confidential plan')->assertDontSee('Owned starter plan')
            ->assertDontSee('192.0.2.51');
        $this->assertDatabaseCount('invoices', 2);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('services', 2);
        Http::assertNothingSent();
    }

    private function customer(string $label): Customer
    {
        return Customer::create(['email' => $label.'@example.test', 'password' => bcrypt('synthetic'),
            'status' => 'active', 'locale' => 'tr']);
    }

    private function order(Customer $customer, string $name): Invoice
    {
        $service = Service::create(['customer_id' => $customer->id, 'name' => $name, 'status' => 'pending',
            'cycle' => 'yearly', 'currency_code' => 'EUR', 'price' => 1299, 'provision_status' => 'none']);
        $invoice = Invoice::create(['customer_id' => $customer->id, 'service_id' => $service->id,
            'kind' => 'service', 'currency_code' => 'EUR', 'subtotal' => 1299, 'total' => 1299,
            'paid' => 0, 'status' => 'unpaid', 'issued_at' => now()->subHour(), 'due_at' => now()->addHour()]);
        $invoice->forceFill(['created_at' => now()->subHour()])->saveQuietly();

        return $invoice;
    }

    private function document(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        @$doc->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);

        return new DOMXPath($doc);
    }
}
