<?php

namespace App\Services\Domain;

use App\Models\Currency;
use App\Models\Domain;
use App\Models\DomainQuote;
use App\Models\Invoice;
use App\Models\DomainSupplierAccount;
use App\Models\Setting;
use App\Services\Domain\Pricing\DomainMoney;
use App\Services\Domain\Pricing\DomainProcurementException;
use App\Services\Domain\Providers\DomainProviderFactory;
use App\Services\Domain\Providers\DomainProviderException;
use App\Services\ExchangeRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Quotes are operation/term/account specific. Only create compares accounts;
 * existing assets never change supplier as a side effect of a cheaper price.
 */
class DomainProcurement
{
    /** One FX evidence row per currency throughout a comparison. */
    private array $quoteRates = [];
    /** One rounding step per comparison, like the FX evidence; read once, not once per offer. */
    private ?int $roundingStep = null;
    private bool $searchReads = false;
    private array $searchProviders = [];
    private array $searchBalances = [];
    public function __construct(private DomainProviderFactory $providers, private ExchangeRate $fx) {}

    /** Reuse only account reads during a bounded interactive search. Never during dispatch. */
    public function withSearchReads(callable $search): array
    {
        $this->searchReads = true;
        try { return $search(); }
        finally {
            foreach ($this->searchProviders as $provider) {
                if ($provider instanceof \App\Services\Domain\Providers\OpenProviderAdapter || $provider instanceof \App\Services\Domain\Providers\JokerAdapter) $provider->shareSearchReads(false);
            }
            $this->searchReads = false;
            $this->searchProviders = $this->searchBalances = [];
        }
    }

    public function enabled(): bool
    {
        return (bool) config('domain_suppliers.enabled', false)
            && Schema::hasTable('domain_supplier_accounts')
            && Schema::hasColumn('domain_quotes', 'supplier_account_id');
    }

    /** A generic account profile or a one-year unit price cannot lower the registry minimum. */
    public static function minimumCreateMonths(string $tld): int
    {
        return strtolower(trim($tld, " .\t")) === 'ai' ? 24 : 12;
    }

    /** Use one supported initial term; every competing account is quoted for that exact term. */
    public function initialRegistrationMonths(string $tld): int
    {
        $minimum = self::minimumCreateMonths($tld);
        $periods = [];
        foreach (DomainSupplierAccount::eligibleForSales()->get() as $account) {
            if (! $account->saleEligible()) continue;
            $caps = $account->tldCapabilities($tld);
            if (! in_array('create', (array) ($caps['operations'] ?? []), true)) continue;
            foreach ((array) ($caps['period_months'] ?? []) as $months) {
                if (is_int($months) && $months >= $minimum && $months <= 120 && $months % 12 === 0) $periods[] = $months;
            }
        }
        return $periods === [] ? $minimum : min($periods);
    }

    public function quote(string $fqdn, string $operation, int $months, array $options = [], ?Domain $bound = null, ?int $customerId = null): DomainQuote
    {
        if (! $this->enabled()) {
            throw new DomainProcurementException('supplier_feature_disabled');
        }
        $this->quoteRates = []; $this->roundingStep = null;
        [$fqdn, $tld] = $this->request($fqdn, $operation, $months);
        $options = $this->options($options);
        // A restore may not extend an expired registration. Until restore plus
        // renewal has its own budget and durable journal, do not sell that bundle.
        if ($operation === 'restore') throw new DomainProcurementException('unsupported_operation');
        if ($operation === 'transfer') {
            throw new DomainProcurementException('explicit_transfer_destination_required');
        }
        if ($operation !== 'create' && $bound === null) {
            throw new DomainProcurementException('supplier_binding_required');
        }
        if ($bound !== null && strtolower((string) idn_to_ascii($bound->domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46)) !== $fqdn) {
            throw new DomainProcurementException('supplier_binding_mismatch');
        }
        $accounts = DomainSupplierAccount::query()->where('active', true)->where('environment', 'production');
        if ($bound !== null) {
            if (! $bound->supplier_account_id) {
                throw new DomainProcurementException('supplier_binding_required');
            }
            $accounts->whereKey($bound->supplier_account_id);
        }
        $best = null;
        $failures = [];
        $blockedClasses = [];
        $unavailable = 0;
        foreach ($accounts->orderBy('id')->get() as $account) {
            try {
                $candidate = $this->candidate($account, $fqdn, $tld, $operation, $months, $options, $bound);
                if ($candidate['available'] === false && $operation === 'create') {
                    $unavailable++;
                    continue;
                }
                // Compare landed costs in the same currency (IRT), with the
                // same current rate snapshot. Deterministic account-id ties.
                if ($best === null || $this->cheaper($candidate, $best)) {
                    $best = $candidate;
                }
            } catch (\Throwable $e) {
                $reason = $e instanceof DomainProcurementException || $e instanceof DomainProviderException
                    ? $e->reason : 'supplier_quote_failed';
                if ($e instanceof DomainProcurementException && $e->availableIsPremium !== null) {
                    $blockedClasses[] = $e->availableIsPremium;
                }
                $failures[] = ['account_id' => $account->id, 'reason' => $reason];
                Log::notice('Domain supplier quote excluded', ['account_id' => $account->id, 'reason' => $reason]);
            }
        }
        if ($best === null) {
            // Require every response to confirm the same available price class.
            // A supplier error string alone is never evidence of availability.
            if ($this->searchReads && $operation === 'create' && $unavailable === 0
                && $blockedClasses !== [] && count($blockedClasses) === count($failures)
                && count(array_unique($blockedClasses)) === 1) {
                throw new DomainProcurementException('registration_paused', $blockedClasses[0]);
            }
            // An authentication/price error must never become a taken result.
            throw new DomainProcurementException($unavailable > 0 && $failures === []
                ? 'domain_unavailable' : 'no_eligible_supplier');
        }
        return $this->persist($fqdn, $tld, $operation, $months, $best, $options, $failures,
            $bound === null ? 'lowest_eligible_landed_cost' : 'bound_supplier_account',
            $bound ? (int) $bound->customer_id : $customerId);
    }

