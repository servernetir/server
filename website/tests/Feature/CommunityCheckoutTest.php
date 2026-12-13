<?php

namespace Tests\Feature;

use App\Models\CloudLocation;
use App\Models\CloudInstance;
use App\Models\CloudPlan;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\CustomerProfile;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Cloud\CloudPricingSnapshot;
use App\Services\Cloud\ManagedCommunityCatalog;
use App\Services\Cloud\ManagedCommunityDelivery;
use App\Services\Cloud\ProxmoxClient;
use App\Services\Payment\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommunityCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private CloudPlan $plan;
    private Customer $buyer;
    private array $order;
    private int $nodeRam = 8192;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        $this->mock(ProxmoxClient::class, function ($mock) {
            $mock->shouldReceive('availableManagedRamMb')->andReturnUsing(fn () => $this->nodeRam);
        });
        $this->mock(CloudPricingSnapshot::class, function ($mock) {
            $mock->shouldReceive('current')->andReturn(true);
            $mock->shouldReceive('excludedProviders')->andReturn([]);
        });
        CloudLocation::firstOrCreate(['code' => 'ir-tehran'], ['country' => 'IR', 'city' => 'Tehran', 'is_active' => true]);
        $this->plan = CloudPlan::create([
            'provider' => 'proxmox', 'provider_ref' => 'fixture-c4', 'provider_location' => 'fixture',
            'location_code' => 'ir-tehran', 'slug' => 'fixture-c4', 'public_name' => 'CV-2-4',
            'vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40, 'disk_type' => 'ssd', 'arch' => 'x86',
            'cpu_kind' => 'shared', 'cost_eur_cents' => 300, 'price_eur_cents' => 1000,
            'price_irt' => 1000000, 'is_active' => true, 'in_stock' => true, 'admin_disabled' => false,
        ]);
        config([
            'community.sales_enabled' => true, 'community.plan_ids' => [$this->plan->id],
            'community.template_vmid' => 9050, 'community.release_version' => 'test-2026.12.09',
            'community.private_subnet' => '10.22.17.0/24', 'community.media_public_ip' => '9.9.9.9',
            'community.media_hook' => 'local:snippets/servernet-community-media', 'community.media_port_base' => 28000,
        ]);
        $this->buyer = Customer::create(['email' => 'demo@example.test', 'phone' => '09121234567',
            'status' => 'active', 'password' => 'test-password', 'locale' => 'fa']);
        $this->order = ['application' => 'community', 'image' => 'community', 'plan' => $this->plan->slug,
            'location' => 'ir-tehran', 'cycle' => 'monthly', 'billing_mode' => 'cycle',
            'community_request_key' => Str::random(40), 'quoted_monthly_irt' => 1000000,
            'quoted_hourly_irt' => $this->plan->hourlyIrt()];
    }

    private function verifyBuyer(): void
    {
        CustomerProfile::create(['customer_id' => $this->buyer->id, 'is_default' => true,
            'type' => 'individual', 'status' => 'verified', 'email' => $this->buyer->email, 'mobile' => $this->buyer->phone]);
        $this->buyer->identityVerification()->create(['national_id_enc' => 'fixture',
            'national_id_hash' => hash('sha256', $this->buyer->email), 'birth_date' => '1990-01-01',
            'mobile' => $this->buyer->phone, 'status' => 'verified', 'shahkar_matched' => true]);
    }

    private function submit(array $overrides = [], string $route = 'account.cloud.store.place')
    {
        return $this->actingAs($this->buyer, 'customer')->post(route($route, [], false), array_replace($this->order, $overrides));
    }

    public function test_private_checkout_requires_login_and_buying_is_persian_only(): void
    {
        $url = route('account.community.store', [], false);
        $this->get($url)->assertRedirect();
        $this->actingAs($this->buyer, 'customer')->get($url)->assertOk()->assertSee('خرید گفت‌وگوی سرورنت');
        $this->get('/en/account/community/order')->assertNotFound();
        $this->submit([], 'en.account.cloud.store.place')->assertNotFound();
        $this->submit()->assertSessionHasErrors('location');
        $this->assertSame(0, Service::count());
    }

    public function test_selected_community_plan_survives_login_and_only_available_cards_can_be_prioritized(): void
    {
        $base = route('account.community.store');
        $selected = $base.'?plan=fixture-c4';
        $this->get($selected)->assertRedirect()->assertSessionHas('url.intended', $selected);

        $card = app(ManagedCommunityCatalog::class)->cards()[0];
        $alternative = array_replace($card, ['slug' => 'fixture-c2', 'name' => 'CV-2-2']);
        $this->mock(ManagedCommunityCatalog::class)->shouldReceive('cards')->times(3)
            ->andReturn([$alternative, $card]);

        $this->actingAs($this->buyer, 'customer')->get(session('url.intended'))
            ->assertOk()->assertSeeInOrder(['CV-2-4', 'پلن انتخاب‌شدهٔ شما', 'CV-2-2']);
        foreach (['?plan=not-offered', '?plan[]=fixture-c4'] as $query) {
            $this->get($base.$query)->assertOk()->assertSeeInOrder(['CV-2-2', 'CV-2-4'])
                ->assertDontSee('پلن انتخاب‌شدهٔ شما');
        }
        $this->assertSame(0, Service::count());
        $this->assertSame(0, Invoice::count());
    }

    public function test_unavailable_configuration_wrong_template_or_stale_quote_cannot_create_an_invoice(): void
    {
        $this->verifyBuyer();
        $this->submit(['cycle' => 'yearly'])->assertSessionHasErrors('plan');
        $this->submit(['image' => 'ubuntu-24.04'])->assertSessionHasErrors('image');
        $this->submit(['plan' => 'elsewhere'])->assertSessionHasErrors('application');
        $this->submit(['quoted_monthly_irt' => 1])->assertSessionHasErrors('plan');
        config(['community.sales_enabled' => false]);
        $this->submit()->assertSessionHasErrors('application');
        $this->assertSame(0, Service::count());
        $this->assertSame(0, Invoice::count());
    }

    public function test_catalog_excludes_admin_disabled_and_quarantined_or_unprepared_plans(): void
    {
        $catalog = app(ManagedCommunityCatalog::class);
        $this->assertCount(1, $catalog->cards());
        $this->plan->update(['admin_disabled' => true]);
        $this->assertSame([], $catalog->cards());
        $this->plan->update(['admin_disabled' => false]);
        Setting::put(CloudPricingSnapshot::KEY, json_encode(['excluded_plans' => [$this->plan->id]]));
        $this->assertSame([], $catalog->cards());
        config(['community.template_vmid' => 9001]);
        $this->assertFalse($catalog->enabled());
        config(['community.template_vmid' => 9050, 'community.media_hook' => '']);
        $this->assertFalse($catalog->enabled());
    }

    public function test_monthly_retries_share_one_pending_service_and_one_unpaid_invoice(): void
    {
        $this->verifyBuyer();
        $this->submit()->assertSessionHasNoErrors();
        $this->submit()->assertSessionHasNoErrors();
        $service = Service::sole();
        $invoice = Invoice::sole();
        $this->assertTrue(ManagedCommunityCatalog::handles($service));
        $this->assertSame('community', $service->cloud_image_key);
        $this->assertSame('pending', $service->status);
        $this->assertNotSame('pending', $service->provision_status);
        $this->assertEquals($service->id, $invoice->service_id);
        $this->assertSame('unpaid', $invoice->status);
    }

    public function test_checkout_measures_the_node_again_after_a_plan_was_displayed(): void
    {
        $this->verifyBuyer();
        $catalog = app(ManagedCommunityCatalog::class);
        $this->nodeRam = 4096;
        $this->assertCount(1, $catalog->cards());
        $this->nodeRam = 4095;
        $this->submit()->assertSessionHasErrors('plan');
        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, Service::count());
        $this->travel(21)->seconds();
        $this->assertSame([], $catalog->cards());
        $this->nodeRam = 0;
        $this->submit()->assertSessionHasErrors('plan');
        $this->assertSame(0, Invoice::count());
    }

    public function test_a_paid_unbooted_order_holds_ram_for_the_next_buyer(): void
    {
        $this->verifyBuyer();
        $this->submit()->assertSessionHasNoErrors();
        $service = Service::sole();
        $service->update(['status' => 'awaiting_provision', 'provision_status' => 'pending']);
        $this->nodeRam = 7000;
        $this->assertSame([], app(ManagedCommunityCatalog::class)->cards());
        $this->submit(['community_request_key' => Str::random(40)])->assertSessionHasErrors('plan');
        $this->assertSame(1, Invoice::count());
        $this->assertSame(1, Service::count());
    }

    public function test_invoice_settlement_and_the_scheduled_worker_hand_the_owner_one_ready_instance(): void
    {
        $this->verifyBuyer();
        $this->submit()->assertSessionHasNoErrors();
        $invoice = Invoice::sole();
        $service = Service::sole();
        $driver = app(ProxmoxClient::class);
        $driver->shouldReceive('isConfigured')->andReturn(true);
        $driver->shouldReceive('capabilities')->andReturn([]);
        $driver->shouldReceive('slug')->andReturn('proxmox');
        $driver->shouldReceive('createServer')->once()->andReturnUsing(function ($spec) use ($service) {
            $this->assertSame('community', $spec['managed_application']);
            $this->assertEquals($service->id, $spec['labels']['snet-service']);
            return ['ok' => true, 'ref' => '9108', 'ipv4' => '10.22.17.84', 'ipv6' => null,
                'root_password' => $spec['community_vm_password'], 'status' => 'building'];
        });
        $ownerPassword = 'isolated-owner-fixture';
        $delivery = $this->mock(ManagedCommunityDelivery::class);
        $delivery->shouldReceive('advance')->once()->ordered()->andReturn(false);
        $delivery->shouldReceive('advance')->once()->ordered()->andReturnUsing(function ($order, $instance) use ($ownerPassword) {
            $instance->update(['status' => 'running', 'meta' => [...(array) $instance->meta,
                'public_domain' => 'isolated.example.test', 'community' => ['state' => 'ready',
                    'hostname' => 'isolated.example.test', 'password_enc' => Crypt::encryptString($ownerPassword)]]]);
            return true;
        });
        $this->artisan('provision:run')->assertSuccessful();
        $this->assertSame(0, CloudInstance::count());
        $payment = Payment::create(['invoice_id' => $invoice->id, 'customer_id' => $this->buyer->id,
            'gateway' => 'credit', 'currency_code' => 'IRT', 'amount' => $invoice->total, 'status' => 'pending']);
        $payments = app(PaymentService::class);
        $payments->settleConfirmed($payment, 'isolated-synthetic-settlement');
        $payments->settleConfirmed($payment->fresh(), 'isolated-synthetic-settlement');
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame('awaiting_provision', $service->fresh()->status);
        $this->artisan('provision:run')->assertSuccessful();
        $this->assertEquals(1, CloudInstance::count(), (string) $service->fresh()->provision_error);
        $url = route('account.cloud.community-access', $service, false);
        $this->post($url)->assertNotFound();
        $this->artisan('provision:run')->assertSuccessful();
        $this->assertSame('done', $service->fresh()->provision_status, (string) $service->fresh()->provision_error);
        $this->assertSame('active', $service->fresh()->status);
        $this->post($url)->assertOk()->assertSee($ownerPassword);
        $this->artisan('provision:run')->assertSuccessful();
        $this->assertEquals(1, CloudInstance::count());
    }

    public function test_hourly_requests_never_debit_or_provision(): void
    {
        $this->verifyBuyer();
        CreditEntry::create(['customer_id' => $this->buyer->id, 'currency_code' => 'IRT', 'amount' => 5000000,
            'balance_after' => 5000000, 'reason' => 'topup', 'source_type' => Customer::class,
            'source_id' => $this->buyer->id, 'note' => 'fixture']);
        $this->submit(['billing_mode' => 'hourly'])->assertSessionHasErrors('application');
        $this->assertSame(0, Service::count());
        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, CreditEntry::where('reason', 'cloud_hourly')->count());
    }

    public function test_prepaid_terms_match_catalog_and_cannot_replay_another_term(): void
    {
        $this->verifyBuyer();
        $prices = app(ManagedCommunityCatalog::class)->cards()[0]['prices'];
        $this->assertSame(['monthly', 'quarterly', 'semiannual', 'yearly'], array_keys($prices));
        foreach ($prices as $cycle => $total) {
            $input = ['cycle' => $cycle, 'quoted_terms' => $prices, 'community_request_key' => Str::random(40)];
            $this->submit($input)->assertSessionHasNoErrors();
            $s = Service::where('cycle', $cycle)->sole();
            $this->assertEquals($total, $s->price);
            $this->assertFalse($s->isHourly());
        }
        $input['cycle'] = 'monthly';
        $this->submit($input)->assertSessionHasErrors('plan');
        $this->assertSame(4, Invoice::count());
    }

    public function test_managed_community_hostname_sequence_is_short_unique_and_retry_safe(): void
    {
        $this->verifyBuyer();
        $this->submit();
        $first = Service::sole();
        $firstInstance = CloudInstance::create([
            'service_id' => $first->id, 'provider' => 'proxmox', 'provider_ref' => 'fixture-1',
            'image_key' => 'community', 'status' => 'running', 'ipv4' => '10.22.17.10',
            'meta' => [],
        ]);

        Setting::whereKey('community_hostname_counter')->delete();
        $dns = $this->mock(\App\Services\Dns\CloudflareDns::class);
        $dns->shouldReceive('isSubdomainAvailable')->once()->with('dc1.servernet.cloud')->andReturn(false);
        $dns->shouldReceive('isSubdomainAvailable')->once()->with('dc2.servernet.cloud')->andReturn(true);
        $dns->shouldReceive('isSubdomainAvailable')->once()->with('dc3.servernet.cloud')->andReturn(true);
        $proxy = $this->mock(\App\Services\Cloud\NpmClient::class);
        $proxy->shouldReceive('isProxyHostnameAvailable')->once()->with('dc2.servernet.cloud')->andReturn(true);
        $proxy->shouldReceive('isProxyHostnameAvailable')->once()->with('dc3.servernet.cloud')->andReturn(true);

        $allocator = app(\App\Services\Cloud\CommunityHostnameAllocator::class);
        $reserved = $allocator->reserve($first, $firstInstance);
        $this->assertSame('dc2.servernet.cloud', $reserved['hostname']);
        $this->assertSame(2, $reserved['hostname_number']);
        $this->assertSame($reserved['hostname'], $allocator->reserve($first, $firstInstance)['hostname']);

        $this->submit(['community_request_key' => Str::random(40)])->assertSessionHasNoErrors();
        $secondService = Service::where('id', '<>', $first->id)->sole();
        $secondInstance = CloudInstance::create([
            'service_id' => $secondService->id, 'provider' => 'proxmox', 'provider_ref' => 'fixture-2',
            'image_key' => 'community', 'status' => 'running', 'ipv4' => '10.22.17.11',
            'meta' => [],
        ]);
        $secondReserved = $allocator->reserve($secondService, $secondInstance);
        $this->assertSame('dc3.servernet.cloud', $secondReserved['hostname']);
    }

    public function test_public_community_page_targets_iranian_discord_search_intent(): void
    {
        $this->get('/cloud/community')
            ->assertOk()
            ->assertSee('دیسکورد ایرانی | ساخت سرور اختصاصی در ایران | سرورنت')
            ->assertSee('فضای اختصاصی برای گروه شما')
            ->assertSee('community-seo-guide')
            ->assertSee('این محصول، اپلیکیشن رسمی Discord')
            ->assertDontSee('دیسکورت ایرانی');
    }

}
