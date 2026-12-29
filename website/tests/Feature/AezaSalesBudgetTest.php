<?php

namespace Tests\Feature;

use App\Models\{CloudPlan, Setting};
use App\Services\Cloud\{CloudManager, CloudProvider, CloudPricingSnapshot, CloudSalesHealth};
use App\Services\Notify\AdminNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{File, Http};
use Tests\Support\NavasanRates;
use Tests\TestCase;

use App\Services\Cloud\AezaSalesBudget as Budget;
class AezaSalesBudgetTest extends TestCase
{
    use RefreshDatabase;
    private string $originalStorage;
    private string $watchStorage;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        NavasanRates::store();
        app(CloudPricingSnapshot::class)->publish([100000, 200000, 150000]);
        $this->originalStorage = storage_path();
        $this->watchStorage = sys_get_temp_dir().'/cloud-sales-test-'.bin2hex(random_bytes(8));
        mkdir($this->watchStorage.'/app', 0700, true);
        $this->app->useStoragePath($this->watchStorage);
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->originalStorage);
        File::deleteDirectory($this->watchStorage);
        parent::tearDown();
    }

    private function plan(string $provider): CloudPlan
    {
        return CloudPlan::create(['provider' => $provider, 'provider_ref' => $provider.'-test',
            'location_code' => 'de-falkenstein', 'slug' => $provider.'-test', 'public_name' => 'Test',
            'vcpu' => 1, 'ram_mb' => 1024, 'disk_gb' => 20,
            'cost_eur_cents' => 1000, 'price_eur_cents' => 1500, 'price_irt' => 3000000,
            'is_active' => true, 'in_stock' => true, 'admin_disabled' => false]);
    }

    public function test_stale_missing_insufficient_and_reserved_funds_only_block_this_provider(): void
    {
        $p = $this->plan('aeza');
        $this->plan('hetzner');
        Setting::put(Budget::KEY, '1');
        Setting::put('pricing_fx_fee_pct_aeza', '11');
        $file = storage_path('app/private/aeza-sales-v1/budget.json');
        mkdir(dirname($file),0700,true);
        $this->assertSame(['hetzner'], CloudPlan::sellable()->pluck('provider')->all());
        $budget = ['balance'=>2724, 'reserve'=>2250,'ok'=>true,'at'=>time()];
        foreach ([['ok'=>false],['at'=>time()-700],['at'=>time()+60],['balance'=>2250],['reserve'=>null]] as $bad) {
            file_put_contents($file,json_encode($bad+$budget));
            $this->assertSame(0,Budget::ceiling());
        }
        file_put_contents($file,json_encode($budget));
        $this->assertSame(527,Budget::ceiling());
        $this->assertTrue(Budget::blocked($p));
        $p->update(['cost_eur_cents'=>500]);
        $this->assertFalse(Budget::blocked($p));
        $this->assertSame(2,CloudPlan::sellable()->count());
        $p->update(['cost_hour_eur_micro'=>4500]);
        $this->assertSame(1,CloudPlan::sellable()->count());
        $p->update(['cost_hour_eur_micro'=>null,'admin_disabled'=>true]);
        $this->assertSame(1,CloudPlan::sellable()->count());
        $p->update(['admin_disabled'=>false]);
        $spec = ['term'=>'month','name'=>'sn-svc-23','plan_ref'=>'aeza-test','max_cost_eur_cents'=>500,
            'vcpu'=>1,'ram_mb'=>1024,'disk_gb'=>20];
        $cat = ['ok'=>true,'plans'=>[['provider_ref'=>'aeza-test','cost_eur_cents'=>500,'in_stock'=>true]+$spec]];
        $acct = ['ok'=>true,'body'=>['currency'=>'EUR','balance'=>2700]];
        foreach ([['term'=>'hour'],['plan_ref'=>'other'],['vcpu'=>2],['max_cost_eur_cents'=>501]] as $bad) {
            $this->assertFalse(Budget::claim($bad+$spec,$cat,$acct));
        }
        $this->assertFalse(Budget::claim($spec,$cat,['ok'=>true,'body'=>['currency'=>'EUR','balance'=>2699]]));
        $this->assertTrue(Budget::claim($spec,$cat,$acct));
        $this->assertFalse(Budget::claim(['name'=>'sn-svc-24']+$spec,$cat,$acct));
        $this->assertSame(['hetzner'],CloudPlan::sellable()->pluck('provider')->all());
    }
}