    /** A transfer has an explicitly chosen destination; it is never a renewal or an automatic switch. */
    public function quoteTransfer(string $fqdn, int $months, DomainSupplierAccount $destination,
        array $options = [], ?int $customerId = null, ?Domain $pendingTransfer = null): DomainQuote
    {
        if (! $this->enabled()) {
            throw new DomainProcurementException('supplier_feature_disabled');
        }
        $this->quoteRates = []; $this->roundingStep = null;
        [$fqdn, $tld] = $this->request($fqdn, 'transfer', $months);
        $options = $this->options($options);
        // A locally managed asset has a separate transfer authorization flow.
        // This incoming-transfer quote cannot silently move it to a cheaper account.
        if ($pendingTransfer && (! $pendingTransfer->isTransfer()
            || $pendingTransfer->status !== Domain::STATUS_TRANSFERRING
            || strtolower((string) idn_to_ascii($pendingTransfer->domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46)) !== $fqdn
            || (int) $pendingTransfer->supplier_account_id !== (int) $destination->id
            || filled($pendingTransfer->supplier_object_id))) {
            throw new DomainProcurementException('existing_domain_transfer_requires_review');
        }
        if (Domain::whereIn('domain', array_unique([$fqdn, (string) idn_to_utf8($fqdn, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46)]))->get()->contains(fn ($domain) => ! $domain->isDead()
            && (! $pendingTransfer || (int) $domain->id !== (int) $pendingTransfer->id))) {
            throw new DomainProcurementException('existing_domain_transfer_requires_review');
        }
        $destination = $destination->fresh() ?? throw new DomainProcurementException('supplier_binding_required');
        $candidate = $this->candidate($destination, $fqdn, $tld, 'transfer', $months, $options, null, true);
        return $this->persist($fqdn, $tld, 'transfer', $months, $candidate, $options, [],
            'explicit_transfer_destination', $customerId);
    }

    private function persist(string $fqdn, string $tld, string $operation, int $months, array $best,
        array $options, array $failures, string $reason, ?int $customerId): DomainQuote
    {
        $expiry = now()->addSeconds(max(1, (int) config('domain_suppliers.quote_ttl_seconds', 900)));
        if (isset($best['valid_until'])) {
            $expiry = $expiry->min(Carbon::parse($best['valid_until']));
        }
        if (! $expiry->isFuture()) {
            throw new DomainProcurementException('supplier_quote_expired');
        }
        return DomainQuote::create([
            'domain' => $fqdn, 'tld' => $tld, 'registrar' => $best['provider'],
            'supplier_account_id' => $best['account_id'], 'operation' => $operation,
            'period_months' => $months, 'purchase_minor' => $best['amount_minor'], 'currency' => $best['currency'],
            'cost_amount' => $best['amount_minor'], 'cost_currency' => $best['currency'],
            'is_premium' => $best['premium'], 'sell_toman' => $best['sell_toman'],
            'renew_toman' => $best['renewal']['sell_toman'] ?? null,
            'honour_until' => $expiry, 'fx_snapshot' => $best['fx_snapshot'],
            'cost_components' => $best['components'],
            'selection_reason' => $reason, 'customer_id' => $customerId && $customerId > 0 ? $customerId : null,
            // The private immutable snapshot includes exclusions, never raw API/PII.
            'raw' => ['supplier_quote' => $best, 'options' => $options, 'excluded' => $failures],
        ]);
    }

    public function quoteForDomain(Domain $domain, string $operation, int $months): DomainQuote
    {
        $options = (array) data_get($domain->supplier_quote, 'options', []);
        // Never turn off previously selected privacy merely because an old
        // imported domain has no normalized quote snapshot yet.
        if ($domain->whois_privacy && (! isset($options['privacy']) || $options['privacy'] === 'none')) {
            throw new DomainProcurementException('privacy_selection_required');
        }
        return $this->quote($domain->domain, $operation, $months, $options, $domain);
    }

