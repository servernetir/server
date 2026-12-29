const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('playwright');

const root = path.resolve(__dirname, '../../public');
const fixtures = process.env.HOSTING_PREVIEW_DIR;
const origin = 'https://servernet.cloud';

test('seven storefronts use one plan row, support touch and keyboard, and keep the billing term', async () => {
    const browser = await chromium.launch();
    try {
        const context = await browser.newContext({serviceWorkers: 'block', reducedMotion: 'reduce', acceptDownloads: false});
        await context.routeWebSocket('**/*', s => s.close());
        await context.route('**/*', route => {
            const req = route.request();
            const url = new URL(req.url());
            if (req.method() !== 'GET' || url.origin !== origin) return route.abort();
            if (req.isNavigationRequest()) {
                if (!/^\/(en|tr|ru|fr|fa|az|ar)(-order)?\.html$/.test(url.pathname)) return route.abort();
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
            for (const order of [false,true]) {
                await page.goto(origin+'/'+language+(order ? '-order':'')+'.html');
                for (const width of [1920,1280,1024,390,320]) {
                    await page.setViewportSize({width, height:860});
                    const snap = await page.evaluate(async order => {
                        await document.fonts.ready;
                        await new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)));
                        const html = document.documentElement;
                        const area = document.querySelector(order ? '#os-form' : '#plans');
                        const cards = [...area.querySelectorAll(order ? '.os-opt' : 'article.plan')];
                        return {
                            overflow:html.scrollWidth-html.clientWidth, area:area.clientWidth,
                            extra:area.scrollWidth-area.clientWidth,
                            count:cards.length, rows:new Set(cards.map(c=>Math.round(c.getBoundingClientRect().top))).size,
                            clipped:cards.filter(c=>c.scrollWidth>c.clientWidth+2).length,
                            visible:cards.every(c=>c.getBoundingClientRect().width>0)
                        };
                    }, order);
                    const id = [language,order,width,JSON.stringify(snap)].join(' ');
                    assert.equal(snap.count, order?4:5, id);
                    assert.ok(snap.overflow<=1 && snap.visible && !snap.clipped, id);
                    if(width>=1280) assert.ok(snap.area>width*0.86 && snap.extra<2, id);
                    if(!order) assert.equal(snap.rows,1,id);
                }
                if (order) {
                    const cycle = async()=>new URL(await page.locator('#os-cta').getAttribute('href')).searchParams.get('cycle');
                    assert.equal(await cycle(),'yearly');
                    await page.locator('#cy-monthly').check();
                    assert.equal(await cycle(),'monthly');
                } else {
                    await page.locator('[data-option="4"]').click();
                    assert.match(await page.locator('.hs-buy').getAttribute('href'), /\/order\/python-5/);
                    await page.locator('[data-bill="yearly"]').click();
                    assert.equal(await page.locator('#plans a[data-hosting-order][href*="term=yearly"]').count(),5);
                    await page.locator('[data-step="1"]').click();
                    await page.waitForFunction(()=> Math.abs(document.querySelector('#plans').scrollLeft)>5);
                    await page.locator('#plans').press(['fa','ar'].includes(language) ? 'ArrowRight':'ArrowLeft');
                    await page.waitForFunction(()=> Math.abs(document.querySelector('#plans').scrollLeft)<2);
                }
            }
            console.log(language, 'verified 2 screens × 5 widths');
        }
        assert.deepEqual(errors, []);
    } finally {
        await browser.close();
    }
});
