<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\IranEdgeOrder;
use App\Services\Cloud\IranEdgeSales;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReconcileIranEdge extends Command
{
    protected $signature = 'cloud:iran-edge-reconcile {--review : Show only order numbers requiring review}';
    protected $description = 'Verify prepaid services, reverse unconfirmed charges and hold expired access';

    public function handle(IranEdgeSales $sales): int
    {
        if (! IranEdgeSales::installed()) {
            return self::SUCCESS;
        }
        if ($this->option('review')) {
            $orders = IranEdgeOrder::whereIn('state', [...IranEdgeOrder::REVIEW, 'expiring'])
                ->orWhere(fn ($q) => $q->whereIn('state', IranEdgeOrder::PENDING)
                    ->where('created_at', '<=', now()->subMinutes(30)))
                ->orWhere(fn ($q) => $q->where('state', 'active')->where('paid_until', '<=', now()->addDays(3)))
                ->orderBy('id')->get(['id', 'sku', 'state', 'paid_until']);
            $this->table(['Order', 'Service', 'State', 'Term end'], $orders->toArray());
            return self::SUCCESS;
        }

        $lock = Cache::lock('cloud:iran-edge:lock', 240);
        if (! $lock->get()) {
            return self::SUCCESS;
        }
        try {
            $deadline = time() + 85;
            $failed = [];
            try {
                \App\Services\Cloud\IranObjectsApi::purgeStaleUploads();
            } catch (\Throwable) {
                $failed['objects'] = true;
                Log::warning('Private upload cleanup failed. Check transfer directory access.');
            }
            $uncertain = IranEdgeOrder::where('state', 'expiring')->where('checked_at', '<=', now()->subMinutes(10))
                ->update(['state' => 'expired_review', 'alerted_at' => now()]);
            if ($uncertain) {
                Log::error('Cloud expiry interrupted. Review outstanding holds.', ['count' => $uncertain]);
            }
            $rows = IranEdgeOrder::whereIn('state', IranEdgeOrder::PENDING)
                ->orWhere(fn ($q) => $q->where('state', 'active')->where('paid_until', '<=', now()))
                ->orderByRaw('CASE WHEN checked_at IS NULL THEN 0 ELSE 1 END')
                ->orderBy('checked_at')->orderBy('id')->limit(100)->get();
            foreach ($rows as $order) {
                if (time() >= $deadline) {
                    Cache::forget(IranEdgeSales::HEARTBEAT);
                    return self::FAILURE;
                }
                try {
                    if ($order->state === 'active') {
                        $sales->expire($order);
                    } else {
                        $sales->reconcile($order);
                    }
                } catch (\Throwable $e) {
                    $failed[$order->sku] = true;
                    Log::warning('Cloud order requires another check.', ['order' => $order->id, 'type' => $e::class]);
                } finally {
                    IranEdgeOrder::whereKey($order->id)->update(['checked_at' => now()]);
                }
            }
            foreach (IranEdgeSales::SKUS as $sku) {
                $key = IranEdgeSales::HEARTBEAT.':paused:'.$sku;
                if (isset($failed[$sku])) {
                    Cache::put($key, true, 600);
                } else {
                    Cache::forget($key);
                }
            }
            if ($rows->count() >= 100) {
                Cache::forget(IranEdgeSales::HEARTBEAT);
                return self::FAILURE;
            }
            Cache::put(IranEdgeSales::HEARTBEAT, now()->timestamp, 300);
            return $failed ? self::FAILURE : self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
