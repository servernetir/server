/* Real Chromium layout and live thread smoke, with entirely synthetic browser APIs. */
const {test} = require('node:test');
const assert = require('node:assert/strict');
const http = require('node:http');
const path = require('node:path');
const fs = require('node:fs/promises');
const os = require('node:os');
const {spawn} = require('node:child_process');

const root = path.resolve(__dirname, '../..');
const chrome = process.env.TEST_CHROME || '/usr/bin/google-chrome';
const scenario = () => {
    window.calls = [];
    window.failures = [];
    addEventListener('error', e => failures.push(e.message));
    addEventListener('unhandledrejection', e => failures.push(String(e.reason)));
    const notification = {permission: 'default'};
    Object.defineProperty(window, 'Notification', {value: notification, configurable: true});
    Object.defineProperty(window, 'PushManager', {value: function(){}, configurable: true});
    const listeners = {};
    const subscription = {
        endpoint: 'https://fcm.googleapis.com/fcm/send/synthetic',
        toJSON() { return {endpoint: this.endpoint, keys: {p256dh: 'synthetic', auth: 'synthetic'}}; },
    };
    const registration = {
        active: {scriptURL: location.origin + '/servernet-push-sw.js'},
        pushManager: {
            async getSubscription() { return null; },
            subscribe() { calls.push('subscribe'); notification.permission = 'granted'; return Promise.resolve(subscription); },
        },
    };
    Object.defineProperty(navigator, 'serviceWorker', {value: {
        async getRegistration(){ return undefined; }, async register(){ return registration; },
        addEventListener(name, fn){ listeners[name] = fn; },
    }, configurable: true});
    window.fetch = async (target, opts) => {
        const url = new URL(target);
        if (url.pathname.endsWith('/status')) return {ok:true,json:async()=>({ok:true,active:false,devices:0})};
        if (url.pathname.endsWith('/subscribe')) {
            const parsed = JSON.parse(opts.body);
            calls.push(parsed.consent === true && parsed.category === 'ticket_reply' ? 'consent' : 'bad');
            return {ok:true,json:async()=>({ok:true,active:true,devices:1})};
        }
        if (url.pathname.endsWith('/updates')) return {ok:true,json:async()=>({
            ok:true,count:1,last_id:'2',html:'<div class="tk-msg" data-message-id="2">New fixture reply</div>',
            status:{label:'Answered',tone:'ok'},closed:false,
        })};
        throw Error('Unexpected fixture request');
    };
    window.signalReply = () => listeners.message({data:{type:'servernet-ticket-replied',path:'/account/tickets/10'}});
};

async function runScenario() {
    const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
    const check = (value, name) => { if (!value) throw Error(name); };
    const poll = async predicate => {
        for (let i = 0; i < 100; i++) { if (predicate()) return; await wait(10); }
        throw Error('Fixture timeout');
    };
    try {
        const card = document.querySelector('[data-browser-push]');
        const enable = card.querySelector('[data-push-enable]');
        await poll(() => !enable.hidden);
        check(!card.hidden && getComputedStyle(card).display !== 'none', 'offer visible');
        check(!calls.includes('subscribe'), 'permission not asked automatically');
        check(document.documentElement.scrollWidth <= innerWidth + 1, 'no horizontal overflow');
        if (document.dir === 'rtl') check(card.getBoundingClientRect().width <= 360 && card.scrollWidth <= card.clientWidth + 2, 'narrow RTL card fits');
        enable.click();
        check(calls.includes('subscribe'), 'gesture invokes subscription synchronously');
        await poll(() => !card.querySelector('[data-push-state="active"]').hidden);
        check(calls.includes('consent'), 'explicit consent stored');
        const draft = document.querySelector('textarea');
        draft.value = 'Unsubmitted draft remains';
        window.signalReply();
        await poll(() => document.querySelector('[data-message-id="2"]'));
        check(draft.value === 'Unsubmitted draft remains', 'live update preserves form');
        check(document.querySelector('[data-ticket-status]').textContent === 'Answered', 'status updated');
        check(failures.length === 0, 'no browser errors');
        document.getElementById('result').textContent = 'PASS';
    } catch (e) {
        document.getElementById('result').textContent = 'FAIL: ' + e.message;
    }
}

