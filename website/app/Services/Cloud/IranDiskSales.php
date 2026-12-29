<?php

namespace App\Services\Cloud;

use App\Http\Controllers\Account\CloudStoreController;
use App\Models\CloudInstance;
use App\Models\CloudPlan;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\IranDiskOrder;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Customer\IranSalesGate;
use App\Services\Customer\PersianCloudSales;
use App\Services\Finance\ArvanTrafficCreditGuard;
use App\Services\Finance\BusinessLedger;
use App\Services\Finance\Wallet;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/** Independent prepaid storage. The underlying server's renewal price and cycle never change. */
class IranDiskSales
{
    public const HEARTBEAT = 'cloud:iran-disk:worker';
    public const SIZES = [25, 50, 100];

    public function __construct(private IranDiskApi $api, private Wallet $wallet) {}

    public static function unit(string $kind): int
    {
        if (! in_array($kind, ['ssd', 'snapshot'], true)) {
            return 0;
        }
        $rate = config('iran_disk.'.$kind.'_irt', 0);
        return in_array((string) $rate, ['18000', '18900'], true) ? (int) $rate : 0;
    }

    private function check(bool $valid): void
    {
        if (! $valid) {
            throw new RuntimeException('Storage add-on unavailable.');
        }
    }

    public static function installed(): bool
    {
        return Schema::hasTable('iran_disk_orders');
    }

    public static function accepting(): bool
    {
        return (self::unit('ssd') || self::unit('snapshot')) && Cache::has(self::HEARTBEAT)
            && self::installed() && Schema::hasTable('cloud_provider_operations')
            && app(BusinessLedger::class)->ready() && ! CloudPlan::providerIsDisabled('arvan');
    }

    /** Only the customer, never a support session, may approve a wallet debit. */
    public static function customerCanPay(Customer $owner): bool
    {
        return ! session()->has('impersonator_id') && (int) auth('customer')->id() === (int) $owner->id
            && $owner->isActive() && PersianCloudSales::canBuy($owner);
    }

    /** Match PurchaseReview's live decision for new orders. Existing renewals remain separate. */
    public static function newOrdersAllowed(Customer $owner, bool $lock = false): bool
    {
        $review = Setting::query()->whereKey('purchase_review_ticket_'.$owner->getKey());
        return blank(($lock ? $review->sharedLock() : $review)->value('value'));
    }

    private function target(Customer $owner, Service $service, CloudInstance $vm): void
    {
        $this->check($owner->isActive() && $owner->locale === 'fa'
            && (int) $service->customer_id === (int) $owner->id && (int) $vm->service_id === (int) $service->id
            && $service->isCloud() && $service->status === 'active' && $service->provision_status === 'done'
            && ! $service->hasUnverifiedBillingTerms() && ! $service->isInternalInfrastructure()
            && ! $service->hourlyBillingHeld() && ! $service->pendingManualAction()
            && $service->currency_code === 'IRT' && $vm->provider === 'arvan'
            && ! ManagedN8nCatalog::handles($service) && ! ManagedCommunityCatalog::handles($service)
            && ! ArvanTrafficCreditGuard::active($service) && ! ArvanReinstall::busy($vm)
            && ! ArvanReinstall::inRescue($vm) && $vm->isDelivered() && str_starts_with((string) $vm->location_code, 'ir-'));
        [$region] = IranDiskApi::split((string) $vm->provider_ref);
        $plan = $service->cloudPlan;
        $this->check($plan && $plan->provider === 'arvan' && $plan->provider_location === $region
            && $plan->location_code === $vm->location_code && ! $plan->admin_disabled
            && CloudInstance::where('provider', 'arvan')->where('provider_ref', $vm->provider_ref)->count() === 1);
    }

    private function offer(Customer $owner, Service $service, CloudInstance $vm, string $kind, int $size, bool $locked = false): array
    {
        $this->check(self::customerCanPay($owner) && self::accepting()
            && ! app(CloudFraudGuard::class)->check($owner)['hold']);
        $this->target($owner, $service, $vm);
        $price = self::unit($kind);
        $tax = CloudStoreController::taxPercent();
        $this->check($price > 0 && $tax >= 0 && $tax <= 100);
        $existing = IranDiskOrder::where('service_id', $service->id)->where('kind', $kind)
            ->whereNotIn('state', ['closed', 'cancelled'])->first();
        if ($existing) {
            $this->check($existing->state === 'active' && $existing->paid_until?->isFuture()
                && $existing->paid_until->lte(now()->addDays(7))
                && filled($existing->resource_id) && $existing->invoice_id && ! $existing->refund_entry_id
                && (int) $existing->customer_id === (int) $owner->id
                && (int) $existing->instance_id === (int) $vm->id && $existing->server_ref === $vm->provider_ref);
            $size = $existing->size_gb;
        } else {
            $this->check(self::newOrdersAllowed($owner, $locked));
            if ($kind === 'snapshot') {
                $size = (int) data_get($vm->specs, 'disk_gb');
            }
        }
        $this->check($kind === 'ssd' ? in_array($size, self::SIZES, true) : $size > 0 && $size <= 1024);
        return [
            'service_id' => (int) $service->id, 'customer_id' => (int) $owner->id,
            'instance_id' => (int) $vm->id, 'server_ref' => $vm->provider_ref,
            'kind' => $kind, 'size_gb' => $size, 'unit_irt' => $price, 'tax_pct' => $tax,
            'renew' => $existing?->id, 'until' => $existing?->paid_until?->getTimestamp(),
            'resource_id' => $existing?->resource_id,
        ];
    }

