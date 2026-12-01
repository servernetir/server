const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const fixtures = process.env.DATACENTER_BROWSER_FIXTURES;
const publicRoot = path.resolve(__dirname, '../../public');
const storage = require('../../database/catalog/datacenter-equipment-20261124.json').filter(record => record.data.category === 'storage');
const catalog = [...require('../../database/catalog/hardware-growth-20261123.json'), ...storage];

test('growth and storage product fixtures keep the shared layout and direction on mobile and desktop', { timeout: 240000 }, async () => {
    assert.ok(fixtures, 'Rendered Laravel fixtures are required');
    const browser = await chromium.launch();
    try {
        for (const locale of ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar']) {
            for (const width of [375, 1366]) {
                const page = await browser.newPage({ viewport: { width, height: 820 } });
                // Only synthetic fixture HTML and repository-owned assets.
                // No requests to the deployed site or external services.
                let fixture;
                await page.route('**/*', async route => {
                    const url = new URL(route.request().url());
                    if (url.origin !== 'http://localhost') return route.abort();
                    if (route.request().isNavigationRequest()) {
                        if (!fixture || url.pathname !== fixture.pathname) return route.abort();
                        return route.fulfill({ contentType: 'text/html; charset=utf-8', body: fs.readFileSync(fixture.file) });
                    }
                    const asset = path.resolve(publicRoot, '.' + decodeURIComponent(url.pathname));
                    if (asset.startsWith(publicRoot + path.sep) && fs.existsSync(asset) && fs.statSync(asset).isFile()) {
                        return route.fulfill({ path: asset });
                    }
                    return route.abort();
                });
                try {
                    for (const record of catalog) {
                        const server = record.kind === 'server';
                        const prefix = locale === 'fa' ? '' : ['en', 'tr'].includes(locale)
                            ? '/' + locale : '/__test-hardware-render/' + locale;
                        fixture = {
                            pathname: prefix + (server ? '/servers/' : '/parts/' + record.data.category + '/') + record.slug,
                            file: path.join(fixtures, (record.data.category === 'storage' ? 'storage-' : 'growth-') + record.slug + '-' + locale + '.html'),
                        };
                        const label = record.slug + '/' + locale + '/' + width;
                        await page.goto('http://localhost' + fixture.pathname, { waitUntil: 'domcontentloaded' });
                        await page.evaluate(() => document.fonts.ready);
                        assert.equal(await page.locator('html').getAttribute('lang'), locale, label);
                        assert.equal(await page.locator('html').getAttribute('dir'), ['fa', 'ar'].includes(locale) ? 'rtl' : 'ltr', label);
                        const content = page.locator(server ? '.sd-wrap' : '.sp-main');
                        assert.ok(await content.isVisible(), label + ' shared product layout');
                        const name = page.locator(server ? 'h1.sd-name' : 'h1.sp-detail-name');
                        assert.equal(await name.textContent(), record.data.name[locale], label + ' name');
                        assert.ok(await page.locator(server ? '.sd-specs' : '.sp-spec-table').isVisible(), label + ' specifications');
                        assert.ok(await page.locator(server ? '.sd-analysis' : '.sp-body').first().isVisible(), label + ' full content');
                        assert.ok(await content.evaluate(el => el.scrollWidth <= el.clientWidth + 2), label + ' content overflow');
                        assert.ok(await page.locator(server ? '.sd-ctas' : '.sp-buy').isVisible(), label + ' existing actions');
                    }
                } finally {
                    await page.close();
                }
            }
        }
    } finally {
        await browser.close();
    }
});
