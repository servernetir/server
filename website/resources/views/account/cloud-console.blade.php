@extends('panel.layout')
@section('title', __('ui.vnc_title'))

{{-- کنسولِ زندهٔ سرور، **داخلِ پنلِ خودمان**.

     noVNC خودمیزبان است (public/assets/js/novnc) چون CSP هر منبعِ بیرونی را
     بی‌صدا بلاک می‌کند. آدرسِ اتصال در HTML نیست؛ جاوااسکریپت آن را از یک
     پاسخِ JSON same-origin و **یک‌بارمصرف** می‌گیرد. --}}

@section('panel')

@php
  $specs = (array) ($instance->specs ?? []);

  // لینکِ «صفحهٔ سرور» برای متنِ نکته‌ها؛ در @php ساخته می‌شود تا route داخلِ
  // رشتهٔ زبان نرود و {!! !!} امن بماند.
  $serverPageLink = '<a href="'.e(lroute('account.cloud.show', $service)).'" style="color:var(--info)">'.e(__('ui.vnc_link_server_page')).'</a>';

  // متونِ داینامیکِ JS (پیام‌های وضعیت/خطای اتصال) — از همین‌جا سرور-رندر و به
  // window.T داده می‌شوند تا هیچ متنِ فارسیِ سخت‌کد در جاوااسکریپت نماند.
  $vncT = [
    'disconnected' => __('ui.vnc_state_disconnected'),
    'connected'    => __('ui.vnc_state_connected'),
    'err_expired'  => __('ui.vnc_err_expired'),
    'err_connect'  => __('ui.vnc_err_connect'),
    'msg_closed'   => __('ui.vnc_msg_closed'),
    'err_dropped'  => __('ui.vnc_err_dropped'),
    'err_auth'     => __('ui.vnc_err_auth'),
    'btn_fullscreen'      => __('ui.vnc_btn_fullscreen'),
    'btn_exit_fullscreen' => __('ui.vnc_btn_exit_fullscreen'),
  ];
@endphp

<script>window.T = @json($vncT);</script>

