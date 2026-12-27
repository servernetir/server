<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Notify\AdminNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

use App\Console\Commands\AezaPaidRenewals;
use App\Models\CloudProviderOperation as Operation;

class AezaPaidRenewalsTest extends TestCase
{
    use RefreshDatabase;

    private int $posts = 0;
    private bool $advanced = false;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-05 06:00:00');
        Setting::putSecret('aeza_api_token', 'fixture-only');
        config(['billing.internal_service_ids' => []]);
        Mail::fake();
        Cache::flush();
        Http::swap(new Factory);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function service(string $due, array $attributes = []): Service
    {
        $customer = Customer::create(['name' => 'Watch fixture',
            'email' => uniqid('watch-').'@example.test', 'password' => 'fixture-only', 'status' => 'active']);
        CloudLocation::firstOrCreate(['code' => 'de-fixture'], ['country' => 'DE', 'city' => 'Fixture']);
        $plan = CloudPlan::firstOrCreate(['provider' => 'aeza', 'provider_ref' => 'fixture-plan',
            'location_code' => 'de-fixture'], ['provider_location' => 'fixture-location',
            'public_name' => 'Fixture', 'slug' => 'fixture', 'vcpu' => 2, 'ram_mb' => 4096,
            'disk_gb' => 50, 'disk_type' => 'ssd', 'price_irt' => 100000, 'is_active' => true, 'in_stock' => true]);
        $service = Service::create(array_merge(['customer_id' => $customer->id, 'name' => 'Watch fixture',
            'currency_code' => 'IRT', 'price' => 100000, 'cycle' => 'monthly', 'billing_mode' => 'cycle',
            'activated_at' => now()->subMonth(), 'next_due_at' => $due,
            'cloud_plan_id' => $plan->id, 'status' => 'active', 'provision_status' => 'done'], $attributes));
        CloudInstance::create(['service_id' => $service->id, 'provider' => 'aeza',
            'provider_ref' => (string) (900000 + $service->id), 'status' => 'running', 'meta' => []]);

        return $service->fresh();
    }

    private function fixture(array $changes = [], bool $timeout = false): Invoice
    {
        $s = $this->service('2027-01-06');
        $s->cloudPlan->forceFill(['cost_eur_cents' => 500])->save();
        $s->cloudInstance->forceFill(['ipv4' => '192.0.2.1'])->save();
        $bill = Invoice::create(['customer_id' => $s->customer_id, 'service_id' => $s->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'subtotal' => 100000, 'tax' => 0,
            'total' => 100000, 'paid' => 100000, 'status' => 'paid', 'issued_at' => now(),
            'paid_at' => now(), 'due_at' => Carbon::parse('2026-12-06 20:29:59')]);
        $bill->items()->create(['title' => 'Renew', 'description' => 'Renew', 'quantity' => 1,
            'unit_price' => 100000, 'line_total' => 100000,
            'marketing_context' => ['operation' => 'renewal', 'provider' => 'aeza']]);
        foreach ([1, 2] as $_) { AezaPaidRenewals::reserve($s, $bill, Carbon::parse('2026-12-06')); }
        $this->assertSame(1, Operation::count());
        Http::fake(['https://my.aeza.net/api/v2/services/*' => function ($request) use ($s, $changes, $timeout) {
            if ($request->method() === 'POST') {
                $this->posts++;
                if ($timeout) { throw new \Illuminate\Http\Client\ConnectionException('timeout'); }
                $this->advanced = true;
                return Http::response(['invoice' => ['id' => 123]]);
            }
            return Http::response($changes + ['id' => 900000 + $s->id, 'name' => 'sn-svc-'.$s->id,
                'status' => 'active', 'paymentTerm' => 'month', 'ip' => '192.0.2.1', 'price' => 450,
                'autoProlong' => false, 'expiresAt' => $this->advanced ? '2027-01-05T05:30:00Z' : '2026-12-06T05:30:00Z']);
        }]);
        return $bill;
    }

