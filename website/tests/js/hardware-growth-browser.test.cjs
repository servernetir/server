const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const fixtures = process.env.DATACENTER_BROWSER_FIXTURES;
const publicRoot = path.resolve(__dirname, '../../public');
const legacyCpuModels = new Set([
    'xeon-e5-2640-v1', 'xeon-gold-5215m', 'xeon-e5-2670-v3', 'xeon-e5-2698-v4',
    'xeon-platinum-8444h', 'xeon-gold-5415', 'cpu-cpu-1650-v3', 'cpu-intel-xeon-bronze-3206r-processor',
    'disk-hpe-1-2tb-sas-10k-12g-sff', 'disk-2-5-3-5-72f15b76',
    'disk-storage-hp-d2700-disk-enclosure-aj941a', 'disk-hp-365gb-g2-pcie-iodrive-for-proliant-servers',
    'ram-64gb-2666', 'ram-hpe-32gb-dual-rank-ddr5-4800',
    'other-cooling-dl380-g10-fan-module', 'other-rail-hp-dl360-sff-usedg8-g9-g10',
    'nic-sfp-hp-ethernet-10gb-2-port-570flr-sfp-fio-adapter', 'raid-battery-hpe-96w-smart-storage-battery-g10',
    'psu-hpe-1400w-g10', 'chassis-g11-proliant-dl380',
]);
const legacyCpuCatalog = require('../../database/catalog/hardware-products-20261014.json')
    .filter(record => !record.existing_id && record.kind === 'part' && ['cpu', 'disk', 'ram', 'other', 'nic', 'raid', 'psu', 'chassis'].includes(record.data?.category) && legacyCpuModels.has(record.slug));
assert.equal(legacyCpuCatalog.length, legacyCpuModels.size);
const legacyServerModels = new Set(['hpe-proliant-ml110-gen10', 'hpe-proliant-dl380-gen11', 'hpe-proliant-bl460c-gen10']);
const legacyServers = require('../../database/catalog/hardware-products-20261014.json')
    .filter(record => !record.existing_id && record.kind === 'server' && legacyServerModels.has(record.slug));
assert.equal(legacyServers.length, legacyServerModels.size);
const fallbackServers = [
    'hpe-proliant-dl180-gen9', 'hpe-proliant-dl380p-gen8',
    'hpe-proliant-dl360p-gen8', 'hpe-proliant-ml350-gen9',
];
const catalog = [
    ...require('../../database/catalog/hardware-growth-20261123.json').map(record => ({ record, source: 'growth' })),
    ...require('../../database/catalog/datacenter-equipment-20261124.json').map(record => ({ record, source: 'datacenter' })),
    ...legacyCpuCatalog.map(record => ({ record, source: 'legacy-cpu' })),
    ...legacyServers.map(record => ({ record, source: 'legacy-server' })),
];

