<?php

namespace Tests\Feature;

use App\Http\Controllers\Account\IranDiskController;
use App\Models\CloudInstance;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\CustomerProfile;
use App\Models\IdentityVerification;
use App\Models\IranDiskOrder;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Cloud\IranDiskApi;
use App\Services\Cloud\IranDiskSales;
use App\Services\Finance\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Mockery\MockInterface;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class IranDiskCheckoutGuardTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER = '12345678-9999-4444-8901-123456789012';
    private const REGION = 'ir-thr-at1';
    private const BALANCE = 5000000;

    private Customer $owner;
    private Service $server;
    private MockInterface $api;
    private IranDiskSales $sales;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('fa');
        config(['iran_disk.ssd_irt' => 18900, 'iran_disk.snapshot_irt' => 0, 'billing.internal_service_ids' => []]);
        Http::preventStrayRequests();
        $this->api = $this->mock(IranDiskApi::class);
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
        CloudInstance::create([
            'service_id' => $this->server->id, 'provider' => 'arvan', 'provider_ref' => self::REGION.':'.self::SERVER,
            'location_code' => 'ir-tehran', 'image_key' => 'ubuntu-24.04', 'hostname' => 'test-iran',
            'ipv4' => '203.0.113.42', 'status' => 'running', 'specs' => ['disk_gb' => 25], 'synced_at' => now(),
        ]);
        app(Wallet::class)->credit($this->owner->id, 'IRT', self::BALANCE, 'topup', null);
        $this->sales = app(IranDiskSales::class);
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

    private function purchase(): IranDiskOrder
    {
        $this->api->shouldReceive('capacity')->times(3);
        $quote = $this->sales->quote($this->owner, $this->server, 'ssd', 50);
        return $this->sales->checkout($this->owner, $this->server, $quote, bin2hex(random_bytes(16)));
    }

    private function assertHidden(): void
    {
        $html = view('account.partials.iran-disk', [
            'service' => $this->server, 'instance' => $this->server->cloudInstance,
        ])->render();
        $this->assertStringNotContainsString('id="iran-disk"', $html);
    }

    public function test_staff_session_cannot_quote_pay_or_renew_even_with_an_existing_quote(): void
    {
        $this->api->shouldReceive('capacity')->once();
        $quote = $this->sales->quote($this->owner, $this->server, 'ssd', 50);
        session()->put('impersonator_id', 12);
        $this->assertHidden();
        $this->rejected(fn () => $this->sales->checkout($this->owner, $this->server, $quote, str_repeat('a', 32)));
        $controller = app(IranDiskController::class);
        foreach (['quote', 'order', 'renew'] as $method) {
            try {
                $controller->$method($this->server, Request::create('/', 'POST'));
                $this->fail('Support cannot approve a customer debit');
            } catch (HttpExceptionInterface $e) {
                $this->assertSame(404, $e->getStatusCode());
            }
        }
        $this->assertFalse(CreditEntry::where('reason', 'cloud_disk')->exists());
    }

    public function test_support_hold_set_during_preflight_is_checked_again_before_debit(): void
    {
        $calls = 0;
        $this->api->shouldReceive('capacity')->twice()->andReturnUsing(function () use (&$calls) {
            if (++$calls === 2) {
                Setting::put('purchase_review_ticket_'.$this->owner->id, 'open');
            }
        });
        $quote = $this->sales->quote($this->owner, $this->server, 'ssd', 50);
        $this->rejected(fn () => $this->sales->checkout($this->owner, $this->server, $quote, str_repeat('a', 32)));
        $this->rejected(fn () => $this->sales->quote($this->owner, $this->server, 'ssd', 50));
        $this->assertHidden();
        $this->assertFalse(IranDiskOrder::exists());
        $this->assertFalse(CreditEntry::where('reason', 'cloud_disk')->exists());
    }

    public function test_missing_post_id_never_uses_inventory_or_an_in_memory_id_and_refunds_once(): void
    {
        $order = $this->purchase();
        $this->api->shouldReceive('create')->once()->andReturnNull();
        $this->api->shouldNotReceive('receipt', 'attach');
        $this->sales->reconcile($order);
        $this->assertSame('creating', $order->refresh()->state);
        $order->resource_id = 'unpersisted';
        $this->sales->reconcile($order);
        $this->assertNull($order->refresh()->resource_id);
        $this->travel(61)->minutes();
        $this->sales->reconcile($order);
        $this->sales->reconcile($order);
        $this->assertSame('refunded_review', $order->refresh()->state);
        $this->assertNull($order->invoice_id);
        $this->assertNotNull($order->refund_entry_id);
        $this->assertSame(self::BALANCE, app(Wallet::class)->balanceOf($this->owner->id));
    }

    public function test_wrong_state_or_id_cannot_attach_or_settle_and_hold_does_not_block_renewal(): void
    {
        $order = $this->purchase();
        $this->api->shouldReceive('create')->once()->andReturn('disk-1');
        $this->api->shouldReceive('receipt')->times(8)->andReturn(
            ['action' => 'delivered', 'id' => 'disk-1'],
            ['action' => 'attach', 'id' => 'other'],
            ['action' => 'attach', 'id' => 'disk-1'],
            ['action' => 'attach', 'id' => 'disk-1'],
            ['action' => 'delivered', 'id' => 'other'],
            ['action' => 'delivered', 'id' => 'disk-1'],
            ['action' => 'delivered', 'id' => 'disk-1'],
            ['action' => 'delivered', 'id' => 'disk-1'],
        );
        $this->api->shouldReceive('verifyServer')->times(4)->andReturn([]);
        $this->api->shouldReceive('attach')->once()->andReturnUsing(function (IranDiskOrder $row) {
            $persisted = $row->fresh();
            $this->assertSame('attaching', $persisted->state);
            $this->assertSame('disk-1', $persisted->resource_id);
        });
        foreach (['creating', 'creating', 'attaching', 'attaching', 'attaching', 'active'] as $expected) {
            $this->sales->reconcile($order);
            $this->assertSame($expected, $order->refresh()->state);
            $this->assertSame($expected === 'active', (bool) $order->invoice_id);
        }
        $expiry = $order->paid_until;
        $this->travel(25)->days();
        Cache::put(IranDiskSales::HEARTBEAT, now()->timestamp, 900);
        Setting::put('purchase_review_ticket_'.$this->owner->id, 'open');
        $quote = $this->sales->quote($this->owner, $this->server, 'ssd', 0);
        $renewed = $this->sales->checkout($this->owner, $this->server, $quote, str_repeat('b', 32));
        $this->assertTrue($expiry->copy()->addHours(720)->eq($renewed->paid_until));
        $this->assertNotEquals($order->invoice_id, $renewed->invoice_id);
    }
}
