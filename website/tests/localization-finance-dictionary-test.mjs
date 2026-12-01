import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue, lockedValue } from '../scripts/localization-gateway.mjs';

const read = locale => flatten(parseDictionary(readFileSync(new URL(`../lang/${locale}/finance.php`, import.meta.url), 'utf8')));
const source = read('en');
// Full direct dictionary parity, including services and types read dynamically
// from the accounting constants in the shared templates.
const required = [...source.keys()].sort();
const accounting = readFileSync(new URL('../app/Services/Finance/DocumentedAccounting.php', import.meta.url), 'utf8');
for (const name of ['SERVICES', 'TYPES']) {
    const match = accounting.match(new RegExp(`public const ${name} = \\[([^\\]]+)\\];`));
    assert.ok(match, `Missing accounting constant ${name}`);
    const keys = [...match[1].matchAll(/'([a-z_]+)'/g)].map(entry => entry[1]);
    assert.ok(keys.length, `Empty accounting constant ${name}`);
    for (const key of keys) assert.ok(source.has(key), `Missing dynamic ${name} key: ${key}`);
}
let checked = 0;
let locked = 0;
for (const locale of ['fa', 'tr']) {
    assert.deepEqual([...read(locale).keys()].sort(), [...source.keys()].sort(), `${locale}: reference parity`);
}
for (const locale of ['ru', 'az', 'fr', 'ar']) {
    const actual = read(locale);
    assert.deepEqual([...actual.keys()].sort(), required, `${locale}: full finance key parity`);
    for (const [key, value] of actual) {
        assert.ok(source.has(key), `${locale}/${key}: unexpected key`);
        const expected = source.get(key);
        assert.equal(validateValue(key, expected, value, locale), null, `${locale}/${key}`);
        for (const token of ['CSV', 'IRT', 'TRY', 'YYYY-MM-DD', 'ID', 'PDF', 'JPG', 'PNG', 'XNPV/XIRR', 'IRR', 'VPS', 'API', 'SMS', 'date,reference,credit,debit,currency', 'IBAN', 'PARTNER-01', 'SHA-256', 'BPMN', 'ERP', 'SEO']) {
            if (expected.includes(token)) assert.ok(value.includes(token), `${locale}/${key}: ${token}`);
        }
        if (lockedValue(key, expected)) locked++;
        else checked++;
    }
    // Keep the order and operators of the descriptive carrying-cost formula.
    assert.deepEqual(actual.get('carrying_cost').match(/[×÷]/g), ['×', '÷']);
    assert.ok(actual.get('invalid_flows').includes('YYYY-MM-DD,'), `${locale}: timestamp delimiter`);
    assert.equal(actual.get('wallet_refund_payout'), actual.get('wallet_refunds_paid_irt'), `${locale}: identical refund label`);
    assert.deepEqual(actual.get('profile_help').match(/[=−+]/g), ['=', '−', '+', '−'], `${locale}: tax basis operators`);
    assert.ok(actual.get('cash_flows').includes('YYYY-MM-DD,-1000.00'), `${locale}: exact signed cash-flow example`);
    for (const key of ['bank_csv_header', 'bank_help']) {
        assert.ok(actual.get(key).includes('date,reference,credit,debit,currency'), `${locale}/${key}: bank CSV contract`);
    }
    assert.ok(actual.get('advance_workflow_help').includes('→'), `${locale}: workflow direction`);
    assert.ok(actual.get('invalid_jalali_date').includes('1405/08/03'), `${locale}: Jalali date example`);
}
console.log(`Finance dictionary coverage: ${required.length} keys in all seven locales; ${checked} native supplied values and ${locked} unchanged technical contract values; full direct parity.`);
