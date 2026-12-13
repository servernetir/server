<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\FinanceAccount;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\Finance\BankReconciliation;
use App\Services\Finance\BusinessLedger;
use App\Services\Finance\DocumentedAccounting;
use App\Services\Finance\FinanceControlCenter;
use App\Services\Finance\FinanceFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class FinanceControlCenterTest extends TestCase
{
    use RefreshDatabase;

    private FinanceControlCenter $center;
    private FinanceFilter $scope;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-11-15 10:00:00', 'UTC'));
        $this->center = app(FinanceControlCenter::class);
        $day = Carbon::parse('2026-11-10', 'Asia/Tehran');
        $this->scope = new FinanceFilter([], $day, $day);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(): void
    {
        $this->actingAs(User::create(['name' => 'Finance', 'email' => 'admin@example.test', 'password' => bcrypt('test'), 'role' => 'admin']));
    }

    private function payment(string $method = 'zarinpal', string $kind = 'topup', int $fee = 10, string $unit = 'IRT', string $time = '2026-11-09 20:30:00'): Payment
    {
        $customer = Customer::create(['email' => Str::uuid().'@example.test', 'password' => 'test', 'status' => 'active']);
        $invoice = Invoice::create(['customer_id' => $customer->id, 'kind' => $kind, 'currency_code' => $unit,
            'subtotal' => 1010, 'tax' => 0, 'total' => 1010, 'paid' => 1010, 'status' => 'paid', 'issued_at' => $time, 'paid_at' => $time]);

        return Payment::create(['customer_id' => $customer->id, 'invoice_id' => $invoice->id, 'gateway' => $method,
            'currency_code' => $unit, 'amount' => 1010, 'status' => 'paid', 'paid_at' => $time, 'fee' => $fee,
            'fee_type' => 'Merchant', 'ref_id' => (string) $invoice->id]);
    }

    public function test_receipts_exclude_internal_credit_and_never_combine_foreign_units_or_adjacent_tehran_days(): void
    {
        $this->payment();
        $this->payment('credit', 'service', 0);
        $this->payment('gift', 'service', 0);
        $this->payment('bank_transfer', 'service', 0, 'EUR');
        $this->payment(time: '2026-11-10 20:30:00');
        $this->payment(time: '2026-11-09 20:29:59');
        $r = $this->center->dashboard($this->scope);
        $this->assertSame(10100, $r['receipts']['external']);
        $this->assertSame(10100, $r['receipts']['advances']);
        $this->assertSame(10100, $r['receipts']['wallet']);
        $this->assertSame(10100, $r['receipts']['gift']);
        $this->assertSame(1, $r['z']['count']);
        $this->assertCount(3, iterator_to_array($this->center->invoices($this->scope)));
        $this->assertNull(collect($this->center->invoices($this->scope))->firstWhere('currency', 'EUR')['gross_irr']);
    }

    public function test_payment_mapping_distinguishes_topups_and_rejects_an_unrelated_customers_invoice(): void
    {
        $topup = $this->payment();
        $service = $this->payment(kind: 'service');
        $rows = collect($this->center->zarinpal($this->scope))->keyBy('payment_id');
        $this->assertSame(1, $rows[$topup->id]['advance']);
        $this->assertSame(0, $rows[$service->id]['advance']);
        $this->assertSame(1, $rows[$service->id]['paid_parts']);
        $this->assertSame('paid', $rows[$service->id]['invoice_status']);
        $this->assertSame(Invoice::findOrFail($service->invoice_id)->number, $rows[$service->id]['invoice']);
        DB::table('payments')->where('id', $topup->id)->update(['invoice_id' => $service->invoice_id]);
        $rows = collect($this->center->zarinpal($this->scope))->keyBy('payment_id');
        $this->assertNull($rows[$topup->id]['invoice']);
        $this->assertSame(2, $rows[$service->id]['paid_parts']);
    }

    public function test_fee_review_does_not_infer_old_rial_scale_or_charge_the_payers_fee(): void
    {
        $a = $this->payment(fee: 1300);
        $b = $this->payment();
        $c = $this->payment();
        $c->update(['fee_type' => 'Payer']);
        DB::table('business_ledger')->whereIn('source_id', [$a->id, $b->id, $c->id])->where('category', 'payment_fee')->delete();
        $z = $this->center->dashboard($this->scope)['z'];
        $this->assertSame(2, $z['fee_review']);
        $this->assertSame(20200, $z['review_gross']);
        $this->assertSame(10100, $z['expected']);
        $this->assertSame(0, $z['statement_rows']);
        $this->assertSame(0, $z['fees']);
    }

    public function test_split_later_bank_deposits_use_bank_units_only_once_and_ignore_voided_links(): void
    {
        $p = $this->payment();
        app(BusinessLedger::class)->recordPayment($p);
        $bank = FinanceAccount::create(['name' => 'Company bank', 'type' => 'bank', 'currency_code' => 'IRR', 'created_by' => 1]);
        $matcher = app(BankReconciliation::class);
        $matcher->import($bank, "date,reference,credit,debit,currency\n2026-11-12,TX-1,4000,0,IRR\n2026-11-13,TX-2,6000,0,IRR\n", 'test.csv', 1);
        $ids = DB::table('finance_bank_transactions')->orderBy('id')->pluck('id');
        $matcher->match($ids[0], $p->id, 4000, 100, 'link-one', 1);
        $second = $matcher->match($ids[1], $p->id, 6000, 0, 'link-two', 1);
        $z = $this->center->dashboard($this->scope)['z'];
        $this->assertSame(1, $z['matched']);
        $this->assertSame(10100, $z['gross']);
        $this->assertSame(10000, $z['allocated']);
        $this->assertSame(100, $z['fees']);
        $matcher->void($second, 'correct deposit', 1);
        $z = $this->center->dashboard($this->scope)['z'];
        $this->assertSame(1, $z['partial']);
        $this->assertSame(6000, $z['open']);
        $this->assertSame(0, iterator_to_array($this->center->bankCredits())[1]['used']);
        $this->assertSame(0, DB::table('finance_vouchers')->count());
        $this->assertSame(0, DB::table('business_ledger')->where('kind', 'revenue')->count());
    }

    public function test_partner_fx_cost_and_reversal_keep_distinct_units_and_balance_the_supplementary_trial(): void
    {
        $a = FinanceAccount::create(['name' => 'Partner', 'type' => 'partner', 'currency_code' => 'TRY', 'created_by' => 1]);
        $journal = app(DocumentedAccounting::class);
        $v = $journal->post(['idempotency_key' => (string) Str::uuid(), 'type' => 'expense', 'occurred_at' => '2026-11-10',
            'service_line' => 'cloud_vps', 'category' => 'server', 'vendor' => '=TEST()', 'invoice_number' => 'TEST-1',
            'bank_reference' => 'test-transfer', 'fx_basis' => 'dated test record', 'note' => 'Synthetic service',
            'amount_irt' => 1000000, 'original_currency' => 'EUR', 'original_minor' => 1000, 'settlement_currency' => 'TRY',
            'settlement_minor' => 35000, 'funding_account_id' => $a->id, 'target_account_id' => null,
            'tax_status' => 'pending', 'input_vat_irt' => 0, 'vat_status' => 'none'], 1);
        $d = $this->center->dashboard($this->scope);
        $this->assertSame(1000, $d['costs']['buckets']['EUR-expense-partner']['original']);
        $this->assertSame(1, $d['costs']['gaps']);
        $this->assertSame(0, $d['broken']);
        $this->assertSame(10000000, array_sum(array_column($d['trial'], 'debit_irr')));
        $this->assertSame(0, array_sum(array_column($d['trial'], 'closing_irr')));
        $this->admin();
        $csv = $this->get('/admin/finance/export?sheet=suppliers')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=TEST()", $csv);
        $journal->reverse($v, '2026-11-11', 'test reversal', 1);
        $all = $this->center->dashboard(new FinanceFilter([], null, null));
        $this->assertSame(0, $all['costs']['buckets']['EUR-expense-partner']['irt']);
        $this->assertSame(0, $all['costs']['gaps']);
        $this->assertSame(0, array_sum(array_map(fn ($r) => abs($r['closing_irr']), $all['trial'])));
    }

    public function test_preview_and_download_are_admin_only_minimal_and_read_only(): void
    {
        $p = $this->payment();
        app(BusinessLedger::class)->recordPayment($p);
        $url = '/admin/finance/export?sheet=zarinpal&preview=1';
        $this->assertNotSame(200, $this->get($url)->getStatusCode());
        $this->admin();
        $before = DB::table('business_ledger')->count();
        $data = $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->streamedContent();
        $this->assertSame('10000', json_decode($data, true, flags: JSON_THROW_ON_ERROR)[0]['net_irr']);
        $this->assertStringNotContainsString('customer', $data);
        $this->assertStringNotContainsString('external_ref', $data);
        $this->getJson('/admin/finance/export?sheet=other')->assertStatus(422);
        $this->get('/admin/finance/export?sheet=suppliers&preview=1')->assertStatus(422);
        foreach (['finance', 'finance/accounting', 'finance/bank-reconciliation', 'reports', 'transactions', 'snapppay', 'bank-transfers', 'wallet-refunds'] as $uri) {
            $page = $this->get('/admin/'.$uri)->assertOk()->assertSee('class="fc-nav"', false);
            $html = $page->getContent();
            $this->assertSame(1, preg_match('~<aside\b[^>]*id="ad-side"[^>]*>(.*?)</aside>~s', $html, $parts));
            $this->assertSame(1, substr_count($parts[1], 'href="'.route('admin.finance').'"'));
            $active = $uri === 'finance' ? 'page' : 'location';
            $this->assertMatchesRegularExpression('~href="'.preg_quote(route('admin.finance'), '~').'" class="on"\s+aria-current="'.$active.'"~', $parts[1]);
            if ($uri === 'finance') {
                $page->assertSee('data-tax-room', false)->assertSee('finance-tax-review.js')->assertSee('data-finance-center', false)->assertSee('data-mode="zarinpal"', false)
                     ->assertDontSee('finance_center.');
            }
        }
        $this->assertSame($before, DB::table('business_ledger')->count());
        $this->assertSame(0, DB::table('finance_bank_matches')->count());
        $this->assertSame(0, DB::table('finance_vouchers')->count());
    }
}
