<?php

declare(strict_types=1);

namespace App\Services\Cloud;

use App\Http\Controllers\Account\CloudStoreController;
use App\Models\CloudPlan;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\IranEdgeOrder;
use App\Models\Setting;
use App\Services\Customer\IranSalesGate;
use App\Services\Customer\PersianCloudSales;
use App\Services\Finance\BusinessLedger;
use App\Services\Finance\Wallet;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Wallet prepayment, immutable provider claim, confirmed delivery, then a paid fiscal invoice. */
class IranEdgeSales
{
    public const HEARTBEAT = 'cloud:iran-edge:worker';
    public const SKUS = ['objects', 'cdn'];

    public function __construct(private IranEdgeGateway $gateway, private Wallet $wallet) {}

    private static function check(bool $valid): void
    {
        if (! $valid) {
            throw new RuntimeException('Cloud service unavailable.');
        }
    }

    private static function quantity(mixed $value, int $max): int
    {
        if ((! is_int($value) && ! is_string($value)) || ! preg_match('/\A[1-9][0-9]{0,15}\z/', (string) $value)) {
            return 0;
        }
        return $value <= $max ? (int) $value : 0;
    }

    public static function unit(string $sku): int
    {
        return in_array($sku, self::SKUS, true)
            ? self::quantity(config('iran_edge.'.$sku.'_irt'), 2_000_000_000) : 0;
    }

    private static function egress(string $sku): int
    {
        return $sku === 'objects' ? self::quantity(config('iran_edge.egress_bytes'), 1_000_000_000_000_000) : 0;
    }

    public static function installed(): bool
    {
        return Schema::hasTable('iran_edge_orders');
    }

    public static function accepting(string $sku): bool
    {
        // Storage is the sole retail product here, even with stale CDN environment settings.
        if ($sku !== 'objects' || ! self::unit($sku) || ! self::egress($sku)) {
            return false;
        }
        $stamp = Cache::get(self::HEARTBEAT);
        return is_numeric($stamp) && (int) $stamp >= now()->subMinutes(5)->timestamp
            && (int) $stamp <= now()->addSeconds(30)->timestamp
            && ! Cache::has(self::HEARTBEAT.':paused:'.$sku)
            && self::installed() && app(BusinessLedger::class)->ready()
            && ! CloudPlan::providerIsDisabled('arvan') && app(IranEdgeGateway::class)->ready($sku);
    }

    public static function customerCanPay(Customer $owner): bool
    {
        return ! session()->has('impersonator_id') && $owner->exists && $owner->isActive()
            && (int) auth('customer')->id() === (int) $owner->id && PersianCloudSales::canBuy($owner);
    }

    private static function input(string $sku, array $input): array
    {
        if ($sku === 'objects') {
            $label = is_string($input['label'] ?? null) ? trim($input['label']) : '';
            self::check((bool) preg_match('/\A[\p{L}\p{N}][\p{L}\p{N} _\x{200c}-]{0,63}\z/u', $label));
            return ['label' => $label];
        }
        self::check($sku === 'cdn');
        $domain = is_string($input['domain'] ?? null) ? strtolower(trim($input['domain'])) : '';
        $origin = is_string($input['origin'] ?? null) ? trim($input['origin']) : '';
        self::check(strlen($domain) <= 253 && (bool) preg_match('/\.[a-z]{2,63}\z/', $domain)
            && (bool) filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            && ! preg_match('/\.(?:test|invalid|example|localhost|local|internal|onion|arpa)\z/', $domain)
            && (bool) filter_var($origin, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE));
        return compact('domain', 'origin');
    }

    private static function target(int $ownerId, string $sku, array $input): string
    {
        return hash('sha256', $sku === 'objects' ? 'objects:'.$ownerId.':'.mb_strtolower($input['label'])
            : 'cdn:'.$input['domain']);
    }