    /** Public invoice shape plus a private supplier snapshot for persistence. */
    public function snapshot(DomainQuote $quote): array
    {
        $source = (array) data_get($quote->raw, 'supplier_quote', []);
        if ($source === [] || ! $quote->supplier_account_id) {
            throw new DomainProcurementException('supplier_quote_missing');
        }
        return $source + [
            'supplier_provider' => $quote->registrar,
            'supplier_account_id' => (int) $quote->supplier_account_id, 'quote_id' => (int) $quote->id,
            'operation' => $quote->operation, 'period_months' => (int) $quote->period_months,
            'years' => intdiv((int) $quote->period_months, 12), 'cost_amount' => (int) $quote->purchase_minor,
            'net_amount' => null, 'quoted_at' => $quote->created_at->toIso8601String(),
            'honour_until' => $quote->honour_until->toIso8601String(),
            'options' => (array) data_get($quote->raw, 'options', []),
        ];
    }

    /** No account switch, changed term, or price increase is accepted here. */
    public function revalidate(DomainQuote $quote): DomainQuote
    {
        $this->validatedSnapshot($quote);
        return $quote;
    }

    public function revalidateDomain(Domain $domain, string $operation, int $months, ?Invoice $invoice = null): array
    {
        $stored = (array) ($invoice ? $invoice->supplier_quote : $domain->supplier_quote);
        if ($invoice && ((int) $invoice->domain_id !== (int) $domain->id
            || (int) $invoice->customer_id !== (int) $domain->customer_id
            || (int) $invoice->supplier_account_id !== (int) $domain->supplier_account_id)) {
            throw new DomainProcurementException('supplier_invoice_mismatch');
        }
        $id = (int) ($stored['quote_id'] ?? 0);
        $quote = $id ? DomainQuote::find($id) : null;
        if (! $quote || (int) $quote->supplier_account_id !== (int) $domain->supplier_account_id
            || strtolower($quote->domain) !== strtolower((string) idn_to_ascii($domain->domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46))
            || $quote->operation !== $operation || (int) $quote->period_months !== $months
            || ($quote->customer_id !== null && (int) $quote->customer_id !== (int) $domain->customer_id)) {
            throw new DomainProcurementException('supplier_quote_mismatch');
        }
        $fresh = $this->validatedSnapshot($quote, $domain);
        // Keep the agreed cap and original quote identity; latest evidence is
        // attached separately and must never raise an existing paid invoice.
        return $this->snapshot($quote) + ['revalidated' => $fresh, 'revalidated_at' => now()->toIso8601String()];
    }

    /** Called while the unpaid invoice/domain are locked; never selects another account. */
    public function refreshUnpaidSnapshot(Domain $domain, Invoice $invoice, string $operation, int $months): array
    {
        $old = (array) $invoice->supplier_quote;
        $source = \App\Models\DomainQuote::find((int) ($old['quote_id'] ?? 0));
        if (! $source || (int) $invoice->supplier_account_id !== (int) $domain->supplier_account_id
            || (int) $source->supplier_account_id !== (int) $domain->supplier_account_id
            || (int) $invoice->domain_id !== (int) $domain->id
            || (int) $invoice->customer_id !== (int) $domain->customer_id
            || ($source->customer_id !== null && (int) $source->customer_id !== (int) $domain->customer_id)
            || strtolower($source->domain) !== strtolower((string) idn_to_ascii($domain->domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46))
            || $source->operation !== $operation || (int) $source->period_months !== $months
            || $old !== $this->snapshot($source)) {
            throw new DomainProcurementException('supplier_quote_mismatch');
        }
        $quoted = $operation === 'transfer'
            ? $this->quoteTransfer($domain->domain, $months, DomainSupplierAccount::findOrFail($domain->supplier_account_id),
                (array) ($old['options'] ?? []), (int) $domain->customer_id, $domain)
            : $this->quote($domain->domain, $operation, $months, (array) ($old['options'] ?? []), $domain);
        $fresh = $this->snapshot($quoted);
        foreach (['supplier_account_id', 'operation', 'period_months', 'options', 'premium',
            'resulting_period_months', 'prior_expires_at', 'target_expires_at'] as $key) {
            if (($old[$key] ?? null) !== ($fresh[$key] ?? null)) {
                throw new DomainProcurementException('supplier_quote_changed');
            }
        }
        if (! $quoted->claimFor((int) $domain->customer_id)) {
            throw new DomainProcurementException('supplier_quote_mismatch');
        }
        return $fresh;
    }

