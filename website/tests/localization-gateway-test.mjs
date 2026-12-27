import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';
import { batches, committedIrt, flatten, footerMenuReferences, inlineLocaleMaps, isPublicKey, lockedValue, makePlan, makeStudioBatch, parseDictionary, referencedKeys, requestHoldIrt, reviewCheckpoint, reviewStudioBatch, serializeDictionary, validateValue } from '../scripts/localization-gateway.mjs';

const source = parseDictionary(`<?php
return [
    'heading' => 'One hour for :name',
    'list' => [['id' => 'sample', 'ram' => 2048, 'label' => "Don't wait"]],
    'hidden' => 'Internal admin text',
];`);
const flat = flatten(source);
assert.equal(flat.get('list.0.label'), "Don't wait");
assert.equal(flat.get('list.0.ram'), 2048);
assert.throws(() => parseDictionary("<?php return ['label' => strtoupper('text')];"));
assert.throws(() => parseDictionary("<?php return ['label' => 'a', 'label' => 'b'];"));
const inlineExample = "{{-- {{ lc(['en' => 'hidden']) }} --}}\n"
    + "{{ lc(['en' => ['title' => 'I\\'m [ready]'], /* ] */ 'fa' => 'نمونه']) }}";
const sampleMaps = inlineLocaleMaps(inlineExample);
assert.equal(sampleMaps.length, 1);
assert.equal(sampleMaps[0].map.get('en').get('title'), "I'm [ready]");
assert.equal(inlineExample.slice(sampleMaps[0].start, sampleMaps[0].end).at(-1), ']');
assert.throws(() => inlineLocaleMaps("{{ lc(['en' => computed()]) }}"), /Unsupported/);

const refs = referencedKeys(`@lang('test.heading') {{ __('test.list') }} {{ __('test.dynamic_'.$key) }} {{-- {{ __('test.hidden') }} --}}`);
const refsForGroup = new Map(refs.map(ref => [ref.key, ref]));
assert(isPublicKey(refsForGroup, 'list.0.label'));
assert(isPublicKey(refsForGroup, 'dynamic_path'));
assert(!isPublicKey(refsForGroup, 'hidden'));
const groups = new Map([['test', { source, flat, sha: 'source-test', targets: new Map([['ru', new Map([['heading', 'Один час для :name']])]]) }]]);
const { plan, eligible } = makePlan(groups, new Map([['test', refsForGroup]]));
assert.deepEqual(plan[0].rows.map(row => row.key), ['list.0.id', 'list.0.ram', 'list.0.label']);
assert(lockedValue('list.0.id', 'sample'));
assert(!lockedValue('heading', 'NEW'));
assert(!lockedValue('endpoint', 'Endpoint'));
assert(!lockedValue('unit_gb', 'GB'));
assert(lockedValue('gpu_request_deadline_timezone', 'UTC'));
assert.equal(validateValue('gpu_request_deadline_timezone', 'UTC', 'UTC', 'ar'), null);
assert.equal(validateValue('gpu_request_deadline_timezone', 'UTC', 'GMT', 'fr'), 'locked contract value');
for (const value of ['IBAN', 'ZarinPal', 'Bale']) {
    assert(lockedValue('payment_label', value));
    assert.equal(validateValue('payment_label', value, value, 'ar'), null);
    assert.equal(validateValue('payment_label', value, 'Changed', 'fr'), 'locked contract value');
}
assert.equal(validateValue('title', 'A plan for :name: 24 hours', 'Тариф для :name: 24 часа', 'ru'), null);
assert.equal(validateValue('title', 'A plan for :name: 24 hours', 'Тариф для :name: 25 часов', 'ru'), 'numeric facts');
assert.equal(validateValue('title', 'Hello :name', 'Bonjour', 'fr'), 'placeholder');
assert.equal(validateValue('title', '<b>Safe</b>', '<strong>Bon</strong>', 'fr'), 'markup');
assert.equal(validateValue('title', 'Visit https://example.test/', 'Visitez https://example.com/', 'fr'), 'URL or address');
assert.equal(validateValue('label', 'Domain registration data: owner', 'Données de domaine : propriétaire', 'fr'), null);
assert.equal(validateValue('label', 'Hello', 'Bonjour data:text/plain,texte', 'fr'), 'unexpected executable syntax');
assert.equal(validateValue('label', 'Hello', 'Bonjour data: text/plain,texte', 'fr'), 'unexpected executable syntax');
assert.equal(validateValue('label', 'Hello 64', 'Bonjour data:;base64,WA==', 'fr'), 'unexpected executable syntax');
assert.equal(validateValue('title', 'Purchase now', 'Purchase now', 'ar'), 'unchanged text (review required)');
assert.equal(validateValue('list.0.id', 'sample', 'changed', 'az'), 'locked contract value');
assert.equal(validateValue('title', 'Hello', 'مرحبًا', 'ar'), null);

