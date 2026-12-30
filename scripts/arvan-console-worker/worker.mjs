// Dedicated console relay. No API credentials, portal cookies or arbitrary upstreams.
const ORIGIN = 'https://vnc.servernet.cloud';
const PORTAL = 'https://console.servernet.cloud';
const BROKER = PORTAL + '/system/arvan-console-broker';
const ID = /^[a-f0-9]{64}$/;
const COOKIE = '__Host-sn-vnc';
const HEADERS = {
  'Cache-Control': 'no-store, private', 'Referrer-Policy': 'no-referrer',
  'X-Content-Type-Options': 'nosniff', 'X-Frame-Options': 'DENY',
  'Content-Security-Policy': "default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline'; font-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'",
  'Permissions-Policy': 'camera=(), microphone=(), geolocation=()',
};
function reply(body, status = 200, extra = {}) {
  return new Response(body, {status, headers: {...HEADERS, ...extra}});
}
function session(request) {
  // Reject duplicate names; ignore every portal/analytics cookie.
  const matches = (request.headers.get('Cookie') || '').split(';').map(x => x.trim())
    .filter(x => x.startsWith(COOKIE + '='));
  if (matches.length !== 1) return null;
  const value = matches[0].slice(COOKIE.length + 1);
  return ID.test(value) ? value : null;
}
export async function signature(secret, message) {
  const enc = new TextEncoder();
  const key = await crypto.subtle.importKey('raw', enc.encode(secret), {name: 'HMAC', hash: 'SHA-256'}, false, ['sign']);
  return Array.from(new Uint8Array(await crypto.subtle.sign('HMAC', key, enc.encode(message))))
    .map(x => x.toString(16).padStart(2, '0')).join('');
}
export async function sessionBinding(token) {
  // Public per-tab fingerprint, not an authorization token. The random session
  // remains HttpOnly; this digest cannot redeem a grant without that cookie.
  const digest = await crypto.subtle.digest('SHA-256', new TextEncoder().encode('servernet-vnc-tab-v1\n' + token));
  return Array.from(new Uint8Array(digest)).map(x => x.toString(16).padStart(2, '0')).join('');
}
function bindingMatches(expected, actual) {
  // Both values are fixed-width hex before this comparison.
  let mismatch = 0;
  for (let i = 0; i < 64; i++) mismatch |= expected.charCodeAt(i) ^ actual.charCodeAt(i);
  return mismatch === 0;
}
async function broker(action, token, env, fetcher) {
  const body = JSON.stringify({action, token});
  const ts = String(Math.floor(Date.now() / 1000));
  const sig = await signature(env.BROKER_KEY, ts + '\n' + body);
  const response = await fetcher(BROKER, {method: 'POST', redirect: 'manual',
    headers: {'Content-Type': 'application/json', 'X-SN-Time': ts, 'X-SN-Signature': sig},
    body, signal: AbortSignal.timeout(10000)});
  if (response.status !== 200 || !response.headers.get('content-type')?.includes('application/json')) return null;
  const text = await response.text();
  if (text.length > 4096) return null;
  return JSON.parse(text);
}
export function upstream(data) {
  if (!data || !/^ir-[a-z0-9]+-[a-z0-9]+$/.test(data.region || '') || !/^[a-f0-9-]{36}$/i.test(data.token || '')) return null;
  // Path must be independently observed in the provider's WebSocket handshake.
  if (!['/' + data.region + '/websockify', '/' + data.region + '/vnc_lite.html/websockify'].includes(data.path)) return null;
  return 'https://console.arvaniaas.ir' + data.path;
}
export async function connectUpstream(destination, headers, fetcher) {
  // The deadline covers only the HTTP upgrade, never the established socket.
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), 10000);
  try {
    return await fetcher(destination, {redirect: 'manual', headers, signal: controller.signal});
  } finally {
    clearTimeout(timer);
  }
}
const CSS = `:root{color-scheme:dark;font-family:Tahoma,Arial,sans-serif;background:#0b1220;color:#e2e8f0}*{box-sizing:border-box}body{margin:0}header{min-height:72px;display:flex;align-items:center;gap:18px;padding:12px 24px;background:#111d30;border-bottom:1px solid #25415a;flex-wrap:wrap}a{color:#22d3ee;text-decoration:none}.brand{font-weight:700;font-size:23px;display:flex;align-items:center;gap:10px}.brand svg{width:35px;height:35px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round}button{font:inherit;background:#123747;border:1px solid #22d3ee;border-radius:8px;color:#e2e8f0;padding:8px 12px;cursor:pointer}button:disabled{opacity:.4;cursor:default}#status{margin-inline-start:auto;font-size:13px}#screen{height:calc(100dvh - 96px);direction:ltr}#screen:fullscreen{height:100dvh;background:#000}#message{text-align:center;padding:12px;color:#fbbf24}body.failed #screen{display:none}`;
const FONT_CSS = `@font-face{font-family:IRANSans;src:url('/fonts/IRANSans-web.woff2') format('woff2');font-weight:400;font-display:swap}@font-face{font-family:IRANSans;src:url('/fonts/IRANSans-Bold-web.woff2') format('woff2');font-weight:700;font-display:swap}:root{font-family:IRANSans,Tahoma,Arial,sans-serif}`;
// Render the usable shell without a stylesheet or VNC dependency blocking boot.
// The fixed same-origin bootstrap is the only script requested by this document.
const HTML = `<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>کنسول سرور | سرورنت</title><style>${CSS + FONT_CSS}</style><header><a class="brand" href="https://console.servernet.cloud/account/servers"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><path d="M6 6h.01M6 18h.01"/></svg>سرورنت</a><span>کنسول امن سرور</span><span id="status" role="status">در انتظار اتصال</span><button id="cad" disabled>Ctrl+Alt+Del</button><button id="full">تمام‌صفحه</button><a href="https://console.servernet.cloud/account/servers">بازگشت به سرویس‌ها</a></header><section id="message" role="alert">برای اتصال، کنسول را از صفحهٔ سرویس باز کنید. اگر صفحه پیش نمی‌رود، به سرویس‌ها برگردید و دوباره تلاش کنید.</section><main id="screen"></main><noscript>برای استفاده از کنسول، جاوااسکریپت مرورگر باید فعال باشد.</noscript><script defer src="/console.js"></script></html>`;
const LOAD_DEADLINE = `async function withinLoadDeadline(work,ms=15000){let timer;try{return await Promise.race([work,new Promise((_,reject)=>{timer=setTimeout(()=>reject(Error('client unavailable')),ms);})]);}finally{clearTimeout(timer);}}`;
const JS = `(async()=>{
const status=document.getElementById('status'),screen=document.getElementById('screen'),message=document.getElementById('message');
const ticket=location.hash.slice(1);
let rfb,connectTimer,failed=false;
function fail(){if(failed)return;failed=true;clearTimeout(connectTimer);status.textContent='اتصال برقرار نشد';message.textContent='مهلت اتصال پایان یافته یا سرویس در دسترس نیست. از صفحهٔ سرویس، کنسول تازه باز کنید.';document.body.classList.add('failed');document.getElementById('cad').disabled=true;try{rfb?.disconnect();}catch{}}
${LOAD_DEADLINE}
document.getElementById('full').onclick=()=>screen.requestFullscreen().catch(()=>{});
document.getElementById('cad').onclick=()=>rfb?.sendCtrlAltDel();
try{
 history.replaceState(null,'',location.pathname);
 if(!/^[a-f0-9]{64}$/.test(ticket))throw Error('expired');
 status.textContent='در حال آماده‌سازی کنسول…';message.textContent='';
 const {default:RFB}=await withinLoadDeadline(import('/novnc/core/rfb.js'));
 if(typeof RFB!=='function')throw Error('client unavailable');
 const r=await fetch('/launch',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({ticket}),signal:AbortSignal.timeout(15000)});
 if(!r.ok)throw Error('expired');
 const grant=await r.json();if(!/^[a-f0-9]{64}$/.test(grant.binding||''))throw Error('expired');
 rfb=new RFB(screen,'wss://'+location.host+'/socket?binding='+grant.binding,{wsProtocols:['binary']});rfb.scaleViewport=true;rfb.resizeSession=false;
 rfb.addEventListener('connect',()=>{if(failed)return;clearTimeout(connectTimer);status.textContent='متصل';message.textContent='';document.getElementById('cad').disabled=false;});
 rfb.addEventListener('disconnect',fail);rfb.addEventListener('securityfailure',fail);
 // A provider VNC password is never a Windows Administrator password.
 rfb.addEventListener('credentialsrequired',fail);
 connectTimer=setTimeout(fail,20000);
}catch{fail();}
})();`;
export async function handle(request, env = {}, fetcher = fetch) {
  try {
    const url = new URL(request.url);
    if (url.origin !== ORIGIN || (url.search && (url.pathname !== '/socket'
      || [...url.searchParams.keys()].length !== 1 || !ID.test(url.searchParams.get('binding') || '')))) return reply('Not found', 404);
    if (request.method === 'GET' && url.pathname === '/') return reply(env.CLIENT_LEGACY === '1' ? LEGACY_HTML : HTML, 200, {'Content-Type': 'text/html; charset=utf-8', ...(env.CLIENT_LEGACY === '1' ? {Link: PRELOAD} : {})});
    if (request.method === 'GET' && url.pathname === '/favicon.ico') return reply(null, 204);
    if (request.method === 'GET' && url.pathname === '/console.css') return reply(CSS + FONT_CSS, 200, {'Content-Type': 'text/css; charset=utf-8'});
    if (request.method === 'GET' && ['/fonts/IRANSans-web.woff2', '/fonts/IRANSans-Bold-web.woff2'].includes(url.pathname)) {
      const r = await fetcher(PORTAL + '/assets/font/woff2/' + url.pathname.split('/').pop(), {redirect: 'manual', signal: AbortSignal.timeout(10000)});
      if (r.status !== 200) return reply('Font unavailable', 502);
      return reply(r.body, 200, {'Content-Type': 'font/woff2'});
    }
    if (request.method === 'GET' && url.pathname === '/console.js') return reply(env.CLIENT_LEGACY === '1' ? LEGACY_JS : JS, 200, {'Content-Type': 'text/javascript; charset=utf-8'});
    if (request.method === 'GET' && url.pathname === '/legacy/client.js') {
      // A single public, ordered script avoids nine browser round trips on high-latency links.
      // No request headers or credentials pass through. Never cache a partial/error response.
      const signal = AbortSignal.timeout(12000);
      const parts = await Promise.all(LEGACY_ASSETS.map(async name => {
        const part = await fetcher('https://console.arvaniaas.ir/ir-tbz-sh1/include/'+name+'.js', {redirect:'manual',signal});
        if (part.status !== 200 || !/^(?:text|application)\/(?:javascript|x-javascript|ecmascript)\b/i.test(part.headers.get('Content-Type') || '')) throw Error('Asset unavailable');
        const text = await part.text();
        if (!text.trim() || text.length > 512000) throw Error('Invalid asset');
        return text;
      }));
      return reply(parts.join('\n;\n'),200,{'Content-Type':'text/javascript; charset=utf-8','Cache-Control':'private, max-age=300'});
    }
    if (request.method === 'GET' && /^\/legacy\/(util|webutil|base64|websock|des|input|display|jsunzip|rfb)\.js$/.test(url.pathname)) {
      const r = await fetcher('https://console.arvaniaas.ir/ir-tbz-sh1/include/' + url.pathname.split('/').pop(), {redirect: 'manual', signal: AbortSignal.timeout(10000)});
      if (r.status !== 200) return reply('Asset unavailable', 502);
      return reply(r.body, 200, {'Content-Type': 'text/javascript; charset=utf-8', 'Cache-Control': 'private, max-age=300'});
    }
    if (request.method === 'GET' && /^\/novnc\/(core|vendor)\/[a-zA-Z0-9_./-]+\.js$/.test(url.pathname) && !url.pathname.includes('..') && !url.pathname.includes('//')) {
      const r = await fetcher(PORTAL + '/assets/js' + url.pathname, {redirect: 'manual', signal: AbortSignal.timeout(10000)});
      if (r.status !== 200) return reply('Asset unavailable', 502);
      return reply(r.body, 200, {'Content-Type': 'text/javascript; charset=utf-8'});
    }
    if (env.ENABLED !== '1' || !ID.test(env.BROKER_KEY || '')) return reply('Console unavailable', 503);
    if (request.headers.get('Origin') !== ORIGIN) return reply('Forbidden', 403);
    if (request.method === 'POST' && url.pathname === '/launch') {
      if (request.headers.get('Content-Type') !== 'application/json' || Number(request.headers.get('Content-Length') || 0) > 256) return reply('Invalid request', 400);
      const body = await request.text();
      if (body.length > 256) return reply('Invalid request', 400);
      const token = JSON.parse(body).ticket;
      if (typeof token !== 'string' || !ID.test(token)) return reply('Invalid request', 400);
      const result = await broker('redeem', token, env, fetcher);
      if (!result || !ID.test(result.session || '')) return reply('Expired', 410);
      return reply(JSON.stringify({binding: await sessionBinding(result.session)}), 200, {
        'Content-Type': 'application/json',
        'Set-Cookie': COOKIE + '=' + result.session + '; Path=/; Max-Age=90; Secure; HttpOnly; SameSite=Strict',
      });
    }
    if (request.method === 'GET' && url.pathname === '/socket') {
      const token = session(request);
      if (!token || request.headers.get('Upgrade')?.toLowerCase() !== 'websocket') return reply('Forbidden', 403);
      const binding = url.searchParams.get('binding');
      if (!binding || !ID.test(binding)) return reply('Forbidden', 403);
      // A later tab may have overwritten the shared cookie. Fail BEFORE claim:
      // never let the earlier tab consume or control that other tab's server.
      if (!bindingMatches(await sessionBinding(token), binding)) return reply('Launch changed; reopen console', 409);
      const grant = await broker('claim', token, env, fetcher);
      const destination = upstream(grant);
      if (!destination) return reply('Expired', 410);
      // Construct fresh headers: never forward browser cookies, auth or arbitrary URL parameters.
      const r = await connectUpstream(destination, {
        Upgrade: 'websocket', Origin: 'https://console.arvaniaas.ir', Cookie: 'token=' + grant.token,
        'Sec-WebSocket-Protocol': 'binary',
      }, fetcher);
      if (r.status !== 101 || !r.webSocket) return reply('Connection unavailable', 502);
      // The claim is already single-use. Do not clear the shared cookie here:
      // a newer tab may have replaced it while this upgrade was pending.
      // Its original 90-second expiry still bounds the browser credential.
      return new Response(null, {status: 101, webSocket: r.webSocket, headers: {
        'Sec-WebSocket-Protocol': 'binary', 'Cache-Control': 'no-store',
      }});
    }
    return reply('Not found', 404);
  } catch {
    // Do not log URLs, cookies, tickets, upstream payloads or guest keystrokes.
    return reply('Connection unavailable', 502);
  }
}
export default {fetch(request, env) { return handle(request, env); }};

