<?php

namespace App\Services\Cloud;

use App\Models\ActivityLog;
use App\Models\CloudInstance;
use App\Models\CloudPlan;
use App\Models\CloudProviderOperation;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\Setting;
use App\Services\ExchangeRate;
use App\Support\ErrorTracker;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A paid retail invoice is not evidence that the prepaid supplier renewed. */
class VpsTcRenewal
{
    public function applies(Service $service): bool
    {
        return ! ManagedN8nCatalog::handles($service) && $service->isCloud() && $service->activated_at !== null
            && CloudInstance::query()->where('service_id', $service->id)->where('provider', 'vpstc')->exists();
    }

    public function pending(Service $service): bool
    {
        return filled(data_get($service->provision_meta, 'vpstc_renewal.invoice_id'));
    }

    /** Maintain a prepaid retail n8n term through monthly, receipt-verified supplier renewals. */
    public function retainManagedN8n(Service $service): bool
    {
        if (! ManagedN8nCatalog::handles($service) || $service->isHourly() || $service->status !== 'active'
            || ! $service->next_due_at || $service->next_due_at->isPast()) { return false; }
        $instance = CloudInstance::where('service_id', $service->id)->where('provider', 'vpstc')->first();
        $anchor = $this->date(data_get($instance?->meta, 'vpstc_supplier_due_at'));
        if (! $instance || blank($instance->provider_ref) || ! $anchor
            || $anchor->gt(now()->addDays(2)->startOfDay())
            || ! $service->next_due_at->gt($anchor)) { return false; }
        $invoice = Invoice::where('service_id', $service->id)->where('customer_id', $service->customer_id)
            ->where('status', 'paid')->where('kind', 'service')->orderByDesc('id')->get()
            ->first(fn ($bill) => $bill->due() === 0 && $this->managedFunding($bill, $service));
        if (! $invoice) { return false; }
        $key = hash('sha256', 'vpstc:n8n-retain:'.$service->id.':'.$anchor->toDateString());
        try {
            return (bool) Cache::lock('vpstc-resource-'.hash('sha256', (string) $instance->provider_ref), 120)
                ->get(function () use ($service, $instance, $anchor, $invoice, $key) {
                    $op = CloudProviderOperation::firstOrCreate(['operation_key' => $key], [
                        'provider' => 'vpstc', 'action' => 'renew', 'resource_ref' => $instance->provider_ref,
                        'state' => 'prepared', 'payload' => ['managed_n8n_prepaid' => true,
                            'local_service_id' => $service->id, 'local_invoice_id' => $invoice->id,
                            // The retail term is already paid; never extend it again here.
                            'before_local_due' => $service->next_due_at->toDateString(),
                            'target_local_due' => $service->next_due_at->toDateString(),
                            'supplier_due_anchor' => $anchor->toDateString(), 'account' => $this->account()],
                    ]);
                    if ($op->state === 'done') { return true; }
                    return $this->run($op->fresh(), $invoice->fresh());
                });
        } catch (\Throwable) {
            ErrorTracker::noteOnce('billing', 'n8n Turkish prepaid retention needs reconciliation.', 3600,
                ['service' => $service->id]);
            return false;
        }
    }

    private function managedFunding(Invoice $invoice, Service $service): bool
    {
        if (! ManagedN8nCatalog::handles($service) || $invoice->kind !== 'service'
            || (int) $invoice->service_id !== (int) $service->id
            || (int) $invoice->customer_id !== (int) $service->customer_id
            || $invoice->status !== 'paid' || $invoice->due() !== 0) { return false; }
        $item = $invoice->items()->where('quantity', 1)->first();
        return $item && in_array(data_get($item->marketing_context, 'operation'), ['purchase', 'renewal'], true)
            && Service::monthsIn((string) data_get($item->marketing_context, 'billing_cycle')) > 0;
    }