function fixturePages(locale) {
    const prefix = locale === 'fa' ? '' : ['en', 'tr'].includes(locale)
        ? '/' + locale : '/__test-hardware-render/' + locale;
    const pages = catalog.map(({ record, source }) => {
        const server = record.kind === 'server';
        return {
            pathname: prefix + (server ? '/servers/' : '/parts/' + record.data.category + '/') + record.slug,
            file: path.join(fixtures, source + '-' + record.slug + '-' + locale + '.html'),
            label: record.slug + '/' + locale,
            content: server ? '.sd-wrap' : '.sp-main',
            heading: server ? 'h1.sd-name' : 'h1.sp-detail-name',
            title: record.data.name[locale],
            visible: server ? ['.sd-specs', '.sd-analysis', '.sd-ctas'] : ['.sp-spec-table', '.sp-body', '.sp-buy'],
        };
    });
    // Enumerate the actual exported PHP fixtures rather than maintain another
    // list of category, generation and editorial slugs in the browser test.
    for (const [type, route, visible] of [
        ['category', '/parts/', ['.sp-side', '.sp-hero']],
        ['generation', '/servers/hp/', ['.sp-gen-sum', '.sp-pros']],
        ['topic', '/parts/catalog/', ['.sp-body', '.sp-hero']],
    ]) {
        const names = fs.readdirSync(fixtures).filter(name => name.startsWith(type + '-') && name.endsWith('-fa.html'))
            .map(name => name.slice(type.length + 1, -'-fa.html'.length));
        assert.ok(names.length, 'Missing ' + type + ' fixtures');
        for (const name of names) {
            pages.push({
                pathname: prefix + route + name,
                file: path.join(fixtures, type + '-' + name + '-' + locale + '.html'),
                label: type + '/' + name + '/' + locale,
                content: '.sp-main',
                heading: '.sp-hero h1',
                visible,
            });
        }
    }
    pages.push({
        pathname: prefix + '/parts/compare',
        query: '?parts=apc-ar3100,apc-ar3157',
        file: path.join(fixtures, 'compare-rack-' + locale + '.html'),
        label: 'compare/' + locale,
        content: '.sp-main',
        heading: '.sp-hero h1',
        visible: ['.sp-cmp-scroll', '.sp-cmp-table'],
    });
    pages.push({
        pathname: prefix + '/parts/compare',
        query: '?parts=xeon-platinum-8444h,xeon-gold-5415',
        file: path.join(fixtures, 'legacy-cpu-compare-' + locale + '.html'),
        label: 'legacy-cpu-compare/' + locale,
        content: '.sp-main',
        heading: '.sp-hero h1',
        visible: ['.sp-cmp-scroll', '.sp-cmp-table'],
    });
    for (const slug of fallbackServers) {
        pages.push({
            pathname: prefix + '/servers/' + slug,
            file: path.join(fixtures, 'fallback-server-' + slug + '-' + locale + '.html'),
            label: 'fallback-server/' + slug + '/' + locale,
            content: '.sd-wrap',
            heading: 'h1.sd-name',
            title: slug === 'hpe-proliant-dl180-gen9' ? 'HPE ProLiant DL180 Gen9'
                : slug === 'hpe-proliant-dl380p-gen8' ? 'HPE ProLiant DL380p Gen8'
                    : slug === 'hpe-proliant-dl360p-gen8' ? 'HPE ProLiant DL360p Gen8' : 'HPE ProLiant ML350 Gen9',
            visible: ['.sd-specs', '.sd-analysis', '.sd-ctas'],
        });
    }
    return pages;
}

// Each language has its own budget and result. Keep both widths isolated and
// exercise every fixture at each width, even on a slower CI host.
for (const locale of ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar']) {
    test('hardware detail and guide layout on mobile and desktop · ' + locale, { timeout: 120000 }, async () => {
        assert.ok(fixtures, 'Rendered Laravel fixtures are required');
        const browser = await chromium.launch();
        try {
            await Promise.all([375, 1366].map(async width => {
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
                    for (const target of fixturePages(locale)) {
                        fixture = target;
                        const label = fixture.label + '/' + width;
                        await page.goto('http://localhost' + fixture.pathname + (fixture.query ?? ''), { waitUntil: 'domcontentloaded' });
                        await page.evaluate(() => document.fonts.ready);
                        assert.equal(await page.locator('html').getAttribute('lang'), locale, label);
                        assert.equal(await page.locator('html').getAttribute('dir'), ['fa', 'ar'].includes(locale) ? 'rtl' : 'ltr', label);
                        const content = page.locator(fixture.content);
                        assert.ok(await content.isVisible(), label + ' shared product layout');
                        const name = page.locator(fixture.heading);
                        assert.ok(await name.isVisible(), label + ' heading');
                        if (fixture.title) assert.equal(await name.textContent(), fixture.title, label + ' name');
                        for (const selector of fixture.visible) {
                            assert.ok(await page.locator(selector).first().isVisible(), label + ' ' + selector);
                        }
                        if (fixture.content === '.sp-main' && fixture.title) {
                            const panel = await page.evaluate(() => {
                                const buy = document.querySelector('.pv .pv-info > .sp-buy');
                                const stats = document.querySelector('.pv-stats');
                                const plate = document.querySelector('.sn-part-plate > strong');
                                return {
                                    action: !!buy?.querySelector('a.pv-cta[href*="part="]'),
                                    offset: buy ? getComputedStyle(buy).top : null,
                                    between: !stats || (buy && buy.getBoundingClientRect().bottom <= stats.getBoundingClientRect().top + 2),
                                    ink: plate ? getComputedStyle(plate).color : null,
                                };
                            });
                            assert.ok(panel.action, label + ' contextual contact');
                            assert.ok(['auto', '0px'].includes(panel.offset), label + ' purchase panel offset');
                            assert.ok(panel.between, label + ' purchase panel clear of next row');
                            if (panel.ink) assert.equal(panel.ink, 'rgb(9, 44, 74)', label + ' identifier ink');
                        }
                        assert.ok(await content.evaluate(el => el.scrollWidth <= el.clientWidth + 2), label + ' content overflow');
                    }
                } finally {
                    await page.close();
                }
            }));
        } finally {
            await browser.close();
        }
    });
}