    private static function hold(Customer $owner, bool $lock = false): bool
    {
        $q = Setting::query()->whereKey('purchase_review_ticket_'.$owner->id);
        return filled(($lock ? $q->sharedLock() : $q)->value('value'));
    }

    private function offer(Customer $owner, string $sku, array $input, ?IranEdgeOrder $renew, bool $lock): array
    {
        self::check(self::customerCanPay($owner) && self::accepting($sku)
            && ! app(CloudFraudGuard::class)->check($owner)['hold']);
        if ($renew) {
            self::check($renew->customer_id === (int) $owner->id && $renew->sku === $sku
                && $renew->usable() && $renew->paid_until->lte(now()->addDays(7)));
            $input = $renew->input;
        }
        $input = self::input($sku, $input);
        $target = self::target($owner->id, $sku, $input);
        if ($renew) {
            self::check($target === $renew->target_key);
        } else {
            self::check(! self::hold($owner, $lock));
            $orders = IranEdgeOrder::where('customer_id', $owner->id);
            self::check((clone $orders)->where('created_at', '>=', now()->subDay())->count() < CloudFraudGuard::dailyMax());
            if ($owner->created_at?->gt(now()->subHours(CloudFraudGuard::newAccountHours()))
                && ! Invoice::where('customer_id', $owner->id)->where('status', 'paid')->exists()) {
                self::check((clone $orders)->whereIn('state', [...IranEdgeOrder::PENDING, 'active'])->count()
                    < CloudFraudGuard::newAccountMax());
            }
            self::check(! IranEdgeOrder::where('target_key', $target)->exists());
        }

        $unit = self::unit($sku);
        $tax = CloudStoreController::taxPercent();
        self::check($unit > 0 && $tax >= 0 && $tax <= 100);
        return [
            'customer_id' => (int) $owner->id, 'sku' => $sku, 'input' => $input, 'target_key' => $target,
            'unit_irt' => $unit, 'tax_pct' => $tax, 'total' => intdiv($unit * (100 + $tax) + 50, 100),
            'egress_bytes' => self::egress($sku), 'renew' => $renew?->id,
            'until' => $renew?->paid_until?->getTimestamp(), 'resource_id' => $renew?->resource_id,
        ];
    }

    public function quote(Customer $owner, string $sku, array $input = [], ?IranEdgeOrder $renew = null): array
    {
        if ($renew) {
            $renew = IranEdgeOrder::where('customer_id', $owner->id)->findOrFail($renew->id);
        }
        $quote = $this->offer($owner, $sku, $input, $renew, false);
        $this->gateway->preflight($owner, $sku, $quote['input'], $renew);
        if ($renew) {
            self::check($this->gateway->receipt($renew) === $quote['resource_id']);
        }
        return $quote;
    }

    public function checkout(Customer $owner, array $quote, string $token): IranEdgeOrder
    {
        self::check((bool) preg_match('/\A[a-f0-9]{32}\z/', $token)
            && ($quote['customer_id'] ?? null) === (int) $owner->id && is_array($quote['input'] ?? null)
            && is_string($quote['sku'] ?? null));
        $renew = ($quote['renew'] ?? null)
            ? IranEdgeOrder::where('customer_id', $owner->id)->findOrFail($quote['renew']) : null;
        // Never hold a database lock during a domain proof, capacity check or upstream receipt.
        self::check($quote === $this->quote($owner, $quote['sku'], $quote['input'], $renew));
        return DB::transaction(function () use ($owner, $quote, $token, $renew) {
            $customer = Customer::whereKey($owner->id)->lockForUpdate()->firstOrFail();
            $order = $renew ? IranEdgeOrder::whereKey($renew->id)->lockForUpdate()->firstOrFail() : null;
            self::check($quote === $this->offer($customer, $quote['sku'], $quote['input'], $order, true));
            if (! $order) {
                $order = IranEdgeOrder::create([
                    'customer_id' => $customer->id, 'sku' => $quote['sku'], 'input' => $quote['input'],
                    'target_key' => $quote['target_key'], 'request_id' => $token, 'state' => 'queued',
                    'unit_irt' => $quote['unit_irt'], 'tax_pct' => $quote['tax_pct'],
                    'egress_bytes_limit' => $quote['egress_bytes'],
                ]);
            } else {
                $order->fill(['unit_irt' => $quote['unit_irt'], 'tax_pct' => $quote['tax_pct']]);
                // Every quota increment has a corresponding successful payment. Never reset usage
                // early or silently grant a second allowance when the invoice is reconciled again.
                $order->egress_bytes_limit += $quote['egress_bytes'];
            }
            self::check($order->total() === $quote['total']);
            $entry = $this->wallet->debit($customer->id, 'IRT', $order->total(), 'cloud_edge', $order,
                ($renew ? 'تمدید' : 'پیش‌پرداخت').' ۳۰ روزهٔ '.$order->title().' · سفارش '.$order->id);
            $order->payment_entry_id = $entry->id;
            if ($renew) {
                $this->invoice($order);
            }
            $order->save();
            return $order;
        });
    }

