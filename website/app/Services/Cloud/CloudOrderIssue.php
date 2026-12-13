<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\Service;

/** Customer presentation only: never retry, cancel, refund or contact a provider. */
final class CloudOrderIssue
{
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
