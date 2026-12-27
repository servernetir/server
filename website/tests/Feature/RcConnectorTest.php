<?php

namespace Tests\Feature;

use App\Models\{User, Setting};
use App\Services\Licenses\{RcCatalog, RcGateway};
use App\Support\LicenseDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class RcConnectorTest extends TestCase
{
    use RefreshDatabase;

    private const PAGE = 'https://console.servernet.cloud/admin/settings/licenses';

    private function catalog(): array
    {
        $products = $bundles = [];
        foreach (RcCatalog::OFFERS as $key=>$spec) {
            [$id,$cost] = $spec;
            $row = ['id'=>$id, 'price'=>$cost/100, 'cycle_prices'=>[1=>$cost/100,3=>$cost*3/100]];
            if (isset($spec[2])) {
                $products[] = $row + ['api_name'=>strtoupper($spec[2]), 'cycles'=>[
                    ['months'=>1,'cycle_id'=>1,'price'=>$cost/100],
                    ['months'=>3,'cycle_id'=>3,'price'=>$cost*3/100],
                ]];
            } else {
                $bundles[] = $row + ['bundle_id'=>$id,'products'=>array_map(fn ($name)=>['name'=>$name],RcCatalog::members($key))];
            }
        }
        $common = ['success'=>true,'currency'=>'USD','max_registration_months'=>3];
        return ['products'=>$common+['products'=>$products,'count'=>26],
            'bundles'=>$common+['bundles'=>$bundles,'count'=>7],
            'balance'=>$common+['tier'=>'Bronze','balance'=>8]];
    }

    private function admin(string $role = 'admin'): void
    {
        $this->actingAs(User::create(['role'=>$role,'email'=>$role.'@example.org','name'=>'QA','password'=>'fixture-only']), 'web');
    }

    public function test_only_admin_can_save_checked_encrypted_credentials_without_opening_sales(): void
    {
        $key = bin2hex(random_bytes(16));
        $payload = ['password'=>$key,'action'=>'connect'];
        $catalog = $this->catalog();
        Http::fake(function ($request) use ($catalog, $key) {
            $this->assertSame('GET', $request->method());
            $this->assertTrue($request->hasHeader('X-API-Key', $key));
            $this->assertStringStartsWith('https://rclicense.net/api/v1/?endpoint=', $request->url());
            return Http::response($catalog[explode('=', $request->url())[1]]);
        });
        $this->post(self::PAGE, $payload)->assertRedirect();
        $this->admin('support');
        $this->post(self::PAGE, $payload)->assertForbidden();
        Http::assertNothingSent();
        $this->admin();
        $this->get(self::PAGE)->assertOk()->assertSee('RCLicense');
        $this->post(self::PAGE, $payload)->assertRedirect()->assertSessionHas('rc_check.balance','8.00');
        $this->assertSame($key, Setting::getSecret('rclicense_token'));
        $this->assertNotSame($key, Setting::get('rclicense_token'));
        $this->get(self::PAGE)->assertOk()->assertDontSee($key)->assertSee('8.00');
        $this->post(self::PAGE, ['action'=>'check'])->assertRedirect()->assertSessionHas('rc_check.balance','8.00');
        Http::assertSentCount(6);
        $this->assertFalse(RcCatalog::enabled());
        $this->assertDatabaseCount('services',0);
        $this->assertDatabaseCount('invoices',0);
    }

    public function test_bad_key_or_http_500_does_not_persist_any_credential_or_response(): void
    {
        $this->admin();
        Http::fake(['*'=>Http::response(['success'=>false,'message'=>'private upstream response'],500)]);
        foreach (['invalid', bin2hex(random_bytes(16))] as $key) {
            $this->post(self::PAGE, ['action'=>'connect','password'=>$key])->assertSessionHas('rc_check.error',true);
            $this->assertNull(Setting::getSecret('rclicense_token'));
            $this->get(self::PAGE)->assertDontSee('private upstream response')->assertDontSee($key);
        }
        Http::assertSentCount(1);
    }

    public function test_bronze_catalog_and_complete_retail_matrix(): void
    {
        $this->assertEqualsCanonicalizing(array_keys(LicenseDirectory::ITEMS),array_keys(RcCatalog::OFFERS));
        $good = $this->catalog();
        $this->assertSame(800, RcCatalog::verify(...$good));
        foreach (['balance.currency'=>'BDT','balance.tier'=>'Gold','balance.balance'=>-1,'products.products.0.api_name'=>'other',
            'products.products.0.cycles.1.cycle_id'=>6, 'products.products.0.cycle_prices.1'=>2.5,
            'bundles.bundles.0.products.0.name'=>'other', 'bundles.bundles.0.price'=>0] as $path=>$bad) {
            $copy = $good;
            data_set($copy,$path,$bad);
            try {
                RcCatalog::verify(...$copy);
                $this->fail($path);
            } catch (\RuntimeException $e) {
                $this->assertSame('License contract check failed',$e->getMessage());
            }
        }
        foreach (RcCatalog::OFFERS as $sku=>[$id,$cost]) {
            foreach ([1,3] as $term) {
                foreach (['fa','en','tr','ru','az','fr','ar'] as $lang) {
                    $q = RcCatalog::retail($sku,$term,$lang,250000);
                    $this->assertSame(($lang === 'fa' ? 2*$cost : $cost+100)*$term*2500,$q['total']);
                }
            }
        }
    }
}
