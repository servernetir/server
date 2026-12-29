<?php

namespace Tests\Feature;

use App\Models\CloudInstance;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\CustomerProfile;
use App\Models\IdentityVerification;
use App\Models\Invoice;
use App\Models\IranDiskOrder;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Cloud\IranDiskSales;
use App\Services\Finance\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class IranDiskSalesTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER = '12345678-9999-4444-8901-123456789012';
    private const REGION = 'ir-thr-at1';
    private const BALANCE = 5000000;

    private Customer $owner;
    private Service $server;
    private CloudInstance $vm;
    private IranDiskSales $sales;
    private array $volumes = [];
    private array $snapshots = [];
    private array $writes = [];
    private bool $timeout = false;
    private int $free = 500;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('fa');
        config(['iran_disk.ssd_irt' => 18900, 'iran_disk.snapshot_irt' => 18900, 'billing.internal_service_ids' => []]);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $base = 'https://napi.arvancloud.ir/ecc/v1/regions/'.self::REGION.'/';
            $this->assertStringStartsWith($base, $request->url());
            $path = substr($request->url(), strlen($base));
            if ($request->method() !== 'GET') {
                $this->writes[] = [$request->method(), $path, $request->data()];
                if ($this->timeout) {
                    return Http::response([], 504);
                }
                if ($request->method() === 'POST' && $path === 'volumes') {
                    $this->assertSame('ssd-g1', $request['type']);
                    $this->volumes[] = $request->data() + [
                        'id' => 'new-volume', 'attachments' => [], 'status' => 'available',
                        'volume_type_name' => 'ssd-g1', 'bootable' => 'false',
                    ];
                    return Http::response(['data' => end($this->volumes)]);
                }
                if ($request->method() === 'POST' && $path === 'snapshots/servers/'.self::SERVER.'/') {
                    return Http::response(['message' => 'queued'], 202);
                }
                if ($request->method() === 'PATCH' && $path === 'volumes/attach') {
                    $this->assertSame(['server_id' => self::SERVER, 'volume_id' => 'new-volume'], $request->data());
                    return Http::response(['message' => 'queued']);
                }
                $this->fail('Unexpected storage write');
            }
            return Http::response(['data' => match ($path) {
                'servers/'.self::SERVER => ['id' => self::SERVER, 'status' => 'ACTIVE', 'volume_backed' => true, 'flavor' => ['disk' => 25]],
                'volumes/limits' => ['max_total_snapshots' => 4, 'total_snapshots_used' => 0,
                    'max_total_volume_gigabytes' => $this->free, 'total_gigabytes_used' => 0,
                    'max_total_volumes' => 10, 'total_volumes_used' => 0],
                'volumes' => $this->volumes,
                'snapshots' => $this->snapshots,
            }]);
        });
        Setting::putSecret('arvan_api_token', 'Apikey simulated');
        Cache::put(IranDiskSales::HEARTBEAT, now()->timestamp, 900);
        $this->owner = Customer::create([
            'email' => 'ownerdisk@example.com', 'phone' => '09123456789', 'password' => 'secret1234',
            'status' => 'active', 'locale' => 'fa',
        ]);
        $this->actingAs($this->owner, 'customer');
        IdentityVerification::create([
            'customer_id' => $this->owner->id, 'national_id_enc' => Crypt::encryptString('0084575948'),
            'national_id_hash' => hash_hmac('sha256', '0084575948', config('app.key')),
            'birth_date' => '1370-05-12', 'mobile' => $this->owner->phone, 'shahkar_matched' => true,
            'first_name' => 'علی', 'last_name' => 'محمدی', 'father_name' => 'رضا',
            'status' => 'verified', 'verified_at' => now(),
        ]);
        CustomerProfile::withoutEvents(fn () => CustomerProfile::create([
            'customer_id' => $this->owner->id, 'type' => 'individual', 'is_default' => true, 'status' => 'verified',
            'country' => 'IR', 'mobile' => $this->owner->phone, 'email' => $this->owner->email,
            'first_name' => 'علی', 'last_name' => 'محمدی',
        ]));
        CloudLocation::firstOrCreate(['code' => 'ir-tehran'], ['country' => 'IR', 'city' => 'Tehran', 'is_active' => true]);
        $plan = CloudPlan::create([
            'provider' => 'arvan', 'provider_ref' => 'test-disk', 'provider_location' => self::REGION,
            'location_code' => 'ir-tehran', 'public_name' => 'IR-2-4', 'slug' => 'ir-2c-4g-25d-test',
            'vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 25, 'disk_type' => 'ssd',
            'traffic_gb' => 2048, 'cpu_kind' => 'shared', 'arch' => 'x86',
            'cost_eur_cents' => 379, 'price_eur_cents' => 570, 'price_irt' => 570000,
            'is_active' => true, 'in_stock' => true,
        ]);
        $this->server = Service::create([
            'customer_id' => $this->owner->id, 'name' => 'سرور تست', 'currency_code' => 'IRT',
            'price' => 570000, 'tax_percent' => 0, 'cycle' => 'monthly', 'status' => 'active',
            'provision_status' => 'done', 'cloud_plan_id' => $plan->id, 'cloud_image_key' => 'ubuntu-24.04',
            'activated_at' => now(), 'next_due_at' => now()->addMonth(),
        ]);
        $this->vm = CloudInstance::create([
            'service_id' => $this->server->id, 'provider' => 'arvan', 'provider_ref' => self::REGION.':'.self::SERVER,
            'location_code' => 'ir-tehran', 'image_key' => 'ubuntu-24.04', 'hostname' => 'test-iran',
            'ipv4' => '203.0.113.42', 'status' => 'running', 'specs' => ['disk_gb' => 25], 'synced_at' => now(),
        ]);
        app(Wallet::class)->credit($this->owner->id, 'IRT', self::BALANCE, 'topup', null);
        $this->sales = app(IranDiskSales::class);
    }

    private function purchase(string $kind = 'ssd'): IranDiskOrder
    {
        $quote = $this->sales->quote($this->owner, $this->server, $kind, 50);
        return $this->sales->checkout($this->owner, $this->server, $quote, bin2hex(random_bytes(16)));
    }

    private function rejected(callable $attempt): void
    {
        try {
            $attempt();
            $this->fail('Expected storage rejection');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('Storage', $exception->getMessage());
        }
    }

    public function test_charge_once_attach_confirm_fiscal_invoice_and_explicit_renewal(): void
    {
        $original = $this->server->next_due_at;
        $order = $this->purchase();
        $this->assertSame('queued', $order->state);
        $this->assertSame(self::BALANCE - $order->total(), app(Wallet::class)->balanceOf($this->owner->id));
        $this->assertEmpty($this->writes);
        $this->rejected(fn () => $this->purchase());
        $this->sales->reconcile($order);
        $this->assertSame('attaching', $order->refresh()->state);
        $this->assertNull($order->invoice_id);
        $this->volumes[0]['status'] = 'in-use';
        $this->volumes[0]['attachments'] = [['server_id' => 'other', 'volume_id' => 'new-volume']];
        $this->sales->reconcile($order);
        $this->assertNull($order->refresh()->invoice_id);
        $this->volumes[0]['attachments'][0]['server_id'] = self::SERVER;
        $this->sales->reconcile($order);
        $this->assertSame('active', $order->refresh()->state);
        $invoice = Invoice::findOrFail($order->invoice_id);
        $this->assertSame(945000, (int) $invoice->subtotal);
        $this->assertSame($order->total(), (int) $invoice->paid);
        $this->assertNull($invoice->service_id);
        $this->assertDatabaseHas('business_ledger', ['source_type' => $invoice->getMorphClass(),
            'source_id' => $invoice->id, 'kind' => 'revenue', 'amount' => 945000]);
        if ($invoice->tax > 0) {
            $this->assertDatabaseHas('business_ledger', ['source_type' => $invoice->getMorphClass(),
                'source_id' => $invoice->id, 'kind' => 'tax_collected', 'amount' => $invoice->tax]);
        }
        $this->assertTrue($original->eq($this->server->refresh()->next_due_at));
        $until = $order->paid_until;
        $this->travel(25)->days();
        $this->artisan('cloud:iran-disk-reconcile')->assertSuccessful();
        $this->purchase();
        $this->assertTrue($until->copy()->addHours(720)->eq($order->refresh()->paid_until));
        $this->assertNotEquals($invoice->id, $order->invoice_id);
        $this->assertCount(2, $this->writes);
        $this->travel(36)->days();
        $this->artisan('cloud:iran-disk-reconcile')->assertSuccessful();
        $this->assertSame('expired_review', $order->refresh()->state);
        $this->assertCount(2, $this->writes);
    }

    public function test_hdd_fallback_or_ambiguous_attachment_cannot_be_invoiced(): void
    {
        $order = $this->purchase();
        $this->sales->reconcile($order);
        $this->volumes[0]['status'] = 'in-use';
        $this->volumes[0]['volume_type_name'] = 'hdd-g1';
        $this->volumes[0]['attachments'] = [['server_id' => self::SERVER, 'volume_id' => 'new-volume']];
        $this->sales->reconcile($order->refresh());
        $this->assertNull($order->refresh()->invoice_id);
        $this->volumes[0]['volume_type_name'] = 'ssd-g1';
        $this->volumes[] = $this->volumes[0];
        $this->volumes[1]['name'] = 'unexpected-name';
        $this->sales->reconcile($order->refresh());
        $this->assertNull($order->refresh()->invoice_id);
    }

    public function test_inventory_object_is_not_an_empty_list_of_attachments(): void
    {
        $this->volumes[] = ['id' => 'ambiguous', 'attachments' => (object) []];
        try {
            $this->purchase();
            $this->fail('Unknown inventory must block the purchase');
        } catch (RuntimeException $exception) {
            $this->assertSame('Invalid volume attachments.', $exception->getMessage());
        }
        $this->assertSame(self::BALANCE, app(Wallet::class)->balanceOf($this->owner->id));
        $this->assertEmpty($this->writes);
    }

    public function test_uncertain_write_never_replayed_and_prepaid_credit_reversed_once(): void
    {
        $order = $this->purchase();
        $this->timeout = true;
        $this->rejected(fn () => $this->sales->reconcile($order));
        $this->sales->reconcile($order->refresh());
        $this->travel(61)->minutes();
        $this->sales->reconcile($order);
        $this->sales->reconcile($order);
        $this->assertSame('refunded_review', $order->refresh()->state);
        $this->assertNotNull($order->refund_entry_id);
        $this->assertNull($order->invoice_id);
        $this->assertSame(self::BALANCE, app(Wallet::class)->balanceOf($this->owner->id));
        $this->assertCount(1, $this->writes);
    }

    public function test_disabled_market_price_quota_and_stale_server_ref_cannot_charge(): void
    {
        $quote = $this->sales->quote($this->owner, $this->server, 'ssd', 50);
        $pay = fn () => $this->sales->checkout($this->owner, $this->server, $quote, str_repeat('a', 32));
        app()->setLocale('en');
        $this->rejected($pay);
        app()->setLocale('fa');
        config(['iran_disk.ssd_irt' => 0]);
        $this->rejected($pay);
        config(['iran_disk.ssd_irt' => 18000]);
        $this->rejected($pay);
        config(['iran_disk.ssd_irt' => 18900]);
        $this->free = 49;
        $this->rejected($pay);
        $this->free = 50;
        $this->vm->update(['provider_ref' => self::REGION.':other']);
        $this->rejected($pay);
        $this->assertFalse(CreditEntry::where('reason', 'cloud_disk')->exists());
        $this->assertEmpty($this->writes);
    }

    public function test_snapshot_uses_boot_size_and_acceptance_is_not_delivery(): void
    {
        $this->volumes[] = ['id' => 'root', 'bootable' => 'true', 'size' => 25,
            'attachments' => [['server_id' => self::SERVER, 'volume_id' => 'root']]];
        $order = $this->purchase('snapshot');
        $this->assertSame(25, $order->size_gb);
        $this->sales->reconcile($order);
        $this->assertSame('creating', $order->refresh()->state);
        $this->snapshots[] = ['id' => 'snapshot-id', 'type' => 'SERVER', 'server_id' => 'other', 'name' => $order->resourceName(),
            'size' => 25, 'status' => 'available'];
        $this->sales->reconcile($order);
        $this->assertNull($order->refresh()->invoice_id);
        $this->snapshots[0]['server_id'] = self::SERVER;
        $this->sales->reconcile($order);
        $this->assertSame('active', $order->refresh()->state);
        $this->vm->update(['status' => 'deleted']);
        $this->artisan('cloud:iran-disk-reconcile')->assertSuccessful();
        $this->assertSame('server_review', $order->refresh()->state);
        $this->artisan('cloud:iran-disk-reconcile --review')->expectsOutputToContain('server_review')->assertSuccessful();
        $this->assertCount(1, $this->writes);
    }

    public function test_worker_must_be_live_and_snapshot_rejects_an_extra_disk(): void
    {
        Cache::forget(IranDiskSales::HEARTBEAT);
        $this->rejected(fn () => $this->purchase());
        Cache::put(IranDiskSales::HEARTBEAT, now()->timestamp, 900);
        $this->volumes[] = ['id' => 'data', 'size' => 25, 'bootable' => 'false',
            'attachments' => [['server_id' => self::SERVER, 'volume_id' => 'data']]];
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Boot volume not confirmed.');
        $this->purchase('snapshot');
    }
}
