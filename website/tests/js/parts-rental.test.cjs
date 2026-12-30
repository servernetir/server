const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('playwright');

const root = path.resolve(__dirname, '../../public');
const fixtures = process.env.SALES_PREVIEW_DIR;
const origin = 'https://servernet.cloud';

test('component pages keep rental actions and a native comparison on small and large screens', async () => {
    const browser = await chromium.launch();
    try {
        const context = await browser.newContext({serviceWorkers: 'block', reducedMotion: 'reduce', acceptDownloads: false});
        await context.routeWebSocket('**/*', s => s.close());
        await context.route('**/*', route => {
            const req = route.request();
            const url = new URL(req.url());
            if (req.method() !== 'GET' || url.origin !== origin) return route.abort();
            if (req.isNavigationRequest()) {
                if (!/^\/(en|tr|ru|fr|fa|az|ar)-parts\.html$/.test(url.pathname)) return route.abort();
                return route.fulfill({path:path.join(fixtures, url.pathname), contentType:'text/html; charset=utf-8'});
            }
            const asset = path.resolve(root, '.'+decodeURIComponent(url.pathname));
            if (asset.startsWith(root+path.sep) && fs.existsSync(asset) && fs.statSync(asset).isFile()) {
                return route.fulfill({path:asset});
            }
            return route.abort();
        });
        const page = await context.newPage();
        page.setDefaultTimeout(5000);
        for (const language of ['en','fa','tr','ar','fr','az','ru']) {
            await page.goto(origin+'/'+language+'-parts.html');
            const rental = page.locator('.sn-rental');
            const actions = rental.locator('a');
            const first = page.locator('.sn-compare-form').last();
            assert.equal(await actions.count(),2);
            assert.equal(await page.locator('a[href*="/parts/compare?parts="]').count(),0);
            assert.equal(await first.getAttribute('method'),'get');
            for (const width of [320,375,430,768,1024,1440,1920]) {
                await page.setViewportSize({width,height:900});
                const bad = await page.locator('.sn-rental,.sn-rental a,.sn-compare-form button').evaluateAll(nodes =>
                  nodes.filter(el=>{
                    const r=el.getBoundingClientRect();
                    return r.left < -1 || r.right > innerWidth+1 || r.width < 40 || r.height < 40 || el.scrollWidth > el.clientWidth+2;
                  }).map(el=>[el.tagName,el.className,el.clientWidth,el.scrollWidth]));
                assert.deepEqual(bad,[],language+' '+width+' '+JSON.stringify(bad));
                assert.equal(await rental.evaluate(el=>getComputedStyle(el).direction),['ar','fa'].includes(language)?'rtl':'ltr');
            }
            await actions.first().focus();
            await page.keyboard.press('Tab');
            assert.ok(await actions.last().evaluate(a=>document.activeElement===a));
            const chosen = await first.locator('input[name=parts]').inputValue();
            assert.ok(chosen.startsWith('unit-a,'));
            const expected = new URL(await first.getAttribute('action'));
            assert.equal(expected.origin,origin);
            assert.ok(expected.pathname.endsWith('/parts/compare'));
            await first.locator('button').focus();
            const [request] = await Promise.all([
                page.waitForRequest(r=>r.isNavigationRequest() && new URL(r.url()).pathname===expected.pathname),
                page.keyboard.press('Enter')
            ]);
            assert.equal(request.method(),'GET');
            assert.equal(new URL(request.url()).searchParams.get('parts'),chosen);
        }
    } finally { await browser.close(); }
});