    private function validatedSnapshot(DomainQuote $quote, ?Domain $bound = null): array
    {
        $this->quoteRates = []; $this->roundingStep = null;
        if (! $this->enabled() || ! $quote->isHonourable()) {
            throw new DomainProcurementException('supplier_quote_expired');
        }
        $old = $this->snapshot($quote);
        $account = DomainSupplierAccount::find($quote->supplier_account_id);
        if (! $account || $account->provider !== $quote->registrar) {
            throw new DomainProcurementException('supplier_binding_mismatch');
        }
        if ($quote->operation === 'renew') {
            $prior = $old['prior_expires_at'] ?? null;
            if (! $bound || ! $bound->expires_at || ! is_string($prior)
                || ! Carbon::parse($prior)->equalTo($bound->expires_at)) {
                throw new DomainProcurementException('renewal_expiry_changed');
            }
        }
        $fresh = $this->candidate($account, $quote->domain, $quote->tld, $quote->operation,
            (int) $quote->period_months, (array) $old['options'], $bound,
            $quote->operation === 'transfer' && ($old['incoming_transfer'] ?? false) === true);
        if ($fresh['available'] === false && $quote->operation === 'create') {
            throw new DomainProcurementException('domain_unavailable');
        }
        if ($fresh['currency'] !== $old['currency'] || $fresh['amount_minor'] > $old['amount_minor']
            || (isset($old['provider_debit_minor']) && ($fresh['provider_debit_minor'] ?? PHP_INT_MAX) > $old['provider_debit_minor'])
            || (isset($old['provider_terms_hash']) && ($fresh['provider_terms_hash'] ?? null) !== $old['provider_terms_hash'])
            || ($fresh['renewal']['sell_toman'] ?? 0) > ($old['renewal']['sell_toman'] ?? 0)
            || ($fresh['renewal']['provider_terms_hash'] ?? null) !== ($old['renewal']['provider_terms_hash'] ?? null)
            || $fresh['premium'] !== $old['premium'] || $fresh['terms_hash'] !== $old['terms_hash']
            || $fresh['floor_toman'] > (int) $quote->sell_toman) {
            throw new DomainProcurementException('supplier_quote_changed');
        }
        return $fresh;
    }