    /** Called inside the payment transaction; never calls the supplier. */
    public function queue(Service $service, Invoice $invoice): void
    {
        if (! $this->applies($service) || $invoice->status !== 'paid' || $invoice->due() !== 0
            || (int) $invoice->service_id !== (int) $service->id || $service->isDead()
            || ! $this->retailInvoice($invoice)) {
            return;
        }
        $instance = CloudInstance::query()->where('service_id', $service->id)->where('provider', 'vpstc')->firstOrFail();
        $key = $this->key((int) $invoice->id);
        $operation = CloudProviderOperation::firstOrCreate(['operation_key' => $key], [
            'provider' => 'vpstc', 'action' => 'renew', 'resource_ref' => $instance->provider_ref,
            'state' => 'prepared', 'payload' => [
                'local_service_id' => $service->id, 'local_invoice_id' => $invoice->id,
                'before_local_due' => $service->next_due_at?->toDateString(),
                'target_local_due' => $service->next_due_at ? $service->nextDueFrom($service->next_due_at)?->toDateString() : null,
                'supplier_due_anchor' => data_get($instance->meta, 'vpstc_supplier_due_at'),
                'account' => $this->account(),
            ],
        ]);
        if ($operation->state === 'done') {
            return;
        }
        $meta = (array) $service->provision_meta;
        if (filled(data_get($meta, 'vpstc_renewal.invoice_id'))
            && (int) data_get($meta, 'vpstc_renewal.invoice_id') !== (int) $invoice->id) {
            $operation->forceFill(['state' => 'blocked'])->save();
            $this->problem($operation, 'another_paid_period_needs_review');
            return;
        }
        $meta['vpstc_renewal'] = ['invoice_id' => $invoice->id, 'queued_at' => now()->toIso8601String()];
        $service->forceFill(['provision_meta' => $meta])->save();
    }

    /** Network work only after payment commit. Retry submits each mutation at most once. */
    public function process(Invoice $invoice): bool
    {
        $operation = Schema::hasTable('cloud_provider_operations')
            ? CloudProviderOperation::where('operation_key', $this->key((int) $invoice->id))->first()
            : null;
        if ($operation === null) {
            return false;
        }
        if ($operation->state === 'done') {
            return true;
        }
        try {
            return (bool) Cache::lock('vpstc-resource-'.hash('sha256', (string) $operation->resource_ref), 120)->get(function () use ($operation, $invoice) {
                return $this->run($operation->fresh(), $invoice->fresh());
            });
        } catch (\Throwable) {
            $this->problem($operation, 'renewal_check_failed');
            return false;
        }
    }

