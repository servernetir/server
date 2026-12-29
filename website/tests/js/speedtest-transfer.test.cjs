const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const script = fs.readFileSync(__dirname + '/../../public/assets/js/tools.js', 'utf8');
const code = script.slice(script.indexOf('  const sptBtn ='), script.indexOf('  /* ============ DOMAIN NAME IDEAS'));
const MiB = 1048576;
function create(lite, fault) {
  let now = 0, run = 0, latest = -Infinity, calls = [], nodes = {};
  const node = id => nodes[id] ||= {hidden:true, dataset:{ping:'ping',down:'down',up:'up'},
    addEventListener(k, cb){ this[k] = cb; }, querySelector: () => ({})};
  node('sx-lite').checked = lite;
  const fake = async (url, options) => {
    const name = url.split('?')[0];
    const mb = Number(new URLSearchParams(url.split('?')[1]).get('mb')) || 0;
    const size = options.body?.size || mb * MiB;
    calls.push([name,size]);
    run = now - latest < 2100 ? run+1 : 1;
    latest = now;
    now += fault === 'slow' && name !== 'ping' ? 8200 : 100;
    if (run > 3 || fault === 'limit') return {ok:false,status:403};
    if (name === 'ping') return {ok:true,status:204};
    if (name === 'up') return {ok:true,json:async()=>({ok:true,bytes:fault === 'upload' ? 0 : size})};
    let done = false;
    return {ok:true,body:{getReader:()=>({read:async()=> {
      if (done) return {done:true};
      done = true;
      return {value:{byteLength:fault === 'download' ? 1 : size}};
    }})}};
  };
  vm.runInNewContext(code, {document:{getElementById:node}, window:{SPT_META:{i18n:{limited:'limit',upError:'upload',downError:'download'}}},
    csrf:()=>'',faNum:String,spin(){}, AbortController, Uint8Array,Blob,crypto:require('node:crypto').webcrypto,
    fetch:fake,performance:{now:()=>now},clearTimeout(){},setTimeout(cb,ms){
      if (ms < 10000) queueMicrotask(()=>{now+=ms;cb();});
    }});
  return {node, calls, start:()=>node('spt-start').click()};
}
for (const lite of [true,false]) test('paced consecutive tests, lite=' + lite, async () => {
  const {node,calls,start} = create(lite);
  await start(); await start();
  assert.equal(calls.reduce((n,[k,b])=>n+b,0),2*(lite?3:37)*MiB);
  assert.equal(node('spt-error').hidden,true);
  assert.equal(node('spt-note').hidden,false);
  assert.equal(node('sx-progress').value,node('sx-progress').max);
  assert.equal(node('spt-down').textContent, lite ? '167.8' : '727');
});
for (const fault of ['limit','upload','download']) test('reject ' + fault, async () => {
  const {node,start} = create(true,fault);
  await start();
  assert.equal(node('spt-note').hidden,true);
  assert.equal(node('spt-error').textContent,fault);
  assert.equal(node('spt-result').hidden,fault==='limit');
  if (fault==='upload') assert.equal(node('spt-down').textContent,'167.8');
});
test('slow full test finishes after verified samples and reports real usage', async () => {
  const {node,calls,start} = create(false,'slow');
  await start();
  assert.equal(calls.length,5);
  assert.equal(node('spt-error').hidden,true);
  assert.equal(node('sx-actual').textContent,'↓ 2 MiB · ↑ 1 MiB');
  assert.equal(node('sx-progress').value,node('sx-progress').max);
});
