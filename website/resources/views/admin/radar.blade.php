@extends('admin.layout')
@section('title', __('radar.title'))
@section('nav_radar','on')
@section('head')
<style>
#snr {--fg:#e9f4f6;--sub:#9db1c3;--line:#24364b;--panel:#101d2d;--well:#0b1524;--accent:#59dfd1;--ok:#56deb1;--down:#ff818a;--warn:#ffc271;--unknown:#b0bfd1;--update:#8bbcff;direction:rtl;color:var(--fg);font-size:14px;line-height:1.75;max-width:1450px;margin:0 auto;text-align:right;font-variant-numeric:tabular-nums}
[data-theme=light] #snr {--fg:#102738;--sub:#53687d;--line:#dce5eb;--panel:#fff;--well:#f2f7fa;--accent:#007d78;--ok:#00765c;--down:#b3263c;--warn:#975400;--unknown:#5c7189;--update:#285cc1}
#snr *{box-sizing:border-box}
#snr button,#snr input,#snr select{font:inherit;color:inherit;line-height:1.65}
#snr button,#snr a,#snr select{cursor:pointer;transition:border-color .15s,background .15s}
#snr button{background:none;border:0;text-align:inherit;padding:0}
#snr :focus-visible{outline:2px solid var(--accent);outline-offset:3px}
#snr button:hover,#snr a:hover{color:var(--accent)}
#snr [hidden]{display:none!important}
#snr h2,#snr h3,#snr p,#snr ul{margin:0;padding:0}
#snr .snr-top,#snr .snr-tools,#snr .snr-summary,#snr .snr-mast,#snr .snr-title,#snr .snr-meta,#snr .snr-stats button,#snr .snr-pill,#snr .snr-eventline{display:flex;align-items:center;gap:12px}
#snr .snr-top,#snr .snr-title,#snr .snr-mast,#snr .snr-eventline,#snr .snr-stats button{justify-content:space-between}
#snr .snr-top{margin:0 0 20px;flex-wrap:wrap}
#snr .snr-summary{gap:14px}
#snr .snr-logo{width:53px;height:53px;flex:none}
#snr h2{font-size:24px;line-height:1.55;letter-spacing:-.7px;font-weight:700;color:var(--fg)}
#snr small,#snr .snr-sub{font-size:12px;color:var(--sub)}
#snr .snr-meta{gap:7px;flex-wrap:wrap}
#snr .snr-pill{color:var(--accent);background:color-mix(in srgb,var(--accent) 10%,transparent);padding:4px 11px;border-radius:20px;font-size:12px;gap:7px;white-space:nowrap}
#snr .snr-sync{padding:7px 12px;border:1px solid var(--line);border-radius:9px;font-size:12px}
#snr .snr-stats{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;margin-bottom:16px}
#snr .snr-stats button{padding:13px 15px;border:1px solid var(--line);border-radius:14px;background:var(--panel);gap:8px;flex-wrap:wrap}
#snr .snr-stats button[aria-pressed=true]{border-color:var(--c);box-shadow:inset 0 0 0 1px var(--c);background:color-mix(in srgb,var(--panel),var(--c) 7%)}
#snr .snr-stats strong{font-size:23px;line-height:1.35;color:var(--c)}
#snr .snr-stats span{display:inline-flex;align-items:center;gap:7px;font-size:13px}
#snr .snr-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--c,var(--accent));flex:none}
#snr [data-s=ok]{--c:var(--ok)}#snr [data-s=down]{--c:var(--down)}#snr [data-s=warn]{--c:var(--warn)}#snr [data-s=unknown]{--c:var(--unknown)}#snr [data-s=update]{--c:var(--update)}
#snr .snr-block{border:1px solid var(--line);border-radius:16px;background:var(--panel);min-width:0;overflow:hidden}
#snr .snr-mast{gap:12px;border:1px solid color-mix(in srgb,var(--c) 33%,var(--line));border-radius:14px;background:color-mix(in srgb,var(--c) 7%,var(--panel));padding:15px 19px;margin:0 0 17px}
#snr .snr-mast b{color:var(--c);display:block;font-size:15px}
#snr .snr-mast p{font-size:13px;margin-top:3px}
#snr .snr-mast button{flex:none;color:var(--c);font-size:12px;border:1px solid color-mix(in srgb,var(--c) 44%,transparent);border-radius:10px;padding:7px 12px}
#snr .snr-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(262px,27%);gap:16px;align-items:start}
#snr aside{display:grid;gap:14px;min-width:0}
#snr .snr-title{padding:15px 18px 10px;flex-wrap:wrap;gap:5px}
#snr h3{font-size:16px;color:var(--fg);font-weight:700}
#snr .snr-tools{padding:0 17px 13px;gap:9px;flex-wrap:wrap}
#snr .snr-tools input,#snr .snr-tools select{flex:1;min-width:110px;width:100%;border-radius:9px;border:1px solid var(--line);background:var(--well);padding:8px 11px;font-size:13px;min-height:39px}
#snr .snr-tools input{flex:1.6}
#snr .snr-tools button{border:1px solid var(--line);padding:7px 12px;border-radius:9px;font-size:12px}
#snr .snr-tools button[aria-pressed=true]{border-color:var(--accent);color:var(--accent)}
#snr .snr-cols,#snr .snr-item{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(100px,.8fr) minmax(0,1.5fr) 64px 14px;gap:10px;align-items:center;width:100%;padding:11px 18px}
#snr .snr-cols{padding-block:8px;background:var(--well);color:var(--sub);font-size:12px}
#snr .snr-unit{border-top:1px solid var(--line)}
#snr .snr-item:hover,#snr .snr-item[aria-expanded=true]{background:color-mix(in srgb,var(--accent) 4%,transparent)}
#snr .snr-name b{display:block;color:var(--fg);font-size:13px;font-weight:700;overflow-wrap:anywhere}
#snr .snr-name small{display:block;font-size:11px}
#snr .snr-tag{justify-self:start;display:inline-flex;gap:6px;align-items:center;font-size:12px;color:var(--c);padding:3px 9px;border-radius:8px;background:color-mix(in srgb,var(--c) 10%,transparent);white-space:nowrap}
#snr .snr-tag .snr-dot{width:6px;height:6px}
#snr .snr-measure{font-size:12px;color:var(--fg);overflow-wrap:anywhere;line-height:1.8}
#snr time{color:var(--sub);font-size:12px;white-space:nowrap}
#snr .snr-arr{font-size:19px;color:var(--sub);line-height:1;justify-self:end}
#snr .snr-item[aria-expanded=true] .snr-arr{color:var(--accent)}
#snr .snr-more{padding:12px 18px 16px;font-size:13px;line-height:2;color:var(--sub);background:var(--well)}
#snr .snr-more a{display:inline-block;margin-inline-start:10px;color:var(--accent);text-decoration:none}
#snr .snr-empty{padding:22px;text-align:center;color:var(--sub)}
#snr .snr-aside{padding:2px 17px 14px}
#snr .snr-aside button{display:block;width:100%;padding:10px 0;border-bottom:1px solid var(--line)}
#snr .snr-aside button:last-child{border-bottom:0}
#snr .snr-aside b,#snr .snr-eventline b{font-size:13px;font-weight:600}
#snr .snr-aside span{color:var(--c);font-size:12px}
#snr .snr-aside small{display:block;margin-top:3px;overflow-wrap:anywhere}
#snr .snr-aside p{font-size:12px;line-height:1.95;color:var(--sub);margin-top:7px}
#snr .snr-stream{padding:0 18px 16px}
#snr .snr-stream li{position:relative;list-style:none;padding:7px 15px 10px 0;border-right:1px solid var(--line)}
#snr .snr-stream li:before{content:'';position:absolute;inset:15px -4px auto auto;width:7px;height:7px;border-radius:50%;background:var(--c);box-shadow:0 0 0 3px var(--panel)}
#snr .snr-stream li:last-child{padding-bottom:0;border-color:transparent}
#snr .snr-stream .snr-eventline{flex-wrap:wrap;gap:4px}
#snr .snr-stream small{font-size:11px;display:block}
#snr .snr-stream span{font-size:12px;color:var(--c)}
#snr .snr-footer{color:var(--sub);font-size:12px;line-height:1.9;margin-top:14px}
#snr .snr-stale{border-radius:10px;padding:12px;background:var(--well);border:1px solid var(--warn);color:var(--warn);margin-bottom:14px}
@media(max-width:1250px){#snr .snr-grid{grid-template-columns:1fr}#snr aside{grid-template-columns:1fr 1fr}#snr .snr-stats button{padding:13px 11px}}
@media(max-width:840px){#snr .snr-stats{grid-template-columns:repeat(3,1fr)}#snr .snr-stats button{flex-direction:column;justify-content:center;align-items:start;gap:3px}#snr .snr-cols{display:none}#snr .snr-item{grid-template-columns:minmax(0,1fr) auto 12px;grid-template-areas:"name badge arrow" "measure time arrow";gap:5px 9px;padding:12px 15px}#snr .snr-name{grid-area:name}#snr .snr-item .snr-tag{grid-area:badge;justify-self:end}#snr .snr-measure{grid-area:measure}#snr .snr-item time{grid-area:time;justify-self:end}#snr .snr-arr{grid-area:arrow}#snr .snr-mast{align-items:flex-start;flex-direction:column}#snr aside{grid-template-columns:1fr}}
@media(max-width:540px){#snr h2{font-size:21px}#snr .snr-logo{width:45px;height:45px}#snr .snr-stats{gap:7px}#snr .snr-stats span{font-size:11px;gap:5px}#snr .snr-stats strong{font-size:20px}#snr .snr-stats button{padding:10px 9px}#snr .snr-stats button:first-child{grid-column:span 2;flex-direction:row;justify-content:space-between;align-items:center}#snr .snr-tools input{flex-basis:100%}#snr .snr-mast{padding:13px}#snr .snr-top{gap:9px}#snr .snr-pill{font-size:11px}#snr .snr-tools{padding-inline:13px}#snr .snr-footer{font-size:11px}}
@media(prefers-reduced-motion:reduce){#snr *{transition:none!important}}
#snr .snr-release{display:grid;grid-template-columns:1fr 1.6fr 1.55fr auto;align-items:center;gap:14px;border:1px solid var(--line);border-radius:15px;margin:0 0 17px;padding:14px 18px;background:linear-gradient(112deg,color-mix(in srgb,var(--accent) 6%,var(--panel)),var(--panel) 62%)}
#snr .snr-release b{display:block;color:var(--c,var(--fg));font-size:14px;margin-top:3px;line-height:1.75}
#snr .snr-release b[dir=ltr]{font:700 19px/1.5 Arial,sans-serif;letter-spacing:-.4px;color:var(--accent)}
#snr .snr-release>div+div{border-inline-start:1px solid var(--line);padding-inline-start:20px}
#snr .snr-release button{padding:9px 14px;min-height:44px;background:color-mix(in srgb,var(--accent) 8%,var(--panel));color:var(--accent);border:1px solid color-mix(in srgb,var(--accent) 23%,var(--line));border-radius:10px;font-weight:700;font-size:13px;text-align:center}
#snr .snr-release button:is(:hover,[aria-pressed=true]){border-color:var(--accent)}
#snr .snr-version{display:block;font-size:11px;color:var(--sub)}
#snr .snr-version bdi{direction:ltr;unicode-bidi:isolate;font:700 13px/1.75 Arial,sans-serif;color:var(--fg)}
#snr .snr-version .snr-goal{color:var(--update)}
#snr #snr-services{scroll-margin:80px}
@media(max-width:980px){#snr .snr-release{grid-template-columns:1fr 1fr}#snr .snr-release>div+div{padding-inline-start:0;border:0}}
@media(max-width:620px){#snr .snr-release{grid-template-columns:1fr auto;gap:12px;padding:13px}#snr .snr-release>div:nth-child(2),#snr .snr-release>div:nth-child(3){grid-column:span 2;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:0 6px;border-top:1px solid var(--line);padding-top:7px}#snr .snr-release b{font-size:12px}#snr .snr-release button{grid-column:2;grid-row:1;padding-inline:10px}}
#snr .snr-top,#snr .snr-stats,#snr .snr-mast,#snr .snr-release{margin-bottom:12px}
#snr .snr-stats button,#snr .snr-release,#snr .snr-mast{padding:10px 14px}
#snr .snr-item{padding-block:8px;min-height:48px}
#snr #snr-hermes{color:var(--c);background:var(--well);border-color:var(--line);font-size:13px;text-align:center;direction:ltr}
#snr #snr-moreRows{width:100%;padding:12px;color:var(--accent);text-align:center;border-top:1px solid var(--line);font-size:13px}
@media(min-width:1100px){#snr .snr-release{grid-template-columns:1fr 1.6fr 1.6fr auto auto}}
@media(max-width:1099px){#snr .snr-release{grid-template-columns:repeat(2,minmax(0,1fr))}#snr .snr-release>div+div{padding:0;border:0}#snr .snr-release>div:first-child{grid-column:span 2;display:flex;align-items:center;justify-content:space-between}}
@media(max-width:620px){#snr .snr-release button{padding:6px;font-size:12px}#snr .snr-stats button{padding:8px 4px}}
#snr .pnav{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 16px;padding:5px;border:1px solid var(--line);border-radius:15px;background:var(--well)}
#snr .pnav button,#snr .pswitch button,#snr .pbtn{padding:7px 12px;font-size:12px;border-radius:10px;color:var(--sub);transition:background .16s}
#snr .pnav button{flex-grow:1;text-align:center;white-space:nowrap;min-height:39px}
#snr .pnav button[aria-pressed=true],#snr .pswitch button[aria-pressed=true],#snr .pbtn{background:color-mix(in srgb,var(--accent) 12%,var(--panel));color:var(--accent);box-shadow:inset 0 0 0 1px color-mix(in srgb,var(--accent) 30%,transparent)}
#snr .phead,#snr .phrow,#snr .pswitch{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
#snr .phead,#snr .phrow{justify-content:space-between}
#snr .phead{margin-bottom:13px}
#snr .pswitch{gap:2px;background:var(--well);padding:3px;border-radius:12px}
#snr .pcards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(224px,100%),1fr));gap:12px;margin:0 0 14px}
#snr .pcard,#snr .pbox{border:1px solid var(--line);background:var(--panel);border-radius:16px;padding:16px;min-width:0;overflow-wrap:anywhere}
#snr .pcard{display:flex;flex-direction:column;gap:5px;position:relative;overflow:hidden;background:linear-gradient(120deg,color-mix(in srgb,var(--c,var(--accent)) 7%,var(--panel)),var(--panel) 70%)}
#snr .pcard:before{content:'';position:absolute;inset:18px 0 auto auto;width:3px;height:24px;border-radius:6px;background:var(--c,var(--accent))}
#snr .pcard strong{font:700 25px/1.45 Arial,sans-serif;letter-spacing:-.6px;color:var(--c,var(--fg));text-align:right;direction:ltr}
#snr .pcard b,#snr .pbox b{font-size:13px;color:var(--fg)}#snr .pcard small,#snr .pbox small{line-height:1.9;display:block}
#snr .pcard svg{margin-top:auto}#snr .pbox{margin:0 0 14px;line-height:2;font-size:13px}
#snr .pbox .phrow+.phrow{border-top:1px solid var(--line);padding-top:10px;margin-top:10px}
#snr .pbox svg,#snr .pcard svg{display:block;width:100%;overflow:visible}
#snr .pbar{height:6px;background:var(--line);border-radius:6px;overflow:hidden;margin:6px 0}
#snr .pbar i{display:block;height:100%;background:var(--c,var(--accent));border-radius:6px}
#snr .ptable{width:100%;border-collapse:collapse;font-size:12px;line-height:1.8}
#snr .ptable td,#snr .ptable th{padding:11px 14px;text-align:right;color:var(--fg);border-bottom:1px solid var(--line);background:var(--panel);overflow-wrap:anywhere}
#snr .ptable th{font-weight:500;color:var(--sub);background:var(--well)}
#snr .ptable tr:hover td{background:color-mix(in srgb,var(--accent) 5%,var(--panel))}
#snr .ptable a{color:var(--accent)}
#snr .plist{border:1px solid var(--line);border-radius:14px;overflow:hidden;margin:0 0 14px}
#snr .pfilter{width:min(310px,100%);border:1px solid var(--line);background:var(--well);padding:8px 12px;border-radius:11px;font-size:13px}
#snr .ptext{color:var(--c,var(--accent));font-weight:600}
#snr .pbox p{white-space:pre-line}
#snr .pbox p+small{margin-top:7px}
#snr .pbox select{padding:5px 12px;background:var(--well);border-radius:8px;border:1px solid var(--line)}
#snr .ppair{display:grid;grid-template-columns:1fr 1fr;gap:14px}
#snr .pbox .pswitch button{min-height:34px}
#snr .pbox .pswitch{margin-block:5px}
#snr .phrow span{max-width:100%}
#snr .pstatus{font-size:12px;margin:6px 0 12px;color:var(--warn)}
@media(max-width:760px){#snr .ppair{grid-template-columns:1fr;gap:0}#snr .pnav{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px}#snr .pnav button{padding:7px 2px;font-size:11.5px}#snr .pcards{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}#snr .pcard{padding:11px}#snr .pcard strong{font-size:19px}#snr .pcard b{font-size:12px}#snr .pbox{padding:12px}#snr .ptable,#snr .ptable tbody{display:block}#snr .ptable thead{display:none}#snr .ptable tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));border-bottom:1px solid var(--line);padding:8px;background:var(--panel)}#snr .ptable td{display:block;border:0;padding:4px 8px}#snr .ptable td:before{content:attr(data-label);display:block;color:var(--sub);font-size:11px}#snr .ptable td:first-child{grid-column:span 2;font-weight:700}#snr .ptable td:first-child:before{display:none}#snr .pswitch button{padding:6px 8px}#snr .pfilter{width:100%}}
@media(max-width:760px){#snr .pnav button{min-height:32px;font-size:11px;padding:4px 0}#snr .pnav{gap:2px}#snr .snr-top .snr-summary{display:none}#snr .snr-meta{width:100%;justify-content:space-between}#snr .pcard svg{height:27px!important;margin-block:4px!important}#snr .pcard strong{font-size:17px}#snr .pcard{gap:3px}#snr .pcard small{font-size:11px;line-height:1.55}}
@media(max-width:315px){#snr .pnav{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endsection
@section('content')
<section id="snr" dir="rtl" aria-label="رادار سرورنت">
  <header class="snr-top">
    <div class="snr-summary">
      <svg class="snr-logo" viewBox="0 0 64 64" fill="none" aria-hidden="true">
        <defs><linearGradient id="snr-ray" x2="1" y2="1"><stop stop-color="#20e2c5" stop-opacity=".85"/><stop offset="1" stop-color="#20e2c5" stop-opacity="0"/></linearGradient></defs>
        <circle cx="32" cy="32" r="31" fill="#0c303b"/><g stroke="#47909d" opacity=".72"><circle cx="32" cy="32" r="24"/><circle cx="32" cy="32" r="15"/><circle cx="32" cy="32" r="6"/><path d="M32 6v52M6 32h52"/></g>
        <path d="M32 32L49 15A24 24 0 0 1 54 42Z" fill="url(#snr-ray)"/><path d="M32 32 49 15" stroke="#64ffe5" stroke-width="2" stroke-linecap="round"/>
        <g fill="#80ffec"><circle cx="32" cy="32" r="2.6"/><circle cx="19" cy="40" r="2.9"/><circle cx="47" cy="26" r="2.5"/></g>
      </svg>
      <div><h2>{{ __('radar.title') }}</h2><div class="snr-sub" id="snr-mode"></div></div>
    </div>
    <div class="snr-meta"><span id="snr-when" class="snr-sub"></span><span id="snr-mark" class="snr-pill"></span><button hidden class="snr-sync" type="button" id="snr-refresh">تازه‌سازی</button></div>
  </header>
  <div class="snr-stale" role="alert" id="snr-lag" hidden></div>
  <nav class="pnav" aria-label="بخش‌های رادار" id="snr-nav"></nav>
  <div id="snr-pulse" data-token="{{ csrf_token() }}"></div>
  <nav class="snr-stats" aria-label="فیلتر وضعیت" id="snr-stats"></nav>
  <div id="snr-focus" class="snr-mast" hidden><div><b id="snr-urgent"></b><p id="snr-action"></p></div><button type="button" id="snr-jump">مشاهدهٔ جزئیات</button></div>
  <section class="snr-release" aria-label="خلاصهٔ نسخه‌ها" id="snr-software" hidden>
    <div><small>PHP وب‌سایت</small><b dir="ltr" id="snr-php"></b></div>
    <div><small>دامنه‌های فعال WHM</small><b id="snr-portfolio"></b></div>
    <div><small>پشتیبانی رسمی PHP</small><b id="snr-lifecycle"></b></div>
    <button id="snr-hermes" type="button" hidden></button>
    <button id="snr-versions" type="button" aria-pressed="false">بررسی نسخه‌ها</button>
  </section>
  <div class="snr-grid">
    <div class="snr-block" id="snr-services">
      <div class="snr-title"><h3>وضعیت سرویس‌ها</h3><span class="snr-sub" id="snr-count" aria-live="polite"></span></div>
      <div class="snr-tools">
        <input type="search" id="snr-query" placeholder="جست‌وجوی سرویس، مثلاً رله" aria-label="جست‌وجوی سرویس">
        <select id="snr-group" aria-label="دسته‌بندی سرویس"></select>
        <button type="button" id="snr-issues" aria-pressed="false">نیازمند رسیدگی</button>
        <button type="button" id="snr-clear" hidden>حذف فیلترها</button>
      </div>
      <div class="snr-cols" aria-hidden="true"><span>سرویس</span><span>وضعیت</span><span>نتیجهٔ بررسی</span><span>ساعت</span><span></span></div>
      <div id="snr-list"></div><button hidden id="snr-moreRows" type="button"></button>
    </div>
    <aside aria-label="خلاصهٔ پایش">
      <div class="snr-block">
        <div class="snr-title"><h3>مسیرهای حیاتی</h3></div>
        <div class="snr-aside" id="snr-key"></div>
      </div>
      <div class="snr-block">
        <div class="snr-title"><h3>ارسال هشدار</h3></div>
        <div class="snr-aside" id="snr-alert"></div>
      </div>
      <div class="snr-block">
        <div class="snr-title"><h3>تازه‌ترین رویدادها</h3><small id="snr-events-label"></small></div>
        <ul class="snr-stream" id="snr-stream"></ul>
      </div>
    </aside>
  </div>
  <div class="snr-footer" id="snr-footer"></div>
  <noscript>برای نمایش نتایج رادار جاوااسکریپت مرورگر را فعال کن.</noscript>
</section>
@endsection
@section('scripts')
<script>
(function(data){
'use strict';
const by=id=>document.getElementById('snr-'+id);
const el=(tag,cls='',str='')=>{const x=document.createElement(tag);if(cls)x.className=cls;x.textContent=str;return x};
const f=s=>String(s??'').replace(/[0-9]/g,n=>'۰۱۲۳۴۵۶۷۸۹'[n]);
const normalize=s=>f(s).toLowerCase().replace(/ي/g,'ی').replace(/ك/g,'ک').replace(/[\u200c\s.-]/g,'');
const dt=(s,kind)=>s?new Intl.DateTimeFormat('fa-IR',Object.assign({timeZone:'Asia/Tehran',hourCycle:'h23'},kind==='date'?{day:'numeric',month:'long',hour:'2-digit',minute:'2-digit'}:{hour:'2-digit',minute:'2-digit',second:'2-digit'})).format(new Date(s*1000)):'—';
const statuses={ok:'سالم',down:'اختلال',warn:'هشدار',update:'به‌روزرسانی',unknown:'نامشخص'};
const order=['down','warn','unknown','update','ok'];
const groups={all:'همهٔ بخش‌ها',hardware:'سخت‌افزار',backups:'پشتیبان',clients:'مشتریان',versions:'نسخهٔ نرم‌افزارها',infra:'زیرساخت و رله',edge:'وب و دسترسی',hosting:'هاست و لایسنس',app:'هستهٔ سایت',maintenance:'نسخهٔ پنل و گواهی',alerts:'هشدارها',ops:'فروش و عملیات'};
const links={ops_services:'/admin/services',ops_errors:'/admin/errors',ops_manual_lifecycle:'/admin/services',proxmox:'/admin/fleet',relay:'/admin/exit-infra'};
const offline=data.mode==='snapshot';
let limit=10,lastFilter='',selected='issues',expanded='',urgent='',rows=[],lost=false,busy=false;
for(const [v,t] of Object.entries(groups))by('group').add(new Option(t,v));
const tabs={home:'نمای کلی',nodes:'نود و ظرفیت',metal:'سخت‌افزار',vm:'ماشین‌ها',clients:'مشتریان',net:'شبکه',backup:'پشتیبان',releases:'نسخه‌ها',ai:'آراز و هشدار'};
let page='home',days=1,host='iran',metricKey='cpu',filter='',subset='all',waiting=false,feedback='';
const put=(parent,tag,cls='',str='')=>{let e=el(tag,cls,str);parent.append(e);return e};
const btn=(parent,t,cb,on)=>{let b=put(parent,'button',on==null?'pbtn':'',t);b.type='button';b.onclick=cb;if(on!=null)b.setAttribute('aria-pressed',String(on));return b};
const volume=x=>x==null?'—':(x/1024).toFixed(1)+' GB';
const val=(x,u='')=>x==null?'—':x+u;
const stamp=t=>t?dt(t,'date'):'نامشخص';
const label={iran:'پراکس‌ماکس ایران',core:'برنامه آلمان',relay:'رله آلمان'};
const units={cpu:'پردازنده %',ram:'حافظه %',load:'بار یک دقیقه',t0:'دمای اول °C',t1:'دمای دوم °C',io:'IOPS',rx:'دریافت Kbps',tx:'ارسال Kbps',root:'دیسک ریشه %',pool:'فضای تخصیص ZFS %',lvm:'LVM %',loss:'عدم پاسخ ICMP %',ping:'پینگ ms'};
const box=(root,title)=>{let e=put(root,'div','pbox');if(title)put(e,'h3','',title);return e};
function pair(root,title,info,s){let e=put(root,'div','phrow');put(e,'b','',title);let z=put(e,'span',s?'ptext':'',info);if(s)z.dataset.s=s;return e}
function bar(e,n){if(Number.isFinite(n))put(put(e,'div','pbar'),'i').style.width=Math.max(0,Math.min(100,n))+'%'}
function card(root,title,num,caption,s='ok',click){
 let c=put(root,click?'button':'div','pcard');c.dataset.s=s;
 if(click){c.type='button';c.onclick=click}
 put(c,'b','',title);put(c,'strong','',num);put(c,'small','',caption);return c;
}
function toggle(root,opts,selected,cb){
 let sw=put(root,'div','pswitch');for(let [k,v] of Object.entries(opts))btn(sw,v,()=>cb(k),k==selected)
}
function graph(parent,arr,k,small=false){
 const scale=['pool','lvm','load'].includes(k)?100:1,pts=arr.filter(x=>x[k]!=null);
 if(pts.length<2){if(!small)put(parent,'small','','برای رسم روند به دو بازهٔ دارای نمونه نیاز است.');return}
 const ns='http://www.w3.org/2000/svg',svg=document.createElementNS(ns,'svg'),w=small?240:900,h=small?39:140;
 svg.setAttribute('viewBox','0 0 '+w+' '+h);svg.setAttribute('preserveAspectRatio','none');svg.setAttribute('role','img');svg.setAttribute('aria-label',units[k]);svg.style.height=h+'px';svg.style.marginBlock='10px';parent.append(svg);
 let vals=pts.map(x=>x[k]/scale),high=Math.max(1,...vals),low=Math.max(0,Math.min(...vals)-Math.max(.5,high*.06));high+=Math.max(.5,high*.06);
 const start=pts[0].at,end=pts.at(-1).at;
 const make=(tag,attrs)=>{let a=document.createElementNS(ns,tag);for(let key in attrs)a.setAttribute(key,attrs[key]);svg.append(a);return a};
 if(!small)for(let y of [0,h/2,h])make('line',{x1:0,x2:w,y1:y,y2:y,stroke:'var(--line)','stroke-dasharray':'4 5'});
 let d='',prev;
 for(let [i,p] of pts.entries()){
  let x=(p.at-start)/(end-start)*w,y=h-(vals[i]-low)/(high-low)*h;
  d+=(prev&&p.at-prev<={1:600,7:3600,30:14400}[days]*1.1?'L':'M')+x+' '+y+' ';prev=p.at;
  if(!small){let dot=make('circle',{cx:x,cy:y,r:pts.length<30?4:2,fill:'var(--accent)'});let title=document.createElementNS(ns,'title');title.textContent=stamp(p.at)+' · '+vals[i];dot.append(title)}
 }
 make('path',{d,fill:'none',stroke:'var(--c,var(--accent))','stroke-width':small?2:2.5,'stroke-linecap':'round','stroke-linejoin':'round','vector-effect':'non-scaling-stroke'});
 if(!small){let cap=put(parent,'div','phrow');cap.dir='ltr';for(let t of [stamp(start),'کمینه '+f(Math.min(...vals))+' · بیشینه '+f(Math.max(...vals)),stamp(end)])put(cap,'small','',t)}
}
function openPage(k){
 page=k;filter='';subset='all';feedback='';reset();if(k==='home')selected='issues';if(k==='releases')by('group').value='versions';
 if(k==='net')metricKey='ping';if(k==='nodes')metricKey='cpu';if(k==='home'&&days!==1){days=1;refresh()}
 render()
}
function grid(root,headers,items){
 let t=put(put(root,'div','plist'),'table','ptable'),h=put(put(t,'thead'),'tr');headers.forEach(x=>put(h,'th','',x));
 let body=put(t,'tbody');for(let item of items){
  let r=put(body,'tr');item.forEach((v,i)=>{let td=put(r,'td');td.dataset.label=headers[i];if(typeof v==='function')v(td);else td.textContent=v??'—'})
 }
 if(!items.length)put(root,'small','','موردی در این فیلتر نیست.')
}
const badge=(text,s)=>td=>{put(td,'span','ptext',text).dataset.s=s};
function filterList(root,opts,title,draw){
 const h=put(root,'div','phead'),q=put(h,'input','pfilter');q.type='search';q.value=filter;q.placeholder=title;q.setAttribute('aria-label',title);
 const list=put(root,'div');toggle(h,opts,subset,k=>{subset=k;paint()});
 function run(){list.replaceChildren();draw(list)}q.oninput=()=>{filter=q.value;run()};run()
}
function changeHost(n){host=n;metricKey='cpu';openPage('nodes')}
async function action(op){
 if(waiting)return;
 if(op==='analysis'&&!confirm('تحلیل یک‌باره با مدل آراز از مسیر DeepInfra انجام شود؟ فقط اعداد تجمیعی ارسال می‌شوند و هزینهٔ مصرف مدل دارد.'))return;
 if(op==='notify-on'&&!confirm('هشدارهای تأییدشدهٔ بعدی برای مدیر در بله ارسال شوند؟ صف قدیمی ارسال نخواهد شد.'))return;
 if(op==='notify-off'&&!confirm('اعلان‌های رادار به بله خاموش شوند؟'))return;
 waiting=true;feedback='در حال پردازش…';paint();
 try{
  let res=await fetch('/admin/radar/actions',{method:'POST',credentials:'same-origin',redirect:'error',headers:{'X-CSRF-TOKEN':by('pulse').dataset.token,'Accept':'application/json','Content-Type':'application/json'},body:JSON.stringify({action:op})});
  if(!res.ok)throw Error(res.status);
  let r=await res.json();
  if(op==='analysis')data.pulse.analysis=r;else{data.notify=r.notify;if(r.notify)data.queued=0}
  feedback='انجام شد';
 }catch(e){feedback=e.message==='409'?'نمونه در حال تغییر است. دوباره تلاش کن.':'درخواست تکمیل نشد. اتصال و تنظیمات سرویس را بررسی کن.'}
 waiting=false;render()
}
function paint(){
 const home=page==='home',versions=page==='releases',root=by('pulse'),snapshot=data.pulse||{},stale=lost||data.stale;
 for(const b of by('nav').children)b.setAttribute('aria-pressed',String(page===b.dataset.page));
 by('stats').hidden=!(home||versions);by('focus').hidden=!home||stale||!rows.some(x=>x.state!=='ok');
 by('software').hidden=!versions;by('services').parentElement.hidden=!(home||versions);by('footer').hidden=!(home||versions);
 root.replaceChildren();
 if(stale||!snapshot.nodes){put(root,'div','pstatus','دادهٔ تازه برای این بخش در دسترس نیست.');return}
 const nodes=snapshot.nodes,ir=nodes.iran||{},clients=snapshot.clients,guests=ir.guests||[],series=snapshot.series||{},web=clients?.items?.filter(x=>['whm','plesk'].includes(x.type))||[],heat=rows.find(x=>x.id==='pulse_heat');
 const head=put(root,'div','phead');
 put(head,'h3','',home?'وضعیت لحظه‌ای':tabs[page]);
 if(['nodes','metal','net'].includes(page))toggle(head,{1:'۲۴ ساعت',7:'۷ روز',30:'۳۰ روز'},days,k=>{if(!busy){days=+k;refresh()}});
 else put(head,'small','',home?'نمونه‌گیری هر دقیقه · تهران':page==='clients'?'بررسی وب از آلمان · '+stamp(clients?.at):'آخرین نمونهٔ ایران · '+stamp(ir.at));
 const cards=put(root,'div','pcards');
 if(home){
  for(const [k,name] of Object.entries(label)){
   let a=nodes[k]||{},status=rows.find(r=>r.id==='pulse_'+k)?.state||'unknown';
   if(k==='iran'&&heat&&heat.state!=='ok')status=heat.state;
   let c=card(cards,name,val(a.cpu,'% CPU'),a.at&&a.load!=null&&a.ram!=null?'RAM '+f(a.ram)+'٪ · بار '+f(a.load/100)+(k==='iran'?' · '+f(a.t1??'—')+'°C':''):'نمونه دریافت نشد',status,()=>changeHost(k));
   graph(c,series[k]||[],'cpu',true)
  }
  card(cards,'وب‌سایت مشتریان',clients?web.filter(x=>x.result==='ok').length+' / '+web.length:'—',clients?f(clients.faults)+' نیازمند بررسی · '+f(web.filter(x=>x.result==='redirect').length)+' تغییر مسیر':'در انتظار داده',!clients?'unknown':clients.faults?'warn':'ok',()=>openPage('clients'));
  return
 }
 if(versions){
  const v=rows.filter(x=>x.group==='versions');for(let [s,t] of [['update','نیازمند اقدام'],['warn','نزدیک پایان پشتیبانی'],['unknown','پوشش ناقص'],['ok','به‌روز یا پشتیبانی‌شده']])card(cards,t,f(v.filter(x=>x.state===s).length),'فیلتر بررسی نسخه‌ها',s,()=>{by('group').value='versions';by('query').value='';selectState(s)});
  let p=box(root,'بسته‌های سیستم‌عامل');for(let [k,n] of Object.entries(nodes))pair(p,label[k]+' · '+(n.kernel||'—'),n.apt!=null?f(n.apt)+' بسته · فهرست '+stamp(n.index):'فهرست بسته در دسترس نیست',n.apt?'update':'unknown');
  const packages=Object.entries(nodes).flatMap(([k,n])=>(n.packages||[]).map(([name,a,b])=>[label[k],name,a,b]));
  const services=(ir.services||[]).map(([id,name,v])=>['#'+id,name,v,'—']);
  const detail=put(root,'details','pbox');put(detail,'summary','',f(packages.length)+' بستهٔ قابل ارتقا و '+f(services.length)+' نسخهٔ مهمان · نمایش فهرست');
  put(detail,'small','','نسخه‌های مهمان بر پایه بسته‌های نصب‌شدهٔ منتخب در ماشین‌های داخلی مجازند. «—» یعنی مرجع ارتقا بررسی نشده است.');
  const q=put(detail,'input','pfilter');q.placeholder='جست‌وجوی بسته یا شناسهٔ ماشین';q.setAttribute('aria-label',q.placeholder);
  const target=put(detail,'div');function renderPackages(){target.replaceChildren();grid(target,['منبع','نام بسته','نسخه نصب‌شده','نسخه موجود'],packages.concat(services).filter(r=>normalize(r.join(' ')).includes(normalize(q.value))))}
  detail.ontoggle=()=>{if(detail.open)renderPackages()};q.oninput=renderPackages;
  return
 }
 if(page==='metal'){
  for(let i of [0,1]){
   let t=ir['t'+i],c=card(cards,'پردازنده '+f(i+1),val(t,' °C'),'بار '+f(val(ir['busy'+i],'%'))+' · توان '+f(val(ir['w'+i],' W')),t==null?'unknown':t>=ir['crit'+i]?'down':t>=ir['max'+i]||t>=80?'warn':'ok');
   graph(c,series.iran||[],'t'+i,true);put(c,'small','','هشدار '+val(ir['max'+i],'°')+' · بحرانی '+val(ir['crit'+i],'°')+' · BMC '+val(ir['bmc'+(i+1)],'°'))
  }
  card(cards,'هوای ورودی',val(ir.inlet,' °C'),'شمارندهٔ افت حرارتی '+f(ir.throttle??'—'),ir.inlet==null?'unknown':ir.throttle?'warn':'ok');
  card(cards,'توان دو پاور',ir.ps1!=null&&ir.ps2!=null?ir.ps1+ir.ps2+' W':'—',ir.psu===1?'افزونگی کامل':'افزونگی تأیید نشد',ir.psu===1?'ok':'unknown');
  let group=put(root,'div','ppair'),a=box(group,'سرعت فن‌ها'),b=box(group,'دیسک و پاور');
  for(let i=1;i<=7;i++){let x=ir['fan'+i];pair(a,'فن '+f(i),val(x,'%'),x?'ok':x===0?'down':'unknown');bar(a,x)}
  for(let i=0;i<9;i++){let x=ir['disk'+i];pair(b,i===8?'SSD مستقل':'دیسک '+f(i+1),x===1?'SMART سالم':x===0?'خطا':'نامشخص',x===1?'ok':x===0?'down':'unknown')}
  pair(b,'کنترلر',ir.raid===1?'RAID 1+0 · سطح آرایه':'نامشخص');pair(b,'پاور ۱ / ۲',val(ir.ps1,' W')+' / '+val(ir.ps2,' W'));
  put(b,'small','','سطح RAID از سیستم‌عامل خوانده می‌شود. سلامت کامل کنترلر و وضعیت بازسازی از SMART قابل استنتاج نیست.');
  return
 }
 if(['nodes','net'].includes(page)){
  let n=page==='net'&&host==='core'?'iran':host;
  toggle(head,page==='nodes'?label:{iran:'ایران به آلمان',relay:'آلمان به ایران'},n,k=>{host=k;metricKey=page==='nodes'?'cpu':'ping';paint()});
  let a=nodes[n]||{},hist=series[n]||[];
  if(page==='nodes'){
   for(let [key,title,caption] of [['cpu','پردازنده',val(a.cores,' پردازنده منطقی')],['ram','حافظه',volume(a.mb)],['load','بار یک دقیقه','میانگین صف اجرا'],['io','عملیات دیسک','خواندن و نوشتن در ثانیه']]){
    let v=a[key];let e=card(cards,title,key==='load'&&v!=null?v/100:val(v,['cpu','ram'].includes(key)?'%':''),caption,v==null?'unknown':['cpu','ram'].includes(key)&&v>=90?'warn':'ok',()=>{metricKey=key;paint()});if(['cpu','ram'].includes(key))bar(e,v)
   }
  }else{
   card(cards,'رفت و برگشت',val(a.ping,' ms'),n==='iran'?'مقصد میزبان برنامه':'مقصد هاست ایران',a.ping!=null?'ok':'unknown');
   card(cards,'بی‌پاسخ در ۵ پینگ',val(a.loss,'%'),'نبود پاسخ ICMP به‌تنهایی نشانهٔ قطعی نیست',a.loss==null?'unknown':a.loss?'warn':'ok');
   for(let k of ['rx','tx'])card(cards,k==='rx'?'دریافت':'ارسال',a[k]!=null?(a[k]/1000).toFixed(2)+' Mbps':'—','رابط اصلی نود',a[k]==null?'unknown':'ok')
  }
  let panel=box(root),t=pair(panel,'روند اندازه‌گیری','نمونهٔ نود · '+stamp(a.at)),sel=put(t,'select');sel.setAttribute('aria-label','شاخص نمودار');
  for(let k of (page==='net'?['ping','loss','rx','tx']:Object.keys(units)))if(a[k]!=null||hist.some(p=>p[k]!=null))sel.add(new Option(units[k],k));
  if(Array.from(sel.options).some(o=>o.value===metricKey))sel.value=metricKey;
  sel.onchange=()=>{metricKey=sel.value;paint()};graph(panel,hist,sel.value);
  put(panel,'small','','محدودهٔ واقعی نمونه‌ها از اولین ثبت نمایش داده می‌شود. دما و افت شبکه بیشینه و دیگر شاخص‌ها میانگین هر بازه‌اند.');
  if(page==='net'){
   let z=box(root,'مسیرهای سرویس');for(let x of rows.filter(r=>['relay','ir_site','ir_panel','web','console','monitor'].includes(r.id)))pair(z,x.name,x.metric,x.state);return
  }
  let capacity=box(root,'ظرفیت و پیش‌بینی');
  for(let [k,title] of [['root','ریشه'],['pool','ZFS با رزرو'],['lvm','Local LVM'],['vault','مخزن بکاپ']]){
   if(a[k]==null)continue;let scale=k==='root'?1:100,x=a[k]/scale;
   pair(capacity,title+' · '+x+'%',volume(a[k==='root'?'free':k+'free'])+' آزاد',x>=95?'down':x>=85?'warn':'ok');bar(capacity,x);
   let points=hist.filter(p=>p[k]!=null),first=points[0],last=points.at(-1),span=first?(last.at-first.at)/86400:0;
   let trend=span>=.8&&points.length>=6?(last[k]-first[k])/scale/span:null;
   put(capacity,'small','',trend===null?'برای برآورد، حداقل ۲۰ ساعت داده لازم است.':trend<=0?'رشد خالص مشاهده نشد.':'با همین روند خطی، حدود '+f(Math.ceil((100-x)/trend))+' روز تا تکمیل ظرفیت')
  }
  if(a.zused!=null)pair(capacity,'مصرف فیزیکی ZFS',a.zused+'% · '+(a.zok?'Online':'بررسی شود'));
  put(capacity,'small','','رله و میزبان برنامه ماشین مجازی‌اند. دمای سخت‌افزار فقط از نود فیزیکی ایران دریافت می‌شود.');return
 }

 if(page==='vm'){
  put(head,'small','','نسخهٔ مهمان · '+stamp(ir.osat));
  const real=guests.filter(g=>!g[3]);
  for(let [k,name,arr] of [['on','روشن',real.filter(g=>g[2])],['off','خاموش',real.filter(g=>!g[2])],['lxc','کانتینر',real.filter(g=>g[1])],['image','قالب',guests.filter(g=>g[3])]])card(cards,name,ir.guests?f(arr.length):'—','نمایش فهرست',ir.guests?'ok':'unknown',()=>{filter='';subset=k;paint()});
  filterList(root,{all:'همه',on:'روشن',off:'خاموش',lxc:'کانتینر',image:'قالب'},'شماره ماشین یا نوع',(list)=>{
   const items=guests.filter(x=>({all:true,on:x[2]&&!x[3],off:!x[2]&&!x[3],lxc:x[1]&&!x[3],image:x[3]})[subset]&&normalize([x[0],x[1]?'LXC':'VM'].join(' ')).includes(normalize(filter))).sort((a,b)=>b[4]-a[4]);
   grid(list,['ماشین','وضعیت','CPU','RAM','دیسک تخصیصی','سیستم‌عامل','زمان روشن'],items.map(([id,lxc,on,temp,cpu,mem,ram,cores,up,size])=>[(lxc?'LXC ':'VM ')+id,badge(temp?'قالب':on?'روشن':'خاموش',temp?'unknown':on?'ok':'unknown'),on?cpu+'% · '+cores+' vCPU':'—',on?volume(mem)+' / '+volume(ram):volume(ram),volume(size),ir.os?.[id]||'نامشخص',on?f(Math.floor(up/86400))+' روز و '+f(Math.floor(up%86400/3600))+' ساعت':'—']))
  });
  put(root,'small','','مصرف از پراکس‌ماکس است. خاموش بودن یک ماشین لزوماً خطا نیست. برای مهمان بدون منبع معتبر، نسخه نامشخص می‌ماند.');return
 }
 if(page==='clients'){
  if(!clients){put(root,'small','','فهرست تازه‌ای دریافت نشد.');return}
  const items=clients.items,descs={available:'فعال نزد ارائه‌دهنده',ok:'پاسخ موفق',dns:'بدون A عمومی',cert:'گواهی نامعتبر',tls:'خطای TLS',network:'ارتباط ناموفق',timeout:'پایان مهلت',redirect:'تغییر مسیر',http:'پاسخ غیرعادی',running:'روشن',off:'خاموش',stopped:'متوقف',suspended:'تعلیق',unknown:'بدون نمونه',missing:'تطبیق نشد',pending:'در انتظار',error:'خطا'};
  const site=x=>['whm','plesk'].includes(x.type),fault=x=>(site(x)&&(!['ok','redirect','unknown'].includes(x.result)||x.days<10))||['error','missing'].includes(x.result);
  const state=x=>fault(x)?'warn':['ok','running','available'].includes(x.result)?'ok':'unknown';
  for(let [k,t,v,cap] of [['all','سرویس فعال',items.length,'بدون زیرساخت داخلی'],['web','هاست',web.length,'بررسی HTTPS و DNS'],['issue','نیازمند بررسی',items.filter(fault).length,'نتیجهٔ اولیه، بدون اقدام خودکار'],['unknown','بدون نمونه',items.filter(x=>x.result==='unknown').length,'خارج از پوشش یا داده قدیمی']])card(cards,t,f(v),cap,k==='issue'&&v?'warn':k==='unknown'?'unknown':'ok',()=>{subset=k;filter='';paint()});
  filterList(root,{all:'همه',web:'هاست',cloud:'ابر',issue:'نیازمند بررسی',unknown:'نامشخص'},'شناسه، دامنه، سرویس‌دهنده یا کد HTTP',list=>{
   const match=items.filter(x=>({all:true,web:site(x),cloud:!site(x)&&!['other','hetzner_storage'].includes(x.type),issue:fault(x),unknown:x.result==='unknown'})[subset]&&normalize([x.id,x.type,x.domain,x.http,descs[x.result]].join(' ')).includes(normalize(filter))).sort((a,b)=>Number(fault(b))-Number(fault(a)));
   grid(list,['سرویس','نوع','نتیجه','HTTP','اعتبار TLS','پاسخ اول','بررسی'],match.map(x=>[td=>{let link=put(td,'a','','#'+x.id);link.href='/admin/services/'+x.id+'/history';link.target='_blank';link.rel='noopener';if(x.domain)put(td,'small','',x.domain)},x.type,badge(descs[x.result]||'نامشخص',state(x)),x.http||'—',x.days!=null?f(x.days)+' روز':'—',x.ms?x.ms+' ms':'—',x.at?dt(x.at):'—']))
  });
  put(root,'small','','ستون وب اولین پاسخ مسیر اصلی با TLS معتبر را نشان می‌دهد. مقصد تغییر مسیر و فرایندهای داخلی سایت آزموده نمی‌شوند. وضعیت روشن از موجودی ارائه‌دهنده است و سلامت اپلیکیشن را تضمین نمی‌کند.');return
 }
 if(page==='backup'){
  let old=ir.backup&&data.now-ir.backup>172800;
  card(cards,'آرشیو محلی',val(ir.archives),stamp(ir.backup),!ir.backup?'unknown':old?'warn':'ok');
  card(cards,'برنامهٔ فعال vzdump',val(ir.jobs),'روی پراکس‌ماکس ایران',ir.jobs==null?'unknown':ir.jobs?'ok':'warn');
  card(cards,'مصرف مخزن',ir.vault!=null?ir.vault/100+'%':'—',volume(ir.vaultfree)+' آزاد',ir.vault==null?'unknown':ir.vault>=8500?'warn':'ok');
  let z=box(root,'شواهد پشتیبان‌گیری');
  pair(z,'آخرین اسنپ‌شات SN در ZFS',stamp(ir.snap),!ir.snap?'unknown':data.now-ir.snap>129600?'warn':'ok');
  pair(z,'آخرین آرشیو مستقل محلی',stamp(ir.backup),!ir.backup?'unknown':old?'warn':'ok');
  pair(z,'بررسی ساختار و یکپارچگی VMA',ir.verified==null?'بدون نتیجه':(ir.verified?'موفق · ':'ناموفق · ')+stamp(ir.testat),ir.verified==null?'unknown':ir.verified?'ok':'down');
  pair(z,'استخراج مستقل دیسک‌ها و پیکربندی',ir.restoreAt?f(ir.restoreDisks)+' دیسک · '+stamp(ir.restoreAt):'آزمون تأیید نشده',ir.restoreAt?'ok':'unknown');
  pair(z,'راه‌اندازی آزمایشی ماشین','انجام نشده','unknown');
  put(z,'small','','این گزارش فقط مخزن محلی backups و اسنپ‌شات‌های ثبت‌شده را می‌سنجد. آزمون آرشیو به معنی بازیابی موفق همهٔ ماشین‌ها نیست.');return
 }
 if(page==='ai'){
  let z=box(root,'تحلیل رخدادها');
  let tips=[];
  if(heat&&['down','warn'].includes(heat.state))tips.push('اختلاف دمای دو سوکت را با توان و بار همان لحظه مقایسه کن. فن‌ها، مسیر هوا و تماس هیت‌سینک سوکت گرم‌تر را بررسی کن.');
  if(ir.pool>=8500)tips.push('فضای رزروشدهٔ ZFS را با ظرفیت فیزیکی و رشد اسنپ‌شات‌ها تطبیق بده. پیش از تحویل دیسک بزرگ، ظرفیت قابل تخصیص را بررسی کن.');
  if(ir.jobs===0)tips.push('زمان‌بندی محلی آرشیو فعال نیست. پیش از تغییر نود، تازه بودن نسخهٔ مستقل و امکان بازیابی را بررسی کن.');
  if(clients?.faults)tips.push('برای '+f(clients.faults)+' هاست، DNS و گواهی را از مسیر دوم کنترل کن. پاسخ ۴۰۳ یا ۴۰۴ به تنهایی قطعی میزبان نیست.');
  for(let [i,t] of tips.entries())pair(z,'بررسی '+f(i+1),t,'warn');
  if(!tips.length)put(z,'small','','در قواعد دما، ظرفیت، آرشیو و وب، پیشنهاد تازه‌ای تولید نشد.');
  let ai=box(root,'تحلیل آراز با مدل سرورنت');
  put(ai,'small','','با درخواست مدیر، فقط اعداد تجمیعی به مدل آراز ارسال می‌شود. هیچ عملیاتی روی سرویس‌ها انجام نمی‌شود.');
  if(snapshot.analysis?.text){put(ai,'p','',snapshot.analysis.text);put(ai,'small','','زمان تحلیل · '+stamp(snapshot.analysis.at))}
  btn(ai,'تحلیل نمونهٔ جاری',()=>action('analysis')).disabled=waiting;
  let alert=box(root,'اعلان مدیر در بله');pair(alert,'وضعیت ارسال',data.notify?'فعال':'غیرفعال',data.notify?'ok':'warn');
  put(alert,'small','','فعال‌سازی فقط برای تغییرات تأییدشدهٔ بعدی است. پیام‌های قدیمی صف ارسال نمی‌شوند. مسیر مستقل هشدار ایران جداست.');
  btn(alert,data.notify?'غیرفعال کردن ارسال':'فعال کردن ارسال به مدیر',()=>action(data.notify?'notify-off':'notify-on')).disabled=waiting;
  if(feedback)put(root,'div','pstatus',feedback).setAttribute('role','status');
 }
}
for(let [k,t] of Object.entries(tabs)){let b=btn(by('nav'),t,()=>openPage(k),k===page);b.dataset.page=k}

function selectState(s){
 selected=selected===s?'':s;expanded='';renderRows();
}
function reset(){
 by('query').value='';by('group').value='all';selected='';expanded='';
}
function jump(id){
 if(page!=='home')openPage('home');reset();expanded=id;renderRows();
 const node=Array.from(by('list').querySelectorAll('button')).find(b=>b.dataset.id===id);
 if(node){node.focus({preventScroll:true});node.scrollIntoView({block:'center',behavior:'auto'})}
}
function stats(){
 const roots=by('stats');
 for(const [s,name] of Object.entries(statuses)){
  let b=roots.querySelector('[data-s="'+s+'"]');
  if(!b){
   b=el('button');b.type='button';b.dataset.s=s;
   const label=el('span','',name);label.prepend(el('i','snr-dot'));
   b.append(label,el('strong'));b.onclick=()=>selectState(s);roots.append(b);
  }
  b.lastChild.textContent=f(rows.filter(r=>r.state===s).length);
  b.setAttribute('aria-pressed',String(selected===s));
 }
}
function software(){
 const versions=rows.filter(r=>r.group==='versions');
 by('software').hidden=!versions.length;
 const engine=versions.find(r=>r.id==='iran_hermes'),chip=by('hermes');
 chip.hidden=!engine;
 if(engine){
  chip.dataset.s=engine.state;
  chip.textContent='Hermes '+(engine.installed||'—')+(engine.state==='update'?' → '+engine.target:' · '+(engine.state==='ok'?'به‌روز':statuses[engine.state]));
  chip.title=engine.metric;
  chip.onclick=()=>{reset();by('group').value='versions';by('query').value='Hermes';expanded=engine.id;renderRows()};
 }
 const main=versions.find(r=>r.id==='panels_site')?.installed;
 const binary=versions.find(r=>r.id==='runtime_ea_'+String(main).replace('.','_'))?.installed;
 by('php').textContent=main?'PHP '+(binary||main):'نامشخص';
 by('php').title='شاخهٔ انتخابی WHM و نسخهٔ باینری همان شاخه روی میزبان برنامه';
 const inventory=versions.filter(r=>r.inventory);
 const domains=versions.filter(r=>Number.isInteger(r.domains));
 const sum=(xs,field)=>xs.reduce((t,r)=>t+(field(r)||0),0);
 const total=sum(inventory,r=>r.inventory.active);
 const inherited=sum(inventory,r=>r.inventory.inherited);
 const count=state=>sum(domains.filter(r=>r.state===state),r=>r.domains);
 const complete=inventory.length>0&&domains.length>0&&sum(domains,r=>r.domains)===total&&!sum(inventory,r=>r.inventory.unknown)&&!versions.some(r=>/^panels_\d+$/.test(r.id)&&!r.inventory&&!r.installed);
 by('portfolio').textContent=complete?f(total)+' دامنه · '+f(inherited)+' وابسته به پیش‌فرض':'شمارش کامل نیست';
 by('lifecycle').textContent=complete&&!count('unknown')?f(count('update'))+' پایان‌یافته · '+f(count('warn'))+' نزدیک به پایان':'نیازمند بررسی';
 by('lifecycle').dataset.s=complete&&!count('unknown')?(count('update')?'down':count('warn')?'warn':'ok'):'unknown';
 by('versions').textContent='بررسی نسخه‌ها ('+f(versions.length)+')';
}
function renderRows(){
 stats();
 const q=normalize(by('query').value),group=by('group').value;
 const found=rows.filter(r=>(group==='all'||group===r.group)&&(!selected||(selected==='issues'?r.state!=='ok':r.state===selected))&&(!q||normalize([r.name,r.metric,groups[r.group],r.id,r.installed,r.target].join(' ')).includes(q)));
 by('versions').setAttribute('aria-pressed',String(group==='versions'));
 by('count').textContent=f(found.length)+' از '+f(rows.length)+' بررسی';
 by('clear').hidden=!selected&&!q&&group==='all';
 by('issues').setAttribute('aria-pressed',String(selected==='issues'));
 const root=by('list'),old=root.contains(document.activeElement)?document.activeElement.dataset.id:null;
 root.replaceChildren();
 if(!found.length)root.append(el('div','snr-empty',selected==='issues'&&group==='all'&&!q&&rows.length?'همهٔ بررسی‌ها سالم‌اند.':rows.length?'موردی با این فیلتر پیدا نشد.':'هنوز نمونه‌ای نرسیده است.'));
 const key=JSON.stringify([q,group,selected]);
 if(key!==lastFilter){limit=10;lastFilter=key}
 const shown=Math.max(limit,found.findIndex(r=>r.id===expanded)+1);
 const more=by('moreRows');
 more.hidden=shown>=found.length&&limit<=10;
 more.textContent=shown<found.length?'نمایش موارد بیشتر · '+f(found.length-shown)+' باقی‌مانده':'نمایش خلاصه';
 more.onclick=()=>{limit=shown<found.length?shown+10:10;expanded='';renderRows()};
 for(const r of found.slice(0,shown)){
  const unit=el('div','snr-unit'),b=el('button','snr-item'),name=el('div','snr-name');
  b.type='button';b.dataset.id=r.id;b.dataset.s=r.state;
  const open=r.id===expanded;
  b.setAttribute('aria-expanded',String(open));
  name.append(el('b','',r.name),el('small','',groups[r.group]||r.group));
  const tag=el('span','snr-tag',statuses[r.state]);tag.prepend(el('i','snr-dot'));
  const time=el('time','',dt(r.at));time.dir='ltr';time.title=dt(r.at,'date');
  const metric=el('span','snr-measure',f(r.metric));metric.dir='auto';
  if(r.installed||r.target){
   const v=el('span','snr-version');v.dir='rtl';
   if(r.installed)v.append(el('span','','فعلی '),el('bdi','',r.installed));
   if(r.target&&r.installed!==r.target)v.append(el('span','',r.installed?' · هدف ':'مرجع '),el('bdi','snr-goal',r.target));
   metric.prepend(v);
  }
  b.append(name,tag,metric,time,el('span','snr-arr',open?'⌄':'‹'));unit.append(b);
  b.onclick=()=>{expanded=open?'':r.id;renderRows()};
  if(open){
   const more=el('div','snr-more',r.hint);
   if(r.pending)more.append(el('p','','تغییر وضعیت در انتظار تأیید با نمونهٔ بعدی است.'));
   if(!offline&&links[r.id]){const a=el('a','','مشاهده در پنل ←');a.href=links[r.id];more.append(a)}
   unit.append(more);
  }
  root.append(unit);
  if(old===r.id)b.focus({preventScroll:true});
 }
}
function side(id,list){
 const box=by(id);box.replaceChildren();
 for(const key of list){
  const r=rows.find(x=>x.id===key);if(!r)continue;
  const b=el('button');b.type='button';b.dataset.s=r.state;b.onclick=()=>jump(key);
  const title=el('div','snr-eventline');title.append(el('b','',r.name),el('span','',statuses[r.state]));
  b.append(title,el('small','',f(r.metric)));box.append(b);
 }
}
function render(){
 const stale=lost||data.stale;
 rows=data.rows.map(r=>stale?{...r,state:'unknown',metric:'دادهٔ تازه دریافت نشد',pending:false,inventory:null,domains:null,installed:null,target:null,hint:'در انتظار دریافت نمونهٔ معتبر'}:r);
 const rank=r=>r.id==='pulse_heat'&&['down','warn'].includes(r.state)?-1:r.state==='update'&&r.id==='iran_hermes'?50:r.state==='update'&&r.id==='distribution_storage'?51:r.state==='update'&&r.domains>0?52:order.indexOf(r.state)*50+(['ir_bale','relay','disk','cron','db','web','console'].includes(r.id)?0:r.group==='ops'?10:5);
 rows.sort((a,b)=>rank(a)-rank(b));
 by('mode').textContent=offline?'گزارش ثابت از زیرساخت · فقط برای مدیر':'پنل خصوصی مالک · دریافت خودکار هر ۳۰ ثانیه';
 by('mark').textContent=offline?'پیش‌نمایش':stale?'دادهٔ نامعتبر':'متصل';
 by('refresh').hidden=offline;
 by('when').textContent=dt(data.at,'date')+' · تهران';
 by('lag').hidden=!stale;
 by('lag').textContent=lost?'ارتباط با پنل قطع شده است. وضعیت تا دریافت نمونهٔ معتبر نامشخص می‌ماند.':'نمونهٔ تازه‌ای از رادار دریافت نشده است. اجرای زمان‌بند رادار را بررسی کن.';
 const critical=rows.find(r=>r.state!=='ok');
 by('focus').hidden=!critical||stale;
 if(critical&&!stale){
  urgent=critical.id;const missingBale=urgent==='ir_bale'&&critical.metric.startsWith('بله تنظیم نشده');
  by('focus').dataset.s=critical.state;
  by('urgent').textContent=missingBale?'هشدار مستقل ایران به بله وصل نیست':critical.name+' · '+statuses[critical.state];
  by('action').textContent=missingBale?f(critical.metric.replace('بله تنظیم نشده · ',''))+' مانده است. اگر سرور آلمان کاملاً از دسترس خارج شود، ارسال هشدار از ایران تضمین نمی‌شود.':f(critical.metric);
 }
 side('key',['relay','ir_site','ir_panel','disk']);
 software();
 side('alert',['manager','ir_bale']);
 const sent=data.delivery;
 const delivery=offline?'این گزارش پیامی ارسال نمی‌کند. اتصال ربات مدیر با تحویل موفق پیام تفاوت دارد.':
 (!data.notify?'ارسال خودکار از رادار غیرفعال است.':(!sent?'هنوز ارسال ثبت نشده است.':(sent.ok?'آخرین پیام را بله پذیرفت.':'تحویل آخرین پیام تأیید نشد.')+' '+dt(sent.at,'date')));
 by('alert').append(el('p','',delivery+(!offline&&data.queued?' · '+f(data.queued)+' هشدار در صف':'')));
 by('events-label').textContent=offline?'مسیر ایران':'تغییرات تأییدشده';
 const timeline=by('stream');timeline.replaceChildren();
 for(const ev of data.events.slice(0,4)){
  const li=el('li');li.dataset.s=ev.state;
  const top=el('div','snr-eventline');top.append(el('b','',ev.name),el('span','',ev.state==='ok'?'بازیابی':statuses[ev.state]));
  li.append(top,el('small','',dt(ev.at,'date')+' · '+f(ev.metric)));timeline.append(li);
 }
 if(!data.events.length)timeline.append(el('li','snr-sub','هنوز تغییر تأییدشده‌ای ثبت نشده است.'));
 by('footer').textContent=offline?'این نسخه یک گزارش ثابت است. ساعت هر سطر به وقت تهران است. برای دیدن روش بررسی، روی همان سطر بزن. وضعیت مسیر ایران ممکن است با دسترسی سایر شبکه‌ها متفاوت باشد.':'وضعیت فعلی از آخرین نمونه به دست می‌آید. هشدار اختلال و بازیابی مسیرهای سریع پس از دو نمونه ارسال می‌شود. برای دیدن جزئیات روی هر سطر بزن.';
 const hadFocus=document.activeElement?.classList.contains('pfilter');
 const detailOpen=by('pulse').querySelector('details[open]')&&page==='releases';
 const queryText=detailOpen?by('pulse').querySelector('.pfilter')?.value:'';
 const pos=hadFocus?document.activeElement.selectionStart:0;
 paint();renderRows();
 if(detailOpen&&by('pulse').querySelector('details')){by('pulse').querySelector('.pfilter').value=queryText;by('pulse').querySelector('details').open=true}
 if(hadFocus){let q=by('pulse').querySelector('.pfilter');if(q){q.focus({preventScroll:true});q.setSelectionRange(pos,pos)}}
}
async function refresh(){
 if(offline||busy||document.hidden)return;
 busy=true;by('refresh').disabled=true;
 const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),9000);
 try{
  const res=await fetch('/admin/radar?days='+days,{headers:{Accept:'application/json'},cache:'no-store',credentials:'same-origin',redirect:'error',signal:controller.signal});
  if(res.status===401||res.status===403){location.replace('/admin/login');return}
  if(!res.ok)throw Error('offline');
  const next=await res.json();
  if(next.mode!=='live'||!Array.isArray(next.rows)||!Array.isArray(next.events))throw Error('invalid');
  data=next;lost=false;
 }catch(e){lost=true}
 finally{clearTimeout(timer);busy=false;by('refresh').disabled=false;render()}
}
by('issues').onclick=()=>selectState('issues');
by('versions').onclick=()=>{reset();by('group').value='versions';renderRows();by('services').scrollIntoView({block:'start'})};
by('jump').onclick=()=>jump(urgent);
by('clear').onclick=()=>{reset();renderRows()};
by('query').oninput=()=>{if(selected==='issues'&&by('query').value)selected='';expanded='';renderRows()};
by('group').onchange=()=>{if(selected==='issues')selected='';expanded='';renderRows()};
by('refresh').onclick=refresh;
render();
if(!offline){setInterval(refresh,30000);document.addEventListener('visibilitychange',refresh);window.addEventListener('pageshow',e=>{if(e.persisted)refresh()})}
})({{ \Illuminate\Support\Js::from($radar) }});
</script>
@endsection
