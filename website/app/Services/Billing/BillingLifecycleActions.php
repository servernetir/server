<?php

namespace App\Services\Billing;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Service;
use App\Services\Notify\CustomerNotifier;
use App\Services\Provisioning\ProvisioningService;
use App\Support\ErrorTracker;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BillingLifecycleActions
{
    /** Restore only after the outermost payment transaction has committed. */
    public static function afterPayment(Invoice $invoice): void
    {
        $invoiceId = $invoice->id;
        $restore = static function () use ($invoiceId): void {
            try {
                $paid = Invoice::find($invoiceId);
                if ($paid?->status === 'paid' && $paid->due() === 0 && $paid->service !== null) {
                    self::restorePaid($paid->service, app(ProvisioningService::class));
                }
            } catch (\Throwable $e) {
                // Funds stay settled; the lifecycle job retries restoration.
                ErrorTracker::note('billing', $e, ['invoice' => $invoiceId]);
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($restore);
        } else {
            $restore();
        }
    }

    /** Shared by settlement and the scheduled retry; never extends a billing period. */
    public static function restorePaid(Service $service, ProvisioningService $provisioner): string
    {
        $lock = Cache::lock('billing-paid-restoration:'.$service->id, 300);
        if (! $lock->get()) {
            return 'deferred';
        }

        try {
            // A scheduler selection or a duplicate callback may hold a stale model.
            $service->refresh();
            if (! in_array($service->status, ['active', 'suspended'], true)
                || $service->suspended_at === null || $service->isHourly()
                || ! $service->isRecurring() || $service->next_due_at === null
                || app(\App\Services\Cloud\VpsTcRenewal::class)->pending($service)) {
                return 'deferred';
            }

            $outcome = self::run($service, 'unsuspend', $provisioner);
            if ($outcome !== 'confirmed') {
                return $outcome;
            }

            $service->forceFill([
                'status' => 'active', 'suspended_at' => null,
                'grace_alert_at' => null, 'reminder_stage' => null,
            ])->save();
            ActivityLog::forService($service, 'reactivate',
                __('ui.act_auto_unsuspend', [], $service->customer?->locale ?: 'fa'), 'system');

            try {
                app(CustomerNotifier::class)->templated($service->customer, 'reactivated',
                    ['service' => $service->name],
                    'سرویسِ «'.$service->name.'» شما تمدید شد و دوباره فعال است. ممنون از پرداختتان.');
            } catch (\Throwable $e) {
                ErrorTracker::note('billing', $e, ['service' => $service->id]);
            }

            return 'confirmed';
        } finally {
            $lock->release();
        }
    }

    /** Returns confirmed, pending, failed or deferred. No successful state on a failed API call. */
    public static function run(Service $service, string $action, ProvisioningService $provisioner): string
    {
        $service->refresh();
        if ($service->hasUnverifiedBillingTerms() || $service->isInternalInfrastructure() || ! empty($service->provision_meta['staff_suspend'])) {
            return 'deferred';
        }
        if ($action === 'suspend' && (RenewalTerms::serviceDeadline($service)?->isFuture()
            || RenewalTerms::openInvoice($service) === null)) {
            return 'deferred';
        }
        if ($action === 'unsuspend' && (RenewalTerms::openInvoice($service) !== null
            || RenewalTerms::serviceDeadline($service)?->isPast())) {
            return 'deferred';
        }
        $key = $action === 'suspend' ? 'billing_suspend' : 'billing_resume';
        $state = (array) ($service->provision_meta[$key] ?? []);
        if (! empty($state['retry_at']) && Carbon::parse($state['retry_at'])->isFuture()) {
            return 'deferred';
        }
        // Renewal must finish before restoration can replace its work item.
        if ($service->pendingManualAction() !== null) {
            return 'pending';
        }

        $supplierStopped = null;
        try {
            $result = $provisioner->{$action}($service);
            $confirmed = $result->ok && ! $result->manual;
            $manual = $result->manual;
            $review = ($result->meta['review'] ?? false) === true;
            $error = $result->error;
            /*
            | Unpaid and already stopped by the supplier for non-renewal (#819):
            | the customer has no running service, so the billing suspension is
            | real even though our own power-off was not sent. Without this the
            | panel showed "active" forever and the customer never got notice.
            */
            if ($action === 'suspend' && $review
                && in_array($result->meta['reason'] ?? null, ['expired', 'deleted'], true)) {
                $confirmed = true;
                $review = false;
                $supplierStopped = $result->meta['reason'];
            }
        } catch (\Throwable $e) {
            $supplierStopped = null;
            $confirmed = false;
            $manual = false;
            $review = false;
            $error = $e::class;
        }

        $service->refresh();
        $meta = (array) $service->provision_meta;
        if ($manual && ($meta['manual_action']['kind'] ?? null) === $action) {
            $meta['manual_action']['origin'] = 'billing';
        }
        $meta[$key] = [
            'attempted_at' => now()->toIso8601String(),
            'confirmed_at' => $confirmed ? now()->toIso8601String() : null,
            'manual' => $manual,
            'review_required' => $review,
            'supplier_stopped' => $supplierStopped,
            'error' => $confirmed ? null : mb_substr((string) $error, 0, 290),
            'retry_at' => $confirmed ? null : now()->addMinutes($review ? 360
                : max(1, (int) config('billing.lifecycle_retry_minutes', 15)))->toIso8601String(),
        ];
        $service->forceFill(['provision_meta' => $meta])->save();

        if (! $confirmed && ! $manual && ! $review) {
            ErrorTracker::noteOnce('billing', 'عملیات '.$action.' سرویس #'.$service->id.' تأیید نشد؛ تلاش مجدد زمان‌بندی شد.', 900, ['service' => $service->id]);
        }

        return $confirmed ? 'confirmed' : (($manual || $review) ? 'pending' : 'failed');
    }
}
