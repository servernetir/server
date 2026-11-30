import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const read = locale => flatten(parseDictionary(readFileSync(new URL(`../lang/${locale}/email-evidence-review.php`, import.meta.url), 'utf8')));
const source = read('en');
// Independently completed intake and dashboard states. The remaining review
// and document-decision labels are deliberately not counted as complete.
const required = `title back intro stage_title stage_help identifier_note sample file acknowledge stage_button stage_result count_rows count_added count_duplicates no_message contact_id consent_date imported_at state review_only empty invalid_input csv_required csv_header csv_invalid csv_limit hero_label hero_title overview total_records total_note pending_records pending_note eligible_records eligible_note error_title upload_intro file_limits review_notice guide_title step_prepare step_record step_review step_review_help sample_label sample_note history_title history_note records_label empty_help review_workflow_notice review_unavailable verified_records verified_note rejected_records rejected_note revoked_records revoked_note review_action state_verified state_rejected state_revoked`.split(' ');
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
        for (const token of ['CSV', 'YYYY-MM-DD', 'email,consent_date,consent_reference', '1 MB', 'ID']) {
            if (expected.includes(token)) assert.ok(value.includes(token), `${locale}/${key}: ${token}`);
        }
        checked++;
    }
}
console.log(`Email consent evidence dictionary: ${required.length} required intake keys per new locale; ${checked} native values supplied, remaining review keys not counted.`);
