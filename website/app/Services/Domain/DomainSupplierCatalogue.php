<?php

namespace App\Services\Domain;

use App\Models\DomainSupplierAccount;
use App\Services\Domain\Providers\DomainProviderFactory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/** Private complete account snapshots; public readers project them through the shared pricing policy. */
class DomainSupplierCatalogue
{
    public const PATH = 'pricing/domain-suppliers-catalogue-v1.json';

    public function __construct(private DomainProviderFactory $providers, private DomainProcurement $pricing) {}

    public static function identity(DomainSupplierAccount $account): string
    {
        return hash_hmac('sha256', json_encode(self::canonical([(int) $account->id, $account->provider, $account->environment,
            (array) $account->credentials, (array) $account->settings, (array) $account->capabilities, (bool) $account->legacy_config,
            $account->legacy_config ? \App\Services\Domain\Providers\LegacyAccountIdentity::currentFingerprint() : null]), JSON_THROW_ON_ERROR),
            (string) config('app.key'));
    }

    /** Contact ownership depends on the login, never on prices or enabled suffixes. */
    public static function contactIdentity(DomainSupplierAccount $account): string
    {
        return hash_hmac('sha256', json_encode(self::canonical([(int) $account->id, $account->provider,
            $account->environment, (array) $account->credentials, (bool) $account->legacy_config,
            $account->legacy_config ? \App\Services\Domain\Providers\LegacyAccountIdentity::currentFingerprint() : null]), JSON_THROW_ON_ERROR),
            (string) config('app.key'));
    }

    private static function canonical(array $value): array
    {
        if (! array_is_list($value)) ksort($value);
        foreach ($value as &$item) if (is_array($item)) $item = self::canonical($item);
        return $value;
    }

    /** No network. Optional index lives only inside the caller's bounded search scope. */
    public static function promotionEvidence(DomainSupplierAccount $account, string $tld, string $operation,
        int $months, int $amount, string $currency, ?array &$scope = null): ?array
    {
        try {
            $identity = self::identity($account);
            $index = $scope[$identity] ?? null;
            if ($index === null) {
                $snapshot = json_decode(Storage::disk('local')->get(self::PATH), true, 512, JSON_THROW_ON_ERROR);
                if (($snapshot['version'] ?? null) !== 1 || ! is_string($snapshot['fetched_at'] ?? null)) return null;
                $at = Carbon::parse($snapshot['fetched_at']);
                $stored = $snapshot['accounts'][(string) $account->id] ?? null;
                if ($at->isFuture() || $at->lt(now()->subDay()) || ! is_array($stored)
                    || ! is_string($stored['identity'] ?? null) || ! hash_equals($identity, $stored['identity'])) return null;
                $index = ['fetched_at' => $snapshot['fetched_at'], 'offers' => []];
                foreach ($stored['offers'] ?? [] as $q) {
                    if (! is_array($q) || ($q['premium'] ?? null) !== false || ($q['promotion'] ?? false) !== true) continue;
                    $key = json_encode([$q['tld'] ?? null, $q['operation'] ?? null, $q['period_months'] ?? null,
                        $q['amount_minor'] ?? null, $q['currency'] ?? null], JSON_THROW_ON_ERROR);
                    $index['offers'][$key][] = ['valid_until' => $q['valid_until'] ?? null,
                        'promotion' => ($q['promotion'] ?? false) === true, 'promotion_evidence' => $q['promotion_evidence'] ?? null];
                }
                if ($scope !== null) $scope[$identity] = $index;
            }
            $at = Carbon::parse($index['fetched_at']);
            if ($at->isFuture() || $at->lt(now()->subDay())) return null;
            $matches = $index['offers'][json_encode([$tld, $operation, $months, $amount, $currency], JSON_THROW_ON_ERROR)] ?? [];
            if (count($matches) !== 1) return null;
            $offer = $matches[0]; $evidence = $offer['promotion_evidence'] ?? null;
            if (($offer['promotion'] ?? false) !== true || ! is_array($evidence) || ! is_string($offer['valid_until'] ?? null)
                || ! Carbon::parse($offer['valid_until'])->isFuture()
                || ! is_int($evidence['regular_amount_minor'] ?? null) || $evidence['regular_amount_minor'] <= $amount
                || ($evidence['currency'] ?? null) !== $currency || ($evidence['period_months'] ?? null) !== $months
                || ! is_string($evidence['starts_at'] ?? null) || ! is_string($evidence['ends_at'] ?? null)
                || Carbon::parse($evidence['starts_at'])->isFuture() || ! Carbon::parse($evidence['ends_at'])->isFuture()) return null;
            return $evidence;
        } catch (\Throwable) { return null; }
    }

