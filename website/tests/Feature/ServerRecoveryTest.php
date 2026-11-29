<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Cloud\CloudPower;
use App\Services\Cloud\ProxmoxClient;
use App\Services\Cloud\ServerRecovery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ServerRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private const POINT = 'sn_daily_20261128_000000';
    private const MARKER = 'ServerNet daily disk recovery v1';
    private const TASK = 'UPID:testnode:00000001:00000001:00000001:qmrollback:999:test@pam:';
    private array $calls = [];
    private bool $finished = false;
    private string $exitStatus = 'OK';
    private bool $ramSnapshot = false;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::putSecret('proxmox_token_secret', 'fake');
        Setting::put('proxmox_api_url', 'https://pve.example.test/api2/json');
        Http::preventStrayRequests();
    }

    private function service(): Service
    {
        $customer = Customer::create(['code' => 'TEST-'.Str::random(8),
            'email' => Str::random(8).'@example.test', 'phone' => '09'.random_int(100000000, 999999999),
            'password' => bcrypt('fixture'), 'status' => 'active', 'locale' => 'en']);
        $service = Service::create(['customer_id' => $customer->id, 'name' => 'Fixture server',
            'status' => 'active', 'billing_mode' => 'periodic', 'cycle' => 'monthly', 'price' => 100,
            'provision_status' => 'done', 'provision_meta' => ['preserved' => true]]);
        CloudInstance::create(['service_id' => $service->id, 'provider' => 'proxmox', 'provider_ref' => '999',
            'status' => 'off', 'ipv4' => '192.0.2.1', 'image_key' => 'ubuntu-24.04']);
        return $service;
    }

    private function provider(string $state = 'stopped', bool $timeout = false, bool $finished = false): void
    {
        $this->finished = $finished;
        Http::fake(function ($request) use ($state, $timeout) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $this->calls[] = [$request->method(), $path];
            if (str_ends_with($path, '/cluster/resources')) {
                return Http::response(['data' => [['vmid' => 999, 'node' => 'testnode', 'type' => 'qemu', 'status' => 'stopped']]]);
            }
            if (str_ends_with($path, '/snapshot')) {
                return Http::response(['data' => [
                    ['name' => self::POINT, 'snaptime' => 1795824000, 'description' => self::MARKER],
                    ['name' => 'manual', 'snaptime' => 1795824001, 'description' => 'private'],
                    ['name' => 'current', 'snaptime' => 1795824002],
                ]]);
            }
            if (str_ends_with($path, '/snapshot/'.self::POINT.'/config')) {
                return Http::response(['data' => ['description' => self::MARKER] + ($this->ramSnapshot ? ['vmstate' => 'fixture:ram'] : [])]);
            }
            if (str_ends_with($path, '/status/current')) { return Http::response(['data' => ['status' => $state]]); }
            if (str_ends_with($path, '/rollback')) {
                if ($timeout) { throw new \Illuminate\Http\Client\ConnectionException('fixture timeout'); }
                return Http::response(['data' => self::TASK]);
            }
            if (str_contains($path, '/tasks/')) {
                return Http::response(['data' => ['status' => $this->finished ? 'stopped' : 'running', 'exitstatus' => $this->exitStatus]]);
            }
            throw new \LogicException('Unexpected fixture path '.$path);
        });
    }

    private function body(): array
    {
        return ['point' => hash('sha256', self::POINT), 'request_id' => (string) Str::uuid(),
            'confirm' => 'RESTORE', 'acknowledge' => '1'];
    }

    public function test_owner_sees_only_managed_points_and_explicit_data_loss_confirmation(): void
    {
        $s = $this->service(); $this->provider();
        $this->actingAs($s->customer, 'customer')->get('/account/cloud/'.$s->id.'/recovery')
            ->assertOk()->assertSee('RESTORE')->assertSee('UTC')->assertDontSee('testnode')->assertDontSee(self::TASK);
        $this->assertFalse(collect($this->calls)->contains(fn ($c) => $c[0] === 'POST'));
    }

    public function test_other_customer_cannot_read_or_restore_or_probe_provider(): void
    {
        $s = $this->service();
        $other = Customer::create(['code' => 'OTHER', 'email' => 'other@example.test', 'status' => 'active']);
        Http::fake();
        $this->actingAs($other, 'customer')->get('/account/cloud/'.$s->id.'/recovery')->assertNotFound();
        $this->post('/account/cloud/'.$s->id.'/recovery', $this->body())->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_restore_is_durable_idempotent_and_preserves_unrelated_service_metadata(): void
    {
        $s = $this->service(); $this->provider(); $data = $this->body();
        $this->actingAs($s->customer, 'customer')->post('/account/cloud/'.$s->id.'/recovery', $data)->assertRedirect();
        $this->post('/account/cloud/'.$s->id.'/recovery', $data)->assertRedirect();
        $this->assertSame('processing', data_get($s->fresh()->provision_meta, 'recovery_operation.state'));
        $this->assertTrue($s->fresh()->provision_meta['preserved']);
        $this->assertCount(1, array_filter($this->calls, fn ($c) => str_ends_with($c[1], '/rollback')));
    }

    public function test_running_vm_cannot_be_restored(): void
    {
        $s = $this->service(); $this->provider('running');
        $this->assertFalse(app(ServerRecovery::class)->restore($s, hash('sha256', self::POINT), (string) Str::uuid()));
        $this->assertFalse(collect($this->calls)->contains(fn ($c) => $c[0] === 'POST'));
    }

    public function test_missing_confirmation_does_not_contact_provider(): void
    {
        $s = $this->service(); Http::fake(); $body = $this->body(); unset($body['acknowledge']);
        $this->actingAs($s->customer, 'customer')->post('/account/cloud/'.$s->id.'/recovery', $body)->assertSessionHasErrors('acknowledge');
        Http::assertNothingSent();
    }

    public function test_timeout_stays_uncertain_and_blocks_a_second_dispatch_and_power(): void
    {
        $s = $this->service(); $this->provider(timeout: true);
        $this->assertFalse(app(ServerRecovery::class)->restore($s, hash('sha256', self::POINT), (string) Str::uuid()));
        $this->assertSame('uncertain', data_get($s->fresh()->provision_meta, 'recovery_operation.state'));
        $this->assertFalse(app(ServerRecovery::class)->restore($s->fresh(), hash('sha256', self::POINT), (string) Str::uuid()));
        $this->assertFalse(app(CloudPower::class)->execute($s->fresh(), 'on')['ok']);
        $this->assertCount(1, array_filter($this->calls, fn ($c) => str_ends_with($c[1], '/rollback')));
    }

    public function test_task_success_is_required_before_pending_operation_is_released(): void
    {
        $s = $this->service(); $this->provider();
        $this->assertTrue(app(ServerRecovery::class)->restore($s, hash('sha256', self::POINT), (string) Str::uuid()));
        $this->assertTrue(app(ServerRecovery::class)->observe($s->fresh())['pending']);
        $this->provider(finished: true);
        $result = app(ServerRecovery::class)->observe($s->fresh());
        $this->assertSame('done', $result['state']);
        $this->assertFalse($result['pending']);
        $this->assertFalse(collect($this->calls)->contains(fn ($c) => str_ends_with($c[1], '/status/start')));
    }

    public function test_invalid_point_or_wrong_task_guest_is_rejected(): void
    {
        $s = $this->service(); $this->provider();
        $this->assertFalse(app(ServerRecovery::class)->restore($s, str_repeat('0', 64), (string) Str::uuid()));
        $this->assertFalse(app(ProxmoxClient::class)->dailyRecoveryTask('888', self::TASK)['ok']);
        $this->assertFalse(collect($this->calls)->contains(fn ($c) => $c[0] === 'POST'));
    }

    public function test_failed_provider_task_remains_fenced_for_support_review(): void
    {
        $s = $this->service(); $this->provider();
        $this->assertTrue(app(ServerRecovery::class)->restore($s, hash('sha256', self::POINT), (string) Str::uuid()));
        $this->finished = true; $this->exitStatus = 'rollback failed';
        $result = app(ServerRecovery::class)->observe($s->fresh());
        $this->assertSame('uncertain', $result['state']);
        $this->assertTrue($result['pending']);
        $this->assertFalse(app(CloudPower::class)->execute($s->fresh(), 'on')['ok']);
    }

    public function test_ram_snapshot_is_rejected_to_prevent_implicit_auto_start(): void
    {
        $s = $this->service(); $this->provider(); $this->ramSnapshot = true;
        $this->assertFalse(app(ServerRecovery::class)->restore($s, hash('sha256', self::POINT), (string) Str::uuid()));
        $this->assertFalse(collect($this->calls)->contains(fn ($c) => $c[0] === 'POST'));
    }

    public function test_recovery_page_renders_in_all_three_customer_languages(): void
    {
        $s = $this->service(); $this->provider();
        $this->actingAs($s->customer, 'customer');
        foreach (['' => 'نقاط بازیابی روزانه', '/en' => 'Daily recovery points', '/tr' => 'Günlük kurtarma noktaları'] as $prefix => $title) {
            $this->get($prefix.'/account/cloud/'.$s->id.'/recovery')->assertOk()->assertSee($title)
                ->assertDontSee('recovery.warning')->assertDontSee('testnode');
        }
    }

    public function test_delete_rebuild_and_password_reset_cannot_overlap_pending_recovery(): void
    {
        $s = $this->service();
        $s->update(['provision_meta' => ['preserved' => true, 'recovery_operation' => ['state' => 'uncertain']]]);
        $this->assertTrue(ServerRecovery::pending($s->fresh()));
        Http::fake();
        $p = app(ProxmoxClient::class);
        $this->assertFalse($p->deleteServer('999')['ok']);
        $this->assertFalse($p->rebuild('999', '9000')['ok']);
        $this->assertFalse($p->resetPassword('999')['ok']);
        Http::assertNothingSent();
    }

    public function test_lifecycle_mutex_also_blocks_recovery_before_dispatch(): void
    {
        $s = $this->service(); Http::fake();
        $lock = Cache::lock('cloud-power:'.$s->id, 300);
        $this->assertTrue($lock->get());
        try {
            $this->assertFalse(app(ServerRecovery::class)->restore($s, hash('sha256', self::POINT), (string) Str::uuid()));
            $this->assertFalse(app(ProxmoxClient::class)->deleteServer('999')['ok']);
            Http::assertNothingSent();
        } finally { $lock->release(); }
    }

    public function test_unresolved_customer_api_power_operation_blocks_recovery(): void
    {
        $s = $this->service(); Http::fake();
        foreach (['processing', 'uncertain'] as $state) {
            DB::table('customer_api_operations')->where('service_id', $s->id)->delete();
            DB::table('customer_api_operations')->insert(['public_id' => (string) Str::uuid(),
                'customer_id' => $s->customer_id, 'service_id' => $s->id,
                'key_hash' => hash('sha256', $state), 'fingerprint' => str_repeat('f', 64),
                'action' => 'power:on', 'state' => $state, 'created_at' => now(), 'updated_at' => now()]);
            $this->assertFalse(app(ServerRecovery::class)->restore($s, hash('sha256', self::POINT), (string) Str::uuid()));
        }
        Http::assertNothingSent();
    }
}
