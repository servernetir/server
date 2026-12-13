// Run from the repository root. No network, persistent browser profile or analytics calls.
const assert = require('node:assert/strict');
const vm = require('node:vm');
const code = require('node:fs').readFileSync('website/public/assets/js/growth-cta.js','utf8');
function render(lang, pref, gpc=false, suffix='') {
  const events={}, scripts=[], memory={value:pref};
  const box={ getAttribute:()=> 'GTM-TEST',addEventListener:(event,fn)=>events.pick=fn };
  const page=lang ? '/'+lang+'/vps/hourly' : '/cloud/community';
  const w={location:new URL('https://servernet.cloud'+page+suffix), navigator:{globalPrivacyControl:gpc},
    sessionStorage:{getItem:()=>memory.value,setItem:(key,v)=>memory.value=v}};
  w.location.reload=()=>memory.reset=true;
  const d={querySelector:()=>box,getElementById:()=>null,head:{appendChild:x=>scripts.push(x)},createElement:()=>({}),
    addEventListener:(name,fn)=>events[name]=fn};
  vm.runInNewContext(code,{document:d,window:w,URL});
  const pick=choice=>events.pick({target:{closest:()=>({getAttribute:()=>choice})}});
  const link={href:'https://console.servernet.cloud/account/'+(lang?'cloud-store':'community/order')+'?plan=secret',
    closest:q=>q===(lang?'#store':'#community-plans'),getAttribute:()=>null};
  const click=()=>events.click({target:{closest:()=>link}});
  return {w,scripts,pick,click,memory};
}
for(const lang of ['fr','ru','ar','az']) {
  for (const blocked of [render(lang,'no'),render(lang,'yes',true),render(lang,'yes',false,'?test=1')]) {
    blocked.click();
    assert.equal(blocked.scripts.length,0);
    assert.equal(blocked.w.dataLayer,undefined);
  }
  const state=render(lang,null);
  state.click();state.pick('no');state.click();
  assert.equal(state.scripts.length,0);
  state.pick('yes');state.pick('yes');state.click();
  assert.equal(state.scripts.length,1);
  assert.equal(state.w.dataLayer[0][2].ad_storage,'denied');
  const data=state.w.dataLayer.at(-1);
  assert.equal(data.event,'product_cta_click');
  assert.equal(data.content_language,lang);
  assert.equal(data.cta_action,'order');
  assert.ok(!JSON.stringify(data).includes('secret'));
  assert.equal(render(lang,state.memory.value).scripts.length,1);
  state.pick('no');
  assert.ok(state.memory.reset);
  assert.equal(state.w.dataLayer.at(-1)[2].analytics_storage,'denied');
  assert.equal(render(lang,state.memory.value).scripts.length,0);
}
const team=render('',null), events=[];
team.w.ServerNetAnalytics={track:(type,data)=>events.push([type,data])};
team.click();
assert.equal(events.length,1); assert.equal(events[0][0],'product_cta_click');
assert.equal(events[0][1].product_line,'community'); assert.equal(events[0][1].cta_placement,'plans');
console.log('Opt-in, opt-out, revocation, GPC, query privacy, reload and community click passed');
