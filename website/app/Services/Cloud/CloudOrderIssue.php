<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\Invoice;
use App\Models\Service;
use App\Services\Billing\RenewalTerms;

/** Customer presentation only: never retry, cancel, refund or contact a provider. */
final class CloudOrderIssue
{
    /** Read only. Bind to the same customer, service and local billing period as issueInvoice(). */
    public static function renewalInvoice(Service $service): ?Invoice
    {
        $instance = $service->cloudInstance;
        if (self::kind($service, $instance) !== 'suspended' || $service->isHourly()
            || ! $service->isRecurring() || ! $service->activated_at
            || $service->isInternalInfrastructure() || ! empty($service->provision_meta['staff_suspend'])
            || in_array($instance?->status, ['deleted', 'deleting', 'terminated'], true)
            || data_get($instance?->meta, 'provider_lifecycle_review.reason') === 'deleted') {
            return null;
        }

        $deadline = RenewalTerms::serviceDeadline($service);
        if (! $deadline) { return null; }

        // Older service lines may lack marketing metadata. Never use a purchase,
        // a different billing period or an arbitrary first result on ambiguity.
        // A paid renewal for the same period also suppresses another payment.
        $matches = $service->invoices()
            ->whereIn('status', [...Invoice::OPEN_STATUSES, 'paid'])
            ->where('customer_id', $service->customer_id)
            ->where('kind', 'service')->where('currency_code', $service->currency_code)
            ->where('due_at', $deadline)
            ->where('issued_at', '>=', $service->activated_at)
            ->whereDoesntHave('items', fn ($items) => $items->where('marketing_context->operation', '!=', 'renewal'))
            ->limit(2)->get();

        $invoice = $matches->count() === 1 ? $matches->first() : null;

        return $invoice && ! $invoice->paid_at && $invoice->isPayable() ? $invoice : null;
    }

    public static function kind(Service $service, ?CloudInstance $instance = null): ?string
    {
        // A renewal hold is neither a failed order nor a server still being built.
        if ($instance?->provider === 'aeza' && $service->provision_status === 'done'
            && ($service->status === 'suspended' || ($service->status === 'active'
                && data_get($instance->meta, 'provider_lifecycle_review.reason') === 'expired'))) {
            return 'suspended';
        }

        if (! $service->isCloud() || $service->isDead() || $service->provision_status !== 'failed') {
            return null;
        }

        if ($instance?->isDelivered()) {
            return null;
        }

        // An existing resource/receipt or an ambiguous failure must be reconciled
        // by support. Do not encourage another purchase after a timeout.
        if (blank($instance?->provider_ref)
            && preg_match('/\[resource_unavailable\]/i', (string) $service->provision_error) === 1) {
            return 'capacity';
        }

        return 'review';
    }
}
