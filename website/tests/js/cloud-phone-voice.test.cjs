const {test, after} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const os = require('node:os');
const {execFileSync} = require('node:child_process');
const {JSDOM} = require('jsdom');
const root = path.resolve(__dirname, '../..');
const supplied = process.env.CLOUD_PHONE_VOICE_FIXTURES;
const fixtures = supplied || fs.mkdtempSync(path.join(os.tmpdir(), 'servernet-voice-page-'));
const apkPath = '/downloads/servernet-voice/ServerNet-Voice-0.1.0-preview.apk';
const establishedLocales = ['fa', 'en', 'tr'];
const newCopy = {
    ru: { title: /Облачная телефония/, firstQuestion: /облачная телефония/ },
    az: { title: /Bulud telefonu/i, firstQuestion: /Bulud telefon sistemi/ },
    fr: { title: /Téléphonie cloud/i, firstQuestion: /standard cloud/ },
    ar: { title: /الهاتف السحابي/, heading: /هاتف ServerNet السحابي/, firstQuestion: /الهاتف السحابي/ },
};
if (!supplied) for (const locale of [...establishedLocales, ...Object.keys(newCopy)]) {
    execFileSync(process.env.PHP_BINARY || 'php', [path.join(root, 'tests/Fixtures/CloudPhoneVoicePreview.php'), locale, fixtures]);
}
after(() => { if (!supplied) fs.rmSync(fixtures, {recursive: true, force: true}); });
function page(locale, slug = 'cloud-phone') {
    return new JSDOM(fs.readFileSync(path.join(fixtures, `${slug}-${locale}.html`), 'utf8'), {url: `https://servernet.cloud/${locale === 'fa' ? '' : `${locale}/`}solutions/${slug}`});
}
for (const locale of establishedLocales) {
    test(`${locale}: actual page has localized metadata, one H1, and working section anchors`, () => {
        const dom = page(locale), doc = dom.window.document;
        try {
            assert.equal(doc.documentElement.lang, locale);
            assert.equal(doc.documentElement.dir, locale === 'fa' ? 'rtl' : 'ltr');
            assert.equal(doc.querySelectorAll('h1').length, 1);
            assert.ok(doc.title.length > 20);
            assert.ok(doc.querySelector('meta[name="description"]').content.length > 80);
            assert.ok(doc.querySelector('h1').textContent.trim().length > 15);
            assert.doesNotMatch(doc.body.textContent, /ui\.[a-z_]+|\{\{|@(?:include|php|section)/);
            for (const anchor of doc.querySelectorAll('a[href^="#"]')) assert.ok(doc.querySelector(anchor.getAttribute('href')), `Unresolved anchor ${anchor.getAttribute('href')}`);
            assert.ok(doc.getElementById('features'));
            assert.ok(doc.getElementById('voice-app'));
            assert.equal(doc.querySelectorAll('#voice-app').length, 1);
        } finally { dom.window.close(); }
    });
    test(`${locale}: preview download, license and connection requirements are visible and accurate`, () => {
        const dom = page(locale), doc = dom.window.document;
        try {
            const section = doc.getElementById('voice-app'), download = section.querySelector('.sn-voice-download');
            assert.equal(new URL(download.href).pathname, apkPath);
            assert.equal(download.getAttribute('download'), 'ServerNet-Voice-0.1.0-preview.apk');
            assert.ok(download.textContent.trim().length > 8);
            assert.equal(download.getAttribute('aria-disabled'), null);
            assert.match(section.textContent, /0\.1\.0-preview/);
            assert.match(section.textContent, locale === 'fa' ? /نسخهٔ آزمایشی/ : locale === 'tr' ? /Önizleme sürümü/ : /Preview release/);
            assert.match(section.textContent, /SIP/);
            assert.match(section.textContent, locale === 'fa' ? /اتصال فعال/ : locale === 'tr' ? /bağlı kalmasına/ : /active app connection/);
            const source = section.querySelector('a[href*="github.com/servernetir/server/tree/"]');
            assert.ok(source);
            assert.equal(source.getAttribute('href'), 'https://github.com/servernetir/server/tree/5de56f11361690b313cc5ac10aa9f2e16f8224b9/mobile/voice-android');
            assert.match(source.textContent, /GPL/);
            assert.doesNotMatch(doc.body.textContent, /داخلی نامحدود|unlimited extensions|Sınırsız dahili|تماس‌های داخلی رایگان/i);
        } finally { dom.window.close(); }
    });
    test(`${locale}: real screenshot mockups reserve image space and disclose demonstration data`, () => {
        const dom = page(locale), doc = dom.window.document;
        try {
            const section = doc.getElementById('voice-app'), images = [...section.querySelectorAll('img')];
            assert.equal(images.length, 2);
            for (const img of images) {
                const declaredWidth = Number(img.getAttribute('width'));
                const declaredHeight = Number(img.getAttribute('height'));
                assert.ok(Number.isInteger(declaredWidth) && declaredWidth > 0, 'Screenshot must declare a positive pixel width');
                assert.ok(Number.isInteger(declaredHeight) && declaredHeight > 0, 'Screenshot must declare a positive pixel height');
                assert.equal(img.getAttribute('loading'), 'lazy');
                assert.ok(img.alt.length > 30);
                const file = path.join(root, 'public', new URL(img.src).pathname);
                const bytes = fs.readFileSync(file);
                assert.equal(bytes.subarray(1, 4).toString(), 'PNG');
                assert.equal(declaredWidth, bytes.readUInt32BE(16), 'Declared width must match the actual PNG IHDR');
                assert.equal(declaredHeight, bytes.readUInt32BE(20), 'Declared height must match the actual PNG IHDR');
            }
            const main = section.querySelector('.sn-voice-device-main img');
            assert.ok(main.src.endsWith(locale === 'fa' ? 'voice-dialer-fa.png' : locale === 'tr' ? 'voice-accounts-tr.png' : 'voice-dialer-en.png'));
            assert.match(section.querySelector('figcaption').textContent, locale === 'fa' ? /آزمایشی/ : locale === 'tr' ? /tanıtım amaçlı/ : /demonstration/);
        } finally { dom.window.close(); }
    });
    test(`${locale}: visible FAQs and SoftwareApplication structured data agree`, () => {
        const dom = page(locale), doc = dom.window.document;
        try {
            const schemas = [...doc.querySelectorAll('script[type="application/ld+json"]')].map(script => JSON.parse(script.textContent));
            const faq = schemas.find(schema => schema['@type'] === 'FAQPage');
            const software = schemas.find(schema => schema['@type'] === 'SoftwareApplication');
            assert.ok(faq); assert.ok(software);
            for (const schema of schemas) assert.equal(schema['@context'], 'https://schema.org');
            const visible = [...doc.querySelectorAll('details.lk-faq-item')];
            assert.ok(visible.length >= 5);
            assert.equal(faq.mainEntity.length, visible.length);
            faq.mainEntity.forEach((entry, i) => {
                assert.equal(entry.name, visible[i].querySelector('summary').textContent.trim());
                assert.equal(entry.acceptedAnswer.text, visible[i].querySelector('p').textContent.trim());
            });
            assert.equal(software.name, 'ServerNet Voice');
            assert.equal(software.softwareVersion, '0.1.0-preview');
            assert.equal(new URL(software.downloadUrl).pathname, apkPath);
            assert.deepEqual(software.inLanguage, ['fa', 'en', 'tr']);
            assert.equal(software.aggregateRating, undefined);
            assert.equal(software.offers, undefined);
            assert.match(doc.querySelector('main').textContent, /SIP Trunk/);
            assert.match(doc.querySelector('main').textContent, /IVR/);
        } finally { dom.window.close(); }
    });
    test(`${locale}: another actual solution does not inherit app assets or app schema`, () => {
        const dom = page(locale, 'managed'), doc = dom.window.document;
        try {
            assert.equal(doc.querySelectorAll('h1').length, 1);
            assert.ok(doc.querySelector('h1').textContent.trim().length > 5);
            assert.equal(doc.getElementById('voice-app'), null);
            assert.equal(doc.querySelector('a[href$=".apk"]'), null);
            assert.equal(doc.querySelector('link[href*="cloud-phone-voice.css"]'), null);
            assert.ok(![...doc.querySelectorAll('script[type="application/ld+json"]')].some(s => JSON.parse(s.textContent)['@type'] === 'SoftwareApplication'));
        } finally { dom.window.close(); }
    });
}
for (const [locale, { title, heading = title, firstQuestion }] of Object.entries(newCopy)) {
    test(locale + ': the actual product template reads native product and FAQ copy without enabling a real route', () => {
        const dom = page(locale), doc = dom.window.document;
        try {
            assert.equal(doc.documentElement.lang, locale);
            assert.equal(doc.documentElement.dir, locale === 'ar' ? 'rtl' : 'ltr');
            assert.equal(doc.querySelectorAll('h1').length, 1);
            assert.match(doc.title, title);
            assert.match(doc.querySelector('h1').textContent, heading);
            assert.notEqual(doc.querySelector('meta[name="description"]').content, '');
            assert.ok(doc.querySelector('a[href="#voice-app"]'));
            assert.ok(doc.getElementById('voice-app'));

            const faqs = [...doc.querySelectorAll('details.lk-faq-item')];
            const schemas = [...doc.querySelectorAll('script[type="application/ld+json"]')].map(x => JSON.parse(x.textContent));
            const faqSchema = schemas.find(x => x['@type'] === 'FAQPage');
            assert.equal(faqs.length, 8);
            assert.match(faqs[0].querySelector('summary').textContent, firstQuestion);
            assert.equal(faqSchema.mainEntity.length, faqs.length);
            faqs.forEach((item, i) => {
                assert.equal(faqSchema.mainEntity[i].name, item.querySelector('summary').textContent.trim());
                assert.equal(faqSchema.mainEntity[i].acceptedAnswer.text, item.querySelector('p').textContent.trim());
            });
            const software = schemas.find(x => x['@type'] === 'SoftwareApplication');
            assert.equal(new URL(software.downloadUrl).pathname, apkPath);
            assert.deepEqual(software.inLanguage, establishedLocales);
        } finally { dom.window.close(); }
    });
}
const bpmnCopy = {
    ru: [/BPMN и ERP для бизнеса/, /Спроектируйте процессы/],
    az: [/Müəssisələr üçün BPMN və ERP/, /Proseslərinizi layihələndirin/],
    fr: [/BPMN et ERP d’entreprise/, /Concevez vos processus/],
    ar: [/BPMN وERP للمؤسسات/, /صمّم عملياتك/],
};
for (const [locale, [title, heading]] of Object.entries(bpmnCopy)) {
    test(locale + ': BPMN and ERP use the native product copy and keep the designer destination', () => {
        const dom = page(locale, 'bpmn-erp'), doc = dom.window.document;
        try {
            assert.equal(doc.documentElement.lang, locale);
            assert.equal(doc.documentElement.dir, locale === 'ar' ? 'rtl' : 'ltr');
            assert.equal(doc.querySelectorAll('h1').length, 1);
            assert.match(doc.title, title);
            assert.match(doc.querySelector('h1').textContent, heading);
            const designer = [...doc.querySelectorAll('a[href="https://bpmn.servernet.cloud"]')];
            assert(designer.length >= 2, 'Original designer link is preserved at both calls to action');
            assert(designer.every(link => link.textContent.trim().includes('BPMN')));
            assert.equal(doc.getElementById('voice-app'), null);
            assert.equal(doc.querySelector('a[href$=".apk"]'), null);
            const faqs = [...doc.querySelectorAll('details.lk-faq-item')];
            const schemas = [...doc.querySelectorAll('script[type="application/ld+json"]')].map(x => JSON.parse(x.textContent));
            const faq = schemas.find(x => x['@type'] === 'FAQPage');
            assert.equal(faqs.length, 3);
            assert.equal(faq.mainEntity.length, faqs.length);
            assert.deepEqual(faq.mainEntity.map(x => x.name), faqs.map(x => x.querySelector('summary').textContent.trim()));
            assert.deepEqual(faq.mainEntity.map(x => x.acceptedAnswer.text), faqs.map(x => x.querySelector('p').textContent.trim()));
        } finally { dom.window.close(); }
    });
}
test('localized solution configs preserve the source shape, destinations and product facts', async () => {
    const { parseDictionary, flatten, lockedValue, validateValue } = await import('../../scripts/localization-gateway.mjs');
    const solutions = parseDictionary(fs.readFileSync(path.join(root, 'config/solutions.php'), 'utf8'));
    for (const slug of ['cloud-phone', 'bpmn-erp']) {
        const solution = solutions.get(slug), en = flatten(solution.get('en'));
        for (const locale of Object.keys(newCopy)) {
            const copy = flatten(solution.get(locale));
            assert.deepEqual([...copy.keys()], [...en.keys()], slug + '/' + locale);
            for (const [key, value] of en) {
                const context = slug + '/' + locale + '/' + key;
                if (/\.(?:icon|href|platform)$/.test(key) || lockedValue(key, value)) {
                    assert.equal(copy.get(key), value, context);
                } else {
                    assert.equal(validateValue(key, value, copy.get(key), locale), null, context);
                }
            }
        }
    }
});
test('app effects are scoped, responsive and respect reduced motion without a script dependency', () => {
    const css = fs.readFileSync(path.join(root, 'public/assets/css/cloud-phone-voice.css'), 'utf8');
    assert.match(css, /prefers-reduced-motion/);
    assert.match(css, /@media[^{}]*max-width/);
    assert.match(css, /\.sn-voice/);
    assert.doesNotMatch(css, /@import|url\(https?:/);
    const dom = page('en');
    try {
        assert.equal(dom.window.document.querySelectorAll('#voice-app script:not([type="application/ld+json"])').length, 0);
        assert.ok(dom.window.document.querySelector('head link[href*="cloud-phone-voice.css"]'));
    } finally { dom.window.close(); }
});
