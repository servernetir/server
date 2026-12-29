const assert = require('node:assert/strict');
const { test } = require('node:test');
const fs = require('node:fs');
const crypto = require('node:crypto');
const run = new Function('$json', fs.readFileSync(process.env.BALE_RELAY_CODE_PATH || __dirname + '/verify-and-map-template.js', 'utf8'));
const secret = 'synthetic-test-secret';
const config = { relaySecret: secret, ipPanelApiKey: 'synthetic', ipPanelSenderNumber: '+983000000',
  ipPanelEndpoint: 'https://operator.example.test/send', maxMessageAgeSeconds: 180 };
function envelope(fields = {}) {
  const payload = { version: 1, template: 'urmia_city_otp', mobile: '+989121234567', params: { code: '012345' },
    request_id: 'synthetic-42', issued_at: Math.floor(Date.now() / 1000), ...fields };
  const b64 = Buffer.from(JSON.stringify(payload)).toString('base64url');
  return 'SMS_RELAY_V1:' + b64 + '.' + crypto.createHmac('sha256', secret).update(b64).digest('hex');
}
function evaluate(fields) { return run({ ...config, body: { envelope: envelope(fields) } })[0].json; }
test('city uses approved template, preserves leading zero and ignores alternate pattern IDs', () => {
  const result = evaluate({pattern_code: 'notTheCityPattern'});
  assert.equal(result.valid, true);
  assert.equal(result.ipPanelBody.code, 'qfix9jof35h131x');
  assert.deepEqual(result.ipPanelBody.params, {code:'012345'});
  assert.equal(result.ipPanelBody.sending_type, 'pattern');
});
test('generic login retains its own mapping', () => {
  const result = evaluate({template: 'otp'});
  assert.equal(result.ipPanelBody.code, 'u507b9k77p8oim0');
  assert.deepEqual(result.ipPanelBody.params, {otp:'012345'});
});
test('missing city code never builds a send request', () => {
  const r = evaluate({params: {otp:'012345'}});
  assert.equal(r.valid, false);
  assert.equal(r.ipPanelBody, undefined);
});
