const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').resolve(__dirname, '../../website/resources/views/partials/visitor-language.blade.php'),'utf8').split('<script>')[1].split('</script>')[0];
const lang='snet-language',seen='snet-language-seen',hidden='snet-language-dismissed';
const controls=(init={})=>({...init,on:{},addEventListener(e,cb){this.on[e]=cb},setAttribute(key,v){this[key]=v},trigger(event='click',props={}){this.on[event]?.(props)}});
const store=(items={})=>({items,getItem(k){return this.items[k]??null},setItem(k,v){this.items[k]=v},removeItem(k){delete this.items[k]}});
const test=async({home=true,pathname=home?'/':'/tr/vps',local=store(),session=store(),language='en',status=200,fail=false,alternate=undefined,early=false}={})=>{
 let calls=[],origin='https://servernet.cloud',title={},link=controls({querySelector:()=>title}),stay=controls(),close=controls();
 const menu=[controls({href:origin+'/en/foo'}),controls({href:origin+'/foo'}),controls({href:origin+'/tr/bar'}),controls({href:origin+'/ru/foo',lang:'ru'}),controls({href:'https://example.com/ar',lang:'ar'})];
 const hint=controls({hidden:true,querySelector:()=>link,querySelectorAll:()=>[stay,close]});
 const document={querySelectorAll:()=>menu,getElementById:()=>home?hint:null,querySelector:selector=>alternate!==undefined?alternate:{href:origin+'/'+selector.split('hreflang="')[1].split('"')[0]}};
 const fetch=async(url,opt)=>{calls.push({url,opt});if(early)menu[1].trigger();if(fail)throw Error('offline');return {ok:status===200,json:async()=>({language})}};
 const window=controls({fetch,requestIdleCallback:f=>f()});
 const script=home?source.replace(/@if\(\$languageEntry\)|@endif/g,''):source.replace(/@if\(\$languageEntry\)[\s\S]*?@endif/,'');
 vm.runInNewContext(script,{window,document,URL,location:{origin,pathname},sessionStorage:session,localStorage:local,fetch});
 await new Promise(resolve=>setImmediate(resolve));
 return {calls,menu,hint,stay,link,close,local,session,title,window};
};
(async()=>{
 for(const language of ['en','tr','ar','az','ru','fr']) {
   const t=await test({language});
   assert.equal(t.calls.length,1);assert.equal(t.calls[0].url,'/language/recommendation');assert.equal(t.calls[0].opt.credentials,'omit');assert.equal(t.calls[0].opt.cache,'no-store');
   assert.equal(t.hint.hidden,false);assert.equal(t.hint.lang,language);assert.equal(t.hint.dir,language==='ar'?'rtl':'ltr');assert.ok(t.title.textContent);
   assert.equal(t.link.href,'https://servernet.cloud/'+language);assert.ok(t.close['aria-label']);assert.equal(t.local.getItem(lang),null);
   t.link.trigger();assert.equal(t.local.getItem(lang),language);assert.equal(t.hint.hidden,true);
 }
 for(const opts of [{language:'fa'},{language:null},{language:'xx'},{language:'constructor'},{status:403},{fail:true},{alternate:null},{alternate:{href:'https://example.com/en'}},{alternate:{href:'https://servernet.cloud/en/login'}},{alternate:{href:'https://servernet.cloud/en?lang=fa'}},{early:true},{language:null,local:store({[lang]:'tr'})}])assert.equal((await test(opts)).hint.hidden,true,JSON.stringify(opts));
 for(const opts of [{pathname:'/en'},{home:false},{local:store({[lang]:'fa'})},{session:store({[seen]:'1'})},{local:store({[hidden]:Date.now()+60000})}])assert.equal((await test(opts)).calls.length,0);
 const t=await test({language:'fa',local:store({[lang]:'az'})});assert.equal(t.hint.lang,'az');t.stay.trigger();assert.equal(t.local.getItem(lang),'fa');assert.equal(t.hint.hidden,true);
 const x=await test();x.close.trigger();assert.equal(x.hint.hidden,true);assert.ok(+x.local.getItem(hidden)>Date.now());assert.equal(x.local.getItem(lang),null);
 const k=await test();k.hint.trigger('keydown',{key:'Escape'});assert.equal(k.hint.hidden,true);assert.ok(+k.local.getItem(hidden)>Date.now());
 const y=await test({home:false});for(const [i,expected] of ['en','fa','tr','ru','ru'].entries()){y.menu[i].trigger();assert.equal(y.local.getItem(lang),expected)}
 const z=await test();z.window.trigger('storage',{key:lang});assert.equal(z.hint.hidden,true);
 console.log('Passed: 6 recommendations, 12 suppressed/failed requests, 5 no-fetch flows, saved override, stay, close, Escape, 5 menu cases and cross-tab hide.');
})().catch(err=>{console.error(err);process.exitCode=1});
