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

/**
 * رخداد #769: مشتری تمدید را پرداخت کرد، کسی نزد Aeza تمدید نکرد، سرور منقضی
 * و پنج روز بعد حذف شد. این تست‌ها هشدار مدیر و نبود هر فرمان غیر GET را
 * می‌سنجند. سرویس پرداخت‌نشده‌ای که Aeza قطع کرده هشدار نمی‌گیرد و فقط معلق می‌شود.
 */
class AezaRenewalWatchTest extends TestCase
{
    use RefreshDatabase;

    private \ArrayObject $seen;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-05 06:00:00');
        Setting::putSecret('aeza_api_token', 'fixture-only');
        config(['billing.internal_service_ids' => []]);
        Mail::fake();
        Cache::flush();
        $this->seen = $seen = new \ArrayObject;
        $this->app->instance(AdminNotifier::class, new class($seen) extends AdminNotifier
        {
            public function __construct(private \ArrayObject $box) {}

            public function event(string $title, array $rows = [], ?string $url = null, string $emoji = '🔔', array $buttons = [], ?string $key = null): void
            {
                $this->box[] = ['title' => $title, 'rows' => $rows];
            }
        });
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

    private function fake(Service $service, string $status, string $expiresAt): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['*/services/*' => Http::response(['data' => ['items' => [[
            'id' => (int) $service->cloudInstance->provider_ref, 'currentStatus' => $status,
            'expiresAt' => $expiresAt, 'autoProlong' => false,
        ]]]])]);
    }

    public function test_paid_beyond_supplier_expiry_alerts_admin_without_any_supplier_write(): void
    {
        // مشتری تا ۶ ژانویه پرداخت کرده؛ Aeza ۶ دسامبر ۱۸:۳۹ منقضی می‌شود.
        $service = $this->service('2027-01-06');
        $this->fake($service, 'active', '2026-12-06T18:39:01.000Z');

        $this->artisan('aeza:renewal-watch')->assertSuccessful();

        $this->assertCount(1, $this->seen);
        $this->assertStringContainsString('Aeza', $this->seen[0]['title']);
        $this->assertSame((string) $service->cloudInstance->provider_ref, $this->seen[0]['rows']['شناسه در Aeza']);
        $this->assertSame('2026-12-06T18:39:01.000Z',
            data_get($service->cloudInstance->fresh()->meta, 'provider_billing_observation.expires_at'));
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_alert_repeats_until_renewed_and_stops_after_supplier_expiry_moves(): void
    {
        $service = $this->service('2027-01-06');
        $this->fake($service, 'active', '2026-12-06T18:39:01.000Z');
        $this->artisan('aeza:renewal-watch');
        $this->artisan('aeza:renewal-watch');
        $this->assertCount(1, $this->seen, 'همان پنجره نباید دو بار هشدار بدهد');

        Carbon::setTestNow('2026-12-06 07:00:00'); // کمتر از ۲۴ ساعت: هر ۳ ساعت
        $this->artisan('aeza:renewal-watch');
        $this->assertCount(2, $this->seen);

        Carbon::setTestNow('2026-12-06 11:00:00');
        $this->fake($service, 'active', '2027-01-06T18:39:01.000Z'); // مدیر تمدید کرد
        $this->artisan('aeza:renewal-watch');
        $this->assertCount(2, $this->seen, 'بعد از تمدید واقعی نباید هشدار برود');
    }

    public function test_unpaid_or_covered_services_do_not_alert(): void
    {
        $unpaid = $this->service('2026-12-06'); // دورهٔ پرداخت‌شده همان انقضای Aeza است
        $this->fake($unpaid, 'active', '2026-12-06T18:39:01.000Z');
        $this->artisan('aeza:renewal-watch')->assertSuccessful();

        $far = $this->service('2027-01-06');
        $this->fake($far, 'active', '2026-12-20T10:00:00.000Z'); // بیش از ۷۲ ساعت
        $this->artisan('aeza:renewal-watch')->assertSuccessful();

        $hourly = $this->service('2027-01-06', ['billing_mode' => 'hourly']);
        $this->fake($hourly, 'active', '2026-12-05T08:00:00.000Z');
        $this->artisan('aeza:renewal-watch')->assertSuccessful();

        $this->assertCount(0, $this->seen);
    }

    public function test_already_expired_paid_service_gets_urgent_alert(): void
    {
        Carbon::setTestNow('2026-12-08 16:00:00');
        $service = $this->service('2027-01-06');
        $this->fake($service, 'prolong_wait', '2026-12-06T18:39:01.000Z');

        $this->artisan('aeza:renewal-watch')->assertSuccessful();

        $this->assertCount(1, $this->seen);
        $this->assertStringContainsString('منقضی', $this->seen[0]['title']);
        $this->assertSame('گذشته', $this->seen[0]['rows']['زمان باقی‌مانده']);
    }

    public function test_dry_run_neither_calls_supplier_nor_alerts(): void
    {
        $service = $this->service('2027-01-06');
        $this->fake($service, 'active', '2026-12-06T18:39:01.000Z');
        $this->artisan('aeza:renewal-watch', ['--dry' => true])->assertSuccessful();
        Http::assertNothingSent();
        $this->assertCount(0, $this->seen);
    }

    public function test_early_cutoff_requires_matching_clock_unpaid_invoice_and_fresh_get(): void
    {
        $terms = \App\Services\Billing\RenewalTerms::class;
        $service = $this->service('2026-12-05');
        $invoice = Invoice::create(['customer_id' => $service->customer_id, 'service_id' => $service->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'subtotal' => 100000, 'tax' => 0,
            'total' => 100000, 'paid' => 0, 'status' => 'unpaid', 'issued_at' => now(),
            'due_at' => $terms::serviceDeadline($service)]);
        $this->fake($service, 'active', '2026-12-05T15:03:17.000Z');
        $this->artisan('aeza:renewal-watch')->assertSuccessful();
        $this->assertSame('14:53:17', $invoice->refresh()->due_at->utc()->format('H:i:s'));
        $this->assertSame('20:29:59', $terms::serviceDeadline($service->refresh())->format('H:i:s'));
        $this->assertFalse($terms::supplierDue($service, $invoice));
        Carbon::setTestNow('2026-12-05 14:55:00');
        $this->assertTrue($terms::supplierDue($service, $invoice, true));
        $this->fake($service, 'active', '2027-01-05T15:03:17.000Z');
        $this->assertFalse($terms::supplierDue($service, $invoice, true));
        $invoice->update(['paid' => 100000, 'status' => 'paid']);
        $this->assertFalse($terms::supplierDue($service, $invoice));
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_unpaid_service_stopped_by_supplier_is_suspended_without_alert_or_financial_change(): void
    {
        Carbon::setTestNow('2026-12-09 14:40:00');
        $service = $this->service('2026-12-08');
        $invoice = Invoice::create(['customer_id' => $service->customer_id, 'service_id' => $service->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'subtotal' => 100000, 'tax' => 0,
            'total' => 100000, 'paid' => 0, 'status' => 'unpaid', 'issued_at' => now()]);
        $this->fake($service, 'prolong_wait', '2026-12-08T14:20:05.000Z');

        $this->artisan('aeza:renewal-watch')->assertSuccessful();

        $this->assertCount(0, $this->seen);
        $this->assertSame('suspended', $service->fresh()->status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame('2026-12-08', $service->fresh()->next_due_at->toDateString());
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_previous_day_invoice_does_not_suspend_a_paid_day(): void
    {
        $s = $this->service('2026-12-07');
        $terms = \App\Services\Billing\RenewalTerms::class;
        $bill = Invoice::create(['customer_id' => $s->customer_id, 'service_id' => $s->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'subtotal' => 100000, 'tax' => 0,
            'total' => 100000, 'paid' => 0, 'status' => 'unpaid', 'issued_at' => now(),
            'due_at' => $terms::serviceDeadline($s)]);
        $this->fake($s, 'active', '2026-12-06T08:12:34.000Z');
        $this->artisan('aeza:renewal-watch')->assertSuccessful();
        $this->assertSame('2026-12-06 08:02:34', $bill->refresh()->due_at->utc()->toDateTimeString());
        Carbon::setTestNow('2026-12-06 08:05:00');
        $this->assertFalse($terms::supplierDue($s->refresh(), $bill, true));
        $this->assertSame('2026-12-07', $s->next_due_at->toDateString());
        $this->assertStringContainsString('کسری', $this->seen[0]['title']);
        Http::assertNotSent(fn ($r) => $r->method() !== 'GET');
    }

    public function test_automatic_supplier_cycle_calls_for_verification_only(): void
    {
        $s = $this->service('2027-10-30', ['cycle' => 'yearly']);
        Http::fake(['*/services/*' => Http::response(['data' => ['items' => [[
            'id' => (int) $s->cloudInstance->provider_ref, 'currentStatus' => 'active',
            'expiresAt' => '2026-12-07T06:00:00Z', 'autoProlong' => true,
        ]]]])]);
        $this->artisan('aeza:renewal-watch')->assertSuccessful();
        $this->artisan('aeza:renewal-watch')->assertSuccessful();
        $this->assertCount(1, $this->seen);
        $this->assertStringContainsString('برداشت خودکار', $this->seen[0]['title']);
        $this->assertStringContainsString('تمدید دستی نزنید', $this->seen[0]['rows']['اقدام']);
        $this->assertSame(0, Invoice::count());
        Http::assertNotSent(fn ($r) => $r->method() !== 'GET');
    }
}
