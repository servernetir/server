<?php

namespace App\Console\Commands;

use App\Models\{Setting, CloudPlan};
use App\Services\Cloud\{CloudManager, CloudProvisioner, CloudSalesHealth, CatalogueQuarantineHealth, InfrastructureAuxiliaryHealth, InfrastructureSettingsStatus};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use App\Support\ErrorTracker;

final class ArazInfraWatch extends Command
{
    public const KEY = 'araz_infra_watch_v1';
    protected $signature = 'araz:infra-watch {--fresh : Check all connections now}';
    protected $description = 'Check provider connections and supervise scoped catalogue recovery';

    public function handle(CloudManager $manager, InfrastructureSettingsStatus $status, InfrastructureAuxiliaryHealth $aux): int
    {
        $lock = Cache::lock('araz:infra-watch', 900);
        if (!$lock->get()) { return self::SUCCESS; }
        try {
            $last = json_decode((string) Setting::get(self::KEY), true);
            $checks = (array) ($last['checks'] ?? []);
            $now = now()->timestamp;
            $due = fn ($key) => $this->option('fresh') || ($checks[$key]['at'] ?? 0) > $now
                || $now - (int) ($checks[$key]['at'] ?? 0) >= (($checks[$key]['ok'] ?? false) ? 3600 : 900);
            $tested = [];
            foreach (array_keys(CloudManager::DRIVERS) as $key) {
                if (!$due($key)) { continue; }
                try {
                    $driver = $manager->driver($key);
                    if (!$driver?->isConfigured()) { unset($checks[$key]); continue; }
                    $hash = $status->fingerprint($key);
                    try { $ok = ($driver->testConnection()['ok'] ?? false) === true; }
                    catch (\Throwable) { $ok = false; }
                    $status->record($key, $ok, $hash);
                } catch (\Throwable) { $ok = false; }
                $checks[$key] = ['at'=>now()->timestamp, 'ok'=>$ok];
                $tested[] = $key;
            }
            if ($due('cloudflare') || $due('npm')) {
                try { $results = $aux->testConnections(); } catch (\Throwable) { $results = []; }
                foreach (['cloudflare','npm'] as $key) {
                    $checks[$key] = ['at'=>now()->timestamp, 'ok'=>($results[$key]['ok'] ?? false) === true];
                    $tested[] = $key;
                }
            }
            $issues = [];
            $rows = $status->rows();
            foreach ($rows as $key => $row) {
                if (!$row['checked_at'] || !($checks[$key]['ok'] ?? false)) { $issues[] = $key; }
            }
            foreach ($aux->rows() as $key => $row) {
                if ($row['state'] !== 'active' || ($key !== 'agent' && !($checks[$key]['ok'] ?? false))) {
                    $issues[] = $key;
                }
            }
            $partial = app(CatalogueQuarantineHealth::class)->snapshot();
            $holds = CloudPlan::where('is_active', true)->where('in_stock', true)->where('admin_disabled', true)
                ->where('admin_note', 'like', CloudProvisioner::QUARANTINE_PREFIX.'%')
                ->selectRaw('provider, count(*) as n')->groupBy('provider')->pluck('n','provider')->all();
            $sales = app(CloudSalesHealth::class)->snapshot();
            $summary = [];
            foreach ($rows as $key => $row) {
                $summary[$key] = ['offers'=>(int) ($sales[$key]['offers'] ?? 0),
                    'held'=>(int) ($holds[$key] ?? 0), 'retry'=>(int) ($partial[$key]['quarantined'] ?? 0)];
            }
            $recovery = json_decode((string) Setting::get(RecoverCloudSales::STATE_KEY), true);
            $stuck = [];
            foreach ((array) $recovery as $key => $attempt) {
                if (in_array($key, [...array_keys($rows), 'fx', 'prices'], true)
                    && (($attempt['attempts'] ?? 0) >= 3 || ($attempt['next_at'] ?? 0) < $now - 600)) {
                    $stuck[] = $key;
                }
            }
            $snapshot = ['at'=>now()->timestamp, 'checks'=>$checks, 'issues'=>$issues,
                'sales'=>$summary, 'stuck'=>$stuck, 'tested'=>$tested];
            Setting::put(self::KEY, json_encode($snapshot, JSON_THROW_ON_ERROR));
            $this->line(json_encode($snapshot, JSON_THROW_ON_ERROR));
            if ($issues || $stuck) {
                ErrorTracker::noteOnce('cloud', 'Araz infrastructure review: '.implode(',', array_unique([...$issues,...$stuck])), 3600);
                return self::FAILURE;
            }
            return self::SUCCESS;
        } finally { $lock->release(); }
    }
}