    private function run(CloudProviderOperation $op, Invoice $invoice): bool
    {
        $payload = (array) $op->payload;
        $service = Service::find($payload['local_service_id'] ?? null);
        $prepaid = ($payload['managed_n8n_prepaid'] ?? false) === true;
        $instance = $service ? CloudInstance::where('service_id', $service->id)->where('provider', 'vpstc')->first() : null;
        if (! $service || ! $instance || $service->isDead() || (string) $instance->provider_ref !== (string) $op->resource_ref
            || (int) $invoice->service_id !== (int) $service->id || $invoice->status !== 'paid' || $invoice->due() !== 0
            || ($prepaid ? (! $service || ! $this->managedFunding($invoice, $service)
                || ! $service->next_due_at || ! $service->next_due_at->isFuture()) : ! $this->retailInvoice($invoice))
            || (string) ($payload['account'] ?? '') !== $this->account()
            || CloudProviderOperation::where('provider', 'vpstc')->where('action', 'cancel')->where('resource_ref', $op->resource_ref)->exists()) {
            return $this->problem($op, 'renewal_context_changed');
        }
        if ($service->isHourly() || (! $prepaid && Service::monthsIn((string) $service->cycle) !== 1)
            || empty($payload['before_local_due']) || empty($payload['target_local_due'])) {
            return $this->problem($op, 'monthly_renewal_required');
        }
        $api = app(VpsTcApi::class);
        $sid = (string) $op->resource_ref;
        if ($op->state === 'prepared') {
            if (! $prepaid && $service->next_due_at?->toDateString() !== $payload['before_local_due']) {
                return $this->problem($op, 'local_period_changed');
            }
            $read = $api->service($sid);
            $remote = $read['data']['service'] ?? [];
            $plan = CloudPlan::find($service->cloud_plan_id);
            $quote = $plan && $plan->provider === 'vpstc' ? app(VpsTcCatalog::class)->quote((string) $plan->provider_ref) : null;
            $nativeDue = $this->date($remote['next_due'] ?? null);
            $anchor = $this->date($payload['supplier_due_anchor'] ?? null);
            if (! $quote || ($quote['renewal_mode'] ?? null) !== 'manual_invoice_deduplicated') {
                return $this->problem($op, 'supplier_renewal_contract_not_verified');
            }
            if (! $anchor || ($nativeDue && ! $nativeDue->equalTo($anchor))) {
                return $this->problem($op, $anchor ? 'supplier_period_changed' : 'supplier_period_anchor_missing');
            }
            if (! ($read['ok'] ?? false) || ! $quote || ! $nativeDue
                || (string) ($remote['id'] ?? '') !== $sid || strtolower((string) ($remote['billingcycle'] ?? '')) !== 'monthly'
                || ! in_array(strtolower((string) ($remote['status'] ?? '')), ['active', 'suspended'], true)
                || ! $this->amountAtMost($remote['total'] ?? null, $quote['monthly_amount'] ?? null)
                || ! app(CloudPricingSnapshot::class)->current('vpstc') || ! $this->coversCost($invoice, $quote, $prepaid)) {
                return $this->problem($op, 'renewal_quote_not_verified');
            }
            // No overlapping renewal can reserve another period for this parent.
            if (CloudProviderOperation::where('provider', 'vpstc')->where('action', 'renew')->where('resource_ref', $sid)
                ->where('id', '<>', $op->id)->whereNotIn('state', ['done', 'rejected', 'blocked'])->exists()) {
                return $this->problem($op, 'another_renewal_pending');
            }
            $ceiling = $quote['renewal_total_amount'] ?? BigDecimal::of((string) $quote['monthly_amount'])
                ->multipliedBy(BigDecimal::of((string) Setting::get('vpstc_supplier_tax_pct'))->plus(100))
                ->dividedBy(100, 6, RoundingMode::Ceiling)->__toString();
            $balance = $api->balance();
            $account = $balance['data']['details'] ?? [];
            $currency = (new VpsTcMoneyContract($api))->resolveCurrency($balance);
            if (! ($balance['ok'] ?? false) || $currency === null || $currency !== ($quote['currency'] ?? null)
                || ! $this->amountAtMost($ceiling, $account['acc_credit'] ?? null)) {
                return $this->problem($op, 'supplier_credit_required');
            }
            // A manual renewal contract does not prove that the supplier has
            // not already generated an unpaid invoice for this parent.
            if (($issue = $this->existingInvoiceIssue($api, $sid)) !== null) {
                return $this->problem($op, $issue);
            }
            if (($payload['account'] ?? '') !== $this->account()
                || CloudProviderOperation::where('provider', 'vpstc')->where('action', 'cancel')->where('resource_ref', $sid)->exists()
                || ! app(CloudPricingSnapshot::class)->current('vpstc')) {
                return $this->problem($op, 'renewal_context_changed');
            }
            $payload += [
                'before_supplier_due' => $nativeDue->toDateString(),
                'target_supplier_due' => $nativeDue->copy()->addMonthNoOverflow()->toDateString(),
                'currency' => $quote['currency'], 'native_ceiling' => $ceiling,
                'renewal_mode' => 'manual_invoice_deduplicated',
            ];
            // Commit the reservation before the financial request; a lost response never replays it.
            $claimed = DB::transaction(fn () => $this->fundedNow($op, $invoice, $payload)
                && CloudProviderOperation::whereKey($op->id)->where('state', 'prepared')->update([
                    'state' => 'submitting', 'updated_at' => now(),
                ]) === 1);
            if (! $claimed) {
                return false;
            }
            $op->refresh()->forceFill(['payload' => $payload])->save();
            $result = $api->renewService($sid);
            $iid = (string) ($result['data']['invoice_id'] ?? '');
            if (! ($result['ok'] ?? false) || ! preg_match('/\A[1-9][0-9]{0,17}\z/D', $iid)) {
                $op->forceFill(['state' => ($result['code'] ?? '') === 'mutation_rejected' ? 'rejected' : 'unknown'])->save();
                return $this->problem($op, 'supplier_renewal_needs_reconciliation');
            }
            $op->forceFill(['task_ref' => $iid, 'state' => 'accepted'])->save();
        }
        if (! filled($op->task_ref)) {
            // No receipt means no safe invoice match. Keep the paid retail period pending for review.
            return $this->problem($op, 'supplier_renewal_needs_reconciliation');
        }
        $payload = (array) $op->payload;
        if (($payload['renewal_mode'] ?? null) !== 'manual_invoice_deduplicated') {
            return $this->problem($op, 'supplier_renewal_contract_not_verified');
        }
        $read = $api->invoice((string) $op->task_ref);
        $bill = $read['data']['invoice'] ?? [];
        if (! ($read['ok'] ?? false) || ! $this->linkedInvoice($bill, $op, $payload)) {
            return $this->problem($op, 'supplier_invoice_not_verified');
        }
        if (strtolower((string) ($bill['status'] ?? '')) !== 'paid') {
            $amounts = VpsTcInvoiceAmounts::inspect($bill);
            $due = VpsTcInvoiceAmounts::decimal($amounts['due'] ?? null);
            if ($op->state !== 'accepted' || strtolower((string) ($bill['status'] ?? '')) !== 'unpaid'
                || $due === null || ! $due->isPositive()) {
                return $this->problem($op, 'supplier_payment_pending');
            }
            $balance = $api->balance();
            $details = $balance['data']['details'] ?? [];
            $credit = VpsTcInvoiceAmounts::decimal($details['acc_credit'] ?? null);
            $currency = (new VpsTcMoneyContract($api))->resolveCurrency($balance);
            if (! ($balance['ok'] ?? false) || $currency === null || $currency !== ($payload['currency'] ?? null)
                || $credit === null || $credit->compareTo($due) < 0) {
                return $this->problem($op, 'supplier_credit_required');
            }
            // The supplier may have independently advanced the term since reservation.
            $check = $api->serviceBilling($sid);
            $parent = $check['data']['service'] ?? [];
            if (! ($check['ok'] ?? false) || (string) ($parent['id'] ?? '') !== $sid
                || ! in_array(strtolower((string) ($parent['status'] ?? '')), ['active', 'suspended'], true)
                || ($parent['next_due'] ?? '') !== ($payload['supplier_due_anchor'] ?? null)) {
                return $this->problem($op, 'supplier_period_changed');
            }
            $claimed = DB::transaction(fn () => $this->fundedNow($op, $invoice, $payload)
                && CloudProviderOperation::whereKey($op->id)->where('state', 'accepted')->update([
                    'state' => 'credit_submitting', 'updated_at' => now(),
                ]) === 1);
            if (! $claimed) {
                return false;
            }
            $op->refresh();
            $creditPayload = (array) $op->payload;
            $creditPayload['credit_amount'] = (string) $due;
            $op->forceFill(['payload' => $creditPayload])->save();
            $api->applyInvoiceCredit((string) $op->task_ref, (string) $due);
            $op->refresh();
            // Acknowledgement never replaces the read-back of Paid and the service period.
            $read = $api->invoice((string) $op->task_ref);
            $bill = $read['data']['invoice'] ?? [];
            if (! ($read['ok'] ?? false) || ! $this->linkedInvoice($bill, $op, $payload)
                || strtolower((string) ($bill['status'] ?? '')) !== 'paid') {
                return $this->problem($op, 'supplier_payment_pending');
            }
        }
        $read = $api->service($sid);
        $remote = $read['data']['service'] ?? [];
        $due = $this->date($remote['next_due'] ?? null);
        if (! ($read['ok'] ?? false) || (string) ($remote['id'] ?? '') !== $sid || ! $due
            || ! in_array(strtolower((string) ($remote['status'] ?? '')), ['active', 'suspended'], true)
            || $due->toDateString() !== ($payload['target_supplier_due'] ?? null)) {
            return $this->problem($op, 'supplier_period_not_confirmed');
        }
        return DB::transaction(function () use ($op, $payload, $service, $invoice, $instance) {
            $lockedOp = CloudProviderOperation::whereKey($op->id)->lockForUpdate()->firstOrFail();
            $locked = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            if ($lockedOp->state === 'done') {
                return true;
            }
            if (! $this->fundedNow($lockedOp, $invoice, $payload)
                || $locked->isDead() || (($payload['managed_n8n_prepaid'] ?? false) !== true
                && $locked->next_due_at?->toDateString() !== $payload['before_local_due'])
                || (($payload['managed_n8n_prepaid'] ?? false) === true
                    && (! $locked->next_due_at || ! $locked->next_due_at->gt(\Illuminate\Support\Carbon::parse($payload['supplier_due_anchor']))))) {
                return $this->problem($lockedOp, 'local_period_changed');
            }
            $meta = (array) $locked->provision_meta;
            if ((int) data_get($meta, 'vpstc_renewal.invoice_id') === (int) $invoice->id) {
                unset($meta['vpstc_renewal']);
            }
            $meta['vpstc_last_renewal'] = ['invoice_id' => $invoice->id, 'confirmed_at' => now()->toIso8601String()];
            if (($payload['managed_n8n_prepaid'] ?? false) !== true) {
                $locked->forceFill(['next_due_at' => $payload['target_local_due'], 'reminder_stage' => null, 'provision_meta' => $meta])->save();
            }
            $lockedInstance = CloudInstance::whereKey($instance->id)->lockForUpdate()->firstOrFail();
            $instanceMeta = (array) $lockedInstance->meta;
            $instanceMeta['vpstc_supplier_due_at'] = $payload['target_supplier_due'];
            $lockedInstance->forceFill(['meta' => $instanceMeta])->save();
            $lockedOp->forceFill(['state' => 'done'])->save();
            ActivityLog::forService($locked, 'renew', 'تمدید دوره پس از تأیید صورت‌حساب و سررسید زیرساخت انجام شد.', 'system');
            return true;
        });
    }

