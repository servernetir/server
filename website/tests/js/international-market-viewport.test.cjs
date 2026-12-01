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
        assert.equal(await page.locator('.market-site-primary .login-btn').getAttribute('href'), '/en/login');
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

test('real domain views keep the same search and transfer flows in RU and AZ', {timeout: 60000}, async () => {
  const fixtures = process.env.INTERNATIONAL_MARKET_BROWSER_FIXTURES;
  assert.ok(fixtures, 'export the Laravel browser fixtures first');
  const browser = await chromium.launch();
  try {
    const context = await browser.newContext({reducedMotion: 'reduce', serviceWorkers: 'block'});
    const writes = [];
    await context.routeWebSocket('**/*', connection => connection.close());
    await context.route('**/*', async (route) => {
      const request = route.request();
      const url = new URL(request.url());
      if (url.origin !== origin) return route.abort();
      if (request.method() === 'POST') {
        writes.push({path: url.pathname, body: request.postDataJSON(), csrf: request.headers()['x-csrf-token']});
        if (url.pathname !== '/en/api/domains/search') return route.abort();
        return route.fulfill({json: {ok: true, lookup_ok: true, results: [
          {domain: 'brand.com', tld: 'com', state: 'taken', available: false},
        ], suggestion_names: []}});
      }
      if (request.method() !== 'GET') return route.abort();
      if (request.isNavigationRequest()) {
        const match = url.pathname.match(/^\/(ru|az)\/domains(\/transfer)?$/);
        if (!match) return route.abort();
        return route.fulfill({path: path.join(fixtures, match[1] + (match[2] ? '-domain-transfer.html' : '-domains.html')),
          contentType: 'text/html; charset=utf-8'});
      }
      const asset = path.resolve(publicRoot, '.' + decodeURIComponent(url.pathname));
      if (asset.startsWith(publicRoot + path.sep) && fs.existsSync(asset) && fs.statSync(asset).isFile()) return route.fulfill({path: asset});
      return route.abort();
    });
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    for (const locale of locales) {
      for (const [width, height] of sizes) {
        await page.setViewportSize({width, height});
        for (const suffix of ['/domains', '/domains/transfer']) {
          await page.goto(`${origin}/${locale}${suffix}`);
          assert.equal(await page.locator('html').getAttribute('lang'), locale);
          assert.equal(await page.locator('main#main h1').count(), 1);
          assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1), `${locale}${suffix} clips at ${width}`);
          if (suffix.endsWith('/transfer')) {
            const form = page.locator('.dt-form');
            assert.equal(await form.getAttribute('method'), 'GET');
            assert.equal(await form.getAttribute('action'), 'https://console.servernet.cloud/en/account/domains');
            await form.locator('input[name="transfer"]').fill('brand.com');
            assert.equal(await form.locator('input').evaluate(el => el.checkValidity()), true);
          }
        }
      }
    }
    assert.deepEqual(writes, [], 'reading domain pages does not run or order anything');
    await page.goto(origin + '/ru/domains');
    await page.locator('#dm-q').fill('brand.com');
    await page.locator('#dm-q').press('Enter');
    await page.locator('#dm-results .dsx-row[data-state="taken"]').waitFor({timeout: 5000});
    assert.deepEqual(writes[0]?.body, {q: 'brand', tlds: ['com']});
    assert.equal(writes[0]?.path, '/en/api/domains/search');
    assert.ok(writes[0]?.csrf);
    const switchLink = page.locator('.topbar [data-domain-lang-dest="az"]');
    assert.equal(await switchLink.getAttribute('href'), origin + '/az/domains?q=brand.com');
    await switchLink.click();
    await page.waitForURL(origin + '/az/domains?q=brand.com');
    await page.locator('#dm-results .dsx-row[data-state="taken"]').waitFor({timeout: 5000});
    assert.equal(await page.locator('#dm-q').inputValue(), 'brand.com');
    assert.ok(writes.every(request => request.path === '/en/api/domains/search' && request.csrf));
    assert.deepEqual(errors, []);
  } finally {
    await browser.close();
  }
});

test('the customer dashboard keeps its original layout and two-way language switch', {timeout: 60000}, async () => {
  const fixtures = process.env.INTERNATIONAL_MARKET_BROWSER_FIXTURES;
  assert.ok(fixtures, 'export the Laravel browser fixtures first');
  const browser = await chromium.launch();
  try {
    const context = await browser.newContext({reducedMotion: 'reduce', serviceWorkers: 'block'});
    await context.routeWebSocket('**/*', connection => connection.close());
    await context.route('**/*', async (route) => {
      const request = route.request();
      const url = new URL(request.url());
      if (url.origin !== origin || request.method() !== 'GET') return route.abort();
      if (request.isNavigationRequest()) {
        const display = url.searchParams.get('display');
        if (url.pathname !== '/en/account' || !locales.includes(display)) return route.abort();
        return route.fulfill({path: path.join(fixtures, display + '-customer-dashboard.html'), contentType: 'text/html; charset=utf-8'});
      }
      const asset = path.resolve(publicRoot, '.' + decodeURIComponent(url.pathname));
      if (asset.startsWith(publicRoot + path.sep) && fs.existsSync(asset) && fs.statSync(asset).isFile()) return route.fulfill({path: asset});
      return route.abort();
    });
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    for (const [width, height] of [[390,844],[1366,768]]) {
      await page.setViewportSize({width,height});
      for (const locale of locales) {
        const target = locales.find(code => code !== locale);
        await page.goto(`${origin}/en/account?display=${locale}`);
        const panel = page.locator('main .pnl-wrap');
        const languageSwitcher = page.locator('.topbar nav.lang-links');
        assert.equal(await panel.getAttribute('lang'), locale);
        assert.equal(await panel.locator('.pnl-stat').count(), 4);
        assert.equal(await languageSwitcher.locator('a').count(), 5);
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
        await panel.locator('#sess-date').waitFor({state: 'visible'});
        assert.notEqual(await panel.locator('#sess-date').textContent(), '—');
        assert.match(await panel.locator('form.pnl-signout').getAttribute('action'), /\/en\/logout$/);
        assert.equal(await panel.locator('form.pnl-signout').getAttribute('method'), 'POST');
        if (width < 1000) {
          await panel.locator('#pnl-menu').click();
          assert.equal(await panel.locator('#pnl-menu').getAttribute('aria-expanded'), 'true');
          await page.keyboard.press('Escape');
          assert.equal(await panel.locator('#pnl-menu').getAttribute('aria-expanded'), 'false');
        }
        await languageSwitcher.locator(`a[lang="${target}"]`).click();
        await page.waitForURL(`${origin}/en/account?display=${target}`);
        assert.equal(await panel.getAttribute('lang'), target);
      }
    }
    assert.deepEqual(errors, []);
  } finally {
    await browser.close();
  }
});

