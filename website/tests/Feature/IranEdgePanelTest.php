<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\CustomerProfile;
use App\Models\IdentityVerification;
use App\Models\Invoice;
use App\Models\IranEdgeOrder;
use App\Models\Setting;
use App\Services\Cloud\IranCdnApi;
use App\Services\Cloud\IranEdgeGateway;
use App\Services\Cloud\IranEdgeSales;
use App\Services\Cloud\IranObjectsApi;
use App\Services\Finance\Wallet;
use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

/** Route-to-ledger checks. Only the external services and their replies are simulated. */
final class IranEdgePanelTest extends TestCase
{
    use RefreshDatabase, SeedsCatalogPricing;

    private const PANEL = '/account/iran-cloud';
    private const BALANCE = 5_000_000;
    private const OBJECT = ['sku' => 'objects', 'label' => 'پرونده‌های حسابداری'];
    private const CDN = ['sku' => 'cdn', 'domain' => 'static.example.org', 'origin' => '8.8.8.8'];
    private const PRIVATE_RESOURCE = 'arvan-upstream-synthetic-id';
    private Customer $owner;
    private int $creates = 0;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('fa');
        Http::preventStrayRequests();
        config(['services.gtm.enabled' => false, 'international-market.enabled_locales' => 'ru,az,fr,ar',
            'iran_edge.objects_irt' => 149000, 'iran_edge.cdn_irt' => 3600000,
            'iran_edge.cdn_enabled' => true, 'iran_edge.egress_bytes' => 25_000_000_000]);
        Cache::put(IranEdgeSales::HEARTBEAT, now()->timestamp, 300);
        Setting::put('pricing_rate_override', '100000');
        $this->seedCatalogPricing();

        $this->owner = Customer::create([
            'email' => 'edge-panel@example.org', 'phone' => '09123456789', 'password' => 'synthetic-only',
            'status' => 'active', 'locale' => 'fa',
        ]);
        IdentityVerification::create([
            'customer_id' => $this->owner->id, 'national_id_enc' => Crypt::encryptString('0084575948'),
            'national_id_hash' => hash_hmac('sha256', '0084575948', config('app.key')),
            'birth_date' => '1370-05-12', 'mobile' => $this->owner->phone, 'shahkar_matched' => true,
            'first_name' => 'کاربر', 'last_name' => 'آزمایشی', 'father_name' => 'نمونه',
            'status' => 'verified', 'verified_at' => now(),
        ]);
        CustomerProfile::withoutEvents(fn () => CustomerProfile::create([
            'customer_id' => $this->owner->id, 'type' => 'individual', 'is_default' => true, 'status' => 'verified',
            'country' => 'IR', 'mobile' => $this->owner->phone, 'email' => $this->owner->email,
            'first_name' => 'کاربر', 'last_name' => 'آزمایشی',
        ]));
        app(Wallet::class)->credit($this->owner->id, 'IRT', self::BALANCE, 'topup', null);