    public function refresh(): array
    {
        $lock = Cache::lock('domain-suppliers:catalogue-refresh', 900);
        if (! $lock->get()) throw new \RuntimeException('supplier_catalogue_busy');
        try {
            $accounts = []; $excluded = 0; $suffixes = [];
            foreach (DomainSupplierAccount::where('active', true)->where('environment', 'production')->orderBy('id')->get() as $account) {
                if (! $account->legacy_config && empty($account->credentials)) continue;
                try {
                    $catalogue = $this->providers->forAccount($account)->catalogue();
                    if (! is_array($catalogue['offers'] ?? null) || $catalogue['offers'] === []
                        || count($catalogue['offers']) > 200000 || ! is_array($catalogue['suffixes'] ?? null)) {
                        throw new \RuntimeException('supplier_catalogue_incomplete');
                    }
                    // The catalogue needs the final landed cost and promotion evidence.
                    // Itemized accounting stays in each exact purchase quote; retaining it
                    // for every renewal term exhausts the 128 MB catalogue worker.
                    $fields = array_flip(['tld', 'operation', 'period_months', 'currency', 'amount_minor',
                        'provider_debit_minor', 'premium', 'tax_included', 'promotion', 'valid_until', 'promotion_evidence']);
                    foreach ($catalogue['offers'] as &$offer) $offer = array_intersect_key($offer, $fields);
                    unset($offer);
                    // Discovery is evidence, never automatic management/IDN/premium authorization.
                    $accounts[(string) $account->id] = ['identity' => self::identity($account),
                        'offers' => $catalogue['offers'], 'suffixes' => $catalogue['suffixes'],
                        'fetched_at' => now()->toIso8601String(), 'source' => $catalogue['source'] ?? 'account_api'];
                    foreach ($catalogue['suffixes'] as $tld) $suffixes[$tld] = true;
                } catch (\Throwable) {
                    $excluded++;
                    // A transient read failure must not rewrite the owner's sales intent.
                    $account->forceFill(['connection_status' => 'failed', 'health_checked_at' => now()])->save();
                    Log::notice('Domain supplier catalogue excluded', ['account_id' => $account->id]);
                }
            }
            if ($accounts === []) throw new \RuntimeException('supplier_catalogue_unavailable');
            $snapshot = ['version' => 1, 'fetched_at' => now()->toIso8601String(), 'accounts' => $accounts,
                'discovered_suffixes' => count($suffixes), 'excluded_accounts' => $excluded];
            $json = json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $path = Storage::disk('local')->path(self::PATH);
            File::ensureDirectoryExists(dirname($path), 0700, true);
            $tmp = tempnam(dirname($path), '.supplier-catalogue-');
            if ($tmp === false) throw new \RuntimeException('supplier_catalogue_storage');
            try {
                chmod($tmp, 0600);
                if (file_put_contents($tmp, $json, LOCK_EX) !== strlen($json) || ! rename($tmp, $path)) {
                    throw new \RuntimeException('supplier_catalogue_storage');
                }
            } finally { if (is_file($tmp)) unlink($tmp); }
            // prices() decodes the stored snapshot again and revalidates current
            // account eligibility. Release the first complete copy before that
            // read; retaining both copies can exhaust the web worker's 128MB.
            $fetchedAt = $snapshot['fetched_at'];
            unset($catalogue, $accounts, $snapshot, $json);
            return ['count' => count($this->prices()), 'total' => count($suffixes), 'excluded' => $excluded,
                'fetched_at' => $fetchedAt];
        } finally { $lock->release(); }
    }

    public function prices(?array $tlds = null): array
    {
        try {
            $snapshot = $this->storedOffers($tlds);
            if (($snapshot['version'] ?? null) !== 1 || ! is_array($snapshot['accounts'] ?? null)
                || ! is_string($snapshot['fetched_at'] ?? null)) return [];
            $at = Carbon::parse($snapshot['fetched_at']);
            if ($at->isFuture() || $at->lt(now()->subDay())) return [];
            $catalogues = [];
            foreach ($snapshot['accounts'] as $id => $stored) {
                $account = DomainSupplierAccount::find((int) $id);
                if (! $account || ! $account->saleEligible() || ! is_array($stored['offers'] ?? null)
                    || ! is_string($stored['identity'] ?? null) || ! hash_equals(self::identity($account), $stored['identity'])) continue;
                $catalogues[] = ['account' => $account, 'offers' => $stored['offers']];
            }
            return $this->pricing->cataloguePrices($catalogues);
        } catch (\Throwable) { return []; }
    }