test('mobile RTL and desktop LTR browser card, consent and live reply', {timeout: 40000}, async () => {
    const css = await fs.readFile(path.join(root, 'public/assets/css/browser-push.css'), 'utf8');
    const script = await fs.readFile(path.join(root, 'public/assets/js/browser-push.js'), 'utf8');
    const live = await fs.readFile(path.join(root, 'public/assets/js/ticket-live.js'), 'utf8');
    const pub = Buffer.from([4,...Array(64).fill(11)]).toString('base64url');
    const server = http.createServer((req,res) => {
        const reqUrl = new URL(req.url,'http://localhost');
        if (reqUrl.pathname === '/style.css') {res.writeHead(200,{'Content-Type':'text/css'});return res.end(css);}
        if (reqUrl.pathname === '/push.js') {res.writeHead(200,{'Content-Type':'application/javascript'});return res.end(script);}
        if (reqUrl.pathname === '/live.js') {res.writeHead(200,{'Content-Type':'application/javascript'});return res.end(live);}
        const rtl = reqUrl.searchParams.has('rtl');
        const states = ['loading','inactive','active','blocked','ios','unsupported','busy','error','conflict','limit','test'];
        res.writeHead(200,{'Content-Type':'text/html; charset=utf-8'});
        res.end(`<!doctype html><html dir="${rtl ? 'rtl' : 'ltr'}" lang="${rtl?'fa':'en'}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
        <link rel="stylesheet" href="/style.css"><style>*{box-sizing:border-box}body{margin:10px;font-family:Arial;--line:#bbb;--text:#222;--muted:#555;--dim:#666;--ok:#18764c;--ok-bg:#e5f6ec;--ok-line:#ccc;--danger:#a11}html[dir=rtl] body{max-width:340px}button{padding:8px;overflow-wrap:anywhere}.pnl-sec{border-radius:12px}</style></head><body>
        <section class="sn-push-card pnl-sec" hidden data-browser-push data-mode="offer" data-public-key="${pub}" data-csrf="fixture"
          data-status-url="/account/browser-push/status" data-subscribe-url="/account/browser-push/subscribe" data-disable-url="/account/browser-push/device" data-disable-all-url="/account/browser-push/all">
        <div class="sn-push-main"><div class="sn-push-icon">♧<i></i></div><div class="sn-push-copy"><p>SERVERNET</p><h2>${rtl?'تیکت شما ثبت شد؛ منتظر پاسخ ما نمانید!':'Ticket received. No need to keep checking!'}</h2><p>Enable ticket reply notifications even outside the console.</p>
        <div class="sn-push-state">${states.map(s=>'<span hidden data-push-state="'+s+'">'+s+'</span>').join('')}</div></div></div>
        <div class="sn-push-actions"><button class="pnl-btn" hidden data-push-enable>${rtl?'فعال‌سازی اعلان':'Enable notifications'}</button><button hidden data-push-reset>Reset</button><button data-push-later>Later</button></div></section>
        <p data-ticket-live-status hidden>Live update</p><span data-ticket-status class="warn">Open</span>
        <div data-ticket-thread data-updates-url="/account/tickets/10/updates" data-last-id="1" data-ticket-path="/account/tickets/10"><div data-message-id="1">Original</div></div><textarea></textarea><pre id="result"></pre>
        <script>(${scenario.toString()})();</script><script src="/push.js"></script><script src="/live.js"></script><script>(${runScenario.toString()})();</script></body></html>`);
    });
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve));
    try {
        for (const [size, query] of [['360,780','?rtl'],['1440,900','']]) {
            const profile = await fs.mkdtemp(path.join(os.tmpdir(),'snet-push-chrome-'));
            try {
                const output = await new Promise((resolve,reject) => {
                    const proc = spawn(chrome, ['--headless=new','--no-sandbox','--disable-dev-shm-usage','--disable-gpu',
                        '--disable-background-networking','--no-first-run','--no-default-browser-check','--window-size='+size,
                        '--user-data-dir='+profile,'--virtual-time-budget=6000','--dump-dom',
                        'http://127.0.0.1:'+server.address().port+'/'+query], {stdio:['ignore','pipe','ignore']});
                    let stdout=''; proc.stdout.on('data', data => {stdout += data;});
                    const timer=setTimeout(()=>{proc.kill();reject(Error('Chromium timeout'));},20000);
                    proc.on('error', error=>{clearTimeout(timer);reject(error);});
                    proc.on('exit', code=>{clearTimeout(timer);code===0?resolve(stdout):reject(Error('Chromium exit '+code));});
                });
                assert.match(output, /<pre id="result">PASS<\/pre>/, 'layout and real JS scenario '+size);
            } finally {
                await fs.rm(profile,{recursive:true,force:true});
            }
        }
    } finally {
        await new Promise(resolve=>server.close(resolve));
    }
});
