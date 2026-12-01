import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { createHash } from 'node:crypto';
import { auditCatalog, locales } from '../scripts/localization-catalog-audit.mjs';
import { parseDictionary } from '../scripts/localization-gateway.mjs';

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

const equipment = JSON.parse(readFileSync(new URL('../database/catalog/datacenter-equipment-20261124.json', import.meta.url)));
const equipmentReport = auditCatalog(equipment).target;
assert.equal(equipment.length, 74);
assert.equal(equipmentReport.leaves, 817);
const serverConstants = new Set(['Xeon E5-2600 v2', 'Xeon E5-2600 v3', 'Intel Xeon Scalable', 'DDR3', 'DDR4']);
const equipmentInvariantPaths = equipment.flatMap(record => record.data.specs.flatMap((spec, index) => {
    const root = '/'+record.slug+'/data/specs/'+index;
    if (record.kind === 'server') return serverConstants.has(spec.en) ? [root] : [];
    assert.match(spec.value.en, /^\d+(?: (?:U|mm|VA|W|Gb\/s|A|GB))?$/);
    return [root+'/value'];
}));
assert.equal(equipmentInvariantPaths.length, 147);
for (const locale of locales) {
    assert.deepEqual(equipmentReport.locales[locale].missing, []);
    assert.deepEqual(equipmentReport.locales[locale].invalid, []);
    assert.deepEqual(equipmentReport.locales[locale].extra, []);
    if (reviewLocales.includes(locale)) {
        assert.deepEqual(equipmentReport.locales[locale].identicalToEnglish, equipmentInvariantPaths);
    }
}
const previous = structuredClone(equipment);
for (const record of previous) {
    if (record.data.category !== 'storage') stripNewLocales(record);
}
const digest = value => createHash('sha256').update(JSON.stringify(value)).digest('hex');
// Exact complete batch-78 baseline: keep the translated storage records as
// well as every original FA/EN/TR value, reference and non-language property.
assert.equal(digest(previous), '944273336659fa0574b5cb94fdf9641e59df364f481f29180e420107bd2f0b11');
assert.equal(digest(storage), 'd718b72cee52041e08bd7447599720631388226c68d16a8f500e0d7e4c276315');

const decimalTokens = value => (value.match(/\d+(?:\.\d+)?/g) ?? []).sort();
const hardwareTokens = value => [...new Set(value.match(/(?:RAID|HDD|SSD|NAS|SAN|SATA|LFF|SFF|GbE|AMD Ryzen Embedded|ME5|PoE\+?|SFP\+?|QSFP\+?|DAC|10G|4G|SKU|CRS317|LAN Base|C13|C19|C20|C14|IEC-309|UPS|PDU|GDDR6|HBM2e|ECC|PCIe|Gen4|Gen5|TDP|SXM|HGX|NVL|A10|NVMe|SAS|Xeon|Scalable|Intel|DDR[345]|DIMM|Gen8|Gen9|Gen10|Gen11|Gen12|DL380|DL360|R730xd|R730|R750|PSU|iLO|EDSFF|E3\.S|HPC|RDIMM|LRDIMM|Proxmox|Smart Array|VPS|Gold|Silver|Platinum)/g) ?? [])];
function verifyReviewedText(source, value, label) {
    assert.equal(typeof value, 'string', label);
    assert.ok(value.trim(), label);
    assert.deepEqual(decimalTokens(value), decimalTokens(source), label+' numbers');
    assert.deepEqual(syntax(value), syntax(source), label+' placeholders/HTML/URLs');
    assert.deepEqual(value.match(/\*\*|🔴/g) ?? [], source.match(/\*\*|🔴/g) ?? [], label+' emphasis');
    assert.equal(value.split('\n\n').length, source.split('\n\n').length, label+' paragraphs');
    for (const token of hardwareTokens(source)) assert.ok(value.includes(token), label+' '+token);
}
function verifyEquipmentMap(object, label) {
    if (!object || typeof object !== 'object') return;
    if (Object.hasOwn(object, 'en')) {
        for (const locale of reviewLocales) {
            const source = Array.isArray(object.en) ? object.en : [object.en];
            const values = Array.isArray(object[locale]) ? object[locale] : [object[locale]];
            assert.equal(values.length, source.length, label+'/'+locale+' shape');
            for (const [index, original] of source.entries()) verifyReviewedText(original, values[index], label+'/'+locale+'/'+index);
        }
    }
    for (const [key, value] of Object.entries(object)) {
        if (!locales.includes(key)) verifyEquipmentMap(value, label+'/'+key);
    }
}
const suffixes = { rack: 'server rack', ups: 'UPS', switch: 'network switch', pdu: 'rack PDU', gpu: 'server GPU', storage: 'storage system', server: 'server' };
for (const record of equipment) {
    verifyEquipmentMap(record, record.slug);
    const suffix = suffixes[record.data.category ?? 'server'];
    const source = record.data.name.en;
    assert.ok(source.endsWith(' '+suffix));
    const model = source.slice(0, -suffix.length-1);
    for (const locale of reviewLocales) assert.ok(record.data.name[locale].includes(model), record.slug+'/'+locale+' model');
}
console.log('Datacenter catalog: all 74 records, 817 locale slots per language, 147 explicit invariant specifications.');

