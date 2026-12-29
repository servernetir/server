const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('playwright');

const root = path.resolve(__dirname, '../../public');
const fixtures = process.env.VPS_PICKER_PREVIEW_DIR;
const origin = 'https://servernet.cloud';

test('seven hourly and country catalogues retain filters and exact checkout targets', async () => {
    const browser = await chromium.launch();
    try {
        const context = await browser.newContext({serviceWorkers: 'block', reducedMotion: 'reduce', acceptDownloads: false});
        await context.routeWebSocket('**/*', s => s.close());
        await context.route('**/*', route => {
            const req = route.request();
            const url = new URL(req.url());
            if (req.method() !== 'GET' || url.origin !== origin) return route.abort();
            if (req.isNavigationRequest()) {
                if (!/^\/(en|tr|ru|fr|fa|az|ar)-(hourly|germany)\.html$/.test(url.pathname)) return route.abort();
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
            for (const slug of ['hourly','germany']) {
                const hourly = slug === 'hourly';
                await page.goto(origin+'/'+language+'-'+slug+'.html');
                const catalogue = page.locator('[data-vps-catalog]');
                const rows = catalogue.locator('[data-vps-row]');
                const pageTotal = hourly ? 60 : 12;
                assert.equal(await rows.count(),8,language+' '+slug+' '+JSON.stringify({errors, assets:await page.locator('script[src*="vps-catalog"],script[src*="hourly-explorer"]').evaluateAll(es=>es.map(e=>e.src.split('?')[0]))}));
                for (const width of [1920,1440,1366,1280,1024,768,390,320]) {
                    await page.setViewportSize({width, height:860});
                    const snap = await page.evaluate(async hourly => {
                        await document.fonts.ready;
                        await new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)));
                        const root = document.documentElement;
                        const area = document.querySelector('.vpsc-table-wrap');
                        const buttons = [...area.querySelectorAll('tbody a[href]')];
                        const cards = [...document.querySelectorAll('[data-hourly-plan]')];
                        const bounds = area.getBoundingClientRect();
                        const bad = buttons.filter(b => b.getBoundingClientRect().width < 30 ||
                            b.getBoundingClientRect().left < bounds.left-1 || b.getBoundingClientRect().right > bounds.right+1);
                        return {overflow:root.scrollWidth-root.clientWidth, table:area.clientWidth,
                            extra:area.scrollWidth-area.clientWidth, rows:new Set(cards.map(c=>c.offsetTop)).size,
                            bad:bad.length, n:buttons.length, cards:cards.length,
                            picker: hourly && document.querySelector('#hourly-calculator').scrollWidth-root.clientWidth};
                    },hourly);
                    const id = [language,slug,width,JSON.stringify(snap)].join(' ');
                    assert.ok(snap.overflow<=1 && snap.extra<3 && snap.n===(hourly?8:16) && !snap.bad, id);
                    if (hourly) assert.ok(snap.rows===1 && snap.cards>4 && snap.picker<=1, id);
                }
                const set = async (selector,value) => page.locator(selector).fill(value);
                const click = async selector => page.locator(selector).click();
                const firstLink = async () => rows.first().locator('a').first().getAttribute('href');
                const first = await firstLink();
                const result = await catalogue.locator('[data-vps-count]').innerText();
                assert.ok(result.includes(new Intl.NumberFormat(language).format(pageTotal)),result);
                await click('[data-vps-more]');
                assert.notEqual(await firstLink(),first);
                assert.equal(await rows.count(),hourly ? 8 : 4);
                await click('[data-vps-prev]');
                assert.equal(await firstLink(), first);
                await set('[data-vps-search]', 'unavailable-fixture');
                assert.equal(await rows.count(),0);
                assert.ok(await catalogue.locator('[data-vps-empty]').isVisible());
                await set('[data-vps-search]', 'CV-۲-۴');
                assert.equal(await rows.count(),hourly ? 8 : 2);
                await click('[data-vps-reset]');
                assert.equal(await firstLink(),first);
                if (!hourly) {
                    const links = await rows.evaluateAll(items => items.map(row =>
                        [...row.querySelectorAll('a')].map(a => a.href)));
                    for (const pair of links) {
                        assert.equal(pair.length,2, language+' country actions');
                        const [month, hour] = pair.map(href => new URL(href));
                        assert.equal(month.searchParams.get('cycle'),'monthly');
                        assert.equal(hour.searchParams.get('billing_mode'),'hourly');
                        for (const key of ['plan','location']) {
                            assert.ok(month.searchParams.get(key));
                            assert.equal(month.searchParams.get(key),hour.searchParams.get(key));
                        }
                    }
                    continue;
                }
                await page.locator('[data-vps-city]').selectOption('de-berlin');
                await page.locator('[data-vps-country]').selectOption('FI');
                assert.equal(await page.locator('[data-vps-city]').inputValue(),'');
                assert.equal(await rows.count(),6);
                await click('[data-vps-reset]');
                await click('[data-hv-nat="DE"]');
                await click('[data-hv-city="1"]');
                await click('[data-hv-size="5"]');
                const sameOffer = async () => {
                    const bill = await page.locator('[data-hv-buy]').getAttribute('href');
                    assert.equal(await page.locator('#hourly-order').getAttribute('href'),bill);
                    assert.equal(await page.locator('[data-hv-buy-monthly]').getAttribute('href'),
                        await page.locator('#hourly-order-monthly').getAttribute('href'));
                };
                await sameOffer();
                await set('#hourly-hours','۱۳');
                assert.equal(await page.locator('#hourly-range').inputValue(),'13');
                const total=await page.locator('#hourly-total').innerText();
                await click('[data-hourly-preset="720"]');
                assert.notEqual(await page.locator('#hourly-total').innerText(),total);
                await set('#hourly-hours','721');
                assert.equal(await page.locator('#hourly-order').getAttribute('href'),null);
                assert.equal(await page.locator('#hourly-order-monthly').getAttribute('href'),null);
                await click('[data-hourly-preset="24"]');
                await click('[data-hv-combo-button]');
                await set('[data-hv-combo-search]', 'FI');
                await page.locator('[data-hv-combo-search]').press('Enter');
                assert.match(await page.locator('#hourly-order').getAttribute('href'),/fi-helsinki/);
                await sameOffer();
                await page.locator('.hv-plan-nav button').last().click();
                await page.waitForFunction(()=>Math.abs(document.querySelector('#hourly-featured').scrollLeft)>3);
                await page.locator('.hv-plan-nav button').first().click();
                await page.waitForFunction(()=>Math.abs(document.querySelector('#hourly-featured').scrollLeft)<3);
                await page.locator('[data-hourly-compare]').first().check();
                assert.equal(await page.locator('#hourly-compare-cards article').count(),1);
            }
            console.log(language,'verified 2 pages at 8 widths');
        }
        assert.deepEqual(errors,[]);
    } finally {
        await browser.close();
    }
});
