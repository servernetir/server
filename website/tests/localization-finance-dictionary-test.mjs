import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const read = locale => flatten(parseDictionary(readFileSync(new URL(`../lang/${locale}/finance.php`, import.meta.url), 'utf8')));
const source = read('en');
// Batch 66: ledger filters, accounting summaries, account types and vouchers.
// Later batches extend this group; missing entries are not counted as translated.
const required = `wallet_refund_payout wallet_refunds_paid_irt net_external_receipts_irt wallet_refund_no_reverse accounting export search from to range range_all range_month range_year range_custom kind category currency origin all auto manual apply reset filtered_note invalid_amount invalid_rate invalid_flows invalid_voucher period_locked future_date not_ready duplicate_mismatch vat_proof cost_proof insufficient_account carrying_cost link_mismatch already_documented duplicate_invoice opening_proof opening_exists already_reversed asset_depreciated saved overview accounts new_voucher assets tax analytics register back_finance date_scope report_limits revenue expense profit eligible_costs pending_costs input_vat vat_movement income_tax_estimate income_tax_due vat_due vat_credit taxable_income unconfigured external_receipts_irt wallet_spend_irt topups_irt coverage ai_unposted ai_review unreviewed_vouchers unbalanced_vouchers unconverted account_name account_type bank partner vendor owner_name partner_hint recorded_balance base_balance save type vendor_topup asset_purchase partner_funding partner_repayment opening_balance vat_payment income_tax_payment depreciation service_line amount_irt original_currency original_amount funding_account target_account settlement_currency settlement_amount vendor_name invoice_number bank_reference fx_basis note existing_entry purchase_help`.split(' ');
let checked = 0;
for (const locale of ['fa', 'tr']) {
    assert.deepEqual([...read(locale).keys()].sort(), [...source.keys()].sort(), `${locale}: reference parity`);
}
for (const locale of ['ru', 'az', 'fr', 'ar']) {
    const actual = read(locale);
    for (const key of required) assert.ok(actual.has(key), `${locale}/${key}: missing`);
    for (const [key, value] of actual) {
        assert.ok(source.has(key), `${locale}/${key}: unexpected key`);
        const expected = source.get(key);
        assert.equal(validateValue(key, expected, value, locale), null, `${locale}/${key}`);
        for (const token of ['CSV', 'IRT', 'TRY', 'YYYY-MM-DD', 'ID']) {
            if (expected.includes(token)) assert.ok(value.includes(token), `${locale}/${key}: ${token}`);
        }
        checked++;
    }
    // Keep the order and operators of the descriptive carrying-cost formula.
    assert.deepEqual(actual.get('carrying_cost').match(/[×÷]/g), ['×', '÷']);
    assert.ok(actual.get('invalid_flows').includes('YYYY-MM-DD,'), `${locale}: timestamp delimiter`);
    assert.equal(actual.get('wallet_refund_payout'), actual.get('wallet_refunds_paid_irt'), `${locale}: identical refund label`);
}
console.log(`Finance dictionary coverage: ${required.length} required keys per new locale; ${checked} native supplied values; remaining keys are not counted.`);