    private function candidate(DomainSupplierAccount $account, string $fqdn, string $tld, string $operation,
        int $months, array $options, ?Domain $bound, bool $incomingTransfer = false): array
    {
        $this->eligible($account, $tld, $operation, $months, $options, $fqdn, $bound);
        if ($this->searchReads) {
            if (! isset($this->searchProviders[$account->id])) {
                $this->searchProviders[$account->id] = $this->providers->forAccount($account);
                if ($this->searchProviders[$account->id] instanceof \App\Services\Domain\Providers\OpenProviderAdapter
                    || $this->searchProviders[$account->id] instanceof \App\Services\Domain\Providers\JokerAdapter) {
                    $this->searchProviders[$account->id]->shareSearchReads(true);
                }
            }
            $provider = $this->searchProviders[$account->id];
        } else $provider = $this->providers->forAccount($account);
        $transferResult = null;
        if ($incomingTransfer) {
            $found = $provider->find($fqdn);
            if (($found['found'] ?? null) !== false) {
                throw new DomainProcurementException('transfer_destination_portfolio_unverified');
            }
            $transferResult = $account->tldCapabilities($tld)['transfer_result_months'] ?? null;
            if (! is_int($transferResult) || $transferResult < 0 || $transferResult > 120) {
                throw new DomainProcurementException('transfer_result_period_unverified');
            }
        }
        if ($bound !== null && $operation !== 'create' && ! $incomingTransfer) {
            if (! $bound->supplier_object_id) {
                throw new DomainProcurementException('supplier_object_missing');
            }
            $found = $provider->find($fqdn);
            if (($found['found'] ?? null) !== true
                || (string) ($found['object_id'] ?? '') !== (string) $bound->supplier_object_id) {
                throw new DomainProcurementException('supplier_ownership_unverified');
            }
            if ($operation === 'renew') {
                $actual = isset($found['expires_at']) ? Carbon::parse($found['expires_at']) : null;
                if (! $actual || ! $bound->expires_at || ! $actual->equalTo($bound->expires_at)) {
                    throw new DomainProcurementException('renewal_expiry_changed');
                }
            }
        }
        $q = $provider->quote($fqdn, $operation, $months, $options);
        if ($operation === 'create' && ($q['available'] ?? null) === false) {
            return ['available' => false];
        }
        if ($incomingTransfer && ($q['available'] ?? null) !== false) {
            throw new DomainProcurementException('transfer_source_not_registered');
        }
        if (($operation === 'create' && ($q['available'] ?? null) !== true)
            || ! is_int($q['amount_minor'] ?? null) || $q['amount_minor'] < 1
            || (int) ($q['period_months'] ?? 0) !== $months || ($q['tax_included'] ?? false) !== true
            || ! is_bool($q['premium'] ?? null) || ! is_array($q['components'] ?? null)
            || ! preg_match('/\A[A-Z]{3}\z/D', (string) ($q['currency'] ?? ''))) {
            throw new DomainProcurementException('supplier_quote_invalid');
        }
        if (isset($options['premium']) && $options['premium'] !== $q['premium']) {
            throw new DomainProcurementException('supplier_quote_changed');
        }
        if (isset($q['valid_until']) && ! Carbon::parse($q['valid_until'])->isFuture()) {
            throw new DomainProcurementException('supplier_quote_expired');
        }
        // Funding charges affect landed cost, but are not deducted from the
        // registrar wallet. Keep its actual debit separate from retail cost.
        $debit = $q['provider_debit_minor'] ?? $q['amount_minor'];
        if (! is_int($debit) || $debit < 1 || $debit > $q['amount_minor']) {
            throw new DomainProcurementException('supplier_quote_invalid');
        }
        // Only a valid, unexpired exact-name create response can survive a
        // sales restriction as a read-only result. Never persist an offer here.
        $availableIsPremium = $this->searchReads && $operation === 'create' && $bound === null
            ? $q['premium'] : null;
        $retailPremium = $q['premium'] && config('domain_suppliers.authorization_mode') === 'production';
        if ($q['premium'] && ($retailPremium
            ? ($options['privacy'] !== 'none' || ! DomainSaleAuthorization::premiumPermitted($account, $tld, $operation, $q))
            : ($account->tldCapabilities($tld)['premium'] ?? false) !== true)) {
            throw new DomainProcurementException('premium_not_supported', $availableIsPremium);
        }
        $fx = $this->rate($q['currency']);
        if ($this->searchReads) {
            if (! array_key_exists($account->id, $this->searchBalances)) {
                try { $this->searchBalances[$account->id] = $provider->probe(); }
                catch (\Throwable $e) { $this->searchBalances[$account->id] = $e; }
            }
            $balance = $this->searchBalances[$account->id];
            if ($balance instanceof \Throwable) throw $balance;
        } else $balance = $provider->probe();
        if (($balance['healthy'] ?? false) !== true || ! is_int($balance['balance_minor'] ?? null)
            || ($balance['currency'] ?? null) !== $q['currency']) {
            throw new DomainProcurementException('supplier_balance_insufficient');
        }
        if ($balance['balance_minor'] < $debit) {
            throw new DomainProcurementException('supplier_balance_insufficient', $availableIsPremium);
        }
        // Only the same registrar's current, exact one-year renewal is displayed.
        // It is not a debit today and is re-quoted when a renewal is requested.
        unset($q['renewal']);
        if ($retailPremium && $operation === 'create') {
            try {
                $this->capabilityGate($account, $tld, 'renew', 12, 'none', $fqdn);
                $renew = $provider->quote($fqdn, 'renew', 12, ['privacy' => 'none']);
                if (($renew['period_months'] ?? null) !== 12 || ($renew['currency'] ?? null) !== $q['currency']
                    || ! is_array($renew['components'] ?? null) || empty($renew['valid_until']) || empty($q['valid_until'])
                    || ! DomainSaleAuthorization::premiumPermitted($account, $tld, 'renew', $renew)
                    || ! Carbon::parse($renew['valid_until'])->isFuture()) {
                    throw new DomainProcurementException('premium_renewal_unverified');
                }
                $q['valid_until'] = Carbon::parse($q['valid_until'])->min(Carbon::parse($renew['valid_until']))->toIso8601String();
                $q['renewal'] = array_intersect_key($renew, array_flip(['period_months', 'currency', 'premium',
                    'provider_debit_minor', 'amount_minor', 'tax_included', 'provider_terms_hash']))
                    + ['sell_toman' => $this->costedOffer($tld, $renew)['sell_toman']];
            } catch (\Throwable) {
                throw new DomainProcurementException('premium_renewal_unverified', $availableIsPremium);
            }
        }
        $priced = $this->costedOffer($tld, $q);
        $fx = $priced['fx_snapshot']; $numerator = $priced['comparison_numerator'];
        $wholesale = $priced['wholesale_toman']; $floor = $priced['floor_toman']; $sell = $priced['sell_toman'];
        $margin = $priced['margin_units']; $floorMargin = $priced['floor_margin_units']; $step = $priced['rounding_step_toman'];
        $terms = ['domain' => $fqdn, 'operation' => $operation, 'period_months' => $months,
            'premium' => $q['premium'], 'options' => $options, 'incoming_transfer' => $incomingTransfer,
            'resulting_period_months' => $transferResult,
            'prior_expires_at' => $operation === 'renew' ? $bound?->expires_at?->toIso8601String() : null,
            'target_expires_at' => $operation === 'renew' ? $bound?->expires_at?->copy()->addMonthsNoOverflow($months)->toIso8601String() : null,
            'supplier_terms_hash' => $q['terms_hash'] ?? null];
        return array_merge($q, ['provider' => $account->provider, 'account_id' => (int) $account->id,
            'operation' => $operation, 'period_months' => $months, 'options' => $options,
            'incoming_transfer' => $incomingTransfer, 'resulting_period_months' => $transferResult,
            'prior_expires_at' => $operation === 'renew' ? $bound?->expires_at?->toIso8601String() : null,
            'target_expires_at' => $operation === 'renew' ? $bound?->expires_at?->copy()->addMonthsNoOverflow($months)->toIso8601String() : null,
            'fx_snapshot' => $fx, 'comparison_numerator' => $numerator, 'comparison_denominator' => $fx['denominator'],
            'wholesale_toman' => $wholesale, 'floor_toman' => $floor, 'sell_toman' => $sell,
            'provider_terms_hash' => $q['provider_terms_hash'] ?? $q['terms_hash'] ?? null,
            'margin_units' => $margin, 'effective_margin_units' => max($margin, $floorMargin),
            'floor_margin_units' => $floorMargin, 'rounding_step_toman' => $step, 'terms_hash' => hash('sha256', json_encode($terms, JSON_THROW_ON_ERROR)),
            'is_promotion' => $priced['is_promotion'], 'regular_price_toman' => $priced['regular_price_toman'],
            'discount_percent' => $priced['discount_percent'], 'promotion_ends_at' => $priced['promotion_ends_at']]);
    }

