import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const config = parseDictionary(readFileSync(new URL('../config/solutions.php', import.meta.url), 'utf8'));
const languages = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
const reviewed = ['ru', 'az', 'fr', 'ar'];
const slugs = ['ai-agents', 'infrastructure', 'managed', 'seo-services', 'web-design', 'remote', 'bpmn-designer'];
const sorted = keys => [...keys].sort();
const fixedValues = new Set([
    'E2E', 'Windows', 'Android', 'Mac', 'iPhone', 'Windows, Android, Mac, iPhone',
    'ServerNet Remote',
    'arm64 · APK', 'Apple Silicon · DMG', 'IPA · Sideload',
    'BPMN 2.0', 'XML + SVG', '—',
]);
const fixed = (key, value) => typeof value !== 'string'
    || key.endsWith('.href') || key.endsWith('_href') || key.endsWith('.icon') || key.endsWith('.platform')
    || value === '24/7' || /^\d+(?:ms)?$/.test(value) || fixedValues.has(value);
const technical = [
    'ServerNet', 'WhatsApp', 'Telegram', 'Instagram', 'Google', 'CRM', 'API', 'SLA',
    'TeamViewer', 'AnyDesk', 'Windows', 'Android', 'Mac', 'iPhone', 'APK', 'DMG',
    'IPA', 'VPN', 'IP', 'BPMN', 'BPMS', 'ERP', 'XML', 'SVG', 'Camunda',
    'Flowable', 'RTL', 'SMS', 'bpmn.io',
];
const nativeSameAsEnglish = new Set([
    'infrastructure.cta2.label/fr', 'infrastructure.features_badge/fr',
    'managed.cta2.label/fr', 'managed.features_badge/fr',
    'remote.downloads.0.meta/fr',
]);

function shape(a, b, label) {
    if (a instanceof Map) {
        assert.ok(b instanceof Map, label);
        assert.deepEqual(sorted(b.keys()), sorted(a.keys()), label);
        for (const [k, value] of a) shape(value, b.get(k), `${label}.${k}`);
    } else if (typeof a === 'string') {
        assert.equal(typeof b, 'string', label);
        assert.ok(b.trim(), `${label}: empty text`);
    } else {
        assert.equal(b, a, `${label}: scalar contract`);
    }
}

let fields = 0;
let fixedContracts = 0;
for (const slug of slugs) {
    const solution = config.get(slug);
    const source = solution.get('en');
    const ref = flatten(source);
    fields += ref.size;
    assert.deepEqual(sorted(solution.keys()), sorted(['icon', 'accent', ...languages]), slug);
    for (const locale of languages) shape(source, solution.get(locale), `${slug}/${locale}`);

    for (const locale of reviewed) {
        const target = flatten(solution.get(locale));
        const allowed = locale === 'ru' ? /[\p{Script=Cyrillic}\p{Script=Latin}]/u
            : locale === 'ar' ? /[\p{Script=Arabic}\p{Script=Latin}]/u : /\p{Script=Latin}/u;
        for (const [key, value] of ref) {
            const copy = target.get(key);
            const label = `${slug}.${key}/${locale}`;
            if (fixed(key, value)) {
                assert.equal(copy, value, `${label}: route, icon or numeric display constant`);
                continue;
            }
            if (copy.trim().toLowerCase() === value.trim().toLowerCase()) {
                assert.ok(nativeSameAsEnglish.has(label), `${label}: copied English`);
            } else {
                assert.equal(validateValue(`solutions.${slug}.${key}`, value, copy, locale), null, label);
            }
            for (const letter of copy) {
                if (/\p{L}/u.test(letter)) assert.ok(allowed.test(letter), `${label}: unexpected script`);
            }
            for (const token of technical.filter(t => value.includes(t))) assert.ok(copy.includes(token), `${label}: missing ${token}`);
        }
    }
    fixedContracts += [...ref].filter(([key, value]) => fixed(key, value)).length;
}

console.log(`${slugs.length} solutions: ${fields} fields per locale in all seven languages, ${fixedContracts} fixed contracts preserved.`);