    /** A negative invoice search is usable only if every header and open detail was checked. */
    private function existingInvoiceIssue(VpsTcApi $api, string $sid): ?string
    {
        $deadline = microtime(true) + 30;
        $read = $api->invoices();
        $data = $read['data'] ?? null;
        $headers = is_array($data) ? ($data['invoices'] ?? null) : null;
        if (! ($read['ok'] ?? false) || ! is_array($headers) || ! array_is_list($headers)
            || count($headers) > 5000 || microtime(true) > $deadline) {
            return 'supplier_invoice_inventory_not_verified';
        }
        // The published endpoint lists all invoices and declares no paging.
        // Extra/partial metadata must not turn a page into an account inventory.
        foreach ($data as $key => $value) {
            if ($key === 'invoices') { continue; }
            if (! in_array($key, ['count', 'total', 'total_count', 'total_records'], true)
                || (! is_int($value) && ! is_string($value))
                || ! preg_match('/\A(?:0|[1-9][0-9]{0,8})\z/D', (string) $value)
                || (int) $value !== count($headers)) {
                return 'supplier_invoice_inventory_not_verified';
            }
        }
        $seen = []; $open = [];
        foreach ($headers as $header) {
            $id = is_array($header) ? ($header['id'] ?? null) : null;
            $status = is_array($header) ? ($header['status'] ?? null) : null;
            if ((! is_string($id) && ! is_int($id)) || ! preg_match('/\A[1-9][0-9]{0,17}\z/D', (string) $id)
                || isset($seen[(string) $id]) || ! is_string($status)
                || ! in_array(strtolower($status), ['paid', 'cancelled', 'unpaid', 'draft', 'processing'], true)) {
                return 'supplier_invoice_inventory_not_verified';
            }
            $seen[(string) $id] = true;
            if (in_array(strtolower($status), ['paid', 'cancelled'], true)) { continue; }
            if (! in_array($header['merge_id'] ?? null, [null, '', '0', 0], true)) {
                return 'supplier_invoice_inventory_not_verified';
            }
            $open[(string) $id] = strtolower($status);
        }
        if (count($open) > 32) { return 'supplier_invoice_inventory_limit'; }
        foreach ($open as $id => $status) {
            if (microtime(true) > $deadline) { return 'supplier_invoice_inventory_limit'; }
            $read = $api->invoice((string) $id);
            $invoice = $read['data']['invoice'] ?? null;
            $items = is_array($invoice) ? ($invoice['items'] ?? null) : null;
            if (! ($read['ok'] ?? false) || ! is_array($invoice) || microtime(true) > $deadline
                || (string) ($invoice['id'] ?? '') !== (string) $id
                || ! is_string($invoice['status'] ?? null) || strtolower($invoice['status']) !== $status
                || ! is_array($items) || ! array_is_list($items) || $items === [] || count($items) > 1000) {
                return 'supplier_invoice_inventory_not_verified';
            }
            foreach ($items as $item) {
                $type = is_array($item) ? ($item['type'] ?? null) : null;
                $itemId = is_array($item) ? ($item['item_id'] ?? null) : null;
                $qty = is_array($item) ? VpsTcInvoiceAmounts::decimal($item['qty'] ?? null) : null;
                if (! is_string($type) || ! in_array(strtolower($type), ['hosting', 'other', 'domain', 'addon', 'upgrade'], true)
                    || (! is_string($itemId) && ! is_int($itemId))
                    || ! preg_match('/\A-?(?:0|[1-9][0-9]{0,17})\z/D', (string) $itemId)
                    || (strtolower($type) === 'hosting' && ! preg_match('/\A[1-9][0-9]{0,17}\z/D', (string) $itemId))
                    || $qty === null || ! $qty->isPositive()
                    || (array_key_exists('invoice_id', $item) && (string) $item['invoice_id'] !== (string) $id)) {
                    return 'supplier_invoice_inventory_not_verified';
                }
                if (strtolower($type) === 'hosting' && (string) $itemId === $sid) {
                    // Its billing period is unknown: never auto-adopt or pay it.
                    return 'supplier_existing_invoice_needs_reconciliation';
                }
            }
        }
        return null;
    }