    /** Public catalogue projections, from private account evidence only. No network requests. */
    public function cataloguePrices(array $catalogues): array
    {
        $this->quoteRates = []; $this->roundingStep = null; $groups = [];
        foreach ($catalogues as $entry) {
            $account = $entry['account'];
            foreach ($entry['offers'] as $offer) {
                try {
                    $tld = $offer['tld']; $op = $offer['operation']; $months = $offer['period_months'];
                    if (! is_string($tld) || ! DomainSearch::sells($tld) || ! in_array($op, ['create', 'renew', 'transfer'], true)
                        || ! is_int($months) || $months < 12 || $months > 120 || $months % 12 !== 0
                        || ($offer['premium'] ?? null) !== false || ($offer['tax_included'] ?? null) !== true
                        || ! is_string($offer['valid_until'] ?? null) || ! Carbon::parse($offer['valid_until'])->isFuture()) continue;
                    $this->eligible($account, $tld, $op, $months, ['privacy' => 'none'], 'catalogue.'.$tld, null);
                    $debit = $offer['provider_debit_minor'] ?? null;
                    if (! is_int($debit) || $debit < 1 || ! is_int($offer['amount_minor'] ?? null)
                        || $debit > $offer['amount_minor'] || $account->balance_minor === null
                        || $account->balance_currency !== ($offer['currency'] ?? null) || $account->balance_minor < $debit) continue;
                    // Keep only comparison/display values for the many catalogue terms.
                    // Exact purchase quotes retain the complete accounting snapshot.
                    $priced = array_intersect_key($this->costedOffer($tld, $offer), array_flip([
                        'sell_toman', 'comparison_numerator', 'comparison_denominator',
                        'is_promotion', 'regular_price_toman', 'discount_percent', 'promotion_ends_at',
                    ])) + ['account_id' => (int) $account->id];
                    $old = $groups[$tld][$months][$op][$account->id] ?? null;
                    if ($old === null || $this->cheaper($priced, $old)) $groups[$tld][$months][$op][$account->id] = $priced;
                } catch (\Throwable) { /* Exclude only the unverified offer/account. */ }
            }
        }
        $out = [];
        foreach ($groups as $tld => $periods) {
            ksort($periods); $winners = [];
            foreach ($periods as $months => $operations) {
                foreach (($operations['create'] ?? []) as $offer) {
                    if (! isset($winners[$months]) || $this->cheaper($offer, $winners[$months])) $winners[$months] = $offer;
                }
            }
            if ($winners === []) continue;
            $months = array_key_first($winners); $winner = $winners[$months];
            // Renewal is an estimate on the registration winner, never a cheaper alternate holder.
            $renew = $periods[12]['renew'][$winner['account_id']] ?? null;
            $destination = (int) config('domain_suppliers.transfer_account_id');
            $transfer = $destination > 0 ? ($periods[12]['transfer'][$destination] ?? null) : null;
            $out[$tld] = ['register' => $winner['sell_toman'], 'renew' => $renew['sell_toman'] ?? null,
                'transfer' => $transfer['sell_toman'] ?? null, 'min_years' => intdiv($months, 12),
                'max_years' => intdiv(max(array_keys($winners)), 12), 'renew_is_estimate' => true]
                + array_intersect_key($winner, array_flip(['is_promotion', 'regular_price_toman', 'discount_percent', 'promotion_ends_at']));
        }
        ksort($out); return $out;
    }

    /**
     * Owner-only cost comparison from the same private snapshot. Same landed
     * cost, FX, margin and rounding as the public catalogue, but without the
     * sales/readiness gate: the point is to see prices *before* deciding to
     * sell. `covered` is the capability half of eligibility, so it says
     * exactly whether that account would compete for the suffix once ready.
     * Never rendered to customers; no network.
     */
    public function compareCatalogues(array $catalogues, string $operation = 'create', int $months = 12): array
    {
        $this->quoteRates = []; $this->roundingStep = null; $rows = [];
        foreach ($catalogues as $entry) {
            $account = $entry['account'];
            foreach ($entry['offers'] as $offer) {
                try {
                    $tld = $offer['tld'] ?? null;
                    if (! is_string($tld) || ! DomainSearch::sells($tld) || ($offer['operation'] ?? null) !== $operation
                        || ($offer['period_months'] ?? null) !== $months
                        || ($offer['premium'] ?? null) !== false || ($offer['tax_included'] ?? null) !== true
                        || ! is_string($offer['valid_until'] ?? null) || ! Carbon::parse($offer['valid_until'])->isFuture()) continue;
                    $priced = $this->costedOffer($tld, $offer);
                    $old = $rows[$tld]['offers'][$account->id] ?? null;
                    if ($old !== null && ! $this->cheaper($priced, $old)) continue;
                    try {
                        $this->capabilityGate($account, $tld, $operation, $months, 'none', 'catalogue.'.$tld);
                        $covered = true;
                    } catch (DomainProcurementException) { $covered = false; }
                    $rows[$tld]['offers'][$account->id] = $priced + ['amount_minor' => $offer['amount_minor'],
                        'currency' => $offer['currency'], 'promotion' => ($offer['promotion'] ?? false) === true,
                        'covered' => $covered];
                } catch (\Throwable) { /* An unpriceable offer is absent, never zero. */ }
            }
        }
        foreach ($rows as $tld => &$row) {
            $winner = null;
            foreach ($row['offers'] as $id => $offer) {
                if ($winner === null || $this->cheaper($offer, $row['offers'][$winner])) $winner = $id;
            }
            $costs = array_column($row['offers'], 'wholesale_toman');
            $row['winner'] = $winner;
            $row['spread_toman'] = count($costs) > 1 ? max($costs) - min($costs) : null;
            foreach ($row['offers'] as &$offer) {
                $offer = array_intersect_key($offer, array_flip(['wholesale_toman', 'sell_toman', 'amount_minor',
                    'currency', 'promotion', 'covered']));
            }
            unset($offer);
        }
        unset($row);
        ksort($rows); return $rows;
    }

