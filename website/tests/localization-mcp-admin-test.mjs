import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const read = locale => flatten(parseDictionary(readFileSync(new URL(`../lang/${locale}/mcp_admin.php`, import.meta.url), 'utf8')));
const reference = read('en');
const scopes = value => value.match(/(?:infrastructure|management)(?::[a-z]+)+/g) ?? [];
const technical = ['MCP', 'ServerNet', 'ChatGPT', 'OAuth', 'DCR', 'SSH', 'URL'];
let checked = 0;
for (const locale of ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar']) {
    const actual = read(locale);
    assert.deepEqual([...actual.keys()].sort(), [...reference.keys()].sort(), `${locale}: direct key parity`);
    for (const [key, source] of reference) {
        const value = actual.get(key);
        assert.equal(typeof value, 'string');
        assert.ok(value.trim());
        assert.deepEqual(scopes(value), scopes(source), `${locale}/${key}: scope identifiers`);
        if (!['ru', 'az', 'fr', 'ar'].includes(locale)) continue;
        assert.equal(validateValue(key, source, value, locale), null, `${locale}/${key}`);
        for (const token of technical) {
            if (source.includes(token)) assert.ok(value.includes(token), `${locale}/${key}: ${token}`);
        }
        checked++;
    }
}
for (const key of ['scope_read', 'scope_release_review', 'scope_management_read', 'scope_ticket_reply', 'scope_execute', 'enable_accept', 'command_accept', 'command_warning', 'commands_automatic', 'commands_manual', 'command_expired']) {
    assert.ok(reference.has(key));
}
console.log(`MCP dictionary coverage: one complete group, ${checked} native values; offline text checks only.`);
