"""Exercise the desk in headless Chrome with synthetic calls and no external network."""
from html import escape
from pathlib import Path
import re
import shutil
import subprocess
import tempfile

site = Path(__file__).resolve().parents[1] / 'website'
views = site / 'resources/views/reception'
page = (views / 'index.blade.php').read_text().replace("@include('reception.guide')", (views / 'guide.blade.php').read_text())
page = re.sub(r"{{ route\('reception\.(\w+)'.*?}}", lambda m: '/call/0' if m[1] == 'detail' else '/' + m[1], page)
page = re.sub(r'<link rel="icon".*?>', '', page)
page = re.sub(r'<datalist id="araz-examples">.*?</datalist>', '<datalist id="araz-examples"><option value="روی GPU ترمینال دارم؟" data-answer="پاسخ Jupyter"></option></datalist>', page, flags=re.S)
css = (site / 'public/assets/css/reception-desk.css').read_text()
page = re.sub(r'<link rel="stylesheet".*?>', lambda _: '<style>' + re.sub(r'@font-face\{[^}]+\}', '', css) + '</style>', page)
page = re.sub(r'{{.*?}}|@csrf|@if\(.*?\)\)|@endif', '', page)
fixture = """
const call = {id: 20, number: '00000', state: 'incoming', started_at: '2026-01-01T10:00:00Z'};
const customer = {name: 'کاربر نمونه', surname: 'نمونه', hosting: [{id: 1, domain: 'example.test'}], services: [], domains: []};
window.fetch = async (url) => {
    const data = {
        '/araz': {source:'araz', answer:'راهنمای سرویس نمونه'},
        '/poll': {ready: true, calls: [call]},
        '/index?part_query=P440ar': {total: 1, items: [{name:'Smart Array P440ar', category:'raid', slug:'p440ar'}]},
        '/call/20': {call, customer, match: 'exact'},
        '/call/20/hosting/1/dns': {status: 'mismatch', expected: ['ns1.example.test', 'ns2.example.test']},
        '/call/20/note': {note: {version: 1, updated_at: call.started_at}}
    }[url];
    if (!data) throw Error('Unexpected request');
    return {ok: true, status: 200, json: async () => data};
};
"""
checks = """
window.addEventListener('load', () => setTimeout(async () => {
    const id = key => document.getElementById(key);
    const assert = (test, msg) => {if (!test) throw Error(msg);};
    try {
        assert(id('hosting-results').textContent.includes('ns2.example.test'), 'assigned nameservers');
        assert(!id('account-fold').open && !id('faq-search').closest('details').open, 'collapsed sections');
        id('honorific').value = 'آقای';
        id('honorific').dispatchEvent(new Event('change'));
        assert(id('greeting').textContent.includes('آقای نمونه. چطور می‌تونیم کمکتون کنیم؟'), 'family-name greeting');
        id('faq-search').closest('details').querySelector('summary').click();
        id('faq-search').value = 'هاست';
        id('faq-search').dispatchEvent(new Event('input'));
        const matches = [...id('faq-list').children].filter(item => !item.hidden);
        assert(matches.length > 0 && matches.length < id('faq-list').children.length, 'relevant questions');
        matches[0].querySelector('summary').click();
        assert(matches[0].open && matches[0].querySelector('p').offsetHeight, 'answer disclosure');
        for (const [term, expected] of [['ترمینال','Jupyter'],['سی پی یو','پردازنده'],['هارد','SAS'],['یو پی اس','پشتیبانی']]) {
            id('faq-search').value = term;
            id('faq-search').dispatchEvent(new Event('input'));
            const row = [...id('faq-list').children].find(item => !item.hidden);
            assert(row && row.textContent.includes(expected), 'keyword ' + term);
            if (term !== 'ترمینال') assert(row.textContent.includes('۰۹۱۴۲۲۲۳۳۴۳'), 'parts contact');
        }
        id('faq-search').value = 'P440ar';
        id('faq-search').dispatchEvent(new Event('input'));
        id('parts-search').requestSubmit();
        await new Promise(resolve => setTimeout(resolve, 50));
        assert(id('parts-matches').querySelector('a').href === 'https://servernet.cloud/parts/raid/p440ar', 'live catalog detail');
        id('araz-question').value = 'روی GPU ترمینال دارم؟';
        id('araz-form').requestSubmit();
        assert(id('araz-result').textContent.includes('Jupyter'), 'instant phone answer');
        id('araz-question').value = 'سرویس نمونه چطور کار می‌کند؟';
        id('araz-form').requestSubmit();
        await new Promise(resolve => setTimeout(resolve, 50));
        assert(id('araz-result').textContent.includes('راهنمای سرویس نمونه'), 'free phone answer');
        id('summary').value = 'درخواست نمونه';
        id('summary').dispatchEvent(new Event('input'));
        id('note-form').requestSubmit();
        await new Promise(resolve => setTimeout(resolve, 50));
        assert(id('save-state').textContent.includes('ذخیره شد'), 'saved note');
        assert(document.documentElement.scrollWidth <= innerWidth, 'viewport overflow');
        parent.document.body.setAttribute('data-result', 'passed');
    } catch (e) { parent.document.body.setAttribute('data-result', e.message); }
}, 100));
"""
js = (site / 'public/assets/js/reception-desk.js').read_text()
page = re.sub(r'<script defer[^>]*></script>', lambda _: '<script>' + fixture + js + checks + '</script>', page)
chrome = shutil.which('google-chrome') or shutil.which('chromium')
if not chrome:
    raise SystemExit('Chrome is required')
with tempfile.TemporaryDirectory() as temp:
    root = Path(temp)
    for width in (375, 1200):
        outer = root / 'fixture.html'
        outer.write_text(f'<body><iframe style="border:0;width:{width}px;height:850px" srcdoc="{escape(page, quote=True)}"></iframe></body>')
        run = subprocess.run([chrome, '--headless', '--no-sandbox', '--disable-gpu', '--disable-background-networking',
                              '--disable-dev-shm-usage', '--hide-scrollbars', '--virtual-time-budget=2000',
                              '--user-data-dir=' + str(root / 'browser'), '--dump-dom', outer.as_uri()],
                             capture_output=True, text=True, timeout=30, check=True)
        status = re.search(r'<body data-result="([^"]+)">', run.stdout)
        if not status or status[1] != 'passed':
            raise SystemExit(f'Browser acceptance at {width}px: {status[1] if status else "incomplete"}')
        print(f'{width}px: FAQ, greeting, scoped nameservers, note and viewport passed')