    public function quote(Customer $owner, Service $service, string $kind, int $size): array
    {
        $vm = $service->cloudInstance()->sole();
        $quote = $this->offer($owner, $service, $vm, $kind, $size);
        if ($quote['renew']) {
            $this->api->verifyServer($vm);
            $receipt = $this->api->receipt(IranDiskOrder::findOrFail($quote['renew']));
            $this->check(($receipt['action'] ?? '') === 'delivered' && ($receipt['id'] ?? null) === $quote['resource_id']);
        } else {
            $this->api->capacity($vm, $kind, $quote['size_gb']);
        }
        return $quote;
    }

    public function checkout(Customer $owner, Service $service, array $quote, string $token): IranDiskOrder
    {
        // Check the external identity and quota outside any SQL locks.
        $this->check($quote === $this->quote($owner, $service, $quote['kind'], $quote['size_gb']));
        return DB::transaction(function () use ($owner, $service, $quote, $token) {
            $customer = Customer::whereKey($owner->id)->lockForUpdate()->firstOrFail();
            $current = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            $vm = $current->cloudInstance()->lockForUpdate()->sole();
            $this->check($quote === $this->offer($customer, $current, $vm, $quote['kind'], $quote['size_gb'], true));
            if ($quote['renew']) {
                $order = IranDiskOrder::whereKey($quote['renew'])->lockForUpdate()->firstOrFail();
                $this->check($order->state === 'active' && $order->paid_until?->isFuture()
                    && $order->paid_until->getTimestamp() === $quote['until']
                    && $order->resource_id === $quote['resource_id'] && ! $order->refund_entry_id);
                $order->fill(['unit_irt' => $quote['unit_irt'], 'tax_pct' => $quote['tax_pct']]);
            } else {
                unset($quote['renew'], $quote['until']);
                $order = IranDiskOrder::create($quote + ['state' => 'queued', 'request_id' => $token]);
            }
            $debit = $this->wallet->debit($customer->id, 'IRT', $order->total(), 'cloud_disk', $order,
                'پیش‌پرداخت ۳۰ روز '.$order->title().' · سرویس '.$current->id);
            $order->payment_entry_id = $debit->id;
            if ($order->state === 'active') {
                $this->issueInvoice($order);
            }
            $order->save();
            return $order;
        });
    }

    private function issueInvoice(IranDiskOrder $order): void
    {
        $title = $order->title().' · ۳۰ روز · سرویس '.$order->service_id;
        $net = $order->size_gb * $order->unit_irt;
        $total = $order->total();
        // Like other standalone credit purchases, do not advance or settle the parent VPS.
        $invoice = Invoice::create([
            'customer_id' => $order->customer_id, 'kind' => 'service', 'currency_code' => 'IRT',
            'subtotal' => $net, 'tax' => $total - $net, 'total' => $total, 'paid' => $total,
            'status' => 'paid', 'issued_at' => now(), 'paid_at' => now(), 'note' => $title,
        ]);
        InvoiceItem::create([
            'invoice_id' => $invoice->id, 'title' => $title, 'quantity' => $order->size_gb,
            'unit_price' => $order->unit_irt, 'line_total' => $net, 'tax_rate_bp' => 100 * $order->tax_pct,
            'tax_amount' => $total - $net, 'description' => 'پرداخت از اعتبار · '.$order->payment_entry_id,
        ]);
        $ledger = app(BusinessLedger::class);
        $this->check($ledger->ready());
        $ledger->recordCreditSale($invoice);
        $order->invoice_id = $invoice->id;
        $order->paid_until = ($order->paid_until ?? now())->copy()->addHours(720);
        $order->state = 'active';
        $order->alerted_at = null;
    }

