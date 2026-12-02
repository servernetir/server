<?php

namespace Tests\Feature;

use App\Models\CloudPlan;
use App\Models\Customer;
use App\Models\Service;
use App\Services\Provisioning\ProvisioningService;
use App\Support\ErrorTracker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ProvisionQueueIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->startOfSecond());
        Http::preventStrayRequests();
        Mail::fake();

        $this->customer = Customer::create([
            'email' => 'isolated-queue@example.test', 'phone' => '09120000000',
            'password' => 'test-password', 'status' => 'active', 'locale' => 'fa',
        ]);
    }

    private function plan(string $provider): CloudPlan
    {
        return CloudPlan::create([
            'provider' => $provider, 'provider_ref' => 'test-only',
            'provider_location' => 'test-only', 'location_code' => 'test-location',
            'public_name' => 'Queue fixture', 'slug' => 'queue-'.$provider,
            'vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40,
            'cpu_kind' => 'shared', 'cost_eur_cents' => 379,
            'price_eur_cents' => 570, 'price_irt' => 570000,
            'is_active' => true, 'in_stock' => true,
        ]);
    }

    private function service(CloudPlan $plan, array $attributes = []): Service
    {
        $service = Service::create(array_merge([
            'customer_id' => $this->customer->id,
            'name' => 'Queue fixture', 'price' => 570000, 'cycle' => 'monthly',
            'status' => 'awaiting_provision', 'provision_status' => 'pending',
            'cloud_plan_id' => $plan->id, 'cloud_image_key' => 'ubuntu-24.04',
        ], $attributes));

        // Identical old timestamps exercise both deterministic ordering and
        // rotation, even when several orders were entered in the same second.
        Service::whereKey($service->id)->update(['updated_at' => now()->subHour()]);

        return $service->fresh();
    }

    private function mockProvisioner(int $calls, callable $handler): void
    {
        $prov = Mockery::mock(ProvisioningService::class);
        $prov->shouldReceive('provision')->times($calls)->andReturnUsing($handler);
        $this->app->instance(ProvisioningService::class, $prov);
    }

    public function test_stuck_old_orders_do_not_permanently_occupy_the_entire_batch(): void
    {
        $unavailable = $this->plan('arvan');
        $available = $this->plan('hetzner');
        $stuck = [$this->service($unavailable), $this->service($unavailable), $this->service($unavailable)];
        $healthy = $this->service($available);
        $stuckIds = array_map(fn (Service $service) => $service->id, $stuck);
        $seen = [];

        $this->mockProvisioner(4, function (Service $service) use ($stuckIds, &$seen): bool {
            $seen[] = $service->id;
            if (in_array($service->id, $stuckIds, true)) {
                // Simulate the real claim/pending transitions advancing updated_at,
                // without contacting or mutating the actual provider.
                Service::whereKey($service->id)->update(['provision_status' => 'running']);
                Service::whereKey($service->id)->update(['provision_status' => 'pending']);

                return false;
            }

            $service->update(['provision_status' => 'done']);

            return true;
        });

        $this->artisan('provision:run', ['--limit' => 2])->assertSuccessful();
        $this->assertSame(array_slice($stuckIds, 0, 2), $seen);
        $this->assertSame('pending', $healthy->fresh()->provision_status);

        $this->artisan('provision:run', ['--limit' => 2])->assertSuccessful();
        $this->assertSame([...$stuckIds, $healthy->id], $seen);
        $this->assertSame('done', $healthy->fresh()->provision_status);
        foreach ($stuck as $service) {
            $this->assertSame('pending', $service->fresh()->provision_status);
        }
    }

    public function test_exception_before_claim_only_defers_the_affected_pending_row(): void
    {
        $affected = $this->service($this->plan('arvan'));
        $healthy = $this->service($this->plan('hetzner'));
        $seen = [];
        $syntheticSecret = 'SYNTHETIC_CREDENTIAL_MUST_NOT_LOG';

        $this->mockProvisioner(2, function (Service $service) use ($affected, $syntheticSecret, &$seen): bool {
            $seen[] = $service->id;
            if ($service->is($affected)) {
                throw new RuntimeException('Synthetic exception before claim '.$syntheticSecret);
            }

            $service->update(['provision_status' => 'done']);

            return true;
        });

        $this->artisan('provision:run', ['--limit' => 2])->assertSuccessful();

        $this->assertSame([$affected->id, $healthy->id], $seen);
        $this->assertSame('done', $healthy->fresh()->provision_status);
        $fresh = $affected->fresh();
        $this->assertSame('pending', $fresh->provision_status);
        $this->assertSame('awaiting_provision', $fresh->status);
        $this->assertSame($affected->provision_error, $fresh->provision_error);
        $this->assertTrue($fresh->updated_at->gt($affected->updated_at));

        $logged = ErrorTracker::recent(20);
        $note = collect($logged)->first(fn ($entry) => ($entry['area'] ?? null) === 'provision'
            && ($entry['ctx']['service'] ?? null) === $affected->id
            && ($entry['ctx']['phase'] ?? null) === 'queue_dispatch');
        $this->assertNotNull($note, 'The isolated error must remain visible to the admin.');
        $this->assertSame('system', $note['who']);
        $this->assertNull($note['ip']);
        $this->assertStringNotContainsString($syntheticSecret, json_encode($logged, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($this->customer->email, json_encode($logged, JSON_THROW_ON_ERROR));
    }

    public function test_exception_after_claim_does_not_release_the_running_lock_or_move_its_timestamp(): void
    {
        $affected = $this->service($this->plan('arvan'));
        $healthy = $this->service($this->plan('hetzner'));
        $claimedAt = now()->subMinutes(5);
        $seen = [];

        $this->mockProvisioner(2, function (Service $service) use ($affected, $claimedAt, &$seen): bool {
            $seen[] = $service->id;
            if ($service->is($affected)) {
                Service::whereKey($service->id)->update([
                    'provision_status' => 'running', 'updated_at' => $claimedAt,
                ]);
                throw new RuntimeException('Synthetic exception after claim');
            }

            $service->update(['provision_status' => 'done']);

            return true;
        });

        $this->artisan('provision:run', ['--limit' => 2])->assertSuccessful();
        // A second execution may not reclaim this still-fresh lock.
        $this->artisan('provision:run', ['--limit' => 2])->assertSuccessful();

        $this->assertSame([$affected->id, $healthy->id], $seen);
        $this->assertSame('done', $healthy->fresh()->provision_status);
        $fresh = $affected->fresh();
        $this->assertSame('running', $fresh->provision_status);
        $this->assertSame('awaiting_provision', $fresh->status);
        $this->assertTrue($fresh->updated_at->eq($claimedAt));
    }

    public function test_exception_does_not_touch_a_concurrently_refreshed_or_cancelled_selection(): void
    {
        $plan = $this->plan('arvan');
        $refreshed = $this->service($plan);
        $cancelled = $this->service($plan);
        $refreshedAt = now()->subMinutes(2);

        $this->mockProvisioner(2, function (Service $service) use ($refreshed, $refreshedAt): bool {
            if ($service->is($refreshed)) {
                // Another worker advanced the pending service after selection.
                Service::whereKey($service->id)->update(['updated_at' => $refreshedAt]);
            } else {
                // Cancellation must be respected independently of timestamp
                // equality (two writes may occur in the same DB second).
                Service::whereKey($service->id)->update([
                    'status' => 'cancelled', 'updated_at' => $service->updated_at,
                ]);
            }
            throw new RuntimeException('Synthetic overlapping update');
        });

        $this->artisan('provision:run', ['--limit' => 2])->assertSuccessful();

        $this->assertSame('pending', $refreshed->fresh()->provision_status);
        $this->assertTrue($refreshed->fresh()->updated_at->eq($refreshedAt));
        $this->assertSame('cancelled', $cancelled->fresh()->status);
        $this->assertTrue($cancelled->fresh()->updated_at->eq($cancelled->updated_at));

        // Equal exception explanations from different services are not a single
        // incident: the internal tracker keeps both service IDs visible.
        $notes = collect(ErrorTracker::recent(20))->filter(
            fn ($entry) => ($entry['ctx']['phase'] ?? null) === 'queue_dispatch'
        );
        $this->assertEqualsCanonicalizing([$refreshed->id, $cancelled->id], $notes->pluck('ctx.service')->all());
    }

    public function test_dead_failed_and_fresh_running_rows_stay_excluded_but_stale_locks_are_eligible(): void
    {
        $plan = $this->plan('arvan');
        $cancelled = $this->service($plan, ['status' => 'cancelled']);
        $terminated = $this->service($plan, ['status' => 'terminated']);
        $failed = $this->service($plan, ['provision_status' => 'failed']);
        $freshRunning = $this->service($plan, ['provision_status' => 'running']);
        Service::whereKey($freshRunning->id)->update(['updated_at' => now()]);
        $staleRunning = $this->service($plan, ['provision_status' => 'running']);
        $pending = $this->service($plan);
        $seen = [];

        $this->mockProvisioner(2, function (Service $service) use (&$seen): bool {
            $seen[] = $service->id;

            return false;
        });

        $this->artisan('provision:run')->assertSuccessful();
        $this->assertSame([$staleRunning->id, $pending->id], $seen);
        $this->assertSame('cancelled', $cancelled->fresh()->status);
        $this->assertSame('terminated', $terminated->fresh()->status);
        $this->assertSame('failed', $failed->fresh()->provision_status);
        $this->assertSame('running', $freshRunning->fresh()->provision_status);
    }
}
