import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createHash } from 'node:crypto';
import { auditCatalog, locales } from '../scripts/localization-catalog-audit.mjs';

const text = { fa: 'متن', en: 'text', tr: 'metin' };
const sample = auditCatalog([
    {
        slug: 'fixture', kind: 'server',
        data: {
            specs: [{ label: text, ...text, ru: 'текст' }],
            strengths: {
                fa: ['الف', 'ب'], en: ['A', 'B'], tr: ['A', 'B'],
                ru: ['А'], az: 'not a list', fr: ['A', '', 'extra'], ar: ['أ', 'ب'],
            },
        },
    },
    {
        slug: 'existing-fixture', existing_id: 1,
        before: { body: text },
        data: { body: text },
        patch: { body: text },
    },
]);
assert.equal(sample.target.maps, 4);
assert.equal(sample.target.leaves, 5);
assert.equal(sample.target.listMaps, 1);
assert.deepEqual(sample.target.locales.ru.missing, [
    '/fixture/data/specs/0/label', '/fixture/data/strengths/1', '/existing-fixture/patch/body',
]);
assert.deepEqual(sample.target.locales.az.invalid, ['/fixture/data/strengths/0', '/fixture/data/strengths/1']);
assert.deepEqual(sample.target.locales.fr.invalid, ['/fixture/data/strengths/1']);
assert.deepEqual(sample.target.locales.fr.extra, ['/fixture/data/strengths/2']);
assert.deepEqual(sample.target.locales.fr.identicalToEnglish, ['/fixture/data/strengths/0']);
assert.equal(sample.guards.maps, 1);
assert.equal(sample.unused.maps, 1);
assert.deepEqual(sample.guards.locales.ru.missing, ['/existing-fixture/before/body']);
assert.deepEqual(auditCatalog({ fa: 'متن', tr: 'metin' }).target.locales.en.missing, ['']);
assert.deepEqual(auditCatalog({ ...text, fr: null }).target.locales.fr.invalid, ['']);

const catalog = JSON.parse(readFileSync(new URL('../database/catalog/hardware-growth-20261123.json', import.meta.url), 'utf8'));
const { target, guards, unused } = auditCatalog(catalog);
assert.equal(catalog.length, 5);
assert.equal(guards.maps, 0);
assert.equal(unused.maps, 0);
assert.equal(target.maps, 63);
assert.equal(target.listMaps, 6);
assert.equal(target.leaves, 69);
// Machine-readable specifications, not untranslated prose. All other
// English-identical values are rejected, including form-factor descriptions.
const constants = ['gpu-nvidia-a40', 'gpu-nvidia-l4'].flatMap(slug =>
    [0, 1, 2].map(index => '/'+slug+'/data/specs/'+index+'/value'));
for (const locale of locales) {
    const stats = target.locales[locale];
    assert.deepEqual(stats.missing, [], locale+' missing');
    assert.deepEqual(stats.invalid, [], locale+' invalid shape/text');
    assert.deepEqual(stats.extra, [], locale+' extra list items');
    if (['ru', 'az', 'fr', 'ar'].includes(locale)) {
        assert.deepEqual(stats.identicalToEnglish, constants, locale+' English copies');
    }
}

