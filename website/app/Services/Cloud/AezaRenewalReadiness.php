<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\Invoice;
use App\Models\Service;
use Illuminate\Support\Carbon;

/** Preflight for new checkout attempts only. Incoming receipts are always reconciled. */
final class AezaRenewalReadiness
{
    /** No external call inside wallet or payment locks. */
    public static function inspect(Invoice $invoice): array|false
    {
        $binding = self::binding($invoice);
        if (! $binding) { return $binding; }
        try {
            if (($binding['provider'] ?? null) === 'vpstc') {
                $until = now()->timestamp + 30;
                return app(VpsTcRenewal::class)->checkoutReady($invoice, $binding)
                    && now()->timestamp < $until && $binding === self::binding($invoice)
                    ? ['binding' => $binding, 'until' => $until] : false;
            }
            $r = app(AezaClient::class)->serverStatus($binding['ref']);
            $raw = $r['raw'] ?? [];
            $end = $raw['expires_at'] ?? null;
            if (($r['ok'] ?? false) !== true || ($raw['identity_verified'] ?? false) !== true
                || ($raw['resource_ref'] ?? null) !== $binding['ref']
                || ! in_array($r['status'] ?? null, ['running', 'off'], true)
                || in_array(strtolower(trim((string) ($raw['current_status'] ?? ''))),
                    ['prolong_wait', 'deleted', 'expired', 'suspended'], true)
                || ! is_string($end) || ! preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(?:\.\d+)?(?:Z|[+-]\d\d:\d\d)$/D', $end)) {
                return false;
            }
            $until = min(now()->timestamp + 30, Carbon::parse($end)->timestamp);
            return $until > now()->timestamp && $binding === self::binding($invoice)
                ? ['binding' => $binding, 'until' => $until] : false;
        } catch (\Throwable) {
            return false;
        }
    }

    public static function stillMatches(Invoice $invoice, array|false $check): bool
    {
        if ($check === false) { return false; }
        if ($check === []) { return self::binding($invoice) === []; }
        return ($check['until'] ?? 0) > now()->timestamp
            && self::binding($invoice) === ($check['binding'] ?? null);
    }

    private static function binding(Invoice $invoice): array|false
    {
        if ($invoice->kind !== 'service' || ! $invoice->service_id) { return []; }
        $service = Service::find($invoice->service_id);
        if ($service && ! $service->activated_at && $service->cloudPlan?->provider === 'vpstc'
            && ! ManagedN8nCatalog::handles($service)) {
            try {
                return app(VpsTcRenewal::class)->firstOrderBinding($invoice, $service);
            } catch (\Throwable) {
                return false;
            }
        }
        if (! $service || ! $service->activated_at || $service->isHourly() || ! $service->isRecurring()) { return []; }
        $instances = CloudInstance::where('service_id', $service->id)->limit(2)->get();
        $vm = $instances->first();
        if ($instances->contains('provider', 'vpstc') || $service->cloudPlan?->provider === 'vpstc') {
            if (ManagedN8nCatalog::handles($service)) { return []; }
            if ($instances->count() !== 1 || $vm->provider !== 'vpstc') { return false; }
            try {
                return app(VpsTcRenewal::class)->checkoutBinding($invoice, $service, $vm);
            } catch (\Throwable) {
                return false;
            }
        }
        if (! $instances->contains('provider', 'aeza') && $service->cloudPlan?->provider !== 'aeza') { return []; }
        if ($instances->count() !== 1 || $vm->provider !== 'aeza' || $service->isDead()
            || ! in_array($service->status, ['active', 'suspended'], true)
            || $service->customer_id != $invoice->customer_id || $service->currency_code !== $invoice->currency_code
            || $vm->status === 'deleted' || data_get($vm->meta, 'provider_lifecycle_review.reason') === 'deleted'
            || blank($vm->provider_ref) || str_starts_with((string) $vm->provider_ref, 'order:')
            || CloudInstance::where('provider', 'aeza')->where('provider_ref', $vm->provider_ref)->count() !== 1) {
            return false;
        }
        return ['service' => $service->id, 'instance' => $vm->id, 'ref' => (string) $vm->provider_ref,
            'invoice' => $invoice->id, 'owner' => $service->customer_id, 'due' => $invoice->due(),
            'currency' => $invoice->currency_code, 'status' => $invoice->status, 'term' => $service->next_due_at?->toDateString()];
    }
}
