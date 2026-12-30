<?php

namespace Tests\Feature;

use App\Http\Controllers\Account\CloudStoreController;
use App\Models\CloudInstance;
use App\Models\CloudPlan;
use App\Models\CloudProviderOperation;
use App\Models\CloudSshKey;
use App\Models\Customer;
use App\Models\CustomerProfile;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Billing\CloudRenewalPrice;
use App\Services\Billing\RenewalTerms;
use App\Services\Billing\RobotGpuExpiry;
use App\Services\Billing\UndeliveredRefund;
use App\Services\Cloud\CloudCatalogSync;
use App\Services\Cloud\CloudFraudGuard;
use App\Services\Cloud\CloudProvisioner;
use App\Services\Cloud\HetznerRobotClient;
use App\Services\Cloud\RobotGpuCatalog;
use App\Services\Cloud\RobotGpuOrders;
use App\Services\Cloud\RobotGpuPresentation;
use App\Services\Cloud\RobotGpuSales;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

/** All Robot requests use fixtures. No credentials or chargeable resources. */
#[\PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses]
#[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
final class RobotGpuLanguagesCheckoutTest extends TestCase
{
    use SeedsCatalogPricing;
    private const FUNDS = 90000000;
    private array $writes = [];
    private array $rialAmounts = [];
    private ?array $deposit = null;

    private array $products;
    private string $currency = 'EUR';
    private string $transactionState = 'in process';
    private bool $lostReceipt = false;
    private bool $wrongReceipt = false;
    private bool $removed = false;
    private bool $removeOnCancel = true;
    private int $purchases = 0;
    private int $cancellations = 0;
    private ?array $remoteKey = null;
    private const TX = 'B20261130-12345-123456';
    private const SID = '987654';
    private const IP = '8.8.4.4'; // synthetic public-address fixture, never connected to
    private const OS = 'Debian 13 base';

