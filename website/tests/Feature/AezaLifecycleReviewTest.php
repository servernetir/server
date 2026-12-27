<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Billing\BillingLifecycleActions;
use App\Services\Billing\RenewalTerms;
use App\Services\Cloud\AezaClient;
use App\Services\Cloud\AezaLifecycleReview;
use App\Services\Cloud\CloudOrderIssue;
use App\Services\Notify\AdminNotifier;
use App\Services\Provisioning\ProvisioningService;
use App\Services\SystemHealth;
use App\Support\ErrorTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AezaLifecycleReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-07 10:00:00');
        Setting::putSecret('aeza_api_token', 'fixture-only');
        config(['billing.internal_service_ids' => []]);
        Mail::fake();
        $this->mock(AdminNotifier::class)->shouldReceive('event')->andReturnNull();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function service(array $attributes = []): Service
    {
        $customer = Customer::create(['name' => 'Lifecycle fixture',
            'email' => uniqid('lifecycle-').'@example.test', 'password' => 'fixture-only', 'status' => 'active']);
        CloudLocation::firstOrCreate(['code' => 'de-fixture'], ['country' => 'DE', 'city' => 'Fixture']);
        $plan = CloudPlan::firstOrCreate(['provider' => 'aeza', 'provider_ref' => 'fixture-plan',
            'location_code' => 'de-fixture'], ['provider_location' => 'fixture-location',
            'public_name' => 'Fixture', 'slug' => 'fixture', 'vcpu' => 2, 'ram_mb' => 4096,
            'disk_gb' => 50, 'disk_type' => 'ssd', 'price_irt' => 100000, 'is_active' => true, 'in_stock' => true]);
        $service = Service::create(array_merge(['customer_id' => $customer->id, 'name' => 'Lifecycle fixture',
            'currency_code' => 'IRT', 'price' => 100000, 'cycle' => 'monthly', 'billing_mode' => 'monthly',
            'activated_at' => now()->subMonth(), 'next_due_at' => '2026-11-09',
            'cloud_plan_id' => $plan->id, 'status' => 'active', 'provision_status' => 'done'], $attributes));
        CloudInstance::create(['service_id' => $service->id, 'provider' => 'aeza',
            'provider_ref' => 'fixture-'.$service->id, 'status' => 'running', 'meta' => ['keep' => true]]);
        return $service->fresh();
    }

    private function fake(Service $service, string $status, ?string $identity = null): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['*/services/*' => Http::response(['data' => ['items' => [[
            'id' => $identity ?? $service->cloudInstance->provider_ref, 'currentStatus' => $status,
            'expiresAt' => '2026-11-05T00:00:00Z', 'autoProlong' => false,
        ]]]])]);
    }

    private function health(): array
    {
        return collect(app(SystemHealth::class)->checks())->firstWhere('key', 'provider_lifecycle');
    }

    public function test_deleted_resource_is_reviewed_without_control_or_shortening_customer_term(): void
    {
        $service = $this->service();
        $this->fake($service, 'deleted');
        $before = $service->getAttributes();
        $result = app(ProvisioningService::class)->suspend($service);
        $this->assertFalse($result->ok);
        $this->assertTrue($result->meta['review']);
        $this->assertSame('deleted', $result->meta['reason']);
        $instance = $service->cloudInstance->fresh();
        $this->assertSame('deleted', $instance->status);
        $this->assertNotNull(data_get($instance->meta, 'provider_deleted_verified_at'));
        $this->assertTrue($instance->meta['keep']);
        foreach (['status', 'next_due_at', 'price', 'cancelled_at', 'suspended_at'] as $field) {
            $this->assertSame($before[$field] ?? null, $service->fresh()->getRawOriginal($field));
        }
        $this->assertSame('fail', $this->health()['level']);
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_expired_is_not_confirmed_off_and_preserves_supplier_evidence(): void
    {
        $service = $this->service();
        $this->fake($service, 'prolong_wait');
        $result = app(ProvisioningService::class)->suspend($service);
        $this->assertFalse($result->ok);
        $this->assertSame('expired', $result->meta['reason']);
        $instance = $service->cloudInstance->fresh();
        $this->assertSame('unknown', $instance->status);
        $this->assertFalse(data_get($instance->meta, 'provider_billing_observation.auto_prolong'));
        $this->assertSame('2026-11-05T00:00:00Z', data_get($instance->meta, 'provider_billing_observation.expires_at'));
        $this->assertNull(data_get($instance->meta, 'suspend_failed_at'));
        $this->assertSame('suspended', $service->fresh()->status);
        $this->assertSame('2026-11-09', $service->fresh()->next_due_at->toDateString());
        $this->assertNull(data_get($service->fresh()->provision_meta, 'billing_suspend.confirmed_at'));
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_overdue_billing_queues_review_and_backs_off_without_confirmation_or_financial_change(): void
    {
        $service = $this->service(['next_due_at' => '2026-11-05']);
        $invoice = Invoice::create(['customer_id' => $service->customer_id, 'service_id' => $service->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'subtotal' => 100000, 'tax' => 0,
            'total' => 100000, 'paid' => 0, 'status' => 'unpaid', 'issued_at' => now()]);
        $this->fake($service, 'prolong_wait');
        $this->assertSame('pending', BillingLifecycleActions::run($service, 'suspend', app(ProvisioningService::class)));
        $state = $service->fresh()->provision_meta['billing_suspend'];
        $this->assertTrue($state['review_required']);
        $this->assertNull($state['confirmed_at']);
        $this->assertSame(now()->addHours(6)->toIso8601String(), $state['retry_at']);
        $this->assertSame('deferred', BillingLifecycleActions::run($service, 'suspend', app(ProvisioningService::class)));
        $this->assertCount(1, Http::recorded());
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertEquals(0, $invoice->fresh()->paid);
        $this->assertSame('2026-11-05', $service->fresh()->next_due_at->toDateString());
        $this->assertSame('suspended', $service->fresh()->status);
        $this->assertFalse(Service::countsAsActive()->whereKey($service->id)->exists());
        $this->assertSame('معلق', $service->fresh()->statusBadge()[0]);
    }

    public function test_live_status_blocks_access_and_both_customer_pages_show_suspension(): void
    {
        $service = $this->service();
        $service->cloudInstance->update(['ipv4' => '192.0.2.7', 'ready_notified_at' => now()]);
        $this->fake($service, 'prolong_wait');
        $this->actingAs($service->customer, 'customer');
        $url = '/en/account/cloud/'.$service->id;
        $this->getJson($url.'/status')->assertOk()->assertJsonPath('status', 'suspended')
            ->assertJsonPath('label', 'Suspended')->assertJsonPath('delivery_issue', 'suspended')
            ->assertJsonPath('ready', false)->assertJsonPath('stage_index', null)
            ->assertDontSee('aeza')->assertDontSee('prolong_wait');
        $this->assertSame('suspended', $service->fresh()->status);
        foreach ([$url, '/en/account/servers'] as $page) {
            $this->get($page)->assertOk()->assertSee('data-cloud-order-issue="suspended"', false)
                ->assertSee('Access to this server is suspended')
                ->assertDontSee('data-renewal-pay', false)
                ->assertSee('/en/account/tickets', false)->assertDontSee('id="cb-steps"', false)
                ->assertDontSee('prolong_wait')->assertDontSee('>Running<', false);
        }
        $this->getJson($url.'/status')->assertJsonPath('ready', false);
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    private function renewal(Service $service, array $attributes = [], string $operation = 'renewal'): Invoice
    {
        $invoice = Invoice::create($attributes + [
            'customer_id' => $service->customer_id, 'service_id' => $service->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'subtotal' => 130000, 'tax' => 0,
            'total' => 130000, 'paid' => 0, 'status' => 'unpaid', 'issued_at' => now()->subDays(5),
            'due_at' => RenewalTerms::serviceDeadline($service),
        ]);
        $invoice->items()->create(['title' => 'Fixture', 'quantity' => 1, 'unit_price' => 130000,
            'line_total' => 130000, 'marketing_context' => ['operation' => $operation]]);

        return $invoice;
    }

    public function test_both_surfaces_link_only_the_current_payable_renewal_and_show_the_balance(): void
    {
        Http::fake();
        $service = $this->service(['status' => 'suspended', 'next_due_at' => '2026-11-05']);
        $service->cloudInstance->update(['status' => 'unknown', 'ipv4' => '192.0.2.7', 'ready_notified_at' => now(), 'meta' => [
            'provider_lifecycle_review' => ['reason' => 'expired'],
        ]]);
        $this->actingAs($service->customer, 'customer');
        $this->renewal($service, ['status' => 'canceled']);
        $valid = $this->renewal($service, ['paid' => 10000]);
        $this->renewal($service, ['due_at' => now()->subMonth()]);
        $this->renewal($service, ['kind' => 'hosting_upgrade']);
        $this->renewal($service, [], 'purchase');
        $other = $this->service(['next_due_at' => '2026-11-05']);
        $this->renewal($service, ['customer_id' => $other->customer_id]);
        $this->renewal($other, ['customer_id' => $service->customer_id]);
        $this->assertSame($valid->id, CloudOrderIssue::renewalInvoice($service)->id);
        $before = $valid->fresh()->getRawOriginal();
        foreach (['' => 'fa', '/en' => 'en'] as $prefix => $lang) {
            foreach (['/account/servers', '/account/cloud/'.$service->id] as $path) {
                $page = $this->get($prefix.$path)->assertOk()
                    ->assertSee('data-renewal-invoice', false)->assertSee($valid->number)
                    ->assertSee(__('cloud-order.suspended.pay', [], $lang))
                    ->assertSee(invoice_money(120000, 'IRT'))->assertDontSee('prolong_wait');
                $this->assertStringContainsString($prefix.'/account/invoices/'.$valid->id.'" data-renewal-pay', $page->getContent());
                $this->assertSame(1, substr_count($page->getContent(), 'data-renewal-pay'));
                $this->assertSame(1, preg_match_all('~/account/invoices/[0-9]+"~', $page->getContent()));
            }
        }
        $this->assertSame($before, $valid->fresh()->getRawOriginal());
        $this->assertSame('suspended', $service->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_ambiguous_paid_and_ineligible_renewals_never_request_payment(): void
    {
        Http::fake();
        $service = $this->service(['status' => 'suspended', 'next_due_at' => '2026-11-05']);
        $this->actingAs($service->customer, 'customer');
        $invoice = $this->renewal($service);
        $second = $this->renewal($service);
        $this->assertNull(CloudOrderIssue::renewalInvoice($service));
        $second->update(['status' => 'canceled']);
        $this->assertSame($invoice->id, CloudOrderIssue::renewalInvoice($service)->id);
        foreach ([
            ['billing_mode' => 'hourly'], ['status' => 'active'], ['provision_meta' => ['staff_suspend' => true]],
            ['currency_code' => 'EUR'], ['next_due_at' => '2026-12-05'],
        ] as $changes) {
            $this->assertNull(CloudOrderIssue::renewalInvoice($service->fresh()->forceFill($changes)));
        }
        $deleted = $service->fresh();
        $deleted->cloudInstance->status = 'deleted';
        $this->assertNull(CloudOrderIssue::renewalInvoice($deleted));
        $invoice->update(['status' => 'paid', 'paid' => 130000, 'paid_at' => now()]);
        $this->assertNull(CloudOrderIssue::renewalInvoice($service));
        $this->renewal($service);
        $this->get('/en/account/cloud/'.$service->id)->assertOk()->assertDontSee('data-renewal-pay', false)
            ->assertSee('Contact support')->assertDontSee('Pay renewal invoice')
            ->assertDontSee('/account/invoices/', false);
        Http::assertNothingSent();
    }

    public function test_scheduled_refresh_discovers_delivered_servers_and_keeps_the_first_suspension_time(): void
    {
        $service = $this->service();
        $service->cloudInstance->update(['ipv4' => '192.0.2.9', 'ready_notified_at' => now(), 'synced_at' => now()]);
        $this->fake($service, 'prolong_wait');
        $sync = app(\App\Services\Cloud\CloudProvisioner::class);
        $sync->syncInstances();
        Http::assertNothingSent();
        Carbon::setTestNow(now()->addMinutes(16));
        $sync->syncInstances();
        $first = $service->fresh()->suspended_at;
        $this->assertNotNull($first);
        $this->assertSame('suspended', $service->fresh()->status);
        Carbon::setTestNow(now()->addMinute());
        $sync->syncInstances();
        $this->assertTrue($service->fresh()->suspended_at->equalTo($first));
        $this->assertSame('expired', AezaLifecycleReview::forService($service)['reason']);
        $this->assertSame(0, Invoice::count());
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_paid_access_needs_verified_recovery_and_old_snapshots_cannot_remove_a_hold(): void
    {
        $service = $this->service();
        $stale = $service->cloudInstance->fresh();
        $this->fake($service, 'prolong_wait');
        $provisioner = app(ProvisioningService::class);
        $provisioner->suspend($service);
        $this->assertSame('pending', BillingLifecycleActions::restorePaid($service, $provisioner));
        $this->assertSame('suspended', $service->fresh()->status);
        $this->fake($service, 'active');
        $snapshot = app(AezaClient::class)->serverStatus($stale->provider_ref);
        $this->assertNotNull(app(AezaLifecycleReview::class)->observe($stale, $snapshot));
        $this->assertSame('expired', AezaLifecycleReview::forService($service)['reason']);
        Carbon::setTestNow(now()->addHours(7));
        $this->assertSame('confirmed', BillingLifecycleActions::restorePaid($service, $provisioner));
        $this->assertSame('active', $service->fresh()->status);
        $this->assertNull($service->fresh()->suspended_at);
        $this->assertNull(AezaLifecycleReview::forService($service));
        $this->assertSame('2026-11-09', $service->fresh()->next_due_at->toDateString());
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_waiting_cannot_override_staff_terminal_or_unfulfilled_states_or_start_an_hourly_hold(): void
    {
        foreach (['terminated', 'cancelled', 'awaiting_provision', 'suspended', 'active'] as $state) {
            $service = $this->service(['status' => $state, 'billing_mode' => 'hourly',
                'provision_meta' => $state === 'suspended' ? ['staff_suspend' => true] : []]);
            $this->fake($service, 'prolong_wait');
            $snapshot = app(AezaClient::class)->serverStatus($service->cloudInstance->provider_ref);
            app(AezaLifecycleReview::class)->observe($service->cloudInstance, $snapshot);
            $this->assertSame($state === 'active' ? 'suspended' : $state, $service->fresh()->status);
            $this->assertNull($service->fresh()->suspended_at);
            $this->assertSame($service->provision_meta, $service->fresh()->provision_meta);
        }
        $this->assertSame(0, Invoice::count());
    }

    public function test_verified_recovery_clears_review_and_can_confirm_existing_off_state(): void
    {
        $service = $this->service();
        $this->fake($service, 'prolong_wait');
        app(ProvisioningService::class)->suspend($service);
        $this->fake($service, 'stopped');
        $this->assertTrue(app(ProvisioningService::class)->suspend($service->fresh())->ok);
        $this->assertNull(AezaLifecycleReview::forService($service));
        $this->assertSame('off', $service->cloudInstance->fresh()->status);
        $this->assertSame('suspended', $service->fresh()->status);
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_identity_mismatch_or_unknown_never_clears_a_known_review(): void
    {
        $service = $this->service();
        $this->fake($service, 'prolong_wait');
        app(ProvisioningService::class)->suspend($service);
        $first = data_get($service->cloudInstance->fresh()->meta, 'provider_lifecycle_review.first_observed_at');
        Carbon::setTestNow(now()->addMinute());
        $this->fake($service, 'stopped', 'different-resource');
        $this->assertFalse(app(AezaClient::class)->serverStatus($service->cloudInstance->provider_ref)['ok']);
        $this->assertFalse(app(ProvisioningService::class)->suspend($service->fresh())->ok);
        $this->fake($service, 'unrecognized-state');
        $this->assertFalse(app(ProvisioningService::class)->suspend($service->fresh())->ok);
        $this->assertSame('expired', AezaLifecycleReview::forService($service)['reason']);
        $this->assertSame($first, data_get($service->cloudInstance->fresh()->meta, 'provider_lifecycle_review.first_observed_at'));
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_supplier_due_mismatch_remains_visible_after_recovery_without_changing_paid_through_date(): void
    {
        $service = $this->service();
        $this->fake($service, 'active');
        $snapshot = app(AezaClient::class)->serverStatus($service->cloudInstance->provider_ref);
        app(AezaLifecycleReview::class)->observe($service->cloudInstance, $snapshot);
        $this->assertSame('fail', $this->health()['level']);
        $this->assertSame('2026-11-09', $service->fresh()->next_due_at->toDateString());
        $this->assertEquals(100000, $service->fresh()->price);
        $this->assertSame('active', $service->fresh()->status);
        $this->assertSame(0, Invoice::count());
    }

    public function test_missing_supplier_identity_cannot_confirm_or_issue_a_power_action(): void
    {
        $service = $this->service();
        $before = $service->cloudInstance->getAttributes();
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['*/services/*' => Http::response(['data' => ['items' => [[
            'currentStatus' => 'stopped', 'expiresAt' => '2026-11-05T00:00:00Z',
        ]]]])]);

        $snapshot = app(AezaClient::class)->serverStatus($service->cloudInstance->provider_ref);
        $this->assertFalse($snapshot['ok']);
        $this->assertSame('unknown', $snapshot['status']);
        $this->assertTrue($snapshot['identity_error']);
        $this->assertFalse(app(ProvisioningService::class)->suspend($service)->ok);
        $this->assertSame('active', $service->fresh()->status);
        $this->assertSame($before, $service->cloudInstance->fresh()->getAttributes());
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_a_late_snapshot_cannot_overwrite_a_remapped_resource(): void
    {
        $service = $this->service();
        $instance = $service->cloudInstance;
        $beforeService = $service->getAttributes();
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(function () use ($instance) {
            CloudInstance::whereKey($instance->id)->update([
                'provider_ref' => 'replacement-resource',
                'meta' => json_encode(['keep' => true, 'concurrent_change' => true]),
            ]);
            return Http::response(['data' => ['items' => [[
                'id' => $instance->provider_ref, 'currentStatus' => 'deleted',
                'expiresAt' => '2026-11-05T00:00:00Z', 'autoProlong' => false,
            ]]]]);
        });

        $this->assertFalse(app(ProvisioningService::class)->suspend($service)->ok);
        $current = $instance->fresh();
        $this->assertSame('replacement-resource', $current->provider_ref);
        $this->assertSame('running', $current->status);
        $this->assertTrue($current->meta['concurrent_change']);
        $this->assertNull(data_get($current->meta, 'provider_lifecycle_review'));
        $this->assertNull(data_get($current->meta, 'provider_deleted_verified_at'));
        $this->assertNull(data_get($current->meta, 'provider_billing_observation'));
        $this->assertSame($beforeService, $service->fresh()->getAttributes());
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_instance_sync_does_not_write_a_late_snapshot_after_remapping(): void
    {
        $service = $this->service();
        $instance = $service->cloudInstance;
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(function () use ($instance) {
            CloudInstance::whereKey($instance->id)->update([
                'provider_ref' => 'replacement-resource',
                'meta' => json_encode(['keep' => true, 'concurrent_change' => true]),
            ]);
            return Http::response(['data' => ['items' => [[
                'id' => $instance->provider_ref, 'currentStatus' => 'deleted',
                'expiresAt' => '2026-11-05T00:00:00Z', 'autoProlong' => false,
            ]]]]);
        });

        $result = app(\App\Services\Cloud\CloudProvisioner::class)->syncInstances();
        $this->assertSame(1, $result['failed']);
        $this->assertSame(0, $result['refreshed']);
        $current = $instance->fresh();
        $this->assertSame('replacement-resource', $current->provider_ref);
        $this->assertSame('running', $current->status);
        $this->assertTrue($current->meta['concurrent_change']);
        $this->assertNull(data_get($current->meta, 'provider_lifecycle_review'));
        $this->assertNull(data_get($current->meta, 'provider_deleted_verified_at'));
        $this->assertNull(data_get($current->meta, 'provider_billing_observation'));
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_adoption_does_not_write_failure_state_for_a_late_remapped_snapshot(): void
    {
        $service = $this->service();
        $instance = $service->cloudInstance;
        $beforeService = $service->getAttributes();
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(function () use ($instance) {
            CloudInstance::whereKey($instance->id)->update(['provider_ref' => 'replacement-resource']);
            return Http::response(['data' => ['items' => [[
                'id' => $instance->provider_ref, 'currentStatus' => 'deleted',
            ]]]]);
        });

        $adopt = new \ReflectionMethod(\App\Services\Cloud\CloudProvisioner::class, 'adoptExisting');
        $this->assertFalse($adopt->invoke(
            app(\App\Services\Cloud\CloudProvisioner::class),
            $service, $instance,
            CloudPlan::findOrFail($service->cloud_plan_id),
            app(AezaClient::class)
        ));
        $this->assertSame($beforeService, $service->fresh()->getAttributes());
        $this->assertSame('replacement-resource', $instance->fresh()->provider_ref);
        $this->assertNull(data_get($instance->fresh()->meta, 'provider_lifecycle_review'));
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_internal_service_is_not_acted_on_or_counted_as_customer_lifecycle_failure(): void
    {
        $service = $this->service();
        config(['billing.internal_service_ids' => [$service->id]]);
        $this->fake($service, 'deleted');
        $this->assertFalse(app(ProvisioningService::class)->suspend($service)->ok);
        Http::assertNothingSent();
        $this->assertSame('ok', $this->health()['level']);
        $this->assertSame('running', $service->cloudInstance->fresh()->status);
    }

    public function test_delivery_health_includes_paid_failure_and_paid_deleted_service_without_retrying(): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        $order = $this->service(['provision_status' => 'failed', 'status' => 'awaiting_provision']);
        $order->cloudInstance->update(['status' => 'error', 'provider_ref' => null]);
        $lost = $this->service(['status' => 'suspended']);
        $lost->cloudInstance->update(['status' => 'deleted', 'meta' => [
            'provider_lifecycle_review' => ['reason' => 'deleted'],
        ]]);
        $check = fn () => collect(app(SystemHealth::class)->checks())->firstWhere('key', 'cloud_delivery');
        $this->renewal($order);
        $this->assertTrue($check()['ok']);
        $paid = ['status' => 'paid', 'paid_at' => now(), 'paid' => 130000];
        $this->renewal($order, $paid, 'order');
        $first = $check();
        $this->assertSame('fail', $first['level']);
        $this->assertStringContainsString('تحویل شکست خورده', $first['detail']);
        $this->renewal($lost, $paid);
        $both = $check();
        $this->assertNotSame($first['impact_signature'], $both['impact_signature']);
        $this->assertStringContainsString('حذف منبع', $both['detail']);
        $this->assertCount(2, $both['links']);
        config(['billing.internal_service_ids' => [$lost->id]]);
        $this->assertSame($first['impact_signature'], $check()['impact_signature']);
        config(['billing.internal_service_ids' => []]);
        $this->assertSame('failed', $order->fresh()->provision_status);
        $this->assertSame('suspended', $lost->fresh()->status);
        $this->assertSame('deleted', $lost->cloudInstance->fresh()->status);
        $order->update(['status' => 'cancelled']);
        $lost->update(['next_due_at' => now()->subDay()]);
        $this->assertTrue($check()['ok']);
        Http::assertNothingSent();
    }

    public function test_same_day_supplier_expiry_warns_before_an_open_renewal_deadline_without_actions(): void
    {
        Http::fake();
        config(['billing.timezone' => 'Asia/Tehran']);
        $service = $this->service();
        $check = fn () => collect(app(SystemHealth::class)->checks())->firstWhere('key', 'provider_invoice_window');
        $observe = fn ($end, $auto = false) => $service->cloudInstance->update(['meta' => [
            'provider_billing_observation' => ['expires_at' => $end, 'auto_prolong' => $auto],
        ]]);
        $early = '2026-11-09T06:08:00Z';
        $observe($early);
        $this->assertTrue($check()['ok']);
        $invoice = $this->renewal($service);
        $row = $check();
        $this->assertSame('warn', $row['level']);
        $this->assertStringContainsString(fa_num('09:38'), $row['detail']);
        $this->assertStringContainsString(fa_num('23:59'), $row['detail']);
        $this->assertCount(1, $row['links']);
        $this->assertSame($row['impact_signature'], $check()['impact_signature']);
        $this->assertSame('unpaid', $invoice->fresh()->status);
        $this->assertSame('active', $service->fresh()->status);
        $this->assertSame('2026-11-09', $service->fresh()->next_due_at->toDateString());
        $observe($early, true);
        $this->assertTrue($check()['ok']);
        $observe('2026-11-09T20:30:01Z');
        $this->assertTrue($check()['ok']);
        $observe($early);
        $invoice->update(['due_at' => Carbon::parse($early)]);
        $this->assertTrue($check()['ok']);
        $invoice->update(['due_at' => RenewalTerms::serviceDeadline($service), 'currency_code' => 'EUR']);
        $this->assertTrue($check()['ok']);
        $invoice->update(['currency_code' => 'IRT', 'status' => 'paid', 'paid' => 130000, 'paid_at' => now()]);
        $this->assertTrue($check()['ok']);
        Http::assertNothingSent();
    }

    public function test_new_payment_requires_current_matching_renewable_resource_without_touching_receipts(): void
    {
        $service = $this->service();
        $invoice = $this->renewal($service);
        $guard = \App\Services\Cloud\AezaRenewalReadiness::class;
        foreach (['deleted', 'prolong_wait', 'unknown', 'active'] as $state) {
            $this->fake($service, $state); // expiry in the past
            self::assertFalse($guard::inspect($invoice));
        }
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['*/services/*' => Http::response(['data' => ['items' => [[
            'id' => $service->cloudInstance->provider_ref, 'currentStatus' => 'active',
            'expiresAt' => '2026-11-09T08:30:00Z',
        ]]]])]);
        $ticket = $guard::inspect($invoice);
        self::assertTrue($guard::stillMatches($invoice, $ticket));
        Carbon::setTestNow(now()->addSeconds(31));
        self::assertFalse($guard::stillMatches($invoice, $ticket));
        $ticket = $guard::inspect($invoice);
        $service->cloudInstance->update(['status' => 'deleted']);
        self::assertFalse($guard::stillMatches($invoice, $ticket));
        self::assertFalse($guard::inspect($invoice));
        self::assertSame('unpaid', $invoice->fresh()->status);
        self::assertSame(0, $invoice->fresh()->paid);
        self::assertSame(0, $invoice->payments()->count());
        self::assertSame('2026-11-09', $service->fresh()->next_due_at->toDateString());
        Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
    }

    public function test_old_ambiguous_create_and_overlapping_worker_cannot_reauthorize_purchase(): void
    {
        Http::fake();
        $service = $this->service(['provision_status' => 'running', 'activated_at' => null]);
        $vm = $service->cloudInstance;
        $vm->update(['provider_ref' => null]);
        $runner = app(\App\Services\Cloud\CloudProvisioner::class);
        $enter = new \ReflectionMethod($runner, 'beginCreate');
        self::assertTrue($enter->invoke($runner, $service, $vm));
        self::assertFalse($enter->invoke($runner, $service, $vm));
        Carbon::setTestNow(now()->addHours(1));
        self::assertFalse($enter->invoke($runner, $service, $vm));
        self::assertSame('manual', $service->fresh()->provision_status);
        self::assertNull($vm->fresh()->provider_ref);
        Http::assertNothingSent();
    }

    public function test_failed_or_partial_inventory_never_triggers_new_order(): void
    {
        foreach ([[[],503], [['data'=>['total'=>2,'items'=>[]]],200], [[],200],
            [['data'=>['total'=>1,'items'=>[['id'=>'9']]]],200]] as [$body,$status]) {
            Http::swap(new Factory);
            Http::fake(['*' => Http::response($body, $status)]);
            $result = app(AezaClient::class)->createServer(['name'=>'sn-svc-fixture']);
            self::assertFalse($result['ok']);
            self::assertTrue($result['manual']);
            Http::assertNotSent(fn ($request) => $request->method() !== 'GET');
        }
    }

    public function test_verified_previous_day_cutoff_at_issue_preserves_paid_term_and_rejects_long_gaps(): void
    {
        Http::preventStrayRequests();
        $service = $this->service(['next_due_at'=>'2026-11-14']);
        $vm = $service->cloudInstance;
        $clock = ['resource_ref'=>$vm->provider_ref,'expires_at'=>'2026-11-13T08:12:34Z',
            'auto_prolong'=>false,'observed_at'=>now()->toISOString()];
        foreach ([['auto_prolong'=>true], ['resource_ref'=>'other'], ['observed_at'=>now()->subDay()->toISOString()],
            ['expires_at'=>'2026-11-11T12:00:00Z']] as $invalid) {
            $vm->update(['meta'=>['provider_billing_observation'=>$invalid+$clock]]);
            self::assertNull(RenewalTerms::plannedCutoff($service,$vm));
        }
        $vm->update(['meta'=>['provider_billing_observation'=>$clock]]);
        self::assertSame('2026-11-13 08:02:34',RenewalTerms::plannedCutoff($service,$vm)->toDateTimeString());
        $invoice = RenewalTerms::ensureInvoice($service);
        self::assertSame('2026-11-13 08:02:34',$invoice->due_at->toDateTimeString());
        self::assertSame('2026-11-14',$service->refresh()->next_due_at->toDateString());
        self::assertSame($invoice->id,RenewalTerms::ensureInvoice($service)->id);
        self::assertSame($invoice->id,data_get($vm->refresh()->meta,'renewal_cutoff.invoice_id'));
        Http::assertNothingSent();
    }
}