    private function linkedInvoice(array $invoice, CloudProviderOperation $op, array $payload): bool
    {
        if ((string) ($invoice['id'] ?? '') !== (string) $op->task_ref
            || ($invoice['currency'] ?? null) !== ($payload['currency'] ?? null)
            || VpsTcInvoiceAmounts::bounded($invoice, $payload['native_ceiling'] ?? null) === null) {
            return false;
        }
        $items = $invoice['items'] ?? null;
        if (! is_array($items) || $items === [] || count($items) > 10) {
            return false;
        }
        $linked = 0;
        foreach ($items as $item) {
            $quantity = is_array($item) ? VpsTcInvoiceAmounts::decimal($item['qty'] ?? null) : null;
            if (! is_array($item) || (string) ($item['item_id'] ?? '') !== (string) $op->resource_ref
                || strtolower((string) ($item['type'] ?? '')) !== 'hosting'
                || $quantity === null || $quantity->compareTo(1) !== 0) {
                return false;
            }
            $linked++;
        }
        return $linked === 1;
    }

    private function coversCost(Invoice $invoice, array $quote, bool $prepaid = false): bool
    {
        $cost = $quote['cost_eur_cents'] ?? null;
        if (! is_int($cost) || $cost <= 0) {
            return false;
        }
        $net = max(0, (int) $invoice->subtotal - (int) $invoice->discount);
        if ($prepaid) {
            $item = $invoice->items()->where('quantity', 1)->first();
            $months = Service::monthsIn((string) data_get($item?->marketing_context, 'billing_cycle'));
            if ($months < 1) { return false; }
            $net = intdiv($net, $months);
        }
        if ($invoice->currency_code === 'EUR') {
            return $net >= $cost;
        }
        if ($invoice->currency_code !== 'IRT') {
            return false;
        }
        $rate = app(ExchangeRate::class)->toToman('EUR');
        return is_numeric($rate) && $rate > 0 && BigDecimal::of($cost)->multipliedBy((string) $rate)
            ->dividedBy(100, 0, RoundingMode::Ceiling)->compareTo($net) <= 0;
    }

