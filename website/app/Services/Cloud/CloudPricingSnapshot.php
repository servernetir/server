<?php

namespace App\Services\Cloud;

use App\Models\Setting;
use App\Services\ExchangeRate;

/** A stored cloud quote is sellable only for the Navasan rates that priced it. */
class CloudPricingSnapshot
{
    public const KEY = 'cloud_pricing_navasan_snapshot';

    private const GRACE_SECONDS = 86400;

    public static function temporary(string $reason): bool
    {
        return in_array($reason, ['connection_failed', 'rate_limited', 'supplier_cost_read_failed'], true)
            || preg_match('/^upstream_http_5[0-9]{2}$/D', $reason) === 1;
    }

    public static function safeFailure(string $reason): string
    {
        return self::temporary($reason) || in_array($reason, ['authentication_failed', 'access_denied',
            'not_configured', 'account_currency_unverified', 'supplier_terms_changed', 'missing_quote'], true)
            ? $reason : 'invalid_quote';
    }

    /** The retry worker must see failed reads even while sales remain available. */
    public static function pendingReads(): array
    {
        $stored = json_decode((string) Setting::get(self::KEY, ''), true);
        return array_keys((array) ($stored['read_failed_at'] ?? []));
    }

    private function blocked(array $stored, string $provider): bool
    {
        if (! in_array($provider, (array) ($stored['excluded_providers'] ?? []), true)) { return false; }
        $at = $stored['read_failed_at'][$provider] ?? null;
        $now = now()->timestamp;
        return ! is_int($at) || $at <= 0 || $at > $now || $now - $at >= self::GRACE_SECONDS
            || ! self::temporary((string) ($stored['exclusion_reasons'][$provider] ?? ''));
    }

    /** Never start a clock from an unpriced, quarantined or expired supplier. */
    private function firstFailure(array $stored, string $provider, string $reason): ?int
    {
        if (! self::temporary($reason) || ($stored['source'] ?? null) !== 'navasan.net'
            || ($stored['rates'] ?? null) !== $this->rates() || ! is_array($stored['rates'] ?? null)
            || ! $this->validPlanExclusions($stored['excluded_plans'] ?? [])
            || $this->blocked($stored, $provider)
            || ($provider === 'vpstc' && ! $this->vpsTcCurrent($stored))) {
            return null;
        }
        return $stored['read_failed_at'][$provider] ?? now()->timestamp;
    }

    public function rates(): ?array
    {
        $rates = [];
        foreach (['USD', 'EUR', 'USDT'] as $currency) {
            $rate = app(ExchangeRate::class)->current($currency)['rate_toman'] ?? null;
            if (! is_int($rate) || $rate <= 0) {
                return null;
            }
            $rates[] = $rate;
        }
        return $rates;
    }

    public function current(?string $provider = null): bool
    {
        $rates = $this->rates();
        $stored = json_decode((string) Setting::get(self::KEY, ''), true);

        return $rates !== null && is_array($stored)
            && $this->validPlanExclusions($stored['excluded_plans'] ?? [])
            && ($stored['source'] ?? null) === 'navasan.net'
            && ($stored['rates'] ?? null) === $rates
            && ($provider === null || ! $this->blocked($stored, $provider))
            && ($provider !== 'vpstc' || $this->vpsTcCurrent($stored));
    }

    public function excludedProviders(): array
    {
        $stored = json_decode((string) Setting::get(self::KEY, ''), true);
        $excluded = is_array($stored['excluded_providers'] ?? null) ? $stored['excluded_providers'] : [];
        $excluded = array_filter($excluded, fn ($provider) => $this->blocked($stored, $provider));
        if (! is_array($stored) || ! $this->vpsTcCurrent($stored)) {
            $excluded[] = 'vpstc';
        }
        return array_values(array_unique($excluded));
    }

    /** Safe reason codes only; never raw provider errors or credentials. */
    public function exclusionReasons(): array
    {
        $stored = json_decode((string) Setting::get(self::KEY, ''), true);
        return is_array($stored['exclusion_reasons'] ?? null) ? $stored['exclusion_reasons'] : [];
    }

