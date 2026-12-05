/* Rendered Blade fixture only: no provider, account, checkout or external request. */
const {test} = require('node:test');
const assert = require('node:assert/strict');
const http = require('node:http');
const fs = require('node:fs/promises');
const path = require('node:path');
const os = require('node:os');
const {chromiumReport} = require('./panel-navigation.browser.cjs');

const locales = ['fa','en','tr','az','ru','fr','ar'];
const app = path.resolve(__dirname, '../..');

async function scenario() {
  const c = window.fixtureConfig;
  const report = {config:c, status:'failed', checks:[]};
  const check = (v, label) => {if (!v) throw new Error(label); report.checks.push(label);};
  const layout = () => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
  const fit = () => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1;
  try {
    const root = document.getElementById('gpu-dedicated');
    const panel = root.querySelector('[data-dedicated-gpu-disclosure]');
    const summary = panel.querySelector('summary');
    const cards = [...panel.querySelectorAll('[data-dedicated-gpu-card]')];
    const anchor = document.getElementById('fixture-anchor');
    const openLabel = summary.querySelector('.gpu-dedicated-toggle-open');
    const closeLabel = summary.querySelector('.gpu-dedicated-toggle-close');
    const height = () => panel.getBoundingClientRect().height;
    await layout();
    check(panel.open === c.deep, 'normal visit is closed; an explicit fragment opens');
    check(cards.length === 6 && !summary.querySelector('[data-dedicated-gpu-card]'), 'all six cards stay inside the disclosure');
    check(!panel.querySelector('form') && ![...panel.querySelectorAll('a[href]')].some(a => /\/account\/cloud|\/checkout|[?&]plan=/.test(a.href)), 'closed-contract fixture has no checkout link');
    if (panel.open) {summary.click(); await layout();}
    const collapsed = height();
    check(!panel.open && Math.abs(collapsed-summary.getBoundingClientRect().height) < 5, 'collapsed panel occupies only the summary');
    check(getComputedStyle(openLabel).display !== 'none' && getComputedStyle(closeLabel).display === 'none', 'closed action label');
    check(fit(), 'closed layout fits viewport');
    summary.focus();
    check(document.activeElement === summary, 'native summary is keyboard focusable');
    summary.click();
    await layout();
    check(panel.open && height() > collapsed+100, 'summary opens the catalogue');
    check(panel.querySelectorAll('[data-dedicated-gpu-comparison] article').length === 2, 'both service types are compared');
    check(cards.every(card => card.getBoundingClientRect().height > 0), 'all cards are laid out when open');
    check(getComputedStyle(openLabel).display === 'none' && getComputedStyle(closeLabel).display !== 'none', 'open action label');
    check(fit(), 'expanded layout fits viewport');
    const countLabels = {
      fa:'تعداد کارت‌های گرافیک: ', en:'Number of GPUs: ', tr:'GPU sayısı: ',
      ru:'Количество видеокарт: ', az:'Videokartların sayı: ',
      fr:'Nombre de GPU : ', ar:'عدد وحدات معالجة الرسومات: ',
    };
    check(document.documentElement.lang === c.locale &&
      document.documentElement.dir === (['fa','ar'].includes(c.locale) ? 'rtl' : 'ltr'), 'locale and outer text direction are unchanged');
    check(cards.every(card => {
      const badge = card.querySelector('.gpu-dedicated-count');
      const match = badge?.textContent.trim().match(/^(\d+) × GPU$/);
      return match && badge.getAttribute('role') === 'img' && getComputedStyle(badge).direction === 'ltr' &&
        badge.getAttribute('aria-label') === countLabels[c.locale]+match[1];
    }), 'six badges retain visible technical notation and use native accessible count labels');
    const quotedOffers = [...panel.querySelectorAll('.gpu-dedicated-offer')].filter(offer => offer.querySelector('.gpu-dedicated-price'));
    check(quotedOffers.length > 0 && quotedOffers.every(offer => {
      const amounts = [...offer.querySelectorAll('.gpu-dedicated-price > bdi, .gpu-dedicated-sub > b > bdi')];
      return amounts.length === 3 && amounts.every(amount => amount.textContent.trim() && getComputedStyle(amount).unicodeBidi === 'isolate');
    }), 'every visible monthly, setup and initial amount is isolated without changing its text');
    summary.click();
    await layout();
    check(!panel.open && Math.abs(height()-collapsed) < 5, 'summary closes and restores compact layout');
    anchor.click();
    await layout();
    check(panel.open && location.hash === '#gpu-dedicated', 'existing hero link expands the disclosure');
    summary.click();
    anchor.click();
    await layout();
    check(panel.open, 'same fragment reopens after a manual close');
    summary.click();
    location.hash = '#fixture-anchor';
    await layout();
    check(!panel.open, 'an unrelated fragment does not expand the catalogue');
    location.hash = '#gpu-dedicated';
    await layout();
    check(panel.open, 'direct fragment navigation expands the catalogue');
    check(window.fixtureErrors.length === 0, 'no script errors');
    report.status = 'passed';
  } catch (error) {
    report.error = String(error.stack || error);
  }
  parent.postMessage({kind:'dedicated-gpu-result', report}, location.origin);
}