    /** Unprovisioned monthly retail order. No remote call inside the payment transaction. */
    public function firstOrderBinding(Invoice $invoice, Service $service): array|false
    {
        $plan = $service->cloudPlan;
        if ($service->status !== 'pending' || $service->activated_at || $service->cycle !== 'monthly'
            || $invoice->kind !== 'service' || $invoice->service_id != $service->id
            || $service->customer_id != $invoice->customer_id || $service->currency_code !== $invoice->currency_code
            || $plan?->provider !== 'vpstc' || $plan->blockedReason() !== null
            || CloudInstance::where('service_id', $service->id)->exists()) {
            return false;
        }
        return ['provider' => 'vpstc', 'initial' => true, 'service' => $service->id, 'owner' => $service->customer_id,
            'product' => (string) $plan->provider_ref, 'location' => (string) $plan->provider_location,
            'cost' => (int) $plan->cost_eur_cents, 'setup' => (int) $plan->setup_eur_cents, 'plan' => $plan->id,
            'invoice' => $invoice->id, 'amount' => $invoice->due(), 'currency' => $invoice->currency_code,
            'status' => $invoice->status, 'account' => $this->account(), 'pricing' => app(VpsTcPricing::class)->fingerprint()];
    }

    /** Available credit is checked again by the order or renewal worker. This check is not a reservation. */
    private function funded(array $quote, string $field): bool
    {
        $api = app(VpsTcApi::class);
        $balance = $api->balance();
        $currency = (new VpsTcMoneyContract($api))->resolveCurrency($balance);
        return ($balance['ok'] ?? false) === true && $currency !== null && $currency === ($quote['currency'] ?? null)
            && $this->amountAtMost($quote[$field] ?? null, $balance['data']['details']['acc_credit'] ?? null);
    }

