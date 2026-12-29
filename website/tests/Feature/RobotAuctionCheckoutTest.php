<?php

namespace Tests\Feature;

use App\Models\{CloudLocation, CloudPlan, Customer, CustomerProfile, Service, Setting};
use App\Services\Cloud\{RobotAuction, RobotCpuOrders};
use App\Services\Finance\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http, Mail};
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class RobotAuctionCheckoutTest extends TestCase
{
    use RefreshDatabase, SeedsCatalogPricing;

    private string $rental = '85.0000';
    private int $posts = 0;
    private Customer $buyer;
    private const FUNDS = 90000000;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if ($request->method() !== 'GET') {
                $this->posts++;
                return Http::response([], 403);
            }
            $ip = ['location'=>'HEL1','price'=>['net'=>'1.7000','gross'=>'1.7000','hourly_net'=>'0.0027','hourly_gross'=>'0.0027'],
                'price_setup'=>['net'=>'0.0000','gross'=>'0.0000']];
            $p = ['id'=>3136988, 'name'=>'Server Auction', 'cpu'=>'Intel Core i7-6700','datacenter'=>'HEL1-DC2',
                'description'=>['Intel Core i7-6700','4x RAM 8192 MB DDR4','2x SSD SATA 512 GB'],
                'traffic'=>'unlimited','memory_size'=>32,'hdd_size'=>512,'hdd_count'=>2,'dist'=>['Rescue system'],
                'price'=>$this->rental,'price_vat'=>$this->rental,'price_setup'=>'10.0000','price_setup_vat'=>'10.0000',
                'price_hourly'=>'0.1362','price_hourly_vat'=>'0.1362',
                'orderable_addons'=>[['id'=>'primary_ipv4','min'=>0,'max'=>1,'prices'=>[$ip]]]];
            return Http::response(match (parse_url($request->url(), PHP_URL_PATH)) {
                '/order/currency'=>['currency'=>'EUR'],
                '/order/server_market/product'=>[['product'=>$p]],
                '/order/server_market/product/3136988'=>['product'=>$p],
                default=>[],
            });
        });
        $this->seedCatalogPricing();
        Setting::put('cloud_margin_pct','5');
        Setting::put('pricing_fx_fee_pct_hetzner','18');
        Setting::put('pricing_fx_fee_pct','21');
        Setting::putSecret('hetzner_robot_user','fixture');
        Setting::putSecret('hetzner_robot_pass','fixture');
        Setting::put('robot_cpu_orders_enabled','1');
        CloudLocation::updateOrCreate(['code'=>'fi-helsinki'],['country'=>'FI','city'=>'Helsinki','is_active'=>true,
            'label_fa'=>'Helsinki','label_en'=>'Helsinki','label_tr'=>'Helsinki']);
        $this->buyer = Customer::create(['email'=>'fixture@example.test','password'=>'fixture',
            'phone'=>'+4915112345678','locale'=>'en','status'=>'active']);
        $profile = CustomerProfile::create(['customer_id'=>$this->buyer->id,'type'=>'individual','is_default'=>true,
            'status'=>'verified','first_name'=>'Test','last_name'=>'Customer','country'=>'DE','city'=>'Berlin',
            'address'=>'Fixture address','mobile'=>'+4915112345678','email'=>$this->buyer->email]);
        $profile->forceFill(['verified_at'=>now()])->save();
        $this->actingAs($this->buyer,'customer');
        app(Wallet::class)->credit($this->buyer->id,'IRT',self::FUNDS,'fixture',null);
    }

    private function consent(): array
    {
        $catalog = app(RobotAuction::class);
        self::assertTrue($catalog->refresh());
        $item = $catalog->snapshot()['offers'][0];
        self::assertNotNull($item['url']);
        self::assertArrayNotHasKey('provider_ref',$item);
        $row = $catalog->lookup($item['id']);
        self::assertSame(12211,$row['cost_eur_cents']);
        self::assertSame(1180,$row['setup_eur_cents']);
        self::assertSame(0,CloudPlan::whereProviderRef('market-3136988')->count());
        $url = route('account.robot.order',['offer'=>$item['id']],false);
        $page = $this->get($url)->assertOk()->assertViewHas('eligible',true);
        return [$url,['token'=>$page->viewData('token'),'accepted'=>'1','image'=>'Debian 13 base'],$row];
    }

    public function test_one_exact_invoice_and_debit_even_after_token_replay(): void
    {
        [$url,$data,$row] = $this->consent();
        $this->post($url,$data)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($url,$data)->assertRedirect();
        $s = Service::whereCustomerId($this->buyer->id)->sole();
        $i = $s->invoices()->sole();
        self::assertSame('paid',$i->status);
        self::assertSame('awaiting_provision',$s->status);
        self::assertTrue(RobotCpuOrders::signed($s));
        self::assertNull($s->activated_at);
        self::assertNull($s->next_due_at);
        self::assertSame($row['monthly_irt'],(int)$s->price);
        self::assertSame($row['monthly_irt']+$row['setup_irt'],(int)$i->subtotal);
        self::assertSame(self::FUNDS-$i->total,app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(0,$this->posts); // RefreshDatabase holds the outer transaction.
    }

    public function test_rental_change_blocks_checkout_and_preserves_credit(): void
    {
        [$url,$data] = $this->consent();
        $this->rental = '140.0000';
        $this->post($url,$data)->assertRedirect()->assertSessionHasErrors();
        self::assertSame(0,Service::whereCustomerId($this->buyer->id)->count());
        self::assertSame(self::FUNDS,app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(0,$this->posts);
    }

    public function test_seven_public_catalogues_render_without_cost_or_supplier_references(): void
    {
        $catalog = app(RobotAuction::class);
        self::assertTrue($catalog->refresh());
        foreach (['fa','en','tr','ru','fr','ar','az'] as $lang) {
            $url = ($lang === 'fa' ? '' : '/'.$lang).'/dedicated/auction';
            $page = $this->get($url)->assertOk();
            $page->assertSee('lang="'.$lang.'"',false)->assertSee('Intel Core i7-6700')
                ->assertDontSee('market-3136988')->assertDontSee('cost_eur_cents');
            $json = $this->getJson($url.'?feed=1')->assertOk()->json();
            self::assertSame($lang === 'fa'?'IRT':'EUR',$json['currency']);
            self::assertCount(1,$json['offers']);
            self::assertSame(0,$this->posts);
        }
    }

    public function test_margin_change_invalidates_cached_approval_without_debit(): void
    {
        [$url,$data] = $this->consent();
        Setting::put('cloud_margin_pct','7');
        $this->post($url,$data)->assertRedirect()->assertSessionHasErrors();
        self::assertSame(0,Service::whereCustomerId($this->buyer->id)->count());
        self::assertSame(self::FUNDS,app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(0,$this->posts);
    }
}
