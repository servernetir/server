<?php

namespace App\Console\Commands;

use App\Models\{CloudPlan, Setting};
use App\Services\Cloud\{CatalogRefreshBusy, CloudCatalogRepricer, CloudCatalogSync, CloudManager, CloudPricingSnapshot};
use App\Services\ExchangeRate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/** Retry catalogue/price reads only. Never create, renew, power or charge a service. */
class RecoverCloudSales extends Command
{
    protected $signature = 'cloud:recover-sales';
    protected $description = 'Recover failed cloud quotes with independent, bounded retry intervals';
    public const STATE_KEY = 'cloud_sales_recovery_v1';
    // Owner rule (2026-12-09): a failed supplier catalogue keeps being retried
    // until it is read again; the wait is capped at 30 minutes, never hours.
    private const DELAYS = [300, 900, 1800];

    // Cloud fallback lasts 48h, while AI rejects rates after 24h.
    // Retry a missed six-hour publication after one hour of grace.
    private function needsPublication(ExchangeRate $fx): bool
    {
        if (! config('services.exchange.enabled', true)) { return false; }
        foreach (['USD', 'EUR', 'USDT'] as $currency) {
            $at = $fx->current($currency)['at'] ?? null;
            if (! $at || \Illuminate\Support\Carbon::parse($at)->lte(now()->subHours(7))) {
                return true;
            }
        }
        return false;
    }

    public function handle(CloudCatalogSync $catalog, CloudPricingSnapshot $snapshot, CloudManager $manager, ExchangeRate $fx): int
    {
        $lock = Cache::lock('cloud:sales-recovery', 1800);
        if (! $lock->get()) { return self::SUCCESS; }
        try {
            $state = json_decode((string) Setting::get(self::STATE_KEY, '{}'), true);
            $state = is_array($state) ? $state : [];
            if ($this->needsPublication($fx) || $snapshot->rates() === null || (Setting::get('vpstc_currency') === 'TRY' && $fx->toToman('TRY') === null)) {
                $attemptedFx = $this->due($state, 'fx');
                $this->attempt($state, 'fx', function () use ($snapshot, $fx): bool {
                    $this->call('fx:dollar');
                    return ! $this->needsPublication($fx) && $snapshot->current()
                        && (Setting::get('vpstc_currency') !== 'TRY' || $fx->toToman('TRY') !== null);
                });
                // Do not immediately reacquire the catalogue lock for supplier work.
                if ($attemptedFx) { return self::SUCCESS; }
            } else { unset($state['fx']); }
            if (! $snapshot->current()) {
                // A stale global signature with valid rates needs coordinated repricing.
                if ($snapshot->rates() !== null) {
                    $this->attempt($state, 'prices', function () use ($catalog, $snapshot): bool {
                        $catalog->reprice();
                        return $snapshot->current();
                    });
                }
                if (! $snapshot->current()) { return self::SUCCESS; }
            } else { unset($state['prices']); }

            $excluded = array_merge($snapshot->excludedProviders(), CloudPricingSnapshot::pendingReads());
            $quarantined = CloudPlan::whereIn('id', \App\Services\Cloud\CatalogueQuarantineHealth::pendingIds(true))
                ->where('admin_disabled', false)->pluck('provider')->unique()->all();
            $budget = 2; // Avoid a catalogue storm; each supplier has its own next attempt.
            foreach ($manager->configured() as $provider => $driver) {
                if (CloudPlan::providerIsDisabled($provider)) { continue; }
                $plans = CloudPlan::where('provider', $provider)->where('admin_disabled', false);
                if (! $plans->exists()) { continue; }
                $needs = in_array($provider, $excluded, true) || in_array($provider, $quarantined, true)
                    || ! (clone $plans)->where('is_active', true)->exists();
                if (! $needs) { unset($state[$provider]); continue; }
                if ($budget <= 0 || ! $this->due($state, $provider)) { continue; }
                $budget--;
                $this->attempt($state, $provider, function () use ($catalog, $snapshot, $provider): bool {
                    $report = $catalog->sync($provider, preserveVerifiedOffers: true);
                    if (($report['providers'][$provider]['ok'] ?? false) !== true) { return false; }
                    // A successful catalogue read alone does not publish a usable quote.
                    app(CloudCatalogRepricer::class)->runForProvider($provider);
                    return ! in_array($provider, CloudPricingSnapshot::pendingReads(), true)
                        && $snapshot->current($provider)
                        && CloudPlan::where('provider', $provider)->sellable()->exists()
                        && ! CloudPlan::where('provider', $provider)->where('admin_disabled', false)
                            ->whereIn('id', \App\Services\Cloud\CatalogueQuarantineHealth::pendingIds())->exists();
                });
            }
            return self::SUCCESS;
        } finally {
            try {
                if (isset($state)) { Setting::put(self::STATE_KEY, json_encode($state, JSON_THROW_ON_ERROR)); }
            } finally { $lock->release(); }
        }
    }

    private function due(array $state, string $key): bool
    {
        return (int) ($state[$key]['next_at'] ?? 0) <= now()->timestamp;
    }

    private function attempt(array &$state, string $key, callable $operation): void
    {
        if (! $this->due($state, $key)) { return; }
        try {
            if ($operation()) { unset($state[$key]); $this->line($key.': recovered'); return; }
        } catch (CatalogRefreshBusy) {
            return; // Another accepted refresh owns the shared lease; do not consume an attempt.
        } catch (\Throwable $e) {
            // No raw supplier response, customer data or credentials in recovery state.
            $this->warn($key.': verification failed ('.$e::class.').');
        }
        $attempt = max(0, (int) ($state[$key]['attempts'] ?? 0)) + 1;
        $state[$key] = ['attempts' => $attempt, 'last_at' => now()->timestamp,
            'next_at' => now()->timestamp + self::DELAYS[min($attempt - 1, count(self::DELAYS) - 1)]];
        $this->line($key.': retry scheduled');
    }
}
