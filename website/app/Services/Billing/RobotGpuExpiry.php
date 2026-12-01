<?php

namespace App\Services\Billing;

use App\Mail\TemplateMail;
use App\Models\ActivityLog;
use App\Models\CloudInstance;
use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Service;
use App\Services\Cloud\RobotGpuCatalog;
use App\Services\Cloud\RobotGpuOrders;
use App\Services\Cloud\RobotGpuSales;
use App\Services\Finance\BusinessLedger;
use App\Services\Finance\Wallet;
use App\Services\Provisioning\ProvisioningService;
use App\Support\ErrorTracker;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Explicit opt-in contract for new dedicated GPU subscriptions only.
 * Existing cloud/hosting services retain their reversible suspension policy.
 */
final class RobotGpuExpiry
{
    private const REFUND_REASON = 'dedicated_gpu_expiry_refund';

    /** Never close the original purchase invoice based on a renewal date. */
    public static function renewalInvoice(Invoice $invoice, Service $service): bool
    {
        $deadline = RenewalTerms::serviceDeadline($service);
        return RobotGpuSales::handles($service) && $deadline !== null
            && (int) $invoice->service_id === (int) $service->id
            && (int) $invoice->customer_id === (int) $service->customer_id
            && (int) $invoice->id !== (int) data_get($service->provision_meta, 'dedicated_gpu.invoice_id')
            && $invoice->kind === 'service' && $invoice->currency_code === 'IRT'
            && $invoice->due_at?->timestamp === $deadline->timestamp;
    }

    /** Don't let a new payment begin after the contract's paid period. */
    public static function paymentWindowClosed(Invoice $invoice): bool
    {
        if (! $invoice->service_id) { return false; }
        $service = Service::find($invoice->service_id);
        if (! $service || ! RobotGpuSales::handles($service)) { return false; }
        if (! RobotGpuSales::paidContractInstalled()) { return true; }
        if ((int) $invoice->id === (int) data_get($service->provision_meta, 'dedicated_gpu.invoice_id')) {
            return app(RobotGpuSales::class)->initialInvoiceClosed($invoice, $service);
        }
        return $service->isDead() || ! self::renewalInvoice($invoice, $service) || $invoice->due_at->isPast()
            || ! app(RobotGpuSales::class)->eligibleForRenewal($service);
    }

    public function remind(Service $service, ?Invoice $invoice, int $stage): bool
    {
        if (! RobotGpuSales::paidContractInstalled() || ! $invoice || ! self::renewalInvoice($invoice, $service) || $invoice->due() <= 0
            || ! $service->customer || blank($service->customer->email)) {
            return false;
        }
        $lock = Cache::lock('dedicated-gpu-renewal-notice:'.$service->id.':'.$invoice->id.':'.$stage, 120);
        if (! $lock->get()) { return false; }
        try {
            $service->refresh();
            $invoice->refresh();
            if (! self::renewalInvoice($invoice, $service) || $invoice->due() <= 0 || $service->isDead()) { return false; }
            $existing = (array) data_get($service->provision_meta, 'dedicated_gpu.renewal_notice', []);
            if ((int) ($existing['invoice_id'] ?? 0) === (int) $invoice->id
                && array_key_exists($stage, (array) ($existing['stages'] ?? []))) {
                return true;
            }
            $locale = in_array($service->customer->locale, ['fa', 'en', 'tr', 'az', 'ru', 'fr', 'ar'], true)
                ? $service->customer->locale : 'en';
            $deadline = $invoice->due_at->copy()->setTimezone(RenewalTerms::timezone())->format('Y-m-d H:i T');
            $body = trans('dedicated_gpu.renewal_reminder', [
                'service' => $service->name, 'deadline' => $deadline, 'amount' => number_format($invoice->due()).' IRT',
                'link' => console_lroute('account.invoices'),
            ], $locale);
            $sent = Mail::mailer('smtp')->to($service->customer->email)->send(new TemplateMail(
                trans('dedicated_gpu.renewal_subject', [], $locale), nl2br(e($body)), $locale
            ));
            if (! $sent) { return false; }

            return DB::transaction(function () use ($service, $invoice, $stage): bool {
                $current = Service::whereKey($service->id)->lockForUpdate()->first();
                $bill = Invoice::find($invoice->id);
                if (! $current || ! $bill || $current->isDead() || ! self::renewalInvoice($bill, $current) || $bill->due() <= 0) {
                    return false;
                }
                $meta = $current->provision_meta ?? [];
                $notice = (array) data_get($meta, 'dedicated_gpu.renewal_notice', []);
                if ((int) ($notice['invoice_id'] ?? 0) !== (int) $bill->id) { $notice = []; }
                $notice['invoice_id'] = (int) $bill->id;
                $notice['deadline'] = $bill->due_at->timestamp;
                $notice['stages'][$stage] = now()->timestamp;
                $meta['dedicated_gpu']['renewal_notice'] = $notice;
                $current->forceFill(['provision_meta' => $meta, 'reminder_stage' => $stage])->save();
                return true;
            }, 3);
        } catch (\Throwable) {
            return false;
        } finally {
            $lock->release();
        }
    }

