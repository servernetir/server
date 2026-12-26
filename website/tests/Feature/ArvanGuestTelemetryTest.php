<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\Customer;
use App\Models\Service;
use App\Services\Cloud\ArvanMonitoringHealth;
use App\Services\Cloud\ArvanObservationRegistry;
use App\Services\Cloud\ArvanObservationState;
use App\Services\Cloud\UnixPrometheusTrafficTransport;
use App\Services\Notify\AdminNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

use App\Services\Cloud\ArvanGuestTelemetry;
use App\Models\CloudProviderOperation;
use Illuminate\Http\Request;

class ArvanGuestTelemetryTest extends TestCase
{
    use RefreshDatabase;

    private ?string $nativeRoot = null;
    private mixed $nativeSocket = null;

    protected function tearDown(): void
    {
        if (is_resource($this->nativeSocket)) { fclose($this->nativeSocket); }
        if ($this->nativeRoot !== null) { File::deleteDirectory($this->nativeRoot); }
        parent::tearDown();
    }

    private function socket(): string
    {
        return $this->nativeRoot.UnixPrometheusTrafficTransport::RELATIVE;
    }

    private function openNativeSocket(): void
    {
        $this->nativeSocket = stream_socket_server('unix://'.$this->socket(), $errno, $error);
        $this->assertIsResource($this->nativeSocket);
        chmod($this->socket(), 0600);
    }

    private function centralReady(): void
    {
        $this->putRecord(ArvanObservationRegistry::TRANSPORT, ['version' => 1, 'enabled' => true,
            'operator_acceptance_sha256' => str_repeat('d', 64), 'approved_at' => time() - 60,
            'pin' => UnixPrometheusTrafficTransport::capture($this->nativeRoot)]);
        $this->putRecord(ArvanObservationRegistry::RUN, ['version' => 1, 'checked_at' => time(),
            'status' => 'enabled_observation_only', 'checked' => 1, 'observed' => 1, 'unknown' => 0]);
    }

    private function fixture(): array
    {
        Http::preventStrayRequests();
        $this->nativeRoot = sys_get_temp_dir().'/sn-mh-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists(dirname($this->socket()), 0700);
        chmod(dirname($this->socket()), 0700);
        $this->openNativeSocket();
        $this->app->bind(ArvanMonitoringHealth::class, fn () => new ArvanMonitoringHealth($this->nativeRoot));
        $this->centralReady();
        $customer = Customer::create(['email' => 'monitor-fixture@example.test', 'status' => 'active']);
        $service = Service::create(['customer_id' => $customer->id, 'name' => 'Synthetic monitor', 'status' => 'active',
            'currency_code' => 'IRT', 'billing_mode' => 'cycle']);
        $instance = CloudInstance::create(['service_id' => $service->id, 'provider' => 'arvan', 'status' => 'running',
            'provider_ref' => 'ir-test-sh1:00000000-0000-0000-0000-000000000001', 'ipv4' => '192.0.2.1']);
        $identity = ['service_id' => $service->id, 'instance_id' => $instance->id, 'customer_id' => $customer->id,
            'provider_ref' => $instance->provider_ref, 'enrollment_id' => str_repeat('a', 32), 'device' => 'ens3'];
        return [$service, $instance, $identity];
    }

    private function putRecord(string $key, array $value): void
    {
        DB::table('settings')->updateOrInsert(['key' => $key], ['value' => ArvanObservationState::encode($value)]);
    }

    private function provision(): array
    {
        [$s, $vm] = $this->fixture();
        $ref = $vm->provider_ref;
        $vm->update(['provider_ref' => null, 'status' => 'building']);
        $spec = ['labels' => ['snet-service' => (string) $s->id], 'name' => 'sn-svc-'.$s->id,
            'location_ref' => 'ir-test-sh1'];
        $bootstrap = \App\Services\Cloud\ArvanLinuxBootstrap::build('ubuntu')['script'];
        $script = ArvanGuestTelemetry::prepend($spec, $bootstrap);
        $this->assertTrue(str_ends_with($script, $bootstrap));
        $this->assertLessThanOrEqual(32768, strlen($script));
        $this->assertSame($script, ArvanGuestTelemetry::prepend($spec, $bootstrap));
        $vm->update(['provider_ref' => $ref, 'status' => 'running']);
        return [$s, $vm, CloudProviderOperation::where('action','interface_sample')->sole()];
    }

    private function sample($op, int $at, bool $valid = true, string $ip = '192.0.2.1', int $bytes = 100): int
    {
        $body = json_encode(['device'=>'eth0','sample_at'=>$at,'rx_bytes'=>$bytes,'tx_bytes'=>130,'boot_at'=>time()-800]);
        $sig = hash_hmac('sha256', $body, $valid ? hex2bin($op->payload['secret']) : 'wrong');
        $request = Request::create('https://console.servernet.cloud/system/arvan-interface-sample', 'POST', [], [], [],
            ['REMOTE_ADDR'=>$ip, 'HTTP_X_SN_OBSERVER'=>$op->operation_key,'HTTP_X_SN_SIGNATURE'=>$sig], $body);
        return (new ArvanGuestTelemetry)->receive($request)->getStatusCode();
    }

    private function age($op): void
    {
        $p = $op->refresh()->payload;
        $p['sample']['collected_at'] -= 30;
        $op->update(['payload'=>$p]);
    }

    public function test_only_fresh_signed_pair_is_healthy_and_has_no_billing_effect(): void
    {
        [$s, $vm, $op] = $this->provision();
        $time = time();
        $this->assertSame(403,$this->sample($op,$time-50,false));
        $this->assertSame(403,$this->sample($op,$time-50,true,'192.0.2.2'));
        $this->assertSame(403,$this->sample($op,$time-200));
        $this->assertSame(204,$this->sample($op,$time-50));
        $health = app(ArvanMonitoringHealth::class);
        $this->assertSame('guest_pair_unverified', $health->inspect()['issues'][$s->id]);
        $this->age($op);
        $this->assertSame(403,$this->sample($op,$time-50));
        $this->assertSame(204,$this->sample($op,$time-10,true,'192.0.2.1',200));
        $this->assertSame([], $health->inspect()['issues']);
        $this->assertSame('running', $vm->refresh()->status);
        $this->assertSame(0, $s->invoices()->count());
        $vm->update(['provider_ref'=>'ir-test-sh1:00000000-0000-0000-0000-000000000002']);
        $this->assertArrayHasKey($s->id,$health->inspect()['issues']);
        $this->age($op);
        $this->assertSame(403,$this->sample($op,$time));
    }

    public function test_counter_reset_needs_a_new_pair(): void
    {
        [$s, $vm, $op] = $this->provision();
        $this->assertSame(204,$this->sample($op,time()-60));
        $this->age($op);
        $this->assertSame(204,$this->sample($op,time()-20,true,'192.0.2.1',1));
        $this->assertSame('baseline',$op->fresh()->state);
        $this->assertArrayHasKey($s->id,app(ArvanMonitoringHealth::class)->inspect()['issues']);
    }
}
