const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('playwright');

const root = path.resolve(__dirname, '../../public');
const fixtures = process.env.VPS_PICKER_PREVIEW_DIR;
const origin = 'https://servernet.cloud';
const widths = [1920,1531,1530,1440,1366,1280,1024,768,610,390,320];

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
                for (const width of widths) {
                    await page.setViewportSize({width, height:860});
                    const snap = await page.evaluate(async hourly => {
                        await document.fonts.ready;
                        await new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)));
                        const root = document.documentElement;
                        const area = document.querySelector('.vpsc-table-wrap');
                        const buttons = [...area.querySelectorAll('tbody a[href]')];
                        const cards = [...document.querySelectorAll('[data-hourly-plan]')];
                        const lane = document.querySelector('#hourly-featured');
                        const frame = lane?.getBoundingClientRect();
                        const visible = cards.filter(card => {
                            const box = card.getBoundingClientRect();
                            return box.left >= frame.left-1 && box.right <= frame.right+1;
                        });
                        const broken = cards.filter(card => {
                            const links = [...card.querySelectorAll('.hv-card-cta a[href]')];
                            return card.offsetWidth < 240 || card.scrollWidth > card.clientWidth+1 ||
                                links.length !== 2 || links.some(a => a.offsetHeight < 44 ||
                                    a.offsetWidth < 100 || a.scrollWidth > a.clientWidth+1);
                        });
                        const bounds = area.getBoundingClientRect();
                        const bad = buttons.filter(b => b.getBoundingClientRect().width < 30 ||
                            b.getBoundingClientRect().left < bounds.left-1 || b.getBoundingClientRect().right > bounds.right+1);
                        return {overflow:root.scrollWidth-root.clientWidth, table:area.clientWidth,
                            extra:area.scrollWidth-area.clientWidth, rows:new Set(cards.map(c=>c.offsetTop)).size,
                            bad:bad.length, n:buttons.length, cards:cards.length,
                            visible:visible.length, broken:broken.length,
                            rail:hourly && lane.scrollWidth > lane.clientWidth,
                            picker: hourly && document.querySelector('#hourly-calculator').scrollWidth-root.clientWidth};
                    },hourly);
                    const id = [language,slug,width,JSON.stringify(snap)].join(' ');
                    assert.ok(snap.overflow<=1 && snap.extra<3 && snap.n===(hourly?8:16) && !snap.bad, id);
                    if (hourly) {
                        assert.ok(snap.rows===1 && snap.cards>5 && snap.picker<=1 && snap.rail && !snap.broken, id);
                        assert.equal(snap.visible, width>1530 ? 5 : width>1230 ? 4 : width>920 ? 3 : width>610 ? 2 : 1, id);
                    }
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
                const lane = page.locator('#hourly-featured');
                const cards = lane.locator('[data-hourly-plan]');
                const nav = page.locator('.hv-plan-nav button');
                assert.equal(await page.locator('.hv-head a[href="#plans"]').count(),1);
                const counter = page.locator('.hv-plan-nav .hv-window');
                const originalPosition = await counter.innerText();
                const direction = ['fa','ar'].includes(language) ? -1 : 1;
                assert.ok(await nav.first().isDisabled() && await nav.last().isEnabled(), language);
                await nav.last().click();
                await page.waitForFunction(sign => {
                    const el = document.querySelector('#hourly-featured');
                    const stride = el.firstElementChild.offsetWidth + parseFloat(getComputedStyle(el).columnGap);
                    return Math.abs(el.scrollLeft * sign - stride) < 2;
                }, direction);
                await page.waitForFunction(initial => document.querySelector('.hv-window').innerText !== initial, originalPosition);
                await nav.first().click();
                await page.waitForFunction(()=>Math.abs(document.querySelector('#hourly-featured').scrollLeft)<2);

                // Each country has one featured 2 GB plan in the preview catalogue.
                const initialCount = await cards.count();
                await page.selectOption('#hourly-country','FI');
                const shown = lane.locator('[data-hourly-plan]:visible');
                assert.equal(await shown.count(),1,language);
                assert.match(await shown.locator('.hv-card-cta a').first().getAttribute('href'),/fi-helsinki/);
                assert.equal(await lane.locator('[data-hourly-plan][hidden]').count(),initialCount-1,language);
                assert.ok(await nav.first().isHidden() && await nav.last().isHidden(),language);
                await page.selectOption('#hourly-ram','8192');
                assert.equal(await shown.count(),0,language);
                await click('#hourly-reset');
                assert.equal(await shown.count(),initialCount,language);
                assert.ok(await nav.first().isDisabled() && await nav.last().isVisible() && await nav.last().isEnabled(),language);
                await page.locator('[data-hourly-compare]').first().check();
                const chosen = page.locator('#hourly-compare-cards article');
                assert.equal(await chosen.count(),1);
                assert.equal(await chosen.first().locator('a').getAttribute('href'),
                    await cards.first().locator('.hv-card-cta a').first().getAttribute('href'));
                for (let i=1;i<4;i++) await cards.nth(i).locator('[data-hourly-compare]').click();
                assert.equal(await chosen.count(),3);
                assert.equal(await cards.nth(3).locator('[data-hourly-compare]').isChecked(),false);
                assert.ok((await page.locator('.hv-plan-nav [role=status]').innerText()).length>0);
                await chosen.first().locator('button').click();
                assert.equal(await chosen.count(),2);
                assert.equal(await cards.first().locator('[data-hourly-compare]').isChecked(),false);

                // Recreate the large catalogue which collapsed above the old desktop breakpoint.
                await page.setViewportSize({width:1920,height:860});
                const wide = await lane.evaluate(async el => {
                    const source = el.lastElementChild;
                    while (el.children.length < 35) el.append(source.cloneNode(true));
                    el.lastElementChild.querySelector('dd').textContent = '50 GB SSD + 50 GB SSD';
                    await new Promise(resolve=>requestAnimationFrame(resolve));
                    const widths = Array.from(el.children,c=>c.offsetWidth);
                    return [Math.min(...widths),Math.max(...widths),el.scrollWidth/el.clientWidth];
                });
                assert.ok(wide[0] >= 300 && wide[1]-wide[0] <= 1 && wide[2] >= 6.9,language+' '+wide);
            }
            console.log(language,'verified 2 pages at',widths.length,'widths');
        }
        assert.deepEqual(errors,[]);
    } finally {
        await browser.close();
    }
});