    /** Local facts only. Safe to repeat under a payment lock. */
    public function checkoutBinding(Invoice $invoice, Service $service, CloudInstance $instance): array|false
    {
        $ref = (string) $instance->provider_ref;
        $plan = $service->cloudPlan;
        $anchor = $this->date(data_get($instance->meta, 'vpstc_supplier_due_at'));
        if (! $this->applies($service) || ! $this->retailInvoice($invoice) || ! $anchor
            || $service->cycle !== 'monthly' || ! $service->next_due_at || $service->isDead()
            || ! in_array($service->status, ['active', 'suspended'], true)
            || $instance->service_id != $service->id || $service->id != $invoice->service_id
            || $instance->provider !== 'vpstc' || $plan?->provider !== 'vpstc'
            || $plan->location_code !== $instance->location_code
            || ! in_array($instance->status, ['running', 'off'], true)
            || $invoice->currency_code !== $service->currency_code || $invoice->customer_id != $service->customer_id
            || ! preg_match('/\A[1-9][0-9]{0,17}\z/D', $ref) || $this->pending($service)
            || CloudInstance::where('provider', 'vpstc')->where('provider_ref', $ref)->count() !== 1
            || CloudProviderOperation::where('provider', 'vpstc')->where('resource_ref', $ref)
                ->where(fn ($q) => $q->where('action', 'cancel')
                    ->orWhere(fn ($q) => $q->where('action', 'renew')->whereNotIn('state', ['done', 'rejected', 'blocked'])))
                ->exists()
            || ! app(CloudPricingSnapshot::class)->current('vpstc')) {
            return false;
        }
        return ['provider' => 'vpstc', 'instance' => $instance->id, 'ref' => $ref, 'service' => $service->id,
            'anchor' => $anchor->toDateString(), 'term' => $service->next_due_at->toDateString(),
            'product' => (string) $plan->provider_ref, 'invoice' => $invoice->id, 'owner' => $invoice->customer_id,
            'amount' => $invoice->due(), 'currency' => $invoice->currency_code, 'status' => $invoice->status,
            'account' => $this->account(), 'pricing' => app(VpsTcPricing::class)->fingerprint()];
    }

    /** Before collecting a new payment. Never renew, apply credit or advance a local term here. */
    public function checkoutReady(Invoice $invoice, array $binding): bool
    {
        if ($binding['initial'] ?? false) {
            $quote = app(VpsTcCatalog::class)->quote($binding['product']);
            return $quote && ($quote['in_stock'] ?? false) === true
                && ($quote['product_id'] ?? null) === $binding['product']
                && ($quote['location_ref'] ?? null) === $binding['location']
                && ($quote['cost_eur_cents'] ?? PHP_INT_MAX) <= $binding['cost']
                && ($quote['setup_eur_cents'] ?? PHP_INT_MAX) <= $binding['setup']
                && $this->coversCost($invoice, $quote) && $this->funded($quote, 'total_amount');
        }
        $read = app(VpsTcApi::class)->service($binding['ref']);
        $service = $read['data']['service'] ?? [];
        if (($read['ok'] ?? false) !== true || (string) ($service['id'] ?? '') !== $binding['ref']
            || ($service['next_due'] ?? null) !== $binding['anchor']
            || strtolower((string) ($service['billingcycle'] ?? '')) !== 'monthly'
            || ! in_array(strtolower((string) ($service['status'] ?? '')), ['active', 'suspended'], true)) {
            return false;
        }
        $quote = app(VpsTcCatalog::class)->quote($binding['product']);
        return $quote && (string) ($quote['product_id'] ?? '') === $binding['product']
            && ($quote['renewal_mode'] ?? null) === 'manual_invoice_deduplicated'
            && $this->amountAtMost($service['total'] ?? null, $quote['monthly_amount'] ?? null)
            && $this->coversCost($invoice, $quote) && $this->funded($quote, 'renewal_total_amount');
    }

