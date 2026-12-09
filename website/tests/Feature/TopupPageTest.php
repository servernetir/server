<?php

namespace Tests\Feature;

use App\Http\Controllers\Account\PaymentController;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Top-up page (owner request, 9 Dec 2026): redesigned page, 200,000 toman
 * minimum, and the hand-off back to the hourly order that sent the customer.
 */
class TopupPageTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $locale = 'fa'): Customer
    {
        return Customer::create([
            'email' => 'topup-'.uniqid().'@example.test', 'phone' => '0912'.random_int(1000000, 9999999),
            'password' => 'test-password', 'status' => 'active', 'locale' => $locale,
        ]);
    }

    public function test_the_toman_minimum_is_two_hundred_thousand_on_both_sides(): void
    {
        $c = $this->customer();

        $this->actingAs($c, 'customer')->post('/account/topup', ['amount' => 199_999])
            ->assertSessionHasErrors('amount');
        $this->assertSame(0, Invoice::where('customer_id', $c->id)->count());

        $this->actingAs($c, 'customer')->post('/account/topup', ['amount' => 200_000])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(200_000, (int) Invoice::where('customer_id', $c->id)->where('kind', 'topup')->value('total'));
    }

    public function test_the_page_states_the_new_minimum_in_every_language_file(): void
    {
        $fa = require base_path('lang/fa/ui.php');
        $this->assertStringContainsString('۲۰۰٬۰۰۰', $fa['top_min_note']);
        $this->assertStringNotContainsString('۱٬۰۰۰ تومان', $fa['top_min_note']);

        $keys = array_keys(require base_path('lang/fa/topup.php'));
        foreach (['en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            $this->assertSame($keys, array_keys(require base_path("lang/{$locale}/topup.php")), $locale);
        }
    }

    public function test_the_page_renders_presets_and_prefills_the_order_shortfall(): void
    {
        $c = $this->customer();
        $html = $this->actingAs($c, 'customer')
            ->get('/account/topup?return='.urlencode('/account/cloud-store?plan=cv-1&billing_mode=hourly').'&need=12345')
            ->assertOk()->getContent();

        $this->assertStringContainsString('data-tu-form', $html);
        $this->assertStringContainsString('data-min="200000"', $html);
        $this->assertStringContainsString('data-tu-order', $html);
        $this->assertStringContainsString('href="/account/cloud-store?plan=cv-1&amp;billing_mode=hourly"', $html);
        // A shortfall under the minimum is raised to the minimum.
        $this->assertStringContainsString('id="amount" value="200000"', $html);
        $this->assertStringNotContainsString('topup.', $html, 'no raw translation key');
        $this->assertSame('/account/cloud-store?plan=cv-1&billing_mode=hourly', session('topup_return'));
    }

    public function test_unsafe_return_targets_are_ignored(): void
    {
        foreach (['https://evil.test/account/cloud-store', '//evil.test/account/x', '/\\evil.test',
            '/account/topup', '/login', 'javascript:alert(1)', "/account/cloud-store\nx"] as $bad) {
            $this->assertNull(PaymentController::safeReturnPath($bad), $bad);
        }
        $this->assertSame('/en/account/cloud-store?x=1', PaymentController::safeReturnPath('/en/account/cloud-store?x=1'));

        $html = $this->actingAs($this->customer(), 'customer')
            ->get('/account/topup?return='.urlencode('https://evil.test/'))->assertOk()->getContent();
        $this->assertStringNotContainsString('evil.test', $html);
        $this->assertStringNotContainsString('data-tu-order', $html);
    }

    public function test_euro_locales_keep_their_own_minimum_and_currency(): void
    {
        Http::fake();
        Setting::put('pricing_rate_override', '100000');
        $c = $this->customer('en');
        $html = $this->actingAs($c, 'customer')->get('/en/account/topup')->assertOk()->getContent();
        $this->assertStringContainsString('data-min="5"', $html);
        $this->assertStringContainsString('€5', $html);
        $this->assertStringNotContainsString('Toman', $html);
    }
}
