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
use App\Services\Cloud\IranEdgeGateway;
use App\Services\Cloud\IranEdgeSales;
use App\Services\Finance\Wallet;
use App\Services\Finance\WalletException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class IranEdgeSalesTest extends TestCase
{
    use RefreshDatabase;

    private const BALANCE = 5_000_000;
    private const OBJECT = ['label' => 'پروژه ۱'];
    private const CDN = ['domain' => 'assets.mycustomer.ir', 'origin' => '8.8.8.8'];
    private Customer $owner;
    private IranEdgeSales $sales;
    private int $creates = 0;
    private int $preflights = 0;
    private int $expires = 0;
    private ?string $receipt = 'test-tenant';
    private bool $timeout = false;
    private bool $canHold = true;
    private bool $ready = true;
    private bool $ownership = true;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        app()->setLocale('fa');
        config(['iran_edge.objects_irt' => 199000, 'iran_edge.cdn_irt' => 139000,
            'iran_edge.egress_bytes' => 20000000000]);
        Cache::put(IranEdgeSales::HEARTBEAT, now()->timestamp, 300);
        $this->owner = Customer::create([
            'email' => 'edge@example.com', 'phone' => '09123456789', 'password' => 'synthetic-only',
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
        app(Wallet::class)->credit($this->owner->id, 'IRT', self::BALANCE, 'topup', null);
        $gateway = Mockery::mock(IranEdgeGateway::class);
        $gateway->shouldReceive('ready')->andReturnUsing(fn () => $this->ready);
        $gateway->shouldReceive('preflight')->andReturnUsing(function () {
            ++$this->preflights;
            if (! $this->ownership) {
                throw new RuntimeException('Ownership check failed.');
            }
        });
        $gateway->shouldReceive('create')->andReturnUsing(function (IranEdgeOrder $order) {
            $this->creates++;
            $persisted = $order->fresh();
            self::assertSame('creating', $persisted->state);
            self::assertNull($persisted->invoice_id);
            self::assertSame(-$order->total(), CreditEntry::findOrFail($persisted->payment_entry_id)->amount);
            if ($this->timeout) {
                throw new RuntimeException('Lost response.');
            }
            return 'test-tenant';
        });
        $gateway->shouldReceive('receipt')->andReturnUsing(fn () => $this->receipt);
        $gateway->shouldReceive('expire')->andReturnUsing(function (IranEdgeOrder $order) {
            self::assertSame('expiring', $order->state);
            $this->expires++;
            return $this->canHold;
        });
        $this->app->instance(IranEdgeGateway::class, $gateway);
        $this->sales = app(IranEdgeSales::class);
    }

    private function denied(callable $attempt): void
    {
        try {
            $attempt();
            self::fail('This order must be denied.');
        } catch (RuntimeException $e) {
            self::assertContains($e->getMessage(), ['Cloud service unavailable.', 'Ownership check failed.', 'Lost response.']);
        }
    }

    private function ordered(): IranEdgeOrder
    {
        $quote = $this->sales->quote($this->owner, 'objects', self::OBJECT);
        return $this->sales->checkout($this->owner, $quote, bin2hex(random_bytes(16)));
    }

    private function balance(): int
    {
        return app(Wallet::class)->balanceOf($this->owner->id);
    }

    public function test_charge_once_and_settle_only_on_a_matching_receipt(): void
    {
        $quote = $this->sales->quote($this->owner, 'objects', self::OBJECT + ['unit_irt' => 1, 'supplier_key' => 'ignore']);
        self::assertSame(self::OBJECT, $quote['input']);
        self::assertSame(199000, $quote['unit_irt']);
        self::assertSame(self::BALANCE, $this->balance());
        $token = bin2hex(random_bytes(16));
        $order = $this->sales->checkout($this->owner, $quote, $token);
        self::assertSame(self::BALANCE - $quote['total'], $this->balance());
        self::assertSame('queued', $order->state);
        self::assertSame(0, $this->creates);
        $this->denied(fn () => $this->sales->checkout($this->owner, $quote, $token));
        $this->denied(fn () => $this->ordered());
        $this->receipt = 'unrelated-id';
        $this->sales->reconcile($order);
        self::assertSame('creating', $order->refresh()->state);
        self::assertSame('test-tenant', $order->resource_id);
        self::assertNull($order->invoice_id);
        $this->receipt = 'test-tenant';
        $this->sales->reconcile($order);
        $this->sales->reconcile($order);
        self::assertSame(1, $this->creates);
        self::assertTrue($order->refresh()->usable());
        $invoice = Invoice::findOrFail($order->invoice_id);
        self::assertSame(199000, $invoice->subtotal);
        self::assertSame($order->total(), $invoice->paid);
        self::assertSame($order->total(), $invoice->total);
        self::assertSame(1, $invoice->items()->count());
        self::assertStringNotContainsString('test-tenant', $invoice->note);
        $this->assertDatabaseHas('business_ledger', ['source_type' => $invoice->getMorphClass(),
            'source_id' => $invoice->id, 'kind' => 'revenue', 'amount' => 199000]);
        if ($invoice->tax > 0) {
            $this->assertDatabaseHas('business_ledger', ['source_type' => $invoice->getMorphClass(),
                'source_id' => $invoice->id, 'kind' => 'tax_collected', 'amount' => $invoice->tax]);
        }
        self::assertSame(1, CreditEntry::where('reason', 'cloud_edge')->count());
        self::assertSame(1, Invoice::count());
    }

    public function test_no_repeat_on_unknown_response_and_single_credit_reversal(): void
    {
        $order = $this->ordered();
        $this->receipt = null;
        $this->timeout = true;
        $this->denied(fn () => $this->sales->reconcile($order));
        $this->sales->reconcile($order);
        $this->travel(61)->minutes();
        $this->artisan('cloud:iran-edge-reconcile')->assertSuccessful();
        $this->sales->reconcile($order);
        self::assertSame('refunded_review', $order->refresh()->state);
        self::assertSame(1, $this->creates);
        self::assertSame(self::BALANCE, $this->balance());
        self::assertSame(1, CreditEntry::where('reason', 'refund')->count());
        self::assertSame(0, Invoice::count());
        $this->denied(fn () => $this->ordered());
    }

    public function test_stale_worker_deactivated_sku_stale_price_or_synthetic_quote_never_debit(): void
    {
        $quote = $this->sales->quote($this->owner, 'objects', self::OBJECT);
        $buy = fn (array $q) => $this->sales->checkout($this->owner, $q, bin2hex(random_bytes(16)));
        Cache::forget(IranEdgeSales::HEARTBEAT);
        $this->denied(fn () => $buy($quote));
        $this->artisan('cloud:iran-edge-reconcile')->assertSuccessful();
        foreach (['0', '-1', '099', 'free', '2.5', '399000'] as $price) {
            config(['iran_edge.objects_irt' => $price]);
            $this->denied(fn () => $buy($quote));
        }
        config(['iran_edge.objects_irt' => 199000]);
        $this->denied(fn () => $buy(array_replace($quote, ['unit_irt' => 1, 'total' => 1])));
        $this->ready = false;
        $this->denied(fn () => $buy($quote));
        $this->ready = true;
        $this->ownership = false;
        $this->denied(fn () => $buy($quote));
        self::assertSame(0, IranEdgeOrder::count());
        self::assertSame(self::BALANCE, $this->balance());
    }

    public function test_locale_identity_impersonation_and_hold_are_rechecked_before_payment(): void
    {
        $quote = $this->sales->quote($this->owner, 'objects', self::OBJECT);
        $pay = fn () => $this->sales->checkout($this->owner, $quote, bin2hex(random_bytes(16)));
        foreach (['en', 'fr', 'az', 'tr', 'ru', 'ar'] as $locale) {
            app()->setLocale($locale);
            $this->denied($pay);
            app()->setLocale('fa');
            $this->owner->forceFill(['locale' => $locale])->save();
            $this->denied($pay);
            $this->owner->forceFill(['locale' => 'fa'])->save();
        }
        session()->put('impersonator_id', 1);
        $this->denied($pay);
        session()->forget('impersonator_id');
        Setting::put('purchase_review_ticket_'.$this->owner->id, '1');
        $this->denied($pay);
        Setting::put('purchase_review_ticket_'.$this->owner->id, '');
        $this->owner->identityVerification()->update(['shahkar_matched' => false]);
        $this->denied($pay);
        self::assertSame(0, IranEdgeOrder::count());
        self::assertSame(0, $this->creates);
        self::assertSame(self::BALANCE, $this->balance());
    }

    public function test_explicit_renewal_extends_existing_term_once_and_adds_only_paid_egress(): void
    {
        $order = $this->ordered();
        $this->sales->reconcile($order);
        $order->refresh();
        $until = $order->paid_until->copy();
        $this->denied(fn () => $this->sales->quote($this->owner, 'objects', [], $order));
        $order->update(['egress_bytes' => 500, 'used_bytes' => 200, 'objects_count' => 1]);
        $this->travel(25)->days();
        $this->artisan('cloud:iran-edge-reconcile')->assertSuccessful();
        $quote = $this->sales->quote($this->owner, 'objects', [], $order);
        $pay = fn () => $this->sales->checkout($this->owner, $quote, bin2hex(random_bytes(16)));
        $pay();
        $this->denied($pay);
        self::assertTrue($order->refresh()->paid_until->eq($until->copy()->addHours(720)));
        self::assertSame(40_000_000_000, $order->egress_bytes_limit);
        self::assertSame(500, $order->egress_bytes);
        self::assertSame(200, $order->used_bytes);
        self::assertSame(1, $order->objects_count);
        self::assertSame(2, Invoice::count());
        self::assertSame(1, $this->creates);
        $this->travel(36)->days();
        self::assertFalse($order->usable());
        $this->artisan('cloud:iran-edge-reconcile')->assertSuccessful();
        $this->sales->expire($order);
        self::assertSame('expired', $order->refresh()->state);
        self::assertSame(1, $this->expires);
        self::assertSame(2, Invoice::count());
    }

    public function test_expiry_without_confirmed_hold_goes_to_review_and_never_charges_again(): void
    {
        $order = $this->ordered();
        $this->sales->reconcile($order);
        $this->canHold = false;
        $this->travel(31)->days();
        $this->artisan('cloud:iran-edge-reconcile')->assertSuccessful();
        self::assertSame('expired_review', $order->refresh()->state);
        self::assertFalse($order->usable());
        self::assertSame(1, $this->expires);
        self::assertSame(1, Invoice::count());
    }

    public function test_unpaid_or_rolled_back_order_cannot_reach_provider(): void
    {
        config(['iran_edge.objects_irt' => self::BALANCE + 1]);
        try {
            $this->ordered();
            self::fail('Not enough credit.');
        } catch (WalletException $e) {
            self::assertSame('insufficient_funds', $e->errorCode);
        }
        self::assertSame(0, IranEdgeOrder::count());
        $this->artisan('cloud:iran-edge-reconcile')->assertSuccessful();
        self::assertSame(0, $this->creates);
        self::assertSame(self::BALANCE, $this->balance());
    }

    public function test_valid_legacy_cdn_input_and_saved_checkout_are_rejected_before_provider_or_wallet(): void
    {
        config(['iran_edge.cdn_enabled' => true, 'iran_edge.cdn_irt' => 3600000]);
        self::assertTrue(IranEdgeSales::accepting('objects'));
        self::assertFalse(IranEdgeSales::accepting('cdn'));
        $this->denied(fn () => $this->sales->quote($this->owner, 'cdn', self::CDN));

        $quote = [
            'customer_id' => $this->owner->id, 'sku' => 'cdn', 'input' => self::CDN,
            'target_key' => hash('sha256', 'cdn:'.self::CDN['domain']),
            'unit_irt' => 3600000, 'tax_pct' => 10, 'total' => 3960000, 'egress_bytes' => 0,
            'renew' => null, 'until' => null, 'resource_id' => null,
        ];
        $this->denied(fn () => $this->sales->checkout($this->owner, $quote, bin2hex(random_bytes(16))));
        self::assertSame(0, $this->preflights);
        self::assertSame(0, $this->creates);
        self::assertSame(0, IranEdgeOrder::count());
        self::assertSame(0, Invoice::count());
        self::assertSame(0, CreditEntry::where('reason', 'cloud_edge')->count());
        self::assertSame(self::BALANCE, $this->balance());
        Http::assertNothingSent();
    }

    public function test_invalid_origins_and_targets_do_not_reach_provider(): void
    {
        foreach (['localhost', 'invalid.', 'host.test', '127.0.0.1', '*.*.ir', 'host.ir/path'] as $domain) {
            $this->denied(fn () => $this->sales->quote($this->owner, 'cdn', ['domain' => $domain] + self::CDN));
        }
        foreach (['127.0.0.1', '10.0.0.1', '169.254.169.254', 'localhost', 'https://other.invalid'] as $origin) {
            $this->denied(fn () => $this->sales->quote($this->owner, 'cdn', ['origin' => $origin] + self::CDN));
        }
        foreach (['', '../', 'a<script>', str_repeat('a', 65)] as $label) {
            $this->denied(fn () => $this->sales->quote($this->owner, 'objects', ['label' => $label]));
        }
        self::assertSame(0, $this->creates);
        self::assertSame(self::BALANCE, $this->balance());
    }
}
