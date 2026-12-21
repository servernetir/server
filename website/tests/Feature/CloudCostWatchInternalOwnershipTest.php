<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\Customer;
use App\Models\InfraAsset;
use App\Models\Invoice;
use App\Models\Service;
use App\Services\Billing\BillingLifecycleActions;
use App\Services\Billing\ManagedVmBilling;
use App\Services\Billing\RenewalTerms;
use App\Services\Cloud\CloudManager;
use App\Services\Cloud\CloudProvider;
use App\Services\Finance\CloudCostWatch;
use App\Services\Provisioning\ProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class CloudCostWatchInternalOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private function asset(array $extra = []): InfraAsset
    {
        return InfraAsset::create($extra + [
            'provider' => 'proxmox', 'provider_ref' => '9101', 'name' => 'lab-worker',
            'role' => 'internal', 'link_state' => 'orphan', 'last_seen_at' => now(),
            'cost_eur_cents' => 500, 'cost_source' => 'manual', 'provider_status' => 'running',
        ]);
    }

    private function machine(array $extra = []): CloudInstance
    {
        return CloudInstance::create($extra + [
            'provider' => 'proxmox', 'provider_ref' => '9101', 'hostname' => 'lab-worker',
            'ipv4' => '192.0.2.20', 'status' => 'running',
        ]);
    }

    private function service(): Service
    {
        $c = Customer::create(['code'=>'SN-900001', 'email'=>'unit@example.test', 'password'=>'x', 'status'=>'active']);
        return Service::create(['customer_id'=>$c->id, 'name'=>'Managed test', 'currency_code'=>'IRT',
            'status'=>'active', 'cycle'=>'monthly', 'billing_mode'=>'cycle', 'price'=>10000,
            'activated_at'=>now()->subMonths(2), 'next_due_at'=>now()->subDays(3)->toDateString()])->refresh();
    }

    public function test_internal_estimates_include_unlinked_assets_once_and_render_unknown_rates(): void
    {
        Http::preventStrayRequests();
        $this->machine();
        $this->asset(['ip_mismatch'=>true]);
        $this->asset(['provider_ref'=>'9102','role'=>'reserve','name'=>'standby','cost_eur_cents'=>0]);
        $r = app(CloudCostWatch::class)->report();
        $this->assertSame([], $r['rows']);
        $this->assertSame(2, $r['internal_count']);
        $this->assertSame(500, $r['internalMonthly']);
        $this->assertSame(1, $r['internalMissing']);
        $this->assertSame(0, $r['monthly']);
        $locale = app()->getLocale();
        app()->setLocale('fa');
        $html = view('admin.partials.cloud-cost-watch')->render();
        foreach (['lab-worker','standby','€5.00','اختلاف نشانی','بدون برآورد'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $keys = array_keys(__('cloud_ledger'));
        foreach ([
            'en'=>['Internal costs','Reconciliation ledger'], 'tr'=>['İç maliyetler','Mutabakat defteri'],
            'ar'=>['التكاليف الداخلية','سجل المطابقة'], 'fr'=>['Coûts internes','Registre de rapprochement'],
            'ru'=>['Внутренние расходы','Журнал сверки'], 'az'=>['Daxili xərclər','Üzləşdirmə dəftəri'],
        ] as $lang=>$labels) {
            app()->setLocale($lang);
            $this->assertSame($keys, array_keys(__('cloud_ledger')));
            $markup = view('admin.partials.cloud-cost-watch')->render();
            foreach ($labels as $label) {
                $this->assertStringContainsString('aria-label="'.$label.'"', $markup);
            }
            $this->assertStringNotContainsString('cloud_ledger.', $markup);
            $this->assertStringNotContainsString('اختلاف نشانی', $markup);
        }
        app()->setLocale($locale);
        Http::assertNothingSent();
    }

    public function test_stale_assets_other_providers_and_customer_names_are_not_exemptions(): void
    {
        $s = $this->service();
        $this->machine();
        $this->asset(['provider'=>'hetzner']);
        $this->machine(['provider_ref'=>'9102']);
        $this->asset(['provider_ref'=>'9102','last_seen_at'=>now()->subDay()]);
        $this->machine(['provider_ref'=>'9103','hostname'=>$s->customer->code]);
        $this->asset(['provider_ref'=>'9103','name'=>$s->customer->code]);
        $this->machine(['provider_ref'=>'9104','service_id'=>$s->id]);
        $this->asset(['provider_ref'=>'9104']);
        $r = app(CloudCostWatch::class)->report();
        $this->assertCount(4, $r['rows']);
        $this->assertSame(1, $r['internal_count']);
        $this->assertContains('no_bill', collect($r['rows'])->firstWhere('service',$s->id)['codes']);
        $this->assertContains('ownership', collect($r['rows'])->firstWhere('service',$s->id)['codes']);
    }

    public function test_customer_code_is_loaded_for_verified_exemption_without_a_fleet_table(): void
    {
        $s = $this->service();
        config(['billing.complimentary_services'=>['customer_id'=>$s->customer_id,'customer_code'=>$s->customer->code]]);
        $s->update(['provision_meta'=>['internal_infrastructure'=>true,'internal_infrastructure_customer'=>$s->customer_id]]);
        $this->machine(['service_id'=>$s->id]);
        Schema::drop('infra_assets');
        $this->assertSame(1, app(CloudCostWatch::class)->report()['internal_count']);
        config(['billing.complimentary_services.customer_code'=>'different']);
        $this->assertSame(0, app(CloudCostWatch::class)->report()['internal_count']);
    }

    private function bound(string $driverClass = CloudProvider::class): array
    {
        $s = $this->service();
        $vm = $this->machine(['hostname'=>$s->customer->code, 'meta'=>['billing_service_id'=>$s->id]]);
        $pin = ['version'=>1,'service'=>$s->id,'customer'=>$s->customer_id,'instance'=>$vm->id,
            'provider'=>'proxmox','ref'=>'9101','hostname'=>$vm->hostname,'address'=>'192.0.2.42'];
        $s->update(['provision_meta'=>['billing_vm'=>$pin]]);
        $this->asset(['role'=>'customer','name'=>$vm->hostname,'ipv4'=>$pin['address'],'ip_mismatch'=>true,
            'link_state'=>'attached','service_id'=>$s->id,'customer_id'=>$s->customer_id]);
        $bill = Invoice::create(['service_id'=>$s->id,'customer_id'=>$s->customer_id,'kind'=>'service',
            'currency_code'=>'IRT','status'=>'unpaid','total'=>10000,'subtotal'=>10000,'tax'=>0,'paid'=>0,
            'issued_at'=>now()->subDays(7),'due_at'=>RenewalTerms::serviceDeadline($s)]);
        $driver = \Mockery::mock($driverClass);
        $this->mock(CloudManager::class)->shouldReceive('forInstance')->andReturn($driver);
        return [$s, $vm, $bill, $driver, ['ref'=>'9101','kind'=>'qemu','name'=>$vm->hostname,'ipv4'=>$pin['address'],'status'=>'running']];
    }

    public function test_only_overdue_and_unpaid_bound_vm_is_suspended_then_restored_after_payment(): void
    {
        [$s,$vm,$bill,$driver,$row] = $this->bound();
        $r = app(CloudCostWatch::class)->report();
        $this->assertContains('overdue', $r['rows'][0]['codes']);
        $this->assertContains('address', $r['rows'][0]['codes']);
        $this->assertSame($s->id, $r['ledger'][0]['service']);
        $this->assertNull($s->cloudInstance);
        $this->assertNull($vm->service_id);
        $on = ['ok'=>true]+$row;
        $off = ['status'=>'off']+$on;
        $driver->shouldReceive('listServers')->twice()->andReturn(['ok'=>true,'servers'=>[$on]],['ok'=>true,'servers'=>[$off]]);
        $driver->shouldReceive('serverStatus')->with('9101')->times(4)->andReturn($on,$off,$off,$on);
        $driver->shouldReceive('power')->with('9101','off')->once()->andReturn(['ok'=>true]);
        $driver->shouldReceive('power')->with('9101','on')->once()->andReturn(['ok'=>true]);
        $p = app(ProvisioningService::class);
        $this->assertSame('confirmed', BillingLifecycleActions::run($s, 'suspend', $p));
        $this->assertSame('off', $vm->fresh()->status);
        $s->update(['status'=>'suspended','suspended_at'=>now()]);
        $this->assertSame('deferred', BillingLifecycleActions::run($s,'unsuspend',$p));
        $bill->update(['paid'=>10000,'status'=>'paid']);
        $s->update(['next_due_at'=>now()->addMonth()->toDateString()]);
        $this->assertSame('deferred', BillingLifecycleActions::run($s,'suspend',$p));
        $this->assertSame('confirmed', BillingLifecycleActions::run($s,'unsuspend',$p));
        $this->assertSame('running', $vm->fresh()->status);
        $this->assertSame('192.0.2.20', $vm->fresh()->ipv4);
    }

    public function test_paid_future_mismatched_and_reassigned_vm_are_never_powered_off(): void
    {
        [$s,$vm,$bill,$driver,$row] = $this->bound();
        $driver->shouldNotReceive('power');
        $bill->update(['status'=>'paid','paid'=>10000]);
        $this->assertFalse(ManagedVmBilling::apply($s,'suspend')->ok);
        $bill->update(['status'=>'unpaid','paid'=>0,'due_at'=>now()->addWeek()]);
        $this->assertFalse(ManagedVmBilling::apply($s,'suspend')->ok);
        $bill->update(['due_at'=>RenewalTerms::serviceDeadline($s)]);
        $driver->shouldReceive('listServers')->once()->andReturn(['ok'=>true,'servers'=>[['name'=>'reused']+$row]]);
        $this->assertFalse(ManagedVmBilling::apply($s,'suspend')->ok);
        $vm->update(['meta'=>[]]);
        $this->assertFalse(ManagedVmBilling::apply($s,'suspend')->ok);
    }

    public function test_payment_during_shutdown_is_reconciled_without_resending_or_false_stop(): void
    {
        [$s,$vm,$bill,$driver,$row] = $this->bound();
        Http::fake();
        \Illuminate\Support\Facades\Mail::fake();
        $on = ['ok'=>true]+$row;
        $off = ['status'=>'off']+$on;
        $driver->shouldReceive('listServers')->times(4)->andReturn(
            ['ok'=>true,'servers'=>[$on]], ['ok'=>true,'servers'=>[$on]],
            ['ok'=>true,'servers'=>[$on]], ['ok'=>true,'servers'=>[$off]]);
        $driver->shouldReceive('serverStatus')->with('9101')->times(6)->andReturn($on,$on,$on,$on,$off,$on);
        $driver->shouldReceive('power')->with('9101','off')->once()->andReturn(['ok'=>true]);
        $driver->shouldReceive('power')->with('9101','on')->once()->andReturn(['ok'=>true]);
        $p = app(ProvisioningService::class);
        $this->assertSame('failed', BillingLifecycleActions::run($s, 'suspend', $p));
        $this->assertTrue(ManagedVmBilling::pending($s));
        $this->assertNull($s->fresh()->suspended_at);
        $this->assertFalse(ManagedVmBilling::apply($s,'suspend')->ok);
        $bill->update(['paid'=>10000,'status'=>'paid']);
        $s->update(['next_due_at'=>now()->addMonth()->toDateString()]);
        $this->assertSame('failed', BillingLifecycleActions::restorePaid($s, $p));
        $this->assertTrue(ManagedVmBilling::pending($s));
        $this->travel(20)->minutes();
        $this->artisan('services:lifecycle')->assertExitCode(0);
        $this->assertFalse(ManagedVmBilling::pending($s->fresh()));
        $this->assertSame('running', $vm->fresh()->status);
        $this->assertSame('active', $s->fresh()->status);
    }

    public function test_explicit_rejections_allow_retries_even_during_late_restoration(): void
    {
        [$s,$vm,$bill,$driver,$row] = $this->bound();
        $on = ['ok'=>true]+$row;
        $off = ['status'=>'off']+$on;
        $driver->shouldReceive('listServers')->times(4)->andReturn(
            ['ok'=>true,'servers'=>[$on]], ['ok'=>true,'servers'=>[$on]],
            ['ok'=>true,'servers'=>[$off]], ['ok'=>true,'servers'=>[$off]]);
        $driver->shouldReceive('serverStatus')->times(6)->andReturn($on,$on,$on,$off,$off,$on);
        $rejected = ['ok'=>false,'rejected'=>true];
        $driver->shouldReceive('power')->with('9101','off')->twice()->andReturn($rejected,['ok'=>true]);
        $driver->shouldReceive('power')->with('9101','on')->twice()->andReturn($rejected,['ok'=>true]);
        $this->assertFalse(ManagedVmBilling::apply($s,'suspend')->ok);
        $this->assertFalse(ManagedVmBilling::pending($s));
        $this->assertFalse(ManagedVmBilling::apply($s,'suspend')->ok);
        $bill->update(['paid'=>10000,'status'=>'paid']);
        $s->update(['next_due_at'=>now()->addMonth()->toDateString()]);
        $this->assertFalse(ManagedVmBilling::apply($s,'unsuspend')->ok);
        $this->assertSame('off',data_get($vm->fresh()->meta,'billing_power.target'));
        $this->assertTrue(ManagedVmBilling::apply($s,'unsuspend')->ok);
        $this->assertFalse(ManagedVmBilling::pending($s));
    }

    public function test_uncertain_transport_failure_must_not_submit_a_second_stop(): void
    {
        [$s,$vm,$bill,$driver,$row] = $this->bound();
        $driver->shouldReceive('listServers')->twice()->andReturn(['ok'=>true,'servers'=>[$row]]);
        $driver->shouldReceive('serverStatus')->twice()->andReturn(['ok'=>true]+$row);
        $driver->shouldReceive('power')->with('9101','off')->once()->andReturn(['ok'=>false]);
        $this->assertFalse(ManagedVmBilling::apply($s,'suspend')->ok);
        $this->assertTrue(ManagedVmBilling::pending($s));
        $this->assertFalse(ManagedVmBilling::apply($s,'suspend')->ok);
    }

    public function test_accepted_start_is_only_retried_after_a_terminal_failure_receipt(): void
    {
        [$s,$vm,$bill,$driver,$row] = $this->bound(\App\Services\Cloud\ProxmoxClient::class);
        $on = ['ok'=>true]+$row;
        $off = ['status'=>'off']+$on;
        $driver->shouldReceive('listServers')->times(4)->andReturn(
            ['ok'=>true,'servers'=>[$on]], ['ok'=>true,'servers'=>[$off]],
            ['ok'=>true,'servers'=>[$off]], ['ok'=>true,'servers'=>[$off]]);
        $driver->shouldReceive('serverStatus')->times(7)->andReturn($on,$off,$off,$off,$off,$off,$on);
        $driver->shouldReceive('power')->with('9101','off',true)->once()->andReturn(['ok'=>true]);
        $driver->shouldReceive('power')->with('9101','on',true)->twice()->andReturn(
            ['ok'=>true,'billing_task'=>'task-A'], ['ok'=>true,'billing_task'=>'task-B']);
        $driver->shouldReceive('billingTaskFailed')->with('task-A','9101','on')->twice()->andReturn(false,true);
        $this->assertTrue(ManagedVmBilling::apply($s,'suspend')->ok);
        $bill->update(['paid'=>10000,'status'=>'paid']);
        $s->update(['next_due_at'=>now()->addMonth()->toDateString()]);
        $this->assertFalse(ManagedVmBilling::apply($s,'unsuspend')->ok);
        $this->assertFalse(ManagedVmBilling::apply($s,'unsuspend')->ok);
        $this->assertSame('task-A',data_get($vm->fresh()->meta,'billing_power.task'));
        $this->assertTrue(ManagedVmBilling::apply($s,'unsuspend')->ok);
        $this->assertFalse(ManagedVmBilling::pending($s));
    }
}