    protected function setUp(): void
    {
        // Never allow a real SFTP client to load, even if a test is retried.
        if (!class_exists(\phpseclib4\Net\SFTP::class,false)) {
            self::assertTrue(class_alias(GexSimulationSftp::class,\phpseclib4\Net\SFTP::class));
        }
        self::assertTrue(is_a(\phpseclib4\Net\SFTP::class,GexSimulationSftp::class,true));
        GexSimulationSftp::$password = '';
        GexSimulationSftp::$probes = 0;
        parent::setUp();
        self::assertTrue(app()->environment('testing'));
        Http::preventStrayRequests();
        Mail::fake();
        \Illuminate\Support\Facades\Notification::fake();
        config(['cache.default'=>'array','session.driver'=>'array','mail.default'=>'array',
            'database.default'=>'gex_fixture', 'database.connections.gex_fixture'=>
            ['driver'=>'sqlite','database'=>':memory:', 'foreign_key_constraints'=>true]]);
        self::assertSame(':memory:',\Illuminate\Support\Facades\DB::connection()->getDatabaseName());
        $this->artisan('migrate',['--database'=>'gex_fixture'])->assertExitCode(0);
        config(['robot_gpu_launch.paid_contract_installed' => true]);
        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00', 'UTC'));
        $this->seedCatalogPricing(100000);
        Setting::put('cloud_margin_pct', '5');
        Setting::put('pricing_fx_fee_pct_hetzner', '18');
        Setting::putSecret('hetzner_robot_user', 'fixture-webservice');
        Setting::putSecret('hetzner_robot_pass', 'fixture-not-a-secret');
        Mail::fake();
        Http::preventStrayRequests();
        $this->products = array_map(fn ($id) => $this->product($id), RobotGpuCatalog::ids());
        Http::fake(fn (Request $request) => $this->respond($request));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function amounts(string $location, bool $ip): array
    {
        return $ip
            ? ['location' => $location, 'price' => ['net' => '1.7000', 'gross' => '2.0230',
                'hourly_net' => '0.002700', 'hourly_gross' => '0.003213'],
                'price_setup' => ['net' => '2.00', 'gross' => '2.38']]
            : ['location' => $location, 'price' => ['net' => '100.0000', 'gross' => '119.0000',
                'hourly_net' => '0.2000', 'hourly_gross' => '0.2380'],
                'price_setup' => ['net' => '20.00', 'gross' => '23.80']];
    }

    private function product(string $id): array
    {
        $s = RobotGpuCatalog::specs($id);
        return [
            'id' => $id, 'name' => $id, 'description' => [
                $s['cpu_label'].' '.$s['vcpu'].'-Core', ($s['ram_mb'] / 1024).' GB DDR5 ECC RAM',
                $s['disk_label'].' NVMe SSD', ($s['gpu_count'] > 1 ? $s['gpu_count'].'x ' : '').'NVIDIA '.$s['gpu_model'],
            ],
            'traffic' => 'unlimited', 'dist' => [self::OS, 'Debian 12 base', 'Rescue system', 'Windows Server 2022'],
            'location' => $s['locations'],
            'prices' => array_map(fn ($loc) => $this->amounts($loc, false), $s['locations']),
            'orderable_addons' => [['id' => 'primary_ipv4', 'min' => 0, 'max' => 1,
                'prices' => array_map(fn ($loc) => $this->amounts($loc, true), $s['locations'])]],
        ];
    }

    private function receipt(): array
    {
        $op = CloudProviderOperation::where('action', 'create')->firstOrFail();
        $request = $op->payload['request'];
        return ['transaction' => [
            'id' => self::TX, 'status' => $this->transactionState,
            'server_number' => $this->transactionState === 'ready' ? (int) self::SID : null,
            'server_ip' => $this->transactionState === 'ready' ? self::IP : null,
            'product' => ['id' => $this->wrongReceipt ? 'GEX63-1' : $request['product_id'],
                'location' => $request['location'], 'dist' => $request['dist']],
            'authorized_key' => array_map(fn ($fp) => ['key' => ['fingerprint' => $fp]], $request['authorized_key'] ?? []),
            'host_key' => [['fingerprint'=>GexSimulationSftp::fingerprint()]], 'comment' => null, 'addons' => ['primary_ipv4'],
        ]];
    }

    private function respond(Request $request)
    {
        $url = parse_url($request->url());
        if (($url['host'] ?? '') === 'api.zarinpal.com' && $request->method() === 'POST') {
            $this->rialAmounts[] = (int) $request['amount'];
            return match (basename($url['path'])) {
                'request.json' => Http::response(['data'=>['code'=>100, 'authority'=>'gex-fixture-authority']]),
                'verify.json' => Http::response(['data'=>['code'=>100, 'ref_id'=>510087]]),
                default => Http::response([], 500),
            };
        }
        if (($url['host'] ?? '') === 'api.trongrid.io' && $request->method() === 'GET'
            && $this->deposit && $url['path'] === '/v1/accounts/'.$this->deposit['to'].'/transactions/trc20') {
            return Http::response(['data'=>[$this->deposit]]);
        }
        if ($request->method() !== 'GET') {
            $this->writes[] = [$request->method(),$url['path'] ?? ''];
        }
        if (($url['host'] ?? '') !== 'robot-ws.your-server.de') {
            return Http::response(['fixture' => 'unexpected host'], 500);
        }
        $path = $url['path'];
        if ($request->method() === 'GET') {
            if ($path === '/order/currency') {
                return Http::response(['currency' => $this->currency]);
            }
            if ($path === '/order/server/product') {
                return Http::response(array_map(fn ($p) => ['product' => $p], $this->products));
            }
            if (str_starts_with($path, '/order/server/product/')) {
                $found = collect($this->products)->firstWhere('id', basename($path));
                return $found ? Http::response(['product' => $found]) : Http::response([], 404);
            }
            if ($path === '/order/server/transaction/'.self::TX) {
                return Http::response($this->receipt());
            }
            if ($path === '/server/'.self::SID) {
                return $this->removed ? Http::response(['error' => ['code' => 'SERVER_NOT_FOUND']], 404)
                    : Http::response(['server' => ['server_number' => (int) self::SID, 'server_ip' => self::IP,
                        'server_ipv6_net' => null, 'status' => 'ready', 'cancelled' => false, 'dc' => 'HEL1-DC5']]);
            }
            if (str_starts_with($path, '/key/')) {
                return $this->remoteKey && rawurldecode(basename($path)) === $this->remoteKey['fingerprint']
                    ? Http::response(['key' => $this->remoteKey])
                    : Http::response(['error' => ['code' => 'KEY_NOT_FOUND']], 404);
            }
        }
        if ($request->method() === 'POST' && $path === '/key') {
            parse_str($request->body(), $form);
            $key = CloudSshKey::inspect($form['data']);
            $this->assertTrue($key['ok']);
            $this->remoteKey = ['fingerprint' => $key['fingerprint'], 'data' => $key['normalized']];
            return Http::response(['key' => $this->remoteKey], 201);
        }
        if ($request->method() === 'POST' && $path === '/order/server/transaction') {
            $this->purchases++;
            // Must have committed the durable, encrypted journal first.
            $op = CloudProviderOperation::where('action', 'create')->firstOrFail();
            $this->assertSame('submitting', $op->state);
            self::assertSame(0, \Illuminate\Support\Facades\DB::transactionLevel());
            self::assertSame('GEX63-1',$op->payload['request']['product_id']);
            self::assertSame('HEL1',$op->payload['request']['location']);
            self::assertSame(self::OS,$op->payload['request']['dist']);
            self::assertSame('paid',Invoice::findOrFail($op->payload['invoice_id'])->status);
            parse_str($request->body(), $form);
            $this->assertSame($op->payload['request']['product_id'], $form['product_id']);
            $this->assertSame(['primary_ipv4'], $form['addon']);
            $this->assertArrayNotHasKey('comment', $form);
            $this->assertArrayNotHasKey('test', $form);
            if (isset($op->payload['request']['password'])) {
                GexSimulationSftp::$password = (string) ($form['password'] ?? '');
                self::assertTrue(hash_equals($op->payload['request']['password'], GexSimulationSftp::$password));
                self::assertFalse(str_contains((string)$op->getRawOriginal('payload'), GexSimulationSftp::$password));
            } else {
                $this->assertArrayNotHasKey('password', $form);
                $this->assertSame($op->payload['request']['authorized_key'], $form['authorized_key']);
            }
            return $this->lostReceipt ? Http::response([], 503) : Http::response($this->receipt(), 201);
        }
        if ($request->method() === 'POST' && $path === '/server/'.self::SID.'/cancellation') {
            $this->cancellations++;
            $this->assertDatabaseHas('cloud_provider_operations', ['action' => 'cancel', 'state' => 'submitting']);
            parse_str($request->body(), $form);
            $this->assertSame('now', $form['cancellation_date']);
            $this->assertSame('false', $form['reserve_location']);
            if ($this->removeOnCancel) { $this->removed = true; }
            return Http::response(['cancellation' => ['cancellation_date' => 'now']]);
        }
        return Http::response(['fixture' => 'unexpected request'], 500);
    }

    private function sync(): CloudPlan
    {
        $this->assertSame(['ok' => true, 'plans' => 9], app(CloudCatalogSync::class)->syncRobotGpu());
        return CloudPlan::where('provider_ref','GEX63-1')->where('provider_location','HEL1')->sole();
    }

    private function customer(bool $review = true): Customer
    {
        $customer = Customer::create(['email' => uniqid('gpu').'@example.test', 'password' => 'fixture',
            'phone' => '+4915112345678', 'locale' => 'en', 'status' => 'active']);
        $profile = CustomerProfile::create([
            'customer_id' => $customer->id, 'type' => 'individual', 'is_default' => true, 'status' => 'verified',
            'first_name' => 'Test', 'last_name' => 'Customer', 'country' => 'DE', 'city' => 'Berlin',
            'address' => 'Fixture address', 'mobile' => '+4915112345678', 'email' => $customer->email,
        ]);
        $profile->forceFill(['verified_at' => now()])->save();
        Setting::put(RobotGpuSales::APPROVAL, 'test-approval-fixture');
        Setting::put(RobotGpuSales::COUNTRIES, 'DE');
        Setting::put(RobotGpuSales::EXPIRY_MODE, 'terminate');
        Setting::put(RobotGpuSales::ENABLED, '1');
        if ($review) {
            app(RobotGpuSales::class)->saveReviewedProfiles([$profile->id], true);
        }
        return $customer;
    }

    public function test_fa_reviewed_gpu_wallet_and_debian_handover():void { $this->verifyLocale('fa'); }
    public function test_en_reviewed_gpu_wallet_and_debian_handover():void { $this->verifyLocale('en'); }
    public function test_tr_reviewed_gpu_wallet_and_debian_handover():void { $this->verifyLocale('tr'); }
    public function test_ru_reviewed_gpu_wallet_and_debian_handover():void { $this->verifyLocale('ru'); }
    public function test_fr_reviewed_gpu_wallet_and_debian_handover():void { $this->verifyLocale('fr'); }
    public function test_ar_reviewed_gpu_wallet_and_debian_handover():void { $this->verifyLocale('ar'); }
    public function test_az_reviewed_gpu_wallet_and_debian_handover():void { $this->verifyLocale('az'); }

    public function test_direct_review_excludes_unsupported_profiles_and_invalid_binding(): void
    {
        $buyer = $this->customer(false);
        $sales = app(RobotGpuSales::class);
        self::assertFalse($sales->enabled());
        $sales->setDirectCheck(true);
        self::assertTrue($sales->eligible($buyer));
        self::assertSame([], $sales->reviewedProfiles());
        $profile = $buyer->defaultProfile();
        foreach (['IR','RU','XX','CN'] as $country) {
            $profile->update(['country'=>$country]);
            self::assertFalse($sales->eligible($buyer->fresh()));
        }
        $profile->update(['country'=>'DE','type'=>'company']);
        self::assertFalse($sales->eligible($buyer->fresh()));
        $profile->update(['type'=>'individual']);
        $profile->forceFill(['expires_at'=>now()->subDay()])->save();
        self::assertFalse($sales->eligible($buyer->fresh()));
        $profile->forceFill(['expires_at'=>null])->save();
        self::assertTrue($sales->eligible($buyer->fresh()));
        Setting::put(RobotGpuSales::APPROVAL, 'different-owner-rule');
        self::assertFalse($sales->directEnabled());
        self::assertFalse($sales->eligible($buyer->fresh()));
        self::assertSame(0, $this->purchases);
    }

    public function test_fa_direct_wallet_and_handover():void { $this->verifyLocale('fa', true); }
    public function test_en_direct_wallet_and_handover():void { $this->verifyLocale('en', true); }
    public function test_tr_direct_wallet_and_handover():void { $this->verifyLocale('tr', true); }
    public function test_az_direct_wallet_and_handover():void { $this->verifyLocale('az', true); }
    public function test_ru_direct_wallet_and_handover():void { $this->verifyLocale('ru', true); }
    public function test_ar_direct_wallet_and_handover():void { $this->verifyLocale('ar', true); }
    public function test_fr_direct_wallet_and_handover():void { $this->verifyLocale('fr', true); }

    public function test_fa_account_online_and_handover(): void { $this->verifyLocale('fa', true, true); }
    public function test_en_account_online_and_handover(): void { $this->verifyLocale('en', true, true); }
    public function test_tr_account_online_and_handover(): void { $this->verifyLocale('tr', true, true); }
    public function test_az_account_online_and_handover(): void { $this->verifyLocale('az', true, true); }
    public function test_ru_account_online_and_handover(): void { $this->verifyLocale('ru', true, true); }
    public function test_ar_account_online_and_handover(): void { $this->verifyLocale('ar', true, true); }
    public function test_fr_account_online_and_handover(): void { $this->verifyLocale('fr', true, true); }

    /** Exercise the live invoice routes, but provide only synthetic gateway and chain responses. */
    private function prepareOnlinePayment(string $lang): void
    {
        if ($lang === 'fa') {
            $registry = new \App\Services\Payment\GatewayRegistry();
            $registry->register(new \App\Services\Payment\ZarinPalGateway('aaaaaaaa-bbbb-cccc-dddd-eeeeeeeeeeee'));
            $this->app->instance(\App\Services\Payment\GatewayRegistry::class, $registry);
            $this->app->instance(PaymentService::class, new PaymentService($registry));
            return;
        }

        $rate = [];
        foreach (['USD','EUR','USDT'] as $currency) {
            $rate[$currency] = ['currency'=>$currency, 'rate_toman'=>100000, 'source'=>'navasan.net',
                'source_item'=>\App\Services\ExchangeRate::SOURCE_ITEMS[$currency],
                'at'=>now()->toIso8601String(), 'source_at'=>now()->toIso8601String()];
        }
        \Illuminate\Support\Facades\Cache::put('fx.navasan.rates', $rate, now()->addHour());
        \App\Models\CryptoWallet::create(['chain'=>'tron','address'=>'TEST-ONLY-GEX-'.$lang,'is_active'=>true]);
    }

    private function payOnline(string $lang, Invoice $bill): void
    {
        $path = match ($lang) {'fa'=>'', 'tr'=>'/tr', default=>'/en'}.'/account/invoices/'.$bill->id;
        $method = $lang === 'fa' ? 'zarinpal' : 'crypto';
        $this->get($path.'?panel_lang='.$lang)->assertOk()->assertSee('data-m="'.$method.'"', false);
        self::assertSame($lang, app()->getLocale());
        if ($lang === 'fa') {
            $this->post($path.'/pay', ['gateway'=>'zarinpal'])->assertRedirect()->assertSessionHasNoErrors();
            $payment = Payment::where('invoice_id', $bill->id)->sole();
            self::assertSame('redirected', $payment->status);
            self::assertSame('gex-fixture-authority', $payment->external_ref);
            self::assertSame('unpaid', $bill->fresh()->status);
            self::assertSame(0, $this->purchases);
            $callback = ['Status'=>'OK', 'Authority'=>$payment->external_ref];
            $provider = app(PaymentService::class);
            self::assertTrue($provider->settle($payment, $callback)->ok);
            self::assertTrue($provider->settle($payment->fresh(), $callback)->alreadySettled);
            self::assertSame([$bill->total*10, $bill->total*10], $this->rialAmounts);
        } else {
            $this->post($path.'/crypto?panel_lang='.$lang, ['asset'=>'USDT'])
                ->assertRedirect()->assertSessionHasNoErrors();
            $address = \App\Models\CryptoPayment::where('invoice_id',$bill->id)->sole();
            self::assertSame('pending', $address->status);
            self::assertSame('TEST-ONLY-GEX-'.$lang, $address->address);
            self::assertSame((int)$bill->total, (int)$address->invoice_amount);
            self::assertSame('unpaid', $bill->fresh()->status);
            self::assertSame(0, $this->purchases);
            $this->deposit = ['transaction_id'=>'gex-simulated-'.$lang, 'to'=>$address->address,
                'value'=>(string)$address->amount_atomic, 'block_timestamp'=>now()->getTimestampMs(),
                'token_info'=>['decimals'=>6, 'symbol'=>'USDT']];
            $reconciler = app(\App\Services\Payment\CryptoReconciler::class);
            self::assertSame(1, $reconciler->sweep()['confirmed']);
            self::assertSame(0, $reconciler->sweep()['confirmed']);
            self::assertSame('confirmed', $address->fresh()->status);
        }
        $payment = Payment::where('invoice_id', $bill->id)->sole();
        self::assertSame($method, $payment->gateway);
        self::assertSame('paid', $payment->status);
        self::assertSame((int)$bill->total, (int)$payment->amount);
        self::assertSame($bill->customer_id, $payment->customer_id);
    }

    private function verifyLocale(string $lang, bool $direct = false, bool $online = false): void
    {
        $plan = $this->sync();
        $buyer = $this->customer(! $direct);
        $sales = app(RobotGpuSales::class);
        if ($direct) {
            Setting::put(RobotGpuSales::COUNTRIES, '');
            $sales->setDirectCheck(true);
            self::assertSame([], $sales->reviewedProfiles());
        }
        $wallet = app(\App\Services\Finance\Wallet::class);
        if ($online) {
            $buyer->profiles()->delete();
            $buyer = $buyer->fresh();
            self::assertNull($buyer->defaultProfile());
            self::assertTrue($sales->needsDeclaration($buyer));
            $this->prepareOnlinePayment($lang);
        } else {
            $wallet->credit($buyer->id,'IRT',self::FUNDS,'fixture',null);
        }
        $this->actingAs($buyer,'customer');
        self::assertTrue($sales->eligible($buyer));
        self::assertTrue($sales->freshPlan($plan));
        self::assertFalse(\App\Services\Cloud\RobotCpuOrders::supported('GEX63-1'));
        $prefix = $lang === 'fa' ? '' : ($lang === 'tr' ? 'tr.' : 'en.');
        $fields = ['location'=>$plan->location_code,'plan'=>$plan->slug,'image'=>'debian-13','cycle'=>'monthly'];
        $view = $this->get(route($prefix.'account.cloud.store',$fields+['panel_lang'=>$lang],false))
            ->assertOk()->assertViewHas('selectedSlug',$plan->slug);
        self::assertSame($lang,app()->getLocale());
        $view->assertSee('name="robot_gpu_accept"',false)->assertSee('name="robot_gpu_token"',false)
            ->assertSee('name="robot_gpu_request_key"',false)->assertDontSee('dedicated_gpu.checkout');
        self::assertSame(1,preg_match('/name="robot_gpu_request_key"[^>]*value="([a-f0-9]{40})"/',$view->getContent(),$key));
        $token = $view->viewData('dedicatedGpuQuotes')[$plan->slug];
        self::assertTrue(hash_equals($sales->offerToken($plan),$token));
        $data = $fields + ['billing_mode'=>'cycle','label'=>'simulated-gpu',
            'robot_gpu_request_key'=>$key[1], 'robot_gpu_token'=>$token];
        $order = route($prefix.'account.cloud.store.place',[],false);
        // No consent or revoked end-user approval must stop the initial order.
        $this->post($order,$data)->assertSessionHasErrors();
        $data['robot_gpu_accept']='1';
        if ($direct) {
            $view->assertSee('name="robot_gpu_direct"', false);
            if ($online) {
                $view->assertSee('name="robot_gpu_country"', false);
            } else {
                $view->assertSee(trans('dedicated_gpu.direct', ['country'=>'DE'], $lang));
            }
            $this->post($order,$data)->assertSessionHasErrors();
            $data['robot_gpu_direct']='1';
            if ($online) { $data['robot_gpu_country']='DE'; }
            $data['robot_gpu_form']=str_repeat('0',64);
            $this->post($order,$data)->assertSessionHasErrors();
            self::assertSame(1,preg_match('/name="robot_gpu_form" value="([a-f0-9]{64})"/',$view->getContent(),$proof));
            $data['robot_gpu_form']=$proof[1];
            if ($online) {
                // The live order route allows six attempts per minute. Respect that
                // limit between the consent, country and final payment checks.
                Carbon::setTestNow(now()->addSeconds(61));
                $invalid=$data;
                unset($invalid['robot_gpu_country']);
                $this->post($order,$invalid)->assertSessionHasErrors();
                foreach (['IR', 'RU', 'XX', 'CN'] as $unsupported) {
                    $invalid['robot_gpu_country']=$unsupported;
                    $this->post($order,$invalid)->assertSessionHasErrors();
                }
                Carbon::setTestNow(now()->addSeconds(61));
                self::assertSame(0, Invoice::count());
                self::assertSame(0, Service::count());
                self::assertSame(0, $this->purchases);
            }
            $sales->setDirectCheck(false);
        } else {
            Setting::put(RobotGpuSales::PROFILES,'{}');
        }
        self::assertFalse($sales->eligible($buyer));
        $this->post($order,$data)->assertSessionHasErrors();
        self::assertSame(0,Service::whereCustomerId($buyer->id)->count());
        self::assertSame($online ? 0 : self::FUNDS,$wallet->availableOf($buyer->id));
        if ($direct) {
            $sales->setDirectCheck(true);
        } else {
            $sales->saveReviewedProfiles([$buyer->defaultProfile()->id],true);
        }
        self::assertTrue($sales->eligible($buyer));
        $this->post($order,$data)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($order,$data)->assertRedirect()->assertSessionHasNoErrors();
        $service = Service::whereCustomerId($buyer->id)->sole();
        $bill = $service->invoices()->sole();
        self::assertTrue(RobotGpuSales::handles($service));
        self::assertFalse(\App\Services\Cloud\RobotCpuOrders::handles($service));
        self::assertTrue($sales->eligibleForDelivery($service));
        $meta = $service->provision_meta['dedicated_gpu'];
        if ($direct) {
            self::assertSame($online ? RobotGpuSales::ACCOUNT_REVISION : RobotGpuSales::CHECK_REVISION, $meta['direct_review']);
            if ($online) {
                self::assertNull($meta['profile_id']);
                self::assertFalse($buyer->profiles()->exists());
                $moved = clone $service;
                $moved->provision_meta = ['dedicated_gpu'=>array_replace($meta,['country'=>'FR'])];
                self::assertFalse($sales->eligibleForDelivery($moved));
                self::assertFalse($sales->eligibleForRenewal($moved));
            }
            self::assertTrue($sales->eligibleForRenewal($service));
            $tampered = clone $service;
            $tampered->provision_meta = ['dedicated_gpu'=>array_replace($meta,['direct_proof'=>'invalid'])];
            self::assertFalse($sales->eligibleForDelivery($tampered));
            self::assertFalse($sales->eligibleForRenewal($tampered));
            self::assertSame([], $sales->reviewedProfiles());
        }
        self::assertSame($sales->termsRevision(),$meta['terms']);
        self::assertSame('terminate',$meta['expiry_mode']);
        self::assertSame('DE',$meta['country']);
        self::assertTrue(hash_equals($sales->productSignature($plan,self::OS),$meta['product_signature']));
        self::assertSame('pending',$service->status);
        self::assertSame('unpaid',$bill->status);
        self::assertSame('IRT',$bill->currency_code);
        self::assertSame((int)$bill->id,(int)$meta['invoice_id']);
        $monthly = (int)$plan->price_irt;
        $setup = $plan->setupIrt();
        self::assertGreaterThan(0,$monthly);
        self::assertGreaterThan(0,$setup);
        self::assertSame($monthly,(int)$service->price);
        self::assertSame($monthly+$setup,(int)$bill->subtotal);
        self::assertSame([$monthly,$setup],$bill->items()->orderBy('id')->pluck('line_total')->map(fn($n)=>(int)$n)->all());
        self::assertSame($monthly+$setup+(int)$bill->tax,(int)$bill->total);
        self::assertSame([],$this->writes);
        if ($online) {
            $this->payOnline($lang, $bill);
        } else {
            $payment = route($prefix.'account.invoice.paycredit',['invoice'=>$bill],false);
            $this->post($payment)->assertRedirect()->assertSessionHasNoErrors();
            $this->post($payment)->assertRedirect()->assertSessionHasErrors();
        }
        self::assertSame('paid',$bill->refresh()->status);
        self::assertSame((int)$bill->total,(int)$bill->paid);
        self::assertSame($online ? 0 : self::FUNDS-$bill->total,$wallet->availableOf($buyer->id));
        self::assertSame('awaiting_provision',$service->refresh()->status);
        self::assertNull($service->activated_at);
        self::assertNull($service->next_due_at);
        $worker=app(CloudProvisioner::class);
        $orders=app(RobotGpuOrders::class);
        if (!$orders->operation($service)) {
            $worker->provision($service);
        }
        self::assertSame(1,$this->purchases);
        self::assertSame('pending',$orders->operation($service)?->state);
        self::assertSame('order:'.self::TX,$service->fresh()->cloudInstance->provider_ref);
        self::assertFalse($service->fresh()->cloudInstance->hasPassword());
        self::assertFalse(app(UndeliveredRefund::class)->eligible($service->fresh()));
        self::assertSame(0,GexSimulationSftp::$probes);
        $this->transactionState='ready';
        Carbon::setTestNow(now()->addMinutes(6));
        $worker->syncInstances();
        self::assertSame('active',$service->refresh()->status);
        self::assertSame('done',$service->provision_status);
        self::assertNotNull($service->activated_at);
        self::assertNotNull($service->provisioned_at);
        self::assertSame(RobotGpuSales::firstDue(now())->toDateString(),$service->next_due_at->toDateString());
        self::assertSame(1,GexSimulationSftp::$probes);
        $machine = CloudInstance::where('service_id',$service->id)->sole();
        self::assertTrue($machine->isDelivered());
        self::assertTrue($machine->hasPassword());
        self::assertTrue($machine->meta['dedicated_gpu_access_verified']);
        self::assertSame(self::SID,(string)$machine->provider_ref);
        self::assertSame(self::IP,$machine->ipv4);
        self::assertSame('debian-13',$machine->image_key);
        self::assertSame('RTX PRO 6000 Blackwell Max-Q',$machine->specs['gpu_model']);
        self::assertSame(1,(int)$machine->specs['gpu_count']);
        self::assertSame(96*1024,(int)$machine->specs['gpu_vram_mb']);
        self::assertSame('success',$orders->operation($service)->state);
        self::assertSame($monthly,app(CloudRenewalPrice::class)->quote($service));
        $worker->provision($service->fresh());
        self::assertSame([['POST','/order/server/transaction']],$this->writes);
        self::assertSame(1,$this->purchases);
        self::assertSame(1,Service::whereCustomerId($buyer->id)->count());
        self::assertSame('paid',$service->invoices()->sole()->status);
        if ($online) {
            self::assertFalse($buyer->profiles()->exists());
            $this->get(route($prefix.'account.servers',['panel_lang'=>$lang],false))
                ->assertOk()->assertSee(self::IP);
        }
        self::assertSame($online ? 0 : self::FUNDS-$bill->total,$wallet->availableOf($buyer->id));
    }
}

/** Synthetic endpoint only. No sockets or real cryptographic credentials. */
final class GexSimulationSftp
{
    public static string $password='';
    public static int $probes=0;
    private bool $pinned=false;
    private bool $logged=false;
    public function __construct($ip,$port=22,$timeout=8) {
        if ($ip!=='8.8.4.4'||$port!==22) throw new \RuntimeException('Fixture endpoint mismatch');
    }
    public static function fingerprint(): string {
        return 'SHA256:'.rtrim(base64_encode(hash('sha256','gex-simulated-host-key',true)),'=');
    }
    public function setTimeout($t) {}
    public function getServerPublicHostKey() {
        $this->pinned=true;
        return 'ssh-ed25519 '.base64_encode('gex-simulated-host-key');
    }
    public function login($u,$p) {
        return $this->logged=$this->pinned && $u==='root' && $p!=='' && hash_equals(self::$password,$p);
    }
    public function exec($cmd) {
        if (!$this->logged || !str_contains($cmd,'os-release')) throw new \RuntimeException('Missing OS probe');
        self::$probes++;
        return 'debian 13';
    }
}
