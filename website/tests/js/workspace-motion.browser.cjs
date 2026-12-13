/* Exercise the shipped diagrams and CSS using the panel's isolated fixture runner.
 * No accounts, endpoints, external assets or live form actions are involved. */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs/promises');
const http = require('node:http');
const os = require('node:os');
const path = require('node:path');
const { chromiumReport } = require('./panel-navigation.browser.cjs');
const app = path.resolve(__dirname, '../..');

async function fixtures() {
  const sheets = ['site','panel','console-workspace','service-workspaces','workspace-motion'];
  const styles = await Promise.all(sheets.map(s => fs.readFile(path.join(app,'public/assets/css',s+'.css'),'utf8')));
  const diagrams = [];
  for (const name of ['domain-show','cloud-server','hosting']) {
    const view = await fs.readFile(path.join(app,'resources/views/account',name+'.blade.php'),'utf8');
    assert.ok(view.includes("asset_ver('assets/css/workspace-motion.css')"));
    const art = view.match(/<svg class="(?:ds-globe|sw-art)"[\s\S]*?<\/svg>/)?.[0];
    assert.ok(art && !art.includes('{{'));
    diagrams.push(art);
    if (name==='domain-show') styles.push(view.match(/<style>([\s\S]*?)<\/style>/)[1]);
  }
  const metrics = '<div><dt>CPU</dt><dd>۲</dd></div>'.repeat(4);
  return '<!doctype html><meta charset="utf-8"><style>'+styles.join('\n')+
    'body{margin:0;padding:8px;display:grid;grid-template-columns:minmax(0,1fr);gap:10px}</style>'+
    '<main class="sn-domain"><header class="ds-hero"><div class="ds-overview">'+
      '<div class="ds-head"><nav class="ds-nav"><a href="#ds-ns">DNS</a></nav></div>'+diagrams[0]+
      '</div><dl class="ds-metrics">'+metrics+'</dl></header>'+
      '<section class="pnl-sec" id="ds-ns"><form><input aria-label="DNS"></form></section></main>'+
    '<section class="sn-workbench sw-cloud"><header class="sw-hero"><div class="pnl-head">'+
      '<div class="sw-intro"><nav class="sw-jump"><a href="#sw-controls">کنترل سرور</a></nav></div>'+
      diagrams[1]+'</div><dl class="sw-specs">'+metrics+'</dl></header>'+
      '<div class="sw-core"><section class="pnl-sec" id="sw-controls">Controls</section></div></section>'+
    '<section class="sn-workbench sw-hosting"><header class="sw-hero"><div class="pnl-head">'+
      '<div class="sw-intro">Host</div>'+diagrams[2]+'</div></header>'+
      '<div class="svc-bar"><i style="width:60%"></i></div>'+
      '<details class="sw-login"><summary>Login</summary><div class="svc-cred">Panel</div></details></section>';
}

