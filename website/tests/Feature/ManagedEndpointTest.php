<?php

namespace Tests\Feature;

use App\Models\{Customer,Service,Invoice,Payment};
use App\Services\Billing\{BillingLifecycleActions,ManagedEndpoint};
use App\Services\Payment\PaymentService;
use App\Services\Notify\CustomerNotifier;
use App\Services\Provisioning\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\{Http,Mail};
use Tests\TestCase;

class ManagedEndpointTest extends TestCase
{
    public function test_only_the_pinned_container_can_receive_a_soft_shutdown_and_start(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->artisan('migrate:fresh')->assertSuccessful();
        \App\Models\Setting::putSecret('proxmox_token_secret','fixture');
        $pin = ['name'=>'backup-sn123456','ref'=>'999','node'=>'test','code'=>'SN-123456',
            'identity'=>hash('sha256','network|disk')];
        $posts = [];
        $status = 'running';
        Http::preventStrayRequests();
        Http::fake(function ($req) use (&$status,&$posts,$pin) {
            $path = parse_url($req->url(),PHP_URL_PATH);
            $this->assertStringContainsString('/nodes/test/lxc/999/', $path);
            if ($req->method()==='POST') {
                $posts[] = basename($path);
                $status = basename($path)==='shutdown'?'stopped':'running';
                return Http::response(['data'=>'accepted']);
            }
            $config = ['hostname'=>$pin['name'],'net0'=>'network','rootfs'=>'disk','tags'=>'sftp;sn-123456'];
            return Http::response(['data'=>str_ends_with($path,'/config')?$config:['status'=>$status]]);
        });
        $p = app(\App\Services\Cloud\ProxmoxClient::class);
        $this->assertSame('unknown',$p->billingContainer(['identity'=>str_repeat('f',64)]+$pin,'stopped'));
        $this->assertSame('pending',$p->billingContainer($pin,'stopped'));
        $this->assertSame('stopped',$p->billingContainer($pin,'stopped'));
        $this->assertSame('pending',$p->billingContainer($pin,'running'));
        $this->assertSame('running',$p->billingContainer($pin));
        $this->assertSame(['shutdown','start'],$posts);
    }

    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    public function test_exact_paid_renewal_restores_both_kinds_without_duplicate_or_unrelated_actions(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->artisan('migrate:fresh')->assertSuccessful();
        Http::preventStrayRequests();
        Http::fake();
        Mail::fake();
        $this->app->instance(CustomerNotifier::class, \Mockery::spy(CustomerNotifier::class));
        foreach (['lxc','workflow'] as $kind) {
            $customer = Customer::create(['email' => uniqid().'@example.test','password' => 'fixture','status' => 'active']);
            $customer->refresh();
            $s = Service::create(['customer_id' => $customer->id, 'name' => 'Managed fixture', 'cycle' => 'monthly',
                'billing_mode' => 'cycle','currency_code' => 'IRT','price' => 100000,'status' => 'active',
                'activated_at' => now()->subMonths(2),'next_due_at' => now()->subDays(3)->toDateString()]);
            $pin = ['service' => $s->id, 'customer' => $customer->id, 'code' => $customer->code,
                'ref' => '12345', 'kind' => $kind, 'name' => 'backup-'.strtolower(str_replace('-', '', $customer->code)),
                'identity' => str_repeat('a',64), 'address' => '192.0.2.1','node' => 'test','version' => 'v1'];
            $s->update(['provision_meta' => ['managed_endpoint' => $pin]]);
            $invoice = Invoice::create(['customer_id' => $customer->id,'service_id' => $s->id,'kind' => 'service',
                'currency_code' => 'IRT','subtotal' => 100000,'total' => 100000,'paid' => 0,
                'status' => 'unpaid','due_at' => now()->subDays(3)]);
            $driver = new class extends ManagedEndpoint {
                public array $calls = [];
                public string $state = 'running';
                public function observe(array $pin): string { return $this->state; }
                protected function change(array $pin, string $desired): void {
                    $this->calls[] = $desired;
                    $this->state = $desired;
                }
            };
            $this->app->instance(ManagedEndpoint::class,$driver);
            $s->update(['provision_meta' => ['managed_endpoint' => array_replace($pin,['customer' => -1])]]);
            $this->assertFalse($driver->apply($s,'suspend')->ok);
            $s->update(['provision_meta' => ['managed_endpoint' => $pin]]);
            if ($kind === 'lxc') {
                $this->assertSame($s->id,ManagedEndpoint::owner($pin+['ipv4'=>$pin['address']])?->id);
                $this->assertNull(ManagedEndpoint::owner($pin+['ipv4'=>'192.0.2.2']));
            }
            $this->assertSame('confirmed',BillingLifecycleActions::run($s,'suspend',app(ProvisioningService::class)));
            $s->refresh()->update(['status'=>'suspended','suspended_at'=>now()]);
            $this->assertFalse($driver->apply($s,'unsuspend')->ok);
            $payment = Payment::create(['customer_id' => $customer->id,'invoice_id'=>$invoice->id,
                'gateway'=>'bale','currency_code'=>'IRT','amount'=>100000,'status'=>'redirected']);
            app(PaymentService::class)->settleConfirmed($payment,'confirmed');
            app(PaymentService::class)->settleConfirmed($payment,'confirmed');
            $this->assertSame('paid',$invoice->fresh()->status);
            $this->assertSame('active',$s->fresh()->status);
            $this->assertNull($s->fresh()->suspended_at);
            $this->assertSame(['stopped','running'],$driver->calls);
            $this->assertNull($s->fresh()->pendingManualAction());
        }
    }
}
