@push('head')
<link rel="stylesheet" href="{{ asset_ver('assets/css/service-workspaces.css') }}">
<style>
.fin.sn-workbench{--sea:#58e6d3;--edge:var(--line-2);--pad:clamp(16px,2.4cqi,30px)}
.fin .pnl-sec{margin:0;border-radius:20px;min-width:0}
.fin .sw-hero .pnl-head{background:radial-gradient(ellipse at 18% 0,#11798966,transparent 58%),linear-gradient(115deg,#0c3049,#101e36);color:white;min-height:180px;padding:var(--pad)}
.fin .sw-hero .sw-title h1{color:#fff}
.fin .sw-hero .sw-intro p,.fin .sw-hero .blog-crumbs a{color:#c3dcec}
.fin .sw-intro .pnl-btn{justify-self:start}
.fin .fin-tabs{display:flex;flex-wrap:wrap;gap:6px;padding:10px;background:var(--surface)}
.fin-tabs a{display:flex;align-items:center;justify-content:center;gap:8px;color:var(--muted);padding:11px 15px;min-height:44px;font-weight:650;font-size:.84rem;text-decoration:none;border-radius:12px}
.fin-tabs a:hover,.fin-tabs a[aria-current]{background:var(--sw-tint);color:var(--info)}
.fin .fin-wallet{padding:var(--pad);background:linear-gradient(120deg,#13c9b40a,transparent 65%),var(--surface)}
.fin-overview{display:grid;grid-template-columns:1.15fr 1fr;gap:var(--pad);align-items:center}
.fin-primary,.fin-run{display:flex;align-items:center;gap:16px}
.fin-primary span,.fin-wallet dt,.fin-details p{color:var(--muted);font-size:.87rem}
.fin-primary strong{display:block;font-size:clamp(1.25rem,2.6cqi,2rem);line-height:1.6;letter-spacing:normal}
.fin-dial{width:clamp(64px,9cqi,96px);aspect-ratio:1;flex:none;border-radius:50%;background:conic-gradient(#1ccdba var(--share),var(--edge) 0);display:grid;place-items:center}
.fin-dial .icon{width:82%;height:82%;box-sizing:border-box;padding:21%;color:var(--info);background:var(--surface);border-radius:50%}
.fin-wallet dl,.fin-wallet dd{margin:0}
.fin-wallet dl>div{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;padding:10px 0}
.fin-wallet dl>div+div{border-top:1px dashed var(--edge)}
.fin-wallet dd{font-weight:750;font-size:.97rem}
.fin-run{margin-top:16px;padding:10px 14px;border-radius:12px;background:var(--sw-tint);font-size:.84rem}
.fin-run b{margin-inline-start:auto;font-size:1.16rem;color:var(--info)}
.fin-details{border-top:1px solid var(--edge);margin-top:16px;padding-top:10px}
.fin-details summary{cursor:pointer;color:var(--info);font-weight:700;font-size:.88rem;padding:6px 0}
.fin-details p{margin:8px 0;line-height:1.9}
.fin-accounts{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:16px}
.fin-accounts:empty{display:none}
.fin-accounts .pnl-sec-h{background:linear-gradient(120deg,var(--sw-tint),transparent);flex-wrap:wrap;gap:8px}
.fin-accounts dd{overflow-wrap:anywhere;white-space:normal}
.fin #add-bank .bank-form{max-width:620px}
.fin .pnl-tw{max-width:100%;overflow-x:auto}
.fin .pnl-table tbody tr:hover{background:var(--sw-tint)}
@media(prefers-reduced-motion:no-preference){
 .fin-float{animation:finlift 5s ease-in-out infinite}
 @keyframes finlift{50%{transform:translateY(-5px)}}
}
@container sw (max-width:680px){
 .fin .fin-overview{grid-template-columns:1fr;gap:8px}
 .fin .fin-tabs a{flex:auto;padding:9px 7px;font-size:.78rem}
 .fin .fin-tabs .icon{display:none}
 .fin .sw-hero .sw-art{width:26%;max-width:114px}
 .fin #bills .pnl-table,.fin #bills tbody{display:block;min-width:0;width:100%}
 .fin #bills thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
 .fin #bills tbody tr{display:grid;grid-template-columns:1fr auto;align-items:center;padding:14px;gap:8px;border-top:1px solid var(--edge)}
 .fin #bills tbody td{white-space:normal!important;padding:0;border:0;text-align:start;min-width:0}
 .fin #bills tbody td:nth-child(2){grid-column:1/-1;grid-row:2}
 .fin #bills tbody td:nth-child(4){grid-column:2;grid-row:1}
 .fin #bills tbody td:last-child{grid-column:1/-1;display:flex;gap:8px;flex-wrap:wrap}
}
</style>
@endpush
<header class="sw-hero">
  <div class="pnl-head">
    <div class="sw-intro">
      <nav class="blog-crumbs"><a href="{{ lroute('account.home') }}">{{ __('workspace.eyebrow') }}</a></nav>
      <div class="sw-title"><h1>{{ $financeTitle }}</h1></div>
      @if($bankTab)
        <p>{{ __('ui.pnl_bank_why') }}</p>
        <a class="pnl-btn primary" href="#add-bank">{{ __('ui.pnl_bank_add') }}</a>
      @else
        <a class="pnl-btn primary" href="{{ lroute('account.topup') }}"><svg class="icon"><use href="#i-plus"/></svg>{{ __('ui.invl_topup') }}</a>
      @endif
    </div>
    <svg class="sw-art" viewBox="0 0 260 155" fill="none" aria-hidden="true">
      <defs>
        <linearGradient id="fin-glass" x2="1" y2="1"><stop stop-color="#29788b"/><stop offset="1" stop-color="#132748"/></linearGradient>
        <linearGradient id="fin-mint" x2="1" y2="1"><stop stop-color="#acfff1"/><stop offset="1" stop-color="#3dc9cc"/></linearGradient>
      </defs>
      <g stroke="#65e5ff" opacity=".55"><ellipse cx="130" cy="82" rx="125" ry="43" transform="rotate(-16 130 82)" stroke-dasharray="3 6"/><path d="M12 52h31l13 13h132l22 21h35M32 113h30l20-20"/></g>
      <g transform="rotate(-12 126 78)">
        <rect x="54" y="23" width="147" height="90" rx="14" fill="url(#fin-mint)"/>
        <path d="M54 46h147" stroke="#154164" stroke-width="12"/>
      </g>
      <g class="fin-float">
        <rect x="58" y="51" width="152" height="88" rx="16" stroke="#8ce7fa" fill="url(#fin-glass)"/>
        <path d="M75 73h48m-48 45h63" stroke="#9de7ff" stroke-width="4" stroke-linecap="round"/>
        <path d="M211 80h-26a15 15 0 0 0 0 30h26z" fill="#15334c" stroke="#67f6df"/>
        <circle cx="185" cy="95" r="5" fill="#65f6dc"/>
        <circle cx="55" cy="109" r="26" fill="#0b394a" stroke="url(#fin-mint)" stroke-width="4"/>
        <path d="M44 110l7 7 15-17" stroke="#75fbe1" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
      </g>
    </svg>
  </div>
  <nav class="fin-tabs" aria-label="{{ $financeTitle }}">
    <a href="{{ lroute('account.invoices') }}" @if(!$bankTab) aria-current="page" @endif><svg class="icon"><use href="#i-coins"/></svg>{{ __('ui.nav_invoices') }}</a>
    <a href="{{ lroute('account.invoices') }}#payments"><svg class="icon"><use href="#i-box"/></svg>{{ $paymentsTitle }}</a>
    <a href="{{ lroute('account.bank') }}" @if($bankTab) aria-current="page" @endif><svg class="icon"><use href="#i-db"/></svg>{{ __('ui.nav_bank') }}</a>
  </nav>
</header>