    private function runTwice(): string
    {
        foreach ([1, 2] as $_) { $this->artisan('aeza:paid-renewals')->assertSuccessful(); }
        return Operation::where('action', 'paid_renewal')->sole()->state;
    }

    public function test_one_charge_despite_calendar_gap_and_duplicate_callback(): void
    {
        $this->fixture();
        $this->assertSame('confirmed', $this->runTwice());
        $this->assertSame(1, $this->posts);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/prolong')
            && $r->data() === ['method' => 'balance', 'paymentTerm' => 'month', 'count' => 1]);
    }

    public function test_lost_response_reconciles_without_resubmission(): void
    {
        $this->fixture([], true);
        $this->assertSame('unknown', $this->runTwice());
        $this->advanced = true;
        $this->assertSame('confirmed', $this->runTwice());
        $this->assertSame(1, $this->posts);
    }

    public function test_already_renewed(): void
    {
        $this->fixture();
        $this->advanced = true;
        $this->assertSame('covered', $this->runTwice());
        $this->assertSame(0, $this->posts);
    }

    public function test_refund_stops_charge(): void
    {
        $this->fixture()->update(['status' => 'refunded']);
        $this->assertSame('review', $this->runTwice());
        $this->assertSame(0, $this->posts);
    }

    public function test_supplier_automation_stops_charge(): void
    {
        $this->fixture(['autoProlong' => true]);
        $this->assertSame('review', $this->runTwice());
        $this->assertSame(0, $this->posts);
    }

    private function previousDayInvoice(array $change = []): Invoice
    {
        $bill = $this->fixture(['expiresAt' => '2026-12-05T10:00:00Z']);
        $vm = CloudInstance::where('service_id', $bill->service_id)->sole();
        $due = Carbon::parse('2026-12-05T09:50:00Z');
        $vm->update(['meta' => ['renewal_cutoff' => $change + [
            'resource_ref' => (string) $vm->provider_ref, 'invoice_id' => $bill->id,
            'due' => $due->timestamp, 'original' => $bill->due_at->timestamp,
        ]]]);
        $bill->update(['due_at' => $due]);
        return $bill;
    }

    public function test_previous_day_collection_uses_the_verified_original_anchor_once(): void
    {
        $bill = $this->previousDayInvoice();
        // This fixture returns unchanged expiry after POST, so never buy again.
        $this->assertSame('unknown', $this->runTwice());
        $this->assertSame(1, $this->posts);
        $op = Operation::where('action', 'paid_renewal')->sole();
        $this->assertGreaterThan(0, $op->payload['coverage_gap_seconds']);
        $this->assertSame('2027-01-06', Service::findOrFail($bill->service_id)->next_due_at->toDateString());
    }

    public function test_previous_day_never_accepts_a_marker_for_another_invoice(): void
    {
        $this->previousDayInvoice(['invoice_id' => 99999]);
        $this->assertSame('review', $this->runTwice());
        $this->assertSame(0, $this->posts);
    }

    public function test_previous_day_never_accepts_a_different_expiry(): void
    {
        $bill = $this->previousDayInvoice();
        $bill->update(['due_at' => $bill->due_at->copy()->addMinute()]);
        $vm = CloudInstance::where('service_id', $bill->service_id)->sole();
        $meta = $vm->meta;
        $meta['renewal_cutoff']['due'] = $bill->due_at->timestamp;
        $vm->update(['meta' => $meta]);
        $this->assertSame('review', $this->runTwice());
        $this->assertSame(0, $this->posts);
    }

    public function test_partial_period_never_confirms_or_repeats_a_purchase(): void
    {
        $this->fixture([], true);
        $this->artisan('aeza:paid-renewals')->assertSuccessful();
        $op = Operation::where('action', 'paid_renewal')->sole();
        // Only 29 days have been observed relative to this submission.
        $op->update(['payload' => array_replace($op->payload, [
            'before' => Carbon::parse('2026-12-07T05:30:00Z')->timestamp,
        ])]);
        $this->advanced = true;
        $this->assertSame('unknown', $this->runTwice());
        $this->assertSame(1, $this->posts);
    }
}
