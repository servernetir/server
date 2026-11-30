import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const read = locale => flatten(parseDictionary(readFileSync(new URL(`../lang/${locale}/growth.php`, import.meta.url), 'utf8')));
const source = read('en');
// Batch 62: these labels and workflow messages are independently complete.
// Later batches can extend the same dictionaries without weakening coverage.
const required = `center overview sociality calendar creative seo knowledge hermes research analytics integrations automation costs settings draft review approved scheduled published failed candidate verified rejected outdated saved queued completed processing new title brief body locale channel format objective target campaign create save search all empty open status version time timezone date generate model kind text image aspect quote confirm_cost maxcost actual unknown submit preview review_confirm export archive consent archived upload rights assets history jobs duration attempts day month remaining budget_note`.split(' ');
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
        for (const token of ['ServerNet', 'URL', 'SEO', 'Hermes', 'Gateway', 'Markdown', 'Drive', 'Google Drive', 'UTC']) {
            if (expected.includes(token)) assert.ok(value.includes(token), `${locale}/${key}: ${token}`);
        }
        checked++;
    }
}
console.log(`Growth dictionary coverage: ${required.length} required keys in each new locale, ${checked} native supplied values; remaining keys are not counted as translated.`);
