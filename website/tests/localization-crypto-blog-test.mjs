import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const read = (locale, group) => flatten(parseDictionary(readFileSync(new URL(`../lang/${locale}/${group}.php`, import.meta.url), 'utf8')));
const groups = ['crypto-hosting', 'daily-blog', 'google-discovery'];
const locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
let checked = 0;
for (const group of groups) {
    const reference = read('en', group);
    for (const locale of locales) {
        const actual = read(locale, group);
        assert.deepEqual([...actual.keys()].sort(), [...reference.keys()].sort(), `${locale}/${group} direct leaf parity`);
        for (const [key, value] of actual) {
            assert.equal(typeof value, 'string', `${locale}/${group}/${key}`);
            assert.ok(value.trim());
            if (['ru', 'az', 'fr', 'ar'].includes(locale)) {
                const source = reference.get(key);
                assert.equal(validateValue(key, source, value, locale), null, `${locale}/${group}/${key}`);
                for (const token of ['USDT', 'ServerNet', 'GPU', 'VPS', 'API', 'n8n', 'Google', 'Search Console']) {
                    if (source.includes(token)) assert.ok(value.includes(token), `${locale}/${group}/${key}: ${token}`);
                }
                checked++;
            }
        }
    }
}
const page = readFileSync(new URL('../resources/views/pages/crypto-hosting.blade.php', import.meta.url), 'utf8');
const crypto = read('en', 'crypto-hosting');
for (const product of ['cloud', 'hourly', 'gpu', 'ai', 'domains', 'n8n']) {
    assert.ok(page.includes(`'${product}' => [`));
    for (const field of ['name', 'detail', 'cta']) assert.ok(crypto.has(`cards.${product}.${field}`));
}
for (let i = 0; i < 4; i++) for (const field of ['question', 'answer']) assert.ok(crypto.has(`faq.${i}.${field}`));
assert.ok(page.includes("@foreach(__('crypto-hosting.faq') as $item)"));
console.log(`Direct dictionary coverage: ${groups.length} complete groups, ${checked} validated new-locale values; no network calls.`);