    /** Identical landed-cost FX/profit/floor arithmetic for exact quotes and catalogue offers. */
    private function costedOffer(string $tld, array $q): array
    {
        if (! is_int($q['amount_minor'] ?? null) || $q['amount_minor'] < 1
            || ! preg_match('/^[A-Z]{3}$/D', (string) ($q['currency'] ?? ''))) throw new DomainProcurementException('supplier_quote_invalid');
        $fx = $this->rate($q['currency']);
        $numerator = DomainMoney::multiply($q['amount_minor'], $fx['numerator']);
        $wholesale = DomainMoney::ceilRatio($numerator, $fx['denominator']);
        $margin = $this->margin($tld); $floorMargin = DomainMoney::percentUnits(DomainSearch::floorMarginPct());
        $step = $this->roundingStep ??= max(1, (int) (Currency::find('IRT')?->rounding_step ?: 1000));
        $priced = ['fx_snapshot' => $fx, 'comparison_numerator' => $numerator, 'comparison_denominator' => $fx['denominator'],
            'wholesale_toman' => $wholesale, 'floor_toman' => DomainMoney::roundUp(DomainMoney::addPercent($wholesale, $floorMargin), $step),
            'sell_toman' => DomainMoney::roundUp(DomainMoney::addPercent($wholesale, max($margin, $floorMargin)), $step),
            'margin_units' => $margin, 'effective_margin_units' => max($margin, $floorMargin),
            'floor_margin_units' => $floorMargin, 'rounding_step_toman' => $step];
        $display = DomainPromotion::empty(); $evidence = $q['promotion_evidence'] ?? null;
        if (($q['promotion'] ?? false) === true && is_array($evidence)
            && is_int($evidence['regular_amount_minor'] ?? null) && $evidence['regular_amount_minor'] > $q['amount_minor']
            && ($evidence['currency'] ?? null) === $q['currency']
            && ($evidence['period_months'] ?? null) === ($q['period_months'] ?? null)) {
            try {
                // Same FX evidence, funding/tax basis, markup, floor and rounding as the current offer.
                $regularWholesale = DomainMoney::ceilRatio(DomainMoney::multiply($evidence['regular_amount_minor'], $fx['numerator']), $fx['denominator']);
                $regularSell = DomainMoney::roundUp(DomainMoney::addPercent($regularWholesale, max($margin, $floorMargin)), $step);
                $display = DomainPromotion::retail($priced['sell_toman'], $regularSell, $evidence['starts_at'] ?? null, $evidence['ends_at'] ?? null);
            } catch (\Throwable) { /* Display-only evidence must never exclude a valid current offer. */ }
        }
        return $priced + $display;
    }

    private function eligible(DomainSupplierAccount $account, string $tld, string $operation, int $months,
        array $options, string $fqdn, ?Domain $bound): void
    {
        if (! $account->active || $account->environment !== 'production' || ! $account->contract_verified
            || ! $account->identity_verified || ! $account->pricing_verified
            || (($bound === null || in_array($operation, ['create', 'transfer'], true)) && ! $account->sales_enabled)
            || $account->connection_status !== 'healthy' || ! $account->health_checked_at
            || $account->health_checked_at->isFuture()
            || $account->health_checked_at->lt(now()->subSeconds((int) config('domain_suppliers.health_max_age_seconds', 300)))) {
            throw new DomainProcurementException('supplier_account_ineligible');
        }
        $this->capabilityGate($account, $tld, $operation, $months, $options['privacy'], $fqdn);
    }

