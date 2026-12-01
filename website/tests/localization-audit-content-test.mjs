import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

// Test literal public copy, including the indirectly selected report check
// keys. Do not boot the application or make a site-audit request.
const read = path => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8');
const config = parseDictionary(read('config/tools.php'));
const fixes = parseDictionary(read('resources/content/audit-fixes.php'));
const locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
const reviewed = ['ru', 'az', 'fr', 'ar'];
const exactKeys = (map, keys, label) => {
    assert.ok(map instanceof Map, `${label}: expected a literal map`);
    assert.deepEqual([...map.keys()].sort(), [...keys].sort(), label);
};
const text = (value, label) => {
    assert.equal(typeof value, 'string', label);
    assert.ok(value.trim(), `${label}: empty`);
};

// These standard header/technical labels and the French cognate are not
// untranslated prose. Keep their exact spelling, not a blanket exception.
const headerNames = ['x_content_type', 'csp', 'referrer_policy', 'permissions_policy'];
const shared = (key, locale) =>
    headerNames.some(header => key === `checks.${header}.t`) ||
    (key === 'categories.seo.label' && locale !== 'ar') ||
    (key === 'checks.compression.t' && locale === 'fr');

function reviewText(key, source, target, locale) {
    text(source, `${key}/en`);
    text(target, `${key}/${locale}`);
    const invariant = shared(key, locale);
    if (invariant) {
        assert.equal(target, source, `${key}/${locale}: standard label`);
    } else {
        assert.notEqual(target.trim().toLowerCase(), source.trim().toLowerCase(), `${key}/${locale}: English copy`);
    }
    assert.equal(validateValue(key, source, target, locale, !invariant), null, `${key}/${locale}: text contract`);
}

exactKeys(config, ['categories', 'audience', 'checks'], 'tools config');
const categories = config.get('categories');
const audience = config.get('audience');
const checks = config.get('checks');
exactKeys(audience, categories.keys(), 'audience matches every category');
assert.equal(categories.size, 7, 'existing seven dimensions');

// Identifier inventory only; no scanner is loaded or invoked.
const required = new Set([...read('app/Services/SiteAudit.php').matchAll(/check\('([a-z0-9_]+)'/g)].map(match => match[1]));
assert.ok(required.has('cert_issuer'));
exactKeys(checks, required, 'metadata for every check, no orphan metadata');
exactKeys(fixes, [...required].filter(key => key !== 'cert_issuer'), 'every actionable check; cert_issuer is informational');

for (const [group, rows] of [['categories', categories], ['audience', audience]]) {
    for (const [key, row] of rows) {
        exactKeys(row, group === 'categories' ? ['icon', ...locales] : locales, `${group}.${key}`);
        if (group === 'categories') text(row.get('icon'), `${group}.${key}/icon`);
        for (const locale of locales) text(row.get(locale), `${group}.${key}/${locale}`);
        for (const locale of reviewed) reviewText(`${group}.${key}.label`, row.get('en'), row.get(locale), locale);
    }
}

for (const [key, row] of checks) {
    exactKeys(row, locales, `checks.${key}`);
    for (const locale of locales) {
        exactKeys(row.get(locale), ['t', 'd'], `checks.${key}/${locale}`);
        for (const field of ['t', 'd']) text(row.get(locale).get(field), `checks.${key}.${field}/${locale}`);
    }
    for (const locale of reviewed) {
        for (const field of ['t', 'd']) reviewText(`checks.${key}.${field}`, row.get('en').get(field), row.get(locale).get(field), locale);
    }
}

// Only these existing examples contain user-facing words. Match the precise
// example structure so localizing a label cannot change any technical token.
const samplePatterns = new Map([
    ['title', /^<title>([^<>]+) — ServerNet<\/title>$/u],
    ['img_alt', /^<img src="server\.webp" alt="([^"<>]+)">\n<img src="pattern\.svg" alt="">$/u],
    ['a11y_labels', /^<label for="email">([^<>]+)<\/label>\n<input id="email" type="email">\n\n<input type="search" aria-label="([^"<>]+)">$/u],
    ['a11y_names', /^<button aria-label="([^"<>]+)"><svg …><\/svg><\/button>$/u],
    ['a11y_tabindex', /^<!-- ([^<>]+) --> <div tabindex="3">\n<!-- ([^<>]+) --> <div tabindex="0">$/u],
]);

for (const [key, row] of fixes) {
    exactKeys(row, locales, `fixes.${key}`);
    for (const locale of locales) {
        const entry = row.get(locale);
        exactKeys(entry, ['fix', 'code'], `fixes.${key}/${locale}`);
        text(entry.get('fix'), `fixes.${key}/${locale}`);
        const code = entry.get('code');
        assert.ok(code === null || typeof code === 'string', `fixes.${key}.code/${locale}`);
    }
    const source = row.get('en');
    for (const locale of reviewed) {
        const target = row.get(locale);
        reviewText(`fixes.${key}.fix`, source.get('fix'), target.get('fix'), locale);
        const originalCode = source.get('code');
        const code = target.get('code');
        if (key === 'lang' || key === 'a11y_lang') {
            assert.equal(code, `<html lang="${locale}" dir="${locale === 'ar' ? 'rtl' : 'ltr'}">`, `${key}/${locale}`);
        } else if (samplePatterns.has(key)) {
            assert.equal(typeof code, 'string', `${key}/${locale}: sample`);
            const pattern = samplePatterns.get(key);
            const original = originalCode.match(pattern);
            const localized = code.match(pattern);
            assert.ok(original && localized, `${key}/${locale}: sample structure and fixed attributes`);
            for (let i = 1; i < original.length; i++) reviewText(`example.${key}.text${i}`, original[i], localized[i], locale);
        } else {
            assert.equal(code, originalCode, `${key}/${locale}: unchanged technical sample or null`);
        }
    }
}

console.log(`Audit localization: ${categories.size} categories, ${audience.size} audiences, ${checks.size} checks and ${fixes.size} remedies in all seven locales; code contracts preserved.`);