async function scenario(reduced) {
  const report = {cases:[],checks:0};
  const frame = document.querySelector('iframe');
  const check = (v,reason) => {if (!v) throw Error(reason); report.checks++;};
  const wait = ms => new Promise(resolve => setTimeout(resolve,ms));
  try {
    check(matchMedia('(prefers-reduced-motion: reduce)').matches===reduced,'motion preference');
    for (const [width,dir,theme] of [[320,'rtl','dark'],[390,'rtl','light'],[430,'ltr','dark'],[768,'ltr','light'],[1440,'rtl','dark']]) {
      frame.style.width=width+'px';
      await new Promise(resolve=>{frame.onload=resolve;frame.src='/fixture?size='+width;});
      const doc=frame.contentDocument, w=frame.contentWindow;
      doc.documentElement.dir=dir;
      doc.documentElement.dataset.theme=theme;
      const el=s=>doc.querySelector(s);
      const css=s=>w.getComputedStyle(el(s));
      const name=(s,n)=>check(css(s).animationName===(reduced?'none':n),s+' animation at '+width);
      check(w.innerWidth===width,'actual viewport');
      for (const root of ['.sn-domain','.sw-cloud','.sw-hosting']) {
        const b=el(root).getBoundingClientRect();
        check(b.width>0 && b.left>=0 && b.right<=width+1,root+' width');
      }
      name('.ds-hero','wm-rise');
      name('.sw-cloud .sw-hero','wm-rise');
      name('.sw-hosting .sw-hero','wm-rise');
      name('.ds-globe .wm-orbit','wm-orbit');
      name('.sw-hosting .wm-orbit','wm-orbit');
      name('.sw-cloud .wm-wire','wm-flow');
      name('.sw-cloud .wm-leds circle','wm-signal');
      name('.svc-bar i','wm-fill');
      const stagger=css('.ds-metrics div:first-child').animationDelay!==css('.ds-metrics div:last-child').animationDelay;
      check(stagger===!reduced,'stagger');
      const states=()=>['.ds-globe .wm-orbit','.sw-hosting .wm-orbit','.sw-cloud .wm-wire'].map(s=>css(s).strokeDashoffset);
      const before=states();
      await wait(240);
      const after=states();
      check(after.every((value,i)=>(value===before[i])===reduced),'diagram movement at '+width);
      el('#ds-ns input').focus({preventScroll:true});
      if(!reduced)check(css('.ds-globe .wm-orbit').animationPlayState==='paused','focus pauses art');
      el('#ds-ns input').blur();
      el('.sw-jump a').click();
      check(doc.querySelector(':target')===el('#sw-controls'),'shortcut target');
      name('#sw-controls','wm-arrive');
      // Include the real border and padding in the baseline for each breakpoint.
      const login=el('.sw-login'), summary=el('.sw-login summary');
      const closedHeight=login.getBoundingClientRect().height;
      check(!login.open && closedHeight>=summary.getBoundingClientRect().height,'initially collapsed');
      summary.click();
      await wait(420);
      const contentHeight=el('.svc-cred').getBoundingClientRect().height;
      check(login.open && contentHeight>0,'open details');
      check(login.getBoundingClientRect().height>=closedHeight+contentHeight-1,'full content visible');
      summary.click();
      await wait(420);
      check(!login.open && Math.abs(login.getBoundingClientRect().height-closedHeight)<=1,'restores collapsed height');
      check(doc.documentElement.scrollWidth<=width+1,'horizontal fit at '+width);
      report.cases.push({width,dir,theme});
    }
  } catch(e) {report.error=String(e.stack || e);}
  document.querySelector('#qa-result').textContent=JSON.stringify(report);
}

for(const reduced of [false,true]) test('workspace navigation and motion, reduced='+reduced,{timeout:100000},async()=>{
  const html=await fixtures();
  const server=http.createServer((req,res)=>{
    res.setHeader('Content-Security-Policy',"default-src 'none'; script-src 'unsafe-inline'; frame-src 'self'; style-src 'unsafe-inline'; img-src data:; form-action 'none'");
    res.setHeader('Content-Type','text/html; charset=utf-8');
    if(req.url.startsWith('/fixture?size=')) return res.end(html);
    if(req.url!=='/'){res.statusCode=404;return res.end();}
    res.end('<!doctype html><iframe style="height:1850px;border:0"></iframe><pre id="qa-result" hidden></pre>'+
      '<script>('+scenario.toString()+')('+JSON.stringify(reduced)+');</script>');
  });
  const dir=await fs.mkdtemp(path.join(os.tmpdir(),'servernet-motion-test-'));
  try {
    await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
    const report=JSON.parse(await chromiumReport(dir,reduced,'http://127.0.0.1:'+server.address().port));
    assert.ok(!report.error,JSON.stringify(report));
    assert.equal(report.cases.length,5);
    console.log(JSON.stringify({reduced,...report}));
  } finally {
    await new Promise(resolve=>server.close(resolve));
    await fs.rm(dir,{recursive:true,force:true,maxRetries:5,retryDelay:100});
  }
});
