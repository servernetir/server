<?php

namespace Tests\Feature;

use App\Models\{CloudLocation, CloudPlan, Customer, CustomerProfile, Service, Setting};
use App\Services\Cloud\{RobotAuction, RobotCpuOrders};
use App\Services\Finance\Wallet;
use Illuminate\Support\Facades\{Http, Mail};
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

final class RobotAuctionCheckoutTest extends TestCase
{
    use SeedsCatalogPricing;

    private string $rental = '85.0000';
    private int $posts = 0;
    private bool $nativeLinux = false;
    private bool $timeout = false;
    private string $receipt = 'in process';
    private Customer $buyer;
    private const FUNDS = 90000000;

    protected function setUp(): void
    {
        parent::setUp();
        // Each test has its own disposable SQLite connection. Supplier claims
        // are intentionally blocked while a parent test transaction is open.
        config(['database.default'=>'robot_fixture', 'database.connections.robot_fixture'=>
            ['driver'=>'sqlite','database'=>':memory:', 'foreign_key_constraints'=>true]]);
        $this->artisan('migrate',['--database'=>'robot_fixture'])->assertExitCode(0);
        Mail::fake();
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if (str_ends_with($request->url(), '/request.json')) {
                return Http::response(['data'=>['code'=>100,'authority'=>'A00000000000000000000000000000000001','fee'=>0],'errors'=>[]]);
            }
            if (str_ends_with($request->url(), '/verify.json')) {
                return Http::response(['data'=>['code'=>100,'ref_id'=>777,'fee'=>0],'errors'=>[]]);
            }
            if ($request->method() !== 'GET') {
                $this->posts++;
                if (str_ends_with($request->url(), '/order/server_market/transaction')) {
                    if ($this->timeout) { return Http::response([], 504); }
                    return Http::response(['transaction'=>['id'=>'B20261130-12345-123456']], 201);
                }
                return Http::response([], 403);
            }
            if (str_ends_with($request->url(),'/transaction/B20261130-12345-123456')) {
                return Http::response(['transaction'=>['id'=>'B20261130-12345-123456','status'=>$this->receipt,
                    'product'=>['id'=>3136988, 'datacenter'=>'HEL1-DC2','dist'=>$this->receipt==='ready'?'Debian 13 base':'Rescue system'],
                    'authorized_key'=>[],'comment'=>null,'addons'=>['primary_ipv4'],'server_ip'=>$this->receipt==='ready'?'8.8.4.4':null,
                    'server_number'=>$this->receipt==='ready'?987654:null,
                    'host_key'=>[['fingerprint'=>'SHA256:'.rtrim(base64_encode(hash('sha256','test-only-fixture-key',true)),'=')]]]]);
            }
            $ip = ['location'=>'HEL1','price'=>['net'=>'1.7000','gross'=>'1.7000','hourly_net'=>'0.0027','hourly_gross'=>'0.0027'],
                'price_setup'=>['net'=>'0.0000','gross'=>'0.0000']];
            $p = ['id'=>3136988, 'name'=>'Server Auction', 'cpu'=>'Intel Core i7-6700','datacenter'=>'HEL1-DC2',
                'description'=>['Intel Core i7-6700','4x RAM 8192 MB DDR4','2x SSD SATA 512 GB'],
                'traffic'=>'unlimited','memory_size'=>32,'hdd_size'=>512,'hdd_count'=>2,'dist'=>[$this->nativeLinux ? 'Debian 13 base' : 'Rescue system'],
                'price'=>$this->rental,'price_vat'=>$this->rental,'price_setup'=>'10.0000','price_setup_vat'=>'10.0000',
                'price_hourly'=>'0.1362','price_hourly_vat'=>'0.1362',
                'orderable_addons'=>[['id'=>'primary_ipv4','min'=>0,'max'=>1,'prices'=>[$ip]]]];
            return Http::response(match (parse_url($request->url(), PHP_URL_PATH)) {
                '/server/987654'=>['server'=>['server_number'=>987654,'server_ip'=>'8.8.4.4','dc'=>'HEL1-DC2','status'=>'ready','cancelled'=>false]],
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
        self::assertSame(1,$this->posts);
        $orders = app(RobotCpuOrders::class);
        self::assertSame('pending',$orders->operation($s)?->state);
        self::assertSame('running',$s->provision_status);
        self::assertNull($s->customerRemovalAction());
        self::assertFalse(app(\App\Services\Billing\UndeliveredRefund::class)->eligible($s));
        $runner = app(\App\Services\Cloud\RobotFulfillment::class);
        self::assertSame(1,$runner->poll());
        self::assertSame(1,$this->posts);
        Setting::put('robot_cpu_orders_enabled','0');
        $this->receipt = 'cancelled';
        $runner->advance($s);
        $runner->advance($s);
        self::assertSame('cancelled',$s->refresh()->status);
        self::assertSame('refunded',$i->refresh()->status);
        self::assertSame(self::FUNDS,app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(1,$this->posts);
        Setting::put('robot_cpu_orders_enabled','1');
        $page = $this->get($url)->assertOk();
        $data['token'] = $page->viewData('token');
        $this->post($url,$data)->assertRedirect()->assertSessionHasErrors();
        self::assertSame(1,Service::whereCustomerId($this->buyer->id)->count());
        self::assertSame(self::FUNDS,app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(1,$this->posts);
    }

    public function test_long_pending_receipt_is_flagged_for_review_without_automatic_refund(): void
    {
        [$url,$data] = $this->consent();
        $this->post($url,$data)->assertRedirect()->assertSessionHasNoErrors();
        $s = Service::whereCustomerId($this->buyer->id)->sole();
        $op = app(RobotCpuOrders::class)->operation($s);
        $op->update(['payload'=>array_replace($op->payload,['quoted_at'=>time()-86401])]);
        app(\App\Services\Cloud\RobotFulfillment::class)->advance($s);
        self::assertSame('manual',$s->refresh()->provision_status);
        self::assertSame('paid',$s->invoices()->sole()->status);
        self::assertSame(1,$this->posts);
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

    public function test_lost_receipt_can_neither_resubmit_nor_refund_an_unknown_order(): void
    {
        [$url,$data] = $this->consent();
        $this->timeout = true;
        $this->post($url,$data)->assertRedirect()->assertSessionHasNoErrors();
        $s = Service::whereCustomerId($this->buyer->id)->sole();
        $orders = app(RobotCpuOrders::class);
        self::assertSame('outcome_unknown',$orders->operation($s)?->state);
        self::assertSame('manual',$s->provision_status);
        self::assertNull($s->customerRemovalAction());
        self::assertFalse(app(\App\Services\Billing\UndeliveredRefund::class)->eligible($s));
        app(\App\Services\Cloud\RobotFulfillment::class)->advance($s,true);
        self::assertSame(1,$this->posts);
        self::assertSame('paid',$s->invoices()->sole()->status);
    }

    private function shortfall(int $balance = 4553914): array
    {
        $this->buyer->profiles()->delete();
        app(Wallet::class)->debit($this->buyer->id,'IRT',self::FUNDS-$balance,'fixture',null);
        [$url,$data] = $this->consent();
        $page = $this->get($url)->assertOk()->assertViewHas('online',true)->assertSee('id="sr-order"',false);
        $total = $page->viewData('total');
        self::assertSame($total-$balance, $page->viewData('due'));
        $this->post($url,$data)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($url,$data)->assertRedirect();
        $bill = $this->buyer->invoices()->sole();
        self::assertSame('topup',$bill->kind);
        self::assertNull($bill->service_id);
        self::assertSame($total-$balance, $bill->total);
        self::assertSame('unpaid',$bill->status);
        self::assertSame($balance, app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(0,Service::count());
        self::assertSame(0,$this->posts);
        $this->get(route('account.invoice',$bill,false))->assertOk()->assertSee('data-robot-funding',false);
        $registry = new \App\Services\Payment\GatewayRegistry();
        $registry->register(new \App\Services\Payment\ZarinPalGateway('aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee',sandbox:false));
        $gateway = new \App\Services\Payment\PaymentService($registry);
        $out = $gateway->begin($bill,'zarinpal',\Illuminate\Http\Request::create('/'));
        self::assertTrue($out->ok, (string)$out->error);
        self::assertSame($bill->total,(int)$out->payment->amount);
        return [$bill,$gateway,$out->payment,['Status'=>'OK','Authority'=>$out->payment->external_ref],$total];
    }

    public function test_unverified_buyer_online_shortfall_rechecks_and_submits_only_once(): void
    {
        [$bill,$gateway,$payment,$callback,$total] = $this->shortfall();
        self::assertTrue($gateway->settle($payment,$callback)->ok);
        self::assertTrue($gateway->settle($payment->fresh(),$callback)->ok);
        \App\Services\Cloud\RobotCheckout::settled($bill->id);
        $s = Service::sole();
        $invoice = $s->invoices()->sole();
        self::assertSame('paid',$bill->refresh()->status);
        self::assertSame('ordered',$bill->supplier_quote['state']);
        self::assertSame($invoice->id,$bill->supplier_quote['service_invoice']);
        self::assertSame($total,(int)$invoice->paid);
        self::assertSame('awaiting_provision',$s->status);
        self::assertSame('running',$s->provision_status);
        self::assertNull($s->activated_at);
        self::assertNull($s->next_due_at);
        self::assertSame((int)$this->buyer->id,(int)$s->customer_id);
        self::assertSame(0,app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(1,$this->posts);
        $this->get(route('account.invoice',$bill,false))->assertOk()->assertSee('/account/servers',false);
        $this->receipt = 'cancelled';
        app(\App\Services\Cloud\RobotFulfillment::class)->advance($s);
        self::assertSame($total,app(Wallet::class)->availableOf($this->buyer->id));
    }

    public function test_failed_payment_never_creates_any_order_or_debits_wallet(): void
    {
        [$bill,$gateway,$payment,$callback] = $this->shortfall(0);
        $callback['Status'] = 'NOK';
        self::assertFalse($gateway->settle($payment,$callback)->ok);
        \App\Services\Cloud\RobotCheckout::recover();
        self::assertSame(0,Service::count());
        self::assertSame('unpaid',$bill->refresh()->status);
        self::assertSame(0,app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(0,$this->posts);
    }

    public function test_price_change_after_gateway_redirect_only_credits_the_correct_wallet(): void
    {
        [$bill,$gateway,$payment,$callback,$total] = $this->shortfall();
        // Raise the actual quote above the existing hourly reserve floor.
        $this->rental = '140.0000';
        self::assertTrue($gateway->settle($payment,$callback)->ok);
        self::assertSame('credit_only',$bill->refresh()->supplier_quote['state']);
        self::assertSame(0,Service::count());
        self::assertSame($total,app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(0,$this->posts);
    }

    public function test_late_payment_cannot_purchase_a_server(): void
    {
        [$bill,$gateway,$payment,$callback,$total] = $this->shortfall(0);
        $this->travel(16)->minutes();
        self::assertTrue(\App\Services\Cloud\RobotCheckout::closed($bill));
        self::assertTrue($gateway->settle($payment,$callback)->ok);
        self::assertSame('credit_only',$bill->refresh()->supplier_quote['state']);
        self::assertSame(0,Service::count());
        self::assertSame($total,app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(0,$this->posts);
    }

    public function test_unverified_profile_can_pay_with_existing_credit_and_support_holds_still_apply(): void
    {
        $this->buyer->profiles()->update(['status'=>'draft','verified_at'=>null]);
        [$url,$data] = $this->consent();
        Setting::put('purchase_review_ticket_'.$this->buyer->id,'hold');
        $this->get($url)->assertOk()->assertViewHas('eligible',false)->assertDontSee('id="sr-order"',false);
        $this->post($url,$data)->assertRedirect();
        self::assertSame(0,Service::count());
        Setting::put('purchase_review_ticket_'.$this->buyer->id,'');
        $page = $this->get($url)->assertOk()->assertViewHas('eligible',true);
        $data['token']=$page->viewData('token');
        $this->post($url,$data)->assertRedirect()->assertSessionHasNoErrors();
        self::assertSame(1,$this->posts);
        self::assertSame('servernet-account-v1',Service::sole()->provision_meta['robot_cpu']['buyer']);
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function test_paid_machine_is_delivered_to_the_buyer_after_confirmed_install_only(): void
    {
        self::assertFalse(class_exists(\phpseclib4\Net\SFTP::class,false));
        self::assertTrue(class_alias(AuctionSftpFixture::class,\phpseclib4\Net\SFTP::class));
        $this->nativeLinux = true;
        [$bill,$gateway,$payment,$callback] = $this->shortfall(0);
        self::assertTrue($gateway->settle($payment,$callback)->ok);
        $service = $this->buyer->services()->sole();
        self::assertNull($service->activated_at);
        $this->receipt = 'ready';
        self::assertTrue(app(\App\Services\Cloud\RobotFulfillment::class)->advance($service));
        self::assertSame('active',$service->refresh()->status);
        self::assertSame('done',$service->provision_status);
        self::assertNotNull($service->activated_at);
        self::assertNotNull($service->next_due_at);
        self::assertSame((int)$service->id,(int)\App\Models\CloudInstance::sole()->service_id);
        self::assertSame(1,$this->posts);
        $this->get(route('account.servers',[],false))->assertOk()->assertSee('8.8.4.4');
    }

    public function test_all_locales_offer_online_payment_without_verified_profile(): void
    {
        $this->buyer->profiles()->delete();
        app(Wallet::class)->debit($this->buyer->id,'IRT',self::FUNDS,'fixture',null);
        [$path] = $this->consent();
        foreach (['fa','en','tr','ru','az','ar','fr'] as $lang) {
            $prefix = $lang === 'fa' ? '' : ($lang === 'tr' ? '/tr' : '/en');
            $url = 'https://console.servernet.cloud'.$prefix.$path.'?panel_lang='.$lang;
            $page = $this->get($url)->assertOk()->assertViewHas('online',true)->assertViewHas('eligible',true)
                ->assertSee('id="sr-order"',false)->assertSee('lang="'.$lang.'"',false)
                ->assertSee(e(\App\Support\RobotFundingCopy::note($lang)),false)
                ->assertDontSee('پروفایل تأییدشده');
            self::assertSame($page->viewData('total'),$page->viewData('due'));
        }
        self::assertSame(0,Service::count());
        self::assertSame(0,$this->posts);
    }

    public function test_support_block_during_gateway_payment_leaves_money_available(): void
    {
        [$bill,$gateway,$payment,$callback,$total] = $this->shortfall();
        Setting::put('purchase_review_ticket_'.$this->buyer->id,'hold');
        self::assertTrue($gateway->settle($payment,$callback)->ok);
        self::assertSame('credit_only',$bill->refresh()->supplier_quote['state']);
        self::assertSame(0,Service::count());
        self::assertSame($total,app(Wallet::class)->availableOf($this->buyer->id));
        self::assertSame(0,$this->posts);
    }
}

final class AuctionSftpFixture
{
    public function __construct(string $ip,int $port,int $timeout) {}
    public function setTimeout(int $seconds): void {}
    public function getServerPublicHostKey(): string { return 'ssh-test '.base64_encode('test-only-fixture-key'); }
    public function login(string $name,string $password): bool { return $name==='root' && strlen($password)===16; }
    public function exec(string $command): string { return 'debian 13'; }
}
