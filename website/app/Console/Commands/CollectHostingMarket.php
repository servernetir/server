<?php

namespace App\Console\Commands;

use App\Services\HostingMarket\MarketReports;
use App\Services\HostingMarket\MarketSources;
use Illuminate\Console\Command;

class CollectHostingMarket extends Command
{
    protected $signature = 'hosting:market {--now : Collect immediately if no worker holds the lock}';
    protected $description = 'Collect public hosting tariffs for the administrator report, without repricing';

    public function handle(MarketReports $reports, MarketSources $sources): int
    {
        $done = $reports->run($sources, (bool) $this->option('now'));
        $this->info($done ? $reports->state()['status'] : 'idle');
        return self::SUCCESS;
    }
}
