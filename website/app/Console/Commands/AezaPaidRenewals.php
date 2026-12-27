<?php

namespace App\Console\Commands;

use App\Models\CloudInstance;
use App\Models\CloudProviderOperation as Operation;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Billing\RenewalTerms;
use App\Support\ErrorTracker;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class AezaPaidRenewals extends Command
{
    protected $signature = 'aeza:paid-renewals';
    protected $description = 'Settle newly paid Aeza periods once and reconcile uncertain submissions';

    /** Called under the settlement locks. Never contact the provider in this transaction. */
    public static function reserve(Service $service, Invoice $invoice, Carbon $anchor): void
    {
        $vm = CloudInstance::where('service_id', $service->id)->where('provider', 'aeza')->sole();
        Operation::firstOrCreate(['operation_key' => hash('sha256', 'aeza:paid:'.$invoice->id)], [
            'provider' => 'aeza', 'action' => 'paid_renewal', 'resource_ref' => $vm->provider_ref,
            'state' => 'prepared', 'payload' => [
                'invoice' => $invoice->id, 'owner' => $invoice->customer_id, 'service' => $service->id,
                'instance' => $vm->id, 'ip' => $vm->ipv4, 'months' => Service::monthsIn($service->cycle),
                'start' => $anchor->toDateString(), 'end' => RenewalTerms::serviceDeadline($service)?->timestamp,
                'amount' => $invoice->total, 'cap' => (int) $service->cloudPlan->cost_eur_cents,
            ],
        ]);
    }

    private function pending()
    {
        return Operation::where('provider', 'aeza')->where('action', 'paid_renewal')
            ->whereIn('state', ['prepared', 'submitting', 'unknown']);
    }

    public function handle(): int
    {
        foreach ($this->pending()->orderBy('updated_at')->orderBy('id')->limit(12)->get() as $op) {
            try {
                Cache::lock('aeza:paid:'.$op->resource_ref, 180)->get(fn () => $this->process($op->fresh()));
            } catch (\Throwable) {
                $op->touch();
                $this->warnAdmin($op, 'read or reconciliation failed');
            }
        }
        return self::SUCCESS;
    }

    private function warnAdmin(Operation $op, string $reason): void
    {
        ErrorTracker::noteOnce('billing', "Aeza renewal journal #{$op->id} service #".($op->payload['service'] ?? '?')
            ." — $reason. Verify supplier history before any manual charge.", 3600, [], false);
    }

    private function api()
    {
        $key = Setting::getSecret('aeza_api_token');
        if (blank($key)) { throw new \RuntimeException('Aeza unavailable'); }
        return Http::withHeaders(['X-API-Key' => $key])->acceptJson()->withoutRedirecting()
            ->connectTimeout(5)->timeout(15);
    }

    private function snapshot(Operation $op, string $url): array
    {
        $r = $this->api()->get($url)->throw()->json();
        $p = $op->payload;
        if ((string) ($r['id'] ?? '') !== $op->resource_ref || ($r['name'] ?? '') !== 'sn-svc-'.$p['service']
            || ! filter_var($p['ip'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || ($r['ip'] ?? '') !== $p['ip']
            || ! preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?Z$/D', $r['expiresAt'] ?? '')) {
            throw new \RuntimeException('Unverified Aeza identity or expiry');
        }
        return [$r, Carbon::parse($r['expiresAt'])->timestamp];
    }

    /** A previous-day collection deadline is not a new period anchor.
     * Accept only the original locked marker, tied to this invoice and
     * the exact still-current expiry returned by the supplier.
     */
    private static function matchesAnchor(Invoice $bill, CloudInstance $vm, array $p, int $expiry): bool
    {
        if (! $bill->due_at || ! is_string($p['start'] ?? null)) { return false; }
        $tz = RenewalTerms::timezone();
        if ($bill->due_at->copy()->timezone($tz)->toDateString() === $p['start']) { return true; }
        $mark = data_get($vm->meta, 'renewal_cutoff');
        if (! is_array($mark) || ! is_int($mark['original'] ?? null)
            || ($mark['invoice_id'] ?? null) !== $bill->id
            || ($mark['resource_ref'] ?? null) !== (string) $vm->provider_ref
            || ($mark['due'] ?? null) !== $bill->due_at->timestamp
            || $mark['due'] + 600 !== $expiry) { return false; }
        $end = Carbon::createFromTimestamp($mark['original'], $tz);
        return $end->toDateString() === $p['start'] && $end->format('H:i:s') === '23:59:59'
            && $expiry <= $mark['original'] && $expiry > $end->copy()->subDays(2)->timestamp;
    }

    private function funded(Operation $op, int $expiry): bool
    {
        $p = $op->payload;
        $bill = Invoice::lockForUpdate()->findOrFail($p['invoice']);
        $s = Service::lockForUpdate()->findOrFail($p['service']);
        $vm = CloudInstance::lockForUpdate()->findOrFail($p['instance']);
        $customer = Customer::lockForUpdate()->findOrFail($p['owner']);
        $item = $bill->items()->first()?->marketing_context;
        return $bill->status === 'paid' && $bill->kind === 'service' && $bill->paid_at
            && $bill->paid_at->gt(now()->subDay()) && $bill->paid_at->lte(now())
            && $bill->paid === $bill->total && $bill->total > 0 && $bill->total === $p['amount']
            && $bill->customer_id === $s->customer_id && $s->customer_id === $customer->id
            && $customer->status === 'active' && $bill->service_id === $s->id
            && $bill->currency_code === $s->currency_code && $bill->subtotal === (int) $s->price
            && ($item['operation'] ?? null) === 'renewal' && ($item['provider'] ?? null) === 'aeza'
            && self::matchesAnchor($bill, $vm, $p, $expiry)
            && $s->status === 'active' && ! $s->cancelled_at && ! $s->suspended_at && $s->activated_at
            && $s->activated_at->lt($bill->paid_at) && ! $s->isHourly() && $s->isRecurring()
            && $s->cloudPlan?->provider === 'aeza' && $p['months'] === Service::monthsIn($s->cycle)
            && in_array($p['months'], [1, 3, 6, 12], true)
            && $p['end'] === RenewalTerms::serviceDeadline($s)?->timestamp
            && $vm->service_id === $s->id && $vm->provider === 'aeza' && $vm->ipv4 === $p['ip']
            && $vm->provider_ref === $op->resource_ref && in_array($vm->status, ['running', 'off'], true)
            && ! data_get($vm->meta, 'provider_lifecycle_review.reason')
            && CloudInstance::where('provider', 'aeza')->where('provider_ref', $op->resource_ref)->count() === 1
            && ! $this->pending()->where('resource_ref', $op->resource_ref)->where('id', '<', $op->id)->exists();
    }

    private function process(Operation $op): void
    {
        if (! ctype_digit((string) $op->resource_ref)) { throw new \RuntimeException('Invalid resource'); }
        $url = 'https://my.aeza.net/api/v2/services/'.$op->resource_ref;
        [$r, $expiry] = $this->snapshot($op, $url);
        $p = $op->payload;
        if ($op->state === 'prepared') {
            $gap = $p['end'] - $expiry;
            if ($gap <= 7 * 86400) {
                // Payment processing is complete, but a calendar shortfall is still an open obligation.
                $op->update(['state' => 'covered', 'payload' => array_merge($p, [
                    'observed' => $expiry, 'coverage_gap_seconds' => RenewalTerms::coverageSeconds($p['end'], $expiry),
                ])]);
                if ($gap > 0) { $this->warnAdmin($op, 'calendar gap, no extra purchase'); }
                return;
            }
            if (($r['status'] ?? '') !== 'active' || ($r['autoProlong'] ?? null) !== false
                || ($r['paymentTerm'] ?? '') !== 'month' || ! empty($r['currentTask']) || ! empty($r['underIncident'])
                || ! is_int($r['price'] ?? null) || $r['price'] < 1 || $r['price'] > $p['cap']
                || $expiry <= now()->timestamp || abs($gap - $p['months'] * 30 * 86400) > 10 * 86400) {
                $op->update(['state' => 'review']);
                $this->warnAdmin($op, 'check supplier terms, price or auto-renewal');
                return;
            }

            // Persist the claim BEFORE the sole financial request. Never reset a lost response.
            $claimed = DB::transaction(function () use ($op, $p, $expiry, $r) {
                $locked = Operation::lockForUpdate()->findOrFail($op->id);
                if ($locked->state !== 'prepared' || $locked->resource_ref !== $op->resource_ref
                    || $locked->payload !== $p) { return false; }
                if (! $this->funded($locked, $expiry)) {
                    $locked->update(['state' => 'review']);
                    return false;
                }
                // A second invoice for the same supplier expiry must not spend again, even on stale GETs.
                $period = Operation::firstOrCreate([
                    'operation_key' => hash('sha256', 'aeza:period:'.$op->resource_ref.':'.$expiry),
                ], ['provider' => 'aeza', 'action' => 'period_claim', 'resource_ref' => $op->resource_ref,
                    'state' => 'claimed', 'payload' => ['journal' => $op->id, 'expiry' => $expiry]]);
                if (! $period->wasRecentlyCreated) {
                    $locked->update(['state' => 'review']);
                    return false;
                }
                $locked->update(['state' => 'submitting', 'payload' => $p + ['before' => $expiry, 'price' => $r['price']]]);
                return true;
            });
            if (! $claimed) { $this->warnAdmin($op, 'check payment and service binding'); return; }
            $op->refresh();
            try {
                $response = $this->api()->post($url.'/prolong', [
                    'method' => 'balance', 'paymentTerm' => 'month', 'count' => $p['months'],
                ]);
                $op->update(['payload' => $op->payload + ['http' => $response->status(),
                    'receipt_hash' => hash('sha256', $response->body())]]);
            } catch (\Throwable) {
                // Transport failure may still mean the supplier debited us.
            }
            [$r, $expiry] = $this->snapshot($op, $url);
        }
        if (! in_array($op->state, ['submitting', 'unknown'], true)) { return; }
        // Never accept a missing supplier day as a complete 30-day increment.
        // A partial response stays in read-only reconciliation and cannot resubmit.
        $verified = $expiry >= $op->payload['before'] + 30 * $p['months'] * 86400;
        $op->update(['payload' => array_merge($op->payload, [
            'observed' => $expiry, 'coverage_gap_seconds' => RenewalTerms::coverageSeconds($p['end'], $expiry),
        ]),
            'state' => $verified ? 'confirmed' : 'unknown', 'updated_at' => now()]);
        if (! $verified) { $this->warnAdmin($op, 'unconfirmed, read-only reconciliation'); }
        elseif ($expiry < $p['end']) { $this->warnAdmin($op, 'confirmed with calendar shortfall, no repeat'); }
    }
}
