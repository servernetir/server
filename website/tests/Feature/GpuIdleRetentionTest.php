<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Ticket;
use App\Services\Cloud\GpuIdleRetention;
use App\Services\Cloud\SaladClient;
use App\Services\Cloud\SaladIdleProof;
use App\Services\Provisioning\ProvisioningService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** All infrastructure, wallet and notification fixtures are isolated; no real mutation. */
class GpuIdleRetentionTest extends TestCase
{
    use RefreshDatabase;

    private array $group = [];
    private array $instances = [];
    private bool $exists = true;
    private bool $deleteCompletes = true;
    private bool $statusAvailable = true;
    private bool $instancesAvailable = true;
    private int $deletes = 0;
    private GpuIdleRetention $retention;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(now()->startOfSecond());
        config([
            'gpu_idle.enabled' => true, 'gpu_idle.enforce' => true,
            'billing.internal_service_ids' => [], 'billing.complimentary_services' => [],
        ]);
        Setting::putSecret('salad_api_key', 'ci-only');
        Setting::put('salad_org', 'test-org');
        Setting::put('salad_project', 'test-project');
        Mail::fake();
        $this->retention = new class extends GpuIdleRetention
        {
            public int $notices = 0;
            public bool $accepted = true;

            protected function sendNotice(Service $service, CarbonImmutable $deadline): bool
            {
                $this->notices++;

                return $this->accepted;
            }
        };
        $this->app->instance(GpuIdleRetention::class, $this->retention);
        Http::fake(function ($request) {
            if (! str_contains($request->url(), 'api.salad.com/')) {
                return Http::response([], 200);
            }
            if ($request->method() === 'DELETE') {
                $this->deletes++;
                if ($this->deleteCompletes) {
                    $this->exists = false;
                }

                return Http::response([], 202);
            }
            if (! $this->statusAvailable) {
                return Http::response([], 503);
            }
            if (! $this->exists) {
                return Http::response([], 404);
            }
            if (str_ends_with($request->url(), '/instances')) {
                return $this->instancesAvailable ? Http::response(['instances' => $this->instances]) : Http::response([], 503);
            }

            return Http::response($this->group);
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function fixture(int $credit = 100000, array $over = []): Service
    {
        $customer = Customer::create([
            'email' => 'gpu-idle-'.random_int(100000, 999999).'@example.test',
            'phone' => '0912'.random_int(1000000, 9999999),
            'password' => bcrypt('ci-only'), 'locale' => 'en', 'status' => 'active',
        ]);
        if ($credit > 0) {
            CreditEntry::create([
                'customer_id' => $customer->id, 'currency_code' => 'IRT', 'amount' => $credit,
                'balance_after' => $credit, 'reason' => 'topup', 'source_type' => Customer::class,
                'source_id' => $customer->id, 'note' => 'fixture',
            ]);
        }
        CloudLocation::firstOrCreate(['code' => 'global-gpu'], ['country' => 'XX', 'is_active' => true, 'sort' => 1]);
        $plan = CloudPlan::create([
            'provider' => 'salad', 'provider_ref' => 'test-gpu', 'provider_location' => 'global',
            'location_code' => 'global-gpu', 'public_name' => 'Test GPU',
            'slug' => 'idle-fixture-gpu-'.random_int(100000, 999999), 'vcpu' => 8,
            'ram_mb' => 30720, 'disk_gb' => 50, 'disk_type' => 'ssd', 'traffic_gb' => 0,
            'cpu_kind' => 'shared', 'arch' => 'x86', 'cost_eur_cents' => 400,
            'price_eur_cents' => 600, 'price_irt' => 3600000, 'is_active' => true,
            'in_stock' => true, 'gpu_model' => 'Test GPU', 'gpu_count' => 1, 'is_interruptible' => true,
        ]);
        $service = Service::create($over + [
            'customer_id' => $customer->id, 'name' => 'GPU idle test', 'currency_code' => 'IRT',
            'price' => 3600000, 'cycle' => 'monthly', 'billing_mode' => 'hourly',
            'hourly_rate_irt' => 5000, 'status' => 'active', 'activated_at' => now()->subDays(12),
            'provision_status' => 'done', 'on_credit_out' => 'suspend',
            'last_metered_at' => now()->subHour(), 'cloud_plan_id' => $plan->id,
            'cloud_image_key' => 'gpu-jupyter', 'hold_rate_irt' => 0, 'hold_reserve_irt' => 0,
            'provision_meta' => ['gpu_first_ready_at' => now()->subDays(10)->toISOString()],
        ]);
        CloudInstance::create([
            'service_id' => $service->id, 'provider' => 'salad', 'provider_ref' => 'sn-svc-'.$service->id,
            'location_code' => 'global-gpu', 'image_key' => 'gpu-jupyter', 'hostname' => 'idle-test.salad.cloud',
            'status' => 'off', 'ready_notified_at' => now()->subDays(10),
        ]);
        $this->group = [
            'name' => 'sn-svc-'.$service->id, 'id' => '11111111-2222-3333-4444-555555555555',
            'create_time' => now()->subDays(12)->toISOString(), 'pending_change' => false,
            'scaling-actions' => [], 'scheduled-scaling-enabled' => false,
            'current_state' => [
                'status' => 'stopped', 'start_time' => now()->subHour()->toISOString(),
                'finish_time' => now()->toISOString(),
                'instance_status_counts' => ['allocating_count' => 0, 'creating_count' => 0, 'running_count' => 0, 'stopping_count' => 0],
            ],
            'networking' => ['dns' => 'idle-test.salad.cloud'],
        ];

        return $service;
    }

    private function tick(): void
    {
        $this->artisan('cloud:meter')->assertOk();
    }

    private function state(Service $service): array
    {
        return (array) data_get($service->fresh()->provision_meta, 'gpu_idle_retention', []);
    }

    public function test_provider_proof_requires_identity_a_completed_run_and_empty_instances(): void
    {
        $service = $this->fixture();
        $ref = 'sn-svc-'.$service->id;
        $this->group['current_state']['finish_time'] = now()->subSecond()->format('Y-m-d\TH:i:s').'.1234567+00:00';
        $this->assertNotNull(SaladIdleProof::fromGroup($ref, $this->group, []));
        $this->assertNull(SaladIdleProof::fromGroup('different', $this->group, []));
        $this->assertNull(SaladIdleProof::fromGroup($ref, $this->group, [['state' => 'running']]));
        $this->assertNull(SaladIdleProof::fromGroup($ref, $this->group, null));
        foreach ([
            ['pending_change' => true], ['scaling-actions' => [['replicas' => 1]]], ['scheduled-scaling-enabled' => true],
            ['current_state.status' => 'succeeded'], ['current_state.finish_time' => null],
            ['current_state.finish_time' => now()->addDay()->toISOString()],
            ['current_state.finish_time' => '2026-02-31T10:00:00Z'],
            ['current_state.instance_status_counts.running_count' => 1],
        ] as $mutation) {
            $changed = $this->group;
            foreach ($mutation as $path => $value) {
                data_set($changed, $path, $value);
            }
            $this->assertNull(SaladIdleProof::fromGroup($ref, $changed, []));
        }
        $this->instancesAvailable = false;
        $this->assertNull(app(SaladClient::class)->serverStatus($ref)['gpu_idle_proof']);
    }

    public function test_exact_seven_day_deadline_and_single_release_without_offline_charge(): void
    {
        $service = $this->fixture();
        $original = now()->copy();
        $this->tick();
        $this->assertSame($original->copy()->addHours(168)->timestamp,
            GpuIdleRetention::presentation($service->fresh(), $service->cloudInstance()->first())['deadline']);
        $this->assertSame(1, $this->retention->notices);
        Carbon::setTestNow($original->copy()->addHours(168)->subSecond());
        $this->tick();
        $this->assertSame('active', $service->fresh()->status);
        $this->assertSame(0, $this->deletes);
        Carbon::setTestNow($original->copy()->addHours(168));
        $this->tick();
        $this->assertSame('terminated', $service->fresh()->status);
        $this->assertSame('none', $service->fresh()->provision_status);
        $this->assertSame('deleted', $service->cloudInstance()->first()->status);
        $this->assertNotNull(data_get($service->cloudInstance()->first()->meta, 'provider_absence_verified_at'));
        $this->assertSame(100000, $service->customer->creditBalance('IRT'));
        $this->tick();
        $this->assertSame(1, $this->deletes);
        $this->assertSame(1, $this->retention->notices);
    }

    public function test_legacy_expired_run_waits_for_an_accepted_notice_and_at_least_one_day(): void
    {
        $service = $this->fixture();
        $original = now()->copy();
        $this->group['current_state']['start_time'] = now()->subDays(9)->toISOString();
        $this->group['current_state']['finish_time'] = now()->subDays(8)->toISOString();
        $this->tick();
        $this->assertSame('active', $service->fresh()->status);
        $this->assertSame($original->copy()->addDay()->timestamp,
            GpuIdleRetention::presentation($service->fresh(), $service->cloudInstance()->first())['deadline']);
        Carbon::setTestNow($original->copy()->addDay()->subSecond());
        $this->tick();
        $this->assertSame(0, $this->deletes);
        Carbon::setTestNow($original->copy()->addDay());
        $this->tick();
        $this->assertSame(1, $this->deletes);
    }

    public function test_verified_restart_clears_previous_run_then_a_new_stop_gets_a_full_week(): void
    {
        $service = $this->fixture();
        $this->tick();
        $old = $this->state($service)['run'];
        Carbon::setTestNow(now()->addDays(6));
        $this->group['current_state']['status'] = 'running';
        $this->group['current_state']['start_time'] = now()->toISOString();
        $this->group['current_state']['instance_status_counts']['running_count'] = 1;
        $this->instances = [['state' => 'running', 'started' => true, 'ready' => true]];
        $this->tick();
        $this->assertSame([], $this->state($service));
        $this->assertSame(100000, $service->customer->creditBalance('IRT'));
        Carbon::setTestNow(now()->addHour());
        $this->tick();
        $this->assertSame(95000, $service->customer->creditBalance('IRT'));
        Carbon::setTestNow(now()->addMinute());
        $this->group['current_state']['status'] = 'stopped';
        $this->group['current_state']['finish_time'] = now()->toISOString();
        $this->group['current_state']['instance_status_counts']['running_count'] = 0;
        $this->instances = [];
        $this->tick();
        $this->assertNotSame($old, $this->state($service)['run']);
        $this->assertSame(now()->addDays(7)->timestamp,
            GpuIdleRetention::presentation($service->fresh(), $service->cloudInstance()->first())['deadline']);
        $this->assertSame(2, $this->retention->notices);
        $this->assertSame(0, $this->deletes);
    }

    public function test_expired_timer_cannot_delete_when_provider_is_uncertain_or_power_is_in_flight(): void
    {
        $service = $this->fixture();
        $this->tick();
        Carbon::setTestNow(now()->addDays(7));
        $this->group['pending_change'] = true;
        $this->tick();
        $this->assertSame(0, $this->deletes);
        $this->group['pending_change'] = false;
        $this->instancesAvailable = false;
        $this->tick();
        $this->assertSame(0, $this->deletes);
        $this->instancesAvailable = true;
        $lock = Cache::lock('cloud-power:'.$service->id, 300);
        $this->assertTrue($lock->get());
        try {
            $this->tick();
            $this->assertSame(0, $this->deletes);
        } finally {
            $lock->release();
        }
        $meta = $service->fresh()->provision_meta;
        $meta['hourly_power_at'] = now()->toISOString();
        $service->update(['provision_meta' => $meta]);
        $this->tick();
        $this->assertSame(0, $this->deletes);
        $this->assertSame('active', $service->fresh()->status);
    }

    public function test_notice_failure_preview_and_open_support_all_prevent_expiry(): void
    {
        $service = $this->fixture();
        $this->retention->accepted = false;
        $this->tick();
        Carbon::setTestNow(now()->addDays(8));
        $this->tick();
        $this->assertSame(0, $this->deletes);
        $this->assertArrayNotHasKey('notified_at', $this->state($service));
        $this->retention->accepted = true;
        Carbon::setTestNow(now()->addHour());
        $this->tick();
        Carbon::setTestNow(now()->addDays(2));
        config(['gpu_idle.enforce' => false]);
        $this->tick();
        $this->assertSame('preview', GpuIdleRetention::presentation($service->fresh(), $service->cloudInstance()->first())['phase']);
        $this->assertSame(0, $this->deletes);
        config(['gpu_idle.enforce' => true]);
        Ticket::create([
            'customer_id' => $service->customer_id, 'subject' => 'GPU support', 'department' => 'support',
            'priority' => 'normal', 'status' => 'held', 'subject_ref_type' => 'service', 'subject_ref_id' => $service->id,
        ]);
        $this->tick();
        $this->assertSame('active', $service->fresh()->status);
        $this->assertSame(0, $this->deletes);
    }

    public function test_unfunded_voluntarily_stopped_gpu_does_not_enter_legacy_short_grace(): void
    {
        $service = $this->fixture(0);
        $this->tick();
        Carbon::setTestNow(now()->addHours(25));
        $this->tick();
        $this->assertSame('active', $service->fresh()->status);
        $this->assertSame(0, $this->deletes);
        Carbon::setTestNow(now()->addHours(143));
        $this->tick();
        $this->assertSame('terminated', $service->fresh()->status);
    }

    public function test_suspended_credit_out_gpu_uses_the_same_seven_day_period(): void
    {
        $service = $this->fixture(0, [
            'status' => 'suspended', 'suspended_at' => now(),
            'provision_meta' => ['gpu_first_ready_at' => now()->subDay()->toISOString(),
                'hourly_suspend' => ['confirmed_at' => now()->toISOString()]],
        ]);
        $this->tick();
        Carbon::setTestNow(now()->addHours(25));
        $this->tick();
        $this->assertSame('suspended', $service->fresh()->status);
        $this->assertSame(0, $this->deletes);
        Carbon::setTestNow(now()->addHours(143));
        $this->tick();
        $this->assertSame('terminated', $service->fresh()->status);
    }

    public function test_release_requires_provider_absence_and_never_retries_a_reused_name(): void
    {
        $service = $this->fixture();
        $this->tick();
        Carbon::setTestNow(now()->addDays(7));
        $this->deleteCompletes = false;
        $this->tick();
        $this->assertSame('terminated', $service->fresh()->status);
        $this->assertSame(Service::PROVISION_RELEASING, $service->fresh()->provision_status);
        $this->assertSame(1, $this->deletes);
        $this->group['id'] = 'aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee';
        $r = app(ProvisioningService::class)->releaseAndTrack($service->fresh());
        $this->assertFalse($r->ok);
        $this->assertSame(1, $this->deletes);
        $this->exists = false;
        $this->assertTrue(app(ProvisioningService::class)->releaseAndTrack($service->fresh())->ok);
        $this->assertSame('none', $service->fresh()->provision_status);
        $this->assertSame(1, $this->deletes);
    }

    public function test_customer_status_only_exposes_the_deadline_not_the_proof_and_hides_stale_values(): void
    {
        $service = $this->fixture();
        $this->tick();
        $url = route('account.cloud.status', $service);
        $response = $this->actingAs($service->customer, 'customer')->getJson($url)->assertOk();
        $this->assertSame('countdown', $response->json('gpu_idle.phase'));
        $this->assertSame(['phase', 'deadline', 'server_now', 'valid_until'], array_keys($response->json('gpu_idle')));
        $response->assertJsonMissing(['provider_run' => $this->state($service)['provider_run']]);
        Carbon::setTestNow(now()->addMinutes(16));
        $this->assertSame('checking', GpuIdleRetention::presentation($service->fresh(), $service->cloudInstance()->first())['phase']);
        $this->assertSame(0, $this->deletes);
    }

    public function test_reserved_or_protected_service_is_not_a_retention_candidate(): void
    {
        $service = $this->fixture();
        config(['billing.internal_service_ids' => [$service->id]]);
        $this->tick();
        $this->assertSame([], $this->state($service));
        config(['billing.internal_service_ids' => []]);
        $service->update(['billing_mode' => 'monthly']);
        $this->assertFalse(GpuIdleRetention::manages($service->fresh()));
        $this->tick();
        $this->assertSame(0, $this->deletes);
    }
}
