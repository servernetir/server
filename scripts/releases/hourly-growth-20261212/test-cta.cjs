// Run from the repository root with node. No network or analytics delivery.
'use strict';
const assert = require('node:assert/strict');
const vm = require('node:vm');
const source = require('node:fs').readFileSync('website/public/assets/js/growth-cta.js', 'utf8');
let covered = 0;
for (const language of ['fa', 'en', 'tr', 'ar', 'ru', 'az', 'fr']) {
  const prefix = language === 'fa' ? '' : '/' + language;
  for (const [path, product, section, placement] of [
    ['/vps/hourly', 'hourly_vps', '#store', 'store'],
    ['/vps/hourly', 'hourly_vps', '#hourly-calculator', 'calculator'],
    ['/vps/germany', 'country_vps', '#pricing, #plans', 'plans'],
    ['/gpu', 'hourly_gpu', '#rates', 'rates'],
    ['/hosting/python', 'python_hosting', '', 'page'],
    ['/cloud/n8n', 'n8n', '', 'page'],
    ['/vps/gpu', 'gpu_vps', '', 'page'],
  ]) {
    const calls = [], events = {};
    const window = { location: new URL('https://servernet.cloud'+prefix+path+'?ignore=private') };
    const document = { getElementById: id => id === 'vps-country-faq' && product === 'country_vps',
      addEventListener(name, handler) { assert.ok(!events[name]); events[name] = handler; } };
    for (let i=0; i<2; i++) vm.runInNewContext(source, { window, document, URL });
    const click = (href, defaultPrevented=false) => {
      const link = { href, closest: selector => selector === section, getAttribute: () => null };
      events.click({ defaultPrevented, target: { closest: () => link } });
    };
    const buy = 'https://console.servernet.cloud'+prefix+'/account/cloud-store?plan=private';
    click(buy); // Tracking disabled.
    window.ServerNetAnalytics = { track: (...args) => calls.push(args) };
    click(buy, true);
    click('https://external.invalid/order/other');
    click('/account/profile');
    click('mailto:test@example.invalid');
    click(buy);
    assert.deepEqual(JSON.parse(JSON.stringify(calls)), [['product_cta_click', {
      product_line:product, cta_action:'order', cta_placement:placement,
      source_page:prefix+path, content_language:language
    }]]);
    covered++;
  }
}
console.log(covered+' CTA scenarios passed');
