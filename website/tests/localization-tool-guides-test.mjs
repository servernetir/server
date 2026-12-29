import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { flatten, parseDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const guides = parseDictionary(readFileSync(new URL('../resources/content/tools-seo.php', import.meta.url), 'utf8'));
const locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
const review = ['ru', 'az', 'fr', 'ar'];
const sorted = keys => [...keys].sort();
assert.deepEqual(sorted(guides.keys()), sorted(['whois', 'seo', 'ip', 'speedtest', 'domain-ideas']));

function assertShape(source, target, label) {
    if (source instanceof Map) {
        assert.ok(target instanceof Map, label);
        assert.deepEqual(sorted(target.keys()), sorted(source.keys()), label);
        for (const [key, value] of source) assertShape(value, target.get(key), `${label}.${key}`);
    } else {
        assert.equal(typeof target, 'string', label);
        assert.ok(target.trim(), `${label}: empty text`);
    }
}

// Examples and technical identifiers inside prose are part of the content
// contract, even when they are not full URLs/number tokens.
const tokens = new Map([
    ['whois.steps.0', ['example.org']],
    ['whois.intro', ['WHOIS', 'RDAP', 'DNS']],
    ['whois.steps.2', ['AAAA', 'MX']],
    ['whois.faq.2.a', ['blog.example.com', 'example.com']],
    ['whois.faq.3.a', ['NS', 'TTL']],
    ['whois.faq.4.a', ['IRNIC', 'WHOIS', 'DNS']],
    ['whois.insight.export', ['JSON']],
    ['seo.faq.0.a', ['ServerNet', 'Search Console']],
    ['seo.faq.1.a', ['HTTP', 'noindex']],
    ['seo.insight.export', ['JSON']],
    ['ip.intro', ['IP', 'ISP', 'ASN', 'GPS']],
    ['ip.steps.1', ['IPv4', 'IPv6']],
    ['ip.steps.3', ['IP', 'ASN']],
    ['ip.faq.3.a', ['ASN', 'ISP']],
    ['ip.faq.4.a', ['VPN', 'DNS', 'WebRTC']],
    ['ip.faq.5.a', ['IPv4', 'IPv6']],
    ['speedtest.steps.2', ['Wi-Fi']],
    ['speedtest.faq.1.a', ['VoIP']],
    ['speedtest.faq.2.a', ['80', '150', '20']],
    ['domain-ideas.faq.1.a', ['12']],
]);

let leaves = 0;
for (const [slug, entries] of guides) {
    assert.deepEqual(sorted(entries.keys()), sorted(locales), `${slug}: every locale, no fallback`);
    const source = entries.get('en');
    const reference = flatten(source);
    leaves += reference.size;
    for (const locale of locales) assertShape(source, entries.get(locale), `${slug}/${locale}`);
    for (const locale of review) {
        const target = flatten(entries.get(locale));
        for (const [key, value] of reference) {
            const label = `${slug}.${key}`;
            assert.equal(validateValue(label, value, target.get(key), locale), null, `${label}/${locale}`);
            assert.notEqual(value.trim().toLowerCase(), target.get(key).trim().toLowerCase(), `${label}/${locale}: copied English`);
            for (const token of tokens.get(label) ?? []) {
                assert.ok(target.get(key).includes(token), `${label}/${locale}: missing ${token}`);
            }
        }
    }
}

console.log(`Server tool guides: ${guides.size} guides and ${leaves} direct fields per locale in all seven languages; examples and facts preserved.`);