// These public maps are consumed as whole arrays/metadata, not necessarily
// referenced through literal translation keys. Audit without executing PHP.
const serializeMap = map => map instanceof Map ? [...map].map(([key, value]) => [key, serializeMap(value)]) : map;
function verifyConfigMaps(map, label) {
    if (!(map instanceof Map)) return 0;
    let leaves = 0;
    if (['fa','en','tr'].every(locale => map.has(locale))) {
        const en = map.get('en');
        const entries = en instanceof Map ? [...en] : [['', en]];
        for (const locale of reviewLocales) {
            const translated = map.get(locale);
            assert.equal(translated instanceof Map, en instanceof Map, label+'/'+locale+' type');
            if (en instanceof Map) assert.deepEqual([...translated.keys()], [...en.keys()], label+'/'+locale+' keys');
            for (const [key, source] of entries) {
                const value = translated instanceof Map ? translated.get(key) : translated;
                verifyReviewedText(source, value, label+'/'+locale+'/'+key);
                assert.notEqual(value, source, label+'/'+locale+' English fallback');
            }
        }
        for (const locale of reviewLocales) map.delete(locale);
        leaves += entries.length;
    }
    for (const [key, value] of map) {
        if (!locales.includes(key)) leaves += verifyConfigMaps(value, label+'/'+key);
    }
    return leaves;
}
for (const [file, count, baseline] of [
    ['hp_generations',40,'3bf58c5e4e2a931bcb5d152892b00d4e28a1180bcc9f366ebd9e6767181fe3eb'],
    ['hardware_topics',36,'b62c6961a6a0edc013d4b48749e4ea28d7ec61be0b63a541c677d9744eac5461'],
]) {
    const source = readFileSync(new URL('../config/'+file+'.php', import.meta.url), 'utf8');
    const map = parseDictionary(source);
    assert.equal(verifyConfigMaps(map, file), count);
    assert.equal(digest(serializeMap(map)), baseline, file+' reference values/metadata');
}
const modelSource = readFileSync(new URL('../app/Models/ServerPart.php', import.meta.url), 'utf8');
for (const [key, count, baseline] of [
    ['EQUIPMENT_CATEGORIES',5,'7bc2494179ec5ef27e24eacc0c5b4b656db25337682ad42d3844f0037777b1c7'],
    ['CATEGORIES',9,'e5c518ac7f86409b06032c65f5dbcd4ab6fa0fb532328cf7232ad256782beb34'],
    ['ATTR_LABELS',23,'c95c0c839d92d861c171242f8b837357853ea4f211389df50cae21ff8955f5c2'],
]) {
    const literal = modelSource.match(new RegExp('public const '+key+' = \\[([\\s\\S]*?)\\n    \\];'))[1];
    if (key === 'CATEGORIES') assert.ok(literal.includes('...self::EQUIPMENT_CATEGORIES,'));
    const map = parseDictionary('<?php return ['+literal.replace('...self::EQUIPMENT_CATEGORIES,','')+'];');
    assert.equal(verifyConfigMaps(map, key), count);
    assert.equal(digest(serializeMap(map)), baseline, key+' reference values/metadata');
}
console.log('Public dynamic hardware maps: 40 generation, 36 buying guide, 37 category/attribute leaves per language; base values preserved.');