    public function expire(Service $service, bool $dry = false): string
    {
        if (! RobotGpuSales::paidContractInstalled()) { return 'review'; }
        $deadline = RenewalTerms::serviceDeadline($service);
        if (! $deadline || $deadline->copy()->addMinutes(35)->isFuture()) { return 'pending'; }
        if ($dry) { return 'pending'; }

        $outcome = DB::transaction(function () use ($service, $deadline): string {
            // Match wallet checkout's lock order. A simultaneous successful
            // settlement advances the due date before this claim can proceed.
            $customer = Customer::whereKey($service->customer_id)->lockForUpdate()->first();
            $invoices = Invoice::where('service_id', $service->id)
                ->where('due_at', $deadline->format('Y-m-d H:i:s'))
                ->whereNotIn('status', ['canceled', 'refunded'])
                ->orderBy('id')->lockForUpdate()->get();
            $current = Service::whereKey($service->id)->lockForUpdate()->first();
            if (! $current || ! RobotGpuSales::handles($current) || $current->isDead()
                || RenewalTerms::serviceDeadline($current)?->timestamp !== $deadline->timestamp) {
                return 'unchanged';
            }
            $meta = (array) data_get($current->provision_meta, 'dedicated_gpu', []);
            $op = app(RobotGpuOrders::class)->operation($current);
            $instance = CloudInstance::where('service_id', $current->id)->lockForUpdate()->first();
            if (! $customer || ! in_array($current->status, ['active', 'suspended'], true)
                || $current->provision_status !== 'done' || ! $current->activated_at
                || ($meta['terms'] ?? null) !== RobotGpuCatalog::CONTRACT.'-terminate'
                || ($meta['expiry_mode'] ?? null) !== 'terminate' || blank($meta['accepted_at'] ?? null)
                || ! $op || $op->state !== 'success' || blank($op->resource_ref)
                || ! $instance || $instance->provider !== 'hetzner-robot'
                || (string) $instance->provider_ref !== (string) $op->resource_ref
                || data_get($instance->meta, 'dedicated_gpu_access_verified') !== true
                || $invoices->count() !== 1) {
                return 'review';
            }
            $invoice = $invoices->first();
            if (! self::renewalInvoice($invoice, $current) || ! in_array($invoice->status, Invoice::OPEN_STATUSES, true)
                || $invoice->total <= 0 || $invoice->due() <= 0 || $invoice->paid < 0
                || Invoice::where('service_id', $current->id)->outstanding()->where('id', '!=', $invoice->id)->exists()) {
                return 'review';
            }
            $notice = (array) ($meta['renewal_notice'] ?? []);
            $stages = (array) ($notice['stages'] ?? []);
            $validStages = array_filter($stages, fn ($when, $stage) => in_array((int) $stage, [7, 3, 1], true)
                && is_int($when) && $when < $deadline->timestamp - 3600, ARRAY_FILTER_USE_BOTH);
            // Never make an irreversible automatic cancellation if the
            // required notices could not actually be sent.
            if ((int) ($notice['invoice_id'] ?? 0) !== (int) $invoice->id
                || ($notice['deadline'] ?? null) !== $deadline->timestamp
                || count($validStages) < 2 || ! isset($validStages[1])) {
                return 'review';
            }
            if (Payment::where('invoice_id', $invoice->id)->whereIn('status', ['pending', 'redirected'])
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->exists()) {
                return 'pending';
            }
            if (Schema::hasTable('bank_transfer_receipts')
                && DB::table('bank_transfer_receipts')->where('invoice_id', $invoice->id)->where('status', 'pending')->exists()) {
                return 'review'; // a submitted payment must be reconciled, not presumed unpaid
            }
            if (Schema::hasTable('crypto_payments') && DB::table('crypto_payments')->where('invoice_id', $invoice->id)
                ->where(function ($q) {
                    $q->where(fn ($w) => $w->whereIn('status', ['pending', 'seen'])->where('expires_at', '>', now()))
                        ->orWhere('received_atomic', '>', 0);
                })->exists()) {
                return 'review';
            }
            // A partial renewal cannot be retained when no renewed period is
            // provided. Return only that invoice's collected amount to wallet.
            if ($invoice->paid > 0) {
                if (! CreditEntry::where('reason', self::REFUND_REASON)->where('source_type', Invoice::class)
                    ->where('source_id', $invoice->id)->exists()) {
                    app(Wallet::class)->credit((int) $customer->id, 'IRT', (int) $invoice->paid, self::REFUND_REASON,
                        $invoice, 'Dedicated GPU: unused partial renewal returned to wallet.');
                    app(BusinessLedger::class)->recordInvoiceRefund($invoice, (int) $invoice->paid, 'Dedicated GPU unpaid renewal');
                }
                $invoice->update(['status' => 'refunded']);
            } else {
                $invoice->update(['status' => 'canceled']);
            }
            $all = $current->provision_meta ?? [];
            $all['dedicated_gpu']['expired'] = [
                'invoice_id' => (int) $invoice->id, 'deadline' => $deadline->timestamp, 'claimed_at' => now()->toIso8601String(),
            ];
            $current->forceFill([
                'status' => 'terminated', 'cancelled_at' => now(), 'provision_status' => Service::PROVISION_RELEASING,
                'provision_meta' => $all,
            ])->save();
            return 'claimed';
        }, 5);

        if ($outcome === 'review') {
            ErrorTracker::noteOnce('billing', 'GPU اختصاصی #'.$service->id.'؛ پایان دوره نیازمند بررسی: فاکتور، اخطارها، قرارداد یا شناسه منبع قطعی نیست.', 3600,
                ['service' => $service->id]);
        }
        if ($outcome !== 'claimed') { return $outcome; }

        $service->refresh();
        try {
            ActivityLog::forService($service, 'terminate', 'Dedicated GPU: opted-in paid period expired without renewal.', 'system');
        } catch (\Throwable) {
            // Accounting claim already committed; it must reach release.
        }
        // No network mutations inside the invoice/service transaction.
        $result = app(ProvisioningService::class)->releaseAndTrack($service);
        try {
            if ($service->customer && filled($service->customer->email)) {
                $locale = in_array($service->customer->locale, ['fa', 'en', 'tr', 'az', 'ru', 'fr', 'ar'], true)
                    ? $service->customer->locale : 'en';
                Mail::mailer('smtp')->to($service->customer->email)->send(new TemplateMail(
                    trans('dedicated_gpu.expiry_subject', [], $locale),
                    nl2br(e(trans('dedicated_gpu.expiry_notice', ['service' => $service->name], $locale))), $locale
                ));
            }
        } catch (\Throwable) {
            ErrorTracker::noteOnce('billing', 'Dedicated GPU expiry notice failed for #'.$service->id, 3600);
        }
        return $result->ok ? 'terminated' : 'pending';
    }
}
