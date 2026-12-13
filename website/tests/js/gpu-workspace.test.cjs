// Run the actual client script with a fake panel, clipboard and HTTPS response.
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const { test } = require('node:test');
const script = fs.readFileSync(path.resolve(__dirname, '../../public/assets/js/gpu-workspace.js'), 'utf8');
const origin = 'https://g-fixture.servernet.cloud';
const gate = '0'.repeat(64);
const url = origin + '/lab?sn_token=' + gate;

function mock(reply, deny = false, modern = false) {
  function element(dataset = {}) {
    return {dataset, hidden: true, events: {}, textContent: '', focus() {},
      addEventListener(name, fn) { this.events[name] = fn; },
      querySelector(key) { return this[key] ||= element(); },
      querySelectorAll(key) { return this[key] || []; }};
  }
  const panels = ['password', 'api'].map(value => element({value}));
  const actions = ['launch', 'open', 'password', 'api'].map(act => Object.assign(element({act}), {type:act === 'launch' ? 'submit' : 'button'}));
  const root = element({origin, error:'error', manual:'manual', copied:'copied', hidden:'hidden'});
  root['[data-act]'] = actions;
  root['[data-value]'] = panels;
  for (const element of actions) root['[data-act=' + element.dataset.act + ']'] = element;
  for (const element of panels) root['[data-value=' + element.dataset.value + ']'] = element;
  const form = root.querySelector('form');
  const status = root.querySelector('[role=status]');
  const document = Object.assign(element(), {getElementById: () => root});
  const result = {status, sent:[], copied:[], visited:[], actions, panels, document, root};
  const clipboard = {async writeText(value) { if (deny) throw new Error('denied'); result.copied.push(value); }};
  class ClipboardItem { constructor(value) { this.body = value['text/plain']; } }
  if (modern) clipboard.write = async ([item]) => clipboard.writeText(await (await item.body).text());
  const fetch = async (_, options) => {
    assert.equal(options.method, 'POST');
    assert.equal(options.mode, 'same-origin');
    assert.equal(options.redirect, 'error');
    assert.equal(options.cache, 'no-store');
    result.sent.push(options.body.get('workspace'));
    return {ok:!!reply, json:async () => reply};
  };
  vm.runInNewContext(script, {document, location:{assign:target=>result.visited.push(target)},
    window:Object.assign(element(), {fetch, ClipboardItem:modern ? ClipboardItem : null, crypto:require('node:crypto').webcrypto}),
    atob, btoa,
    FormData:class extends Map { constructor() {super();} }, navigator:{clipboard},
    fetch, URL, Blob, ClipboardItem, setTimeout:fn=>{result.expire=fn;}, clearTimeout(){}});
  result.launch = () => form.events.submit({preventDefault(){}});
  result.wait = () => new Promise(setImmediate);
  return result;
}

for (const modern of [false, true]) {
  test('Only the notebook password reaches the clipboard, including on double submit (' + modern + ')', async () => {
    const f = mock({url, password:'notebook-only'}, false, modern);
    f.launch(); f.launch(); await f.wait();
    assert.deepEqual(f.sent, ['launch']);
    assert.deepEqual(f.copied, ['notebook-only']);
    assert.deepEqual(f.visited, [url]);
  });
  test('Denied clipboard leaves manual access on the panel (' + modern + ')', async () => {
    const f = mock({url, password:'notebook-only'}, true, modern);
    f.launch(); await f.wait();
    assert.equal(f.status.textContent, 'manual');
    assert.deepEqual(f.visited, []);
    assert.ok(f.panels.every(p => p.hidden && !p.code.textContent));
    assert.ok(f.actions.every(a => !a.disabled));
  });
}
test('Only the intended lab handshake may navigate. Ordinary open never writes the clipboard.', async () => {
  for (const target of [url, 'https://example.invalid/lab', url + '&token=bad', url.replace('/lab', '/other'), null]) {
    const f = mock(target && {url:target});
    f.actions[1].events.click(); await f.wait();
    assert.deepEqual(f.sent, ['open']);
    assert.deepEqual(f.copied, []);
    assert.deepEqual(f.visited, target === url ? [url] : []);
    if (target !== url) assert.equal(f.status.textContent, 'error');
  }
});
test('Separate expiring displays and unavailable versus true zero usage', async () => {
  const f = mock({password:'fixture', gateway:gate});
  f.actions[2].events.click(); await f.wait();
  assert.equal(f.panels[0].code.textContent, 'fixture');
  f.actions[3].events.click(); await f.wait();
  assert.equal(f.panels[0].code.textContent, '');
  assert.equal(f.panels[1].code.textContent, gate);
  f.expire();
  assert.equal(f.panels[1].code.textContent, '');
  f.document.events['gpu:sample']({detail:{cpu:0, ram_mb:100}});
  assert.equal(f.document.getElementById()['[data-usage=cpu]'].textContent, '0%');
  assert.equal(f.document.getElementById()['[data-usage=ram]'].textContent, '100 MB');
  f.document.events['gpu:sample']({detail:null});
  assert.equal(f.document.getElementById()['[data-usage=cpu]'].textContent, '—');
});

test('Public file selection derives a SHA256 fingerprint locally, with no request or clipboard write', async () => {
  const f = mock(null);
  const input = f.root.querySelector('[data-public-file]').querySelector('input');
  const fp = f.root.querySelector('#gpu-ssh-fingerprint');
  const error = f.root.querySelector('[data-file-error]');
  const wire = Buffer.concat([Buffer.from('\0\0\0\x0bssh-ed25519\0\0\0\x20'), Buffer.alloc(32, 127)]);
  const publicKey = 'ssh-ed25519 ' + wire.toString('base64') + ' fixture';
  input.files = [{name:'id_ed25519.pub', size:publicKey.length, text:async () => publicKey}];
  await input.events.change();
  assert.equal(fp.value, 'SHA256:' + require('node:crypto').createHash('sha256').update(wire).digest('base64').replace(/=/g, ''));
  assert.equal(input.value, '');
  for (const bad of ['PRIVATE KEY', 'ssh-rsa invalid', 'ssh-ed25519 ' + 'A'.repeat(68), publicKey + '\n' + publicKey]) {
    input.files = [{name:'invalid.pub', size:bad.length, text:async () => bad}];
    await input.events.change();
    assert.equal(fp.value, '');
    assert.equal(error.hidden, false);
  }
  assert.deepEqual(f.sent, []);
  assert.deepEqual(f.copied, []);
});
