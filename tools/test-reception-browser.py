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
page = re.sub(r'<datalist id="araz-examples">.*?</datalist>', '''<datalist id="araz-examples">
    <option value="روی GPU ترمینال دارم؟" data-answer="پاسخ Jupyter"></option>
    <option value="فاکتور رسمی می‌دید؟" data-answer="پاسخ رسمی شرکت"></option>
</datalist>''', page, flags=re.S)
css = (site / 'public/assets/css/reception-desk.css').read_text()
page = re.sub(r'<link rel="stylesheet".*?>', lambda _: '<style>' + re.sub(r'@font-face\{[^}]+\}', '', css) + '</style>', page)
page = re.sub(r'{{.*?}}|@csrf|@if\(.*?\)\)|@endif', '', page)
fixture = """
const call = {id: 20, number: '00000', state: 'incoming', ringing:true, started_at: '2026-01-01T10:00:00Z'};
const customer = {name: 'کاربر نمونه', surname: 'نمونه', hosting: [{id: 1, domain: 'example.test'}], services: [{name:'هاست تمرینی',status:'active'}], domains: [], balance_irt:14000, available_irt:12000,
    tickets:{total:2,page:1,has_more:true,items:[{subject:'نمونه تیکت <b>ساده</b>',created_at:call.started_at}]}};
const unknown = {...call,id:21,number:'00001',state:'ended',ringing:false,ended_at:call.started_at,recording_status:'available'};
const missed = {...unknown,id:22,state:'missed',recording_status:'unavailable'};
const second = {...call,id:23,number:'00002'};
let recent = [call, unknown, missed];
let firstDetail = {call, customer, match:'exact'};
let secondDelay = 0;
const saved = new Map();
let savedUnknown;
let mediaUrl, reportQuery;
const mediaState = new WeakMap();
Object.defineProperty(HTMLMediaElement.prototype,'paused',{get(){return !mediaState.get(this);}});
HTMLMediaElement.prototype.pause=function(){mediaState.set(this,false); this.dispatchEvent(new Event('pause'));};
HTMLMediaElement.prototype.play = function() { mediaUrl = this.getAttribute('src'); mediaState.set(this,true); this.dispatchEvent(new Event('play')); return Promise.resolve(); };
window.fetch = async (url, options = {}) => {
    if (url === '/summaries') reportQuery = JSON.parse(options.body);
    if (url === '/call/21/note') savedUnknown = JSON.parse(options.body);
    if (url === '/call/23' && secondDelay) await new Promise(resolve => setTimeout(resolve, secondDelay));
    if (url.endsWith('/note')) saved.set(url, JSON.parse(options.body));
    const data = {
        '/summaries': {page:1,total:1,has_more:false,items:[{...call,name:customer.name,matched:true,summary:'نمونه <script-tag> راهنمایی'}]},
        '/call/20/tickets?page=2':{tickets:{total:2,page:2,has_more:false,items:[{subject:'قدیمی',created_at:call.started_at}]}},
        '/araz': {source:'araz', answer:'راهنمای سرویس نمونه'},
        '/poll': {ready: true, calls: recent},
        '/history?page=1': {page:1,has_more:false,calls:[unknown, missed]},
        '/index?part_query=P440ar': {total: 1, items: [{name:'Smart Array P440ar', category:'raid', slug:'p440ar'}]},
        '/call/21/recording?check=1': {available:true},
        '/call/21': {call:unknown, customer:null, match:'none'},
        '/call/21/note': {note:{version:1,updated_at:call.started_at}},
        '/call/20': firstDetail,
        '/call/23': {call:second, customer:null, match:'none'},
        '/call/23/note': {note:{version:1,updated_at:call.started_at}},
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
        assert(!id('ring-banner') && !id('ring-show') && id('notice').hidden, 'no call banner');
        assert(id('state').textContent === 'تماس در جریان' && id('call-switcher').hidden, 'one inline status');
        assert(id('match-status').hidden && !id('match-status').textContent, 'omit exact match message');
        const name = id('caller-name');
        assert(name.value === customer.name && name.readOnly && !name.disabled, 'lock exact customer name');
        assert(!id('summary').readOnly && !id('summary').disabled && !id('save-state').textContent, 'autofill leaves summary editable and clean');
        assert(!id('note-form').textContent.includes('رمز و اطلاعات بانکی'), 'compact note form');
        assert(id('greeting').textContent === 'سلام وقتتون بخیر آقا/خانم نمونه، در خدمتتون هستیم.', 'suggested greeting');
        assert(document.title.includes('تماس ورودی'), 'tab title alarm');
        assert(id('calls').querySelectorAll('.recording-play').length === 1 && id('calls').textContent.includes('بدون فایل ضبط'), 'play only confirmed recordings');
        id('calls').querySelector('.recording-play').click();
        await new Promise(resolve => setTimeout(resolve, 50));
        assert(mediaUrl === '/call/21/recording', 'play the scoped call');
        const player = id('recording-audio');
        const control = id('calls').querySelector('.recording-play');
        assert(control.closest('.history-entry') === player.closest('.history-entry') && control.dataset.icon==='pause', 'inline pause');
        assert(id('calls').querySelector('.call-item .no-audio')?.textContent==='بدون فایل ضبط','missing audio within call');
        control.click();
        assert(player.paused && control.dataset.icon==='play', 'pause restores play');
        control.click();
        assert(!player.paused && control.dataset.icon==='pause','resume after pause');
        assert(id('live-tickets').textContent.includes('نمونه تیکت') && !id('live-tickets').querySelector('b'), 'ticket title as text');
        id('recent').click();
        await new Promise(resolve => setTimeout(resolve, 50));
        assert(player === id('recording-audio') && player.getAttribute('src') === mediaUrl, 'keep playback on poll');
        assert(id('hosting-results').textContent.includes('ns2.example.test'), 'assigned nameservers');
        const wide = innerWidth >= 900;
        const guide = id('faq-search').closest('details');
        assert(!id('account-fold').open && guide.open === wide, 'initial disclosures');
        assert(!document.querySelector('a[href="/admin"]'), 'independent phone desk');
        assert(Math.abs(id('desk').getBoundingClientRect().width - innerWidth) < 2, 'full workspace width');
        if (wide) assert(id('araz-form').getBoundingClientRect().bottom <= innerHeight + 1, 'visible bottom assistant');
        id('honorific').value = 'آقای';
        id('honorific').dispatchEvent(new Event('change'));
        assert(id('greeting').textContent === 'سلام وقتتون بخیر آقای نمونه، در خدمتتون هستیم.', 'family-name greeting');
        id('honorific').value = 'خانم';
        id('honorific').dispatchEvent(new Event('change'));
        assert(id('greeting').textContent.includes('خانم نمونه، در خدمتتون هستیم.'), 'selected honorific');
        if (!guide.open) guide.querySelector('summary').click();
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
        for (const [term, expected] of [['شرکت حقوقی','حقوقی'],['سامانه مودیان','مؤدیان'],['نظام صنفی','مجوز'],['کد اقتصادی','ثبتی']]) {
            id('faq-search').value = term;
            id('faq-search').dispatchEvent(new Event('input'));
            const row = [...id('faq-list').children].find(item => !item.hidden);
            assert(row && row.querySelector('summary').textContent.includes(expected), 'company search ' + term);
        }
        id('faq-search').value = 'P440ar';
        id('faq-search').dispatchEvent(new Event('input'));
        id('parts-search').requestSubmit();
        await new Promise(resolve => setTimeout(resolve, 50));
        assert(id('parts-matches').querySelector('a').href === 'https://servernet.cloud/parts/raid/p440ar', 'live catalog detail');
        id('araz-question').value = 'روی GPU ترمینال دارم؟';
        id('araz-form').requestSubmit();
        assert(id('araz-result').textContent.includes('Jupyter'), 'instant phone answer');
        id('araz-question').value = 'فاکتور رسمی میدید؟';
        id('araz-form').requestSubmit();
        assert(id('araz-result').textContent.includes('پاسخ رسمی شرکت'), 'instant company answer');
        id('araz-question').value = 'سرویس نمونه چطور کار می‌کند؟';
        id('araz-form').requestSubmit();
        await new Promise(resolve => setTimeout(resolve, 50));
        assert(id('araz-result').textContent.includes('راهنمای سرویس نمونه'), 'free phone answer');
        const tick = (ms = 40) => new Promise(resolve => setTimeout(resolve, ms));
        const choose = callId => id('call-switcher').querySelector('[data-id="' + callId + '"]').click();
        const edit = (field, value) => {
            id(field).value = value;
            id(field).dispatchEvent(new Event('input'));
        };
        recent = [second, call, unknown, missed];
        id('recent').click();
        await tick();
        assert(id('number').textContent === call.number && id('notice').hidden, 'second call does not steal focus');
        assert(!id('call-switcher').hidden && id('call-switcher').children.length === 2, 'two live cases');
        assert(document.documentElement.scrollWidth <= innerWidth, 'concurrent calls fit');
        edit('summary','درخواست اول');
        choose(second.id);
        await tick();
        assert(id('number').textContent === second.number && id('summary').value === '' && name.value === '' && !name.readOnly && !name.disabled, 'clean editable second case');
        assert(id('greeting').textContent === 'سلام سرورنت بفرمایید' && id('customer-data').hidden, 'second caller privacy');
        edit('caller-name','نام دوم');
        edit('summary','درخواست دوم');
        second.number = call.number;
        id('recent').click();
        await tick();
        const options = [...id('call-switcher').children];
        assert(options[0].textContent !== options[1].textContent, 'same number and start still distinguishable');
        choose(call.id);
        await tick();
        assert(name.value === customer.name && name.readOnly && id('summary').value === 'درخواست اول', 'first draft restored with locked name');
        assert(id('honorific').value === 'خانم' && id('greeting').textContent.includes('خانم نمونه'), 'first title restored');
        secondDelay = 70;
        choose(second.id);
        choose(call.id);
        await tick(100);
        assert(name.readOnly && name.value === customer.name && id('summary').value === 'درخواست اول' && !id('customer-data').hidden, 'late response cannot replace current case');
        secondDelay = 0;
        firstDetail = {call, match:'many', customer:null};
        choose(second.id);
        await tick();
        choose(call.id);
        await tick();
        assert(!name.readOnly && !name.value && id('summary').value === 'درخواست اول', 'an ambiguous match cannot inherit a profile name from a draft');
        firstDetail = {call, match:'exact', customer:{...customer, name:null, surname:null}};
        choose(second.id);
        await tick();
        choose(call.id);
        await tick();
        assert(!name.readOnly && !name.value && !name.disabled, 'a missing profile name permits manual entry');
        firstDetail = {call, match:'exact', customer};
        choose(second.id);
        await tick();
        assert(!name.readOnly && name.value === 'نام دوم' && id('summary').value === 'درخواست دوم', 'second draft restored');
        second.state = 'ended'; second.ringing = false; second.ended_at = call.started_at;
        id('recent').click();
        await tick();
        assert(id('state').textContent === 'پایان‌یافته' && id('summary').value === 'درخواست دوم', 'ending preserves correct note');
        id('note-form').requestSubmit();
        await tick();
        assert(saved.get('/call/23/note')?.summary === 'درخواست دوم', 'second note submitted to second call');
        id('older').click();
        await tick();
        choose(call.id);
        await tick();
        assert(id('state').textContent === 'تماس در جریان' && id('summary').value === 'درخواست اول', 'live case reachable while browsing history');
        id('note-form').requestSubmit();
        await new Promise(resolve => setTimeout(resolve, 50));
        assert(saved.get('/call/20/note')?.summary === 'درخواست اول', 'first note submitted to first call');
        assert(saved.get('/call/20/note').caller_name === '' && name.value === customer.name && name.readOnly && !name.disabled, 'save keeps the name locked without copying profile data to the note');
        assert(id('save-state').textContent.includes('ذخیره شد'), 'saved note');
        firstDetail = {call, match:'exact', customer, note:{caller_name:'نام اعلامی',summary:'شرح قبلی',version:1,updated_at:call.started_at}};
        id('reload').click();
        await tick();
        assert(name.readOnly && name.value === customer.name && id('summary').value === 'شرح قبلی', 'current profile takes precedence over an earlier reported name');
        edit('summary', 'شرح تازه');
        id('note-form').requestSubmit();
        await tick();
        assert(saved.get('/call/20/note').caller_name === 'نام اعلامی', 'editing a summary preserves an earlier reported name');
        id('calls').closest('details').open = true;
        id('calls').querySelector('.call-item').click();
        await new Promise(resolve => setTimeout(resolve, 50));
        assert(id('customer-data').hidden && id('customer-name').textContent.includes('ناشناس'), 'unknown caller');
        assert(!name.readOnly && !name.disabled && !name.value, 'history switches back to manual entry');
        assert(id('greeting').textContent === 'سلام سرورنت بفرمایید', 'unknown caller greeting');
        assert(id('match-status').hidden && !id('match-status').textContent, 'omit redundant unknown match status');
        id('caller-name').value = 'نام خانوادگی آزمایشی';
        id('caller-name').dispatchEvent(new Event('input'));
        id('summary').value = 'درخواست و راهنمایی آزمایشی';
        id('summary').dispatchEvent(new Event('input'));
        id('note-form').requestSubmit();
        await new Promise(resolve => setTimeout(resolve, 50));
        assert(savedUnknown?.caller_name === id('caller-name').value && savedUnknown?.summary === id('summary').value, 'unknown contact note');
        assert(document.documentElement.scrollWidth <= innerWidth, 'viewport overflow');
        assert(!id('live-tickets').childElementCount,'unknown caller has no tickets');
        recent = [{...call, state:'ended', ringing:false, ended_at: new Date(Date.now()-61000).toISOString()},unknown,missed];
        id('recent').click();
        await tick();
        assert(id('empty').hidden && id('number').textContent===unknown.number,'manual history review survives polls');
        firstDetail = {call:recent[0], match:'exact', customer, note:{caller_name:'ثبت دستی',summary:'شرح قبلی',version:1,updated_at:call.started_at}};
        id('report-open').click();
        await tick();
        assert(id('summaries').open && id('report-body').querySelectorAll('tr').length===1 && id('report-body').textContent.includes('راهنمایی'),'summary list');
        assert(id('summaries').scrollWidth<=id('summaries').clientWidth+1,'summary dialog fits');
        assert(id('report-from').options.length===32 && id('report-to').options[1].value.includes('/'), 'Persian date options');
        const form=id('report-filters');
        form.elements.namedItem('name').value='نمونه';
        form.elements.namedItem('summary').value='راهنمایی';
        form.elements.namedItem('number').value='۰۹';
        id('report-week').click();
        await tick();
        assert(reportQuery.from && reportQuery.to && reportQuery.number==='۰۹' && reportQuery.summary==='راهنمایی' && reportQuery.name==='نمونه','combined filters');
        id('report-body').querySelector('button').click();
        await tick();
        assert(id('report-case').open && !id('case-profile').hidden && id('case-balance').textContent.includes('تومان') && id('case-services').textContent.includes('تمرینی'),'report profile');
        assert(id('case-tickets').textContent.includes('نمونه تیکت'),'profile tickets');
        id('case-tickets').querySelector('button:last-child').click();
        await tick();
        assert(id('case-tickets').textContent.includes('قدیمی'),'more tickets');
        id('case-close').click();
        id('report-body').querySelector('button:last-child').click();
        await tick();
        assert(id('case-name').readOnly && id('case-summary').value==='شرح قبلی','edit restores previous summary');
        edit('case-summary','اصلاح خلاصه');
        id('case-form').requestSubmit();
        await tick();
        assert(!id('report-case').open && saved.get('/call/20/note')?.summary==='اصلاح خلاصه' && saved.get('/call/20/note')?.version===1 && saved.get('/call/20/note')?.caller_name==='ثبت دستی','scoped edit and version');
        id('report-back').click();
        await tick();
        assert(!id('summaries').open,'return from report');
        const clockNow = Date.now;
        Date.now = () => clockNow()+61000;
        id('recent').click();
        await tick();
        id('recent').click();
        await tick();
        assert(!id('empty').hidden && id('selected').hidden && !id('number').textContent && !name.value && !id('summary').value && !id('customer-name').textContent && !id('live-tickets').textContent,'idle clears caller and stays empty');
        id('idle-report').click();
        await tick();
        assert(id('summaries').open,'idle desk report shortcut');
        id('report-back').click();
        Date.now=clockNow;
        recent=[call, unknown];
        firstDetail={call,match:'exact',customer};
        id('recent').click();
        await tick();
        assert(!id('selected').hidden && name.value===customer.name, 'incoming call reopens desk');
        edit('summary','پیش‌نویس مهم');
        recent=[{...call,state:'ended',ringing:false,ended_at:new Date().toISOString()}];
        Date.now=()=>clockNow()+59000;
        id('recent').click();
        await tick();
        assert(!id('selected').hidden,'post-call grace period');
        Date.now=()=>clockNow()+62000;
        id('recent').click();
        await tick();
        assert(id('selected').hidden && !id('call-switcher').textContent.includes(call.number),'draft survives without exposing number');
        choose(call.id);
        await tick();
        assert(id('summary').value==='پیش‌نویس مهم','reopen draft');
        parent.document.body.setAttribute('data-result', 'passed');
    } catch (e) { parent.document.body.setAttribute('data-result', e.message); }
}, 100));
"""
js = (site / 'public/assets/js/reception-desk.js').read_text()
# Reload a complete desk in the same frame and browser profile. Stub only the
# device capabilities, never request the runner's real notification permission.
alert_devices = """
const pass = parent.round;
recent = pass === 1 || pass === 3 ? [call] : [];
let starts = 0, notices = 0, closed = 0, unlocked = pass !== 1;
let background = pass !== 1;
Object.defineProperty(document, 'hidden', {get: () => background});
if (pass === 4) {
    Object.defineProperty(window, 'localStorage', {get(){throw new Error('storage blocked');}});
}
window.Notification = class {
    static permission = pass === 1 ? 'granted' : pass >= 3 ? 'denied' : 'default';
    static requestPermission() {
        parent.prompts++;
        this.permission = 'granted';
        return Promise.resolve('granted');
    }
    constructor(){ notices++; }
    close(){ closed++; }
};
window.AudioContext = class {
    state = unlocked ? 'running' : 'suspended';
    currentTime = 0;
    resume() {
        if (!unlocked) return new Promise(() => {});
        this.state = 'running';
        this.onstatechange?.();
        return Promise.resolve();
    }
    createOscillator(){ return {frequency:{},connect(){},start(){starts++;},stop(){}}; }
    createGain(){ return {gain:{setValueAtTime(){},exponentialRampToValueAtTime(){}},connect(){}}; }
};
"""
alert_checks = """
window.addEventListener('load', () => setTimeout(async () => {
    const button = document.getElementById('ring-toggle');
    const on = () => button.getAttribute('aria-pressed') === 'true';
    const check = (v, msg) => {if (!v) throw Error(msg);};
    const tick = () => new Promise(resolve=>setTimeout(resolve,25));
    try {
        if (pass === 0) {
            check(!on() && parent.prompts===0, 'opt in required');
            button.click();
            await tick();
            check(on() && starts===2 && parent.prompts===1, 'explicit activation');
        } else if (pass === 1) {
            check(on() && !button.disabled && starts===0 && notices===1, 'foreground fallback when audio is suspended');
            check(button.nextElementSibling.textContent.includes('کلیک'), 'audio hint');
            unlocked = true;
            document.body.click();
            await tick();
            document.getElementById('recent').click();
            await tick();
            check(on() && starts===2 && notices===1 && button.nextElementSibling.hidden, 'one deferred chime');
            recent = [];
            document.getElementById('recent').click();
            await tick();
            check(closed===1, 'close incoming notification');
            recent = [call];
            document.getElementById('recent').click();
            await tick();
            check(starts===4 && notices===1, 'no extra foreground notification with live sound');
            background = true;
            recent = [second,call];
            document.getElementById('recent').click();
            await tick();
            check(starts===6 && notices===2, 'background notification remains available');
        } else if (pass === 2) {
            check(on() && starts===0 && notices===0 && parent.prompts===1, 'silent reload without permission request');
            recent = [call];
            document.getElementById('recent').click();
            await tick();
            check(starts===2 && notices===0, 'restored sound independent of permission');
            button.click();
            check(!on(), 'manual mute');
        } else if (pass === 3) {
            check(!on() && starts===0 && notices===0, 'mute survives reload');
            const key = 'servernet.reception.alerts.v1';
            localStorage.setItem(key, '1');
            window.dispatchEvent(new StorageEvent('storage', {key,newValue:'1'}));
            check(on() && starts===0 && parent.prompts===1, 'cross-tab enable without preview');
            localStorage.removeItem(key);
            window.dispatchEvent(new StorageEvent('storage', {key,newValue:null}));
            check(!on(), 'cross-tab reset');
        } else {
            button.click();
            check(on() && starts===2 && button.nextElementSibling.textContent.includes('ذخیره'), 'storage blocked');
            button.click();
            check(!on() && parent.prompts===1, 'mute still works');
        }
        parent.nextDesk();
    } catch (e) { parent.document.body.setAttribute('data-result', pass + ' ' + e.message); }
}, 50));
"""
alerts = re.sub(r'<script defer[^>]*></script>', lambda _: '<script>' + fixture + alert_devices + js + alert_checks + '</script>', page)
page = re.sub(r'<script defer[^>]*></script>', lambda _: '<script>' + fixture + js + checks + '</script>', page)
chrome = shutil.which('google-chrome') or shutil.which('chromium')
if not chrome:
    raise SystemExit('Chrome is required')
