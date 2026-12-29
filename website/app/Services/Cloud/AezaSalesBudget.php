<?php

namespace App\Services\Cloud;

use App\Models\{CloudPlan, Setting};
use Illuminate\Database\Eloquent\Builder;

/** A single supplier wallet shared by all ordering workers on the application host. */
final class AezaSalesBudget
{
    public const KEY = 'aeza_sales_budget_v1';

    public static function enabled(): bool
    {
        return Setting::get(self::KEY) === '1';
    }

    private static function path(string $name): string
    {
        return storage_path('app/private/aeza-sales-v1/'.$name.'.json');
    }

    // Mirrors the catalogue surcharge. The supplier debits the net amount, not the funding fee.
    public static function ceiling(?int $live = null): int
    {
        $path = self::path('budget');
        clearstatcache(true, self::path('pending'));
        if (is_file(self::path('pending')) || !is_readable($path)) { return 0; }
        $b = json_decode((string) @file_get_contents($path), true);
        if (($b['ok'] ?? null) !== true || !is_int($b['at'] ?? null) || $b['at'] > time()
            || time() - $b['at'] > 660 || !is_int($b['balance'] ?? null)
            || !is_int($b['reserve'] ?? null) || $b['reserve'] < 1) { return 0; }
        $free = min($b['balance'], $live ?? $b['balance']) - $b['reserve'];
        return $free > 0 ? (int) ceil(app(CloudPricing::class)->costWithFee($free, 'aeza')) : 0;
    }

    public static function restrict(Builder $query): void
    {
        if (!self::enabled()) { return; }
        $cap = self::ceiling();
        $query->where(fn ($q) => $q->where('provider', '!=', 'aeza')
            ->orWhere(fn ($a) => $a->where('provider', 'aeza')
                ->whereNull('cost_hour_eur_micro')->where('location_code', 'not like', '%promo%')
                ->where(fn ($s) => $s->whereNull('setup_eur_cents')->orWhere('setup_eur_cents', 0))
                ->whereBetween('cost_eur_cents', [1, $cap])));
    }

    public static function blocked(CloudPlan $plan): bool
    {
        return $plan->provider === 'aeza' && self::enabled()
            && ($plan->cost_hour_eur_micro !== null || (int) $plan->setup_eur_cents !== 0
                || str_contains(strtolower((string) $plan->location_code), 'promo')
                || $plan->cost_eur_cents < 1 || $plan->cost_eur_cents > self::ceiling());
    }


    public static function claim(array $spec, array $catalog, array $account): bool
    {
        $cash = $account['body']['balance'] ?? null;
        if (($account['ok'] ?? false) !== true || ($account['body']['currency'] ?? '') !== 'EUR'
            || !is_int($cash) || ($spec['term'] ?? '') !== 'month'
            || !preg_match('/^sn-svc-([1-9][0-9]*)$/D', $spec['name'] ?? '', $m)
            || ($catalog['ok'] ?? false) !== true) { return false; }
        $ref = (string) ($spec['plan_ref'] ?? '');
        $rows = array_values(array_filter($catalog['plans'] ?? [],
            fn ($row) => (string) ($row['provider_ref'] ?? '') === $ref));
        $cost = $spec['max_cost_eur_cents'] ?? 0;
        if (count($rows) !== 1 || ($rows[0]['in_stock'] ?? false) !== true
            || !is_int($cost) || $cost <= 0 || $cost !== ($rows[0]['cost_eur_cents'] ?? null)
            || $cost > self::ceiling($cash)) { return false; }
        foreach (['vcpu','ram_mb','disk_gb'] as $key) {
            if (empty($spec[$key]) || (int) $spec[$key] !== (int) ($rows[0][$key] ?? 0)) { return false; }
        }
        if (!CloudPlan::sellable()->whereProvider('aeza')->where('provider_ref', $ref)
            ->where('cost_eur_cents', $cost)->exists()) { return false; }

        // Exclusive durable claim. Even on a timeout, wait for an independent verified
        // service + corresponding debit. No TTL reopens an ambiguous purchase.
        $file = self::path('pending');
        $stream = @fopen($file, 'x');
        if (!$stream) { return false; }
        try {
            $data = json_encode(['id'=>(int) $m[1], 'cash'=>$cash, 'at'=>time()], JSON_THROW_ON_ERROR);
            return fwrite($stream, $data) === strlen($data) && fflush($stream) && fsync($stream);
        } finally { fclose($stream); }
    }
}