const state = { entries: { 'ru/test': { source_sha256: 'source-test', translations: { 'list.0.id': 'sample', 'list.0.ram': 2048, 'list.0.label': 'Не ждите' } } }, attempts: [{ hold_irt: 10, charge_irt: 2 }, { hold_irt: 15, charge_irt: null }] };
const outputs = reviewCheckpoint(groups, eligible, state);
assert.equal(outputs.length, 1);
assert.equal(outputs[0].complete, false);
assert.equal(outputs[0].added, 3);
const roundtrip = flatten(parseDictionary(outputs[0].content));
assert.equal(roundtrip.get('heading'), 'Один час для :name');
assert.equal(roundtrip.get('list.0.label'), 'Не ждите');
assert(!roundtrip.has('hidden'));
assert.throws(() => reviewCheckpoint(groups, eligible, { entries: { 'ru/test': { source_sha256: 'source-test', translations: { hidden: 'Внутренний текст' } } } }));
assert.throws(() => reviewCheckpoint(groups, eligible, { entries: { 'ru/test': { source_sha256: 'wrong', translations: {} } } }));
assert.equal(flatten(parseDictionary('<?php return ' + serializeDictionary(source, flat) + ';')).get('list.0.label'), "Don't wait");
assert.equal(committedIrt(state), 17);
assert.equal(requestHoldIrt({ input_irt: 1000, output_irt: 2000 }, 1000, 1000), 14);
assert.equal(batches([{ key: 'a', source: 'hello' }, { key: 'b', source: 'world' }], 100, 1).length, 2);

const studioSource = parseDictionary("<?php return ['title' => 'Buy for :price', 'notice' => 'Ready in 24 hours', 'hidden' => 'Admin only'];");
const studioGroups = new Map([['sample', { source: studioSource, flat: flatten(studioSource), sha: 'studio-test', targets: new Map([['ru', new Map()], ['az', new Map()], ['fr', new Map()], ['ar', new Map()]]) }]]);
const studioRefs = new Map([['sample', new Map([['title', { key: 'title', prefix: false }], ['notice', { key: 'notice', prefix: false }]])]]);
const studioPlan = makePlan(studioGroups, studioRefs);
const studioBatch = makeStudioBatch(studioPlan.plan, 'sample', ['ru', 'az', 'fr', 'ar'], 2, 900);
assert.deepEqual(studioBatch.rows.map(row => row.key), ['title', 'notice']);
assert(!studioBatch.prompt.includes('Admin only'));
assert(studioBatch.prompt.includes('Azerbaijani Latin orthography'));
const studioResponse = JSON.stringify({ translations: [[1, 'Купить за :price', ':price qiymətinə alın', 'Acheter pour :price', 'اشترِ مقابل :price'], [2, 'Готово через 24 часа', '24 saata hazırdır', 'Prêt dans 25 heures', 'جاهز خلال 24 ساعة']] });
const studioReview = reviewStudioBatch(studioGroups, studioPlan.eligible, studioBatch, '```json\n' + studioResponse + '\n```');
assert.deepEqual(studioReview.accepted, { ru: 2, az: 2, fr: 1, ar: 2 });
assert.deepEqual(studioReview.rejected, [{ locale: 'fr', key: 'notice', reason: 'numeric facts' }]);
assert.equal(studioReview.files.length, 4);
assert.throws(() => reviewStudioBatch(studioGroups, studioPlan.eligible, studioBatch, '{"translations":[]}'));
assert.throws(() => reviewStudioBatch(studioGroups, studioPlan.eligible, { ...studioBatch, group: 'tampered' }, studioResponse));
studioGroups.get('sample').targets.get('az').set('title', 'Already reviewed');
assert.throws(() => reviewStudioBatch(studioGroups, studioPlan.eligible, studioBatch, studioResponse));