    /** Inside the short claim transaction, never hold row locks across provider calls. */
    private function fundedNow(CloudProviderOperation $op, Invoice $original, array $payload): bool
    {
        $invoice = Invoice::whereKey($original->id)->lockForUpdate()->first();
        $service = Service::whereKey($payload['local_service_id'] ?? null)->lockForUpdate()->first();
        if (! $invoice || ! $service || $service->isDead() || $invoice->status !== 'paid' || $invoice->due() !== 0
            || (int) $invoice->service_id !== (int) $service->id || (int) $invoice->customer_id !== (int) $service->customer_id
            || (int) ($payload['local_invoice_id'] ?? 0) !== (int) $invoice->id
            || ($payload['account'] ?? '') !== $this->account()
            || CloudProviderOperation::where('provider', 'vpstc')->where('action', 'cancel')->where('resource_ref', $op->resource_ref)->exists()) {
            return false;
        }
        $vm = CloudInstance::where('service_id', $service->id)->where('provider', 'vpstc')->lockForUpdate()->first();
        if (! $vm || (string) $vm->provider_ref !== (string) $op->resource_ref
            || ! filled($payload['supplier_due_anchor'] ?? null)
            || data_get($vm->meta, 'vpstc_supplier_due_at') !== $payload['supplier_due_anchor']) { return false; }
        if (($payload['managed_n8n_prepaid'] ?? false) === true) {
            return $this->managedFunding($invoice, $service) && $service->next_due_at?->isFuture()
                && $service->next_due_at->toDateString() > $payload['supplier_due_anchor'];
        }
        return $this->retailInvoice($invoice) && $service->next_due_at?->toDateString() === $payload['before_local_due']
            && (int) data_get($service->provision_meta, 'vpstc_renewal.invoice_id') === (int) $invoice->id;
    }

    private function retailInvoice(Invoice $invoice): bool
    {
        if ($invoice->kind !== 'service' || (int) $invoice->customer_id !== (int) $invoice->service?->customer_id) {
            return false;
        }
        $items = $invoice->items()->get();
        $item = $items->count() === 1 ? $items->first() : null;
        return $item && (int) $item->quantity === 1 && (int) $item->line_total === (int) $invoice->subtotal
            && data_get($item->marketing_context, 'operation') === 'renewal'
            && data_get($item->marketing_context, 'provider') === 'vpstc';
    }

    private function amountAtMost(mixed $amount, mixed $ceiling): bool
    {
        try {
            if (! is_scalar($amount) || ! is_scalar($ceiling) || ! preg_match('/\A[0-9]+(?:\.[0-9]{1,6})?\z/D', (string) $amount)
                || ! preg_match('/\A[0-9]+(?:\.[0-9]{1,6})?\z/D', (string) $ceiling)) {
                return false;
            }
            return BigDecimal::of((string) $amount)->isPositive()
                && BigDecimal::of((string) $amount)->compareTo(BigDecimal::of((string) $ceiling)) <= 0;
        } catch (\Throwable) {
            return false;
        }
    }

    private function date(mixed $date): ?Carbon
    {
        if (! is_string($date) || ! preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/D', $date)) {
            return null;
        }
        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $date);
            return $parsed && $parsed->toDateString() === $date ? $parsed : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function account(): string
    {
        return app(VpsTcApi::class)->accountFingerprint();
    }

    private function key(int $invoiceId): string
    {
        return hash('sha256', 'vpstc:renew:invoice:'.$invoiceId);
    }

    private function problem(CloudProviderOperation $op, string $code): bool
    {
        $payload = (array) $op->payload;
        if (($payload['last_issue'] ?? null) !== $code) {
            $payload['last_issue'] = $code;
            $op->forceFill(['payload' => $payload])->save();
        }
        ErrorTracker::noteOnce('billing', 'تمدید پرداخت‌شدهٔ زیرساخت در انتظار تطبیق است: '.$code, 3600,
            ['invoice' => $payload['local_invoice_id'] ?? null, 'service' => $payload['local_service_id'] ?? null]);
        return false;
    }
}