with tempfile.TemporaryDirectory() as temp:
    root = Path(temp)
    for width in (375, 1024, 1440):
        outer = root / 'fixture.html'
        outer.write_text(f'<body><iframe style="border:0;width:{width}px;height:850px" srcdoc="{escape(page, quote=True)}"></iframe></body>')
        run = subprocess.run([chrome, '--headless', '--no-sandbox', '--disable-gpu', '--disable-background-networking',
                              '--disable-dev-shm-usage', '--hide-scrollbars', '--virtual-time-budget=3500',
                              '--user-data-dir=' + str(root / 'browser'), '--dump-dom', outer.as_uri()],
                             capture_output=True, text=True, timeout=30, check=True)
        status = re.search(r'<body data-result="([^"]+)">', run.stdout)
        if not status or status[1] != 'passed':
            raise SystemExit(f'Browser acceptance at {width}px: {status[1] if status else "incomplete"}')
        print(f'{width}px: full desk, FAQ, Araz, notes, tickets, summary report, inline audio and idle reset passed')
    outer = root / 'alerts.html'
    outer.write_text("""<body><script>
        window.round = 0;
        window.prompts = 0;
        window.nextDesk = () => {
            if (++window.round === 5) {document.body.setAttribute('data-result', 'passed'); return;}
            const frame = document.querySelector('iframe');
            frame.srcdoc = frame.srcdoc;
        };
        </script>""" + f'<iframe srcdoc="{escape(alerts, quote=True)}"></iframe></body>')
    run = subprocess.run([chrome, '--headless', '--no-sandbox', '--disable-gpu', '--disable-background-networking',
                          '--disable-dev-shm-usage', '--virtual-time-budget=4000',
                          '--user-data-dir=' + str(root / 'alert-browser'), '--dump-dom', outer.as_uri()],
                         capture_output=True, text=True, timeout=30, check=True)
    status = re.search(r'<body data-result="([^"]+)">', run.stdout)
    if not status or status[1] != 'passed':
        raise SystemExit(f'Alert preference: {status[1] if status else "incomplete"}')
    print('Alert preference: reload, permission, audio recovery, mute, cross-tab and blocked storage passed')
