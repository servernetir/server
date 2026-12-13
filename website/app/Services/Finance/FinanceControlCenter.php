<?php

namespace App\Services\Finance;

use App\Models\Payment;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only controls. Event dates are Tehran calendar dates. Payments and
 * invoices are UTC instants. Bank links are their current state, even when
 * an old payment settled after the selected period.
 */
final class FinanceControlCenter
{
    private const LOCAL = ['IRT', 'IRR'];

    public function available(): bool
    {
        foreach (['payments', 'invoices', 'business_ledger', 'finance_bank_transactions', 'finance_bank_matches',
            'finance_vouchers', 'finance_lines', 'finance_documents', 'finance_tax_reviews', 'finance_tax_profiles',
            'finance_accounts', 'snapppay_orders', 'wallet_refund_requests', 'bank_transfer_receipts'] as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    private function window(Builder $q, string $column, FinanceFilter $f, bool $instant = false): Builder
    {
        if ($f->from) {
            $q->where($column, '>=', $instant ? $f->from->copy()->startOfDay()->utc() : $f->from->toDateString());
        }
        if ($f->to) {
            $q->where($column, '<', $instant ? $f->to->copy()->startOfDay()->addDay()->utc() : $f->to->copy()->addDay()->toDateString());
        }

        return $q;
    }

    private function payments(FinanceFilter $f): Builder
    {
        return $this->window(DB::table('payments as p')->where('p.status', 'paid')->whereNotNull('p.paid_at'), 'p.paid_at', $f, true);
    }

    private function receipts(FinanceFilter $f): array
    {
        $p = $this->payments($f)->leftJoin('invoices as i', 'i.id', '=', 'p.invoice_id');
        $topup = "i.kind = 'topup'";
        if (Schema::hasTable('marketing_payment_reconciliations')) {
            $topup .= ' OR EXISTS (SELECT 1 FROM marketing_payment_reconciliations c WHERE c.payment_id = p.id)';
        }
        $groups = $p->selectRaw("p.gateway, p.currency_code, COUNT(*) AS n, SUM(p.amount) AS gross,
            SUM(CASE WHEN $topup THEN p.amount ELSE 0 END) AS advances")
            ->groupBy('p.gateway', 'p.currency_code')->orderBy('p.gateway')->orderBy('p.currency_code')->get();
        $external = $wallet = $advances = $gift = 0;
        foreach ($groups as $g) {
            if (! in_array($g->currency_code, self::LOCAL, true)) {
                continue;
            }
            $factor = $g->currency_code === 'IRT' ? 10 : 1;
            if ($g->gateway === 'credit') {
                $wallet += (int) $g->gross * $factor;
            } elseif ($g->gateway === 'gift') {
                $gift += (int) $g->gross * $factor;
            } else {
                $external += (int) $g->gross * $factor;
                $advances += (int) $g->advances * $factor;
            }
        }
        // SnappPay reductions/cancellations leave the original paid payment intact.
        $snapp = $this->payments($f)->where('p.gateway', 'snapppay')->where('p.currency_code', 'IRT')
            ->leftJoin('snapppay_orders as o', 'o.payment_id', '=', 'p.id')
            ->selectRaw("SUM(CASE WHEN o.state = 'settled' THEN o.amount ELSE 0 END) AS settled,
                         SUM(CASE WHEN o.state = 'canceled' THEN p.amount ELSE 0 END) AS canceled,
                         SUM(CASE WHEN o.state = 'settled' THEN p.amount-o.amount ELSE 0 END) AS reductions,
                         SUM(CASE WHEN o.state IN ('settled','canceled') THEN 0 ELSE 1 END) AS pending")->first();
        $refunds = (int) $this->window(DB::table('wallet_refund_requests')->where('status', 'paid'), 'payout_date', $f)->sum('amount_irt');

        return compact('groups', 'external', 'advances', 'wallet', 'gift', 'snapp', 'refunds');
    }

    /**
     * No inference of historical fee units from magnitude. The gross belongs
     * to the payment. Net allocations and withheld fees use the BANK row unit.
     */
    public function zarinpal(FinanceFilter $f): \Generator
    {
        $fees = DB::table('business_ledger')->where('source_type', (new Payment)->getMorphClass())
            ->where('kind', 'expense')->where('category', 'payment_fee')->groupBy('source_id')
            ->selectRaw('source_id, COUNT(*) AS postings, MAX(amount) AS posted, MAX(currency_code) AS unit');
        $links = DB::table('finance_bank_matches as m')
            ->leftJoin('finance_bank_transactions as b', 'b.id', '=', 'm.bank_transaction_id')
            ->whereNull('m.voided_at')->groupBy('m.payment_id')
            ->selectRaw("m.payment_id, COUNT(*) AS links,
                SUM(CASE b.currency_code WHEN 'IRR' THEN m.amount_minor WHEN 'IRT' THEN m.amount_minor*10 ELSE 0 END) AS matched,
                SUM(CASE b.currency_code WHEN 'IRR' THEN m.fee_minor WHEN 'IRT' THEN m.fee_minor*10 ELSE 0 END) AS withheld,
                SUM(CASE WHEN b.currency_code IN ('IRT','IRR') AND b.credit_minor > 0 THEN 0 ELSE 1 END) AS invalid");
        // Keep the paid payment even if a linked bill is missing or belongs to a different customer.
        $reclassified = Schema::hasTable('marketing_payment_reconciliations')
            ? 'EXISTS (SELECT 1 FROM marketing_payment_reconciliations c WHERE c.payment_id = p.id)' : '0';
        $q = $this->payments($f)->where('p.gateway', 'zarinpal')->whereIn('p.currency_code', self::LOCAL)
            ->leftJoin('invoices as i', fn ($j) => $j->on('i.id', '=', 'p.invoice_id')->on('i.customer_id', '=', 'p.customer_id'))
            ->leftJoinSub($fees, 'l', 'l.source_id', '=', 'p.id')
            ->leftJoinSub($links, 'm', 'm.payment_id', '=', 'p.id')
            ->select('p.id', 'p.paid_at', 'p.ref_id', 'p.currency_code', 'p.amount', 'p.fee', 'p.fee_type',
                'l.postings', 'l.posted', 'l.unit', 'm.matched', 'm.withheld', 'm.invalid', 'm.links',
                'i.number as bill_number', 'i.kind as bill_kind', 'i.status as bill_status')
            ->selectRaw("CASE WHEN i.kind = 'topup' OR $reclassified THEN 1 ELSE 0 END AS is_advance")
            ->selectSub(DB::table('payments as other')->whereColumn('other.invoice_id', 'i.id')
                ->where('other.status', 'paid')->selectRaw('COUNT(*)'), 'paid_parts');
        foreach ($q->lazyById(500, 'p.id', 'id') as $p) {
            $scale = $p->currency_code === 'IRT' ? 10 : 1;
            $gross = (int) $p->amount * $scale;
            $fee = (int) $p->fee;
            $payer = strtolower(trim((string) $p->fee_type));
            $cost = match (true) {
                $payer === 'payer' && ! $p->postings => 0,
                $payer === 'merchant' && $p->fee !== null && $fee === 0 && ! $p->postings => 0,
                $payer === 'merchant' && $fee > 0 && $fee < $p->amount && (int) $p->postings === 1
                    && $p->unit === $p->currency_code && $fee === (int) $p->posted => $fee * $scale,
                default => null,
            };
            $matched = (int) $p->matched;
            $withheld = (int) $p->withheld;
            $net = $cost === null ? null : $gross - $cost;
            $status = match (true) {
                $gross <= 0 || $p->invalid || $matched + $withheld > $gross => 'link_review',
                $cost === null => 'fee_review',
                $matched > $net || $withheld > $cost => 'link_review',
                $matched === $net && $withheld === $cost => 'matched',
                $p->links > 0 => 'partial',
                default => 'unmatched',
            };
            yield [
                'payment_id' => (int) $p->id, 'ref_id' => (string) $p->ref_id,
                'paid_tehran' => self::localTime($p->paid_at), 'gross_irr' => $gross,
                'fee_irr' => $cost, 'net_irr' => $net, 'matched_irr' => $matched,
                'withheld_irr' => $withheld, 'status' => $status,
                'invoice' => $p->bill_number, 'invoice_status' => $p->bill_status,
                'invoice_kind' => $p->bill_kind, 'advance' => (int) $p->is_advance,
                'paid_parts' => (int) $p->paid_parts,
            ];
        }
    }

    private function settlements(FinanceFilter $f): array
    {
        $r = array_fill_keys(['count', 'gross', 'fees', 'expected', 'allocated', 'withheld', 'open', 'review_gross',
            'matched', 'partial', 'unmatched', 'fee_review', 'link_review'], 0);
        $r['samples'] = [];
        foreach ($this->zarinpal($f) as $p) {
            $r['count']++;
            $r[$p['status']]++;
            $r['gross'] += $p['gross_irr'];
            if (in_array($p['status'], ['fee_review', 'link_review'], true)) {
                $r['review_gross'] += $p['gross_irr'];
                if (count($r['samples']) < 5) {
                    $r['samples'][] = $p;
                }
                continue;
            }
            $r['fees'] += $p['fee_irr'];
            $r['expected'] += $p['net_irr'];
            $r['allocated'] += $p['matched_irr'];
            $r['withheld'] += $p['withheld_irr'];
            $r['open'] += $p['net_irr'] - $p['matched_irr'];
        }
        $r['statement_rows'] = DB::table('finance_bank_transactions')->whereIn('currency_code', self::LOCAL)
            ->where('credit_minor', '>', 0)->count();

        return $r;
    }

    public function suppliers(FinanceFilter $f): \Generator
    {
        $reviews = DB::table('finance_tax_reviews')->selectRaw('voucher_id, MAX(id) AS latest_id')->groupBy('voucher_id');
        $q = $this->window(DB::table('finance_vouchers as v'), 'v.occurred_at', $f)
            ->leftJoin('finance_accounts as a', 'a.id', '=', 'v.funding_account_id')
            ->leftJoinSub($reviews, 'r', 'r.voucher_id', '=', 'v.id')
            ->leftJoin('finance_tax_reviews as t', 't.id', '=', 'r.latest_id')
            ->whereIn('v.type', ['expense', 'cost_adjustment', 'vendor_topup', 'asset_purchase'])
            ->select('v.id', 'v.occurred_at', 'v.type', 'v.reversal_of', 'v.vendor', 'v.invoice_number',
                'v.original_currency', 'v.original_minor', 'v.amount_irt', 'v.settlement_currency',
                'v.settlement_minor', 'v.fx_basis', 'v.bank_reference', 'v.funding_account_id', 'v.target_account_id',
                'v.fx_gain_irt', 'v.book_delta_irt', 'a.type as funding', 't.status')
            ->selectRaw('EXISTS (SELECT 1 FROM finance_documents d WHERE d.voucher_id = v.id) AS evidence,
                EXISTS (SELECT 1 FROM finance_vouchers rev WHERE rev.reversal_of = v.id) AS reversed');
        foreach ($q->lazyById(500, 'v.id', 'id') as $v) {
            $foreign = ! in_array($v->original_currency, self::LOCAL, true);
            $needs = ! $v->reversal_of && ! $v->reversed && (! $v->evidence || blank($v->vendor)
                || blank($v->bank_reference) || blank($v->invoice_number) || ($foreign && blank($v->fx_basis)));
            yield [
                'voucher' => (int) $v->id, 'date' => $v->occurred_at, 'type' => $v->type, 'vendor' => $v->vendor,
                'invoice' => $v->invoice_number, 'original_currency' => $v->original_currency,
                'original_minor' => (int) $v->original_minor, 'historical_irr' => (int) $v->amount_irt * 10,
                'funding' => $v->funding, 'from_account' => $v->funding_account_id, 'to_account' => $v->target_account_id,
                'settlement_currency' => $v->settlement_currency, 'settlement_minor' => $v->settlement_minor,
                'fx_basis' => $v->fx_basis, 'fx_gain_irr' => (int) $v->fx_gain_irt * 10,
                'book_delta_irr' => (int) $v->book_delta_irt * 10, 'reversal_of' => $v->reversal_of,
                'review' => $v->reversed ? 'reversed' : ($v->reversal_of ? 'reversal' : ($v->status ?? 'pending')),
                'proof_gap' => (int) $needs,
            ];
        }
    }

    private function costs(FinanceFilter $f): array
    {
        $buckets = $proof = [];
        $gaps = 0;
        foreach ($this->suppliers($f) as $v) {
            if ($v['proof_gap']) {
                $gaps++;
                if (count($proof) < 4) {
                    $proof[] = $v['voucher'];
                }
            }
            $ccy = $v['original_currency'];
            $kind = $v['type'];
            $source = $v['funding'] ?? 'other';
            $key = $ccy.'-'.$kind.'-'.$source;
            $buckets[$key] ??= ['currency' => $ccy, 'type' => $kind, 'source' => $source, 'original' => 0, 'irt' => 0];
            $sign = $v['reversal_of'] ? -1 : 1;
            $buckets[$key]['original'] += $sign * $v['original_minor'];
            $buckets[$key]['irt'] += $sign * intdiv($v['historical_irr'], 10);
        }
        $missing = $this->window(DB::table('business_ledger as l'), 'l.occurred_at', $f)
            ->where('l.kind', 'expense')->whereIn('l.category', ['server', 'domain_wholesale', 'api_kyc', 'api_sms'])
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('finance_vouchers as v')->whereNull('v.reversal_of')
                    ->where(fn ($w) => $w->whereColumn('v.business_entry_id', 'l.id')->orWhereColumn('v.adjusts_entry_id', 'l.id'))
                    ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('finance_vouchers as x')->whereColumn('x.reversal_of', 'v.id'));
            })->selectRaw('l.category, l.currency_code, COUNT(*) AS n, SUM(l.amount) AS amount')
            ->groupBy('l.category', 'l.currency_code')->get();

        return compact('buckets', 'missing', 'proof', 'gaps');
    }

    /** Issued invoices for reconciliation only. Preserve refunds and open statuses for review. */
    public function invoices(FinanceFilter $f): \Generator
    {
        $q = $this->window(DB::table('invoices')->whereNotNull('issued_at')->where('kind', '<>', 'topup')
            ->whereNotIn('status', ['draft', 'canceled', 'cancelled', 'void']), 'issued_at', $f, true)
            ->select('id', 'number', 'kind', 'status', 'issued_at', 'paid_at', 'currency_code', 'total', 'tax', 'discount');
        foreach ($q->lazyById(500) as $i) {
            $scale = match ($i->currency_code) {
                'IRT' => 10, 'IRR' => 1, default => null,
            };
            yield [
                'invoice' => $i->number, 'status' => $i->status, 'kind' => $i->kind,
                'issued_tehran' => self::localTime($i->issued_at), 'paid_tehran' => self::localTime($i->paid_at),
                'currency' => $i->currency_code, 'total_minor' => (int) $i->total, 'tax_minor' => (int) $i->tax,
                'discount_minor' => (int) $i->discount, 'gross_irr' => $scale ? (int) $i->total * $scale : null,
                'tax_irr' => $scale ? (int) $i->tax * $scale : null,
            ];
        }
    }

    private static function localTime(?string $utc): ?string
    {
        return $utc === null ? null : Carbon::parse($utc, 'UTC')->tz('Asia/Tehran')->toDateTimeString();
    }

    public function trial(FinanceFilter $f): array
    {
        $lines = DB::table('finance_lines as l')->join('finance_vouchers as v', 'v.id', '=', 'l.voucher_id');
        if ($f->to) {
            $lines->where('v.occurred_at', '<', $f->to->copy()->addDay()->toDateString());
        }
        $from = $f->from?->toDateString() ?? '1000-01-01';
        $rows = $lines->select('l.code', 'l.account_id')
            ->selectRaw('SUM(CASE WHEN v.occurred_at < ? THEN l.debit_irt-l.credit_irt ELSE 0 END) AS opening,
                         SUM(CASE WHEN v.occurred_at >= ? THEN l.debit_irt ELSE 0 END) AS dr,
                         SUM(CASE WHEN v.occurred_at >= ? THEN l.credit_irt ELSE 0 END) AS cr', [$from, $from, $from])
            ->groupBy('l.code', 'l.account_id')->orderBy('l.code')->orderBy('l.account_id')->get();

        return $rows->map(fn ($r) => [
            'code' => $r->code, 'account_id' => $r->account_id, 'opening_irr' => (int) $r->opening * 10,
            'debit_irr' => (int) $r->dr * 10, 'credit_irr' => (int) $r->cr * 10,
            'closing_irr' => ((int) $r->opening + (int) $r->dr - (int) $r->cr) * 10,
        ])->all();
    }

    public function dashboard(FinanceFilter $f): array
    {
        $profile = $f->from && $f->to ? DB::table('finance_tax_profiles')
            ->whereDate('from_date', $f->from->toDateString())->whereDate('to_date', $f->to->toDateString())->latest('id')->first() : null;
        $broken = $this->window(DB::table('finance_vouchers as v'), 'v.occurred_at', $f)
            ->leftJoin('finance_lines as l', 'l.voucher_id', '=', 'v.id')->groupBy('v.id')
            ->havingRaw('COUNT(l.id) < 2 OR SUM(l.debit_irt) <> SUM(l.credit_irt)')->select('v.id');
        $queues = [
            'bank' => DB::table('bank_transfer_receipts')->where('status', 'pending')->count(),
            'refunds' => DB::table('wallet_refund_requests')->whereIn('status', ['requested', 'approved'])->count(),
            'snapp' => DB::table('snapppay_orders as o')->join('payments as p', 'p.id', '=', 'o.payment_id')
                ->whereNotIn('p.status', ['canceled', 'failed', 'expired'])
                ->whereNotIn('o.state', ['settled', 'canceled', 'failed'])->count(),
            'undated' => DB::table('payments')->where('status', 'paid')->whereNull('paid_at')->count(),
        ];

        return [
            'dates' => array_filter(['from' => $f->from?->toDateString(), 'to' => $f->to?->toDateString()]),
            'receipts' => $this->receipts($f), 'z' => $this->settlements($f), 'costs' => $this->costs($f),
            'trial' => $this->trial($f), 'broken' => DB::query()->fromSub($broken, 'imbalances')->count(),
            'queues' => $queues, 'profile' => (bool) ($profile?->reviewed && $profile->vat_output_irt !== null),
        ];
    }

    /** Current open bank credits support batch suggestions, never automatic postings. */
    public function bankCredits(): \Generator
    {
        $used = DB::table('finance_bank_matches')->whereNull('voided_at')
            ->selectRaw('bank_transaction_id, SUM(amount_minor) AS used')->groupBy('bank_transaction_id');
        $q = DB::table('finance_bank_transactions as b')->whereIn('b.currency_code', self::LOCAL)
            ->where('b.credit_minor', '>', 0)->leftJoinSub($used, 'm', 'm.bank_transaction_id', '=', 'b.id')
            ->select('b.id', 'b.reference', 'b.currency_code', 'b.credit_minor', 'b.occurred_at', 'm.used');
        foreach ($q->lazyById(500, 'b.id', 'id') as $b) {
            yield [
                'bank_id' => $b->id, 'bank_reference' => $b->reference, 'date' => $b->occurred_at,
                'credit_irr' => (int) $b->credit_minor * ($b->currency_code === 'IRT' ? 10 : 1),
                'used' => (int) $b->used > 0 ? 1 : 0,
            ];
        }
    }
}