    /**
     * Pages that show a few suffixes must not decode every supplier offer again.
     * Only the raw selection is reused, and only for byte-identical stored data;
     * age, account eligibility and the sale price are still checked on every read.
     */
    private function storedOffers(?array $tlds): mixed
    {
        $json = Storage::disk('local')->get(self::PATH);
        $read = static function () use ($json, $tlds): mixed {
            $snapshot = json_decode((string) $json, true, 512, JSON_THROW_ON_ERROR);
            if ($tlds === null || ! is_array($snapshot) || ! is_array($snapshot['accounts'] ?? null)) return $snapshot;
            foreach ($snapshot['accounts'] as &$stored) {
                if (! is_array($stored['offers'] ?? null)) continue;
                $stored = ['identity' => $stored['identity'] ?? null, 'offers' => array_values(array_filter($stored['offers'],
                    static fn ($q) => is_array($q) && in_array($q['tld'] ?? null, $tlds, true)))];
            }
            unset($stored);
            return $snapshot;
        };
        if ($tlds === null || count($tlds) > 40) return $read();
        $key = 'domain-supplier-offers:'.hash('sha256', $json."\0".json_encode(array_values($tlds)));
        try { $kept = Cache::get($key); } catch (\Throwable) { return $read(); }
        if (is_array($kept)) return $kept;
        $snapshot = $read();
        try { if (is_array($snapshot)) Cache::put($key, $snapshot, 1800); } catch (\Throwable) { /* The file stays authoritative. */ }
        return $snapshot;
    }

    /**
     * Owner-only: every account in the snapshot, sellable or not, priced the
     * same way the public catalogue would price it. No network. Returns null
     * when there is no snapshot yet, so the page can say "refresh first"
     * instead of showing an empty table that reads as "nobody sells anything".
     */
    public function comparison(string $operation = 'create', int $months = 12): ?array
    {
        try {
            if (! Storage::disk('local')->exists(self::PATH)) return null;
            $snapshot = json_decode(Storage::disk('local')->get(self::PATH), true, 512, JSON_THROW_ON_ERROR);
            if (($snapshot['version'] ?? null) !== 1 || ! is_array($snapshot['accounts'] ?? null)
                || ! is_string($snapshot['fetched_at'] ?? null)) return null;
        } catch (\Throwable) { return null; }
        $accounts = []; $catalogues = [];
        foreach ($snapshot['accounts'] as $id => $stored) {
            $account = DomainSupplierAccount::find((int) $id);
            if (! $account || ! is_array($stored['offers'] ?? null)) continue;
            // A changed login/settings/capabilities profile invalidates the public use of this
            // snapshot; the owner still sees the prices, marked so they refresh before trusting them.
            $accounts[(int) $id] = ['label' => $account->label, 'provider' => $account->provider,
                'current' => is_string($stored['identity'] ?? null) && hash_equals(self::identity($account), $stored['identity']),
                'fetched_at' => $stored['fetched_at'] ?? null, 'suffixes' => count((array) ($stored['suffixes'] ?? []))];
            $catalogues[] = ['account' => $account, 'offers' => $stored['offers']];
        }
        $rows = $this->pricing->compareCatalogues($catalogues, $operation, $months);
        $exponents = [];
        $summary = ['compared' => 0, 'wins' => array_fill_keys(array_keys($accounts), 0),
            'only' => array_fill_keys(array_keys($accounts), 0),
            'covered' => array_fill_keys(array_keys($accounts), 0)];
        foreach ($rows as &$row) {
            foreach ($row['offers'] as $id => &$offer) {
                $exp = $exponents[$offer['currency']] ??= max(0, min(6, (int) (\App\Models\Currency::find($offer['currency'])?->exponent ?? 2)));
                $offer['amount'] = self::decimal($offer['amount_minor'], $exp).' '.$offer['currency'];
                if ($offer['covered']) $summary['covered'][$id]++;
            }
            unset($offer);
            if (count($row['offers']) > 1) {
                $summary['compared']++;
                $summary['wins'][$row['winner']]++;
            } else {
                $summary['only'][$row['winner']]++;
            }
        }
        unset($row);
        return ['fetched_at' => $snapshot['fetched_at'], 'stale' => Carbon::parse($snapshot['fetched_at'])->lt(now()->subDay()),
            'operation' => $operation, 'months' => $months, 'accounts' => $accounts, 'rows' => $rows, 'summary' => $summary];
    }

    /** Integer minor units to a display string; money math never goes through float. */
    private static function decimal(int $minor, int $exponent): string
    {
        if ($exponent === 0) return number_format($minor);
        $sign = $minor < 0 ? '-' : ''; $minor = abs($minor); $scale = 10 ** $exponent;
        return $sign.number_format(intdiv($minor, $scale)).'.'.str_pad((string) ($minor % $scale), $exponent, '0', STR_PAD_LEFT);
    }
}
