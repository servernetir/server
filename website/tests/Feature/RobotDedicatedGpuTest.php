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
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

/** All Robot requests use fixtures. No credentials or chargeable resources. */
class RobotDedicatedGpuTest extends TestCase
{
    use SeedsCatalogPricing;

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
    private const OS = 'Ubuntu 24.04.2 LTS base';

    protected function setUp(): void
    {
        parent::setUp();
        self::assertTrue(app()->environment('testing'));
        config(['database.default'=>'gpu_test', 'database.connections.gpu_test'=>
            ['driver'=>'sqlite','database'=>':memory:', 'foreign_key_constraints'=>true]]);
        self::assertSame(':memory:', \Illuminate\Support\Facades\DB::connection()->getDatabaseName());
        $this->artisan('migrate',['--database'=>'gpu_test'])->assertExitCode(0);
        $this->app->instance(\App\Services\Cloud\CatalogRefreshRequests::class,
            new \App\Services\Cloud\CatalogRefreshRequests(storage_path('framework/testing/gpu-catalog-'.getmypid())));
        $this->mock(\App\Services\Cloud\RobotGpuAccess::class)->shouldReceive('verify')->andReturn(true);
        config(['robot_gpu_launch.paid_contract_installed' => true]);
        Carbon::setTestNow(Carbon::parse('2026-11-30 10:00:00', 'UTC'));
        $this->seedCatalogPricing();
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
            'host_key' => [], 'comment' => null, 'addons' => ['primary_ipv4'],
        ]];
    }

    private function respond(Request $request)
    {
        $url = parse_url($request->url());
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
            parse_str($request->body(), $form);
            $this->assertSame($op->payload['request']['product_id'], $form['product_id']);
            $this->assertSame(['primary_ipv4'], $form['addon']);
            $this->assertArrayNotHasKey('comment', $form);
            $this->assertArrayNotHasKey('test', $form);
            if (isset($op->payload['request']['password'])) {
                $this->assertSame($op->payload['request']['password'], $form['password']);
                $this->assertStringNotContainsString($form['password'], (string) $op->getRawOriginal('payload'));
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
        return CloudPlan::where('provider_ref', 'GEX45-1')->firstOrFail();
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

    private function order(CloudPlan $plan, Customer $customer, bool $paid = true): array
    {
        $sales = app(RobotGpuSales::class);
        $profile = $customer->defaultProfile();
        $service = Service::create([
            'customer_id' => $customer->id, 'name' => 'Dedicated fixture', 'price' => $plan->price_irt,
            'cycle' => 'monthly', 'billing_mode' => 'cycle', 'currency_code' => 'IRT', 'tax_percent' => 0,
            'cloud_plan_id' => $plan->id, 'cloud_image_key' => 'ubuntu-24.04',
            'status' => $paid ? 'awaiting_provision' : 'pending', 'provision_status' => $paid ? 'running' : null,
            'provision_meta' => ['dedicated_gpu' => [
                'contract' => RobotGpuCatalog::CONTRACT, 'terms' => RobotGpuCatalog::CONTRACT.'-terminate',
                'expiry_mode' => 'terminate', 'accepted_at' => now()->toIso8601String(),
                'profile_id' => $profile->id, 'country' => 'DE', 'eligibility_fingerprint' => $sales->eligibilityFingerprint($profile),
                'product_signature' => $sales->productSignature($plan, self::OS),
                'monthly_irt' => $plan->price_irt, 'setup_irt' => $plan->setupIrt(),
            ]],
        ]);
        $amount = (int) $plan->price_irt + $plan->setupIrt();
        $invoice = Invoice::create([
            'customer_id' => $customer->id, 'service_id' => $service->id, 'kind' => 'service',
            'currency_code' => 'IRT', 'subtotal' => $amount, 'discount' => 0, 'tax' => 0, 'total' => $amount,
            'paid' => $paid ? $amount : 0, 'status' => $paid ? 'paid' : 'unpaid', 'issued_at' => now(),
            'paid_at' => $paid ? now() : null,
        ]);
        $meta = $service->provision_meta;
        $meta['dedicated_gpu']['invoice_id'] = $invoice->id;
        $service->update(['provision_meta' => $meta]);
        return [$service, $invoice];
    }

    private function submit(Service $service): void
    {
        $this->mock(CloudFraudGuard::class)->shouldReceive('check')->andReturn(['hold' => false, 'reason' => '']);
        $service->update(['provision_status' => 'pending']);
        $this->assertFalse(app(CloudProvisioner::class)->provision($service));
        $this->assertSame(1, $this->purchases);
        $this->assertSame('order:'.self::TX, $service->fresh()->cloudInstance->provider_ref);
    }

    private function deliver(Service $service): Service
    {
        $this->transactionState = 'ready';
        Carbon::setTestNow(now()->addMinutes(6));
        app(CloudProvisioner::class)->syncInstances();
        return $service->fresh();
    }

    public function test_catalog_all_six_exact_products_in_nine_locations_with_gross_floor_and_rolling_period(): void
    {
        $plan = $this->sync();
        $this->assertSame(9, CloudPlan::where('provider', 'hetzner-robot')->count());
        $this->assertSame(17971, (int) $plan->cost_eur_cents); // ceil((.238+.003213)*745*100)
        $this->assertSame(2618, (int) $plan->setup_eur_cents);
        $this->assertSame(241213, (int) $plan->cost_hour_eur_micro);
        $this->assertGreaterThan($plan->cost_eur_cents, $plan->price_eur_cents);
        $this->assertFalse($plan->supportsHourly());
        $this->assertSame(0, CloudStoreController::priceForCycle($plan, 'quarterly'));
        $this->assertSame(0, CloudPlan::whereKey($plan->id)->hourlyCapable()->count());
        $this->assertSame('off', $plan->blockedReason());
        $this->assertSame(0, CloudPlan::whereKey($plan->id)->sellable()->count());
        $giant = CloudPlan::where('provider_ref', 'GEX430-1')->firstOrFail();
        $this->assertSame(4, (int) $giant->gpu_count);
        $this->assertSame(96 * 1024, (int) $giant->gpu_vram_mb);
        $this->assertStringEndsWith('-dgpu', $giant->slug);
        $this->assertSame(0, $this->purchases);
    }

    public function test_catalog_failures_do_not_open_missing_ipv4_duplicates_currency_or_unrelated_plans(): void
    {
        $plan = $this->sync();
        $peer = CloudPlan::create([
            'provider' => 'hetzner-robot', 'provider_ref' => 'EX44', 'location_code' => 'fi-helsinki',
            'public_name' => 'Existing CPU', 'slug' => 'existing-cpu', 'vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40,
            'cost_eur_cents' => 500, 'price_eur_cents' => 600, 'price_irt' => 600000, 'is_active' => true, 'in_stock' => true,
        ]);
        $before = $peer->fresh()->getRawOriginal();
        $this->products[0]['orderable_addons'] = [];
        $this->products[] = $this->products[1];
        $this->products[2]['location'] = ['HEL1'];
        $this->assertTrue(app(CloudCatalogSync::class)->syncRobotGpu()['ok']);
        $this->assertFalse($plan->fresh()->is_active);
        $this->assertFalse(CloudPlan::where('provider_ref', 'GEX63-1')->first()->is_active);
        $this->assertFalse(CloudPlan::where('provider_ref', 'GEX131-1')->where('provider_location', 'FSN1')->first()->is_active);
        $this->assertSame($before, $peer->fresh()->getRawOriginal());
        $this->currency = 'USD';
        $this->assertFalse(app(CloudCatalogSync::class)->syncRobotGpu()['ok']);
        $this->assertSame(0, CloudPlan::whereIn('provider_ref', RobotGpuCatalog::ids())->where('is_active', true)->count());
        $this->assertSame($before, $peer->fresh()->getRawOriginal());
    }

    public function test_next_idle_minute_reprices_gpu_monthly_and_setup_in_all_locales_after_margin_edits(): void
    {
        $plan = $this->sync();
        $sales = app(RobotGpuSales::class);
        $pricing = app(\App\Services\Cloud\CloudPricing::class);
        $initial = [(int) $plan->price_irt, $plan->setupIrt()];
        $token = $sales->offerToken($plan);
        $calls = Http::recorded()->count();
        $this->artisan('cloud:refresh-requested')->assertExitCode(0);
        $this->assertSame($calls, Http::recorded()->count());

        Setting::put('cloud_margin_pct', '15');
        $this->assertFalse($sales->freshQuote($plan));
        $this->assertNull(app(RobotGpuPresentation::class)->cards()[0]['offers'][0]['monthly']);
        app(\App\Services\Cloud\CatalogRefreshRequests::class)->exclusive(function () {
            $this->artisan('cloud:refresh-requested')->assertExitCode(0);
        });
        $this->assertSame($calls, Http::recorded()->count());
        $this->assertFalse($sales->freshQuote($plan->refresh()));

        $this->artisan('cloud:refresh-requested')->assertExitCode(0);
        $plan->refresh();
        $this->assertTrue($sales->freshQuote($plan));
        $this->assertNotSame($token, $sales->offerToken($plan));
        $this->assertGreaterThan($initial[0], (int) $plan->price_irt);
        $this->assertGreaterThan($initial[1], $plan->setupIrt());
        $rows = CloudPlan::where('provider', 'hetzner-robot')->whereIn('provider_ref', RobotGpuCatalog::ids())->get();
        $this->assertCount(9, $rows);
        foreach ($rows as $row) {
            $this->assertTrue($sales->freshQuote($row));
            $this->assertSame($pricing->priceFor((int) $row->cost_eur_cents, 'hetzner')['irt'], (int) $row->price_irt);
            $this->assertSame($pricing->priceFor((int) $row->setup_eur_cents, 'hetzner')['irt'], $row->setupIrt());
        }
        foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $locale) {
            app()->setLocale($locale);
            $offer = app(RobotGpuPresentation::class)->cards()[0]['offers'][0];
            $this->assertSame(cloud_price(CloudStoreController::priceForCycle($plan, 'monthly')), $offer['monthly']);
            $this->assertSame(cloud_price($plan->setupIrt()), $offer['setup']);
            $this->assertNull($offer['url']);
        }

        Setting::put('cloud_margin_pct', '5');
        $this->artisan('cloud:refresh-requested')->assertExitCode(0);
        $this->assertTrue($sales->freshQuote($plan->refresh()));
        $this->assertSame($initial, [(int) $plan->price_irt, $plan->setupIrt()]);
        $this->assertSame(0, $this->purchases);
        $this->assertSame(0, CloudProviderOperation::count());
    }

    public function test_eligibility_requires_documented_end_user_review_and_profile_changes_invalidate_it(): void
    {
        $plan = $this->sync();
        $customer = $this->customer(false);
        $sales = app(RobotGpuSales::class);
        $this->assertFalse($sales->eligible($customer));
        $sales->saveReviewedProfiles([$customer->defaultProfile()->id], true);
        $this->assertTrue($sales->eligible($customer));
        $this->assertNull($plan->blockedReason());
        $this->assertSame(1, CloudPlan::whereKey($plan->id)->sellable()->count());
        $customer->defaultProfile()->update(['address' => 'Changed address']);
        $this->assertFalse($sales->eligible($customer));
        Setting::put('cloud_margin_pct', '6');
        $this->assertSame('price', $plan->blockedReason());
        $this->assertSame(0, CloudPlan::whereKey($plan->id)->sellable()->count());
    }

    public function test_rescue_only_has_a_quote_not_a_checkout_and_preinstalled_apps_are_not_plain_linux(): void
    {
        $this->products[4]['dist'] = ['Rescue system'];
        $this->products[0]['dist'] = [self::OS, 'Ubuntu 22.04 LTS Nextcloud'];
        $plan = $this->sync();
        $this->customer();
        $rescue = CloudPlan::where('provider_ref', 'GEX131-3')->where('provider_location', 'HEL1')->firstOrFail();
        $sales = app(RobotGpuSales::class);
        $this->assertTrue($sales->freshQuote($rescue));
        $this->assertFalse($sales->freshPlan($rescue));
        $this->assertSame(0, CloudPlan::whereKey($rescue->id)->sellable()->count());
        $adminView = app(\App\Http\Controllers\Admin\CloudController::class)
            ->index(\Illuminate\Http\Request::create('/admin/cloud?state=unsellable'))->getData();
        $this->assertTrue($adminView['rows']->contains('id', $rescue->id));
        $this->assertContains('unsellable', explode(' ', $adminView['rowMeta'][$rescue->id]['state']));
        $offer = app(RobotGpuPresentation::class)->cards()[4]['offers'][0];
        $this->assertNotNull($offer['monthly']);
        $this->assertTrue($offer['delivery_unavailable']);
        $this->assertNull($offer['url']);
        $this->assertSame([self::OS], data_get($plan->network_terms, 'os_refs'));
        $this->assertSame(['ubuntu-24.04'], CloudStoreController::imageKeysFor($plan));
        $plan->update(['admin_disabled' => true]);
        $held = app(RobotGpuPresentation::class)->cards()[0]['offers'][0];
        $this->assertNotNull($held['monthly']);
        $this->assertNull($held['url']);
        $this->get('/gpu')->assertOk()->assertSee(__('dedicated_gpu.delivery_unavailable'));
    }

    public function test_hardware_description_mismatch_cannot_be_saved_as_verified_stock(): void
    {
        $this->sync();
        $this->products[3]['description'][1] = '256 GB DDR5 ECC RAM';
        app(CloudCatalogSync::class)->syncRobotGpu();
        $this->assertSame(0, CloudPlan::where('provider_ref', 'GEX131-2')->where('is_active', true)->count());
        $this->assertSame(1, CloudPlan::where('provider_ref', 'GEX430-1')->where('is_active', true)->count());
    }

    public function test_public_cards_localized_and_never_expose_provider_or_unverified_checkout_link(): void
    {
        $plan = $this->sync();
        foreach (['fa', 'en', 'tr', 'az', 'ru', 'fr', 'ar'] as $locale) {
            app()->setLocale($locale);
            $cards = app(RobotGpuPresentation::class)->cards();
            $this->assertCount(6, $cards);
            $this->assertNull($cards[0]['offers'][0]['url']);
            $this->assertNotNull($cards[0]['offers'][0]['monthly']);
            $html = view('partials.dedicated-gpu', ['dedicatedCards' => $cards])->render();
            $this->assertCompactPublicSection($html, $locale);
            $this->assertSame(6, substr_count($html, 'data-dedicated-gpu-card'));
            $this->assertStringContainsString('384 GB', $html);
            $this->assertStringNotContainsString('dedicated_gpu.', $html);
            $this->assertStringNotContainsString('hetzner', strtolower($html));
            $this->assertStringNotContainsString('salad', strtolower($html));
            $this->assertStringNotContainsString('GEX45-1', $html);
            if ($directory = getenv('GPU_DEDICATED_BROWSER_FIXTURES')) {
                if (! is_dir($directory)) {
                    mkdir($directory, 0700, true);
                }
                file_put_contents($directory.'/'.$locale.'.html', $html);
            }
        }
        $this->customer();
        $this->assertStringContainsString($plan->slug, app(RobotGpuPresentation::class)->cards()[0]['offers'][0]['url']);
        Carbon::setTestNow(now()->addMinutes(91));
        $this->assertNull(app(RobotGpuPresentation::class)->cards()[0]['offers'][0]['monthly']);
        $this->assertSame(0, $this->purchases);
    }

    private function assertCompactPublicSection(string $html, string $locale): void
    {
        // Native details must remain closed on a normal visit. The catalogue
        // stays server-rendered, and the summary is only a comparison toggle.
        $this->assertSame(1, preg_match('~<details class="gpu-dedicated-disclosure" data-dedicated-gpu-disclosure>\s*<summary class="gpu-dedicated-toggle">(.*?)</summary>(.*?)</details>~s',
            $html, $disclosure));
        $this->assertStringContainsString(e(trans('dedicated_gpu.upgrade_question', [], $locale)), $disclosure[1]);
        $this->assertStringContainsString(e(trans('dedicated_gpu.upgrade_teaser', [], $locale)), $disclosure[1]);
        $this->assertStringNotContainsString('data-dedicated-gpu-card', $disclosure[1]);
        $this->assertStringContainsString('data-dedicated-gpu-comparison', $disclosure[2]);
        foreach (['hourly_option', 'hourly_option_desc', 'physical_option', 'physical_option_desc'] as $key) {
            $this->assertStringContainsString(e(trans('dedicated_gpu.'.$key, [], $locale)), $disclosure[2]);
        }
        $this->assertSame(6, substr_count($disclosure[2], 'data-dedicated-gpu-card'));
        $this->assertStringContainsString('data-dedicated-gpu-anchor-script', $html);
    }

    public function test_source_rollout_gate_keeps_verified_prices_visible_even_if_all_sale_settings_are_enabled(): void
    {
        // Establish a reviewed fixture while the contract is installed, then
        // close the source gate independently of all commercial settings.
        $customer = $this->customer();
        config(['robot_gpu_launch.paid_contract_installed' => false]);
        $imagesBefore = \App\Models\CloudImage::where('provider', 'hetzner-robot')->count();
        $plan = $this->sync();
        $sales = app(RobotGpuSales::class);

        $this->assertNotEmpty($sales->reviewedProfiles());
        $this->assertFalse($sales->enabled());
        $this->assertFalse($sales->eligible($customer));
        $this->assertSame('off', $plan->blockedReason());
        $this->assertSame(0, CloudPlan::where('provider', 'hetzner-robot')->sellable()->count());
        $this->assertSame($imagesBefore, \App\Models\CloudImage::where('provider', 'hetzner-robot')->count());

        $offer = app(RobotGpuPresentation::class)->cards()[0]['offers'][0];
        $this->assertSame(cloud_price(CloudStoreController::priceForCycle($plan, 'monthly')), $offer['monthly']);
        $this->assertNotNull($offer['setup']);
        $this->assertNull($offer['url']);
        $this->assertSame(0, $this->purchases);
        $this->assertSame(0, CloudProviderOperation::count());
    }

    public function test_closed_source_gate_blocks_profile_approval_payment_delivery_and_cancellation(): void
    {
        $plan = $this->sync();
        $customer = $this->customer();
        [$service, $invoice] = $this->order($plan, $customer);
        $sales = app(RobotGpuSales::class);
        $profiles = $sales->reviewedProfiles();
        $requests = Http::recorded()->count();
        $this->assertNotEmpty($profiles);
        config(['robot_gpu_launch.paid_contract_installed' => false]);

        $sales->saveReviewedProfiles([], true);
        $this->assertSame($profiles, $sales->reviewedProfiles());
        $this->assertFalse($sales->eligibleForDelivery($service));
        $this->assertFalse($sales->eligibleForRenewal($service));
        $this->assertTrue(RobotGpuExpiry::paymentWindowClosed($invoice));
        $this->assertNull($sales->review($plan, 'ubuntu-24.04'));
        $orders = app(RobotGpuOrders::class);
        $this->assertSame('hold', $orders->progress($service, $plan, true)['state']);
        $this->assertFalse($orders->release($service));
        $this->assertFalse(app(RobotGpuExpiry::class)->remind($service, $invoice, 1));
        $this->assertSame('review', app(RobotGpuExpiry::class)->expire($service));
        $driver = app(HetznerRobotClient::class);
        $this->assertFalse($driver->submitDedicatedGpuOrder([])['ok']);
        $this->assertFalse($driver->cancelDedicatedGpuServer(self::SID));
        $this->assertSame('awaiting_provision', $service->fresh()->status);
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(0, CloudProviderOperation::count());
        $this->assertSame(0, $this->purchases);
        $this->assertSame(0, $this->cancellations);
        $this->assertSame($requests, Http::recorded()->count());
        Mail::assertNothingSent();
    }

    public function test_published_informational_gpu_pages_share_prices_without_transactional_links(): void
    {
        $this->sync();
        $this->customer();
        $this->assertTrue(app(RobotGpuSales::class)->enabled());
        config(['international-market.enabled_locales' => 'ru,az', 'international-market.shared_home_locales' => [],
            'international-market.shared_gpu_locales' => [], 'international-market.console_store_locales' => []]);
        $requests = Http::recorded()->count();
        foreach (['ru', 'az'] as $locale) {
            $response = $this->get('/'.$locale.'/gpu')->assertOk()
                ->assertHeader('X-Cache', 'BYPASS')
                ->assertSee(trans('dedicated_gpu.title', [], $locale));
            $this->assertSame(1, preg_match('~<section id="gpu-dedicated"[^>]*>.*?</section>~s',
                $response->getContent(), $section));
            $this->assertCompactPublicSection($section[0], $locale);
            $this->assertSame(6, substr_count($section[0], 'data-dedicated-gpu-card'));
            $this->assertStringContainsString('€', $section[0]);
            $this->assertStringContainsString('/en/contact', $section[0]);
            $this->assertStringNotContainsString('class="btn btn-primary"', $section[0]);
            $this->assertStringNotContainsString('hetzner', strtolower($section[0]));
            $this->assertStringNotContainsString('GEX45-1', $section[0]);
        }
        $this->get('/fr/gpu')->assertNotFound();
        $this->get('/ar/gpu')->assertNotFound();
        $this->assertSame($requests, Http::recorded()->count());
        $this->assertSame(0, $this->purchases);
    }

    public function test_checkout_requires_consent_live_quote_and_deduplicates_initial_invoice(): void
    {
        $plan = $this->sync();
        $customer = $this->customer();
        $this->actingAs($customer, 'customer');
        $data = ['location' => $plan->location_code, 'plan' => $plan->slug, 'image' => 'ubuntu-24.04',
            'cycle' => 'monthly', 'billing_mode' => 'cycle', 'label' => 'fixture',
            'robot_gpu_token' => app(RobotGpuSales::class)->offerToken($plan), 'robot_gpu_request_key' => str_repeat('a', 40)];
        $url = route('account.cloud.store.place', [], false);
        $this->post($url, $data)->assertSessionHasErrors();
        $this->assertSame(0, Service::where('customer_id', $customer->id)->count());
        $data['robot_gpu_accept'] = '1';
        $this->post($url, $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->post($url, $data)->assertRedirect()->assertSessionHasNoErrors();
        $service = Service::where('customer_id', $customer->id)->sole();
        $this->assertSame('pending', $service->status);
        $this->assertTrue(RobotGpuSales::handles($service));
        $this->assertSame(1, $service->invoices()->count());
        $bill = $service->invoices()->sole();
        $this->assertSame((int) $plan->price_irt + $plan->setupIrt(), (int) $bill->subtotal);
        $this->assertSame(0, $this->purchases);
    }

    public function test_payment_acceptance_does_not_start_period_until_exact_ready_receipt(): void
    {
        $plan = $this->sync();
        [$service, $invoice] = $this->order($plan, $this->customer(), false);
        $this->assertSame('hold', app(RobotGpuOrders::class)->progress($service, $plan, true)['state']);
        $payment = Payment::create(['invoice_id' => $invoice->id, 'customer_id' => $service->customer_id,
            'gateway' => 'credit', 'currency_code' => 'IRT', 'amount' => $invoice->total, 'status' => 'redirected']);
        $this->assertTrue(app(PaymentService::class)->settleConfirmed($payment, 'fixture-payment')->ok);
        $service->refresh();
        $this->assertSame('awaiting_provision', $service->status);
        $this->assertNull($service->activated_at);
        $this->assertNull($service->next_due_at);
        $this->submit($service);
        $this->assertFalse($service->fresh()->cloudInstance->isDelivered());
        $this->assertFalse($service->fresh()->cloudInstance->hasPassword());
        $this->assertFalse(app(UndeliveredRefund::class)->eligible($service->fresh()));
        app(RobotGpuOrders::class)->progress($service->fresh(), $plan, true);
        $this->assertSame(1, $this->purchases);
        $ready = $this->deliver($service);
        $this->assertSame('active', $ready->status);
        $this->assertSame('done', $ready->provision_status);
        $this->assertNotNull($ready->activated_at);
        $this->assertSame(RobotGpuSales::firstDue(now())->toDateString(), $ready->next_due_at->toDateString());
        $this->assertTrue($ready->cloudInstance->isDelivered());
        $this->assertTrue($ready->cloudInstance->hasPassword());
        $this->assertSame(self::SID, $ready->cloudInstance->provider_ref);
        $this->assertSame(1, $this->purchases);
    }

    public function test_verified_ssh_key_order_delivers_without_storing_a_password(): void
    {
        $plan = $this->sync();
        $customer = $this->customer();
        [$service] = $this->order($plan, $customer);
        $body = pack('N', 11).'ssh-ed25519'.pack('N', 32).str_repeat("\x01", 32);
        $checked = CloudSshKey::inspect('ssh-ed25519 '.base64_encode($body).' fixture');
        $this->assertTrue($checked['ok']);
        $key = CloudSshKey::create(['customer_id' => $customer->id, 'name' => 'fixture', 'public_key' => $checked['normalized'],
            'fingerprint' => $checked['fingerprint'], 'key_type' => $checked['type']]);
        $service->update(['cloud_ssh_key_id' => $key->id]);
        $this->submit($service);
        $ready = $this->deliver($service);
        $this->assertSame('done', $ready->provision_status);
        $this->assertTrue($ready->cloudInstance->isDelivered());
        $this->assertFalse($ready->cloudInstance->hasPassword());
        $this->assertSame($checked['fingerprint'], $this->remoteKey['fingerprint']);
    }

    public function test_a_nested_purchase_is_held_without_any_provider_submission(): void
    {
        $plan = $this->sync();
        [$service] = $this->order($plan, $this->customer());
        $orders = app(RobotGpuOrders::class);
        $state = \Illuminate\Support\Facades\DB::transaction(fn () => $orders->progress($service, $plan, true));
        $this->assertSame('hold', $state['state']);
        $this->assertNull($orders->operation($service));
        $this->assertSame(0, $this->purchases);
    }

    public function test_an_unverified_machine_cannot_start_the_rental(): void
    {
        $plan = $this->sync();
        [$service] = $this->order($plan, $this->customer());
        $this->submit($service);
        $this->mock(\App\Services\Cloud\RobotGpuAccess::class)->shouldReceive('verify')->andReturn(false);
        $s = $this->deliver($service);
        $this->assertFalse($s->cloudInstance->isDelivered());
        $this->assertNull($s->activated_at);
        $this->assertNull($s->next_due_at);
        $this->assertSame(1,$this->purchases);
    }

    public function test_a_stale_or_revoked_initial_quote_cannot_start_new_payment(): void
    {
        $plan = $this->sync();
        $customer = $this->customer();
        [$service, $invoice] = $this->order($plan, $customer, false);
        $this->assertTrue($invoice->isPayable());
        Setting::put('cloud_margin_pct', '6');
        $this->assertFalse($invoice->isPayable());
        Setting::put('cloud_margin_pct', '5');
        $customer->defaultProfile()->update(['address' => 'Changed identity address']);
        $this->assertFalse($invoice->isPayable());
        $this->assertTrue($invoice->isPayable(settling: true));
        $this->assertSame('hold', app(RobotGpuOrders::class)->progress($service, $plan, true)['state']);
        $this->assertSame(0, $this->purchases);
    }

    public function test_ambiguous_or_mismatched_order_never_buys_a_second_server_or_publishes_credentials(): void
    {
        $plan = $this->sync();
        [$service] = $this->order($plan, $this->customer());
        $this->lostReceipt = true;
        $orders = app(RobotGpuOrders::class);
        $this->assertSame('hold', $orders->progress($service, $plan, true)['state']);
        $this->assertSame('outcome_unknown', $orders->operation($service)->state);
        $this->assertSame('hold', $orders->progress($service, $plan, true)['state']);
        $this->assertSame(1, $this->purchases);
        $this->assertFalse($service->fresh()->cloudInstance->hasPassword());
        $this->assertNull($service->fresh()->activated_at);
    }

    public function test_mismatched_ready_receipt_and_revoked_eligibility_are_held(): void
    {
        $plan = $this->sync();
        $customer = $this->customer();
        [$service] = $this->order($plan, $customer);
        $this->submit($service);
        $this->wrongReceipt = true;
        $ready = $this->deliver($service);
        $this->assertSame('manual', $ready->provision_status);
        $this->assertFalse($ready->cloudInstance->isDelivered());
        $this->wrongReceipt = false;
        $customer->defaultProfile()->update(['address' => 'Unreviewed changed address']);
        $ready = $this->deliver($service);
        $this->assertSame('manual', $ready->provision_status);
        $this->assertFalse($ready->cloudInstance->hasPassword());
        $this->assertSame(1, $this->purchases);
    }

    private function renewal(Service $service, bool $notice = true, int $partial = 0): Invoice
    {
        $deadline = RenewalTerms::serviceDeadline($service);
        $invoice = Invoice::create(['customer_id' => $service->customer_id, 'service_id' => $service->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'subtotal' => $service->price, 'total' => $service->price,
            'tax' => 0, 'paid' => $partial, 'status' => $partial > 0 ? 'partial' : 'unpaid',
            'issued_at' => $deadline->copy()->subDays(7), 'due_at' => $deadline]);
        if ($notice) {
            $meta = $service->provision_meta;
            $meta['dedicated_gpu']['renewal_notice'] = ['invoice_id' => $invoice->id, 'deadline' => $deadline->timestamp,
                'stages' => [7 => $deadline->copy()->subDays(7)->timestamp, 1 => $deadline->copy()->subDays(1)->timestamp]];
            $service->update(['provision_meta' => $meta]);
        }
        Carbon::setTestNow($deadline->copy()->addMinutes(36));
        return $invoice;
    }

    public function test_expiry_only_after_proven_unpaid_renewal_and_refunds_partial_to_wallet(): void
    {
        $plan = $this->sync();
        [$service] = $this->order($plan, $this->customer());
        $this->submit($service);
        $service = $this->deliver($service);
        $invoice = $this->renewal($service, true, 1000);
        $before = $service->customer->creditBalance('IRT');
        $this->assertFalse($invoice->isPayable());
        $expiry = app(RobotGpuExpiry::class);
        $this->assertSame('pending', $expiry->expire($service, true));
        $this->assertSame(0, $this->cancellations);
        $this->assertSame('terminated', $expiry->expire($service));
        $this->assertSame('terminated', $service->fresh()->status);
        $this->assertSame('deleted', $service->fresh()->cloudInstance->status);
        $this->assertSame('refunded', $invoice->fresh()->status);
        $this->assertSame($before + 1000, $service->customer->creditBalance('IRT'));
        $this->assertSame('unchanged', $expiry->expire($service->fresh()));
        $this->assertSame(1, $this->cancellations);
    }

    public function test_expiry_holds_without_notices_and_never_cancels_a_paid_renewal(): void
    {
        $plan = $this->sync();
        [$service] = $this->order($plan, $this->customer());
        $this->submit($service);
        $service = $this->deliver($service);
        $invoice = $this->renewal($service, false);
        $expiry = app(RobotGpuExpiry::class);
        $this->assertSame('review', $expiry->expire($service));
        $this->assertSame(0, $this->cancellations);
        $invoice->update(['status' => 'paid', 'paid' => $invoice->total]);
        $this->assertSame('review', $expiry->expire($service));
        $this->assertSame('active', $service->fresh()->status);
        $this->assertSame(0, $this->cancellations);
    }

    public function test_expiry_waits_for_in_flight_payment_and_paid_renewal_advances_period(): void
    {
        $plan = $this->sync();
        [$service] = $this->order($plan, $this->customer());
        $this->submit($service);
        $service = $this->deliver($service);
        $invoice = $this->renewal($service);
        $payment = Payment::create(['invoice_id' => $invoice->id, 'customer_id' => $service->customer_id,
            'gateway' => 'credit', 'currency_code' => 'IRT', 'amount' => $invoice->total,
            'status' => 'redirected', 'expires_at' => now()->addMinutes(10)]);
        $expiry = app(RobotGpuExpiry::class);
        $this->assertSame('pending', $expiry->expire($service));
        $this->assertSame(0, $this->cancellations);
        $this->assertTrue(app(PaymentService::class)->settleConfirmed($payment, 'fixture-renewal')->ok);
        $ready = $service->fresh();
        $this->assertSame('active', $ready->status);
        $this->assertTrue($ready->next_due_at->gt($service->next_due_at));
        $this->assertSame('pending', $expiry->expire($ready));
        $this->assertSame(0, $this->cancellations);
    }

    public function test_cancellation_pending_is_not_retried_as_a_second_mutation(): void
    {
        $plan = $this->sync();
        [$service] = $this->order($plan, $this->customer());
        $this->submit($service);
        $service = $this->deliver($service);
        $service->update(['status' => 'terminated', 'provision_status' => Service::PROVISION_RELEASING]);
        $this->removeOnCancel = false;
        $orders = app(RobotGpuOrders::class);
        $this->assertFalse($orders->release($service));
        $this->assertFalse($orders->release($service));
        $this->assertSame(1, $this->cancellations);
        $this->removed = true;
        $this->assertTrue($orders->release($service));
        $this->assertSame('deleted', $service->fresh()->cloudInstance->status);
        $this->assertSame(1, $this->cancellations);
    }

    public function test_renewal_price_follows_current_quote_both_directions_and_never_includes_setup(): void
    {
        $plan = $this->sync();
        [$service] = $this->order($plan, $this->customer());
        $service->update(['price' => $plan->price_irt * 2]);
        $this->assertSame((int) $plan->price_irt, app(CloudRenewalPrice::class)->quote($service));
        $service->update(['price' => 1]);
        $this->assertSame((int) $plan->price_irt, app(CloudRenewalPrice::class)->quote($service));
        Carbon::setTestNow(now()->addMinutes(91));
        $this->expectException(\DomainException::class);
        app(CloudRenewalPrice::class)->quote($service);
    }

    public function test_shared_gpu_pages_link_to_the_exact_monthly_console_offer_in_seven_languages(): void
    {
        $pilots = ['ru', 'az', 'fr', 'ar'];
        config([
            'international-market.enabled_locales' => implode(',', $pilots),
            'international-market.shared_home_locales' => $pilots,
            'international-market.shared_gpu_locales' => $pilots,
            'international-market.console_store_locales' => $pilots,
        ]);
        $this->sync();
        $buyer = $this->customer();
        $sales = app(RobotGpuSales::class);
        $this->assertTrue($sales->eligible($buyer));
        $plans = CloudPlan::where('provider', 'hetzner-robot')->whereIn('provider_ref', RobotGpuCatalog::ids())
            ->get()->keyBy('slug');
        $this->assertCount(9, $plans);
        // Select the second location of a two-region card. Neither a fallback
        // to Helsinki nor a replacement with the first plan is acceptable.
        $chosen = $plans->first(fn (CloudPlan $p) => $p->provider_ref === 'GEX131-2' && $p->provider_location === 'FSN1');
        $this->assertInstanceOf(CloudPlan::class, $chosen);
        $this->assertSame('de-falkenstein', $chosen->location_code);
        $destinations = [];
        foreach (['fa', 'en', 'tr', ...$pilots] as $locale) {
            $this->flushSession();
            $this->assertGuest('customer');
            $site = 'https://servernet.cloud'.($locale === 'fa' ? '' : '/'.$locale).'/gpu';
            $page = $this->get($site, ['Accept-Language' => 'en'])->assertOk()->assertViewIs('pages.gpu');
            $direction = in_array($locale, ['fa', 'ar'], true) ? 'rtl' : 'ltr';
            $page->assertSee('<html lang="'.$locale.'" dir="'.$direction.'">', false)
                ->assertSee(trans('dedicated_gpu.title', [], $locale));
            $this->assertSame(1, preg_match('~<section id="gpu-dedicated"[^>]*>.*?</section>~s',
                $page->getContent(), $section), $locale);
            $this->assertCompactPublicSection($section[0], $locale);
            $this->assertDoesNotMatchRegularExpression(
                '~hetzner|robot-ws|GEX\d+|provider_ref|provider_location|cost_eur_cents|setup_eur_cents|pricing_proof|robot_gpu_|dedicated_gpu\.~i',
                $section[0]);
            $this->assertSame(9, preg_match_all('~<a class="btn btn-primary" href="([^"]+)">([^<]+)</a>~',
                $section[0], $links, PREG_SET_ORDER), $locale);
            $path = match ($locale) {
                'fa' => '/account/cloud-store',
                'tr' => '/tr/account/cloud-store',
                default => '/en/account/cloud-store',
            };
            $seen = [];
            foreach ($links as [, $href, $label]) {
                $this->assertSame(e(trans('dedicated_gpu.order', [], $locale)), $label);
                $href = html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $this->assertStringStartsWith('https://console.servernet.cloud'.$path.'?', $href);
                $this->assertNull(parse_url($href, PHP_URL_FRAGMENT));
                $query = (string) parse_url($href, PHP_URL_QUERY);
                $this->assertCount(5, explode('&', $query));
                parse_str($query, $fields);
                $slug = $fields['plan'] ?? '';
                $this->assertTrue(is_string($slug) && $plans->has($slug));
                $this->assertArrayNotHasKey($slug, $seen);
                $seen[$slug] = true;
                ksort($fields);
                $this->assertSame([
                    'billing_mode' => 'cycle', 'cycle' => 'monthly', 'location' => $plans[$slug]->location_code,
                    'panel_lang' => $locale, 'plan' => $slug,
                ], $fields);
                if ($slug === $chosen->slug) {
                    $destinations[$locale] = $href;
                }
            }
            $this->assertArrayHasKey($locale, $destinations);
            $guest = $this->get($destinations[$locale], ['Accept-Language' => 'en'])
                ->assertOk()->assertViewIs('account.cloud-store')
                ->assertViewHas('selectedSlug', $chosen->slug)
                ->assertViewHas('locCode', $chosen->location_code)->assertViewHas('defCycle', 'monthly')
                ->assertSee('<html lang="'.$locale.'" dir="'.$direction.'">', false)
                ->assertSee(trans('dedicated_gpu.checkout', [], $locale))
                ->assertDontSee('name="robot_gpu_accept"', false);
            $this->assertNotEmpty($guest->viewData('imageMap')[$chosen->slug]['os'] ?? []);
            $this->assertMatchesRegularExpression('~<div id="cvb-dedicated-terms"\s*>~', $guest->getContent());
        }

        // Signing in permits review of the selected quote, never an implicit purchase.
        foreach ($destinations as $locale => $href) {
            $this->actingAs($buyer, 'customer');
            $review = $this->get($href)->assertOk()->assertViewHas('selectedSlug', $chosen->slug)
                ->assertViewHas('locCode', $chosen->location_code)->assertViewHas('defCycle', 'monthly')
                ->assertSee('name="robot_gpu_accept"', false)->assertSee(trans('dedicated_gpu.accept', [], $locale));
            $this->assertSame($locale, app()->getLocale());
            $this->assertTrue(hash_equals($sales->offerToken($chosen), $review->viewData('dedicatedGpuQuotes')[$chosen->slug]));
        }
        $this->assertSame(0, Service::whereCustomerId($buyer->id)->count());
        $this->assertSame(0, Invoice::whereCustomerId($buyer->id)->count());
        $this->assertSame(0, $this->purchases);
        $this->assertSame(0, $this->cancellations);
    }
}