function outer(cases) {
  return '<!doctype html><meta charset="utf-8"><body style="margin:0">'+
    '<iframe id="frame" style="border:0;height:1500px"></iframe><pre id="qa-result" hidden></pre>'+
    '<script>const cases='+JSON.stringify(cases)+';let i=0;const results=[];const frame=document.getElementById("frame");'+
    'function next(){if(i===cases.length){document.getElementById("qa-result").textContent=JSON.stringify({results,error:null});return;}'+
    'const c=cases[i++];frame.style.width=c.width+"px";frame.src="/fixture?case="+encodeURIComponent(JSON.stringify(c))+(c.deep?"#gpu-dedicated":"");}'+
    'addEventListener("message",e=>{if(e.origin!==location.origin||e.source!==frame.contentWindow||e.data.kind!=="dedicated-gpu-result")return;results.push(e.data.report);next();});next();</script>';
}

test('compact dedicated GPU disclosure in real Blade and Chromium', {timeout:120000}, async () => {
  const fixtures = process.env.GPU_DEDICATED_BROWSER_FIXTURES;
  assert.ok(fixtures, 'generate synthetic Blade fixtures first');
  const markup = {};
  for (const locale of locales) markup[locale] = await fs.readFile(path.join(fixtures,locale+'.html'),'utf8');
  const css = await fs.readFile(path.join(app,'public/assets/css/site.css'));
  const cases = [];
  for (const locale of locales) {
    for (const width of [360,1280]) {
      for (const theme of ['dark','light']) cases.push({locale,width,theme,deep:false});
    }
    cases.push({locale,width:390,theme:'dark',deep:true});
  }
  const server = http.createServer((req,res) => {
    const url = new URL(req.url,'http://127.0.0.1');
    res.setHeader('Content-Security-Policy',"default-src 'none'; script-src 'self' 'unsafe-inline';style-src 'self' 'unsafe-inline';frame-src 'self';font-src 'none';img-src 'none';form-action 'none';connect-src 'none'");
    if (url.pathname === '/site.css') {res.setHeader('Content-Type','text/css');res.end(css);return;}
    if (url.pathname === '/scenario.js') {res.setHeader('Content-Type','application/javascript');res.end('('+scenario.toString()+')();');return;}
    res.setHeader('Content-Type','text/html; charset=utf-8');
    if (url.pathname === '/') {res.end(outer(cases));return;}
    if (url.pathname === '/fixture') {
      const c = JSON.parse(url.searchParams.get('case'));
      assert.ok(locales.includes(c.locale) && ['dark','light'].includes(c.theme));
      res.end('<!doctype html><html lang="'+c.locale+'" dir="'+(['fa','ar'].includes(c.locale)?'rtl':'ltr')+'" data-theme="'+c.theme+'">'+
        '<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="/site.css">'+
        '<script>window.fixtureConfig='+JSON.stringify(c)+';window.fixtureErrors=[];addEventListener("error",e=>{if(e.message)fixtureErrors.push(e.message)});</script></head>'+
        '<body><main style="width:100%;max-width:1180px;padding:12px;box-sizing:border-box;margin:0 auto"><a id="fixture-anchor" href="#gpu-dedicated">GPU</a>'+markup[c.locale]+'</main>'+
        '<script src="/scenario.js"></script></body></html>');
      return;
    }
    res.statusCode=404;res.end('');
  });
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
  const profile = await fs.mkdtemp(path.join(os.tmpdir(),'servernet-dedicated-gpu-'));
  try {
    const report = JSON.parse(await chromiumReport(profile,false,'http://127.0.0.1:'+server.address().port));
    assert.equal(report.error,null);
    assert.equal(report.results.length,cases.length);
    for (const item of report.results) assert.equal(item.status,'passed',JSON.stringify(item));
    console.log(JSON.stringify({cases:report.results.length,checks:report.results.reduce((n,r)=>n+r.checks.length,0)}));
  } finally {
    await new Promise(resolve=>server.close(resolve));
    await fs.rm(profile,{recursive:true,force:true,maxRetries:5,retryDelay:100});
  }
});
