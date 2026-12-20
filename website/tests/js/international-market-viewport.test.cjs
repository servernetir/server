const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {chromium} = require('playwright');

const origin = 'http://localhost';
const publicRoot = path.resolve(__dirname, '../../public');
const locales = ['ru', 'az'];
const pages = {
  home: '', vps: '/cloud', hourly: '/vps/hourly', n8n: '/cloud/n8n',
  gpu: '/gpu', ai: '/ai', crypto: '/crypto-hosting',
};
const sizes = [[320, 568], [390, 844], [1366, 768]];
const themes = ['dark', 'light'];

function geometry(page) {
  return page.evaluate(async () => {
    await document.fonts.ready;
    await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));

    const box = (el) => {
      const {left, right, top, bottom, width, height} = el.getBoundingClientRect();
      return {left, right, top, bottom, width, height};
    };
    const header = document.querySelector('.market-site-header');
    const hero = document.querySelector('.market-hero');
    const selectors = ['.market-site-header .logo', '.market-site-language-switcher a',
      '.market-site-nav a', '.market-site-primary .login-btn', '#market-content h1',
      '.market-cta', '.market-handoff', '.market-site-footer a'];
    return {
      viewport: document.documentElement.clientWidth,
      viewportInner: innerWidth,
      scrollWidth: Math.max(document.documentElement.scrollWidth, document.body.scrollWidth),
      elements: selectors.flatMap(selector => [...document.querySelectorAll(selector)]
        .map(el => ({selector, visible: getComputedStyle(el).visibility === 'visible', ...box(el)}))),
      header: box(header), hero: box(hero),
      headerPosition: getComputedStyle(header).position,
      heroColumns: getComputedStyle(hero).gridTemplateColumns.split(' ').length,
      fontSize: parseFloat(getComputedStyle(hero.querySelector('h1')).fontSize),
    };
  });
}

test('actual shared-shell RU/AZ Blade pages fit mobile and desktop', {timeout: 120000}, async (t) => {
  const fixtures = process.env.INTERNATIONAL_MARKET_BROWSER_FIXTURES;
  assert.ok(fixtures, 'export the Laravel browser fixtures first');
  const routes = new Map();
  for (const locale of locales) {
    for (const [name, suffix] of Object.entries(pages)) {
      const fixture = path.join(fixtures, `${locale}-${name}.html`);
      assert.ok(fs.statSync(fixture).size > 1000, `missing rendered fixture: ${locale}/${name}`);
      routes.set(`/${locale}${suffix}`, fixture);
    }
  }

  const browser = await chromium.launch();
  try {
    const context = await browser.newContext({
      viewport: {width: 390, height: 844},
      reducedMotion: 'reduce', serviceWorkers: 'block', acceptDownloads: false,
    });
    await context.routeWebSocket('**/*', connection => connection.close());
    await context.route('**/*', async (route) => {
      const request = route.request();
      const url = new URL(request.url());
      if (request.method() !== 'GET' || url.origin !== origin) return route.abort();
      if (request.isNavigationRequest()) {
        const fixture = routes.get(url.pathname);
        return fixture ? route.fulfill({path: fixture, contentType: 'text/html; charset=utf-8'}) : route.abort();
      }
      const asset = path.resolve(publicRoot, '.' + decodeURIComponent(url.pathname));
      if (asset.startsWith(publicRoot + path.sep) && fs.existsSync(asset) && fs.statSync(asset).isFile()) {
        return route.fulfill({path: asset});
      }
      return route.abort();
    });

    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    let viewportChecks = 0;
    let navigationChecks = 0;
    for (const locale of locales) {
      const counterpart = locales.find(other => other !== locale);
      for (const suffix of Object.values(pages)) {
        const label = `/${locale}${suffix}`;
        const response = await page.goto(`${origin}${label}`);
        assert.equal(response.status(), 200, label);
        assert.equal(await page.locator('html').getAttribute('lang'), locale, label);
        assert.equal(await page.locator('main#main h1').count(), 1, label);
        const sheets = await page.locator('head link[rel="stylesheet"]').evaluateAll(links =>
          links.map(link => ({path: new URL(link.href).pathname, loaded: link.sheet !== null})));
        assert.ok(sheets.some(sheet => sheet.loaded && sheet.path === '/assets/css/international-market-shared.css'),
          `${label}: the versioned market stylesheet renders`);
        assert.equal(await page.locator('.market-site-language-switcher a').count(), 5, label);
        assert.equal(await page.locator('.market-site-nav a').count(), Object.keys(pages).length, label);
        assert.equal(await page.locator('.market-site-footer a').count(), 5, label);
        assert.equal(await page.locator('.market-site-nav a[aria-current="page"]').getAttribute('href'), `${origin}${label}`);
        assert.equal(await page.locator('.market-cta').getAttribute('href'), `${origin}/en${suffix}`);
        assert.equal(await page.locator('.market-site-primary .login-btn').getAttribute('href'), `${origin}/en/login?panel_lang=${locale}`);
        assert.equal(await page.locator('form').count(), 0, label);

        for (const [width, height] of sizes) {
          await page.setViewportSize({width, height});
          for (const theme of themes) {
            const id = `${label} ${width}x${height} ${theme}`;
            await page.evaluate(theme => { document.documentElement.dataset.theme = theme; }, theme);
            const g = await geometry(page);
            assert.equal(g.viewportInner, width, id);
            assert.ok(g.scrollWidth <= g.viewport + 1, `${id}: document overflows by ${g.scrollWidth - g.viewport}px`);
            assert.equal(g.headerPosition, 'relative', `${id}: header stays in normal flow`);
            assert.ok(g.header.bottom <= g.hero.top + 1, `${id}: header overlaps hero`);
            assert.equal(g.heroColumns, width <= 860 ? 1 : 2, `${id}: responsive market stylesheet is applied`);
            assert.ok(g.fontSize >= 30, `${id}: heading stays readable`);
            for (const el of g.elements) {
              assert.ok(el.visible && el.width > 0 && el.height > 0 && el.left >= -1 && el.right <= g.viewport + 1,
                `${id}: ${el.selector} is hidden or clipped: ${JSON.stringify(el)}`);
            }
            viewportChecks++;
          }
        }

        await page.setViewportSize({width: 390, height: 844});
        // A trial action verifies the catalog button is not covered without
        // ever clicking it. Real navigation is limited to the paired fixture.
        await page.locator('.market-cta').click({trial: true, timeout: 3000});
        const switchLink = page.locator(`.market-site-language-switcher a[lang="${counterpart}"]`);
        const paired = `${origin}/${counterpart}${suffix}`;
        assert.equal(await switchLink.getAttribute('href'), paired, label);
        await switchLink.click({timeout: 3000});
        await page.waitForURL(paired, {timeout: 3000});
        assert.equal(await page.locator('html').getAttribute('lang'), counterpart, label);
        navigationChecks++;
      }
    }
    assert.equal(viewportChecks, routes.size * sizes.length * themes.length);
    assert.equal(navigationChecks, routes.size);
    assert.deepEqual(errors, []);
    t.diagnostic(`${routes.size} rendered pages, ${viewportChecks} viewport/theme checks, ${navigationChecks} reciprocal switch navigations`);
  } finally {
    await browser.close();
  }
});