        $gateway = Mockery::mock(IranEdgeGateway::class);
        $gateway->shouldReceive('ready')->andReturn(true);
        $gateway->shouldReceive('preflight')->andReturnNull();
        $gateway->shouldReceive('create')->andReturnUsing(function (IranEdgeOrder $claim) {
            self::assertSame('creating', $claim->fresh()->state);
            self::assertSame(-$claim->total(), CreditEntry::findOrFail($claim->payment_entry_id)->amount);
            self::assertNull($claim->invoice_id);
            ++$this->creates;
            return self::PRIVATE_RESOURCE;
        });
        $gateway->shouldReceive('receipt')->andReturn(self::PRIVATE_RESOURCE);
        $this->app->instance(IranEdgeGateway::class, $gateway);
        $storage = Mockery::mock(IranObjectsApi::class);
        $storage->shouldReceive('ready')->andReturn(true);
        $storage->shouldReceive('files')->andReturn([]);
        $this->app->instance(IranObjectsApi::class, $storage);
        $cdn = Mockery::mock(IranCdnApi::class);
        $cdn->shouldReceive('ready')->andReturn(true);
        $cdn->shouldNotReceive('challenge', 'alias', 'preflight', 'create');
        $this->app->instance(IranCdnApi::class, $cdn);
    }

    private function balance(): int
    {
        return app(Wallet::class)->balanceOf($this->owner->id);
    }

    private function privateHtml(string $html): void
    {
        self::assertDoesNotMatchRegularExpression('/arvan|آروان|storage\.arvanapis|x-amz-signature/iu', $html);
        self::assertStringNotContainsString(self::PRIVATE_RESOURCE, $html);
        foreach (['/iran/cdn', 'product=cdn', self::PANEL.'/proof', 'cdn-ir.servernet.cloud', 'value="cdn"'] as $retired) {
            self::assertStringNotContainsString($retired, $html);
        }
    }

    public static function languages(): array
    {
        return [['en'], ['tr'], ['az'], ['fr'], ['ar'], ['ru']];
    }

    public function test_farsi_guest_sees_only_storage_and_legacy_cdn_link_goes_to_servernet(): void
    {
        $page = $this->get('/iran/cloud-storage')->assertOk()->assertSee('سرورنت');
        $this->privateHtml($page->getContent());
        $this->get('/cloud')->assertOk()->assertSee('/iran/cloud-storage', false)->assertDontSee('/iran/cdn', false);
        foreach (['menu', 'catalog', 'panel'] as $place) {
            $links = $this->view('partials.iran-edge-links', ['edgePlace' => $place]);
            $links->assertSee($place === 'panel' ? self::PANEL : '/iran/cloud-storage', false)
                ->assertDontSee('/iran/cdn', false)->assertDontSee('product=cdn', false);
        }
        $this->get('/iran/cdn?product=cdn')->assertStatus(301)->assertRedirect('/cloud/cdn');
        $this->get(self::PANEL)->assertRedirect();
        self::assertSame(0, IranEdgeOrder::count());
        self::assertSame(self::BALANCE, $this->balance());
        Http::assertNothingSent();
    }

    #[DataProvider('languages')]
    public function test_only_farsi_accounts_can_see_and_buy_even_on_direct_posts(string $locale): void
    {
        // Pilot catalogues with incomplete dictionaries are not routed on all deployments.
        // Check the partial independently even when the shared catalogue is unpublished.
        app()->setLocale($locale);
        foreach (['panel','menu','catalog'] as $place) {
            $this->view('partials.iran-edge-links', ['edgePlace'=>$place])
                ->assertDontSee('/iran/cloud-storage', false)->assertDontSee('/iran/cdn', false)
                ->assertDontSee('/account/iran-cloud', false);
        }
        $published = in_array($locale, ['en','tr'], true) || InternationalMarket::isPublished($locale)
            || InternationalMarket::isSharedPageLocale($locale, 'vps');
        $this->get('/'.$locale.'/cloud')->assertStatus($published ? 200 : 404)
            ->assertDontSee('/iran/cloud-storage', false)->assertDontSee('/iran/cdn', false)
            ->assertDontSee('/account/iran-cloud', false);
        foreach (['/iran/cloud-storage', '/iran/cdn'] as $url) {
            $this->get('/'.$locale.$url.'?lang=fa&panel_lang=fa')->assertNotFound();
        }
        $this->owner->forceFill(['locale' => $locale])->save();
        $this->actingAs($this->owner->fresh(), 'customer');
        $this->get('/cloud')->assertOk()->assertDontSee('/iran/cloud-storage', false)
            ->assertDontSee('/iran/cdn', false)->assertDontSee('/account/iran-cloud', false);
        $this->view('partials.iran-edge-links', ['edgePlace' => 'panel'])->assertDontSee('/account/iran-cloud', false);
        $this->get('/iran/cloud-storage')->assertNotFound();
        $this->get('/iran/cdn')->assertNotFound();
        $this->get(self::PANEL.'?lang=fa')->assertNotFound();
        foreach ([self::OBJECT, self::CDN] as $input) {
            $this->post(self::PANEL.'/quote', $input + ['locale' => 'fa'])->assertNotFound();
        }
        $this->post(self::PANEL.'/proof', self::CDN)->assertNotFound();
        $this->post(self::PANEL.'/pay', ['confirm' => '1', 'token' => str_repeat('a', 32)])->assertNotFound();
        self::assertSame(0, $this->creates);
        self::assertSame(0, IranEdgeOrder::count());
        self::assertSame(0, Invoice::count());
        self::assertSame(self::BALANCE, $this->balance());
        Http::assertNothingSent();
    }

    public function test_retired_cdn_cannot_be_sold_even_with_legacy_configuration_and_saved_quote(): void
    {
        $this->actingAs($this->owner, 'customer');
        $gateway = new IranEdgeGateway(app(IranObjectsApi::class));
        self::assertFalse($gateway->ready('cdn'));
        $claim = new IranEdgeOrder(['sku'=>'cdn', 'state'=>'creating', 'payment_entry_id'=>123]);
        try {
            $gateway->create($claim);
            self::fail('Retired CDN reached provider creation.');
        } catch (\RuntimeException $error) {
            self::assertSame('Unconfirmed paid claim.', $error->getMessage());
        }
        self::assertNull($gateway->receipt($claim));
        self::assertTrue(IranEdgeSales::accepting('objects'));
        self::assertFalse(IranEdgeSales::accepting('cdn'));
        $this->get(self::PANEL.'?product=cdn')->assertRedirect('/cloud/cdn');
        $this->post(self::PANEL.'/proof', self::CDN)->assertNotFound();
        $this->post(self::PANEL.'/quote', self::CDN)->assertNotFound()->assertSessionMissing('edge_quote');

        $token = bin2hex(random_bytes(16));
        $pending = [
            'token' => $token, 'expires' => time() + 300,
            'quote' => [
                'customer_id' => $this->owner->id, 'sku' => 'cdn',
                'input' => ['domain' => self::CDN['domain'], 'origin' => self::CDN['origin']],
                'target_key' => hash('sha256', 'cdn:'.self::CDN['domain']),
                'unit_irt' => 3600000, 'tax_pct' => 10, 'total' => 3960000, 'egress_bytes' => 0,
                'renew' => null, 'until' => null, 'resource_id' => null,
            ],
        ];
        $this->withSession(['edge_quote' => $pending])->post(self::PANEL.'/pay', [
            'confirm' => '1', 'token' => $token, 'sku' => 'objects',
        ])->assertNotFound();
        $this->artisan('cloud:iran-edge-reconcile')->assertSuccessful();
        self::assertSame(0, $this->creates);
        self::assertSame(0, IranEdgeOrder::count());
        self::assertSame(0, CreditEntry::where('reason', 'cloud_edge')->count());
        self::assertSame(0, Invoice::count());
        self::assertSame(self::BALANCE, $this->balance());
        Http::assertNothingSent();
    }

    public function test_session_quote_to_paid_delivery_once_with_real_wallet(): void
    {
        $input = self::OBJECT;
        $unit = 149000;
        $this->actingAs($this->owner, 'customer');
        $panel = $this->get(self::PANEL)->assertOk();
        $this->privateHtml($panel->getContent());
        $this->post(self::PANEL.'/quote', $input + ['unit_irt' => 1, 'total' => 1])->assertSessionHasNoErrors()
            ->assertSessionHas('edge_quote');
        $pending = session('edge_quote');
        self::assertSame($input['sku'], $pending['quote']['sku']);
        self::assertSame($unit, $pending['quote']['unit_irt']);
        self::assertGreaterThan(time(), $pending['expires']);
        self::assertMatchesRegularExpression('/\A[a-f0-9]{32}\z/', $pending['token']);
        self::assertSame(self::BALANCE, $this->balance());
        self::assertSame(0, $this->creates);
        $this->get(self::PANEL.'?product='.$input['sku'])->assertOk()
            ->assertSee($pending['token'], false)->assertSee('name="confirm"', false);
        $args = ['token' => $pending['token'], 'confirm' => '1', 'unit_irt' => 1, 'sku' => 'different'];
        $this->post(self::PANEL.'/pay', $args)->assertSessionHasNoErrors()->assertRedirect();
        $order = IranEdgeOrder::sole();
        self::assertSame($input['sku'], $order->sku);
        self::assertSame($unit, $order->unit_irt);
        self::assertSame($pending['quote']['total'], $order->total());
        self::assertSame(self::BALANCE - $order->total(), $this->balance());
        $this->post(self::PANEL.'/pay', $args)->assertSessionHasErrors()->assertSessionMissing('edge_quote');
        $this->artisan('cloud:iran-edge-reconcile')->assertSuccessful();
        $this->artisan('cloud:iran-edge-reconcile')->assertSuccessful();
        self::assertSame(1, $this->creates);
        self::assertSame(1, IranEdgeOrder::count());
        self::assertSame(1, CreditEntry::where('reason', 'cloud_edge')->count());
        self::assertSame(self::BALANCE - $order->total(), $this->balance());
        self::assertTrue($order->refresh()->usable());
        self::assertSame($order->total(), (int) Invoice::findOrFail($order->invoice_id)->paid);
        $detail = $this->get(self::PANEL.'/'.$order->id)->assertOk();
        $this->privateHtml($detail->getContent());
        $this->assertStringNotContainsString($order->request_id, $detail->getContent());
        $files = self::PANEL.'/'.$order->id.'/files';
        $contents = "report\0binary";
        $name = 'فاکتور.pdf';
        $headers = ['CONTENT_TYPE' => 'application/octet-stream', 'CONTENT_LENGTH' => (string) strlen($contents),
            'HTTP_X_UPLOAD_NAME' => rawurlencode($name)];
        $this->app->make(IranObjectsApi::class)->shouldReceive('uploadStream')->once()
            ->withArgs(fn ($row, $file, $stream, $size) => $row->is($order) && $name === $file
                && $size === strlen($contents) && stream_get_contents($stream) === $contents);
        $this->call('PUT', $files, [], [], [], $headers, $contents)->assertNoContent();
        $headers['CONTENT_TYPE'] = 'text/html';
        $this->call('PUT', $files, [], [], [], $headers, $contents)->assertStatus(422);
        $other = Customer::create(['status' => 'active', 'locale' => 'fa', 'email' => 'edge-neighbor@example.org',
            'phone' => '09122223344', 'password' => 'synthetic-only']);
        $this->actingAs($other, 'customer')->get(self::PANEL.'/'.$order->id)->assertNotFound();
        $key = str_repeat('b', 32);
        $this->post($files)->assertNotFound();
        $this->put($files)->assertNotFound();
        $this->post($files.'/'.$key.'/download')->assertNotFound();
        $this->delete($files.'/'.$key, ['confirm' => '1'])->assertNotFound();
        $this->post(self::PANEL.'/quote', ['sku' => $input['sku'], 'renew' => $order->id])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_no_consent_or_expired_quote_cannot_trigger_payment(): void
    {
        $this->actingAs($this->owner, 'customer');
        $this->post(self::PANEL.'/quote', self::OBJECT)->assertSessionHas('edge_quote');
        $this->post(self::PANEL.'/pay', ['token' => session('edge_quote.token')])->assertSessionHasErrors('confirm');
        self::assertSame(self::BALANCE, $this->balance());
        $this->post(self::PANEL.'/quote', self::OBJECT)->assertSessionHas('edge_quote');
        $pending = session('edge_quote');
        $pending['expires'] = time() - 1;
        $this->withSession(['edge_quote' => $pending])->post(self::PANEL.'/pay', [
            'confirm' => '1', 'token' => $pending['token'],
        ]);
        self::assertSame(0, IranEdgeOrder::count());
        self::assertSame(0, $this->creates);
        self::assertSame(self::BALANCE, $this->balance());
        Http::assertNothingSent();
    }
}
