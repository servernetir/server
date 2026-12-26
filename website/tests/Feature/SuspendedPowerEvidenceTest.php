<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\Customer;
use App\Models\Service;
use App\Services\Cloud\CloudSuspensionAudit;
use App\Services\Cloud\LightNodeClient;
use App\Services\Cloud\SaladClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SuspendedPowerEvidenceTest extends TestCase
{
    use RefreshDatabase;

    private function vm(string $provider): CloudInstance
    {
        Http::preventStrayRequests();
        $customer = Customer::create(['email' => 'proof@example.test', 'status' => 'active', 'locale' => 'fa']);
        $service = Service::create(['customer_id' => $customer->id, 'name' => 'Fixture', 'currency_code' => 'IRT',
            'billing_mode' => 'cycle', 'cycle' => 'monthly', 'status' => 'suspended', 'price' => 1000]);
        return CloudInstance::create(['service_id' => $service->id, 'provider' => $provider,
            'provider_ref' => 'sn-svc-'.$service->id, 'status' => 'off', 'ipv4' => '192.0.2.10']);
    }

    public function test_stopped_gpu_requires_matching_group_and_zero_instances(): void
    {
        $vm = $this->vm('salad');
        $audit = app(CloudSuspensionAudit::class);
        $driver = $this->createMock(SaladClient::class);
        $proof = ['ok' => true, 'outcome' => 'stopped_empty', 'state' => 'stopped', 'instance_count' => 0];
        $driver->expects($this->exactly(3))->method('closedBillingState')->with($vm->provider_ref)
            ->willReturnOnConsecutiveCalls($proof, ['instance_count' => 1] + $proof, ['state' => 'running'] + $proof);
        $this->app->instance(SaladClient::class, $driver);
        $this->assertSame([], $audit->observe($vm)['issues']);
        $this->assertSame(['unknown'], $audit->observe($vm)['issues']);
        $this->assertSame(['running'], $audit->observe($vm)['issues']);
        $vm->update(['provider_ref' => 'sn-svc-9999']);
        $this->assertSame(['unknown'], $audit->observe($vm)['issues']);
        Http::assertNothingSent();
    }

    public function test_lightnode_never_reconciles_pending_orders_or_treats_absence_as_off(): void
    {
        $vm = $this->vm('lightnode');
        $audit = app(CloudSuspensionAudit::class);
        $driver = new class extends LightNodeClient {
            public string $state = 'off';
            public function radarPower(string $ref): string { return $this->state; }
            public function serverStatus(string $ref): array { throw new \LogicException('Unsafe driver call'); }
        };
        $this->app->instance(LightNodeClient::class, $driver);
        foreach (['off' => [], 'running' => ['running'], 'missing' => ['unknown'], 'building' => ['unknown']] as $state => $issues) {
            $driver->state = $state;
            $this->assertSame($issues, $audit->observe($vm)['issues']);
        }
        $this->assertSame('off', $vm->fresh()->status);
        $this->assertSame('suspended', $vm->service->fresh()->status);
        Http::assertNothingSent();
    }
}
