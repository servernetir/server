import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

// All existing lookup pages must contain native detail copy, not merely a
// localized navigation label. Read literal PHP maps without executing them.
const lookupSource = parseDictionary(readFileSync(new URL('../config/lookup.php', import.meta.url), 'utf8')).get('types');
const lookupCopy = parseDictionary(readFileSync(new URL('../config/lookup-record-copy.php', import.meta.url), 'utf8'));
const lookupLocales = ['ru', 'az', 'fr', 'ar'];
assert.deepEqual([...lookupCopy.keys()], [...lookupSource.keys()], 'Lookup detail inventory');
let nativeLookupValues = 0;
for (const [tool, source] of lookupSource) {
    const english = flatten(source.get('en'));
    for (const locale of ['fa', 'tr']) {
        const localized = flatten(source.get(locale));
        assert.deepEqual([...localized.keys()].sort(), [...english.keys()].sort(), `${tool}/${locale} base detail shape`);
        assert([...localized.values()].every(value => typeof value === 'string' && value.trim()), `${tool}/${locale} empty field`);
    }
    const expected = new Map(english);
    expected.delete('t');
    if (!['blacklist', 'global-ping'].includes(tool)) expected.delete('placeholder');
    assert.deepEqual([...lookupCopy.get(tool).keys()], lookupLocales, `${tool} reviewed locales`);
    for (const locale of lookupLocales) {
        const localized = flatten(lookupCopy.get(tool).get(locale));
        assert.deepEqual([...localized.keys()], [...expected.keys()], `${tool}/${locale} detail shape`);
        for (const [field, value] of expected) {
            assert.equal(validateValue(field, value, localized.get(field), locale), null, `${tool}/${locale}/${field}`);
            nativeLookupValues++;
        }
    }
}
console.log(`Offline lookup coverage: ${lookupSource.size} pages, ${nativeLookupValues} validated native detail fields.`);
