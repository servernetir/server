const {test}=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
const path=require('node:path');
const sandbox={exports:{}};
vm.runInThisContext('(function(module){'+fs.readFileSync(path.join(__dirname,'../../public/assets/js/n8n-configurator.js'),'utf8')+'})')(sandbox);
const {selection,localeUrl}=sandbox.exports;
const cards=[{country:'DE',hourly:8000},{country:'IR',hourly:4000},{country:'TR',hourly:0}];
test('a country change clears a package from another country',()=>{
  assert.equal(selection(cards,'IR',0,'yearly',true).plan,null);
  assert.equal(selection(cards,'IR',0,'yearly',true).hourly,false);
});
test('only the selected supported package can enable hourly billing',()=>{
  assert.equal(selection(cards,'DE',0,'monthly',true).hourly,true);
  assert.equal(selection(cards,'IR',1,'monthly',true).hourly,true);
  assert.equal(selection(cards,'TR',2,'yearly',true).hourly,false);
  assert.equal(selection([{country:'TR',hourly:99}],'TR',0,'yearly',true).hourly,false);
});
test('invalid package identities cannot produce a purchasable selection',()=>{
  for(const index of [-1,99,NaN,0.5,'0']) assert.equal(selection(cards,'DE',index,'monthly',true).plan,null);
});
test('the period is retained across valid changes and unknown periods reset safely',()=>{
  for(const cycle of ['monthly','quarterly','semiannual','yearly']) assert.equal(selection(cards,'DE',0,cycle,false).cycle,cycle);
  assert.equal(selection(cards,'DE',0,'weekly',false).cycle,'monthly');
});
test('switching language retains a selected offer without carrying unrelated data',()=>{
  const state=selection([{country:'DE',hourly:99,location:'de-example',slug:'n8n-fixture'}],'DE',0,'quarterly',true);
  assert.equal(localeUrl('/az/cloud/n8n?label=private&utm_source=test','https://servernet.example/ru/cloud/n8n','az',state),
    'https://servernet.example/az/cloud/n8n?country=DE&location=de-example&plan=n8n-fixture&cycle=quarterly&billing_mode=hourly#n8n-details');
  assert.equal(localeUrl('https://other.example/az/cloud/n8n','https://servernet.example/ru/cloud/n8n','az',state),'https://other.example/az/cloud/n8n');
});
test('an Iran-only selection is not added to a foreign locale link',()=>{
  const state=selection([{country:'IR',hourly:99,location:'ir-example',slug:'n8n-private'}],'IR',0,'monthly',true);
  assert.equal(localeUrl('/az/cloud/n8n?country=IR#configure','https://servernet.example/cloud/n8n','az',state),'https://servernet.example/az/cloud/n8n');
});