    /** Serialize each state transition before making any upstream write. */
    private function claim(IranDiskOrder $row, string $action, ?string $resource = null): ?IranDiskOrder
    {
        return DB::transaction(function () use ($row, $action, $resource) {
            $owner = Customer::whereKey($row->customer_id)->lockForUpdate()->firstOrFail();
            $service = Service::whereKey($row->service_id)->lockForUpdate()->first();
            $vm = CloudInstance::whereKey($row->instance_id)->lockForUpdate()->first();
            $order = IranDiskOrder::whereKey($row->id)->lockForUpdate()->firstOrFail();
            if ($row->state !== $order->state || $row->resource_id !== $order->resource_id
                || $order->refund_entry_id || $order->invoice_id) {
                return null;
            }
            $this->check(CreditEntry::whereKey($order->payment_entry_id)
                ->where('customer_id', $owner->id)->where('source_type', IranDiskOrder::class)
                ->where('source_id', $order->id)->where('reason', 'cloud_disk')
                ->where('currency_code', 'IRT')->where('amount', -$order->total())->exists());
            if ($action === 'refund') {
                $refund = $this->wallet->credit($owner->id, 'IRT', $order->total(), 'refund', $order,
                    'بازگشت پیش‌پرداخت به‌دلیل تأیید نشدن تحویل · '.$order->title());
                $order->refund_entry_id = $refund->id;
                // With no definite upstream result, keep the slot blocked for operator reconciliation.
                $order->state = $row->state === 'queued' ? 'cancelled' : 'refunded_review';
            } else {
                $this->check($vm && $service && $vm->provider_ref === $order->server_ref
                    && $order->created_at->gt(now()->subHour()));
                $this->target($owner, $service, $vm);
                if ($action === 'delivered') {
                    $this->check(filled($resource));
                    if ($order->kind === 'ssd') {
                        // Only a previous, committed attach claim for this exact POST id can settle.
                        $this->check($order->state === 'attaching' && $order->resource_id === $resource);
                    } else {
                        $this->check($order->kind === 'snapshot' && $order->state === 'creating'
                            && ($order->resource_id === null || $order->resource_id === $resource));
                        $order->resource_id = $resource;
                    }
                    $this->issueInvoice($order);
                } else {
                    $this->check(self::unit($order->kind) === $order->unit_irt && app(BusinessLedger::class)->ready()
                        && ! CloudPlan::providerIsDisabled('arvan')
                        && ! IranSalesGate::blocksIranFor($owner) && ! app(CloudFraudGuard::class)->check($owner)['hold']);
                    $this->check(($action === 'create' && $order->state === 'queued' && $order->resource_id === null)
                        || ($action === 'attach' && $order->kind === 'ssd' && $order->state === 'creating'
                            && filled($resource) && $order->resource_id === $resource));
                    $order->state = $action === 'create' ? 'creating' : 'attaching';
                }
            }
            $order->save();
            return $order;
        });
    }

    public function reconcile(IranDiskOrder $row): void
    {
        if (! in_array($row->state, ['queued', ...IranDiskOrder::PENDING], true)) {
            return;
        }
        $lock = Cache::lock('cloud-power:'.$row->service_id, 300);
        if (! $lock->get()) {
            return;
        }
        try {
            // Ignore stale queued objects and any resource id supplied only in memory.
            $row = IranDiskOrder::whereKey($row->id)->where('service_id', $row->service_id)
                ->whereIn('state', ['queued', ...IranDiskOrder::PENDING])->first();
            if (! $row) {
                return;
            }
            if ($row->created_at->lte(now()->subHour())) {
                if ($this->claim($row, 'refund')) {
                    Log::error('Storage prepayment returned. Check provider inventory before releasing slot.', ['order' => $row->id]);
                }
                return;
            }
            $this->dispatch($row);
        } finally {
            $lock->release();
        }
    }

    private function dispatch(IranDiskOrder $row): void
    {
        $vm = CloudInstance::findOrFail($row->instance_id);
        $this->check($vm->provider === 'arvan' && $vm->provider_ref === $row->server_ref);
        if ($row->state === 'queued') {
            $this->api->capacity($vm, $row->kind, $row->size_gb);
            $order = $this->claim($row, 'create');
            if (! $order) {
                return;
            }
            $id = $this->api->create($order);
            if (filled($id)) {
                $saved = IranDiskOrder::whereKey($order->id)->where('state', 'creating')->whereNull('resource_id')
                    ->whereNull('refund_entry_id')->whereNull('invoice_id')->update(['resource_id' => $id]);
                $this->check($saved === 1);
            }
            $row = $order->refresh();
        }
        if ($row->kind === 'ssd' && blank($row->resource_id)) {
            // An ambiguous POST is never retried. A matching inventory name is not proof of ownership.
            return;
        }
        $receipt = $this->api->receipt($row);
        if (! $receipt) {
            return;
        }
        if ($row->kind === 'ssd') {
            $expected = match ($row->state) {
                'creating' => 'attach',
                'attaching' => 'delivered',
                default => null,
            };
            if (! $expected || ($receipt['action'] ?? null) !== $expected || ($receipt['id'] ?? null) !== $row->resource_id) {
                return;
            }
        }
        $this->api->verifyServer($vm);
        $claim = $this->claim($row, $receipt['action'], $receipt['id']);
        if ($claim && $receipt['action'] === 'attach') {
            $this->api->attach($claim);
        }
    }
}
