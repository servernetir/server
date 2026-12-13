<?php

namespace App\Services\Domain;

use App\Models\Customer;
use App\Models\Domain;
use App\Models\DomainSupplierAccount;
use App\Models\DomainSupplierOperation;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Customer intent is separate from payment proof and owner pilot approval. */
class DomainSaleAuthorization
{
    /** Called only from authenticated payment POSTs or the authenticated reseller debit. */
    public function record(Invoice $invoice, Customer $customer, string $source): void
    {
        if (! $invoice->domain_id || ! $invoice->supplier_account_id || ! $invoice->supplier_quote) return;
        if (! in_array($source, ['panel', 'reseller_api'], true)
            || (int) $invoice->customer_id !== (int) $customer->id || $customer->status !== 'active') {
            throw ValidationException::withMessages(['domain' => __('domain-pricing.changed')]);
        }
        DB::transaction(function () use ($invoice, $customer, $source) {
            $fresh = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $domain = Domain::whereKey($fresh->domain_id)->lockForUpdate()->firstOrFail();
            if ((int) $domain->customer_id !== (int) $customer->id
                || (int) $fresh->customer_id !== (int) $customer->id
                || (int) $domain->supplier_account_id !== (int) $fresh->supplier_account_id
                || ! in_array($fresh->status, ['draft', 'unpaid', 'partial', 'paid'], true)) {
                throw ValidationException::withMessages(['domain' => __('domain-pricing.changed')]);
            }
            // An existing durable operation must be reconciled using its original intent.
            if (DomainSupplierOperation::where('invoice_id', $fresh->id)->exists()) return;
            $records = (array) data_get($domain->meta, 'supplier_customer_authorizations', []);
            $records[(string) $fresh->id] = ['customer_id' => (int) $customer->id,
                'source' => $source, 'authorized_at' => now()->toIso8601String(),
                'fingerprint' => $this->fingerprint($domain, $fresh)];
            $domain->putMeta(['supplier_customer_authorizations' => $records]);
        });
    }

    /** Shared by discovery, repricing and the final dispatch gate. Never a catalogue price. */
    public static function premiumPermitted(DomainSupplierAccount $account, string $tld, string $operation, array $quote): bool
    {
        $tld = strtolower(trim($tld, " \t."));
        $caps = $account->tldCapabilities($tld);
        $explicit = array_key_exists($tld, (array) data_get($account->capabilities, 'tlds', []));
        // Only the unmodified ordinary profile can inherit the deployment opt-in.
        // A custom profile or explicit suffix must affirm premium support itself.
        if ($caps === [] || (($caps['premium'] ?? false) !== true && ($explicit || ! $account->usesStandardProfile()))
            || ! in_array($operation, ['create', 'renew'], true)
            || ! in_array($operation, (array) ($caps['operations'] ?? []), true)
            || ! in_array($quote['period_months'] ?? null, (array) ($caps['period_months'] ?? []), true)
            || config('domain_suppliers.authorization_mode') !== 'production'
            || ! in_array($account->provider, (array) config('domain_suppliers.premium_providers', []), true)
            || ! in_array((int) $account->id, array_map('intval', (array) config('domain_suppliers.production_account_ids', [])), true)
            || ! $account->saleEligible()) return false;

        $cap = config('domain_suppliers.production_caps_minor.'.($quote['currency'] ?? ''));
        $amount = $quote['amount_minor'] ?? null;
        $debit = $quote['provider_debit_minor'] ?? null;
        return is_int($cap) && is_int($amount) && $amount > 0 && $amount <= $cap
            && is_int($debit) && $debit > 0 && $debit <= $amount
            && ($quote['tax_included'] ?? false) === true && is_bool($quote['premium'] ?? null)
            && is_string($quote['provider_terms_hash'] ?? null)
            && preg_match('/\A[a-f0-9]{64}\z/D', $quote['provider_terms_hash']) === 1;
    }

    /** A deployment allowlist and cap authorize sales only after separate live acceptance. */
    public function allows(DomainSupplierOperation $op, Domain $domain, DomainSupplierAccount $account): bool
    {
        if (config('domain_suppliers.authorization_mode', 'pilot') !== 'production'
            || ! in_array((int) $account->id, array_map('intval', (array) config('domain_suppliers.production_account_ids', [])), true)
            || ! in_array($op->operation, ['create', 'renew'], true)) return false;
        $quote = (array) $op->quote_snapshot;
        $cap = config('domain_suppliers.production_caps_minor.'.($quote['currency'] ?? ''));
        if (! is_int($cap) || $cap < 1 || ! is_int($quote['amount_minor'] ?? null)
            || $quote['amount_minor'] < 1 || $quote['amount_minor'] > $cap
            || ! is_bool($quote['premium'] ?? null) || data_get($quote, 'options.privacy') !== 'none'
            || $account->environment !== 'production' || ! $account->saleEligible()) return false;
        if ($quote['premium']) {
            if (! self::premiumPermitted($account, $domain->tld, $op->operation, $quote)) return false;
            if ($op->operation === 'create') {
                $renewal = $quote['renewal'] ?? null;
                if (! is_array($renewal) || ($renewal['period_months'] ?? null) !== 12
                    || ($renewal['currency'] ?? null) !== $quote['currency']
                    || ! self::premiumPermitted($account, $domain->tld, 'renew', $renewal)) return false;
            }
        }
        $invoice = Invoice::find($op->invoice_id);
        $customer = Customer::find($domain->customer_id);
        $record = data_get($domain->meta, 'supplier_customer_authorizations.'.(string) $op->invoice_id);
        if (! $invoice || ! $customer || $customer->status !== 'active'
            || ! is_array($record) || (int) ($record['customer_id'] ?? 0) !== (int) $customer->id
            || ! in_array($record['source'] ?? null, ['panel', 'reseller_api'], true)
            || ! is_string($record['authorized_at'] ?? null)
            || ! is_string($record['fingerprint'] ?? null)
            || (int) $invoice->customer_id !== (int) $domain->customer_id
            || (int) $invoice->supplier_account_id !== (int) $account->id
            || $invoice->supplier_quote !== $op->quote_snapshot) return false;
        try {
            if (\Illuminate\Support\Carbon::parse($record['authorized_at'])->isFuture()) return false;
        } catch (\Throwable) { return false; }
        return hash_equals($record['fingerprint'], $this->fingerprint($domain, $invoice));
    }

    private function fingerprint(Domain $domain, Invoice $invoice): string
    {
        return hash('sha256', json_encode([(int) $invoice->id, (int) $invoice->customer_id,
            (int) $invoice->domain_id, (int) $invoice->supplier_account_id,
            $invoice->currency_code, (int) $invoice->subtotal, (int) $invoice->discount,
            (int) $invoice->tax, (int) $invoice->total, $invoice->supplier_quote,
            $domain->domain, $domain->supplier_object_id, $domain->name_servers,
            $domain->customer?->defaultProfile()?->id], JSON_THROW_ON_ERROR));
    }
}
