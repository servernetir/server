<?php

namespace Tests\Feature;

use App\Models\{Customer, Service, CloudInstance, CloudPlan, CloudLocation};
use App\Services\Cloud\{SaladClient, UnfulfilledGpuCleanup};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class UnfulfilledGpuCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_unchanged_empty_timeouts_after_seven_days_are_submitted_once(): void
    {
        Http::preventStrayRequests();
        config(['gpu_idle.enabled'=>true,'gpu_idle.enforce'=>true]);
        $customer = Customer::create(['email'=>'timeout@example.test','password'=>'test','status'=>'active']);
        CloudLocation::firstOrCreate(['code'=>'global-gpu'],['country'=>'XX','is_active'=>true]);
        $plan = CloudPlan::create(['provider'=>'salad','provider_ref'=>'test','location_code'=>'global-gpu',
            'provider_location'=>'global','public_name'=>'GPU','slug'=>'test-timeout','vcpu'=>4,'ram_mb'=>16384,
            'disk_gb'=>40,'price_irt'=>500000,'is_active'=>true,'is_interruptible'=>true]);
        $s = Service::create(['customer_id'=>$customer->id,'cloud_plan_id'=>$plan->id,'name'=>'GPU',
            'price'=>500000,'currency_code'=>'IRT','cycle'=>'monthly','billing_mode'=>'hourly','status'=>'cancelled',
            'cancelled_at'=>now()->subDays(6),'provision_status'=>'none','hold_reserve_irt'=>0,
            'provision_meta'=>['gpu_capacity_order'=>['state'=>'closed','closed_reason'=>'timeout',
                'stop_pending'=>false,'charge_pending'=>false]]]);
        $ref = 'sn-svc-'.$s->id;
        $v = CloudInstance::create(['service_id'=>$s->id,'provider'=>'salad','provider_ref'=>$ref,
            'location_code'=>'global-gpu','image_key'=>'gpu-jupyter','status'=>'off']);
        $client = \Mockery::mock(SaladClient::class);
        $client->shouldReceive('unfulfilledProof')->times(3)->andReturn(
            ['run'=>'a','stopped_at'=>now()->subDays(6)->toISOString()],
            ['run'=>'b','stopped_at'=>now()->subDays(8)->toISOString()]);
        $client->shouldReceive('gpuIdleReleaseState')->twice()->with($ref,'b')->andReturn('unknown','stopped_match');
        $client->shouldReceive('deleteServer')->once()->with($ref)->andReturn(['ok'=>true]);
        $worker = new UnfulfilledGpuCleanup($client);
        $worker->run();
        $s->update(['cancelled_at'=>now()->subDays(8),'hold_reserve_irt'=>10]);
        $worker->run();
        $s->update(['hold_reserve_irt'=>0]);
        $worker->run();
        $worker->run();
        $this->assertNull(data_get($v->fresh()->meta,'timeout_release'));
        $worker->run();
        $worker->run();
        $this->assertSame('b',data_get($v->fresh()->meta,'timeout_release.run'));
        $this->assertSame('off',$v->fresh()->status);
        $this->assertSame('cancelled',$s->fresh()->status);
    }
}