<style>
  #vnc-wrap{ position:relative; background:#0b0f14; overflow:hidden; border-radius:0 0 12px 12px }

  /* ── آی‌پی و مکان ── */
  .vnc-meta{ display:flex; flex-wrap:wrap; gap:8px; margin-top:10px }
  .vnc-chip{
    display:inline-flex; align-items:center; gap:7px; padding:6px 12px;
    border-radius:999px; font-size:12.5px; line-height:1;
    background:var(--bg2); border:1px solid var(--line); color:inherit;
    font-family:inherit; cursor:pointer;
  }
  .vnc-chip.is-static{ cursor:default }
  .vnc-chip .icon{ width:13px; height:13px; opacity:.6 }
  #vnc-ip:hover{ border-color:var(--accent) }
  /* بازخوردِ کپی با **متن**، نه فقط رنگ — رنگ به‌تنهایی برای کاربر کوررنگ کافی نیست */
  #vnc-ip.is-copied{ border-color:var(--accent); color:var(--accent) }
  #vnc-ip.is-copied::after{ content:'✓'; font-weight:700 }

  .vnc-head-actions{ display:flex; align-items:center; gap:10px; flex-wrap:wrap }

  /* ── کادرِ چسباندن ── */
  #vnc-paste-box{
    position:absolute; inset-inline-start:50%; top:50%; transform:translate(-50%,-50%);
    z-index:30; width:min(520px, calc(100% - 32px)); padding:18px;
    border-radius:14px; background:var(--bg); border:1px solid var(--line);
    box-shadow:0 18px 50px rgba(0,0,0,.4);
  }
  html[dir="rtl"] #vnc-paste-box{ transform:translate(50%,-50%) }
  #vnc-paste-box label{ display:block; font-size:13px; font-weight:600; margin-bottom:8px }
  #vnc-paste-text{
    width:100%; padding:10px 12px; border-radius:10px; font-size:13px;
    font-family:ui-monospace,Menlo,Consolas,monospace; resize:vertical;
    background:var(--bg2); color:inherit; border:1px solid var(--line);
  }
  #vnc-paste-box p{ margin:9px 0 0; font-size:11.5px; line-height:1.9; color:var(--muted) }
  .vnc-paste-actions{ display:flex; gap:8px; justify-content:flex-end; margin-top:14px }
  .pnl-btn.is-primary{ background:var(--accent); color:#fff; border-color:var(--accent) }

  /* ارتفاعِ عادی با ویوپورت بالا می‌آید تا روی نمایشگرِ بزرگ هم کنسول کوچک
     نمانَد، ولی روی لپ‌تاپِ کوتاه از ۴۶۰ پایین‌تر نرود. */
  #vnc-screen{ width:100%; height:clamp(460px, 68vh, 900px) }

  /* ⚠️ هر کدام قاعدهٔ جدا — اگر با کاما بنویسی، مرورگری که یکی از این دو
     سلکتور را نشناسد **کلِ قاعده** را دور می‌ریزد و تمام‌صفحه بی‌صدا می‌شکند. */
  #vnc-wrap:fullscreen{ border-radius:0; width:100vw; height:100vh }
  #vnc-wrap:fullscreen #vnc-screen{ height:100vh }

  #vnc-wrap:-webkit-full-screen{ border-radius:0; width:100vw; height:100vh }
  #vnc-wrap:-webkit-full-screen #vnc-screen{ height:100vh }
  #chat-fab.vnc-overlap[aria-expanded="false"]{visibility:hidden}
  .vnc-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
  #vnc-card .vnc-actions .pnl-btn{font-size:.8rem;padding:6px 11px;justify-content:center}
  #vnc-card .pnl-sec-h{flex-wrap:wrap}
  #vnc-card #vnc-cad{direction:ltr;white-space:nowrap}
  #vnc-wrap{display:flex;flex-direction:column;isolation:isolate}
  #vnc-screen{min-height:0;min-width:0;direction:ltr;overflow:hidden}
  #vnc-controls{flex:none;border:0;min-width:0;padding:0;margin:0}
  #vnc-input{position:absolute;bottom:12px;left:50%;width:2px;height:2px;opacity:0;
    pointer-events:none;resize:none;padding:0;border:0;font:16px monospace}
  #vnc-keys{display:flex;gap:8px;align-items:center;justify-content:center;flex-wrap:wrap;
    padding:10px 12px max(10px,env(safe-area-inset-bottom));background:#0e1929;border-top:1px solid #253548}
  .vnc-key-row{display:flex;gap:6px;align-items:stretch}
  .vnc-key{white-space:nowrap;display:flex;align-items:center;justify-content:center;gap:6px;padding:0 12px;min-width:44px;
    min-height:44px;color:#e3edf8;background:#1a293e;border:1px solid #2e415a;
    border-radius:11px;cursor:pointer;font:600 14px/1.35 var(--font-body);touch-action:manipulation;
    user-select:none;-webkit-user-select:none;transition:background .12s,border-color .12s}
  .vnc-key .icon{width:18px;height:18px}
  .vnc-key:focus-visible{outline:2px solid #67e8f9;outline-offset:1px}
  .vnc-key:disabled{opacity:.45;cursor:default}
  .vnc-key[aria-pressed=true],#vnc-enter{color:#82eef5;border-color:#1d6a80;background:#0d394d}
  #vnc-stop{color:#ffb4bc;background:#401f30;border-color:#824055}
  .vnc-key:enabled:active{filter:brightness(1.45)}
  @media(hover:hover){.vnc-key:enabled:hover{border-color:#67e8f9}}
  #vnc-extra{direction:ltr}
  #vnc-extra button{padding:0 8px;font-size:13px;font-weight:500}
  #vnc-extra .arrow{font:18px/1 system-ui}
  #vnc-leave{display:none}
  #vnc-wrap.vnc-expanded #vnc-leave{display:flex}
  #vnc-wrap.vnc-expanded,#vnc-wrap.vnc-typing,#vnc-wrap.vnc-editing{
    position:fixed;left:0;right:0;top:var(--vnc-top,0);bottom:auto;z-index:850;
    border-radius:0;height:100dvh;height:var(--vnc-height,100dvh);width:100%;
    padding:env(safe-area-inset-top) env(safe-area-inset-right) 0 env(safe-area-inset-left)}
  #vnc-wrap:is(.vnc-expanded,.vnc-typing,.vnc-editing) #vnc-screen{flex:1 1 0;max-height:none;aspect-ratio:auto}
  #vnc-wrap.vnc-short:is(.vnc-typing,.vnc-expanded) #vnc-extra{display:none}
  #vnc-wrap.vnc-short #vnc-keys{padding-block:4px}
  #vnc-paste-box{max-height:calc(100% - 16px);overflow-y:auto;overscroll-behavior:contain}
  #vnc-paste-box:not([hidden]){background:var(--bg2)}
  #vnc-paste-text{font-size:16px}
  #vnc-wrap.vnc-short #vnc-paste-text{height:60px}
  #vnc-wrap.vnc-short #vnc-paste-box p{display:none}
  .vnc-hint{display:none}
  @media(pointer:coarse),(max-width:760px){
    #vnc-screen{height:auto;aspect-ratio:var(--vnc-aspect,4 / 3);max-height:65dvh;contain:size}
    .vnc-hint{display:block;color:var(--muted);padding:10px 14px;font-size:.78rem;line-height:1.9}
    #vnc-card .pnl-sec-h{gap:7px;padding:10px}
    #vnc-card h2{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
    .vnc-actions{flex:1;gap:6px}
    #vnc-card .vnc-actions .pnl-btn{flex:1 0 auto;font-size:.76rem;gap:5px;padding:6px 8px}
    .vnc-head .blog-crumbs{overflow-wrap:anywhere;flex-wrap:wrap}
    .vnc-head .vnc-head-actions{width:100%;justify-content:space-between}
    .vnc-head .vnc-chip{max-width:100%;overflow-wrap:anywhere;line-height:1.5}
    .vnc-head #vnc-ip{min-height:44px}
    #vnc-card{margin-inline:-6px}
  }
  @media(max-width:760px){
    #vnc-keys{gap:6px;padding:8px 7px max(8px,env(safe-area-inset-bottom))}
    .vnc-key-row{width:100%;gap:5px}
    .vnc-key-row .vnc-key{flex:1;padding:0 6px;font-size:13px}
    #vnc-keyboard{flex-grow:1.35}
    #vnc-leave{flex:0 0 44px}
    #vnc-extra button{padding:0 2px;min-width:0}
    #vnc-wrap.vnc-expanded #vnc-keyboard span{display:none}
    #vnc-card #vnc-cad .icon{display:none}
    #vnc-paste-box{padding:12px;width:calc(100% - 20px)}
    #vnc-card:not(:lang(fa)) #vnc-keyboard span{font-size:12px}
  }
  @media(max-width:380px){
    #vnc-card .vnc-actions .icon,#vnc-card:not(:lang(fa)) #vnc-keyboard span{display:none}
    #vnc-card .vnc-actions .pnl-btn{padding-inline:5px}
  }
</style>

<div class="pnl-head vnc-head">
  <div>
    <nav class="blog-crumbs" style="margin-bottom:8px">
      {{-- ⚠️ `lroute` و نه `route` — وگرنه مشتریِ /en و /tr به پنلِ فارسی می‌رود --}}
      <a href="{{ lroute('account.home') }}">{{ __('ui.vnc_crumb_panel') }}</a><span>/</span>
      <a href="{{ lroute('account.servers') }}">{{ __('ui.vnc_crumb_services') }}</a><span>/</span>
      <a href="{{ lroute('account.cloud.show', $service) }}">{{ \App\Support\PanelText::text($service->name) }}</a><span>/</span>
      <span>{{ __('ui.vnc_crumb_console') }}</span>
    </nav>
    <h1>{{ __('ui.vnc_h1') }}</h1>
    <p>{{ __('ui.vnc_lead') }}</p>

    {{-- 🔴 آی‌پی و مکان بالای صفحه: کاربر معمولاً چند کنسول را هم‌زمان باز
         دارد و تنها چیزی که آن‌ها را از هم جدا می‌کند همین دو است. بدونش،
         دستورِ اشتباه روی سرورِ اشتباه اجرا می‌شود. --}}
    @php $vncLoc = $instance?->location(); @endphp
    <div class="vnc-meta">
      @if($instance?->address())
        <button type="button" class="vnc-chip" id="vnc-ip"
                data-ip="{{ $instance->address() }}" title="{{ __('ui.vnc_copy_ip') }}">
          <svg class="icon"><use href="#i-globe"/></svg>
          <span dir="ltr">{{ $instance->address() }}</span>
        </button>
      @endif
      @if($vncLoc)
        <span class="vnc-chip is-static">
          @include('partials.flag', ['flagSrc' => $vncLoc->flagSvg(), 'flagEmoji' => $vncLoc->flagEmoji(), 'flagSize' => 18, 'flagEager' => true])
          <span>{{ $vncLoc->label() }}</span>
        </span>
      @endif
    </div>
  </div>

  <div class="vnc-head-actions">
    <a class="pnl-btn" href="{{ lroute('account.cloud.show', $service) }}">
      <svg class="icon dir"><use href="#i-arrow"/></svg>{{ __('ui.vnc_back') }}
    </a>
    <span class="pnl-pill" id="vnc-state" role="status" style="font-size:12.5px;padding:7px 15px">{{ __('ui.vnc_state_connecting') }}</span>
  </div>
</div>

<section class="pnl-sec" id="vnc-card">
  <div class="pnl-sec-h">
    <h2>{{ __('ui.vnc_sec_screen') }}</h2>
    <div class="vnc-actions">
      <button class="pnl-btn" id="vnc-paste" type="button" disabled>
        <svg class="icon"><use href="#i-paperclip"/></svg>{{ __('ui.vnc_btn_paste') }}
      </button>
      <button class="pnl-btn" id="vnc-cad" type="button" disabled>
        <svg class="icon"><use href="#i-key"/></svg>Ctrl+Alt+Del
      </button>
      <button class="pnl-btn" id="vnc-full" type="button" disabled>
        <svg class="icon"><use href="#i-monitor"/></svg><span>{{ __('ui.vnc_btn_fullscreen') }}</span>
      </button>
      <button class="pnl-btn" id="vnc-again" type="button" style="display:none">
        <svg class="icon"><use href="#i-restore"/></svg>{{ __('ui.vnc_btn_reconnect') }}
      </button>
    </div>
  </div>

  <div class="pnl-sec-b" style="padding:0">
    {{-- ظرفِ کنسول: پس‌زمینهٔ تیره ثابت است چون صفحهٔ خودِ سرور تیره است و
         در حالتِ روشنِ سایت هم باید خوانا بماند.

         ⚠️ ارتفاع عمداً **inline نیست**. قبلاً `height:460px` روی #vnc-screen
         inline بود و چون استایلِ inline را هیچ قاعدهٔ CSS نمی‌شکند، در حالتِ
         تمام‌صفحه ظرف بزرگ می‌شد ولی خودِ صفحه ۴۶۰ پیکسل می‌ماند و کنسول
         وسطِ یک زمینهٔ سیاهِ بزرگ کوچک دیده می‌شد. --}}
    <div id="vnc-wrap">
      <div id="vnc-screen"></div>
      <fieldset id="vnc-controls" aria-label="{{ __('console_keys.keyboard') }}" disabled>
        <textarea id="vnc-input" dir="ltr" rows="1" tabindex="-1" aria-label="{{ __('console_keys.keyboard') }}"
                  inputmode="text" enterkeyhint="enter" autocapitalize="off" autocomplete="off"
                  autocorrect="off" spellcheck="false" data-gramm="false"></textarea>
        <div id="vnc-keys">
          <div class="vnc-key-row">
            <button type="button" class="vnc-key" id="vnc-keyboard" aria-pressed="false" aria-controls="vnc-input" aria-label="{{ __('console_keys.keyboard') }}">
              <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M6 9h.1M10 9h.1M14 9h.1M18 9h.1M6 12h.1M10 12h.1M14 12h.1M18 12h.1M8 15h8"/></svg>
              <span>{{ __('console_keys.keyboard') }}</span>
            </button>
            <button type="button" class="vnc-key" id="vnc-stop" dir="ltr" data-key="interrupt" title="{{ __('console_keys.interrupt') }}" aria-label="Ctrl+C · {{ __('console_keys.interrupt') }}">Ctrl+C</button>
            <button type="button" class="vnc-key" id="vnc-enter" dir="ltr" data-key="Enter">Enter ↵</button>
            <button type="button" class="vnc-key" id="vnc-leave" aria-label="{{ __('ui.vnc_btn_exit_fullscreen') }}"><svg class="icon"><use href="#i-x"/></svg></button>
          </div>
          <div class="vnc-key-row" id="vnc-extra">
            <button type="button" class="vnc-key" data-key="Escape">Esc</button>
            <button type="button" class="vnc-key" data-key="Tab">Tab</button>
            <button type="button" class="vnc-key arrow" data-key="ArrowLeft">←</button>
            <button type="button" class="vnc-key arrow" data-key="ArrowUp">↑</button>
            <button type="button" class="vnc-key arrow" data-key="ArrowDown">↓</button>
            <button type="button" class="vnc-key arrow" data-key="ArrowRight">→</button>
          </div>
        </div>
      </fieldset>

      <div id="vnc-msg" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;text-align:center;padding:24px;color:#cbd5e1;font-size:13.5px;line-height:2">
        <div>
          <div style="font-size:30px;margin-bottom:10px">🖥️</div>
          <div id="vnc-msg-text">{{ __('ui.vnc_overlay_connecting') }}</div>
        </div>
      </div>

      {{-- ⚠️ چسباندن با **تایپِ شبیه‌سازی‌شده** انجام می‌شود، نه کلیپ‌بوردِ VNC.
           کلیپ‌بورد فقط وقتی کار می‌کند که مهمان agent داشته باشد؛ روی سرورِ
           تازه‌نصب یا صفحهٔ نجات هیچ agentی نیست و دقیقاً همان‌جاست که کاربر
           بیشترین نیاز را به چسباندن دارد (کلیدِ SSH، دستورِ بلند، رمز).

           و چرا textarea به‌جای خواندنِ مستقیمِ کلیپ‌بورد: `navigator.clipboard.readText`
           اجازه می‌خواهد، در فایرفاکس عملاً بسته است، و در context غیرامن اصلاً
           وجود ندارد. کادرِ متن همه‌جا کار می‌کند. --}}
      <div id="vnc-paste-box" hidden>
        <label for="vnc-paste-text">{{ __('ui.vnc_paste_title') }}</label>
        <textarea id="vnc-paste-text" rows="4" spellcheck="false" dir="ltr"
                  placeholder="{{ __('ui.vnc_paste_ph') }}"></textarea>
        <p>{{ __('ui.vnc_paste_hint') }}</p>
        <div class="vnc-paste-actions">
          <button type="button" class="pnl-btn" id="vnc-paste-cancel">{{ __('ui.vnc_paste_cancel') }}</button>
          <button type="button" class="pnl-btn is-primary" id="vnc-paste-send">{{ __('ui.vnc_paste_send') }}</button>
        </div>
      </div>
    </div>
    <p class="vnc-hint">{{ __('console_keys.hint') }}</p>
  </div>
</section>

<section class="pnl-sec">
  <div class="pnl-sec-b" style="font-size:12.5px;color:var(--muted);line-height:2">
    <b>{{ __('ui.vnc_notes_label') }}</b>
    {{ __('ui.vnc_notes_1') }}
    <br>{!! __('ui.vnc_notes_2') !!}
    <br>{!! __('ui.vnc_notes_3', ['link' => $serverPageLink]) !!}
  </div>
</section>

<script type="module">
import { attachConsoleInput } from '{{ asset_ver('assets/js/console-input.js') }}';
import RFB from '{{ asset('assets/js/novnc/core/rfb.js') }}';

(function(){
  'use strict';

  var ticketUrl = {{ Illuminate\Support\Js::from(lroute('account.cloud.console.ticket', [$service, 't' => $ticket])) }};
  var reopenUrl = {{ Illuminate\Support\Js::from(lroute('account.cloud.show', $service)) }};

  var pill   = document.getElementById('vnc-state');
  var msg    = document.getElementById('vnc-msg');
  var msgTxt = document.getElementById('vnc-msg-text');
  var screenEl = document.getElementById('vnc-screen');
  var againBtn = document.getElementById('vnc-again');

  var rfb = null;
  var controls = null;
  var connected = false;

  function state(text, color, showOverlay, overlayText){
    pill.textContent = text;
    pill.style.color = color;

    if (showOverlay) {
      msg.style.display = 'flex';
      if (overlayText) { msgTxt.textContent = overlayText; }
    } else {
      msg.style.display = 'none';
    }
  }

  function fail(text){
    connected = false;
    if (controls) controls.disconnected();
    closePaste();
    fullBtn.disabled = true;
    if (wrap.classList.contains('vnc-expanded')) leaveFullscreen();
    state(window.T.disconnected, '#ff6b6b', true, text);
    againBtn.style.display = '';
  }

  // بلیت یک‌بارمصرف است، پس فقط یک بار خوانده می‌شود؛ برای اتصالِ دوباره
  // کاربر به صفحهٔ سرور برمی‌گردد و بلیتِ تازه می‌گیرد.
  fetch(ticketUrl, { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
    .then(function(r){ return r.ok ? r.json() : Promise.reject(r.status); })
    .then(function(d){
      if (!d || !d.ok || !d.url) { return Promise.reject('no-url'); }
      connect(d.url, d.password);
    })
    .catch(function(){
      fail(window.T.err_expired);
    });

  function connect(url, password){
    try {
      rfb = new RFB(screenEl, url, { credentials: { password: password || '' } });
    } catch (e) {
      fail(window.T.err_connect);
      return;
    }

    rfb.scaleViewport = true;
    rfb.resizeSession = false;
    rfb.clipViewport = false;
    rfb.background = '#0b0f14';

    controls = attachConsoleInput(rfb, { needsShift, reviewPaste: openPaste });
    rfb.addEventListener('connect', function(){
      connected = true;
      fullBtn.disabled = false;
      controls.connected();
      state(window.T.connected, '#34d399', false);
      againBtn.style.display = 'none';
    });

    rfb.addEventListener('disconnect', function(e){
      fail(e && e.detail && e.detail.clean
        ? window.T.msg_closed
        : window.T.err_dropped);
    });

    rfb.addEventListener('securityfailure', function(){
      fail(window.T.err_auth);
    });
  }

  document.getElementById('vnc-cad').onclick = async function(){
    if (!controls?.available()) return;
    const question = {{ Illuminate\Support\Js::from(__('console_keys.confirm_cad')) }};
    const ok = window.snConfirm ? await window.snConfirm(question, { danger: true }) : window.confirm(question);
    if (ok && controls.available()) rfb.sendCtrlAltDel();
  };

  /* ───────────── کپیِ آی‌پی ─────────────
   * ⚠️ `navigator.clipboard` در context غیرامن **وجود ندارد**، پس نبودنش
   * نباید خطای جاوااسکریپت بدهد و بقیهٔ صفحه را بخواباند.
   */
  var ipBtn = document.getElementById('vnc-ip');
  if (ipBtn) {
    ipBtn.onclick = function(){
      var ip = ipBtn.getAttribute('data-ip') || '';
      var done = function(){
        ipBtn.classList.add('is-copied');
        setTimeout(function(){ ipBtn.classList.remove('is-copied'); }, 1400);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(ip).then(done, function(){});
      }
    };
  }

  /* ───────────── چسباندنِ متن ─────────────
   * با **تایپِ شبیه‌سازی‌شده**، نه کلیپ‌بوردِ VNC: کلیپ‌بورد به agentِ مهمان
   * نیاز دارد و روی سرورِ تازه‌نصب یا صفحهٔ نجات هیچ agentی نیست — دقیقاً
   * همان‌جایی که کاربر بیشترین نیاز را به چسباندن دارد.
   */
  var pasteBox = document.getElementById('vnc-paste-box');
  var pasteText = document.getElementById('vnc-paste-text');

  function openPaste(text) {
    if (!controls?.available()) return;
    controls.closeKeyboard();
    pasteBox.hidden = false;
    pasteText.value = text;
    if (matchMedia('(pointer:coarse),(max-width:760px)').matches) wrap.classList.add('vnc-editing');
    controls.syncControls();
    pasteText.focus({ preventScroll: true });
  }
  function closePaste(){
    pasteText.value = '';
    pasteBox.hidden = true;
    wrap.classList.remove('vnc-editing');
    controls?.syncControls();
  }
  document.getElementById('vnc-paste').onclick = function(){
    if (pasteBox.hidden) openPaste('');
    else closePaste();
  };
  document.getElementById('vnc-paste-cancel').onclick = closePaste;
  pasteText.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && !pasting) closePaste();
  });

  /* ───────────── چیدمانِ US: کدام کاراکتر Shift می‌خواهد ─────────────
   * 🔴 چرا اصلاً لازم است: سرورِ VNC (QEMU) **خودش Shift را نمی‌زند**. در
   * `key_event` حتی حروفِ A–Z را عمداً به کوچک تبدیل می‌کند و انتظار دارد
   * کلاینت مثلِ یک صفحه‌کلیدِ واقعی، Shift_L را خودش نگه دارد. مرورگر این
   * کار را در تایپِ دستی می‌کند (رویدادِ فیزیکیِ Shift جداگانه می‌رود)، ولی
   * `sendKey` که ما در چسباندن صدا می‌زنیم هیچ مدیفایری نمی‌فرستد.
   *
   * نتیجهٔ نبودش: هر کاراکترِ شیفت‌دار به کلیدِ پایه‌اش می‌افتاد —
   *   $→4 ، _→- ، :→; ، }→] ، G→g
   * که دقیقاً همان چیزی است که مشتری گزارش کرد.
   */
  var SHIFTED = '~!@#$%^&*()_+{}|:"<>?';
  var SHIFT_L = 0xFFE1;              // keysymِ X11 برای Shift چپ

  function needsShift(ch){
    return (ch >= 'A' && ch <= 'Z') || SHIFTED.indexOf(ch) !== -1;
  }

  // ⚠️ دو بار زدنِ «ارسال» نباید دو حلقهٔ موازی بسازد؛ وضعیتِ Shift مشترک است
  // و در‌هم‌رفتنشان یعنی کاراکترهای تصادفیِ بزرگ/کوچک.
  var pasting = false;

  document.getElementById('vnc-paste-send').onclick = function(){
    if (!connected || pasting || pasteBox.hidden) { return; }
    var text = pasteText.value;
    if (!text) { closePaste(); return; }

    var i = 0;
    var chars = Array.from(text);        // نه split('') — تا حروفِ خارج از BMP نشکنند
    var shiftDown = false;
    pasting = true;
    controls.setBusy(true);
    pasteText.readOnly = true;

    // Shift را برای یک **رشتهٔ پیوسته** از کاراکترهای شیفت‌دار نگه می‌داریم،
    // نه تک‌تک: هم پیام‌های کمتری روی سیم می‌رود، هم دقیقاً مثلِ تایپِ آدمی است.
    function shift(on){
      if (on === shiftDown) { return; }
      rfb.sendKey(SHIFT_L, null, on);
      shiftDown = on;
    }

    function finish(){
      shift(false);                      // 🔴 رها نکردنش = Shift گیرکرده در مهمان
      pasting = false;
      pasteText.readOnly = false;
      controls.setBusy(false);
      closePaste();
    }

    /* آهنگِ ارسال: دسته‌های کوچک، با همان نرخِ میانگینِ قبل.
     *
     * ۸ کلید هر ۹۶ms یعنی همان ۸۳ کلید بر ثانیهٔ «یک کلید هر ۱۲ms»، پس
     * فشاری که به صفِ ورودیِ مهمان می‌آید عوض نشده و دستهٔ ۸تایی حاشیهٔ
     * امنی تا ظرفیتِ صفِ PS/2 دارد. دسته‌ای‌بودن فقط تعدادِ تایمرها را
     * کم می‌کند؛ کارِ اصلی را مکثِ پایین انجام می‌دهد.
     *
     * تاریخچه: اول فکر کردم بزرگ‌کردنِ دسته (۳۲/۳۸۴ms) مسئلهٔ تبِ
     * پنهان را حل می‌کند. نکرد: در تستِ زنده شکافِ ۵۰ ثانیه‌ای درآمد و
     * ۴۸۷ کاراکتر می‌شد ربعِ ساعت. با تایمر نمی‌شود با این کلامپ جنگید.
     */
    var CHUNK = 8, GAP = 96;

    (function step(){
      if (!connected) return finish();
      /* 🔴 تبِ پنهان را با تایمر نمی‌شود شکست — می‌ایستیم.
       *
       * کروم در تبِ پنهان setTimeout را به ۱ ثانیه می‌کشد و پس از ۵ دقیقه
       * به ۱ در دقیقه (intensive throttling). در تستِ زنده روی سرورِ هتزنر
       * شکافِ ۵۰ ثانیه‌ای دیدیم. یعنی هر چقدر هم دسته را بزرگ کنیم،
       * یک کلیدِ SSH می‌تواند ربعِ ساعت طول بکشد و تمامِ این مدت نیمهٔ یک
       * دستور روی پرامپتِ سرور معلق بماند.
       *
       * پس به‌جای چکه‌کردن، کار را نگه می‌داریم و دقیقاً وقتی کاربر
       * برمی‌گردد ادامه می‌دهیم. `pasting` هم تا آن لحظه true می‌ماند،
       * پس کلیکِ دوباره دو حلقهٔ درهم‌رفته نمی‌سازد.
       */
      if (document.hidden) {
        shift(false);        // 🔴 Shift نباید در تمامِ مدتِ مکث پایین بماند
        document.addEventListener('visibilitychange', function onVis(){
          document.removeEventListener('visibilitychange', onVis);
          step();            // خودِ step دوباره hidden را می‌سنجد
        });
        return;
      }
      var end = Math.min(i + CHUNK, chars.length);

      for (; i < end; i++) {
        var ch = chars[i];

        if (ch === '\n' || ch === '\r') {
          shift(false);
          rfb.sendKey(0xFF0D, 'Enter');    // keysymِ X11 برای Return
        } else if (ch === '\t') {
          shift(false);
          rfb.sendKey(0xFF09, 'Tab');
        } else {
          shift(needsShift(ch));
          var cp = ch.codePointAt(0);
          // Latin-1 مستقیم؛ بقیه با آفستِ یونیکدِ X11
          rfb.sendKey(cp < 0x100 ? cp : 0x01000000 + cp, null);
        }
      }

      if (i >= chars.length) { return finish(); }
      setTimeout(step, GAP);
    })();
  };

  var wrap = document.getElementById('vnc-wrap');
  var fullBtn = document.getElementById('vnc-full');
  var fullLabel = fullBtn.querySelector('span');

  function fsElement(){
    return document.fullscreenElement || document.webkitFullscreenElement || null;
  }

  function leaveFullscreen(){
    controls?.closeKeyboard();
    if (fsElement() === wrap) {
      (document.exitFullscreen || document.webkitExitFullscreen).call(document);
    } else {
      onFsChange();
    }
  }

  document.getElementById('vnc-leave').onclick = leaveFullscreen;
  fullBtn.onclick = async function(){
    if (wrap.classList.contains('vnc-expanded')) return leaveFullscreen();
    const req = wrap.requestFullscreen || wrap.webkitRequestFullscreen;
    if (req) {
      try { await req.call(wrap); return; } catch (_) { /* use the in-page view */ }
    }
    if (connected) onFsChange(true);
  };

  // بعد از تغییرِ اندازه، noVNC باید دوباره مقیاس بگیرد. `scaleViewport` به
  // resizeِ پنجره گوش می‌دهد، ولی ورود/خروجِ تمام‌صفحه همیشه و همه‌جا آن رویداد
  // را به‌موقع نمی‌دهد؛ پس صریح می‌گوییم. rAF لازم است چون در لحظهٔ رویداد،
  // مرورگر هنوز ابعادِ تازه را اعمال نکرده و مقیاس با اندازهٔ قدیمی حساب می‌شود.
  function rescale(){
    requestAnimationFrame(function(){
      window.dispatchEvent(new Event('resize'));
      if (rfb) { rfb.scaleViewport = false; rfb.scaleViewport = true; }
    });
  }

  function onFsChange(fallback){
    const on = fsElement() === wrap || fallback === true;
    if (!on) controls?.closeKeyboard();
    wrap.classList.toggle('vnc-expanded', on);
    fullLabel.textContent = on ? window.T.btn_exit_fullscreen : window.T.btn_fullscreen;
    rescale();
  }

  document.addEventListener('fullscreenchange', onFsChange);
  document.addEventListener('webkitfullscreenchange', onFsChange);

  // چرخاندنِ گوشی یا تغییرِ اندازهٔ پنجره هم باید کنسول را دوباره جا بیندازد
  window.addEventListener('orientationchange', rescale);

  againBtn.onclick = function(){ window.location.href = reopenUrl; };

  // خروج از صفحه = بستنِ تمیزِ نشست، تا سوکتِ باز روی سرور نمانَد
  window.addEventListener('beforeunload', function(){
    if (rfb) { try { rfb.disconnect(); } catch (e) {} }
  });
})();
</script>
@endsection
