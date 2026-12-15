'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const contextSource = fs.readFileSync('website/public/assets/js/growth-context.js', 'utf8');
const ctaSource = fs.readFileSync('website/public/assets/js/growth-cta.js', 'utf8');
function page(url, storage = new Map(), privacy = {}) {
  const events = {}, calls = [];
  const window = {location:new URL(url), navigator:privacy,
    sessionStorage:{getItem:k=>storage.get(k)||null, setItem:(k,v)=>storage.set(k,v),removeItem:k=>storage.delete(k)},
    ServerNetAnalytics:{track:(...args)=>calls.push(args)}};
  const document = {cookie:'', getElementById:()=>null,
    addEventListener:(name, fn)=>(events[name] ||= []).push(fn)};
  const env = {window,document,URL,Date};
  vm.runInNewContext(contextSource, env);
  return {window,document,events,calls,env,storage};
}
const plain = obj=>JSON.parse(JSON.stringify(obj));
let count = 0;
for (const language of ['fa','en','tr','ru','az','fr','ar']) {
  const prefix = language === 'fa' ? '' : '/'+language;
  for (const [path, href, action] of [
    ['/ai','/ai/models','browse_models'], ['/ai','/ai/compare','compare_models'],
    ['/ai','/ai/docs','read_docs'], ['/ai','/account/ai','open_console'],
    ['/gpu','/account/cloud-store','order'], ['/vps/hourly','/account/cloud-store','order']
  ]) {
    const p = page('https://servernet.cloud'+prefix+path);
    if (/^(ru|az|fr|ar)$/.test(language)) p.storage.set('snet.catalog.analytics.v1','yes');
    vm.runInNewContext(ctaSource,p.env);
    const cross = href.startsWith('/account');
    const link = {href:(cross?'https://console.servernet.cloud':'https://servernet.cloud')+prefix+href,
      closest:s=>s==='.ai-hero',getAttribute:()=>null};
    p.events.click.forEach(fn=>fn({target:{closest:()=>link}}));
    assert.equal(p.calls.length,1);
    assert.equal(p.calls[0][0],'product_cta_click');
    assert.equal(p.calls[0][1].cta_action,action);
    assert.equal(p.window.ServerNetGrowthContext.read().source_page,prefix+path);
    if(cross) {
      const consolePage = page(link.href);
      assert.equal(consolePage.window.ServerNetGrowthContext.read().source_page,prefix+path);
      const afterLogin = page('https://console.servernet.cloud/account/cloud-store',consolePage.storage);
      assert.equal(afterLogin.window.ServerNetGrowthContext.read().source_page,prefix+path);
      // Exercise the real inline analytics bridge, including its event whitelist.
      const template=fs.readFileSync('website/resources/views/partials/gtm-head.blade.php','utf8');
      const bridge=template.slice(template.indexOf('  var analytics='),template.indexOf('  analytics.push='));
      const received=[];
      vm.runInNewContext(bridge,{w:afterLogin.window,pushEvent:(...v)=>received.push(v)});
      afterLogin.window.ServerNetAnalytics.track('begin_checkout',{billing_cycle:'hourly'});
      assert.equal(received[0][1].source_page,prefix+path);
      afterLogin.window.ServerNetAnalytics.track('wallet_topup',{value:12});
      assert.equal(received[1][1].source_page,prefix+path);
      afterLogin.window.ServerNetAnalytics.track('purchase',{transaction_id:'synthetic'});
      assert.deepEqual(plain(received[2][1]),{transaction_id:'synthetic'});
    }
    count++;
  }
}
for(const bad of ['/account/customers/1','/ai?email=private','https://servernet.cloud/ai','/ai/models','/en/ai/','/ai#private']) {
  const p=page('https://console.servernet.cloud/account/ai?snet_from='+encodeURIComponent(bad)+'&snet_cta=order&snet_at=hero');
  assert.deepEqual(plain(p.window.ServerNetGrowthContext.read()),{});
}
for(const privacy of [{doNotTrack:'1'},{globalPrivacyControl:true}]) {
  const p=page('https://servernet.cloud/ai',new Map(),privacy);
  p.window.ServerNetGrowthContext.set({source_page:'/ai',cta_action:'order',cta_placement:'hero'});
  assert.equal(p.storage.size,0);
}
const p=page('https://servernet.cloud/ai');
p.window.ServerNetGrowthContext.set({source_page:'/ai',cta_action:'open_console',cta_placement:'hero',email:'private'});
assert.ok(!JSON.stringify(p.window.ServerNetGrowthContext.read()).includes('private'));
// lroute() emits main-host account links. ConsoleHost preserves their query
// when redirecting to the console; test that actual route shape as well.
const mainHostLink={href:'https://servernet.cloud/account/ai'};
p.window.ServerNetGrowthContext.decorate(mainHostLink);
assert.equal(new URL(mainHostLink.href).hostname,'servernet.cloud');
const redirected=page(mainHostLink.href.replace('https://servernet.cloud/','https://console.servernet.cloud/'));
assert.equal(redirected.window.ServerNetGrowthContext.read().source_page,'/ai');
for(const href of ['https://evil.invalid/account/ai','http://console.servernet.cloud/account/ai','https://console.servernet.cloud:444/account/ai','https://console.servernet.cloud/admin/customers','mailto:private@example.invalid']) {
  const link={href}; p.window.ServerNetGrowthContext.decorate(link); assert.equal(link.href,href);
}
const saved=JSON.parse(p.storage.get('snet.product.context.v1'));
saved.at=Date.now()-1800001;p.storage.set('snet.product.context.v1',JSON.stringify(saved));
assert.deepEqual(plain(p.window.ServerNetGrowthContext.read()),{});
// GPU handoff is already validated by the existing controller. Read only
// its public source marker, never the label, image, intent key or price.
const gpu=page('https://console.servernet.cloud/en/account/gpu/resume');
delete gpu.window.ServerNetGrowthContext;
let submit;
gpu.document.querySelector=selector=>selector==='form[data-gpu-checkout-source]' ? {
  getAttribute:()=>'/en/gpu', checkValidity:()=>true,
  addEventListener:(event,fn)=>{assert.equal(event,'submit');submit=fn;}
} : null;
vm.runInNewContext(contextSource,gpu.env);
assert.equal(gpu.calls.length,0);
assert.equal(gpu.window.ServerNetGrowthContext.read().source_page,'/en/gpu');
submit({defaultPrevented:true});assert.equal(gpu.calls.length,0);
submit({});submit({});
assert.equal(gpu.calls.length,1);
assert.equal(gpu.calls[0][0],'begin_checkout');
assert.equal(gpu.calls[0][1].ecommerce.items[0].item_id,'hourly_gpu');
console.log(count+' language/CTA journeys and privacy, expiry, destination and purchase guards passed');