    private function invoice(IranEdgeOrder $order): void
    {
        $ledger = app(BusinessLedger::class);
        self::check($ledger->ready());
        $title = $order->title().' · ۳۰ روز · سفارش '.$order->id;
        $total = $order->total();
        $tax = $total - $order->unit_irt;
        $invoice = Invoice::create([
            'customer_id' => $order->customer_id, 'kind' => 'service', 'currency_code' => 'IRT',
            'subtotal' => $order->unit_irt, 'tax' => $tax, 'total' => $total, 'paid' => $total,
            'status' => 'paid', 'issued_at' => now(), 'paid_at' => now(), 'note' => $title,
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id, 'title' => $title, 'quantity' => 1,
            'unit_price' => $order->unit_irt, 'line_total' => $order->unit_irt,
            'tax_rate_bp' => 100 * $order->tax_pct, 'tax_amount' => $tax,
            'description' => 'پرداخت از اعتبار · '.$order->payment_entry_id,
        ]);
        $ledger->recordCreditSale($invoice);
        $order->invoice_id = $invoice->id;
        $order->state = 'active';
        $order->paid_until = ($order->paid_until ?? now())->copy()->addHours(720);
        $order->alerted_at = null;
    }

    private static function paidClaim(IranEdgeOrder $order): bool
    {
        return ! $order->refund_entry_id && ! $order->invoice_id && $order->unit_irt > 0
            && CreditEntry::whereKey($order->payment_entry_id)->where('customer_id', $order->customer_id)
                ->where('source_type', IranEdgeOrder::class)->where('source_id', $order->id)
                ->where('reason', 'cloud_edge')->where('currency_code', 'IRT')
                ->where('amount', -$order->total())->exists();
    }

