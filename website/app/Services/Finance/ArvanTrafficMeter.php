<?php

namespace App\Services\Finance;

use App\Http\Controllers\Account\CloudStoreController;
use App\Models\BusinessEntry;
use App\Models\CloudInstance;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Cloud\CloudPricing;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Encrypted durable checkpoint, invoices and wallet changes commit in ONE database transaction. */
final class ArvanTrafficMeter
{
    public const KEY = 'arvan_traffic_meter_v1';
    public const MIN_SETTLEMENT_IRT = 5_000;

    private function check(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new RuntimeException($message);
        }
    }

    public function state(): ?array
    {
        $row = Setting::query()->find(self::KEY);

        return $row ? json_decode(Crypt::decryptString($row->value), true, 512, JSON_THROW_ON_ERROR) : null;
    }

    private function save(Setting $row, array $state): void
    {
        $cipher = Crypt::encryptString(json_encode($state, JSON_THROW_ON_ERROR));
        $this->check(strlen($cipher) < 60_000, 'Traffic checkpoint capacity reached; reconciliation required');
        $row->forceFill(['value' => $cipher])->save();
    }

    private function rates(array $state): void
    {
        $this->check((int) round(app(CloudPricing::class)->marginPct('arvan') * 100) === $state['margin_bp']
            && CloudStoreController::taxPercent() * 100 === $state['tax_bp'], 'Traffic pricing changed; review required');
    }

    /** Initialize ONLY from the already-paid reviewed plan; never assume that historic consumption was unpaid. */
    public function initialize(array $plan, array $snapshot, array $excluded, string $authorization): array
    {
        app(ArvanTrafficSource::class)->validate($snapshot);
        $this->check(mb_strlen(trim($authorization)) >= 10, 'Owner authorization required');
        $this->rates($plan);
        $this->check($plan['cycle'] === $snapshot['current_cycle'], 'Baseline is not the current supplier cycle');
        $unsigned = $plan;
        unset($unsigned['hash']);
        $this->check(hash_equals(hash('sha256', json_encode($unsigned, JSON_THROW_ON_ERROR)), $plan['hash']), 'Baseline plan hash changed');

        return DB::transaction(function () use ($plan, $snapshot, $excluded, $authorization) {
            $this->check(! Setting::query()->whereKey(self::KEY)->exists(), 'Traffic meter already initialized');
            $groups = collect($plan['lines'])->groupBy('customer_id');
            $payments = Payment::where('external_ref', 'like', 'traffic-owner:'.$plan['cycle'].':%')->get();
            $this->check($payments->count() === $groups->count()
                && $payments->every(fn ($p) => $p->ref_id === $plan['hash'] && $groups->has($p->customer_id)), 'Paid baseline proof missing');
            // Existing payments were proved present first; legacy verifier must replay, never create a charge.
            $proof = app(ArvanTrafficSettlement::class)->apply($plan, $plan['hash'], $authorization);
            $this->check(collect($proof)->every(fn ($r) => $r['replayed']), 'Baseline must already be paid');
            $state = ['version' => 1, 'enabled' => true, 'authorization' => $authorization,
                'authorized_at' => now()->toIso8601String(), 'margin_bp' => $plan['margin_bp'], 'tax_bp' => $plan['tax_bp'],
                'excluded_customers' => array_values(array_unique(array_map('intval', $excluded))),
                'baseline_hash' => $plan['hash'], 'baseline_paid_at' => $payments->max('paid_at')->toIso8601String(), 'sequence' => 0, 'cycles' => [], 'checkpoints' => [], 'last_success' => null];
            foreach ($snapshot['reports'] as $report) {
                $cycle = $report['cycle'];
                $state['cycles'][$cycle['id']] = ['expired_at' => $cycle['expiredAt'], 'started_at' => $cycle['startedAt'],
                    'account_hash' => hash('sha256', $cycle['accountId'])];
            }
            foreach ($plan['lines'] as $line) {
                $state['checkpoints'][$plan['cycle'].'|'.$line['resource']] = $line;
            }
            $row = new Setting(['key' => self::KEY]);
            $this->save($row, $state);
            app(DocumentedAccounting::class)->audit('traffic_meter_initialized', 0, null,
                ['baseline_hash' => $plan['hash'], 'authorization' => $authorization, 'checkpoint_count' => count($plan['lines']),
                    'excluded_customer_count' => count($excluded)]);

            return $state;
        }, 3);
    }

    private function hasUnreviewedCharge(int $cid, bool $currentRead = false): bool
    {
        $knownQuery = Payment::where('customer_id', $cid)->where('status', 'paid')->where('gateway', 'credit')->whereNotNull('invoice_id')
            ->where(fn ($q) => $q->where('external_ref', 'like', 'traffic-owner:%')->orWhere('external_ref', 'like', 'traffic-meter:%'));
        // Under InnoDB REPEATABLE READ, another plain SELECT would retain the
        // old planning snapshot even after Customer's locking read completes.
        // Locking/current reads are required to see a just-committed debit.
        $known = ($currentRead ? $knownQuery->lockForUpdate() : $knownQuery)->pluck('invoice_id');
        $invoiceQuery = DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.customer_id', $cid)->whereNotIn('invoices.id', $known)
            // Funding a wallet is not a traffic payment. Keep unknown kinds and
            // every independent negative ledger entry in the reconciliation gate.
            ->where(fn ($q) => $q->whereNull('invoices.kind')->orWhere('invoices.kind', '<>', 'topup'))
            ->where(fn ($q) => $q->where('title', 'like', '%traffic%')->orWhere('title', 'like', '%ترافیک%'));
        $invoice = $currentRead ? $invoiceQuery->lockForUpdate()->first() !== null : $invoiceQuery->exists();
        $debitQuery = CreditEntry::where('customer_id', $cid)->where('amount', '<', 0)
            ->where(fn ($q) => $q->where('reason', 'like', '%traffic%')->orWhere('note', 'like', '%traffic%')->orWhere('note', 'like', '%ترافیک%'));
        $debits = ($currentRead ? $debitQuery->lockForUpdate() : $debitQuery)->get();

        return $invoice || $debits->contains(fn ($entry) => $entry->source_type !== Invoice::class || ! $known->contains($entry->source_id));
    }

    private function canOpen(Service $service, CloudInstance $instance): bool
    {
        return $service->status === 'active' && $service->provision_status === 'done'
            && ! $service->cancelled_at && $instance->status === 'running';
    }

    private function withinDelivery(Service $service, Carbon $through): bool
    {
        // A delayed report may arrive after an hourly suspension. Require a
        // known cutoff for terminal services and reject any later window.
        if ($service->status === 'suspended' && $service->suspended_at && $through->gt($service->suspended_at)) {
            return false;
        }
        if ($service->cancelled_at) {
            return $through->lte($service->cancelled_at);
        }

        return in_array($service->status, ['active', 'suspended'], true);
    }

    /** A delivery fingerprint binds the first observation to one provisioned machine. */
    private function delivery(Service $service, CloudInstance $instance, Carbon $through): ?string
    {
        if (! $service->created_at || ! $service->activated_at || ! $service->provisioned_at
            || ! $instance->created_at || ! $instance->ready_notified_at) {
            return null;
        }
        $dates = [$service->activated_at, $service->provisioned_at, $instance->created_at, $instance->ready_notified_at];
        foreach ($dates as $date) {
            if ($date->lt($service->created_at) || ! $date->lt($through)) {
                return null;
            }
        }

        return hash('sha256', json_encode([$service->id, $service->customer_id, $service->created_at,
            $instance->id, $instance->provider_ref, $dates], JSON_THROW_ON_ERROR));
    }

    /**
     * A finalized, previously known historical cycle can be withheld without
     * treating its unverified money as payable or blocking independent current
     * usage. All current-cycle and cross-cycle identity checks remain strict.
     * The original complete snapshot is still retained for reconciliation.
     *
     * @return array<string, string> quarantined historical cycle IDs and reasons
     */
    public function quarantinedCycles(array $snapshot, array $state): array
    {
        $source = app(ArvanTrafficSource::class);
        $current = $snapshot['current_cycle'] ?? null;
        $this->check(is_string($current) && $current !== '' && is_string($snapshot['observed_at'] ?? null)
            && trim($snapshot['observed_at']) !== '', 'Current cycle missing');
        $observed = Carbon::parse($snapshot['observed_at']);
        $currentReport = collect($snapshot['reports'])->first(fn ($report) => ($report['cycle']['id'] ?? null) === $current);
        $this->check(is_array($currentReport), 'Current cycle missing');
        $currentCycle = $currentReport['cycle'];
        $this->check(is_string($currentCycle['accountId'] ?? null) && $currentCycle['accountId'] !== ''
            && is_string($currentCycle['startedAt'] ?? null) && $currentCycle['startedAt'] !== '', 'Invalid current supplier cycle identity');
        $currentStart = Carbon::parse($currentCycle['startedAt']);
        $seen = [];
        $quarantined = [];
        foreach ($snapshot['reports'] as $report) {
            $cycle = $report['cycle'];
            $id = $cycle['id'] ?? null;
            $this->check(is_string($id) && $id !== '' && !isset($seen[$id]), 'Invalid traffic bill currency, cycle or row count');
            $seen[$id] = true;
            $this->check(($cycle['accountId'] ?? null) === $currentCycle['accountId'], 'Supplier account changed');
            $account = hash('sha256', $cycle['accountId']);
            $this->check(collect($state['cycles'])->every(fn ($c) => hash_equals($c['account_hash'], $account)), 'Supplier account changed');
            try {
                $source->validate(['reports' => [$report], 'current_cycle' => $id]);
            } catch (RuntimeException $error) {
                $known = $state['cycles'][$id] ?? null;
                // Only independently validated pagination with unchanged identity
                // and an already issued historical invoice may be quarantined.
                // A malformed, new, current or moving cycle still fails closed.
                if ($id === $current || !is_array($known)
                    || !is_string($cycle['invoiceId'] ?? null) || trim($cycle['invoiceId']) === ''
                    || !is_string($cycle['startedAt'] ?? null) || !is_string($known['started_at'] ?? null)
                    || !is_string($cycle['expiredAt'] ?? null) || !is_string($known['expired_at'] ?? null)
                    || !Carbon::parse($cycle['startedAt'])->eq(Carbon::parse($known['started_at']))
                    || !Carbon::parse($cycle['expiredAt'])->eq(Carbon::parse($known['expired_at']))
                    || Carbon::parse($cycle['expiredAt'])->gt($observed)
                    || Carbon::parse($cycle['expiredAt'])->gt($currentStart)) {
                    throw $error;
                }
                $reason = match ($error->getMessage()) {
                    'Supplier cycle totals differ' => 'historical_supplier_cycle_totals_differ',
                    'Duplicate or missing supplier component' => 'historical_supplier_component_invalid',
                    default => null,
                };
                if ($reason === null) { throw $error; }
                $quarantined[$id] = $reason;
            }
        }
        $this->check(is_string($current) && isset($seen[$current]), 'Current cycle missing');

        return $quarantined;
    }

    public function run(array $snapshot, bool $apply = false): array
    {
        $sourceHash = hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($snapshot, $apply, $sourceHash) {
            $row = Setting::query()->whereKey(self::KEY)->lockForUpdate()->firstOrFail();
            $state = json_decode(Crypt::decryptString($row->value), true, 512, JSON_THROW_ON_ERROR);
            $this->check($state['version'] === 1 && $state['enabled'] === true, 'Traffic meter disabled');
            $quarantined = $this->quarantinedCycles($snapshot, $state);
            $this->rates($state);
            $this->check(app(BusinessLedger::class)->ready() && app(DocumentedAccounting::class)->ready(), 'Accounting unavailable');
            $lines = [];
            $newOpenings = [];
            $held = [];
            $unallocated = 0;
            $seen = [];
            $unreviewed = [];
            $blockedCycles = [];
            foreach ($snapshot['reports'] as $report) {
                $cycle = $report['cycle'];
                $cycleId = $cycle['id'];
                if (isset($quarantined[$cycleId])) {
                    $state['cycles'][$cycleId]['pending'] = true;
                    $state['cycles'][$cycleId]['quarantine_reason'] = $quarantined[$cycleId];
                    $held[] = ['reason' => $quarantined[$cycleId]];
                    continue; // Preserve paid checkpoints and all pending components; never settle this report.
                }
                $account = hash('sha256', $cycle['accountId']);
                $this->check(collect($state['cycles'])->every(fn ($c) => hash_equals($c['account_hash'], $account)), 'Supplier account changed');
                $state['cycles'][$cycleId] = ['expired_at' => $cycle['expiredAt'], 'started_at' => $cycle['startedAt'], 'account_hash' => $account,
                    'pending' => ($state['cycles'][$cycleId]['pending'] ?? false) === true];
                foreach ($report['rows'] as $parent) {
                    foreach ($parent['items'] as $item) {
                        if ($item['metric'] !== 'cc_internet') {
                            continue;
                        }
                        if (($parent['productName'] ?? '') !== 'iaas' || ($parent['scope'] ?? '') !== 'instance') {
                            $unallocated++;

                            continue;
                        }
                        $resource = ($parent['region'] ?? '').':'.($parent['instanceId'] ?? '');
                        $key = $cycleId.'|'.$resource;
                        if (isset($seen[$key])) {
                            throw new RuntimeException('Multiple internet components for one resource require reconciliation');
                        }
                        $seen[$key] = true;
                        $instances = CloudInstance::where('provider', 'arvan')->where('provider_ref', $resource)->get();
                        if ($instances->count() !== 1 || ! $instances[0]->service) {
                            $blockedCycles[$cycleId] = true;
                            $held[] = ['reason' => 'unknown_or_ambiguous_owner'];

                            continue;
                        }
                        $service = $instances[0]->service;
                        $cid = (int) $service->customer_id;
                        $sid = (int) $service->id;
                        $anchor = $state['pending_components'][$key] ?? null;
                        if ($anchor !== null && (($anchor['customer_id'] ?? null) !== $cid
                            || ($anchor['service_id'] ?? null) !== $sid || ($anchor['resource'] ?? null) !== $resource)) {
                            $blockedCycles[$cycleId] = true;
                            $held[] = ['service_id' => $sid, 'reason' => 'pending_traffic_owner_changed_requires_reconciliation'];
                            continue;
                        }
                        if (in_array($cid, $state['excluded_customers'], true)) {
                            $blockedCycles[$cycleId] = true;
                            $held[] = ['service_id' => $sid, 'reason' => 'owner_exclusion'];

                            continue;
                        }
                        $unreviewed[$cid] ??= $this->hasUnreviewedCharge($cid);
                        if ($unreviewed[$cid]) {
                            $blockedCycles[$cycleId] = true;
                            $held[] = ['service_id' => $sid, 'reason' => 'manual_traffic_charge_requires_reconciliation'];

                            continue;
                        }
                        // An unpaid opening is a subtraction boundary only. It never
                        // enters paid checkpoints, pending credit or a wallet debit.
                        $opening = $state['unreviewed_openings'][$key] ?? null;
                        $old = $state['checkpoints'][$key] ?? $opening;
                        $cost = ArvanTrafficSource::integer($item['price']) - ArvanTrafficSource::integer($item['discount']);
                        $from = Carbon::parse($item['usageFrom']);
                        $to = Carbon::parse($item['usageTo']);
                        $qty = $item['amount'];
                        $quantityValid = is_numeric($qty) && is_finite((float) $qty) && (float) $qty >= 0 && (float) $qty <= 1_000_000_000;
                        $invalid = $service->currency_code !== 'IRT' || ! $quantityValid
                            || ArvanTrafficSource::integer($item['discount']) !== 0 || ArvanTrafficSource::integer($item['usedGift']) !== 0
                            || ! $from->gte(Carbon::parse($cycle['startedAt'])) || ! $to->gt($from)
                            || ! $to->lte(Carbon::parse($cycle['expiredAt'])) || ! $to->lte(Carbon::parse($snapshot['observed_at']));
                        if ($invalid || ($opening && (! $this->withinDelivery($service, $to) || $opening['item_id'] !== $item['itemId']
                            || $opening['delivery'] !== $this->delivery($service, $instances[0], Carbon::parse($opening['to']))
                            || $opening['cycle_start'] !== $cycle['startedAt'] || $opening['cycle_end'] !== $cycle['expiredAt']))
                            || ($old && ($old['customer_id'] !== $cid || $old['service_id'] !== $sid
                            || ! $from->eq(Carbon::parse($old['from'])) || $cost < $old['cost_irr']
                            || $to->lt(Carbon::parse($old['to'])) || (float) $qty + 0.000001 < (float) $old['gb_display']))) {
                            $blockedCycles[$cycleId] = true;
                            $held[] = ['service_id' => $sid, 'reason' => 'changed_owner_window_counter_discount_or_gift'];

                            continue;
                        }
                        // New machines created after the proven initial settlement could not be in that earlier bill.
                        $newAfterBaseline = $service->created_at && $service->created_at->gte(Carbon::parse($state['baseline_paid_at']));
                        $needsBaseline = ! $old && ((! $newAfterBaseline && $from->lt(Carbon::parse($state['authorized_at'])))
                            || ! $service->created_at || $from->lt($service->created_at));
                        // A half-hour supplier bucket can straddle creation. Never
                        // allocate its historical total. Only a later, growing
                        // counter on the same delivered instance may be settled.
                        $delivery = $needsBaseline && $newAfterBaseline && ! $anchor && $cycleId === $snapshot['current_cycle']
                            && $from->gte(Carbon::parse($state['authorized_at']))
                            && $from->gte($service->created_at->copy()->subMinutes(30))
                            && Carbon::parse($snapshot['observed_at'])->lt(Carbon::parse($cycle['expiredAt']))
                            && $this->canOpen($service, $instances[0])
                            ? $this->delivery($service, $instances[0], $to) : null;
                        if ($needsBaseline && ! $delivery) {
                            $blockedCycles[$cycleId] = true;
                            $held[] = ['service_id' => $sid, 'reason' => 'historic_resource_requires_baseline'];

                            continue;
                        }
                        if ($opening && $opening['cost_irr'] > 0) {
                            $held[] = ['service_id' => $sid, 'reason' => 'opening_usage_requires_reconciliation'];
                        }
                        if (! $delivery && $cost === ($old['cost_irr'] ?? 0)) {
                            continue;
                        }
                        if ($old && (! $to->gt(Carbon::parse($old['to'])) || (float) $qty <= (float) $old['gb_display'])) {
                            $blockedCycles[$cycleId] = true;
                            $held[] = ['service_id' => $sid, 'reason' => 'late_repricing_requires_review'];

                            continue;
                        }
                        $sell = intdiv($cost * (10_000 + $state['margin_bp']) + 99_999, 100_000);
                        $tax = intdiv($sell * $state['tax_bp'] + 5_000, 10_000);
                        $deltaSell = $sell - ($old['sell_irt'] ?? 0);
                        $deltaTax = $tax - ($old['tax_irt'] ?? 0);
                        $this->check($deltaSell >= 0 && $deltaTax >= 0, 'Negative traffic posting requires reconciliation');
                        $next = ['service_id' => $sid, 'customer_id' => $cid, 'resource' => $resource, 'item_id' => $item['itemId'],
                            'from' => $item['usageFrom'], 'to' => $item['usageTo'], 'gb_display' => number_format((float) $qty, 6, '.', ''),
                            'cost_irr' => $cost, 'sell_irt' => $sell, 'tax_irt' => $tax];
                        if ($delivery) {
                            $state['unreviewed_openings'][$key] = $next + ['delivery' => $delivery, 'source_hash' => $sourceHash,
                                'observed_at' => $snapshot['observed_at'], 'cycle_start' => $cycle['startedAt'], 'cycle_end' => $cycle['expiredAt']];
                            $newOpenings[] = ['key' => $key, 'next' => $next, 'opening_only' => true];
                            if ($cost > 0) {
                                $held[] = ['service_id' => $sid, 'reason' => 'opening_usage_requires_reconciliation'];
                            }
                            continue;
                        }
                        if ($deltaSell + $deltaTax === 0) {
                            continue; // Preserve rounding carry until a whole-toman posting is due.
                        }
                        $lines[] = ['key' => $key, 'cycle' => $cycleId, 'old' => $old, 'next' => $next,
                            'subtotal_irt' => $deltaSell, 'tax_irt' => $deltaTax,
                            'from' => $old['to'] ?? $item['usageFrom'], 'to' => $item['usageTo'],
                            'gb' => number_format(max(0, (float) $qty - (float) ($old['gb_display'] ?? 0)), 6, '.', '')];
                        $state['pending_components'][$key] = ['cycle' => $cycleId, 'customer_id' => $cid,
                            'service_id' => $sid, 'resource' => $resource];
                    }
                }
            }
            // Keep paid checkpoints unchanged below the customer threshold. The
            // supplier's cumulative report carries the unpaid delta forward.
            // Pin deferred cycles for fetching beyond the normal seven-day tail.
            $deferred = [];
            $ready = [];
            $chargeableLines = $lines;
            foreach (collect($lines)->groupBy('next.customer_id') as $group) {
                if ($group->sum('subtotal_irt') + $group->sum('tax_irt') < self::MIN_SETTLEMENT_IRT) {
                    foreach ($group as $line) {
                        $deferred[] = $line;
                        $state['cycles'][$line['cycle']]['pending'] = true;
                    }
                } else {
                    array_push($ready, ...$group->all());
                }
            }
            $deferredCycles = array_fill_keys(array_column($deferred, 'cycle'), true);
            foreach ($snapshot['reports'] as $report) {
                $id = $report['cycle']['id'];
                if (isset($quarantined[$id])) { continue; }
                $state['cycles'][$id]['pending'] = isset($deferredCycles[$id])
                    || (($state['cycles'][$id]['pending'] ?? false) && isset($blockedCycles[$id]));
            }
            $lines = $ready;
            $total = array_sum(array_column($lines, 'subtotal_irt')) + array_sum(array_column($lines, 'tax_irt'));
            $this->check($total <= 1_000_000_000, 'Traffic batch exceeds settlement limit');
            $summary = ['mode' => $apply ? 'apply' : 'preview', 'source_hash' => $sourceHash, 'line_count' => count($lines),
                'total_irt' => $total, 'held' => $held, 'unallocated_count' => $unallocated, 'invoices' => [],
                'quarantined_cycle_count' => count($quarantined),
                'new_opening_count' => count($newOpenings),
                'unreviewed_opening_count' => count($state['unreviewed_openings'] ?? []),
                'minimum_settlement_irt' => self::MIN_SETTLEMENT_IRT,
                'deferred_line_count' => count($deferred),
                'deferred_total_irt' => array_sum(array_column($deferred, 'subtotal_irt')) + array_sum(array_column($deferred, 'tax_irt'))];
            if (! $apply) {
                return $summary;
            }
            // Global private state lock serializes meters; customer locks keep normal Wallet/hourly writes compatible.
            // Both types require attribution locks. Only chargeable lines can reserve credit.
            $allLines = array_merge($chargeableLines, $newOpenings);
            $customers = collect($allLines)->pluck('next.customer_id')->unique()->sort();
            foreach ($customers as $cid) {
                Customer::whereKey($cid)->lockForUpdate()->firstOrFail();
            }
            // A manual traffic settlement may commit after the initial review
            // above but before we acquire the same customer lock used by Wallet.
            // Recheck under that lock before writing ANY invoice/checkpoint.
            foreach ($customers as $cid) {
                $this->check(! $this->hasUnreviewedCharge((int) $cid, true),
                    'Manual traffic charge changed during lock acquisition; reconciliation required');
            }
            foreach (collect($allLines)->sortBy('next.service_id') as $line) {
                $next = $line['next'];
                $service = Service::whereKey($next['service_id'])->lockForUpdate()->firstOrFail();
                $instances = CloudInstance::where('service_id', $service->id)->lockForUpdate()->get();
                $owners = CloudInstance::where('provider', 'arvan')->where('provider_ref', $next['resource'])
                    ->orderBy('id')->lockForUpdate()->get();
                $this->check($owners->count() === 1 && $instances->count() === 1
                    && (int) $owners[0]->id === (int) $instances[0]->id, 'Live traffic attribution became ambiguous');
                $this->check((int) $service->customer_id === $next['customer_id'] && $service->currency_code === 'IRT'
                    && $instances->count() === 1 && $instances[0]->provider === 'arvan'
                    && $instances[0]->provider_ref === $next['resource'], 'Live traffic ownership changed');
                $opening = $state['unreviewed_openings'][$line['key']] ?? null;
                if ($opening) {
                    $this->check((empty($line['opening_only']) || $this->canOpen($service, $instances[0]))
                        && $this->withinDelivery($service, Carbon::parse($next['to']))
                        && $opening['delivery'] === $this->delivery($service, $instances[0], Carbon::parse($opening['to'])),
                        'Live traffic delivery changed');
                }
            }
            $exposure = app(ArvanTrafficExposure::class);
            $exposureEnabled = DB::table('settings')->where('key', 'arvan_traffic_exposure_enabled_v1')->value('value') === '1';
            // Reader/settlement compatibility stays active if new reserve writes are paused.
            $exposure->observeLocked($exposureEnabled ? $chargeableLines : $lines, $sourceHash);
            $sequence = $state['sequence'] + 1;
            $chargedServices = [];
            foreach (collect($lines)->groupBy('next.customer_id')->sortKeys() as $group) {
                $cid = $group->first()['next']['customer_id'];
                $subtotal = $group->sum('subtotal_irt');
                $tax = $group->sum('tax_irt');
                $invoice = Invoice::create(['customer_id' => $cid, 'kind' => 'service', 'currency_code' => 'IRT',
                    'status' => 'draft', 'issued_at' => now(), 'note' => 'تسویه تفاضلی مصرف ثبت‌شده ترافیک؛ کسری موجودی به بدهی حساب تبدیل می‌شود.']);
                foreach ($group as $line) {
                    $invoice->items()->create(['title' => 'ترافیک اینترنت سرور #'.$line['next']['service_id'],
                        'description' => $line['gb'].' GB | '.$line['from'].' — '.$line['to'].' (UTC)',
                        'quantity' => 1, 'unit_price' => $line['subtotal_irt'], 'line_total' => $line['subtotal_irt'], 'discount' => 0,
                        'tax_rate_bp' => $state['tax_bp'], 'tax_amount' => $line['tax_irt']]);
                }
                $invoice->recalculateTotals();
                $this->check($invoice->total === $subtotal + $tax, 'Traffic invoice math mismatch');
                $invoice->forceFill(['status' => 'paid', 'paid' => $invoice->total, 'paid_at' => now()])->save();
                $payment = Payment::create(['invoice_id' => $invoice->id, 'customer_id' => $cid, 'gateway' => 'credit',
                    'currency_code' => 'IRT', 'amount' => $invoice->total, 'status' => 'paid', 'fee' => 0, 'paid_at' => now(),
                    'external_ref' => 'traffic-meter:'.$group->first()['cycle'].':'.$sequence.':'.$cid, 'ref_id' => $sourceHash]);
                app(Wallet::class)->debit($cid, 'IRT', $invoice->total, 'invoice_payment', $invoice,
                    'تسویه ترافیک — فاکتور '.$invoice->number, requireAvailable: false);
                app(BusinessLedger::class)->recordPayment($payment);
                $this->check(CreditEntry::where('source_type', Invoice::class)->where('source_id', $invoice->id)->count() === 1
                    && (int) CreditEntry::where('source_type', Invoice::class)->where('source_id', $invoice->id)->sum('amount') === -$invoice->total,
                    'Traffic wallet posting mismatch');
                $entries = BusinessEntry::where('source_type', $payment->getMorphClass())->where('source_id', $payment->id)->get();
                $this->check($entries->where('kind', 'revenue')->sum('amount') === $subtotal
                    && $entries->where('kind', 'tax_collected')->sum('amount') === $tax, 'Traffic accounting posting mismatch');
                app(DocumentedAccounting::class)->audit('traffic_meter_settlement', 0, $invoice->id,
                    ['source_hash' => $sourceHash, 'baseline_hash' => $state['baseline_hash'], 'sequence' => $sequence,
                        'authorization' => $state['authorization'], 'margin_bp' => $state['margin_bp'], 'tax_bp' => $state['tax_bp'], 'lines' => $group->values()->all()]);
                $summary['invoices'][] = ['invoice_id' => $invoice->id, 'total_irt' => $invoice->total];
                foreach ($group as $line) {
                    $state['checkpoints'][$line['key']] = $line['next'];
                    unset($state['pending_components'][$line['key']]);
                    $chargedServices[$line['next']['service_id']] = ['customer_id' => $cid, 'invoice_id' => $invoice->id];
                }
                $exposure->settleLocked($cid, $group->values()->all());
            }
            // Only services with a NEW validated positive posting in this transaction may acquire a traffic hold.
            // Locking Wallet reads escape the earlier InnoDB planning snapshot, including every live reserve.
            $spendable = [];
            foreach ($chargedServices as $sid => $charge) {
                $cid = $charge['customer_id'];
                $spendable[$cid] ??= app(Wallet::class)->availableOf($cid, currentRead: true);
                $service = Service::whereKey($sid)->lockForUpdate()->firstOrFail();
                $instance = CloudInstance::where('service_id', $sid)->lockForUpdate()->sole();
                app(ArvanTrafficCreditGuard::class)->holdLocked($service, $instance, $charge['invoice_id'], $spendable[$cid]);
            }
            foreach ($deferred as $line) {
                if (!$exposureEnabled) { break; }
                $cid = $line['next']['customer_id'];
                $spendable[$cid] ??= app(Wallet::class)->availableOf($cid, currentRead: true);
                $service = Service::whereKey($line['next']['service_id'])->lockForUpdate()->firstOrFail();
                $instance = CloudInstance::where('service_id', $service->id)->lockForUpdate()->sole();
                app(ArvanTrafficCreditGuard::class)->holdPendingLocked($service, $instance, $sourceHash,
                    ArvanTrafficExposure::base($line), $line['subtotal_irt'] + $line['tax_irt'], $spendable[$cid]);
            }
            // Durable per-resource anchors retain cycles through missing rows,
            // held costs and ownership changes until their exact components settle.
            $unsettledCycles = array_fill_keys(array_column($state['pending_components'] ?? [], 'cycle'), true);
            foreach ($state['cycles'] as $id => &$cycleState) {
                if (isset($unsettledCycles[$id])) { $cycleState['pending'] = true; }
            }
            unset($cycleState);
            $state['sequence'] = $sequence;
            $state['last_success'] = now()->toIso8601String();
            $state['last_result'] = $summary;
            $this->save($row, $state);

            return $summary;
        }, 3);
    }
}

