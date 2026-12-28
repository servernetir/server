<?php

namespace App\Services\Billing;

use App\Models\{Invoice, Service};
use App\Support\ErrorTracker;
use Illuminate\Support\Facades\{Cache, DB};
use Throwable;

final class RcWorker
{
    public function __construct(private RcGateway $gateway) {}

    public function run(): void
    {
        if (!RcCatalog::enabled()) return;
        Cache::lock('rclicense.worker', 600)->get(function () {
            // Recheck well before the 15-minute verdict expires. Waiting for expiry closed online
            // sales for a minute or more every cycle, and longer after one failed supplier reply.
            if (!Cache::has('rclicense.available') || !Cache::has('rclicense.checked')) {
                try {
                    Cache::put('rclicense.available', $this->gateway->inspect(), 900);
                    Cache::put('rclicense.checked', true, 600);
                } catch (Throwable) {
                    // The last verified verdict still holds until its own expiry; alert once sales stop.
                    if (!Cache::has('rclicense.available')) {
                        ErrorTracker::noteOnce('billing', 'License catalog unavailable. Check credentials and supplier rates.', 900, [], false);
                    }
                }
            }
            foreach (RcOrders::services()->whereIn('provision_meta->rc->state', ['paid','dispatching','invoice','review'])
                ->orderBy('id')->lazyById(50) as $service) {
                $job = RcOrders::job($service);
                if (in_array($job['state'], ['dispatching','review'], true)) {
                    if ($job['state'] === 'review' || $service->updated_at->lt(now()->subMinutes(5))) $this->alert($service->id);
                    continue;
                }
                if ($job['state'] === 'invoice') {
                    if (!Invoice::whereKey($job['invoice'])->where('status','paid')->exists()) continue;
                    DB::transaction(function () use ($service, $job) {
                        $invoice = Invoice::whereKey($job['invoice'])->lockForUpdate()->firstOrFail();
                        RcOrders::paid(Service::lockForUpdate()->findOrFail($service->id), $invoice);
                    });
                }
                try {
                    $this->dispatch($service->id);
                } catch (Throwable) {
                    // Only mark an unclaimed paid job as not sent. Never reset a dispatch fence.
                    DB::transaction(function () use ($service, $job) {
                        $locked = Service::lockForUpdate()->findOrFail($service->id);
                        $current = RcOrders::job($locked);
                        if ($current['state'] === 'paid' && $current['invoice'] === $job['invoice']) {
                            RcOrders::save($locked, ['state'=>'review','reason'=>'preflight'] + $current);
                        }
                    });
                    $this->alert($service->id);
                }
                break;
            }
        });
    }

    private function alert(int $id): void
    {
        ErrorTracker::noteOnce('billing', 'License requires supplier reconciliation #'.$id, 3600, [], false);
    }

    private function dispatch(int $id): void
    {
        $before = RcOrders::job(Service::findOrFail($id));
        if ($before['state'] !== 'paid') return;
        $this->gateway->preflight($before);
        $job = DB::transaction(function () use ($id, $before) {
            $invoice = Invoice::whereKey($before['invoice'])->lockForUpdate()->firstOrFail();
            $service = Service::lockForUpdate()->findOrFail($id);
            $current = RcOrders::job($service);
            if ($current !== $before || !RcCatalog::enabled()) return null;
            RcCatalog::check(RcOrders::matches($service, $invoice) && $invoice->status === 'paid'
                && (int) $invoice->paid === $current['total'] && $invoice->due() === 0
                && $service->customer?->status === 'active'
                && in_array($service->status, ['awaiting_provision','active','suspended'], true));
            $current['state'] = 'dispatching';
            $current['attempt'] = bin2hex(random_bytes(16));
            RcOrders::save($service, $current);
            return $current;
        });
        if (!$job) return;
        Cache::put('rclicense.available', max(0, (int) RcCatalog::available() - $job['cost']), 120);
        try {
            // Persisted dispatching fence survives process death. No automatic replay.
            $remote = $this->gateway->issue($job);
        } catch (Throwable) {
            $remote = null;
        }
        $ok = DB::transaction(function () use ($job, $id, $remote) {
            $invoice = Invoice::whereKey($job['invoice'])->lockForUpdate()->firstOrFail();
            $service = Service::lockForUpdate()->findOrFail($id);
            if (RcOrders::job($service) !== $job) return false;
            if (!$remote || !RcOrders::matches($service, $invoice) || $invoice->status !== 'paid'
                || $invoice->due() !== 0 || (int) $invoice->paid !== $job['total']) {
                RcOrders::save($service, ['state'=>'review'] + $job);
                return false;
            }
            RcOrders::save($service, ['state'=>'active', 'remote'=>$remote] + $job, [
                'price'=>$job['total'], 'status'=>'active', 'provision_status'=>'done',
                'next_due_at'=>substr($remote['expiry'], 0, 10), 'activated_at'=>$service->activated_at ?? now(),
                'provisioned_at'=>$service->provisioned_at ?? now(), 'reminder_stage'=>null,
                'suspended_at'=>null, 'grace_alert_at'=>null,
            ]);
            return true;
        });
        if (!$ok) $this->alert($id);
    }
}
