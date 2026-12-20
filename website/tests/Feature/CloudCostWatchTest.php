<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\Customer;
use App\Models\Service;
use App\Services\Finance\CloudCostWatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class CloudCostWatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_stale_suspension_is_never_booked_as_a_loss_or_a_verified_stop(): void
    {
        Http::preventStrayRequests();
        $c = Customer::create(['email'=>'control@example.test','password'=>'x','status'=>'active']);
        $s = Service::create(['customer_id'=>$c->id,'status'=>'suspended','name'=>'Fixture','currency_code'=>'IRT',
            'billing_mode'=>'cycle','cycle'=>'monthly','price'=>120000]);
        CloudInstance::create(['provider'=>'hetzner','provider_ref'=>'414','service_id'=>$s->id,
            'image_key'=>'ubuntu','location_code'=>'de','status'=>'running','hostname'=>'test']);
        $r = app(CloudCostWatch::class)->report();
        $this->assertSame(0, $r['exposed']);
        $this->assertContains('stale', $r['rows'][0]['codes']);
        $this->assertContains('no_bill', $r['rows'][0]['codes']);
        $this->assertStringContainsString('رسید کهنه', view('admin.partials.cloud-cost-watch')->render());
        $this->assertSame('suspended', $s->fresh()->status);
        Http::assertNothingSent();
    }
}
