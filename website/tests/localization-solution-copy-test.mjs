import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const config = parseDictionary(readFileSync(new URL('../config/solutions.php', import.meta.url), 'utf8'));
const languages = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
const reviewed = ['ru', 'az', 'fr', 'ar'];
const solution = config.get('ai-agents');
const source = solution.get('en');
const ref = flatten(source);
const sorted = keys => [...keys].sort();
const fixed = key => key.endsWith('.href') || key.endsWith('.icon') || key === 'stats.0.n';
const technical = ['ServerNet', 'WhatsApp', 'Telegram', 'Instagram', 'CRM', 'API'];

function shape(a, b, label) {
    if (a instanceof Map) {
        assert.ok(b instanceof Map, label);
        assert.deepEqual(sorted(b.keys()), sorted(a.keys()), label);
        for (const [k, value] of a) shape(value, b.get(k), `${label}.${k}`);
    } else {
        assert.equal(typeof b, 'string', label);
        assert.ok(b.trim(), `${label}: empty text`);
    }
}

assert.deepEqual(sorted(solution.keys()), sorted(['icon', 'accent', ...languages]));
for (const locale of languages) shape(source, solution.get(locale), `ai-agents/${locale}`);

for (const locale of reviewed) {
    const target = flatten(solution.get(locale));
    const allowed = locale === 'ru' ? /[\p{Script=Cyrillic}\p{Script=Latin}]/u
        : locale === 'ar' ? /[\p{Script=Arabic}\p{Script=Latin}]/u : /\p{Script=Latin}/u;
    for (const [key, value] of ref) {
        const copy = target.get(key);
        const label = `ai-agents.${key}/${locale}`;
        if (fixed(key)) {
            assert.equal(copy, value, `${label}: route, icon or numeric display constant`);
            continue;
        }
        assert.equal(validateValue(`solutions.ai-agents.${key}`, value, copy, locale), null, label);
        assert.notEqual(copy.trim().toLowerCase(), value.trim().toLowerCase(), `${label}: copied English`);
        for (const letter of copy) {
            if (/\p{L}/u.test(letter)) assert.ok(allowed.test(letter), `${label}: unexpected script`);
        }
        for (const token of technical.filter(t => value.includes(t))) assert.ok(copy.includes(token), `${label}: missing ${token}`);
    }
}

console.log(`AI agents solution: ${ref.size} fields per locale in all seven languages, ${[...ref.keys()].filter(k => fixed(k)).length} fixed contracts preserved.`);
