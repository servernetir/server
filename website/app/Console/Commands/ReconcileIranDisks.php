<?php

namespace App\Console\Commands;

use App\Models\IranDiskOrder;
use App\Models\Service;
use App\Services\Cloud\IranDiskSales;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReconcileIranDisks extends Command
{
    protected $signature = 'cloud:iran-disk-reconcile {--review : List unresolved orders without writes or provider calls}';
    protected $description = 'Verify paid storage, reverse unconfirmed orders and flag expiry for manual handling';

    public function handle(IranDiskSales $sales): int
    {
        if (! IranDiskSales::installed()) {
            return self::SUCCESS;
        }
        if ($this->option('review')) {
            $rows = IranDiskOrder::query()
                ->whereIn('state', ['refunded_review', 'expired_review', 'server_review'])
                ->orWhere(fn ($q) => $q->where('state', 'active')->where('paid_until', '<=', now()->addDays(3)))
                ->orWhere(fn ($q) => $q->whereIn('state', ['queued', ...IranDiskOrder::PENDING])
                    ->where('created_at', '<=', now()->subMinutes(30)))
                ->orderBy('id')->get(['id', 'service_id', 'state', 'paid_until']);
            $this->table(['Order', 'Service', 'State', 'Term end (UTC)'], $rows->toArray());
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
                } catch (\Throwable $e) {
                    Log::warning('Storage order awaiting reconciliation', ['order' => $row->id, 'type' => $e::class]);
                    $failure = true;
                } finally {
                    $processed++;
                    IranDiskOrder::whereKey($row->id)->update(['checked_at' => now()]);
                }
            }

            // The disk can keep incurring costs even if the VM disappears. Never transfer its
            // billing or operator-managed recovery rights to a subsequent owner of the service.
            IranDiskOrder::where('state', 'active')->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('services as s')
                    ->join('cloud_instances as v', 's.id', '=', 'v.service_id')
                    ->whereColumn('s.id', 'iran_disk_orders.service_id')
                    ->whereColumn('s.customer_id', 'iran_disk_orders.customer_id')
                    ->whereNotIn('s.status', Service::DEAD_STATUSES)
                    ->whereColumn('v.id', 'iran_disk_orders.instance_id')
                    ->whereColumn('v.provider_ref', 'iran_disk_orders.server_ref')
                    ->where('v.provider', 'arvan')->where('v.status', '!=', 'deleted');
            })->chunkById(100, function ($batch) {
                foreach ($batch as $row) {
                    if (IranDiskOrder::whereKey($row->id)->where('state', 'active')
                        ->where('paid_until', $row->paid_until)
                        ->update(['state' => 'server_review', 'alerted_at' => now()])) {
                        Log::error('Storage owner or server changed. Manual review required.', ['order' => $row->id]);
                    }
                }
            });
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
