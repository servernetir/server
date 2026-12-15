'use strict';
const assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs');
const context=fs.readFileSync('website/public/assets/js/growth-context.js','utf8');
const cta=fs.readFileSync('website/public/assets/js/growth-cta.js','utf8');
function render(locale,choice,privacy={},suffix='') {
  const memory=new Map(),events={},scripts=[];
  if(choice)memory.set('snet.catalog.analytics.v1',choice);
  const w={location:new URL('https://servernet.cloud/'+locale+'/vps/hourly'+suffix),navigator:privacy,
    sessionStorage:{getItem:k=>memory.get(k)||null,setItem:(k,v)=>memory.set(k,v),removeItem:k=>memory.delete(k)}};
  w.location.reload=()=>{w.reloaded=true;};
  const box={getAttribute:()=> 'GTM-TEST',addEventListener:(type,fn)=>{events.pick=fn;}};
  const d={cookie:'',querySelector:s=>s==='[data-catalog-consent]'?box:null,getElementById:()=>null,
    createElement:()=>({}),head:{appendChild:s=>scripts.push(s)},addEventListener:(name,fn)=>(events[name]||=[]).push(fn)};
  const env={window:w,document:d,URL,Date};
  vm.runInNewContext(context,env);vm.runInNewContext(cta,env);
  const pick=value=>events.pick({target:{closest:()=>({getAttribute:()=>value})}});
  const link={href:'https://console.servernet.cloud/'+locale+'/account/cloud-store?plan=example',getAttribute:()=>null,closest:q=>q==='#store'};
  const click=()=>events.click.forEach(fn=>fn({target:{closest:()=>link}}));
  return {w,memory,events,scripts,pick,link,click};
}
for(const language of ['ru','az','fr','ar']) {
  const page=render(language);
  assert.equal(page.scripts.length,0);page.click();
  assert.ok(!page.memory.has('snet.product.context.v1'));
  assert.ok(!page.link.href.includes('snet_from'));
  page.pick('no');page.click();assert.equal(page.scripts.length,0);
  page.pick('yes');page.pick('yes');page.click();
  assert.equal(page.scripts.length,1);
  assert.equal(new URL(page.link.href).searchParams.get('snet_from'),'/'+language+'/vps/hourly');
  assert.equal(page.w.dataLayer.at(-1).event,'product_cta_click');
  assert.equal(page.w.dataLayer.at(-1).content_language,language);
  assert.equal(page.w.ServerNetGrowthContext.read().cta_action,'order');
  page.pick('no');assert.ok(page.w.reloaded);page.click();
  assert.ok(!page.memory.has('snet.product.context.v1'));
  assert.ok(!page.link.href.includes('snet_from'));
  assert.equal(new URL(page.link.href).searchParams.get('plan'),'example');
  const saved=render(language,'yes');saved.click();assert.equal(saved.scripts.length,1);
  assert.equal(saved.w.ServerNetGrowthContext.read().source_page,'/'+language+'/vps/hourly');
  for(const blocked of [render(language,'no'),render(language,'yes',{globalPrivacyControl:true}),render(language,'yes',{doNotTrack:'1'}),render(language,'yes',{},'?private=ignored')]) {
    blocked.click();assert.equal(blocked.scripts.length,0);
    assert.ok(!blocked.memory.has('snet.product.context.v1'));
    assert.ok(!blocked.link.href.includes('snet_from'));
  }
}
console.log('Four locales: no context before consent; accepted context and single loader; revocation clears storage and decorated links; GPC/DNT/query guards passed');
