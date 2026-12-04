const assert = require('node:assert/strict');
const {classify, inspectDocument} = require('../skills/cross-browser-typography-qa/scripts/site_qa.cjs');
const row = () => ({http_status:200,locale:'fa',width:390,viewport:390,document_width:390,
  actual_lang:'fa',actual_direction:'rtl',heading:'سرورنت',broken_images:0,pending_images:0,findings:[]});
const blocked = {...row(),http_status:403,actual_lang:'en',document_width:1600,broken_images:73};
classify(blocked, ['Error']);
assert.deepEqual(blocked.findings,['http_status']);
assert.equal(blocked.visual_checked,false);
const damaged = {...row(),broken_images:1,pending_images:2,asset_failures:[{status:403}]};
classify(damaged,[]);
assert.deepEqual(damaged.findings,['broken_images','image_load_incomplete','asset_load_failed']);
const good=row();classify(good,[]);assert.deepEqual(good.findings,[]);
const img = (options={}) => ({complete:true,naturalWidth:0,currentSrc:'',getAttribute:()=>null,
  getBoundingClientRect:()=>({width:100,height:100,top:0,bottom:100}),closest:()=>false,...options});
global.document={images:[img(),img({currentSrc:'hidden.webp',closest:()=>true}),
  img({currentSrc:'failed.webp'}),img({currentSrc:'pending.webp',complete:false}),
  img({currentSrc:'lazy.webp',complete:false,getBoundingClientRect:()=>({width:100,height:100,top:2000,bottom:2100})}),
  img({currentSrc:'good.webp',naturalWidth:100})],documentElement:{lang:'fa',scrollWidth:390},
  querySelector:()=>({textContent:'سرورنت',getBoundingClientRect:()=>({top:10})}),title:'ServerNet'};
global.innerWidth=390;global.innerHeight=844;global.getComputedStyle=()=>({direction:'rtl',visibility:'visible',display:'block'});
const observed=inspectDocument();
assert.deepEqual(observed.broken_image_sources,['failed.webp']);
assert.equal(observed.pending_images,1);
console.log('QA regressions passed: denied pages, lazy slides, failed and pending assets');
