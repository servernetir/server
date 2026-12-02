/* On-demand public-page QA. Read-only journeys; never submit forms or payments. */
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const {createRequire} = require('node:module');
const toolRoot = path.join(os.homedir(), '.local/share/servernet-araz-skills/approved-v1-20261202');
process.env.PLAYWRIGHT_BROWSERS_PATH = path.join(toolRoot, 'browsers');
const requireTools = createRequire(path.join(toolRoot, 'javascript/package.json'));
const {chromium, webkit} = requireTools('playwright');
const browserConfig = JSON.parse(fs.readFileSync(path.join(toolRoot, 'playwright.config.json'), 'utf8'));

function value(flag, fallback) {
  const index = process.argv.indexOf(flag);
  return index < 0 ? fallback : process.argv[index + 1];
}
const output = path.resolve(value('--output', path.join(os.homedir(), '.hermes/state/araz-site-qa', String(Date.now()))));
const base = value('--base', 'https://servernet.cloud');
const fixture = value('--fixture', null);
if (!fixture && !['https://servernet.cloud', 'https://www.servernet.cloud'].includes(base)) {
  throw new Error('Use an approved ServerNet public origin or an explicit local fixture');
}
fs.mkdirSync(output, {recursive: true, mode: 0o700});
if (fs.lstatSync(output).isSymbolicLink()) throw new Error('Unsafe output directory');
const locales = ['fa', 'en', 'tr', 'az', 'ar', 'fr', 'ru'];
const results = [];
function save(status, extra = {}) {
  const temporary = path.join(output, 'result.tmp');
  fs.writeFileSync(temporary, JSON.stringify({status, as_of: new Date().toISOString(), results, ...extra}, null, 2), {mode: 0o600});
  fs.renameSync(temporary, path.join(output, 'result.json'));
}
(async () => {
  for (const [family, engine] of [['chromium', chromium], ['webkit', webkit]]) {
    const options = family === 'chromium' ? browserConfig.browser.launchOptions
      : {headless: true, env: browserConfig.browser.launchOptions.env};
    const browser = await engine.launch(options);
    try {
      for (const locale of locales) {
        for (const width of [390, 1440]) {
          const context = await browser.newContext({viewport: {width, height: 900}, reducedMotion: 'reduce'});
          try {
            await context.route('**/*', route => ['GET', 'HEAD'].includes(route.request().method()) ? route.continue() : route.abort());
            const page = await context.newPage();
            const row = {browser: family, locale, width, findings: []};
            const errors = [];
            page.on('pageerror', error => errors.push(error.name));
            if (fixture) {
              let content = fs.readFileSync(path.resolve(fixture), 'utf8');
              content = content.replaceAll('{{locale}}', locale).replaceAll('{{direction}}', ['fa', 'ar'].includes(locale) ? 'rtl' : 'ltr');
              await page.setContent(content, {waitUntil: 'domcontentloaded'});
              row.http_status = null;
            } else {
              row.url = base + (locale === 'fa' ? '/' : '/' + locale);
              const response = await page.goto(row.url, {waitUntil: 'domcontentloaded', timeout: 25000});
              row.http_status = response?.status() ?? null;
              if (row.http_status !== 200) row.findings.push('http_status');
            }
            await page.evaluate(() => Promise.race([document.fonts.ready, new Promise(r => setTimeout(r, 4000))]));
            await page.waitForTimeout(500);
            Object.assign(row, await page.evaluate(() => {
              const heading = document.querySelector('h1');
              const bounds = heading?.getBoundingClientRect();
              return {actual_lang: document.documentElement.lang, actual_direction: getComputedStyle(document.documentElement).direction,
                viewport: innerWidth, document_width: document.documentElement.scrollWidth, heading: heading?.textContent?.trim().slice(0, 180) ?? '',
                heading_top: bounds?.top ?? null, title: document.title.slice(0, 150),
                broken_images: [...document.images].filter(i => i.complete && !i.naturalWidth && i.currentSrc).length};
            }));
            if (!row.actual_lang.toLowerCase().startsWith(locale)) row.findings.push('language_mismatch');
            if (row.actual_direction !== (['fa', 'ar'].includes(locale) ? 'rtl' : 'ltr')) row.findings.push('direction_mismatch');
            if (row.viewport !== width || row.document_width > width + 1) row.findings.push('horizontal_overflow');
            if (!row.heading) row.findings.push('missing_heading');
            if (row.broken_images) row.findings.push('broken_images');
            if (errors.length) row.findings.push('page_script_error');
            row.page_errors = errors;
            row.screenshot = `${family}-${locale}-${width}.png`;
            await page.screenshot({path: path.join(output, row.screenshot), fullPage: false});
            results.push(row); save('running');
          } finally {
            await context.close();
          }
        }
      }
    } finally {
      await browser.close();
    }
  }
  const findings = results.filter(r => r.findings.length).length;
  save(findings ? 'completed_with_findings' : 'passed', {case_count: results.length, cases_with_findings: findings,
    limitation: 'WebKit is not a native Safari acceptance test; screenshots still require visual review.'});
  console.log(JSON.stringify({status: findings ? 'completed_with_findings' : 'passed', case_count: results.length, cases_with_findings: findings}));
  process.exitCode = findings ? 1 : 0;
})().catch(error => {
  save('failed', {error_type: error.name});
  console.error(error.name + ': ' + error.message.slice(0, 600));
  process.exitCode = 2;
});
