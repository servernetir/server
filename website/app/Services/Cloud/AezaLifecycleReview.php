<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\Service;
use App\Support\ErrorTracker;
use Illuminate\Support\Facades\DB;

/** Supplier observations are evidence, never a new billing/renewal instruction. */
class AezaLifecycleReview
{
    public function observe(CloudInstance $instance, array $snapshot): ?array
    {
        if ($instance->provider !== 'aeza') { return null; }
        if (($snapshot['identity_error'] ?? false) === true) {
            return $this->identityFailure();
        }
        if (! ($snapshot['ok'] ?? false) || data_get($snapshot, 'raw.identity_verified') !== true) {
            return $instance->service ? self::forService($instance->service) : null;
        }
        $raw = (array) ($snapshot['raw'] ?? []);
        $expectedRef = (string) $instance->provider_ref;
        $expectedServiceId = $instance->service_id;
        if (blank($expectedRef) || str_starts_with($expectedRef, 'order:')
            || ($raw['resource_ref'] ?? null) !== $expectedRef) {
            return $this->identityFailure();
        }
        return DB::transaction(function () use ($instance, $snapshot, $raw, $expectedRef, $expectedServiceId) {
            // Lock in the same order as the closed-resource audit. A late response
            // cannot overwrite a resource or service that was remapped during GET.
            $service = Service::whereKey($expectedServiceId)->lockForUpdate()->first();
            $current = CloudInstance::whereKey($instance->id)->lockForUpdate()->first();
            if (! $service || ! $current || $current->provider !== 'aeza'
                || (string) $current->provider_ref !== $expectedRef
                || (string) $current->service_id !== (string) $expectedServiceId) {
                return $this->identityFailure();
            }
            $meta = (array) $current->meta;
            // Do not let a slower response replace a newer read of the same resource.
            if (data_get($meta, 'provider_billing_observation.observed_at')
                !== data_get($instance->meta, 'provider_billing_observation.observed_at')) {
                return $this->identityFailure();
            }
            $upstream = $raw['current_status'] ?? $raw['status'] ?? null;
            $waiting = is_string($upstream) && strtolower(trim($upstream)) === 'prolong_wait';
            $reason = ($snapshot['status'] ?? null) === 'deleted' ? 'deleted' : ($waiting ? 'expired' : null);
            $meta['provider_billing_observation'] = [
                'resource_ref' => $expectedRef,
                'expires_at' => $raw['expires_at'] ?? null,
                'auto_prolong' => $raw['auto_prolong'] ?? null,
                'observed_at' => now()->toISOString(),
            ];
            if ($reason === null) {
                if (! in_array($snapshot['status'] ?? null, ['running', 'off'], true)) {
                    return self::forService($service);
                }
                $fields = [];
                if (isset($meta['provider_lifecycle_review']['message'])
                    && $current->last_error === $meta['provider_lifecycle_review']['message']) {
                    $fields['last_error'] = null;
                }
                unset($meta['provider_lifecycle_review']);
                $current->update(['meta' => $meta] + $fields);
                \App\Services\Billing\RenewalTerms::alignRenewal($service, $current);
                $instance->setRawAttributes($current->getAttributes(), true);
                return null;
            }
            $message = $reason === 'deleted'
                ? 'منبع سرویس نزد زیرساخت حذف‌شده است؛ بازیابی یا تمدید نیازمند بررسی است.'
                : 'زیرساخت سرویس را تا زمان تمدید معلق کرده است. وضعیت پرداخت مشتری را جداگانه بررسی کنید.';
            $review = [
                'reason' => $reason, 'message' => $message,
                'first_observed_at' => data_get($meta, 'provider_lifecycle_review.first_observed_at')
                    ?? now()->toIso8601String(),
                'observed_at' => now()->toIso8601String(),
            ];
            // Access is suspended even when the supplier and customer terms differ.
            // Power remains unknown. Never confirm a power command or change a paid term.
            // The existing paid restoration flow must verify access before reactivation.
            if ($reason === 'expired' && $service->status === 'active'
                && $service->provision_status === 'done' && ! $service->cancelled_at
                && ! $service->isInternalInfrastructure()) {
                $service->status = 'suspended';
                // An hourly timestamp belongs to the wallet hold/deletion workflow only.
                if (! $service->isHourly() && $service->isRecurring()
                    && empty($service->provision_meta['staff_suspend'])) {
                    $service->suspended_at ??= now();
                }
                $service->save();
            }
            $meta['provider_lifecycle_review'] = $review;
            if ($reason === 'deleted') { $meta['provider_deleted_verified_at'] = $review['observed_at']; }
            $current->update(['meta' => $meta, 'status' => $reason === 'deleted' ? 'deleted' : 'unknown',
                'last_error' => $message, 'synced_at' => now()]);
            $instance->setRawAttributes($current->getAttributes(), true);
            if (! $service->isDead()) {
                ErrorTracker::noteOnce('provision', $message, 86400,
                    ['service' => $instance->service_id, 'instance' => $instance->id, 'reason' => $reason]);
            }
            return $review;
        });
    }

    private function identityFailure(): array
    {
        // Ephemeral failure: do not replace durable lifecycle evidence or defer
        // billing retries for six hours on an incomplete/stale response.
        return ['reason' => 'identity_unverified',
            'message' => 'هویت فعلی منبع با پاسخ زیرساخت تطبیق ندارد؛ عملیات انجام نشد.'];
    }

    public static function forService(Service $service): ?array
    {
        $instance = CloudInstance::where('service_id', $service->id)->where('provider', 'aeza')->first();
        $review = data_get($instance?->meta, 'provider_lifecycle_review');
        return is_array($review) && in_array($review['reason'] ?? null, ['deleted', 'expired'], true)
            ? $review : null;
    }
}
