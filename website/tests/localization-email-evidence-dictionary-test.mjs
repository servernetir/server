import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const read = locale => flatten(parseDictionary(readFileSync(new URL(`../lang/${locale}/email-evidence-review.php`, import.meta.url), 'utf8')));
const source = read('en');
// Complete direct parity, including dynamically selected states, sources,
// reasons and the immutable review-history and document-association messages.
const required = [...source.keys()].sort();
for (const key of ['review_only', 'state_verified', 'state_rejected', 'state_revoked', 'source_web_form', 'source_written_consent', 'source_account_opt_in', 'source_other_documented', 'reason_evidence_checked', 'reason_missing_evidence', 'reason_identity_mismatch', 'reason_not_marketing_consent', 'reason_ambiguous_evidence', 'reason_invalidated', 'reason_recipient_withdrawal', 'reason_administrative_prevent']) {
    assert.ok(source.has(key), `Missing evidence source key: ${key}`);
}
let checked = 0;
for (const locale of ['fa', 'tr']) {
    assert.deepEqual([...read(locale).keys()].sort(), [...source.keys()].sort(), `${locale}: reference parity`);
}
for (const locale of ['ru', 'az', 'fr', 'ar']) {
    const actual = read(locale);
    assert.deepEqual([...actual.keys()].sort(), required, `${locale}: full key parity`);
    for (const [key, value] of actual) {
        assert.ok(source.has(key), `${locale}/${key}: unexpected key`);
        const expected = source.get(key);
        assert.equal(validateValue(key, expected, value, locale), null, `${locale}/${key}`);
        for (const token of ['CSV', 'YYYY-MM-DD', 'email,consent_date,consent_reference', '1 MB', 'ID']) {
            if (expected.includes(token)) assert.ok(value.includes(token), `${locale}/${key}: ${token}`);
        }
        checked++;
    }
}
console.log(`Email consent evidence dictionary: ${required.length} keys in all seven locales, ${checked} native values in the four new locales; full direct dictionary parity.`);
