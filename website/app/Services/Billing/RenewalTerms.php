<?php

namespace App\Services\Billing;

use App\Models\Domain;
use App\Models\Invoice;
use App\Models\Service;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RenewalTerms
{
    public static function timezone(): string
    {
        return (string) config('billing.timezone', 'Asia/Tehran');
    }

    /** A date-only service remains paid through the end of its local due day. */
    public static function serviceDeadline(Service $service): ?Carbon
    {
        if ($service->hasUnverifiedBillingTerms()) { return null; }
        return $service->next_due_at
            ? Carbon::parse($service->next_due_at->toDateString(), self::timezone())->endOfDay()->utc()
            : null;
    }

    /** Measure the uncovered part of the existing term, independently of any new invoice. */
    public static function coverageSeconds(int $customerEnd, int $supplierEnd): int
    {
        return max(0, $customerEnd - $supplierEnd);
    }

    /** A verified supplier clock may advance an unpaid renewal, never a paid period. */
    private static function aezaCutoff(Service $service, \App\Models\CloudInstance $vm, array $clock): ?Carbon
    {
        $deadline = self::serviceDeadline($service);
        $raw = $clock['expires_at'] ?? null;
        if (! $deadline || $service->status !== 'active' || $service->provision_status !== 'done'
            || $service->cancelled_at || ! $service->isRecurring() || $service->isHourly()
            || $service->isInternalInfrastructure() || ! empty($service->provision_meta['staff_suspend'])
            || $vm->provider !== 'aeza' || (int) $vm->service_id !== (int) $service->id
            || blank($vm->provider_ref) || ($clock['resource_ref'] ?? null) !== (string) $vm->provider_ref
            || ($clock['auto_prolong'] ?? null) !== false || ! is_string($raw)
            || ! preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:\d\d)$/D', $raw)) {
            return null;
        }
        try {
            $expires = Carbon::parse($raw)->utc()->startOfSecond();
            if (date_get_last_errors() !== false) { return null; }
        } catch (\Throwable) { return null; }
        // Larger gaps are possible missed paid renewals and require staff review.
        return $expires->lte($deadline) && $expires->gt($deadline->copy()->subDays(2))
            ? $expires->subMinutes(10) : null;
    }

    /** For reminders and new, unpaid invoices only. Never advance the paid term. */
    public static function plannedCutoff(Service $service, ?\App\Models\CloudInstance $vm): ?Carbon
    {
        if (!$vm || $vm->provider !== 'aeza' || !in_array($vm->status, ['running','off'], true)
            || data_get($vm->meta, 'provider_lifecycle_review')) { return null; }
        $clock = (array) data_get($vm->meta, 'provider_billing_observation');
        $at = $clock['observed_at'] ?? null;
        if (!is_string($at) || !preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?Z$/D', $at)) { return null; }
        try {
            $observed = Carbon::parse($at);
            if (date_get_last_errors() !== false || $observed->isFuture() || $observed->lt(now()->subHours(2))) { return null; }
        } catch (\Throwable) { return null; }
        return self::aezaCutoff($service, $vm, $clock);
    }

    private static function cleanRenewal(Service $service, Invoice $invoice): bool
    {
        return $invoice->kind === 'service' && $invoice->status === 'unpaid'
            && (int) $invoice->service_id === (int) $service->id
            && (int) $invoice->customer_id === (int) $service->customer_id
            && $invoice->currency_code === $service->currency_code && $invoice->total > 0
            && $invoice->paid === 0 && ! $invoice->paid_at && ! $invoice->payments()->exists()
            && $service->invoices()->outstanding()->count() === 1;
    }

    /** Called inside the verified observation's service and instance locks. */
    public static function alignRenewal(Service $service, \App\Models\CloudInstance $vm): void
    {
        $clock = (array) data_get($vm->meta, 'provider_billing_observation');
        $cutoff = self::aezaCutoff($service, $vm, $clock);
        if (! $cutoff || $cutoff->lte(now()->addHour())) { return; }
        $invoice = $service->invoices()->outstanding()->lockForUpdate()->first();
        $original = self::serviceDeadline($service)->startOfSecond();
        if (! $invoice || ! $invoice->due_at?->eq($original) || ! self::cleanRenewal($service, $invoice)) {
            return;
        }
        $invoice->update(['due_at' => $cutoff]);
        $meta = $vm->meta;
        $meta['renewal_cutoff'] = ['invoice_id' => $invoice->id, 'resource_ref' => (string) $vm->provider_ref,
            'original' => $original->timestamp, 'due' => $cutoff->timestamp];
        $vm->update(['meta' => $meta]);
        \App\Models\ActivityLog::forService($service, 'renewal_cutoff',
            'Aeza renewal #'.$invoice->id.' due '.$cutoff->toIso8601String().' (was '.$original->toIso8601String().')', 'system');
    }

    /** Require the same invoice and a fresh, exact supplier GET at the power boundary. */
    public static function supplierDue(Service $service, ?Invoice $invoice, bool $verify = false): bool
    {
        if (! $invoice || ! $invoice->due_at?->isPast() || $service->status !== 'active') { return false; }
        $vm = $service->cloudInstance;
        $mark = data_get($vm?->meta, 'renewal_cutoff');
        if (! $vm || ! is_array($mark) || ($mark['invoice_id'] ?? null) !== $invoice->id
            || ($mark['due'] ?? null) !== $invoice->due_at->timestamp
            || ($mark['original'] ?? null) !== self::serviceDeadline($service)?->timestamp
            || ($mark['resource_ref'] ?? null) !== (string) $vm->provider_ref
            || ! self::cleanRenewal($service, $invoice)) { return false; }
        // The invoice may request payment on a previous date. A cross-day
        // collection reminder is never an instruction to cut paid access.
        if ($invoice->due_at->copy()->timezone(self::timezone())->toDateString()
            !== $service->next_due_at?->toDateString()) { return false; }
        $clock = (array) data_get($vm->meta, 'provider_billing_observation');
        if (self::aezaCutoff($service, $vm, $clock)?->timestamp !== $mark['due']) { return false; }
        if (! $verify) { return true; }
        $snapshot = app(\App\Services\Cloud\AezaClient::class)->serverStatus((string) $vm->provider_ref);
        $raw = (array) ($snapshot['raw'] ?? []);
        return ($snapshot['ok'] ?? false) === true && ($raw['identity_verified'] ?? false) === true
            && in_array($snapshot['status'] ?? null, ['running', 'off'], true)
            && self::aezaCutoff($service, $vm, $raw)?->timestamp === $mark['due']
            && self::supplierDue($service->refresh(), $invoice->refresh());
    }

    public static function domainDeadline(Domain $domain): ?Carbon
    {
        return $domain->expires_at?->copy()->utc();
    }

    public static function openInvoice(Service $service): ?Invoice
    {
        return $service->invoices()->outstanding()->oldest('id')->first();
    }

    /** Both renewal jobs use the same service lock to avoid duplicate invoices. */
    public static function ensureInvoice(Service $service): ?Invoice
    {
        return DB::transaction(function () use ($service) {
            $locked = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            if ($locked->hasUnverifiedBillingTerms() || $locked->isInternalInfrastructure() || $locked->billing_mode === 'hourly'
                || ! $locked->isRecurring() || ! in_array($locked->status, ['active', 'suspended'], true)) {
                return null;
            }

            // A paid supplier renewal still owns this period until its read-back confirms it.
            // Also reject a stale scheduler selection after another worker advanced the period.
            if (app(\App\Services\Cloud\VpsTcRenewal::class)->pending($locked)
                || $locked->next_due_at?->toDateString() !== $service->next_due_at?->toDateString()) {
                return null;
            }

            if (\App\Services\Licenses\RcOrders::managed($locked)) {
                return \App\Services\Licenses\RcOrders::renewLocked($locked);
            }
            if ($existing = self::openInvoice($locked)) {
                return $existing;
            }
            $guard = app(\App\Services\Provisioning\BackupCostGuard::class);
            $backup = $guard->applies($locked);
            if ($backup) {
                $guard->required($locked, false);
            }
            $invoice = app(AutomaticHostingRenewal::class)->issueLocked($locked);
            if (!$backup && $locked->cloudPlan?->provider === 'aeza') {
                $machines = $locked->cloudInstance()->lockForUpdate()->limit(2)->get();
                if ($machines->count() === 1 && self::plannedCutoff($locked, $machines->first())) {
                    self::alignRenewal($locked, $machines->first());
                    $invoice->refresh();
                }
            }
            if ($backup) {
                $guard->checkNet($locked->refresh(), $invoice, false);
            }

            return $invoice;
        });
    }
}
