<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Services\Billing\BillingLifecycleActions;
use App\Services\Notify\CustomerNotifier;
use App\Services\Payment\PaymentService;
use App\Services\Provisioning\ProvisioningService;
use App\Services\Provisioning\ProvisionResult;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ImmediatePaidRestorationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Real commits exercise afterCommit. Rebuild only the isolated test DB;
        // no test-wide transaction or migration rollback is used by this class.
        $this->assertTrue(app()->environment('testing'));
        $this->artisan('migrate:fresh')->assertSuccessful();
        Carbon::setTestNow('2026-12-01 17:33:10');
        Http::preventStrayRequests();
        Http::fake();
        Mail::fake();
        $this->app->instance(CustomerNotifier::class, \Mockery::spy(CustomerNotifier::class));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    private function order(array $attributes = [], int $amount = 7667000): array
    {
        $customer = Customer::create(['email' => uniqid('restore').'@example.test',
            'password' => 'x', 'status' => 'active', 'locale' => 'fa']);
        $service = Service::create($attributes + [
            'customer_id' => $customer->id, 'name' => 'Quarterly hosting',
            'cycle' => 'quarterly', 'billing_mode' => 'cycle', 'currency_code' => 'IRT',
            'price' => 7667000, 'tax_percent' => 0, 'status' => 'suspended',
            'provision_status' => 'done', 'activated_at' => '2026-10-05',
            'next_due_at' => '2026-11-05', 'suspended_at' => '2026-11-05 20:30:14',
            'provision_meta' => ['billing_suspend' => ['confirmed_at' => '2026-11-05T20:30:14Z']],
        ]);
        $invoice = Invoice::create(['customer_id' => $customer->id, 'service_id' => $service->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'subtotal' => 7667000,
            'total' => 7667000, 'paid' => 0, 'status' => 'unpaid']);
        $payment = Payment::create(['customer_id' => $customer->id, 'invoice_id' => $invoice->id,
            'gateway' => 'bale', 'currency_code' => 'IRT', 'amount' => $amount, 'status' => 'redirected']);

        return [$service, $invoice, $payment];
    }

    private function provisioner(): \Mockery\MockInterface
    {
        $mock = \Mockery::mock(ProvisioningService::class);
        $this->app->instance(ProvisioningService::class, $mock);

        return $mock;
    }

    public function test_quarterly_payment_restores_immediately_and_duplicates_do_not_extend_or_restore_twice(): void
    {
        [$service, $invoice, $payment] = $this->order();
        $staleSchedulerSelection = $service->fresh();
        $provisioner = $this->provisioner();
        $provisioner->shouldReceive('unsuspend')->once()->withArgs(function ($s) use ($invoice) {
            $this->assertSame(0, DB::transactionLevel());
            $this->assertSame('paid', $invoice->fresh()->status);
            $this->assertSame('suspended', $s->fresh()->status);

            return true;
        })->andReturn(ProvisionResult::success(null, null, null));
        $this->assertTrue(app(PaymentService::class)->settleConfirmed($payment, 'confirmed')->ok);
        $this->assertSame('active', $service->fresh()->status);
        $this->assertNull($service->fresh()->suspended_at);
        $this->assertSame('2027-02-05', $service->fresh()->next_due_at->toDateString());
        // Use the original unpaid model to exercise a repeated callback's DB guard.
        app(PaymentService::class)->settleConfirmed($payment, 'confirmed');
        BillingLifecycleActions::restorePaid($staleSchedulerSelection, $provisioner);
        $this->assertSame('2027-02-05', $service->fresh()->next_due_at->toDateString());
        $this->assertSame(1, ActivityLog::ofService($service->id)->where('action', 'reactivate')->count());
        app(CustomerNotifier::class)->shouldHaveReceived('templated')
            ->withArgs(fn ($customer, $key) => $key === 'reactivated')->once();
    }

    public function test_outer_transaction_defers_restoration_until_commit(): void
    {
        [$service, , $payment] = $this->order();
        $this->provisioner()->shouldReceive('unsuspend')->once()->andReturnUsing(function () {
            $this->assertSame(0, DB::transactionLevel());

            return ProvisionResult::success(null, null, null);
        });
        DB::beginTransaction();
        app(PaymentService::class)->settleConfirmed($payment, 'confirmed');
        $this->assertSame('suspended', $service->fresh()->status);
        DB::commit();
        $this->assertSame('active', $service->fresh()->status);
    }

    public function test_outer_rollback_never_contacts_the_server(): void
    {
        [$service, $invoice, $payment] = $this->order();
        $this->provisioner()->shouldNotReceive('unsuspend');
        DB::beginTransaction();
        app(PaymentService::class)->settleConfirmed($payment, 'confirmed');
        DB::rollBack();
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame('suspended', $service->fresh()->status);
    }

    public function test_partial_payment_does_not_restore(): void
    {
        [$service, , $payment] = $this->order(amount: 1000);
        $this->provisioner()->shouldNotReceive('unsuspend');
        app(PaymentService::class)->settleConfirmed($payment, 'confirmed');
        $this->assertSame('suspended', $service->fresh()->status);
    }

    public function test_staff_suspension_survives_full_payment(): void
    {
        [$service, , $payment] = $this->order(['provision_meta' => ['staff_suspend' => ['confirmed_at' => now()->toIso8601String()]]]);
        $this->provisioner()->shouldNotReceive('unsuspend');
        app(PaymentService::class)->settleConfirmed($payment, 'confirmed');
        $this->assertSame('suspended', $service->fresh()->status);
    }

    public function test_another_outstanding_invoice_prevents_restoration(): void
    {
        [$service, , $payment] = $this->order();
        Invoice::create(['customer_id' => $service->customer_id, 'service_id' => $service->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'subtotal' => 10, 'total' => 10,
            'paid' => 0, 'status' => 'overdue']);
        $this->provisioner()->shouldNotReceive('unsuspend');
        app(PaymentService::class)->settleConfirmed($payment, 'confirmed');
        $this->assertSame('suspended', $service->fresh()->status);
    }

    public function test_server_failure_keeps_payment_settled_and_scheduler_retries_after_backoff(): void
    {
        [$service, $invoice, $payment] = $this->order();
        $this->provisioner()->shouldReceive('unsuspend')->twice()->andReturn(
            ProvisionResult::fail('temporary outage'), ProvisionResult::success(null, null, null));
        $this->assertTrue(app(PaymentService::class)->settleConfirmed($payment, 'confirmed')->ok);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('suspended', $service->fresh()->status);
        $this->artisan('services:lifecycle')->assertSuccessful();
        Carbon::setTestNow(now()->addMinutes(16));
        $this->artisan('services:lifecycle')->assertSuccessful();
        $this->assertSame('active', $service->fresh()->status);
        $this->assertSame('2027-02-05', $service->fresh()->next_due_at->toDateString());
    }

    public function test_provider_exception_does_not_undo_payment_or_falsely_activate(): void
    {
        [$service, $invoice, $payment] = $this->order();
        $this->provisioner()->shouldReceive('unsuspend')->once()->andThrow(new \RuntimeException('timeout'));
        $this->assertTrue(app(PaymentService::class)->settleConfirmed($payment, 'confirmed')->ok);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('suspended', $service->fresh()->status);
        $this->assertSame(0, ActivityLog::ofService($service->id)->where('action', 'reactivate')->count());
    }

    public function test_manual_result_does_not_falsely_activate(): void
    {
        [$service, , $payment] = $this->order();
        $this->provisioner()->shouldReceive('unsuspend')->once()->andReturn(ProvisionResult::manual('operator required'));
        app(PaymentService::class)->settleConfirmed($payment, 'confirmed');
        $this->assertSame('suspended', $service->fresh()->status);
    }

    public function test_concurrent_restoration_is_deferred_to_the_existing_worker(): void
    {
        [$service, , $payment] = $this->order();
        $lock = Cache::lock('billing-paid-restoration:'.$service->id, 300);
        $this->assertTrue($lock->get());
        $provisioner = $this->provisioner();
        $provisioner->shouldReceive('unsuspend')->once()->andReturn(ProvisionResult::success(null, null, null));
        app(PaymentService::class)->settleConfirmed($payment, 'confirmed');
        $this->assertSame('suspended', $service->fresh()->status);
        $lock->release();
        $this->assertSame('confirmed', BillingLifecycleActions::restorePaid($service, $provisioner));
    }

    public function test_pending_supplier_confirmation_prevents_restoration(): void
    {
        [$service, $invoice] = $this->order(['provision_meta' => ['vpstc_renewal' => ['invoice_id' => 999]]]);
        $invoice->update(['status' => 'paid', 'paid' => $invoice->total]);
        $this->provisioner()->shouldNotReceive('unsuspend');
        BillingLifecycleActions::afterPayment($invoice);
        $this->assertSame('suspended', $service->fresh()->status);
    }
}
