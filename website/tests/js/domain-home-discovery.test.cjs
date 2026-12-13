const {test, after} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const {execFileSync} = require('node:child_process');
const {JSDOM} = require('jsdom');
const root = path.resolve(__dirname,'../..');
const supplied = process.env.DOMAIN_DISCOVERY_FIXTURES;
const fixtures = supplied || fs.mkdtempSync(path.join(os.tmpdir(),'servernet-domain-home-test-'));
if (!supplied) for (const locale of ['fa','en','tr']) execFileSync(process.env.PHP_BINARY || 'php',[path.join(root,'tests/Fixtures/DomainDiscoveryPreview.php'),locale,fixtures]);
after(()=>{if(!supplied)fs.rmSync(fixtures,{recursive:true,force:true});});
const code = fs.readFileSync(path.join(root,'public/assets/js/domain-home-discovery.js'),'utf8');
const shared = fs.readFileSync(path.join(root,'public/assets/js/site.js'),'utf8');
const legacy = shared.slice(shared.indexOf('  /* ---- TLD CHIPS:'),shared.indexOf('  /* ---- BILLING TOGGLE ---- */'));
const tick = ()=>new Promise(resolve=>setImmediate(resolve));
const settle = async()=>{await tick();await tick();};
function setup(fetcher,locale='en') {
 const dom=new JSDOM('<!doctype html><html lang="'+locale+'" dir="'+(locale==='fa'?'rtl':'ltr')+'"><head><meta name="csrf-token" content="synthetic"></head><body>'+fs.readFileSync(path.join(fixtures,'home-partial-'+locale+'.html'),'utf8')+'</body></html>',{url:'https://servernet.cloud/'+(locale==='fa'?'':locale+'/'),runScripts:'outside-only',pretendToBeVisual:true});
 const w=dom.window;w.fetch=fetcher;w.eval('(function(){const faDigits=s=>String(s);'+legacy+'})();');w.eval(code);
 return{dom,w,doc:w.document};
}
function submit(e,term='brand.com'){e.doc.getElementById('discovery-domain-input').value=term;e.doc.getElementById('discovery-domain-form').dispatchEvent(new e.w.Event('submit',{cancelable:true}));}
const response=(extra={},top={})=>({ok:true,json:async()=>({result:{domain:'brand.com',state:'free',available:true,price:'€12.50',cart_url:'/en/domains?q=brand.com',...extra},suggestions:[],lookup_ok:true,...top})});
test('legacy envelope works without any promo fields; shared script and duplicate module do not double-submit',async()=>{
 const calls=[];const e=setup(async(_u,opt)=>{calls.push(JSON.parse(opt.body));return response();});
 try{
  e.w.eval(code);submit(e);await settle();assert.equal(calls.length,1);assert.deepEqual(calls[0],{domain:'brand.com',exact_only:true});
  assert.equal(e.doc.getElementById('domain-form'),null);assert.ok(e.doc.querySelector('.ddh-cart'));assert.equal(e.doc.querySelector('del'),null);
  assert.equal(e.doc.querySelector('.ddh-cart').href,'https://servernet.cloud/en/domains?q=brand.com');
  assert.equal(e.doc.querySelector('.ddh-ideas').href,'https://servernet.cloud/en/domains?q=brand.com');
  assert.equal(e.doc.getElementById('discovery-domain-result').getAttribute('aria-busy'),'false');
 }finally{e.w.close();}
});
test('suggestions CTA preserves captured exact submitted FQDN, ignoring legacy more_url and later typing',async()=>{
 let finish;const e=setup(()=>new Promise(resolve=>finish=resolve));
 try{
  submit(e,'brand.co.uk');e.doc.getElementById('discovery-domain-input').value='different.com';
  finish(response({domain:'brand.co.uk',cart_url:'/en/account/domains?register=brand.co.uk'},{more_url:'/en/domains?q=brand'}));await settle();
  assert.equal(new URL(e.doc.querySelector('.ddh-ideas').href).searchParams.get('q'),'brand.co.uk');
  assert.equal(e.doc.querySelector('.ddh-cart').href,'https://servernet.cloud/en/account/domains?register=brand.co.uk');
 }finally{e.w.close();}
});
test('old response cannot overwrite new result or turn off new spinner',async()=>{
 const pending=[];const e=setup((_url,opt)=>new Promise(resolve=>pending.push({resolve,opt})));
 try{
  submit(e,'old.com');submit(e,'new.net');assert.equal(pending[0].opt.signal.aborted,true);
  pending[0].resolve(response({domain:'old.com'}));await settle();assert.equal(e.doc.getElementById('discovery-domain-result').getAttribute('aria-busy'),'true');
  pending[1].resolve(response({domain:'new.net',cart_url:'/en/domains?q=new.net'}));await settle();
  assert.equal(e.doc.querySelector('.dr-domain').textContent,'new.net');assert.equal(new URL(e.doc.querySelector('.ddh-ideas').href).searchParams.get('q'),'new.net');
 }finally{e.w.close();}
});
test('local suffix chip fills the new input without submitting or inventing a brand',async()=>{
 let calls=0;const e=setup(async()=>{calls++;return response();});
 try{
  const input=e.doc.getElementById('discovery-domain-input');input.value='brand.co.uk';
  e.doc.querySelector('#discovery-tld-strip [data-tld=".net"]').click();assert.equal(input.value,'brand.net');assert.equal(calls,0);
  input.value='';e.doc.querySelector('#discovery-tld-strip [data-tld=".com"]').click();assert.equal(input.value,'');assert.equal(calls,0);
 }finally{e.w.close();}
});
test('a taken name returns immediately and only checks a second suffix after a click',async()=>{
 const calls=[];
 const e=setup(async(_url,opt)=>{
  const body=JSON.parse(opt.body);calls.push(body);
  return response({domain:body.domain,state:'taken',available:false,orderable:false,price:null,cart_url:null});
 });
 try{
  submit(e);await settle();
  assert.deepEqual(calls,[{domain:'brand.com',exact_only:true}]);
  const result=e.doc.getElementById('discovery-domain-result');
  assert.equal(result.querySelector('.ddh-cart, .dr-price, [data-check="brand.com"]'),null);
  assert.ok(result.querySelector('.ddh-ideas'));
  result.querySelector('[data-check="brand.net"]').click();await settle();
  assert.equal(calls.length,2);
  assert.deepEqual(calls[1],{domain:'brand.net',exact_only:true});
  assert.equal(result.querySelector('.dr-domain').textContent,'brand.net');
 }finally{e.w.close();}
});
test('unavailable legacy response keeps supplied suggestion URLs and adds a separate exact-query ideas CTA',async()=>{
 const e=setup(async()=>response({state:'taken',available:false,price:null},{suggestions:[{domain:'brand.net',price:'€9.00',cart_url:'/en/account/domains?register=brand.net'}]}));
 try{submit(e);await settle();assert.equal(e.doc.querySelector('.ddh-cart'),null);assert.equal(e.doc.querySelector('.dr-alt').href,'https://servernet.cloud/en/account/domains?register=brand.net');assert.ok(e.doc.querySelector('.ddh-ideas'));}
 finally{e.w.close();}
});
test('transport failure keeps discovery action and never labels domain taken; invalid URLs are not actionable',async()=>{
 let fail=true;const e=setup(async()=>{if(fail)throw new Error('synthetic unavailable');return response({cart_url:'javascript:alert(1)'});});
 try{submit(e);await settle();assert.ok(e.doc.querySelector('.ddh-ideas'));assert.equal(e.doc.getElementById('discovery-domain-result').className,'domain-result warn');fail=false;submit(e);await settle();assert.equal(e.doc.querySelector('.ddh-cart'),null);assert.equal(e.doc.querySelector('a[href^="javascript:"]'),null);}
 finally{e.w.close();}
});
test('only verified future promo reference renders and expiry disables the cart',async()=>{
 const now=Date.now();const data={is_promotion:true,regular_price:'€25.00',discount_percent:50,promotion_ends_at:new Date(now+60000).toISOString()};
 const e=setup(async()=>response(data));const timers=[];e.w.setTimeout=(fn,delay)=>{timers.push({fn,delay});return timers.length;};e.w.clearTimeout=()=>{};
 try{submit(e);await settle();assert.equal(e.doc.querySelector('del').textContent,'€25.00');assert.equal(e.doc.querySelector('.ddh-discount').textContent,'50% off');e.w.Date.now=()=>now+70000;timers.find(timer=>timer.delay>30000).fn();assert.equal(e.doc.querySelector('.ddh-cart'),null);assert.equal(e.doc.querySelector('del'),null);assert.ok(e.doc.querySelector('.ddh-ideas'));}
 finally{e.w.close();}
});
test('all locales render real labels and localized routes with no undeclared backend dependency',async()=>{
 for(const locale of ['fa','en','tr']){const e=setup(async()=>response(),locale);try{assert.doesNotMatch(e.doc.body.textContent,/domain-discovery\.|ui\.dsr_/);submit(e,'brand.dev');await settle();assert.equal(new URL(e.doc.querySelector('.ddh-ideas').href).pathname,locale==='fa'?'/domains':'/'+locale+'/domains');assert.equal(e.doc.querySelector('input').dir,'ltr');assert.ok(e.doc.querySelector('.ddh-ideas').textContent.trim());}finally{e.w.close();}}
});