test('localized sign-in and registration use the existing browser forms', {timeout: 130000}, async () => {
  const fixtures = process.env.INTERNATIONAL_MARKET_BROWSER_FIXTURES;
  assert.ok(fixtures, 'export the Laravel browser fixtures first');
  const views = new Map([
    ['/en/login','login'], ['/en/login/code','login-code'], ['/en/login/2fa','login-2fa'],
    ['/en/register','register-start'], ['/en/register/verify','register-verify'], ['/en/register/finish','register-finish'],
  ]);
  const browser = await chromium.launch();
  try {
    const context = await browser.newContext({reducedMotion:'reduce',serviceWorkers:'block'});
    const attemptedWrites = [];
    await context.routeWebSocket('**/*', connection => connection.close());
    await context.route('**/*', async route => {
      const request = route.request(), url = new URL(request.url());
      if (request.method() !== 'GET') { attemptedWrites.push(url.pathname); return route.abort(); }
      if (url.origin !== origin) return route.abort();
      if (request.isNavigationRequest()) {
        const locale = url.searchParams.get('display'), view = views.get(url.pathname);
        if (!locales.includes(locale) || !view) return route.abort();
        return route.fulfill({path:path.join(fixtures,locale+'-'+view+'.html'),contentType:'text/html; charset=utf-8'});
      }
      const asset = path.resolve(publicRoot,'.'+decodeURIComponent(url.pathname));
      if (asset.startsWith(publicRoot+path.sep) && fs.existsSync(asset) && fs.statSync(asset).isFile()) return route.fulfill({path:asset});
      return route.abort();
    });
    const page = await context.newPage(), errors = [];
    page.on('pageerror', error => errors.push(error.message));
    for (const [width, height] of [[390,844],[1366,768]]) {
      await page.setViewportSize({width,height});
      for (const name of views.keys()) {
        for (const locale of locales) {
          const target = locales.find(code => code !== locale);
          const uri = origin+name+'?display='+locale;
          await page.goto(uri);
          const auth = page.locator('main .auth-wrap');
          assert.equal(await auth.getAttribute('lang'),locale);
          assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
          for (const form of await auth.locator('form').all()) {
            assert.equal(await form.getAttribute('method'),'POST');
            assert.equal(new URL(await form.getAttribute('action')).searchParams.get('display'), locale);
            assert.equal(await form.locator('input[name="_token"]').count(), 1);
          }
          if (name === '/en/login') {
            await auth.locator('#toggle').click();
            assert.equal(await auth.locator('#identifier').getAttribute('type'), 'email');
            assert.equal(await auth.locator('#identifier').getAttribute('autocomplete'), 'email');
            await auth.locator('#toggle').click();
            assert.equal(await auth.locator('#identifier').getAttribute('type'), 'tel');
            assert.equal(await auth.locator('#identifier').getAttribute('inputmode'), 'tel');
          } else if (name.endsWith('/code') || name.endsWith('/verify')) {
            assert.equal(await auth.locator('#otp input').count(), 6);
            assert.equal(await auth.locator('#d1').getAttribute('autocomplete'), 'one-time-code');
            await auth.locator('#d1').press('1');
            await auth.locator('#d2').press('2');
            assert.equal(await auth.locator('#code').inputValue(), '12');
          } else if (name.endsWith('/2fa')) {
            assert.equal(await auth.locator('#tfa-code').getAttribute('maxlength'), '24');
            await auth.locator('#tfa-code').fill('abcde-fghij');
            assert.equal(await auth.locator('#tfa-code').inputValue(), 'abcde-fghij');
          } else if (name === '/en/register') {
            assert.equal(await auth.locator('#phone').getAttribute('inputmode'), 'tel');
            assert.equal(await auth.locator('input[name="national_id"]').count(), 0);
            assert.equal(await auth.locator('#first_name').getAttribute('autocomplete'), 'given-name');
          } else {
            assert.equal(await auth.locator('input[name="terms"]').isChecked(), false);
            assert.equal(await auth.locator('label.auth-check a[hreflang="en"]').count(), 2);
            await auth.locator('#password').fill('Fixture-password-11');
            assert.ok((await auth.locator('#pw-bar').getAttribute('style')).includes('100%'));
          }
          await page.locator(`.topbar nav.lang-links a[lang="${target}"]`).click();
          await page.waitForURL(origin+name+'?display='+target);
          assert.equal(await auth.getAttribute('lang'),target);
        }
      }
    }
    assert.deepEqual(attemptedWrites,[]);
    assert.deepEqual(errors,[]);
  } finally {
    await browser.close();
  }
});
