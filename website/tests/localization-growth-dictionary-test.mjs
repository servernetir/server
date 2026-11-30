import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const read = locale => flatten(parseDictionary(readFileSync(new URL(`../lang/${locale}/growth.php`, import.meta.url), 'utf8')));
const source = read('en');
// Check the entire dictionary, including indirectly selected status and error
// labels in the scheduler and supervisor; never use the Laravel fallback.
const required = [...source.keys()].sort();
// The dashboard constructs these keys by concatenating values from
// GrowthAutopilot and HermesSupervisor rather than literal translation calls.
const dynamic = {
    auto_state_: ['paused', 'delegation_missing', 'working', 'waiting_source', 'topic_pool_empty', 'blocked', 'backlog_full', 'budget_exhausted', 'awaiting_review', 'before_window', 'ready'],
    auto_stage_: ['blocked', 'waiting_source', 'text_queued', 'image_queued', 'review_ready'],
    auto_code_: ['topic_pool_empty', 'source_unavailable', 'generation_unavailable', 'no_supported_model_or_key', 'budget_exhausted', 'failed_job_requires_review', 'operator_changed_content', 'generation_not_queued', 'quality_review_required', 'claims_review_required'],
    engine_: ['unknown', 'stale', 'running', 'ok', 'paused', 'failed', 'circuit_open'],
    supervisor_state_: ['unavailable', 'paused', 'delegation_missing', 'ready'],
};
for (const [prefix, states] of Object.entries(dynamic)) {
    for (const state of states) assert.ok(source.has(prefix + state), `Missing dynamic source key: ${prefix}${state}`);
}
let checked = 0;
for (const locale of ['fa', 'tr']) {
    assert.deepEqual([...read(locale).keys()].sort(), [...source.keys()].sort(), `${locale}: reference parity`);
}
for (const locale of ['ru', 'az', 'fr', 'ar']) {
    const actual = read(locale);
    assert.deepEqual([...actual.keys()].sort(), required, `${locale}: full growth key parity`);
    for (const [key, value] of actual) {
        assert.ok(source.has(key), `${locale}/${key}: unexpected key`);
        const expected = source.get(key);
        assert.equal(validateValue(key, expected, value, locale), null, `${locale}/${key}`);
        for (const token of ['ServerNet', 'URL', 'SEO', 'Hermes', 'Gateway', 'Markdown', 'Drive', 'Google Drive', 'UTC', 'Bale', 'AI Gateway', 'HMAC', 'ChatGPT', 'Claude', 'JSON', 'Notebook', 'GSC', 'ROI', 'CMS', 'AI Pro', 'API', 'drive.file', 'OAuth', 'VPS', 'GPU', 'growth:run', 'servernet.cloud', 'SLA', 'service:ID']) {
            if (expected.includes(token)) assert.ok(value.includes(token), `${locale}/${key}: ${token}`);
        }
        if (key === 'scope') assert.ok(value.includes('general'), `${locale}/${key}: general`);
        checked++;
    }
}
console.log(`Growth dictionary coverage: ${required.length} keys in all seven locales, ${checked} native values in the four new locales; full direct dictionary parity.`);
