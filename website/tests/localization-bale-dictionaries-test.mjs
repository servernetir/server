import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const read = (locale, group) => flatten(parseDictionary(readFileSync(new URL(`../lang/${locale}/${group}.php`, import.meta.url), 'utf8')));
const locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
let checked = 0;
for (const group of ['bale-evidence', 'bale-reporting']) {
    const reference = read('en', group);
    for (const locale of locales) {
        const actual = read(locale, group);
        assert.deepEqual([...actual.keys()].sort(), [...reference.keys()].sort(), `${locale}/${group} direct key parity`);
        for (const [key, value] of actual) {
            assert.equal(typeof value, 'string');
            assert.ok(value.trim());
            if (['ru', 'az', 'fr', 'ar'].includes(locale)) {
                const source = reference.get(key);
                assert.equal(validateValue(key, source, value, locale), null, `${locale}/${group}/${key}`);
                for (const token of ['Bale', 'Google', 'Analytics', 'Search Console', 'GA4', 'sc-domain', 'HTTPS', 'URL', 'API']) {
                    if (source.includes(token)) assert.ok(value.includes(token), `${locale}/${group}/${key}: ${token}`);
                }
                checked++;
            }
        }
    }
}
const evidence = read('en', 'bale-evidence');
const reporting = read('en', 'bale-reporting');
for (const status of ['draft', 'pending', 'verified', 'approved', 'accepted', 'requested', 'rejected', 'expired', 'superseded']) assert.ok(evidence.has(`status_${status}`));
for (const period of ['yesterday', 'recent_30d', 'previous_30d']) assert.ok(reporting.has(period));
for (const reason of ['source_day_changed', 'not_connected', 'disabled', 'observation_expired', 'no_observation', 'no_reported_data', 'google_data_pending', 'permission_or_api_unavailable', 'reauthorization_required', 'timezone_unverified', 'rate_limited', 'network_unavailable', 'credentials_unavailable', 'connection_changed']) assert.ok(reporting.has(`reasons.${reason}`));
console.log(`Bale dictionary coverage: 2 complete groups, ${checked} native values; no credentials, records or network requests.`);
