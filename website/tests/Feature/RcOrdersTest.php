<?php

namespace Tests\Feature;

use App\Models\{CreditEntry, Customer, Invoice, Payment, Service, Setting};
use App\Services\Billing\{RcCatalog, RcOrders, RcWorker, RenewalTerms};
use App\Services\ExchangeRate;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Cache, Http};
use Tests\TestCase;

final class RcOrdersTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Support\ExercisesStoreLocales;

    #[\PHPUnit\Framework\Attributes\DataProvider('salesLocales')]
    public function test_localized_license_confirmation_to_active_once(string $language): void
    {
        $link = $this->post('https://servernet.cloud/services/licenses/checkout', [
            'language' => $language, 'server_ipv4' => '8.8.8.8', 'license' => 'cpanel', 'term' => '1',
        ])->assertStatus(303)->headers->get('Location');
        $page = $this->get($link)->assertOk()->assertSee(trans('rc-license.confirm', [], $language));
        self::assertSame(1, preg_match('/name="nonce" value="([a-f0-9]+)"/', $page->getContent(), $nonce));
        $action = explode('?', $link)[0].'/order';
        $input = ['nonce' => $nonce[1], 'confirm' => '1', 'panel_lang' => $language];
        $this->post($action, $input)->assertStatus(303);
        $this->post($action, $input)->assertStatus(409);
        $invoice = Invoice::sole();
        self::assertSame('unpaid', $invoice->status);
        $worker = app(RcWorker::class);
        $worker->run();
        self::assertSame(0, $this->writes);
        $this->pay($invoice);
        $worker->run();
        $worker->run();
        self::assertSame('active', $invoice->fresh()->service->status);
        self::assertSame(1, $this->writes);
    }


    private Customer $buyer;
    private int $writes = 0;
    private string $mode = 'ok';
    private int $funds = 800;
    private string $expiry = '';
    private string $sku = 'cpanel';
    private int $term = 1;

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

    protected function setUp(): void
    {
        parent::setUp();
        $pilot = ['ru','az','ar','fr'];
        config(['international-market.home_only_locales'=>$pilot,'international-market.shared_products_locales'=>$pilot]);
        $this->buyer = Customer::create(['email'=>'rc@example.org','phone'=>'09122222222',
            'password'=>'test-only','status'=>'active','locale'=>'en']);
        $this->actingAs($this->buyer,'customer');
        Setting::putSecret('rclicense_token', bin2hex(random_bytes(16)));
        Setting::put('rclicense_sales','1');
        Cache::put('rclicense.available',800,150);
        $this->mock(ExchangeRate::class, function ($mock) {
            $mock->shouldReceive('toToman')->with('USD')->andReturn(250000);
            $mock->shouldReceive('toToman')->with('EUR')->andReturn(300000);
            $mock->shouldIgnoreMissing();
        });
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if (!str_starts_with($request->url(),'https://rclicense.net/api/v1/?')) return Http::response([],503);
            parse_str(parse_url($request->url(),PHP_URL_QUERY),$params);
            $op = $params['endpoint'];
            $catalog = $this->catalog();
            $catalog['balance']['balance'] = $this->funds/100;
            if (isset($catalog[$op])) return Http::response($catalog[$op]);
            $names = RcCatalog::members($this->sku);
            $members = [];
            foreach ($names as $i=>$name) $members[] = ['product_name'=>$name,'license_id'=>101+$i,'license_key'=>'private-test-key'];
            $ok = ['currency'=>'USD','success'=>true];
            if ($op === 'license.info') return Http::response($ok + ['data'=>[
                'license_id'=>(int) $params['license_id'], 'api_name'=>$names[$params['license_id']-101],
                'status'=>'active','auto_renew'=>0, 'expires_at'=>$this->expiry,
                'ip_address'=>$this->mode === 'ip' ? '9.9.9.9' : '8.8.8.8',
            ]]);
            if (str_ends_with($op,'.auto_renew')) return Http::response(['success'=>(int) $request['auto_renew'] === 0]);
            $this->writes++;
            if ($this->mode === 'timeout') throw new \Illuminate\Http\Client\ConnectionException('uncertain');
            if ($this->mode === 'partial') array_pop($members);
            $renew = str_ends_with($op,'.renew');
            $this->expiry = ($renew ? \Carbon\Carbon::parse($this->expiry) : now())->addMonthsNoOverflow($this->term)->toDateTimeString();
            if ($this->mode === 'expiry') $this->expiry = now()->subDay()->toDateTimeString();
            if ($this->mode === 'currency') $ok['currency']='BDT';
            return Http::response($ok + ['data'=>['license_id'=>101,'bundle_license_id'=>500,
                'ip_address'=>'8.8.8.8','price'=>$this->mode === 'price' ? 99 : RcCatalog::OFFERS[$this->sku][1]*$this->term/100,
                'licenses'=>$members,'failed_products'=>[], 'expires_at'=>$this->expiry,'new_expiry'=>$this->expiry]]);
        });
    }

    private function buy(): Invoice
    {
        return RcOrders::create($this->buyer,RcCatalog::quote($this->sku,$this->term,'en'),'8.8.8.8');
    }

    private function pay(Invoice $invoice): void
    {
        $payment = Payment::create(['customer_id'=>$this->buyer->id, 'invoice_id'=>$invoice->id, 'currency_code'=>'IRT',
            'amount'=>$invoice->total,'status'=>'pending','gateway'=>'credit']);
        foreach ([1,2] as $_) {
            app(PaymentService::class)->settleConfirmed($payment->fresh(),'rc-'.$payment->id);
        }
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('paid', RcOrders::job($invoice->fresh()->service)['state']);
    }

    public function test_every_market_has_private_confirmation_and_only_server_priced_orders(): void
    {
        foreach (['en','ru','tr','fa','az','fr','ar'] as $i=>$lang) {
            $this->travel(65)->seconds();
            Cache::put('rclicense.available',800,150);
            $ip = '8.8.4.'.($i+1);
            $data = ['language'=>$lang,'server_ipv4'=>$ip,'license'=>'softaculous','term'=>'1'];
            $this->get('https://servernet.cloud'.($lang==='fa'?'':'/'.$lang).'/services/licenses')
                ->assertOk()->assertSee('data-prices',false)->assertSee(trans('rc-license.next',[],$lang))
                ->assertSee('<title>'.trans('license-guide.seo_hub',[],$lang), false);
            // A search title may mention a price only while the page shows one.
            foreach (['cpanel' => 'seo_buy', 'directadmin-bundle' => 'seo_pack_buy'] as $sku => $titleKey) {
                $name = ($titleKey === 'seo_pack_buy' ? trans('license-guide.pack',[],$lang).' ' : '').\App\Support\LicenseDirectory::ITEMS[$sku][0];
                $this->get('https://servernet.cloud'.($lang==='fa'?'':'/'.$lang).'/services/licenses/'.$sku)->assertOk()
                    ->assertSee('<title>'.trans('license-guide.'.$titleKey,['name'=>$name],$lang), false);
            }
            $link = $this->post('https://servernet.cloud/services/licenses/checkout',$data)->assertStatus(303)->headers->get('Location');
            $this->assertStringNotContainsString($ip,$link);
            $page = $this->get($link)->assertOk()->assertSee($ip)->assertSee(trans('rc-license.confirm',[],$lang));
            preg_match('/name="nonce" value="([a-f0-9]+)"/',$page->getContent(),$nonce);
            $post = ['nonce'=>$nonce[1],'confirm'=>'1','panel_lang'=>$lang,'price'=>1,'license'=>'cpanel'];
            $url = explode('?',$link)[0].'/order';
            $this->post($url,$post)->assertStatus(303);
            $this->post($url,$post)->assertStatus(409);
            $invoice = Invoice::latest('id')->firstOrFail();
            $this->assertSame($lang === 'fa' ? 250000 : 375000, (int) $invoice->total);
            $this->assertSame($ip, $invoice->service->domain);
            $this->assertTrue($invoice->isPayable());
        }
        $this->assertDatabaseCount('invoices',7);
        $this->assertSame(0,$this->writes);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('offers')]
    public function test_payment_worker_and_seven_day_renewal_are_idempotent(string $sku, int $months): void
    {
        $this->sku = $sku;
        $this->term = $months;
        $invoice = $this->buy();
        $worker = app(RcWorker::class);
        $worker->run();
        $this->assertSame(0,$this->writes);
        $this->pay($invoice);
        $this->assertNull($invoice->fresh()->service->next_due_at);
        $this->assertSame(0,$this->writes);
        $worker->run();
        $worker->run();
        $service = $invoice->fresh()->service;
        $this->assertSame(1,$this->writes);
        $this->assertSame('active', $service->status);
        $this->assertStringNotContainsString('private-test-key',json_encode($service->provision_meta));
        $this->assertNull(RenewalTerms::ensureInvoice($service));
        $first = $service->next_due_at->copy();
        $this->travelTo($first->copy()->subDays(6));
        Cache::put('rclicense.available',800,150);
        $renew = RenewalTerms::ensureInvoice($service);
        $this->assertNotNull($renew);
        $this->assertSame($renew->id,RenewalTerms::ensureInvoice($service)->id);
        $this->pay($renew);
        $this->assertTrue($first->eq($service->fresh()->next_due_at));
        $this->assertNull(RenewalTerms::ensureInvoice($service));
        $worker->run();
        $worker->run();
        $this->assertSame(2,$this->writes);
        $this->assertTrue($first->copy()->addMonthsNoOverflow($months)->eq($service->fresh()->next_due_at));
        $this->assertDatabaseCount('invoices',2);
        $this->assertDatabaseCount('tickets',0);
    }

    public static function offers(): array
    {
        return [['cpanel',1],['cpanel',3],['cpanel-vps-lite',1]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('failures')]
    public function test_no_paid_replay_or_false_activation(string $mode): void
    {
        $this->mode = $mode;
        if ($mode === 'partial') $this->sku = 'webuzo-bundle';
        $this->pay($invoice = $this->buy());
        app(RcWorker::class)->run();
        app(RcWorker::class)->run();
        $this->assertSame(1,$this->writes);
        $this->assertSame('review',RcOrders::job($invoice->fresh()->service)['state']);
        $this->assertNull($invoice->fresh()->service->next_due_at);
    }

    public static function failures(): array
    {
        return [['timeout'],['partial'],['currency'],['price'],['ip'],['expiry']];
    }

    public function test_credit_spend_once_and_only_after_reopening_with_inventory(): void
    {
        $invoice = $this->buy();
        CreditEntry::create(['customer_id'=>$this->buyer->id, 'currency_code'=>'IRT', 'amount'=>2000000,
            'balance_after'=>2000000, 'reason'=>'domain_failed_refund','note'=>'test credit']);
        $wallet = fn () => (int) CreditEntry::where('customer_id',$this->buyer->id)->sum('amount');
        $pay = fn () => $this->post('/account/invoices/'.$invoice->id.'/pay-credit');
        Cache::forget('rclicense.available');
        $pay();
        $this->assertSame(2000000,$wallet());
        $this->assertSame('unpaid',$invoice->fresh()->status);
        Cache::put('rclicense.available',800,150);
        $pay();
        $pay();
        $this->assertSame('paid',$invoice->fresh()->status);
        $this->assertSame(1250000,$wallet());
        $this->assertSame(0,$this->writes);
        app(RcWorker::class)->run();
        $this->assertSame(1,$this->writes);
        $this->assertSame('active',$invoice->fresh()->service->status);
    }

    public function test_owner_and_amount_changes_block_invoice_and_renewal(): void
    {
        $invoice = $this->buy();
        $service = $invoice->service;
        $invoice->update(['total'=>1]);
        $this->assertFalse($invoice->isPayable());
        $other = Customer::create(['email'=>'other-rc@example.org','phone'=>'09123333333',
            'password'=>'test-only','status'=>'active','locale'=>'en']);
        $this->actingAs($other,'customer')->post('/en/account/licenses/'.$service->id.'/renew')->assertNotFound();
        $this->get('/en/account/licenses')->assertOk()->assertDontSee('8.8.8.8');
        $this->assertSame(0,$this->writes);
    }

    public function test_failed_renewal_does_not_move_date_or_resend_paid_attempt(): void
    {
        $this->pay($first = $this->buy());
        $worker = app(RcWorker::class);
        $worker->run();
        $service = $first->fresh()->service;
        $original = $service->next_due_at->copy();
        $this->travelTo($original->copy()->subDays(5));
        Cache::put('rclicense.available',800,150);
        $this->pay(RenewalTerms::ensureInvoice($service));
        $this->mode = 'timeout';
        $worker->run();
        $worker->run();
        $this->assertSame(2,$this->writes);
        $this->assertTrue($original->eq($service->fresh()->next_due_at));
        $this->assertSame('review', RcOrders::job($service->fresh())['state']);
        $this->assertNull(RenewalTerms::ensureInvoice($service));
    }

    public function test_all_terms_can_be_ordered_and_paid_assisted_orders_never_auto_replay(): void
    {
        $i = 0;
        foreach (RcCatalog::OFFERS as $sku=>$spec) {
            foreach ([1,3] as $term) {
                $invoice = RcOrders::create($this->buyer,RcCatalog::quote($sku,$term,'en'),'8.8.4.'.(++$i));
                $this->assertTrue($invoice->isPayable(), $sku);
                $this->assertStringContainsString(trans('rc-license.manual', [], 'en'),$invoice->note);
            }
        }
        $this->assertDatabaseCount('invoices',66);
        $this->assertTrue(RcOrders::job($invoice->service)['assisted']);
        $payment = Payment::create(['customer_id'=>$this->buyer->id,'invoice_id'=>$invoice->id,'currency_code'=>'IRT',
            'amount'=>$invoice->total,'status'=>'pending','gateway'=>'credit']);
        app(PaymentService::class)->settleConfirmed($payment,'limited-credit');
        $this->assertSame('review',RcOrders::job($invoice->fresh()->service)['state']);
        $this->assertSame('capacity',RcOrders::job($invoice->fresh()->service)['reason']);
        $this->funds = 50000;
        app(RcWorker::class)->run();
        $this->assertSame(0,$this->writes);
        $this->assertNull($invoice->fresh()->service->next_due_at);
        $this->get('/en/account/licenses')->assertOk()->assertSee('Support review');
        $this->actingAs(\App\Models\User::create(['role'=>'admin','email'=>'admin@example.org','name'=>'QA','password'=>'test']), 'web');
        $this->get('https://console.servernet.cloud/admin/settings/licenses')->assertOk()->assertSee($invoice->service->domain);
    }

    public function test_launch_records_manual_fallback_consent_and_pause_closes_checkout(): void
    {
        Setting::put('rclicense_sales','0');
        $this->actingAs(\App\Models\User::create(['role'=>'admin','email'=>'admin@example.org','name'=>'QA','password'=>'test']), 'web');
        $page = 'https://console.servernet.cloud/admin/settings/licenses';
        $this->post($page, ['action'=>'enable'])->assertStatus(422);
        $this->post($page, ['action'=>'enable','verified'=>1])->assertRedirect();
        $this->assertSame(800,RcCatalog::available());
        $this->post($page, ['action'=>'pause'])->assertRedirect();
        $this->assertNull(RcCatalog::available());
        $this->assertSame(0,$this->writes);
    }

    public function test_duplicate_component_short_wallet_and_paused_sales_do_not_charge(): void
    {
        $first = $this->buy();
        foreach ([['cpanel',1],['cpanel-vps-lite',1]] as [$sku,$months]) {
            try {
                RcOrders::create($this->buyer,RcCatalog::quote($sku,$months,'en'),'8.8.8.8');
                $this->fail('unexpected invoice');
            } catch (\RuntimeException $e) {
                $this->assertSame('License contract check failed',$e->getMessage());
            }
        }
        Setting::put('rclicense_sales','0');
        $this->assertFalse($first->isPayable());
        Setting::put('rclicense_sales','1');
        $this->pay($first);
        $this->funds = 5;
        app(RcWorker::class)->run();
        $this->assertSame(0,$this->writes);
        $this->funds = 800;
        app(RcWorker::class)->run();
        $this->assertSame(0,$this->writes);
        $this->assertSame('preflight',RcOrders::job($first->fresh()->service)['reason']);
    }

    public function test_catalog_is_rechecked_before_it_expires_and_one_failure_keeps_sales_open(): void
    {
        Cache::flush();
        app(RcWorker::class)->run();
        $this->assertSame(800, RcCatalog::available());

        $this->travel(11)->minutes();
        $this->funds = 700;
        app(RcWorker::class)->run();
        $this->assertSame(700, RcCatalog::available());

        // One bad supplier reply inside the window keeps the verified verdict, never past 15 minutes.
        $this->travel(11)->minutes();
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['*'=>Http::response([],503)]);
        app(RcWorker::class)->run();
        $this->assertSame(700, RcCatalog::available());
        $this->travel(5)->minutes();
        app(RcWorker::class)->run();
        $this->assertNull(RcCatalog::available());
    }
}