// Real customer and storefront surfaces must not silently fall back for
// public UI keys found by the planner. Internal-only/dynamic data and actual
// translated route/render readiness are intentionally tested separately.
const livePublic = makePlan();
for (const key of ['aib_publish', 'parts_count', 'dpg_transfer_wait', 'tfa_recovery_note', 'vnc_notes_2', 'rsl_step_test', 'bl_published', 'iv_credit_failed', 'eu_data_body', 'cl_anchor', 'f_solutions', 'f_official']) {
    assert(livePublic.eligible.get('ui').has(key), `Expected known public interface key ${key}`);
}
assert.deepEqual(footerMenuReferences("    'footer_menu' => [\n        // 'head' => 'ui.inactive',\n        'head' => 'ui.visible',\n        'label' => 'ui.visible',\n    ],\n    'internal' => ['label' => 'ui.private'],"), ['visible']);
const missingPublicUi = livePublic.plan.filter(job => job.group === 'ui')
    .flatMap(job => job.rows.map(row => `${job.locale}:ui.${row.key}`));
assert.deepEqual(missingPublicUi, [], 'Known public UI must be present in all four new locales, without Laravel fallback');

const guideTargets = ['ru', 'az', 'fr', 'ar'];
const inlineShape = copy => copy instanceof Map ? flatten(copy) : new Map([['copy', copy]]);
for (const [template, expected] of [
    ['pages/blog.blade.php', 1],
    ['pages/docs-article.blade.php', 2],
    ['partials/cloud-phone-voice.blade.php', 1],
    ['partials/seo-blog-guides.blade.php', 2],
    ['partials/seo-python-fit.blade.php', 2],
    ['partials/international-purchase.blade.php', 1],
    ['webtools/calendar.blade.php', 2],
]) {
    const source = readFileSync(new URL('../resources/views/' + template, import.meta.url), 'utf8');
    const maps = inlineLocaleMaps(source);
    assert.equal(maps.length, expected, 'Reviewed inline maps: ' + template);
    for (const { map } of maps) {
        const en = inlineShape(map.get('en'));
        assert(['fa', 'tr', ...guideTargets].every(locale => map.has(locale)), 'Locale coverage: ' + template);
        for (const locale of guideTargets) {
            const localized = inlineShape(map.get(locale));
            assert.deepEqual([...localized.keys()], [...en.keys()], 'Inline structure: ' + template + '/' + locale);
            for (const [key, value] of en) {
                const copy = localized.get(key), context = template + '/' + locale + '/' + key;
                // Both languages use these two exact names. Assert the two reviewed
                // literals and the specific review reason, keeping every other check.
                const shared = {
                    'webtools/calendar.blade.php/fr/animals.0': 'Rat',
                    'webtools/calendar.blade.php/fr/signs.3': 'Cancer',
                }[context];
                if (shared) {
                    assert.equal(value, shared);
                    assert.equal(copy, shared);
                }
                assert.equal(validateValue(key, value, copy, locale),
                    shared ? 'unchanged text (review required)' : null, 'Inline wording: ' + context);
                assert.equal(copy.match(/\s*$/u)[0], value.match(/\s*$/u)[0], 'Inline trailing separator: ' + context);
            }
        }
    }
}
// Practical guides are read as whole nested topic arrays by the shared
// Blade partial. Inspect their source dictionaries, not the literal plan.
const practicalGuide = locale => flatten(parseDictionary(readFileSync(new URL('../lang/' + locale + '/search-growth.php', import.meta.url), 'utf8')));
const practicalReference = practicalGuide('en');
for (const locale of guideTargets) {
    const target = practicalGuide(locale);
    assert.deepEqual([...target.keys()].sort(), [...practicalReference.keys()].sort(), `${locale}/search-growth keys`);
    for (const [key, source] of practicalReference) {
        if (/\.(?:route|fragment|parameters\.\w+)$/.test(key)) {
            assert.equal(target.get(key), source, `${locale}/search-growth.${key} route metadata`);
        } else {
            assert.equal(validateValue(key, source, target.get(key), locale), null, `${locale}/search-growth.${key} native text and contracts`);
        }
    }
}
const uiByLocale = new Map(['en', 'fa', 'tr', ...guideTargets].map(locale => [
    locale, flatten(parseDictionary(readFileSync(new URL('../lang/' + locale + '/ui.php', import.meta.url), 'utf8'))),
]));
for (const key of [
    'sr_contract', 'sr_catalog', 'sr_unavailable', 'sr_busy', 'sr_replaced',
    'hu_credit', 'hu_debit', 'hu_subtotal', 'hu_tax', 'hu_total', 'hu_changed', 'hu_invoice',
    'choice_ram', 'choice_disk', 'choice_arch', 'choice_cpu',
    'wt_ts_unix', 'wt_cc_css_var', 'wt_cc_aa_large', 'wt_password_entropy',
    'wt_cp_example_heading', 'wt_cp_example_description',
]) {
    assert(livePublic.eligible.get('ui').has(key), 'Expected audited runtime UI key: ' + key);
    for (const locale of guideTargets) {
        assert.equal(validateValue(key, uiByLocale.get('en').get(key), uiByLocale.get(locale).get(key), locale), null,
            'Localized runtime text and placeholders: ' + locale + '/' + key);
    }
}
const guideCatalog = parseDictionary(readFileSync(new URL('../resources/content/webtools-seo.php', import.meta.url), 'utf8'));
const categories = parseDictionary(readFileSync(new URL('../config/webtools.php', import.meta.url), 'utf8')).get('categories');
const registeredTools = [...categories.values()].flatMap(category => [...category.get('tools').keys()]).sort();
assert.deepEqual([...guideCatalog.keys()].sort(), registeredTools, 'Every registered tool must have exactly one guide');
for (const [slug, translations] of guideCatalog) {
    const original = flatten(translations.get('en'));
    assert.equal(typeof original.get('intro'), 'string', 'Guide introduction: ' + slug);
    assert([...original.keys()].some(key => key.startsWith('steps.')), 'Guide steps: ' + slug);
    assert([...original.keys()].some(key => key.startsWith('faq.')), 'Guide FAQ: ' + slug);
    for (const locale of ['fa', 'tr']) {
        assert(translations.has(locale), 'Missing base guide: ' + slug + ' / ' + locale);
        const baseCopy = flatten(translations.get(locale));
        assert.deepEqual([...baseCopy.keys()].sort(), [...original.keys()].sort(), 'Base guide shape: ' + slug + ' / ' + locale);
        assert([...baseCopy.values()].every(value => typeof value === 'string' && value.trim()), 'Empty base guide text: ' + slug + ' / ' + locale);
    }
    for (const locale of guideTargets) {
        assert(translations.has(locale), 'Incomplete localized guide: ' + slug + ' / ' + locale);
        const localized = flatten(translations.get(locale));
        assert.deepEqual([...localized.keys()], [...original.keys()], 'Guide step/FAQ shape: ' + slug + ' / ' + locale);
        for (const [field, source] of original) {
            assert.equal(validateValue(field, source, localized.get(field), locale), null, 'Guide text: ' + slug + ' / ' + locale + ' / ' + field);
        }
    }
}

