const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('playwright');

const root = path.resolve(__dirname, '../../public');
const fixtures = process.env.SALES_PREVIEW_DIR;
const origin = 'https://servernet.cloud';

test('compare real storage templates and preserve original purchase links in seven locales', async () => {
    const browser = await chromium.launch();
    try {
        const context = await browser.newContext({serviceWorkers: 'block', reducedMotion: 'reduce', acceptDownloads: false});
        await context.routeWebSocket('**/*', s => s.close());
        await context.route('**/*', route => {
            const req = route.request();
            const url = new URL(req.url());
            if (req.method() !== 'GET' || url.origin !== origin) return route.abort();
            if (req.isNavigationRequest()) {
                if (!/^\/(en|tr|ru|fr|fa|az|ar)-storage\.html$/.test(url.pathname)) return route.abort();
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
        const errors = [];
        page.on('pageerror', e => errors.push(e.message));
        for (const language of ['en','fa','tr','ar','fr','az','ru']) {
            await page.goto(origin+'/'+language+'-storage.html');
            const offers = page.locator('#storage-offers');
            const buy = offers.locator('a.sn-storage-buy');
            const hrefs = () => buy.evaluateAll(es => es.map(e=>e.href));
            const initial = await hrefs();
            assert.equal(initial.length, 3);
            assert.equal(await offers.locator('.sg-select').count(),4,language+JSON.stringify(errors));
            for (const width of [1920,1440,1280,1024,768,390,320]) {
                await page.setViewportSize({width,height:880});
                const snap = await page.evaluate(async () => {
                    await new Promise(resolve=>requestAnimationFrame(resolve));
                    const lane = document.getElementById('storage-offers');
                    const cards = [...lane.children];
                    const {width:vw}=document.documentElement.getBoundingClientRect();
                    const bounds = ['.sg-tools','.sg-sizing','#sg-guide','#storage-offers','.sg-choices','.sg-result:not([hidden])'].map(s=>{
                        const el=document.querySelector(s);
                        const r=el.getBoundingClientRect();
                        return [s, r.left, r.right, el.scrollWidth-el.clientWidth];
                    });
                    return {vw,bounds, y:cards.map(c=>c.offsetTop), scroll:lane.scrollWidth-lane.clientWidth};
                });
                const context=language+' '+width+' '+JSON.stringify(snap);
                assert.equal(new Set(snap.y).size,1,context);
                for(const [name,left,right,overflow] of snap.bounds){
                    assert.ok(left>=-1 && right<=width+1,context);
                    if (name!=='#storage-offers') assert.ok(overflow<=2,context);
                }
                if(width<720) assert.ok(snap.scroll>0,context);
                if(width>=1440) assert.ok(snap.scroll<=2,context);
            }
            await page.locator('.sg-next').click();
            await page.waitForFunction(()=>Math.abs(document.getElementById('storage-offers').scrollLeft)>10);
            const size = page.locator('#sg-size');
            for(const input of ['80','۸۰','٨٠','80,0']){
                await size.fill(input);
                const counts = await offers.locator('output').allTextContents();
                const fmt = new Intl.NumberFormat(language);
                assert.equal(counts.length,4);
                counts.forEach((v,i)=>assert.ok(v.includes(fmt.format(i+1)),language+' '+input+' '+v));
            }
            await size.fill('81');
            assert.equal(await offers.locator('.sg-small').count(),1);
            await size.fill('-2');
            assert.ok(await page.locator('#sg-size-error').isVisible());
            assert.equal(await offers.locator('output:visible').count(),0);
            await page.setViewportSize({width:1550,height:940});
            const picks = offers.locator('.sg-select');
            const compare = page.locator('.sg-only');
            await picks.nth(1).click();
            assert.ok(await compare.isDisabled());
            await picks.nth(3).click();
            await compare.click();
            assert.deepEqual(await offers.locator('a.sn-storage-buy:visible').evaluateAll(es=>es.map(e=>e.href)),initial.slice(1));
            await compare.click();
            assert.deepEqual(await hrefs(),initial);
            assert.equal(await offers.locator('.sn-storage-unavailable:visible').count(),1);
            assert.equal(await offers.locator('[data-storage-capacity="300"] a').count(),0);
            for (let i=0;i<3;i++){
                const b=page.locator('.sg-choices button').nth(i);
                await b.click();
                assert.equal(await page.locator('.sg-result:visible').count(),1);
                assert.equal(await b.getAttribute('aria-controls'),await page.locator('.sg-result:visible').getAttribute('id'));
            }
            await page.keyboard.press('ArrowDown');
            assert.equal(await page.locator('.sg-choices button').first().getAttribute('aria-pressed'),'true');
        }
        assert.deepEqual(errors,[]);
    } finally { await browser.close(); }
});