test('an incomplete legacy response remains unchecked rather than claiming the name is taken',async()=>{
 const e=setup(async()=>({ok:true,json:async()=>({result:{domain:'brand.com'},suggestions:[]})}));
 try{submit(e);await settle();assert.equal(e.doc.getElementById('discovery-domain-result').className,'domain-result warn');assert.equal(e.doc.querySelector('.ddh-cart'),null);assert.ok(e.doc.querySelector('.ddh-ideas'));}
 finally{e.w.close();}
});

test('confirmed but paused names have no cart or price, shortcuts run an exact fresh lookup',async()=>{
 const calls=[];
 const e=setup(async(_url,opt)=>{
  const {domain}=JSON.parse(opt.body);calls.push(domain);
  return calls.length===1 ? response({domain,state:'no_price',registration_paused:true,orderable:false})
   : response({domain,cart_url:'/en/account/domains/checkout/123'});
 });
 try{
  submit(e,'brand.ai');await settle();
  const result=e.doc.getElementById('discovery-domain-result');
  assert.equal(result.dataset.state,'paused');assert.match(result.textContent,/Available/);assert.match(result.textContent,/Not orderable/);
  assert.equal(result.querySelector('.ddh-cart, .dr-price'),null);
  const check=result.querySelector('button[data-check="brand.com"]');assert.ok(check);
  check.click();await settle();
  assert.deepEqual(calls,['brand.ai','brand.com']);assert.equal(result.querySelector('.dr-domain').textContent,'brand.com');
  e.doc.querySelector('#discovery-tld-strip [data-tld=".net"]').click();
  assert.equal(result.hidden,true);assert.equal(result.querySelector('.ddh-cart'),null);
 }finally{e.w.close();}
});