const numberTokens = value => (value.match(/\d+/g) ?? []).sort();
const fixedTokens = value => [...new Set(value.match(/\b(?:NVIDIA|A40|L4|Ampere|ECC|GDDR6|PCIe|Gen4|Gen5|vGPU|TDP|R750|R760|DDR4|DDR5|Xeon|Scalable|Intel|DIMMs?|PowerEdge|DL380|Gen12|Gen9|Gen10|HPE|ProLiant|Compute|QuickSpecs|SAS|SATA|NVMe|GB|TB|W|2U|x16)\b/g)?.map(token => token === 'DIMMs' ? 'DIMM' : token) ?? [])].sort();
const syntax = value => value.match(/https?:\/\/[^\s]+|<\/?[A-Za-z][^>]*>|(?<=\s):[a-zA-Z_][\w]*/g) ?? [];
function verifyMap(map, path) {
    if (map === null || typeof map !== 'object') return;
    if (['fa', 'en', 'tr'].every(locale => Object.hasOwn(map, locale))) {
        const english = Array.isArray(map.en) ? map.en : [map.en];
        for (const locale of ['ru', 'az', 'fr', 'ar']) {
            const copy = Array.isArray(map[locale]) ? map[locale] : [map[locale]];
            for (let index = 0; index < english.length; index++) {
                const original = english[index];
                const translated = copy[index];
                const label = path+'/'+locale+'/'+index;
                // Arabic naturally spells the ordinal; preserve its exact
                // meaning when EN spells the same number as "3rd Gen".
                const numericTranslation = locale === 'ar' && original.includes('3rd Gen')
                    ? translated.replace('الجيل الثالث', 'الجيل 3') : translated;
                assert.deepEqual(numberTokens(numericTranslation), numberTokens(original), label+' numbers');
                for (const token of fixedTokens(original)) {
                    // Hardware names, protocols and units must stay copyable;
                    // surrounding text and the word order are localized.
                    assert.ok(fixedTokens(translated).includes(token), label+' token '+token);
                }
                assert.deepEqual(syntax(translated), syntax(original), label+' placeholders/HTML/URLs');
                assert.equal(translated.split('\n\n').length, original.split('\n\n').length, label+' paragraphs');
            }
        }
    }
    for (const [key, child] of Object.entries(map)) {
        if (!locales.includes(key)) verifyMap(child, path+'/'+key);
    }
}
verifyMap(catalog, '');
console.log('Catalog localization audit: mixed spec and list shape, guard separation, 5 product records, 276 locale slots, review of 24 unchanged technical values.');

const storage = JSON.parse(readFileSync(new URL('../database/catalog/datacenter-equipment-20261124.json', import.meta.url)))
    .filter(record => record.data.category === 'storage');
const storageReport = auditCatalog(storage).target;
assert.equal(storage.length, 19);
assert.equal(storageReport.leaves, 180);
const reviewLocales = ['ru', 'az', 'fr', 'ar'];
const invariantPaths = storage.flatMap(record => record.data.specs.map((_, index) =>
    '/'+record.slug+'/data/specs/'+index+'/value'));
assert.equal(invariantPaths.length, 33);
for (const locale of reviewLocales) {
    assert.deepEqual(storageReport.locales[locale].missing, []);
    assert.deepEqual(storageReport.locales[locale].invalid, []);
    assert.deepEqual(storageReport.locales[locale].extra, []);
    assert.deepEqual(storageReport.locales[locale].identicalToEnglish, invariantPaths);
}
// Preserve the exact non-localization source, including manufacturer links,
// product identifiers, stock/price flags and the three reference languages.
const stripped = structuredClone(storage);
function stripNewLocales(object) {
    if (!object || typeof object !== 'object') return;
    if (Object.hasOwn(object, 'en')) {
        for (const locale of reviewLocales) delete object[locale];
    }
    for (const value of Object.values(object)) stripNewLocales(value);
}
stripNewLocales(stripped);
assert.equal(createHash('sha256').update(JSON.stringify(stripped)).digest('hex'),
    '1371a2f7a785ab0ef4ecaa202cfd147546351d8af3a3e4201ae7c402f1fa1399');
function verifyStorageMap(map, label) {
    if (!map || typeof map !== 'object') return;
    if (Object.hasOwn(map, 'en')) {
        for (const locale of reviewLocales) {
            const value = map[locale];
            assert.deepEqual(numberTokens(value), numberTokens(map.en), label+'/'+locale+' numbers');
            assert.deepEqual(syntax(value), syntax(map.en), label+'/'+locale+' syntax');
            assert.equal(value.split('\n\n').length, map.en.split('\n\n').length, label+'/'+locale+' paragraphs');
            const protocols = map.en.match(/(?:RAID|HDD|SSD|NAS|SAN|SATA|LFF|SFF|GbE|AMD Ryzen Embedded|ME5)/g) ?? [];
            for (const term of protocols) assert.ok(value.includes(term), label+'/'+locale+' '+term);
        }
    }
    for (const [key, value] of Object.entries(map)) {
        if (!locales.includes(key)) verifyStorageMap(value, label+'/'+key);
    }
}
for (const record of storage) verifyStorageMap(record, record.slug);
console.log('Storage catalog: 19 product records, 720 locale slots, 132 invariant specification values.');
