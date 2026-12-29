<?php

namespace App\Console\Commands;

use App\Models\CloudPlan;
use App\Services\Cloud\CatalogRefreshRequests;
use App\Services\Cloud\CloudCatalogSync;
use App\Services\Cloud\CloudPricingSnapshot;
use App\Services\Cloud\RobotGpuCatalog;
use App\Services\Cloud\RobotGpuSales;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class ProcessCatalogRefresh extends Command
{
    protected $signature = 'cloud:refresh-requested';

    protected $description = 'Process the catalog refresh requested from the admin panel outside the HTTP request';

    public function handle(CatalogRefreshRequests $requests, CloudCatalogSync $sync): int
    {
        $state = $requests->process($sync);
        $this->line('Catalog refresh: '.$state);

        // A pricing edit invalidates the signed GPU quotes immediately. Use the
        // existing minute worker to refresh just those products, never an order.
        // Queued admin work takes priority. The hourly refresh owns minute 35.
        if ($state === 'idle' && now()->minute !== 35 && $this->gpuPricesChanged()) {
            // This command acquires the shared catalog lock and defers if busy.
            return $this->call('cloud:sync-dedicated-gpu');
        }

        return in_array($state, ['failed', 'partial', 'unavailable'], true) ? self::FAILURE : self::SUCCESS;
    }

    private function gpuPricesChanged(): bool
    {
        if (! RobotGpuSales::paidContractInstalled() || ! Schema::hasTable('settings')
            || ! Schema::hasColumn('cloud_plans', 'network_terms')
            || ! app(CloudPricingSnapshot::class)->current('hetzner-robot')) {
            return false;
        }

        $proof = app(RobotGpuSales::class)->pricingProof();

        return $proof !== '' && CloudPlan::where('provider', 'hetzner-robot')
            ->whereIn('provider_ref', RobotGpuCatalog::ids())->where('is_active', true)
            ->where('network_terms->contract', RobotGpuCatalog::CONTRACT)
            ->where('network_terms->pricing_proof', '!=', $proof)->exists();
    }
}