test('a blocked premium name is visibly available without a retry button, checkout or price',async()=>{
 for(const [locale,available,premium,paused] of [['fa','آزاد','پریمیوم','فعلاً قابل سفارش نیست'],['en','Available','Premium','Not orderable']]){
  const e=setup(async()=>response({domain:'brand.parts',state:'no_price',is_premium:true,registration_paused:true,orderable:false}),locale);
  try{
   submit(e,'BRAND.PARTS');await settle();
   const result=e.doc.getElementById('discovery-domain-result');
   assert.equal(result.dataset.state,'paused');
   for(const label of [available,premium,paused])assert.ok(result.textContent.includes(label),label);
   assert.equal(result.querySelector('.ddh-cart, .dr-price, .ddh-retry'),null);
   assert.ok(result.querySelector('button[data-check="brand.com"]'));
  }finally{e.w.close();}
 }
});

test('retry a timeout without showing taken, then discard the quote on edit',async()=>{
 let calls=0;
 const e=setup(async(_url,opt)=>{
  calls++;
  if(calls===1)return new Promise((resolve,reject)=>opt.signal.addEventListener('abort',()=>reject(new Error('timeout'))));
  return response();
 });
 try{
  let abort;e.w.setTimeout=(fn,delay)=>{if(delay===30000)abort=fn;return 1;};
  submit(e);abort();await settle();
  const result=e.doc.getElementById('discovery-domain-result');
  assert.equal(result.dataset.state,'error');assert.equal(result.querySelector('.ddh-cart'),null);
  result.querySelector('.ddh-retry').click();await settle();assert.ok(result.querySelector('.ddh-cart'));
  const input=e.doc.getElementById('discovery-domain-input');
  input.value='changed';input.dispatchEvent(new e.w.Event('input'));
  assert.equal(result.hidden,true);assert.equal(result.textContent,'');
 }finally{e.w.close();}
});
