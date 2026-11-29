import assert from 'node:assert/strict';
import { batches, committedIrt, flatten, isPublicKey, lockedValue, makePlan, parseDictionary, referencedKeys, requestHoldIrt, reviewCheckpoint, serializeDictionary, validateValue } from '../scripts/localization-gateway.mjs';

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
assert.equal(validateValue('title', 'A plan for :name: 24 hours', 'Тариф для :name: 24 часа', 'ru'), null);
assert.equal(validateValue('title', 'A plan for :name: 24 hours', 'Тариф для :name: 25 часов', 'ru'), 'numeric facts');
assert.equal(validateValue('title', 'Hello :name', 'Bonjour', 'fr'), 'placeholder');
assert.equal(validateValue('title', '<b>Safe</b>', '<strong>Bon</strong>', 'fr'), 'markup');
assert.equal(validateValue('title', 'Visit https://example.test/', 'Visitez https://example.com/', 'fr'), 'URL or address');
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

console.log('Offline translation gateway checks passed; no credentials, network calls, or site changes.');
