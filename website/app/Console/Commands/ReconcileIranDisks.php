<?php

namespace App\Console\Commands;

use App\Models\IranDiskOrder;
use App\Services\Cloud\IranDiskSales;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReconcileIranDisks extends Command
{
    protected $signature = 'cloud:iran-disk-reconcile';
    protected $description = 'Verify paid storage, reverse unconfirmed orders and flag expiry for manual handling';

    public function handle(IranDiskSales $sales): int
    {
        if (! IranDiskSales::installed()) {
            return self::SUCCESS;
        }
        $lock = Cache::lock('cloud:iran-disk:lock', 300);
        if (! $lock->get()) {
            return self::SUCCESS;
        }
        try {
            $deadline = time() + 180;
            $processed = 0;
            $failure = false;
            $rows = IranDiskOrder::whereIn('state', ['queued', ...IranDiskOrder::PENDING])
                ->orderByRaw('CASE WHEN checked_at IS NULL THEN 0 ELSE 1 END')
                ->orderBy('checked_at')->orderBy('id')->limit(100)->get();
            foreach ($rows as $row) {
                if (time() >= $deadline) {
                    break;
                }
                try {
                    $sales->reconcile($row);
                    $processed++;
                } catch (\Throwable $e) {
                    Log::warning('Storage order awaiting reconciliation', ['order' => $row->id, 'type' => $e::class]);
                    $failure = true;
                } finally {
                    IranDiskOrder::whereKey($row->id)->update(['checked_at' => now()]);
                }
            }

            // No silent renewal, data deletion, or disconnection on expiry.
            IranDiskOrder::where('state', 'active')->where('paid_until', '<=', now()->addDays(3))
                ->where(fn ($q) => $q->whereNull('alerted_at')->orWhere('paid_until', '<=', now()))
                ->chunkById(100, function ($batch) {
                    foreach ($batch as $row) {
                        $expired = $row->paid_until->isPast();
                        $changed = IranDiskOrder::whereKey($row->id)->where('state', 'active')
                            ->where('paid_until', $row->paid_until)
                            ->update(['alerted_at' => now(), 'state' => $expired ? 'expired_review' : 'active']);
                        if ($changed) {
                            Log::warning('Storage term requires manual review', ['order' => $row->id, 'expired' => $expired]);
                        }
                    }
                });
            $this->info('Processed '.$processed.' of '.$rows->count().' pending storage orders.');
            if ($failure || $processed < $rows->count() || $rows->count() >= 100) {
                Cache::forget(IranDiskSales::HEARTBEAT);
                return self::FAILURE;
            }
            Cache::put(IranDiskSales::HEARTBEAT, now()->timestamp, 900);
            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
