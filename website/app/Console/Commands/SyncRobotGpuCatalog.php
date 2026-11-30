<?php

namespace App\Console\Commands;

use App\Services\Cloud\CatalogRefreshBusy;
use App\Services\Cloud\CloudCatalogSync;
use Illuminate\Console\Command;

class SyncRobotGpuCatalog extends Command
{
    protected $signature = 'cloud:sync-dedicated-gpu {--check : Read-only account/product preflight; do not write plans}';
    protected $description = 'Read and refresh verified dedicated GPU prices, specifications and location availability';

    public function handle(CloudCatalogSync $catalog): int
    {
        if ($this->option('check')) {
            $driver = app(\App\Services\Cloud\HetznerRobotClient::class);
            $result = $driver->fetchDedicatedGpuCatalog();
            if (! ($result['ok'] ?? false)) {
                $this->error('Dedicated GPU account currency or product catalogue could not be verified.');
                return self::FAILURE;
            }
            $pricing = app(\App\Services\Cloud\CloudPricing::class);
            $this->table(['SKU', 'Location', '31-day cost (EUR cents)', 'Setup cost (EUR cents)', 'Monthly sale (IRT)', 'OS options'],
                array_map(fn ($row) => [
                    $row['provider_ref'], $row['provider_location'], $row['cost_eur_cents'], $row['setup_eur_cents'],
                    $pricing->priceFor($row['cost_eur_cents'], 'hetzner-robot')['irt'],
                    count($row['network_terms']['os_refs']),
                ], $result['plans']));
            $native = count(array_filter($result['plans'], fn ($row) => data_get($row, 'network_terms.delivery_ready') === true));
            $this->line('Verified quotes: '.count($result['plans']).'; native Linux delivery candidates: '.$native.'. No order or catalog write performed.');
            return $result['plans'] !== [] ? self::SUCCESS : self::FAILURE;
        }
        try {
            $result = $catalog->syncRobotGpu();
        } catch (CatalogRefreshBusy) {
            $this->warn('Catalog refresh already running; skipped.');
            return self::SUCCESS;
        }
        $this->line('Dedicated GPU: '.($result['ok'] ? 'verified' : 'unavailable').'; '.(int) $result['plans'].' offers.');
        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