    private function transition(IranEdgeOrder $expected, string $action, ?string $id = null): ?IranEdgeOrder
    {
        return DB::transaction(function () use ($expected, $action, $id) {
            $owner = Customer::whereKey($expected->customer_id)->lockForUpdate()->firstOrFail();
            $order = IranEdgeOrder::whereKey($expected->id)->lockForUpdate()->firstOrFail();
            $fields = ['customer_id', 'state', 'request_id', 'target_key', 'input', 'sku', 'resource_id', 'payment_entry_id'];
            if ($order->only($fields) !== $expected->only($fields)
                || ! in_array($order->state, IranEdgeOrder::PENDING, true)) {
                return null;
            }
            self::check(self::paidClaim($order));
            if ($action === 'refund') {
                self::check($order->created_at->lte(now()->subHour()));
                $refund = $this->wallet->credit($owner->id, 'IRT', $order->total(), 'refund', $order,
                    'بازگشت پیش‌پرداخت بابت تأیید نشدن تحویل · سفارش '.$order->id);
                $order->refund_entry_id = $refund->id;
                if ($order->state === 'queued') {
                    $order->target_key = null;
                    $order->state = 'cancelled';
                } else {
                    $order->state = 'refunded_review';
                    $order->alerted_at = now();
                }
            } else {
                self::check($order->created_at->gt(now()->subHour()) && $owner->locale === 'fa'
                    && $owner->isActive() && ! IranSalesGate::blocksIranFor($owner)
                    && self::target($owner->id, $order->sku, self::input($order->sku, $order->input)) === $order->target_key);
                if ($action === 'claim') {
                    self::check($order->state === 'queued' && ! $order->resource_id
                        && ! self::hold($owner, true) && ! app(CloudFraudGuard::class)->check($owner)['hold']
                        && ! CloudPlan::providerIsDisabled('arvan') && app(BusinessLedger::class)->ready()
                        && $this->gateway->ready($order->sku) && self::unit($order->sku) === $order->unit_irt
                        && $order->egress_bytes_limit === self::egress($order->sku));
                    $order->state = 'creating';
                } else {
                    self::check($order->state === 'creating' && is_string($id)
                        && (bool) preg_match('/\A[!-~]{1,255}\z/', $id)
                        && ($order->resource_id === null || $order->resource_id === $id));
                    $order->resource_id = $id;
                    if ($action === 'deliver') {
                        $this->invoice($order);
                    } else {
                        self::check($action === 'bind');
                    }
                }
            }
            $order->save();
            return $order;
        });
    }

    public function reconcile(IranEdgeOrder $order): void
    {
        $lock = Cache::lock('iran-edge:claim:'.$order->getKey(), 300);
        if (! $lock->get()) {
            return;
        }
        try {
            // Always start from the durable claim. An unconfirmed write is never repeated.
            $row = IranEdgeOrder::whereKey($order->id)->whereIn('state', IranEdgeOrder::PENDING)->first();
            if (! $row) {
                return;
            }
            if ($row->created_at->lte(now()->subHour())) {
                if ($this->transition($row, 'refund')?->state === 'refunded_review') {
                    Log::error('Cloud delivery unconfirmed after refund. Verify upstream resource.', ['order' => $row->id]);
                }
                return;
            }
            // Never provision a retired SKU. The refund path above stays available.
            if ($row->sku !== 'objects') {
                return;
            }
            self::check(self::paidClaim($row));
            if ($row->state === 'queued') {
                $owner = Customer::findOrFail($row->customer_id);
                self::check($owner->isActive() && $owner->locale === 'fa' && ! IranSalesGate::blocksIranFor($owner));
                $this->gateway->preflight($owner, $row->sku, $row->input, null);
                $row = $this->transition($row, 'claim');
                if (! $row) {
                    return;
                }
                $id = $this->gateway->create(clone $row);
                if ($id !== null) {
                    $row = $this->transition($row, 'bind', $id);
                    if (! $row) {
                        return;
                    }
                }
            }
            $receipt = $this->gateway->receipt(clone $row);
            if ($receipt !== null && ($row->resource_id === null || $row->resource_id === $receipt)) {
                $this->transition($row, 'deliver', $receipt);
            }
        } finally {
            $lock->release();
        }
    }

    /** Access stops at the paid boundary. No automatic charge, destructive delete or DNS change. */
    public function expire(IranEdgeOrder $order): void
    {
        $due = IranEdgeOrder::whereKey($order->id)->where('state', 'active')->where('paid_until', '<=', now())
            ->whereNotNull('invoice_id')->whereNotNull('resource_id')->whereNull('refund_entry_id')
            ->update(['state' => 'expiring', 'checked_at' => now()]);
        if (! $due) {
            return;
        }
        $held = false;
        try {
            $held = $this->gateway->expire($order->fresh());
        } finally {
            IranEdgeOrder::whereKey($order->id)->where('state', 'expiring')->update([
                'state' => $held ? 'expired' : 'expired_review', 'alerted_at' => $held ? null : now(),
            ]);
            if (! $held) {
                Log::error('Cloud expiry requires operator review.', ['order' => $order->id]);
            }
        }
    }
}
