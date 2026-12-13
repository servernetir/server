<?php

namespace App\Services\Domain;

use App\Http\Controllers\Account\CloudStoreController;
use App\Models\Domain;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Services\Billing\RenewalTerms;
use Illuminate\Support\Facades\DB;

class DomainRenewalInvoicer
{
    public function __construct(private LiveDomainPricing $pricing) {}

    public function open(Domain $domain): ?Invoice
    {
        return Invoice::where('domain_id', $domain->id)
            ->whereIn('status', Invoice::OPEN_STATUSES)->latest('id')->first();
    }

    public function effectivePerYear(Domain $domain): int
    {
        return $this->pricing->quote($domain->sld, $domain->tld, 'renew', 1, $domain)['sell_toman'];
    }

    public function issue(Domain $domain, int $years = 1): Invoice
    {
        $quote = $this->pricing->quote($domain->sld, $domain->tld, 'renew', $years, $domain);
        // The supplier can quote an entire multi-year term. Validate that
        // same term before tax, without using the old retail or registration price.
        if (! is_int($quote['wholesale_toman'] ?? null) || $quote['wholesale_toman'] <= 0
            || ! is_int($quote['floor_toman'] ?? null) || $quote['floor_toman'] < $quote['wholesale_toman']
            || ! is_int($quote['sell_toman'] ?? null) || $quote['sell_toman'] < $quote['floor_toman']) {
            $this->pricing->unavailable();
        }
        $unit = $quote['sell_toman'];
        $taxPct = CloudStoreController::taxPercent();
        $tax = (int) round($unit * $taxPct / 100);

        return DB::transaction(function () use ($domain, $years, $quote, $unit, $tax, $taxPct) {
            $quoted = $domain;
            $domain = Domain::whereKey($quoted->id)->lockForUpdate()->firstOrFail();
            foreach (['customer_id', 'domain', 'sld', 'tld', 'registrar', 'supplier_account_id', 'expires_at'] as $field) {
                // A just-created model may omit the registrar column's database default.
                $expected = $field === 'registrar' ? ($quoted->registrar ?? 'openprovider') : $quoted->{$field};
                if ((string) $domain->{$field} !== (string) $expected) {
                    $this->pricing->unavailable();
                }
            }
            if (in_array($domain->provision_status, ['pending', 'running', 'manual'], true)) {
                $this->pricing->unavailable();
            }
            if ($open = $this->open($domain)) {
                $open = Invoice::whereKey($open->id)->lockForUpdate()->firstOrFail();
                if ($open->kind !== 'domain' || (int) $open->domain_id !== (int) $domain->id
                    || (int) $open->customer_id !== (int) $domain->customer_id || $open->currency_code !== 'IRT'
                    || ! in_array($open->status, Invoice::OPEN_STATUSES, true)) {
                    $this->pricing->unavailable();
                }
                // A discounted invoice must remain internally consistent. Never
                // overwrite the gross amount while retaining an old discount.
                if ($open->status === 'overdue' || $open->discount > 0 || $open->items()->where('discount', '>', 0)->exists()) {
                    if ($domain->renewYears() !== $years || (int) data_get($domain->meta, 'renew_invoice_id') !== $open->id) {
                        $this->pricing->unavailable();
                    }
                    $this->pricing->assertInvoice($open);

                    return $open;
                }
                if ((int) data_get($domain->meta, 'renew_invoice_id') !== $open->id || $open->paid > 0 || $this->pricing->hasPaymentInFlight($open)) {
                    $this->pricing->assertInvoice($open);

                    return $open;
                }
                if ($open->items()->count() > 1 || $open->service_id) {
                    $this->pricing->unavailable();
                }
                $open->update(['subtotal' => $unit, 'tax' => $tax, 'total' => $unit + $tax,
                    'due_at' => RenewalTerms::domainDeadline($domain)]);
                $open->items()->update(['unit_price' => $unit, 'line_total' => $unit,
                    'description' => $years.' سال', 'tax_rate_bp' => (int) ($taxPct * 100), 'tax_amount' => $tax]);
                $domain->putMeta(['renew_years' => $years,
                    'renewal_from' => $domain->expires_at?->toIso8601String(),
                    'renewal_target' => $domain->expires_at?->copy()->addYears($years)->toIso8601String()]);
                $this->pricing->remember($domain, $quote, $open);
                $domain->forceFill(['renew_toman' => (int) ceil($unit / $years)])->save();

                return $open->refresh();
            }
            $invoice = Invoice::create([
                'customer_id' => $domain->customer_id, 'domain_id' => $domain->id,
                'kind' => 'domain', 'currency_code' => 'IRT',
                'subtotal' => $unit, 'tax' => $tax, 'total' => $unit + $tax,
                'paid' => 0, 'status' => 'unpaid', 'issued_at' => now(),
                'due_at' => RenewalTerms::domainDeadline($domain),
                'note' => 'تمدیدِ دامنهٔ '.$domain->domain,
            ]);
            InvoiceItem::create([
                'invoice_id' => $invoice->id, 'title' => 'تمدیدِ دامنهٔ '.$domain->domain,
                'description' => $years.' سال', 'quantity' => 1,
                'unit_price' => $unit, 'line_total' => $unit,
                'tax_rate_bp' => (int) ($taxPct * 100), 'tax_amount' => $tax,
            ]);
            $domain->putMeta(['renew_years' => $years, 'renew_invoice_id' => $invoice->id,
                'renewal_from' => $domain->expires_at?->toIso8601String(),
                'renewal_target' => $domain->expires_at?->copy()->addYears($years)->toIso8601String()]);
            $this->pricing->remember($domain, $quote, $invoice);
            $domain->forceFill(['renew_toman' => (int) ceil($unit / $years)])->save();

            return $invoice;
        });
    }
}