    /** Preserve peer quotes when a catalogue read fails without changing stock or admin decisions. */
    public function excludeProvider(string $provider, string $reason): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($provider, $reason) {
            $value = \Illuminate\Support\Facades\DB::table('settings')->where('key', self::KEY)->lockForUpdate()->value('value');
            $stored = json_decode((string) $value, true);
            if (! is_array($stored)) { return; } // Missing snapshot already fails closed.
            $since = $this->firstFailure($stored, $provider, $reason);
            if ($since !== null) {
                $stored['read_failed_at'][$provider] = $since;
            } else {
                unset($stored['read_failed_at'][$provider]);
            }
            $stored['excluded_providers'] = array_values(array_unique([...(array) ($stored['excluded_providers'] ?? []), $provider]));
            $stored['exclusion_reasons'][$provider] = $reason;
            Setting::put(self::KEY, json_encode($stored, JSON_THROW_ON_ERROR));
        });
    }

    /** Only call after a successful inventory and price import for EUR-native drivers. */
    public static function confirmCatalog(string $provider): void
    {
        \Illuminate\Support\Facades\DB::transaction(function () use ($provider) {
            $value = \Illuminate\Support\Facades\DB::table('settings')->where('key', self::KEY)->lockForUpdate()->value('value');
            $stored = json_decode((string) $value, true);
            if (! isset($stored['exclusion_reasons'][$provider])
                || in_array($provider, CloudCatalogRepricer::NORMALIZED_PROVIDERS, true)
                || ($stored['rates'] ?? null) !== app(self::class)->rates()) { return; }
            unset($stored['read_failed_at'][$provider], $stored['exclusion_reasons'][$provider]);
            $stored['excluded_providers'] = array_values(array_diff($stored['excluded_providers'], [$provider]));
            Setting::put(self::KEY, json_encode($stored, JSON_THROW_ON_ERROR));
        });
    }

    /** Quarantine exact products without changing supplier or manual switches. */
    public function excludePlans(array $ids): void
    {
        if (! $this->validPlanExclusions($ids)) {
            throw new \InvalidArgumentException('Invalid product quarantine identities.');
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($ids) {
            $value = \Illuminate\Support\Facades\DB::table('settings')->where('key', self::KEY)->lockForUpdate()->value('value');
            $stored = json_decode((string) $value, true);
            if (! is_array($stored)) { return; } // A missing snapshot already blocks sales.
            $merged = array_values(array_unique([...(array) ($stored['excluded_plans'] ?? []), ...$ids]));
            if (! $this->validPlanExclusions($merged)) {
                throw new \RuntimeException('Invalid product quarantine snapshot.');
            }
            $stored['excluded_plans'] = $merged;
            Setting::put(self::KEY, json_encode($stored, JSON_THROW_ON_ERROR));
        });
    }

    /** Used only after a successful, exact-identity fresh catalog sync. */
    public function revalidatePlans(array $ids): void
    {
        if (! $this->validPlanExclusions($ids) || $ids === []) {
            return;
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($ids) {
            $value = \Illuminate\Support\Facades\DB::table('settings')->where('key', self::KEY)->lockForUpdate()->value('value');
            $stored = json_decode((string) $value, true);
            if (! is_array($stored) || ($stored['rates'] ?? null) !== $this->rates()
                || ! $this->validPlanExclusions($stored['excluded_plans'] ?? [])) {
                return;
            }
            $stored['excluded_plans'] = array_values(array_diff($stored['excluded_plans'] ?? [], $ids));
            Setting::put(self::KEY, json_encode($stored, JSON_THROW_ON_ERROR));
        });
    }

    /** Read-only plan quarantine; old snapshots without this field remain compatible. */
    public static function excludedPlanIds(): array
    {
        $stored = json_decode((string) Setting::get(self::KEY, ''), true);
        $ids = $stored['excluded_plans'] ?? [];
        return is_array($ids) && array_is_list($ids)
            && count($ids) <= 50000 && collect($ids)->every(fn ($id) => is_int($id) && $id > 0)
            ? array_values(array_unique($ids)) : [];
    }

    private function validPlanExclusions(mixed $ids): bool
    {
        return is_array($ids) && array_is_list($ids) && count($ids) <= 50000
            && collect($ids)->every(fn ($id) => is_int($id) && $id > 0);
    }

    private function vpsTcCurrent(array $stored): bool
    {
        $pricing = app(VpsTcPricing::class);
        return $pricing->configured()
            && ($stored['provider_inputs']['vpstc'] ?? null) === $pricing->fingerprint();
    }

    /** Called inside the same transaction as the complete catalog price batch. */
    public function publish(array $rates, array $excludedProviders = [], array $providerInputs = [], ?array $excludedPlans = null, ?array $exclusionReasons = null, array $readResults = []): void
    {
        if ($rates !== $this->rates()) {
            throw new \RuntimeException('Navasan rates changed before cloud quote publication.');
        }
        $excludedPlans ??= self::excludedPlanIds();
        if (! $this->validPlanExclusions($excludedPlans)) {
            throw new \RuntimeException('Invalid excluded plan identities.');
        }
        // A global FX publication or another provider's retry is not evidence
        // of a successful read. Retain the original clock under the snapshot lock.
        $old = json_decode((string) \Illuminate\Support\Facades\DB::table('settings')
            ->where('key', self::KEY)->lockForUpdate()->value('value'), true) ?: [];
        $exclusionReasons ??= $old['exclusion_reasons'] ?? [];
        $failed = [];
        foreach (array_unique([...array_keys($old['exclusion_reasons'] ?? []), ...array_keys($readResults)]) as $provider) {
            if (($readResults[$provider] ?? null) === true) { continue; }
            $reason = $readResults[$provider] ?? $exclusionReasons[$provider] ?? $old['exclusion_reasons'][$provider];
            $excludedProviders[] = $provider;
            $exclusionReasons[$provider] = $reason;
            $since = $this->firstFailure($old, $provider, $reason);
            if ($since !== null) {
                $failed[$provider] = $since;
                if ($provider === 'vpstc') { $providerInputs['vpstc'] = $old['provider_inputs']['vpstc']; }
            }
        }
        $vpstc = app(VpsTcPricing::class);
        // A global refresh can skip disabled/unconfigured suppliers. It cannot
        // bless their old converted costs with today's account inputs or rates.
        $vpstcProof = $vpstc->configured()
            && ($providerInputs['vpstc'] ?? null) === $vpstc->fingerprint();
        if (! $vpstcProof) {
            $excludedProviders[] = 'vpstc';
        }
        $exclusionReasons = array_intersect_key($exclusionReasons, array_flip($excludedProviders));
        Setting::put(self::KEY, json_encode([
            'source' => 'navasan.net', 'rates' => $rates,
            'excluded_providers' => array_values(array_unique($excludedProviders)),
            'excluded_plans' => array_values(array_unique($excludedPlans)),
            'exclusion_reasons' => $exclusionReasons,
            'read_failed_at' => $failed,
            'provider_inputs' => $vpstcProof ? ['vpstc' => $providerInputs['vpstc']] : [],
            'at' => now()->toIso8601String(),
        ], JSON_THROW_ON_ERROR));
    }
}