// The decoder only reads values. Apply translated labels and token-derived
// values as text, and keep expiry distinct from a trust/signature check.
const jwtView = readFileSync(new URL('../resources/views/webtools/jwt-decoder.blade.php', import.meta.url), 'utf8');
assert.match(jwtView, /__\('ui\.wt_jwt_header'\)/);
assert.match(jwtView, /__\('ui\.wt_jwt_payload'\)/);
assert.match(jwtView, /detail\.textContent = String\(value\)/);
assert.doesNotMatch(jwtView, /\.(?:innerHTML|outerHTML|insertAdjacentHTML)\b/);
assert.equal(uiByLocale.get('en').get('wt_jwt_valid'), 'not expired');

// Exercise the actual browser scripts with a minimal, offline DOM stub.
function runTool(slug, locale, elements, now) {
    const view = readFileSync(new URL('../resources/views/webtools/' + slug + '.blade.php', import.meta.url), 'utf8');
    const script = view.split('<script>')[1].split('</script>')[0]
        .replaceAll('@json(app()->getLocale())', JSON.stringify(locale))
        .replace(/@json\(__\('ui\.([a-z_]+)'\)\)/g, (_, key) => JSON.stringify(uiByLocale.get(locale).get(key)));
    for (const el of Object.values(elements)) {
        el.events = {};
        el.addEventListener = (type, handler) => { el.events[type] = handler; };
        el.click = () => el.onclick();
        if (Object.hasOwn(el, 'value')) {
            let value = String(el.value);
            Object.defineProperty(el, 'value', {
                get: () => value,
                set: next => { value = String(next); },
            });
        }
    }
    const DateStub = class extends Date { static now() { return now; } };
    // GitHub's shared runners can spend more than 500 ms compiling the real
    // browser bundle under Node 22. Keep a finite guard, but leave enough room
    // for the offline fixture to execute deterministically on a cold runner.
    runInNewContext(script, { document: { getElementById: id => elements[id] }, Date: DateStub }, { timeout: 2000 });
}
const byteInput = {
    'y-in': { value: '1' },
    'y-unit': { value: '1', options: Array.from({ length: 6 }, () => ({})) },
    'y-si': { checked: false },
    'y-out': {},
};
runTool('byte-converter', 'fr', byteInput, 0);
assert.equal(byteInput['y-unit'].options[1].textContent, 'KiB');
assert(byteInput['y-out'].innerHTML.includes('<span>B</span><b dir="ltr">' + new Intl.NumberFormat('fr').format(1024)));
byteInput['y-si'].checked = true;
byteInput['y-si'].events.input();
assert.equal(byteInput['y-unit'].options[1].textContent, 'kB');
assert(byteInput['y-out'].innerHTML.includes('<span>B</span><b dir="ltr">' + new Intl.NumberFormat('fr').format(1000)));

const now = Date.UTC(2026, 1, 5, 11, 38);
for (const locale of ['ar', 'az', 'fa', 'fr', 'ru', 'tr', 'en']) {
    const dates = {
        's-ts': { value: '' }, 's-dt': { value: '' }, 's-now': {},
        's-ms': { checked: false }, 's-msg': {}, 's-out': {},
    };
    runTool('timestamp-converter', locale, dates, now);
    assert(dates['s-out'].innerHTML.includes(new Date(now).toISOString()));
    assert(dates['s-out'].innerHTML.includes(uiByLocale.get(locale).get('wt_ts_now')));
    dates['s-ts'].value = String(now / 1000 + 60);
    dates['s-ts'].events.input();
    assert(dates['s-out'].innerHTML.includes(new Intl.RelativeTimeFormat(locale, {
        style: 'short', numeric: 'always',
    }).format(1, 'minute')), 'Expected relative time in ' + locale);
}

console.log('Offline translation gateway checks passed; no credentials, network calls, or site changes.');