    /** Evidence half of eligibility, shared with the owner's comparison so "covered" means one thing. */
    private function capabilityGate(DomainSupplierAccount $account, string $tld, string $operation, int $months,
        string $privacy, string $fqdn): void
    {
        $caps = $account->tldCapabilities($tld);
        if (($operation === 'create' && $months < self::minimumCreateMonths($tld))
            || ! in_array($operation, (array) ($caps['operations'] ?? []), true)
            || ! in_array($months, (array) ($caps['period_months'] ?? []), true)
            || ! in_array($privacy, (array) ($caps['privacy'] ?? []), true)) {
            throw new DomainProcurementException('supplier_capability_missing');
        }
        foreach (['nameservers', 'lock', 'contacts'] as $action) {
            if (! in_array($action, (array) ($caps['management'] ?? []), true)) {
                throw new DomainProcurementException('supplier_management_missing');
            }
        }
        if ((preg_match('/[^\x00-\x7F]/', $fqdn) || str_contains($fqdn, 'xn--')) && ($caps['idn'] ?? false) !== true) {
            throw new DomainProcurementException('idn_not_supported');
        }
    }

    private function rate(string $currency): array
    {
        return $this->quoteRates[$currency] ??= $this->readRate($currency);
    }

    private function readRate(string $currency): array
    {
        $money = Currency::find($currency);
        if (! $money || ! $money->is_active || $money->exponent < 0 || $money->exponent > 6) {
            throw new DomainProcurementException('currency_not_configured');
        }
        $scale = 10 ** (int) $money->exponent;
        if (in_array($currency, ['IRT', 'IRR'], true)) {
            return ['currency' => $currency, 'numerator' => 1, 'denominator' => $currency === 'IRR' ? $scale * 10 : $scale,
                'rate_toman' => $currency === 'IRT' ? 1 : '0.1', 'at' => now()->toIso8601String(), 'source' => 'currency_unit'];
        }
        $row = $this->fx->current($currency);
        if (! $row || ! is_int($row['rate_toman'] ?? null) || $row['rate_toman'] < 1) {
            throw new DomainProcurementException('fx_unavailable');
        }
        $oldest = now()->subSeconds((int) config('domain_suppliers.fx_max_age_seconds', 172800));
        foreach (['at', 'source_at'] as $field) {
            $time = $row[$field] ?? null;
            if (! is_string($time) || ! preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T/', $time)) {
                throw new DomainProcurementException('fx_unavailable');
            }
            $at = Carbon::parse($time);
            if ($at->lt($oldest) || $at->gt(now()->addMinutes(5))) {
                throw new DomainProcurementException('fx_expired');
            }
        }
        return $row + ['currency' => $currency, 'numerator' => $row['rate_toman'], 'denominator' => $scale];
    }

    private function margin(string $tld): int
    {
        $value = Setting::get('domain_margin_pct');
        $cfg = (array) config('services.openprovider.margin', []);
        return DomainMoney::percentUnits($value !== null && $value !== '' ? $value : ($cfg[$tld] ?? $cfg['default'] ?? 0));
    }

    private function options(array $options): array
    {
        $privacy = (string) ($options['privacy'] ?? 'none');
        if (! in_array($privacy, ['none', 'basic', 'pro', 'keep'], true)) {
            throw new DomainProcurementException('invalid_privacy');
        }
        $out = ['privacy' => $privacy];
        if (array_key_exists('language', $options)) {
            $language = strtolower((string) $options['language']);
            if (! preg_match('/\A[a-z]{3}\z/D', $language)) {
                throw new DomainProcurementException('invalid_idn_language');
            }
            $out['language'] = $language;
        }
        if (array_key_exists('premium', $options)) {
            if (! is_bool($options['premium'])) {
                throw new DomainProcurementException('invalid_premium');
            }
            $out['premium'] = $options['premium'];
        }
        return $out;
    }

    private function request(string $fqdn, string $operation, int $months): array
    {
        $fqdn = trim($fqdn, '. ');
        $ascii = idn_to_ascii($fqdn, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        if ($ascii === false || strlen($ascii) > 253
            || ! preg_match('/\A(?=.{1,253}\z)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/iD', $ascii)) {
            throw new DomainProcurementException('invalid_domain_request');
        }
        $fqdn = strtolower($ascii);
        [$label, $tld] = Domain::splitFqdn($fqdn);
        if ($label === '' || $tld === '' || ! DomainSearch::sells($tld)
            || ! in_array($operation, ['create', 'renew', 'transfer', 'restore'], true)
            || $months < 12 || $months > 120 || $months % 12 !== 0) {
            throw new DomainProcurementException('invalid_domain_request');
        }
        return [$fqdn, $tld];
    }

    private function cheaper(array $candidate, array $best): bool
    {
        // Apply the current shared margin and rounding before comparing the
        // customer price. Common sales VAT preserves this order; landed cost
        // resolves equal customer prices without using floating point money.
        if ($candidate['sell_toman'] !== $best['sell_toman']) {
            return $candidate['sell_toman'] < $best['sell_toman'];
        }
        $leftWhole = intdiv($candidate['comparison_numerator'], $candidate['comparison_denominator']);
        $rightWhole = intdiv($best['comparison_numerator'], $best['comparison_denominator']);
        if ($leftWhole !== $rightWhole) {
            return $leftWhole < $rightWhole;
        }
        return DomainMoney::multiply($candidate['comparison_numerator'] % $candidate['comparison_denominator'], $best['comparison_denominator'])
            < DomainMoney::multiply($best['comparison_numerator'] % $best['comparison_denominator'], $candidate['comparison_denominator']);
    }
}