// Provider-compatible client for an isolated A/B acceptance test. The relay remains identical.
const LEGACY_ASSETS = ['util','webutil','base64','websock','des','input','display','jsunzip','rfb'];
const PRELOAD = ['</console.js>; rel=preload; as=script; fetchpriority=high',
  '</legacy/client.js>; rel=preload; as=script; fetchpriority=high'].join(', ');
const LEGACY_HTML = HTML.replace('<main id="screen"></main>', '<main data-bundle="1" id="screen"><canvas id="legacy-canvas" tabindex="0"></canvas></main>');
const LEGACY_JS = `(async()=>{
const status=document.getElementById('status'),screen=document.getElementById('screen'),message=document.getElementById('message'),cad=document.getElementById('cad');
const ticket=location.hash.slice(1);let rfb,connectTimer,failed=false,stage='نشست معتبر نیست';const pendingScripts=new Set();
function fail(){if(failed)return;failed=true;clearTimeout(connectTimer);for(const script of pendingScripts){script.onload=script.onerror=null;script.remove();}pendingScripts.clear();status.textContent='اتصال برقرار نشد';message.textContent=stage+'، از صفحهٔ سرویس کنسول تازه باز کنید.';document.body.classList.add('failed');cad.disabled=true;try{rfb?.disconnect();}catch{}}
${LOAD_DEADLINE}
// async=false before insertion starts downloads together but preserves classic
// script execution order. No eval, blob URL or third-party script origin.
function loadClient(){const scripts=screen.dataset?.bundle==='1'?['client']:${JSON.stringify(LEGACY_ASSETS)};return Promise.all(scripts.map(name=>new Promise((resolve,reject)=>{const script=document.createElement('script');script.async=false;script.src='/legacy/'+name+'.js';pendingScripts.add(script);script.onload=()=>{script.onload=script.onerror=null;pendingScripts.delete(script);resolve();};script.onerror=()=>{script.onload=script.onerror=null;pendingScripts.delete(script);script.remove();reject(Error('client unavailable'));};document.head.appendChild(script);})));}
document.getElementById('full').onclick=()=>screen.requestFullscreen().catch(()=>{});
cad.onclick=()=>rfb?.sendCtrlAltDel();
try{
 history.replaceState(null,'',location.pathname);
 if(!/^[a-f0-9]{64}$/.test(ticket))throw Error('expired');
 status.textContent='در حال آماده‌سازی کنسول…';message.textContent='';
 // The strict bundle includes two classic scripts with implicit global assignments.
 // Declare both before inserting the script, including when it comes from cache.
 if(!('Websock_native' in globalThis))globalThis.Websock_native=false;
 if(!('unicodeTable' in globalThis))globalThis.unicodeTable=undefined;
 // The provider RFB client calls I18n.t synchronously, including in its constructor.
 // Keep messages local and discard upstream details, which may contain session data.
 if(typeof globalThis.I18n?.t!=='function'){
   const labels=Object.freeze({
     readyToConnect:'آمادهٔ اتصال', authStarting:'در حال احراز هویت', connected:'متصل',
     codePrefix:'کد', disconnectClean:'اتصال پایان یافت', connectError:'خطای اتصال',
     connectionClosed:'اتصال بسته شد', timeout:'مهلت اتصال تمام شد'
   });
   globalThis.I18n={t:key=>Object.prototype.hasOwnProperty.call(labels,key)?labels[key]:'وضعیت کنسول'};
 }
 stage='فایل‌های کنسول کامل بارگیری نشدند';
 await withinLoadDeadline(loadClient(),40000);
 if(typeof RFB!=='function'||(screen.dataset?.bundle==='1'&&(!globalThis.Websock_native||!globalThis.unicodeTable))||typeof WebUtil==='undefined'||typeof WebUtil.init_logging!=='function')throw Error('client unavailable');
 stage='نشست کنسول ایجاد نشد';status.textContent='در حال ایجاد نشست…';
 const r=await fetch('/launch',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json'},body:JSON.stringify({ticket}),signal:AbortSignal.timeout(25000)});
 if(!r.ok)throw Error('expired');
 const grant=await r.json();if(!/^[a-f0-9]{64}$/.test(grant.binding||''))throw Error('expired');
 stage='راه‌اندازی نمایشگر انجام نشد';
 WebUtil.init_logging('error');
 rfb=new RFB({target:document.getElementById('legacy-canvas'),encrypt:true,repeaterID:'',true_color:true,local_cursor:true,shared:true,view_only:false,connectTimeout:20,
updateState:(r,state)=>{if(failed)return;if(['failed','fatal','disconnect','disconnected','عدم اتصال'].includes(state)){fail();return;}if(state==='normal'){clearTimeout(connectTimer);status.textContent='متصل';cad.disabled=false;message.textContent='';}else if(!message.textContent){status.textContent='در حال اتصال…';cad.disabled=true;}},
 onPasswordRequired:fail});
 if(failed){rfb.disconnect();return;}
 stage='ارتباط با نمایشگر سرور قطع شد';
 connectTimer=setTimeout(fail,20000);
 rfb.connect(location.hostname,443,'','socket?binding='+grant.binding);
}catch{fail();}
})();`;
