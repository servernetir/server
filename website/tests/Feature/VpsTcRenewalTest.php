<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\CloudPlan;
use App\Models\CloudProviderOperation;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Cloud\CloudPricingSnapshot;
use App\Services\Cloud\VpsTcCatalog;
use App\Services\Cloud\VpsTcRenewal;
use App\Services\Cloud\VpsTcPricing;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Tests\Support\NavasanRates;
use Tests\TestCase;

class VpsTcRenewalTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Support\VpsTcMoneyContractFixture;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-26 10:00:00');
        Http::preventStrayRequests();
        Mail::fake();
        NavasanRates::store();
        config(['services.vpstc' => ['base_url' => 'https://portal.vps.tc', 'username' => 'fixture-user', 'password' => 'fixture-password']]);
        foreach (['vpstc_currency' => 'TRY', 'cloud_margin_pct_vpstc' => '20', 'vpstc_supplier_tax_pct' => '20',
            'pricing_fx_fee_pct_vpstc' => '0', 'vpstc_fx_rate_toman' => '5000'] as $key => $value) {
            Setting::put($key, $value);
        }
        $snapshot = app(CloudPricingSnapshot::class);
        $snapshot->publish($snapshot->rates(), [], ['vpstc' => app(VpsTcPricing::class)->fingerprint()]);
        $this->mock(VpsTcCatalog::class)->shouldReceive('quote')->andReturn([
            'product_id' => '9', 'currency' => 'TRY', 'monthly_amount' => '100.00',
            'location_ref' => 'tr-istanbul', 'in_stock' => true,
            'setup_amount' => '0.00', 'total_amount' => '120.00', 'renewal_total_amount' => '120.00',
            'renewal_mode' => 'manual_invoice_deduplicated',
            'cost_eur_cents' => 300, 'setup_eur_cents' => 0,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function invoice(array $attrs = []): array
    {
        $customer = Customer::create(['email' => uniqid('renew').'@example.test', 'password' => 'x', 'status' => 'active', 'locale' => 'fa']);
        $plan = CloudPlan::create([
            'provider' => 'vpstc', 'provider_ref' => '9', 'provider_location' => 'tr-istanbul', 'location_code' => 'tr-istanbul',
            'public_name' => 'CV-2-4', 'slug' => uniqid('monthly'), 'vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40,
            'cost_eur_cents' => 300, 'price_eur_cents' => 360, 'price_irt' => 720000, 'is_active' => true, 'in_stock' => true,
        ]);
        $service = Service::create(array_replace([
            'customer_id' => $customer->id, 'name' => 'Monthly server', 'price' => 720000, 'tax_percent' => 0,
            'currency_code' => 'IRT', 'cycle' => 'monthly', 'billing_mode' => 'cycle', 'status' => 'active',
            'cloud_plan_id' => $plan->id, 'provision_status' => 'done', 'activated_at' => '2026-09-30', 'next_due_at' => '2026-10-30',
        ], $attrs));
        CloudInstance::create([
            'service_id' => $service->id, 'provider' => 'vpstc', 'provider_ref' => '301', 'location_code' => 'tr-istanbul',
            'image_key' => 'ubuntu-24.04', 'hostname' => 'sn-svc-'.$service->id, 'status' => 'running', 'ipv4' => '192.0.2.10',
            'meta' => ['vpstc_supplier_due_at' => '2026-10-30'],
        ]);
        $invoice = Invoice::create([
            'customer_id' => $customer->id, 'service_id' => $service->id, 'kind' => 'service', 'currency_code' => 'IRT',
            'subtotal' => 720000, 'tax' => 0, 'total' => 720000, 'paid' => 720000, 'status' => 'paid', 'paid_at' => now(), 'issued_at' => now(),
        ]);
        InvoiceItem::create(['invoice_id' => $invoice->id, 'title' => 'Monthly renewal', 'quantity' => 1,
            'unit_price' => 720000, 'line_total' => 720000, 'tax_amount' => 0,
            'marketing_context' => ['operation' => 'renewal', 'provider' => 'vpstc']]);
        return [$service, $invoice];
    }

    public function test_credit_below_the_gross_amount_blocks_new_and_renewal_checkout_without_spending(): void
    {
        [$service, $invoice] = $this->invoice();
        $invoice->update(['status' => 'unpaid', 'paid' => 0, 'paid_at' => null]);
        $this->mock(\App\Services\Cloud\VpsTcSales::class)->shouldReceive('enabled')->andReturn(true);
        $this->supplier(['https://portal.vps.tc/api/balance' => Http::response([
            'details' => ['currency' => 'TRY', 'acc_credit' => '119.99', 'acc_balance' => '1200.00'],
        ])]);
        $guard = \App\Services\Cloud\AezaRenewalReadiness::class;
        $this->assertFalse($guard::inspect($invoice->fresh()));
        $service->cloudInstance->delete();
        $service->update(['status' => 'pending', 'activated_at' => null]);
        $this->assertFalse($guard::inspect($invoice->fresh()));
        $this->assertCount(2, Http::recorded(fn ($request) => str_ends_with($request->url(), '/balance')));
        $this->supplier(['https://portal.vps.tc/api/balance' => Http::response([
            'details' => ['currency' => 'TRY', 'acc_credit' => '120.00', 'acc_balance' => '0.00'],
        ])]);
        $check = $guard::inspect($invoice->fresh());
        $this->assertTrue($check['binding']['initial']);
        $this->assertTrue($guard::stillMatches($invoice->fresh(), $check));
        $service->cloudPlan->update(['in_stock' => false]);
        $this->assertFalse($guard::stillMatches($invoice->fresh(), $check));
        $this->assertSame(0, CloudProviderOperation::count());
        $this->assertSame('unpaid', $invoice->fresh()->status);
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/order') || str_contains($r->url(), '/renew'));
    }

    public function test_local_off_does_not_hide_unresolved_supplier_stop(): void
    {
        [$service] = $this->invoice(['status' => 'suspended']);
        $service->cloudInstance->update(['status' => 'off']);
        $health = app(\App\Services\SystemHealth::class);
        $probe = new \ReflectionMethod($health, 'vpsTcPendingStop');
        $op = CloudProviderOperation::create(['operation_key' => hash('sha256', 'power-test'), 'provider' => 'vpstc',
            'action' => 'power', 'resource_ref' => '301', 'payload' => ['action' => 'stop'], 'state' => 'pending']);
        $this->assertSame('ok', $probe->invoke($health)['level']);
        Carbon::setTestNow(now()->addMinutes(16));
        $this->assertSame('fail', $probe->invoke($health)['level']);
        $this->assertSame('pending', $op->fresh()->state);
        $op->update(['state' => 'done']);
        $this->assertSame('ok', $probe->invoke($health)['level']);
        Http::assertNothingSent();
    }

    public function test_new_checkout_rejects_an_advanced_parent_before_receiving_money(): void
    {
        [$service, $invoice] = $this->invoice(['status' => 'suspended']);
        $invoice->update(['status' => 'unpaid', 'paid' => 0, 'paid_at' => null]);
        $this->supplier(['https://portal.vps.tc/api/service/301' => Http::response(['service' => [
            'id' => '301', 'total' => '100', 'billingcycle' => 'Monthly', 'next_due' => '2026-11-30', 'status' => 'Active',
        ]])]);
        $this->assertFalse(\App\Services\Cloud\AezaRenewalReadiness::inspect($invoice->fresh()));
        Http::assertSent(fn ($r) => $r->method() === 'GET' && str_ends_with($r->url(), '/service/301'));
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/renew') || str_contains($r->url(), '/credit'));
        $this->assertSame(0, CloudProviderOperation::count());
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
    }

    public function test_verified_parent_is_short_lived_and_bound_to_the_same_period(): void
    {
        [$service, $invoice] = $this->invoice();
        $invoice->update(['status' => 'unpaid', 'paid' => 0, 'paid_at' => null]);
        $this->supplier();
        $guard = \App\Services\Cloud\AezaRenewalReadiness::class;
        $check = $guard::inspect($invoice->fresh());
        $this->assertIsArray($check);
        $this->assertSame('vpstc', $check['binding']['provider']);
        $this->assertTrue($guard::stillMatches($invoice->fresh(), $check));
        $instance = $service->cloudInstance;
        $instance->update(['meta' => ['vpstc_supplier_due_at' => '2026-11-30']]);
        $this->assertFalse($guard::stillMatches($invoice->fresh(), $check));
        $instance->update(['meta' => ['vpstc_supplier_due_at' => '2026-10-30']]);
        Carbon::setTestNow(now()->addSeconds(31));
        $this->assertFalse($guard::stillMatches($invoice->fresh(), $check));
        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/renew') || str_contains($r->url(), '/credit'));
        $this->assertSame(0, CloudProviderOperation::count());
    }

    private function bill(string $status = 'Paid', string $sid = '301', string $total = '120.00'): array
    {
        return ['invoice' => ['id' => '777', 'currency' => 'TRY', 'status' => $status,
            'total' => $status === 'Paid' ? '0.00' : $total, 'credit' => $status === 'Paid' ? $total : '0.00',
            'subtotal' => '100.00', 'tax' => '20.00', 'tax2' => '0.00',
            'items' => [['type' => 'Hosting', 'item_id' => $sid, 'qty' => '1.00', 'linetotal' => '100.00']]]];
    }

    private function supplier(array $overrides = [], bool $advanced = true): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::preventStrayRequests();
        $service = fn ($due) => ['service' => ['id' => '301', 'total' => '100.00', 'billingcycle' => 'Monthly', 'next_due' => $due, 'status' => 'Active']];
        Http::fake($overrides + [
            'https://portal.vps.tc/api/login' => Http::response(['token' => 'fixture-token']),
            'https://portal.vps.tc/api/service/301' => function () use ($service, $advanced, $overrides) {
                static $reads = 0;
                $fundingCheck = isset($overrides['https://portal.vps.tc/api/invoice/777/credit']);
                return Http::response($service(++$reads > ($fundingCheck ? 2 : 1) && $advanced ? '2026-11-30' : '2026-10-30'));
            },
            'https://portal.vps.tc/api/balance' => Http::response(['details' => ['currency' => 'TRY', 'acc_credit' => '1000.00', 'acc_balance' => '0.00']]),
            'https://portal.vps.tc/api/invoice' => Http::response(['invoices' => []]),
            'https://portal.vps.tc/api/service/301/renew' => Http::response(['status' => true, 'invoice_id' => '777']),
            'https://portal.vps.tc/api/invoice/777' => Http::response($this->bill()),
        ]);
    }

    public function test_paid_pending_supplier_period_does_not_issue_another_renewal_invoice(): void
    {
        [$service, $invoice] = $this->invoice();
        app(VpsTcRenewal::class)->queue($service, $invoice);
        $this->assertNull(\App\Services\Billing\RenewalTerms::ensureInvoice($service));
        $this->artisan('services:renew-due')->expectsOutput('فاکتور تمدید صادرشده: 0')->assertSuccessful();
        $this->assertSame(1, Invoice::where('service_id', $service->id)->count());
        Http::assertNothingSent();
    }

    public function test_stale_scheduler_selection_cannot_invoice_an_already_advanced_period(): void
    {
        [$service, $invoice] = $this->invoice();
        $stale = Service::findOrFail($service->id);
        $service->update(['next_due_at' => '2026-11-30']);
        $this->assertNull(\App\Services\Billing\RenewalTerms::ensureInvoice($stale));
        $this->assertSame(1, Invoice::where('service_id', $service->id)->count());
        Http::assertNothingSent();
    }

    public function test_bank_reference_collision_settles_and_supplier_renewal_confirms_once(): void
    {
        [$service, $invoice] = $this->invoice();
        $invoice->update(['status' => 'unpaid', 'paid' => 0, 'paid_at' => null]);
        $oldInvoice = Invoice::create(['customer_id' => $service->customer_id, 'kind' => 'topup',
            'currency_code' => 'IRT', 'subtotal' => 100000, 'total' => 100000, 'paid' => 100000,
            'status' => 'paid', 'issued_at' => now()]);
        Payment::create(['invoice_id' => $oldInvoice->id, 'customer_id' => $service->customer_id,
            'gateway' => 'bank_transfer', 'currency_code' => 'IRT', 'amount' => 100000,
            'status' => 'paid', 'external_ref' => 'repeated-bank-reference']);
        $receipt = \App\Models\BankTransferReceipt::create(['customer_id' => $service->customer_id,
            'invoice_id' => $invoice->id, 'amount' => 720000, 'status' => 'pending',
            'reference' => 'repeated-bank-reference']);
        $this->supplier();
        $this->assertTrue(app(\App\Services\Billing\BankReceiptReviewer::class)->approve($receipt)['ok']);
        $this->assertSame('paid', $invoice->fresh()->status);
        $renewal = app(VpsTcRenewal::class);
        $this->assertTrue($renewal->process($invoice->fresh()));
        $this->assertTrue($renewal->process($invoice->fresh()));
        $this->assertSame('2026-11-30', $service->fresh()->next_due_at->toDateString());
        $this->assertSame(1, CloudProviderOperation::where('action', 'renew')->count());
        $this->assertSame(1, Payment::where('invoice_id', $invoice->id)->count());
    }

    public function test_queue_makes_no_supplier_request_and_preserves_local_period(): void
    {
        [$service, $invoice] = $this->invoice();
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $renewal->queue($service, $invoice);
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
        $this->assertTrue($renewal->pending($service->fresh()));
        $this->assertSame(1, CloudProviderOperation::where('action', 'renew')->count());
        Http::assertNothingSent();
    }

    public function test_paid_invoice_and_exact_supplier_period_confirmation_extend_once(): void
    {
        [$service, $invoice] = $this->invoice();
        $this->supplier();
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertTrue($renewal->process($invoice));
        $this->assertTrue($renewal->process($invoice));
        $this->assertSame('2026-11-30', $service->fresh()->next_due_at->toDateString());
        $this->assertFalse($renewal->pending($service->fresh()));
        $this->assertSame('done', CloudProviderOperation::where('action', 'renew')->sole()->state);
        Http::assertSentCount(7);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/service/301/renew'));
    }

    public function test_acknowledgement_without_due_advance_does_not_extend_local_period(): void
    {
        [$service, $invoice] = $this->invoice();
        $this->supplier(advanced: false);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
        $this->assertTrue($renewal->pending($service->fresh()));
        $this->assertSame('supplier_period_not_confirmed', CloudProviderOperation::where('action', 'renew')->sole()->payload['last_issue']);
    }

    public function test_lost_renew_response_never_submits_a_second_renewal(): void
    {
        [$service, $invoice] = $this->invoice();
        $attempts = 0;
        $this->supplier(['https://portal.vps.tc/api/service/301/renew' => function () use (&$attempts) {
            $attempts++;
            throw new ConnectionException('private-token');
        }]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $this->assertFalse($renewal->process($invoice));
        $this->assertSame('unknown', CloudProviderOperation::where('action', 'renew')->sole()->state);
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
        $this->assertSame(1, $attempts);
        Http::assertSentCount(4);
    }

    public function test_foreign_service_invoice_is_never_paid_or_used_as_renewal_proof(): void
    {
        [$service, $invoice] = $this->invoice();
        $this->supplier(['https://portal.vps.tc/api/invoice/777' => Http::response($this->bill('Unpaid', '302'))]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/credit'));
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
    }

    public function test_local_payment_revoked_during_provider_reads_cannot_reserve_a_renewal(): void
    {
        [$service, $invoice] = $this->invoice();
        $this->supplier(['https://portal.vps.tc/api/invoice' => function () use ($invoice) {
            Invoice::whereKey($invoice->id)->update(['status' => 'unpaid']);
            return Http::response(['invoices' => []]);
        }]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/renew') || str_ends_with($r->url(), '/credit'));
        $this->assertSame('prepared', CloudProviderOperation::where('action', 'renew')->sole()->state);
    }

    public function test_independently_advanced_subscription_never_consumes_credit(): void
    {
        [$service, $invoice] = $this->invoice();
        $this->supplier(['https://portal.vps.tc/api/invoice/777' => Http::response($this->bill('Unpaid'))]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/credit'));
        $this->assertSame('accepted', CloudProviderOperation::where('action', 'renew')->sole()->state);
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
    }

    public function test_exact_invoice_credit_is_applied_once_then_read_back(): void
    {
        [$service, $invoice] = $this->invoice();
        $this->supplier([
            'https://portal.vps.tc/api/invoice/777' => Http::sequence()->push($this->bill('Unpaid'))->push($this->bill()),
            'https://portal.vps.tc/api/invoice/777/credit' => Http::response(['status' => true]),
        ]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertTrue($renewal->process($invoice));
        $this->assertTrue($renewal->process($invoice));
        Http::assertSentCount(11);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/credit') && $r['amount'] === '120.00');
    }

    public function test_insufficient_credit_blocks_renew_before_financial_request(): void
    {
        [$service, $invoice] = $this->invoice();
        $this->supplier(['https://portal.vps.tc/api/balance' => Http::response(['details' => ['currency' => 'TRY', 'acc_credit' => '4.34']])]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/renew'));
        $this->assertSame('supplier_credit_required', CloudProviderOperation::where('action', 'renew')->sole()->payload['last_issue']);
    }

    public function test_nonmonthly_retail_cycle_and_unpaid_invoice_cannot_spend(): void
    {
        [$service, $invoice] = $this->invoice(['cycle' => 'annually']);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $invoice->update(['status' => 'unpaid', 'paid' => 0]);
        $this->assertFalse($renewal->process($invoice));
        Http::assertNothingSent();
    }

    public function test_payment_hook_does_not_claim_renewal_before_supplier_confirmation(): void
    {
        [$service, $invoice] = $this->invoice();
        $invoice->update(['status' => 'unpaid', 'paid' => 0]);
        $payment = Payment::create(['invoice_id' => $invoice->id, 'customer_id' => $service->customer_id,
            'gateway' => 'bale', 'currency_code' => 'IRT', 'amount' => 720000, 'status' => 'redirected']);
        $this->supplier(advanced: false);
        app(PaymentService::class)->settleConfirmed($payment, 'fixture-ref');
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
        $this->assertTrue(app(VpsTcRenewal::class)->pending($service->fresh()));
        $this->assertSame(1, CloudProviderOperation::where('action', 'renew')->count());
    }

    public function test_auto_renewed_supplier_period_never_buys_an_additional_month(): void
    {
        [$service, $invoice] = $this->invoice();
        $this->supplier(['https://portal.vps.tc/api/service/301' => Http::response(['service' => [
            'id' => '301', 'total' => '100.00', 'billingcycle' => 'Monthly', 'next_due' => '2026-11-30', 'status' => 'Active',
        ]])]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $this->assertSame('supplier_period_changed', CloudProviderOperation::where('action', 'renew')->sole()->payload['last_issue']);
        Http::assertNotSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/renew'));
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
    }

    public function test_second_paid_invoice_does_not_hide_or_deadlock_the_first_pending_period(): void
    {
        [$service, $invoice] = $this->invoice();
        $second = $invoice->replicate(['number']);
        $second->save();
        $item = $invoice->items()->sole()->replicate();
        $item->invoice_id = $second->id;
        $item->save();
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $renewal->queue($service->fresh(), $second);
        $this->assertSame($invoice->id, data_get($service->fresh()->provision_meta, 'vpstc_renewal.invoice_id'));
        $this->supplier();
        $this->assertTrue($renewal->process($invoice));
        $this->assertFalse($renewal->process($second));
        $this->assertSame('2026-11-30', $service->fresh()->next_due_at->toDateString());
        Http::assertSentCount(7);
    }

    public function test_ancillary_invoice_linked_to_a_server_does_not_buy_a_renewal(): void
    {
        [$service, $invoice] = $this->invoice();
        $invoice->items()->update(['marketing_context' => null]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $this->assertSame(0, CloudProviderOperation::where('action', 'renew')->count());
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
        Http::assertNothingSent();
    }

    public function test_account_change_or_parent_cancellation_blocks_any_renewal_request(): void
    {
        [$service, $invoice] = $this->invoice();
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        config(['services.vpstc.username' => 'another-account']);
        $this->assertFalse($renewal->process($invoice));
        config(['services.vpstc.username' => 'fixture-user']);
        CloudProviderOperation::create(['operation_key' => hash('sha256', 'cancel-test'), 'provider' => 'vpstc',
            'action' => 'cancel', 'resource_ref' => '301', 'state' => 'submitting', 'payload' => []]);
        $this->assertFalse($renewal->process($invoice));
        Http::assertNothingSent();
    }

    public function test_outer_payment_rollback_never_reaches_supplier(): void
    {
        [$service, $invoice] = $this->invoice();
        $invoice->update(['status' => 'unpaid', 'paid' => 0]);
        $payment = Payment::create(['invoice_id' => $invoice->id, 'customer_id' => $service->customer_id,
            'gateway' => 'credit', 'currency_code' => 'IRT', 'amount' => 720000, 'status' => 'redirected']);
        try {
            DB::transaction(function () use ($payment) {
                app(PaymentService::class)->settleConfirmed($payment, 'fixture-rollback');
                Http::assertNothingSent();
                throw new \RuntimeException('Rollback the caller transaction');
            });
        } catch (\RuntimeException $error) {
            $this->assertSame('Rollback the caller transaction', $error->getMessage());
        }
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame(0, CloudProviderOperation::where('action', 'renew')->count());
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
        Http::assertNothingSent();
    }

    public function test_existing_lifecycle_job_reconciles_paid_pending_period(): void
    {
        [$service, $invoice] = $this->invoice();
        app(VpsTcRenewal::class)->queue($service, $invoice);
        $this->artisan('services:lifecycle', ['--dry' => true])->assertSuccessful();
        Http::assertNothingSent();
        $this->supplier();
        $this->artisan('services:lifecycle')->assertSuccessful();
        $this->assertSame('2026-11-30', $service->fresh()->next_due_at->toDateString());
        $this->assertFalse(app(VpsTcRenewal::class)->pending($service->fresh()));
    }

    public function test_complimentary_policy_cannot_extend_a_prepaid_supplier_only_locally(): void
    {
        [$service] = $this->invoice();
        config(['billing.complimentary_services' => ['customer_id' => $service->customer_id,
            'customer_code' => $service->customer->code]]);
        try {
            app(\App\Services\Billing\ComplimentaryServices::class)->renew($service);
            $this->fail('The prepaid supplier renewal requires explicit financial review.');
        } catch (\Illuminate\Validation\ValidationException $error) {
            $this->assertArrayHasKey('renewal', $error->errors());
        }
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
        $this->assertSame(720000, (int) $service->fresh()->price);
        Http::assertNothingSent();
    }

    public function test_missing_verified_renewal_policy_never_submits_financial_request(): void
    {
        [$service, $invoice] = $this->invoice();
        $this->mock(VpsTcCatalog::class)->shouldReceive('quote')->andReturn([
            'monthly_amount' => '100.00', 'currency' => 'TRY', 'cost_eur_cents' => 300,
        ]);
        $this->supplier();
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $this->assertSame('supplier_renewal_contract_not_verified', CloudProviderOperation::where('action', 'renew')->sole()->payload['last_issue']);
        Http::assertNotSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/renew'));
    }

    public function test_zero_due_paid_supplier_bill_over_gross_cap_cannot_extend_retail_period(): void
    {
        [$service, $invoice] = $this->invoice();
        $bill = $this->bill();
        $bill['invoice'] = array_replace($bill['invoice'], ['total' => '0.00', 'credit' => '144.00',
            'subtotal' => '120.00', 'tax' => '24.00', 'grandtotal' => '144.00']);
        $this->supplier(['https://portal.vps.tc/api/invoice/777' => Http::response($bill)]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
        $this->assertSame('supplier_invoice_not_verified', CloudProviderOperation::where('action', 'renew')->sole()->payload['last_issue']);
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/credit'));
    }

    public function test_partially_credited_bill_only_applies_the_exact_verified_remaining_due(): void
    {
        [$service, $invoice] = $this->invoice();
        $unpaid = $this->bill('Unpaid');
        $unpaid['invoice'] = array_replace($unpaid['invoice'], ['total' => '60.00', 'credit' => '60.00', 'grandtotal' => '120.00']);
        $this->supplier([
            'https://portal.vps.tc/api/invoice/777' => Http::sequence()->push($unpaid)->push($this->bill()),
            'https://portal.vps.tc/api/invoice/777/credit' => Http::response(['status' => true]),
        ]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertTrue($renewal->process($invoice));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/credit') && $r['amount'] === '60.00');
        $this->assertSame('60.00', CloudProviderOperation::where('action', 'renew')->sole()->payload['credit_amount']);
    }

    public function test_unpaid_zero_due_waits_for_paid_proof_without_another_credit_debit(): void
    {
        [$service, $invoice] = $this->invoice();
        $bill = $this->bill(); $bill['invoice']['status'] = 'Unpaid';
        $this->supplier(['https://portal.vps.tc/api/invoice/777' => Http::response($bill)]);
        $renewal = app(VpsTcRenewal::class);
        $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/credit'));
    }

    public function test_existing_open_parent_invoice_even_when_mixed_blocks_new_renewal(): void
    {
        [$service, $invoice] = $this->invoice();
        $existing = $this->bill('Unpaid'); $existing['invoice']['id'] = '888';
        $existing['invoice']['items'][] = ['type' => 'Other', 'item_id' => '0', 'qty' => '1'];
        $this->supplier([
            'https://portal.vps.tc/api/invoice' => Http::response(['invoices' => [['id' => '888', 'status' => 'Unpaid']]]),
            'https://portal.vps.tc/api/invoice/888' => Http::response($existing),
            'https://portal.vps.tc/api/service/301' => Http::response(['service' => ['id' => '301', 'total' => '100.00',
                'billingcycle' => 'Monthly', 'next_due' => '2026-10-30', 'status' => 'Active']]),
        ]);
        $renewal = app(VpsTcRenewal::class); $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $this->assertFalse($renewal->process($invoice));
        $op = CloudProviderOperation::where('action', 'renew')->sole();
        $this->assertSame('prepared', $op->state);
        $this->assertSame('supplier_existing_invoice_needs_reconciliation', $op->payload['last_issue']);
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/renew') || str_ends_with($r->url(), '/credit'));
    }

    public function test_every_open_header_is_read_and_closed_headers_do_not_need_details(): void
    {
        [$service, $invoice] = $this->invoice();
        $unrelated = $this->bill('Unpaid', '302'); $unrelated['invoice']['id'] = '888';
        $this->supplier([
            'https://portal.vps.tc/api/invoice' => Http::response(['invoices' => [
                ['id' => '886', 'status' => 'Paid'], ['id' => '887', 'status' => 'Cancelled'], ['id' => '888', 'status' => 'Unpaid'],
            ], 'total_count' => '3']),
            'https://portal.vps.tc/api/invoice/888' => Http::response($unrelated),
        ]);
        $renewal = app(VpsTcRenewal::class); $renewal->queue($service, $invoice);
        $this->assertTrue($renewal->process($invoice));
        $this->assertTrue($renewal->process($invoice));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/invoice/888'));
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/invoice/886') || str_ends_with($r->url(), '/invoice/887'));
        $this->assertSame(1, Http::recorded(fn ($r) => str_ends_with($r->url(), '/renew'))->count());
    }

    public function test_incomplete_duplicate_unknown_or_unbounded_invoice_inventory_never_renews(): void
    {
        [$service, $invoice] = $this->invoice();
        $renewal = app(VpsTcRenewal::class); $renewal->queue($service, $invoice);
        $invalid = [
            ['invoices' => [], 'has_more' => true], ['invoices' => [], 'pagination' => ['page' => 1]],
            ['invoices' => [], 'total_count' => '1'], ['invoices' => ['id' => '888', 'status' => 'Paid']],
            ['invoices' => [['id' => '888', 'status' => 'Paid'], ['id' => '888', 'status' => 'Unpaid']]],
            ['invoices' => [['id' => '../888', 'status' => 'Unpaid']]],
            ['invoices' => [['id' => '888', 'status' => 'Refunded']]],
            ['invoices' => [['id' => '888', 'status' => 'Unpaid', 'merge_id' => '889']]],
            ['invoices' => array_map(fn ($id) => ['id' => (string) $id, 'status' => 'Unpaid'], range(1, 33))],
        ];
        foreach ($invalid as $inventory) {
            $this->supplier(['https://portal.vps.tc/api/invoice' => Http::response($inventory)]);
            $this->assertFalse($renewal->process($invoice));
            $this->assertSame('prepared', CloudProviderOperation::where('action', 'renew')->sole()->state);
            Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/renew') || str_ends_with($r->url(), '/credit'));
        }
        $this->supplier(['https://portal.vps.tc/api/invoice' => Http::response([], 500)]);
        $this->assertFalse($renewal->process($invoice));
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/renew'));
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
    }

    public function test_unreadable_or_mismatched_open_invoice_details_never_renew(): void
    {
        [$service, $invoice] = $this->invoice();
        $renewal = app(VpsTcRenewal::class); $renewal->queue($service, $invoice);
        $valid = $this->bill('Unpaid', '302')['invoice']; $valid['id'] = '888';
        foreach ([['id' => '889'], ['status' => 'Paid'], ['items' => []], ['items' => 'Array'],
            ['items' => [['type' => 'Hosting', 'item_id' => '302', 'qty' => 'Array']]]] as $change) {
            $this->supplier([
                'https://portal.vps.tc/api/invoice' => Http::response(['invoices' => [['id' => '888', 'status' => 'Unpaid']]]),
                'https://portal.vps.tc/api/invoice/888' => Http::response(['invoice' => array_replace($valid, $change)]),
            ]);
            $this->assertFalse($renewal->process($invoice));
            Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/renew') || str_ends_with($r->url(), '/credit'));
        }
    }

    public function test_blank_balance_currency_requires_fresh_anchor_for_both_reserve_and_credit(): void
    {
        [$service, $invoice] = $this->invoice();
        $proofResponses = $this->reviewedMoneyContract();
        $snapshot = app(CloudPricingSnapshot::class);
        $snapshot->publish($snapshot->rates(), [], ['vpstc' => app(VpsTcPricing::class)->fingerprint()]);
        $this->supplier([
            'https://portal.vps.tc/api/balance' => Http::response(['details' => ['currency' => '', 'acc_credit' => '1000.00']]),
            'https://portal.vps.tc/api/invoice/777' => Http::sequence()->push($this->bill('Unpaid'))->push($this->bill()),
            'https://portal.vps.tc/api/invoice/777/credit' => Http::response(['status' => true]),
        ] + $proofResponses);
        $renewal = app(VpsTcRenewal::class); $renewal->queue($service, $invoice);
        $this->assertTrue($renewal->process($invoice), json_encode(CloudProviderOperation::where('action', 'renew')->sole()->payload));
        $this->assertSame('2026-11-30', $service->fresh()->next_due_at->toDateString());
        $this->assertSame(2, Http::recorded(fn ($r) => str_ends_with($r->url(), '/invoice/9001'))->count());
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/credit') && $r['amount'] === '120.00');
    }

    public function test_missing_changed_account_or_stale_anchor_proof_blocks_blank_currency_renewal(): void
    {
        [$service, $invoice] = $this->invoice();
        $proofResponses = $this->reviewedMoneyContract();
        $renewal = app(VpsTcRenewal::class); $renewal->queue($service, $invoice);
        foreach (['missing', 'account', 'anchor'] as $failure) {
            $this->saveMoneyContract();
            if ($failure === 'missing') { Setting::putSecret(\App\Services\Cloud\VpsTcMoneyContract::KEY, null); }
            if ($failure === 'account') {
                $this->moneyProof['account_fingerprint'] = str_repeat('b', 64); $this->saveMoneyContract();
                $this->moneyProof['account_fingerprint'] = app(\App\Services\Cloud\VpsTcApi::class)->accountFingerprint();
            }
            if ($failure === 'anchor') { $this->moneyAnchorService['name'] = 'Changed service identity'; }
            $snapshot = app(CloudPricingSnapshot::class);
            $snapshot->publish($snapshot->rates(), [], ['vpstc' => app(VpsTcPricing::class)->fingerprint()]);
            $this->supplier(['https://portal.vps.tc/api/balance' => Http::response(['details' => ['currency' => '', 'acc_credit' => '1000.00']])] + $proofResponses);
            $this->assertFalse($renewal->process($invoice));
            $this->assertSame('supplier_credit_required', CloudProviderOperation::where('action', 'renew')->sole()->payload['last_issue']);
            Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/renew') || str_ends_with($r->url(), '/credit'));
        }
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
    }

    public function test_anchor_changed_between_reservation_and_credit_is_not_reused(): void
    {
        [$service, $invoice] = $this->invoice();
        $proofResponses = $this->reviewedMoneyContract();
        $snapshot = app(CloudPricingSnapshot::class);
        $snapshot->publish($snapshot->rates(), [], ['vpstc' => app(VpsTcPricing::class)->fingerprint()]);
        $balances = 0;
        $this->supplier([
            'https://portal.vps.tc/api/balance' => function () use (&$balances) {
                if (++$balances === 2) { $this->moneyAnchorService['name'] = 'Changed reviewed service'; }
                return Http::response(['details' => ['currency' => '', 'acc_credit' => '1000.00']]);
            },
            'https://portal.vps.tc/api/invoice/777' => Http::response($this->bill('Unpaid')),
        ] + $proofResponses);
        $renewal = app(VpsTcRenewal::class); $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $this->assertSame('accepted', CloudProviderOperation::where('action', 'renew')->sole()->state);
        $this->assertSame(1, Http::recorded(fn ($r) => str_ends_with($r->url(), '/renew'))->count());
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/credit'));
        $this->assertSame('2026-10-30', $service->fresh()->next_due_at->toDateString());
    }

    public function test_parent_cancel_recorded_during_invoice_search_blocks_final_renewal_claim(): void
    {
        [$service, $invoice] = $this->invoice();
        $this->supplier(['https://portal.vps.tc/api/invoice' => function () {
            CloudProviderOperation::create(['operation_key' => hash('sha256', 'cancel-during-renew-check'), 'provider' => 'vpstc',
                'action' => 'cancel', 'resource_ref' => '301', 'state' => 'submitting', 'payload' => []]);
            return Http::response(['invoices' => []]);
        }]);
        $renewal = app(VpsTcRenewal::class); $renewal->queue($service, $invoice);
        $this->assertFalse($renewal->process($invoice));
        $this->assertSame('renewal_context_changed', CloudProviderOperation::where('action', 'renew')->sole()->payload['last_issue']);
        Http::assertNotSent(fn ($r) => str_ends_with($r->url(), '/renew') || str_ends_with($r->url(), '/credit'));
    }
    private function prepaidN8n(): array
    {
        Carbon::setTestNow('2026-10-28 10:00:00');
        [$service, $invoice] = $this->invoice(['cycle' => 'quarterly', 'next_due_at' => '2026-12-30',
            'provision_meta' => ['application' => 'n8n']]);
        $invoice->update(['subtotal' => 2160000, 'total' => 2160000, 'paid' => 2160000]);
        $invoice->items()->first()->update(['unit_price' => 2160000, 'line_total' => 2160000,
            'marketing_context' => ['operation' => 'purchase', 'provider' => 'vpstc', 'billing_cycle' => 'quarterly']]);
        return [$service, $invoice];
    }

    public function test_managed_n8n_prepaid_term_renews_supplier_once_without_extending_customer_term(): void
    {
        [$service] = $this->prepaidN8n();
        $this->supplier();
        $renewal = app(VpsTcRenewal::class);
        $this->assertFalse($renewal->applies($service));
        $this->assertTrue($renewal->retainManagedN8n($service));
        $this->assertSame('2026-12-30', $service->fresh()->next_due_at->toDateString());
        $this->assertSame('2026-11-30', data_get($service->cloudInstance->fresh()->meta, 'vpstc_supplier_due_at'));
        $this->assertFalse($renewal->retainManagedN8n($service));
        $this->assertSame(1, CloudProviderOperation::where('action', 'renew')->count());
        $this->assertCount(1, Http::recorded(fn ($request) => str_ends_with($request->url(), '/renew')));
    }

    public function test_managed_n8n_supplier_timeout_never_buys_the_same_period_twice(): void
    {
        [$service] = $this->prepaidN8n();
        $this->supplier(['https://portal.vps.tc/api/service/301/renew' => fn () => throw new ConnectionException('timeout')]);
        $renewal = app(VpsTcRenewal::class);
        $this->assertFalse($renewal->retainManagedN8n($service));
        $this->assertFalse($renewal->retainManagedN8n($service));
        $this->assertSame(1, CloudProviderOperation::where('action', 'renew')->count());
        $calls = Http::recorded(fn ($r) => str_ends_with($r->url(), '/renew'));
        // Connection failures may not be recorded by the HTTP fake. The durable claim is authoritative.
        $this->assertLessThanOrEqual(1, $calls->count());
        $this->assertSame('unknown', CloudProviderOperation::where('action', 'renew')->sole()->state);
        $this->assertSame('2026-12-30', $service->fresh()->next_due_at->toDateString());
    }

    public function test_managed_n8n_does_not_retain_unpaid_expired_or_cancelled_terms(): void
    {
        [$service, $invoice] = $this->prepaidN8n();
        $invoice->update(['status' => 'unpaid', 'paid' => 0]);
        $this->assertFalse(app(VpsTcRenewal::class)->retainManagedN8n($service));
        $service->update(['next_due_at' => '2026-10-28']);
        $this->assertFalse(app(VpsTcRenewal::class)->retainManagedN8n($service));
        $service->update(['status' => 'cancelled', 'next_due_at' => '2026-12-30']);
        $this->assertFalse(app(VpsTcRenewal::class)->retainManagedN8n($service));
        $this->assertSame(0, CloudProviderOperation::count());
        Http::assertNothingSent();
    }

}
