// Read-only inventory of public catalog language maps. A translation map may
// also be a spec row (with a nested label) or contain a list in each locale.
// The importer uses "before" only as a drift guard, not as localized output.
import { readdirSync, readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { resolve } from 'node:path';

export const locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
const referenceLocales = ['en', 'fa', 'tr'];
const isText = value => typeof value === 'string' && value.trim() !== '';
const isShape = value => isText(value) || Array.isArray(value);
const pointer = (path, key) => path + '/' + String(key).replaceAll('~', '~0').replaceAll('/', '~1');
const empty = () => ({
    maps: 0,
    leaves: 0,
    listMaps: 0,
    locales: Object.fromEntries(locales.map(locale => [locale, {
        missing: [], invalid: [], extra: [], identicalToEnglish: [],
    }])),
});

function visit(value, path, result) {
    if (value === null || typeof value !== 'object') return;
    const map = !Array.isArray(value) && locales.some(locale => Object.hasOwn(value, locale));
    if (map) {
        // Prefer EN; if its shape is absent, use another reference to expose
        // the missing/invalid EN slot instead of silently ignoring the map.
        const reference = referenceLocales.map(locale => value[locale]).find(isShape);
        const list = Array.isArray(reference);
        const fields = list ? reference.map((_, index) => pointer(path, index)) : [path];
        result.maps++;
        result.leaves += fields.length;
        if (list) result.listMaps++;
        for (const locale of locales) {
            const stats = result.locales[locale];
            if (!Object.hasOwn(value, locale)) {
                stats.missing.push(...fields);
                // Empty-list shapes still need a locale key.
                if (!fields.length) stats.missing.push(path);
                continue;
            }
            const copy = value[locale];
            if (!list) {
                if (!isText(copy)) stats.invalid.push(path);
                else if (locale !== 'en' && copy === value.en) stats.identicalToEnglish.push(path);
                continue;
            }
            if (!Array.isArray(copy)) {
                stats.invalid.push(...(fields.length ? fields : [path]));
                continue;
            }
            for (let index = 0; index < fields.length; index++) {
                const slot = fields[index];
                if (index >= copy.length) stats.missing.push(slot);
                else if (!isText(copy[index])) stats.invalid.push(slot);
                else if (locale !== 'en' && Array.isArray(value.en) && copy[index] === value.en[index]) {
                    stats.identicalToEnglish.push(slot);
                }
            }
            for (let index = fields.length; index < copy.length; index++) {
                stats.extra.push(pointer(path, index));
            }
        }
    }
    // Do not return early for a spec with direct locale values AND a label.
    for (const [key, child] of Object.entries(value)) {
        if (!map || !locales.includes(key)) visit(child, pointer(path, key), result);
    }
}

export function auditCatalog(catalog) {
    const target = empty();
    const guards = empty();
    const unused = empty();
    if (Array.isArray(catalog)) {
        for (const [index, record] of catalog.entries()) {
            const path = pointer('', record?.slug ?? index);
            if (record && typeof record === 'object' && Object.hasOwn(record, 'slug')) {
                for (const [field, value] of Object.entries(record)) {
                    const bucket = field === 'before' ? guards
                        : field === 'data' && Object.hasOwn(record, 'existing_id') ? unused : target;
                    visit(value, pointer(path, field), bucket);
                }
            } else {
                visit(record, path, target);
            }
        }
    } else {
        visit(catalog, '', target);
    }
    return { target, guards, unused };
}

export function summarize(result) {
    return {
        ...result,
        locales: Object.fromEntries(Object.entries(result.locales).map(([locale, stats]) => [
            locale, Object.fromEntries(Object.entries(stats).map(([key, paths]) => [key, paths.length])),
        ])),
    };
}

function main() {
    const directory = fileURLToPath(new URL('../database/catalog/', import.meta.url));
    const detailed = process.argv.includes('--details');
    const files = Object.fromEntries(readdirSync(directory).filter(name => name.endsWith('.json')).sort().map(name => {
        const result = auditCatalog(JSON.parse(readFileSync(resolve(directory, name), 'utf8')));
        return [name, detailed ? result : Object.fromEntries(
            Object.entries(result).map(([kind, stats]) => [kind, summarize(stats)]),
        )];
    }));
    // Only structural counts or paths, never customer data or source values.
    // Equality with English is a review candidate (including model numbers,
    // units, protocol names); it is NOT automatically credited as translation.
    console.log(JSON.stringify(files, null, 2));
}

if (process.argv[1] && resolve(process.argv[1]) === fileURLToPath(import.meta.url)) main();
