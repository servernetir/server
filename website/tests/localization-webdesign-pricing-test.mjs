import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const source = readFileSync(new URL('../config/webdesign.php', import.meta.url), 'utf8');
const config = parseDictionary(source);
const pricing = config.get('pricing');
const locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
const reviewed = ['ru', 'az', 'fr', 'ar'];
const maps = [];
const take = (value, path) => {
    assert.ok(value instanceof Map, path);
    assert.deepEqual([...value.keys()], locales, path);
    maps.push([path, value]);
};

for (const key of ['kicker', 'h2', 'lead', 'discount_badge', 'discount_note']) {
    take(pricing.get(key), `pricing.${key}`);
}
for (const [index, plan] of [...pricing.get('plans')].entries()) {
    for (const key of ['name', 'for', 'time', 'cta']) {
        take(plan.get(key), `pricing.plans.${index}.${key}`);
    }
    for (const [featureIndex, feature] of [...plan.get('features')].entries()) {
        take(feature, `pricing.plans.${index}.features.${featureIndex}`);
    }
}
take(pricing.get('care').get('text'), 'pricing.care.text');
assert.equal(maps.length, 34, 'reviewed pricing maps');

for (const [path, map] of maps) {
    const english = map.get('en');
    for (const locale of reviewed) {
        const value = map.get(locale);
        assert.equal(validateValue(`webdesign.${path}`, english, value, locale), null, `${path}/${locale}`);
        assert.notEqual(value.trim().toLowerCase(), english.trim().toLowerCase(), `${path}/${locale}: copied English`);
    }
}
for (const locale of locales) {
    const care = pricing.get('care').get('text').get(locale);
    assert.deepEqual([...care.matchAll(/\{[ab]\}/g)].map(match => match[0]).sort(), ['{a}', '{b}'], `care placeholders/${locale}`);
}

for (const contract of [
    "'discount_pct' => 20",
    "'price' => ['irt' => 48_000_000, 'eur' => 1400]",
    "'price' => ['irt' => 105_000_000, 'eur' => 2900]",
    "'price' => ['irt' => 260_000_000, 'eur' => 6500, 'from' => true]",
    "'hosting' => ['irt' => 3_500_000, 'eur' => 90]",
    "'social' => ['irt' => 18_000_000, 'eur' => 650]",
]) {
    assert.ok(source.includes(contract), `unchanged commercial contract: ${contract}`);
}

console.log(`Web-design pricing: ${maps.length} maps × ${reviewed.length} reviewed locales; prices and placeholders preserved.`);
