<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Server;
use App\Models\Service;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class HostingDeliveryTest extends TestCase
{
    use RefreshDatabase;
    use SeedsCatalogPricing;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        $this->seedCatalogPricing();
        Server::create([
            'name' => 'WHM test', 'type' => 'whm', 'hostname' => 'whm.test',
            'country' => 'DE', 'port' => 2087, 'username' => 'root', 'api_token' => 'TESTTOKEN',
            'status' => 'active', 'active_accounts' => 0,
        ]);
        Product::updateOrCreate(['slug' => 'python-1'], [
            'group' => 'python', 'category' => 'shared', 'name' => 'PY-5', 'name_en' => 'PY-5',
            'requires_domain' => true, 'currency_code' => 'IRT', 'plan' => 'sn_python_1',
            'cycle' => 'monthly', 'base_price_eur' => '4.00', 'base_setup_eur' => '0',
            'price' => 400000, 'setup_fee' => 0, 'tax_percent' => 10, 'is_active' => true,
        ]);
        \App\Services\CatalogPricing::forget();
    }

    public static function languages(): array
    {
        return array_map(fn ($language) => [$language], ['fa', 'en', 'tr', 'fr', 'ru', 'az', 'ar']);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('languages')]
    public function test_checkout_waits_for_payment_and_creates_only_one_account(string $language): void
    {
        Http::fake([
            '*/json-api/accountsummary*' => Http::response(['metadata' => ['result' => 0, 'reason' => 'account does not exist']]),
            '*/json-api/createacct*' => Http::response(['metadata' => ['result' => 1], 'data' => ['ip' => '192.0.2.1']]),
            '*/json-api/start_autossl_check_for_one_user*' => Http::response(['metadata' => ['result' => 1]]),
        ]);
        $customer = Customer::create([
            'email' => 'fixture@example.test', 'phone' => '09121000000', 'password' => 'x',
            'status' => 'active', 'locale' => 'en',
        ]);
        $pilot = in_array($language, \App\Support\InternationalMarket::PILOT_LOCALES, true);
        $prefix = $pilot ? '/en' : ($language === 'fa' ? '' : '/'.$language);
        $url = 'https://servernet.cloud'.$prefix.'/order/python-1'.($pilot ? '?panel_lang='.$language : '');
        $summary = $this->get($url)->assertOk();
        $target = $this->get($summary->viewData('defaultRow')['href'])->assertRedirect()->headers->get('Location');
        $this->assertGuest('customer');
        $redirect = $this->get($target)->assertStatus(302);
        $login = parse_url((string) $redirect->headers->get('Location'));
        self::assertSame('console.servernet.cloud', $login['host'] ?? null);
        self::assertSame($prefix.'/login', $login['path'] ?? null);
        parse_str($login['query'] ?? '', $display);
        self::assertSame($pilot ? $language : ($language === 'en' ? 'en' : null), $display['panel_lang'] ?? null);
        $intended = (string) session('url.intended');
        self::assertSame('console.servernet.cloud', parse_url($intended, PHP_URL_HOST));
        self::assertSame($prefix.'/account/order/python-1', parse_url($intended, PHP_URL_PATH));
        parse_str((string) parse_url($intended, PHP_URL_QUERY), $saved);
        parse_str((string) parse_url($target, PHP_URL_QUERY), $sent);
        self::assertTrue($saved == $sent, 'The signed order must survive guest login.');
        $this->actingAs($customer, 'customer');
        $this->get($intended)->assertOk()->assertSee('lang="'.$language.'"', false)->assertViewHas('handoffCycle', 'monthly');
        $this->post($prefix.'/account/order/python-1', [
            'cycle' => 'monthly', 'country' => 'DE', 'domain_mode' => 'have', 'domain' => 'demo-site.test',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $service = Service::sole();
        $this->assertSame('pending', $service->status);
        $this->assertSame('whm', $service->server->type);
        $invoice = Invoice::where('service_id', $service->id)->sole();
        $this->assertSame('unpaid', $invoice->status);
        $this->artisan('provision:run')->assertSuccessful();
        Http::assertNothingSent();

        $payment = Payment::create([
            'invoice_id' => $invoice->id, 'customer_id' => $customer->id, 'gateway' => 'bale',
            'currency_code' => 'IRT', 'amount' => $invoice->total, 'status' => 'redirected', 'external_ref' => 'fixture',
        ]);
        $settle = app(PaymentService::class);
        $settle->settleConfirmed($payment, 'TEST-1');
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('awaiting_provision', $service->refresh()->status);
        $this->assertSame('pending', $service->provision_status);
        $this->artisan('provision:run')->assertSuccessful();
        $settle->settleConfirmed($payment->fresh(), 'TEST-1');
        $this->artisan('provision:run')->assertSuccessful();
        $this->assertSame('active', $service->refresh()->status);
        $this->assertSame('done', $service->provision_status);
        $this->assertSame(1, $service->server->active_accounts);
        $this->assertCount(1, Http::recorded(fn ($request) => str_contains($request->url(), '/json-api/createacct')));
    }

    public function test_legacy_backup_and_directadmin_rows_can_never_receive_whm(): void
    {
        foreach (['backup' => 'shared', 'reseller-directadmin' => 'reseller'] as $family => $category) {
            $product = new Product([
                'slug' => $family.'-3', 'group' => $family, 'category' => $category,
                'plan' => 'fixture', 'is_active' => true, 'server_id' => Server::where('type', 'whm')->firstOrFail()->id,
            ]);
            $this->assertTrue(\App\Support\HostingCheckout::managed($product));
            $this->assertSame([], $product->availableCountries());
            $this->assertNull($product->pickOrderServer('DE'));
        }
    }
}
