<?php

namespace App\Services\Cloud;

use App\Models\{ActivityLog, CloudInstance, Service, Ticket};
use App\Support\ErrorTracker;
use Illuminate\Support\Facades\{Cache, DB};

/** Only cancelled capacity timeouts which never delivered a billable GPU. */
final class UnfulfilledGpuCleanup
{
    public function __construct(private SaladClient $provider) {}

    public function run(): void
    {
        if (! config('gpu_idle.enabled') || ! config('gpu_idle.enforce')) { return; }
        $cursor = (int) Cache::get('gpu:unfulfilled:cursor', 0);
        $batch = CloudInstance::where('provider', 'salad')->where('status', 'off')
            ->whereNotNull('provider_ref')->whereNull('ready_notified_at')
            ->whereHas('service', fn ($q) => $q->where('status', 'cancelled')
                ->where('cancelled_at', '<=', now()->subHours(GpuIdleRetention::HOURS))
                ->where('provision_meta->gpu_capacity_order->closed_reason', 'timeout'))
            ->where('id', '>', $cursor)->orderBy('id')->limit(5)->get();
        foreach ($batch as $vm) {
            Cache::lock('cloud-power:'.$vm->service_id, 300)->get(fn () => $this->consider($vm));
            Cache::put('gpu:unfulfilled:cursor', $vm->id, 86400);
        }
        if ($batch->count() < 5) { Cache::forget('gpu:unfulfilled:cursor'); }
    }

    private function eligible(?Service $s, CloudInstance $vm): bool
    {
        if (! $s || $s->status !== 'cancelled' || $s->provision_status !== 'none'
            || ! $s->cancelled_at || $s->cancelled_at->gt(now()->subHours(GpuIdleRetention::HOURS))
            || ! $s->isHourly() || ! $s->cloudPlan?->is_interruptible || $s->cloudPlan->provider !== 'salad'
            || $s->isInternalInfrastructure() || $s->hourlyBillingHeld() || $s->hold_reserve_irt != 0
            || $s->pendingManualAction() || ! empty($s->provision_meta['staff_suspend'])
            || $vm->service_id != $s->id || $vm->status !== 'off' || $vm->provider !== 'salad'
            || $vm->provider_ref !== 'sn-svc-'.$s->id || ! $vm->isGpuApp() || $vm->ready_notified_at
            || ! empty($s->provision_meta['gpu_first_ready_at']) || ! empty($vm->meta['gpu_first_ready_at'])
            || isset($vm->meta['lifecycle_pending']) || isset($vm->meta['release_pending'])
            || isset($vm->meta['timeout_release']) || isset($s->provision_meta['gpu_idle_retention'])) {
            return false;
        }
        $order = $s->provision_meta['gpu_capacity_order'] ?? [];
        return ($order['state'] ?? null) === 'closed' && ($order['closed_reason'] ?? null) === 'timeout'
            && ($order['charge_pending'] ?? null) === false && ($order['stop_pending'] ?? null) === false
            && ! isset($order['charged_at']) && ! $s->invoices()->exists()
            && ! DB::table('credit_ledger')->where('customer_id', $s->customer_id)->where('source_id', $s->id)->exists()
            && ! Ticket::where('customer_id', $s->customer_id)->where('status', '!=', 'closed')->exists()
            && ! DB::table('customer_api_operations')->where('service_id', $s->id)
                ->whereIn('state', ['processing', 'uncertain'])->exists()
            && CloudInstance::where('service_id', $s->id)->count() === 1
            && CloudInstance::where('provider', 'salad')->where('provider_ref', $vm->provider_ref)->count() === 1;
    }

    private function consider(CloudInstance $vm): void
    {
        if (! $this->eligible($vm->service, $vm)) { return; }
        $proof = $this->provider->unfulfilledProof($vm);
        $stop = SaladIdleProof::date($proof['stopped_at'] ?? null);
        if (! $stop || $stop->addHours(GpuIdleRetention::HOURS)->gt(now())
            || $this->provider->gpuIdleReleaseState($vm->provider_ref, $proof['run']) !== 'stopped_match') {
            return;
        }
        $service = DB::transaction(function () use ($vm, $proof) {
            $s = Service::whereKey($vm->service_id)->lockForUpdate()->first();
            $v = CloudInstance::whereKey($vm->id)->lockForUpdate()->first();
            if (! $v || $v->provider_ref !== $vm->provider_ref || $s?->customer_id !== $vm->service->customer_id
                || ! $this->eligible($s, $v)) { return null; }
            $meta = (array) $v->meta;
            $meta['timeout_release'] = ['run' => $proof['run'], 'requested_at' => now()->toISOString()];
            $v->update(['meta' => $meta]);
            return $s;
        });
        if (! $service) { return; }
        // One submission only. The independent closed audit confirms removal.
        $sent = $this->provider->deleteServer($vm->provider_ref);
        ActivityLog::forService($service, 'timeout_release', 'GPU timeout cleanup submitted for confirmation.', 'system');
        if (! ($sent['ok'] ?? false)) {
            ErrorTracker::noteOnce('cloud', 'GPU timeout release unconfirmed #'.$service->id, 86400);
        }
    }
}
