@extends('panel.layout')
@section('title', $domain->domain)


@push('head')
<link rel="stylesheet" href="{{ asset_ver('assets/css/workspace-motion.css') }}">
<style>
.sn-domain{--ds-edge:var(--cw-border,var(--line-2));--ds-glass:var(--cw-glass,var(--surface));--ds-tint:color-mix(in srgb,var(--info) 9%,transparent);--ds-gap:clamp(14px,1.35vw,22px);display:grid;grid-template-columns:minmax(0,1fr);gap:var(--ds-gap);width:100%;min-width:0;container:domain / inline-size;color:var(--text);overflow-wrap:anywhere}
.sn-domain :is(h1,h2,p,dl,dd,form,fieldset){margin:0}
.sn-domain :is(section,article,form,fieldset,label,div,select,button){min-width:0}
.sn-domain :is(a,button,summary,select,input):focus-visible{outline:2px solid var(--info);outline-offset:3px}
.sn-domain .pnl-sec,.ds-hero{background:var(--ds-glass);border:1px solid var(--ds-edge);border-radius:20px;scroll-margin-block-start:calc(var(--header-h,68px) + 22px)}
.sn-domain .pnl-sec-h{padding:16px 21px;justify-content:flex-start}
.sn-domain .pnl-sec-b{padding:20px 21px}
.sn-domain .pnl-sec-b>p,.ds-hint{font-size:.84rem;line-height:1.95;color:var(--muted)}
.sn-domain .pnl-sec-b>p+form,.sn-domain .pnl-sec-b>p+a{margin-block-start:16px}
.sn-domain .pnl-btn{white-space:normal;text-align:center;justify-content:center;line-height:1.7;min-height:44px;max-width:100%;font-size:.84rem}
.sn-domain .ds-primary{color:#061e30;background:linear-gradient(112deg,#57b5ff,#4de1da);border-color:transparent;font-weight:800}
.sn-domain .ds-primary:hover{color:#001926;filter:brightness(1.05);box-shadow:0 6px 22px #28c6dc1f}
.sn-domain .ds-action{border-color:color-mix(in srgb,var(--info) 30%,transparent);background:var(--ds-tint);color:var(--text)}
.sn-domain .ds-action:hover{border-color:var(--info)}
.sn-domain :is(select,input:not([type=hidden],[type=checkbox])){width:100%;max-width:100%;min-width:0;box-sizing:border-box;min-height:46px;color:var(--text);background:var(--bg);border:1px solid var(--line-2);border-radius:12px;padding:10px 12px;font:inherit;font-size:.9rem}
.sn-domain select{padding-inline-end:26px}
.sn-domain option{background:var(--surface);color:var(--text)}
.sn-domain input[dir=ltr]{font-family:ui-monospace,monospace;text-align:left;letter-spacing:0}
.sn-domain input::placeholder{color:var(--dim)}
.sn-domain input[type=checkbox]{width:19px;height:19px;vertical-align:middle;accent-color:var(--info)}
.sn-domain .dm-note{margin:0;overflow-wrap:anywhere}
.ds-hero{background:radial-gradient(ellipse at 9% -8%,#15cccd1b,transparent 58%),linear-gradient(130deg,#369afa0b,transparent),var(--surface);overflow:hidden}
[dir=ltr] .ds-hero{background:radial-gradient(ellipse at 94% -8%,#15cccd1b,transparent 58%),var(--surface)}
.ds-overview,.ds-flex,.ds-nav,.ds-controls,.ds-state{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.ds-overview{padding:22px 26px;justify-content:space-between;position:relative;isolation:isolate;flex-wrap:nowrap}
.ds-head{display:grid;gap:12px;flex:1}
.ds-crumbs{font-size:.81rem;gap:9px;color:var(--muted)}
.ds-crumbs a:hover,.ds-nav a:hover{color:var(--info)}
.ds-title{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.ds-title h1{max-width:100%;font:750 clamp(1.45rem,3.35cqi,2.1rem)/1.27 var(--font-disp);letter-spacing:-.02em;overflow-wrap:anywhere;user-select:all;min-width:0}
.ds-title .pnl-pill{display:inline-flex;align-items:center;gap:7px;line-height:1.65}
.ds-title .pnl-pill::before,.ds-state::before{content:"";width:7px;height:7px;background:currentColor;border-radius:50%;flex:none}
.ds-copy{display:inline-flex;align-items:center;justify-content:center;gap:6px;border:1px solid var(--ds-edge);font:inherit;font-size:.76rem;min-height:40px;padding:6px 11px;background:var(--ds-glass);border-radius:12px;color:var(--muted);cursor:pointer}
.ds-copy[hidden]{display:none}
.ds-copy:hover,.ds-copy.done{color:var(--info);border-color:var(--info)}
.ds-globe{width:clamp(155px,21cqi,258px);height:auto;color:var(--info);flex:none}
.ds-nav{gap:7px}
.ds-nav a{min-height:40px;display:inline-flex;align-items:center;justify-content:center;gap:8px;color:var(--text);font-size:.81rem;font-weight:600;line-height:1.7;border:1px solid var(--ds-edge);border-radius:12px;padding:7px 12px;background:var(--ds-glass)}
.ds-nav svg,.ds-copy svg,.ds-icon,.ds-metrics svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;flex:none}
.ds-nav svg,.ds-metrics svg{color:var(--info)}
.ds-metrics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));border-top:1px solid var(--ds-edge);background:color-mix(in srgb,var(--bg) 26%,transparent);padding:19px 0}
.ds-metrics div{padding:2px clamp(13px,2.1cqi,26px);display:grid;align-content:start;gap:8px}
.ds-metrics div+div{border-inline-start:1px solid var(--ds-edge)}
.ds-metrics dt{display:flex;align-items:center;gap:8px;color:var(--muted);font-size:.8rem}
.ds-metrics dd{font-size:clamp(.93rem,1.6cqi,1.06rem);font-weight:750;line-height:1.65}
.ds-metrics small{font-size:.75rem;line-height:1.5;font-weight:550;display:inline-block;color:var(--info)}
.ds-metrics .soon{color:var(--danger)}
.ds-metrics .ds-quote-link{font-size:.83rem;color:var(--info)}
.ds-main{display:grid;grid-template-columns:minmax(0,1.27fr) minmax(0,1fr);gap:var(--ds-gap)}
.ds-icon{box-sizing:content-box;padding:9px;width:21px;height:21px;background:var(--ds-tint);color:var(--info);border-radius:13px}
.ds-fields,.ds-keys,.ds-contacts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.ds-fields label,.ds-keys label,.ds-contacts label{display:grid;gap:7px;align-content:start;font-size:.82rem;color:var(--muted)}
.ds-fields em{font-style:normal;color:var(--danger)}
.ds-fields label:has([aria-invalid=true]) input{border-color:var(--danger)}
.ds-controls{margin-block-start:19px;gap:10px}
.ds-controls .pnl-btn{flex:1 1 auto}
.ds-controls .ds-reset{flex:0 1 auto}
.sn-domain .ds-renew{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.sn-domain .ds-renew select{width:auto;flex:1 1 98px}
.sn-domain .ds-renew .pnl-btn{flex:1 1 auto}
.ds-tax{display:block;color:var(--muted);line-height:1.8;font-size:.75rem;margin-block-start:9px}
.ds-auto{border-top:1px solid var(--ds-edge);padding-top:17px;margin-top:18px;justify-content:space-between;font-size:.83rem}
.ds-state{display:inline-flex;gap:6px;font-size:.8rem;line-height:1.6;padding:5px 10px;border-radius:10px;background:var(--surface-2);color:var(--muted)}
.ds-state.enabled{color:#46dbc0;background:#15b39b18}
html[data-theme=light] .ds-state.enabled{color:#007361}
.ds-security .pnl-sec-b{display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.ds-security .pnl-sec-b>p{flex:1 1 340px}
.ds-security .ds-controls{margin:0}
.sn-domain .ds-security .pnl-sec-b>p+form{margin-top:0}
.ds-security .pnl-sec-h{flex-wrap:wrap}
.ds-lock{font-size:.8rem;margin-inline-start:auto;gap:7px;color:var(--muted)}
.sn-domain details{border:1px solid var(--ds-edge);border-radius:13px;margin-top:10px}
.sn-domain summary{cursor:pointer;line-height:1.7;min-height:44px;padding:11px 14px;font-size:.85rem;font-weight:600}
.sn-domain details[open] summary{border-bottom:1px solid var(--ds-edge);background:var(--ds-tint)}
.ds-keys{border:0;padding:16px;grid-template-columns:repeat(4,minmax(0,1fr))}
.ds-keys .wide,.ds-contacts .pnl-btn{grid-column:1/-1}
.ds-contacts{grid-template-columns:repeat(3,minmax(0,1fr))}
.ds-contacts .pnl-btn{justify-self:start}
@container domain (max-width:850px){
  .ds-main{grid-template-columns:minmax(0,1fr)}
  .ds-metrics{grid-template-columns:repeat(2,minmax(0,1fr));row-gap:16px}
  .ds-metrics div:nth-child(odd){border-inline-start:0}
  .ds-globe{width:128px}
  .ds-keys,.ds-contacts{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@container domain (max-width:580px){
  .ds-overview{padding:18px 15px}
  .ds-head{gap:15px}
  .ds-globe{position:absolute;inset-inline-end:-22px;top:-16px;width:132px;opacity:.13;z-index:-1;pointer-events:none}
  .ds-title h1{flex-basis:100%}
  .ds-title{gap:8px}
  .ds-title .ds-copy{min-height:44px;margin-inline-start:auto;order:3}
  .ds-nav{gap:6px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}
  .ds-nav a{min-height:54px;padding:8px 3px;flex-direction:column;gap:3px;font-size:.75rem;text-align:center}
  .ds-metrics div{padding:0 12px;gap:5px}
  .ds-metrics dt,.ds-metrics .ds-quote-link{font-size:.76rem;gap:5px}
  .ds-metrics dd{font-size:.87rem}
  .ds-metrics small{display:block}
  .sn-domain .pnl-sec-h,.sn-domain .pnl-sec-b{padding:15px}
  .sn-domain .pnl-sec-h h2{font-size:.97rem}
  .sn-domain .pnl-sec-h{gap:9px}
  .sn-domain .pnl-sec-b>p{font-size:.82rem}
  .ds-fields,.ds-keys,.ds-contacts{grid-template-columns:minmax(0,1fr);gap:13px}
  .sn-domain :is(select,input:not([type=hidden],[type=checkbox])){font-size:16px}
  .ds-controls,.ds-controls form,.ds-controls button,.ds-auto form,.ds-auto button,.ds-contacts .pnl-btn,.ds-lock{width:100%}
  .ds-lock{justify-content:space-between}
  .ds-controls .ds-reset{width:auto}
  .ds-controls .ds-primary{width:auto}
  .sn-domain .ds-renew .pnl-btn{width:100%}
}
</style>
@endpush

@section('panel')
@php
  $active = $domain->isActive();
  $expired = $domain->status === 'expired';
  $canRenew = $active && app(\App\Services\Domain\DomainManagement::class)->registered($domain);
  $untilExpiry = $active && $domain->expires_at ? max(0, (int) today()->diffInDays($domain->expires_at->copy()->startOfDay(), false)) : null;
  $status = $active ? ['ok', 'dpg_active'] : ($expired ? ['danger', 'dpg_expired'] :
      ($domain->provision_status === 'manual' ? ['danger', 'dpg_manual'] : ['info', 'dpg_pending']));
@endphp
<div class="sn-domain">
  <header class="ds-hero">
    <div class="ds-overview">
      <div class="ds-head">
        <nav class="ds-crumbs ds-flex" aria-label="{{ __('ui.crumb_domains') }}">
          <a href="{{ lroute('account.home') }}">{{ __('ui.crumb_panel') }}</a><span aria-hidden="true">/</span>
          <a href="{{ lroute('account.domains') }}">{{ __('ui.crumb_domains') }}</a>
        </nav>
        <div class="ds-title">
          <h1 id="ds-name" dir="ltr">{{ $domain->domain }}</h1>
          <button type="button" class="ds-copy" hidden data-copied="{{ __('ui.au_copied') }}" aria-controls="ds-name">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="3"/><path d="M15 5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2"/></svg>
            <span aria-live="polite">{{ __('ui.au_copy') }}</span>
          </button>
          <span class="pnl-pill {{ $status[0] }}">{{ __('ui.'.$status[1]) }}</span>
          @if(data_get($domain->supplier_quote, 'premium') === true)
            <span class="pnl-pill info">{{ __('ui.dsr_premium_pill') }}</span>
          @endif
        </div>
        @if($active)
          <nav class="ds-nav" aria-label="{{ __('ui.dpg_specs_h') }}">
            <a href="#ds-ns"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/><path d="M7 6.5h.2M7 17.5h.2"/></svg>{{ __('ui.dpg_ns_h') }}</a>
            <a href="#ds-renew"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11a9 9 0 1 1 2 7M3 5v6h6M12 7v5l3 2"/></svg>{{ __('ui.dpg_renew_h') }}</a>
            <a href="#ds-security"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l8 3v6q0 7-8 11-8-4-8-11V5zM8 12l3 3 5-6"/></svg>{{ __('ui.dpg_sec_h') }}</a>
          </nav>
        @endif
      </div>
      <svg class="ds-globe" viewBox="0 0 228 144" fill="none" aria-hidden="true">
        <defs>
          <linearGradient id="ds-orbit" x1="0" y1="0" x2="1" y2="1"><stop stop-color="#55e8d0"/><stop offset="1" stop-color="#3697ff"/></linearGradient>
          <radialGradient id="ds-planet" cx=".28" cy=".2" r=".9"><stop stop-color="#48d6e5" stop-opacity=".28"/><stop offset="1" stop-color="#3c74d7" stop-opacity=".06"/></radialGradient>
        </defs>
        <g transform="translate(114 72) rotate(-17)">
          <g stroke="url(#ds-orbit)">
            <ellipse rx="108" ry="28" opacity=".3" stroke-dasharray="4 5"/>
            <g stroke="#70fff1" stroke-linecap="round" stroke-dasharray=".1 99.9">
              <ellipse class="wm-orbit" rx="108" ry="28" pathLength="100" stroke-width="14" opacity=".17"/>
              <ellipse class="wm-orbit" rx="108" ry="28" pathLength="100" stroke-width="6"/>
            </g>
            <circle r="57" fill="url(#ds-planet)" stroke-width="1.8"/>
            <g opacity=".68"><ellipse rx="27" ry="57"/><ellipse rx="47" ry="57"/>
              <path d="M0-57V57M-57 0H57M-51-26Q0-13 51-26M-51 26Q0 13 51 26M-36-44Q0-36 36-44M-36 44Q0 36 36 44"/>
            </g>
            <path d="M-65-17C-121-11-121 13-65 19S103 28 102 2Q102-12 64-16" stroke-width="2"/>
          </g>
          <g fill="#4ddfda"><circle cx="-71" cy="18" r="4"/><circle class="wm-halo" cx="-71" cy="18" r="10" opacity=".15"/><circle cx="27" cy="-21" r="3"/><circle cx="-51" cy="-26" r="3"/></g>
          <circle cx="83" cy="15" r="4" fill="#68abff"/>
        </g>
      </svg>
    </div>
    <dl class="ds-metrics" aria-label="{{ __('ui.dpg_specs_h') }}">
      <div>
        <dt><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4M8 15l3 3 5-5"/></svg>{{ __('ui.dpg_reg_date') }}</dt>
        <dd>{{ $domain->registered_at ? sdate($domain->registered_at) : '—' }}</dd>
      </div>
      <div>
        <dt><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/></svg>{{ __('ui.dpg_exp_date') }}</dt>
        <dd>{{ $domain->expires_at ? sdate($domain->expires_at) : '—' }}
          @if($untilExpiry !== null)
            <small @class(['soon' => $untilExpiry <= 21])>{{ fa_num($untilExpiry) }} {{ __('ui.dmn_days_left') }}</small>
          @endif
        </dd>
      </div>
      <div>
        <dt><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5h18M3 19h18M6 5v2l5 5-5 5v2M18 5v2l-5 5 5 5v2"/></svg>{{ __('ui.dpg_period') }}</dt>
        <dd>{{ fa_num($domain->period_years) }} {{ __('ui.lbl_year') }}</dd>
      </div>
      <div>
        <dt><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="15" rx="3"/><path d="M2 10h20M6 15h4"/></svg>{{ __('ui.dpg_renew_cost') }}</dt>
        <dd>
          @if(($renewUnit ?? 0) > 0){{ cloud_price($renewUnit) }}
          @elseif($canRenew)<a class="ds-quote-link" href="#ds-renew">{{ __('domain-pricing.quote') }}</a>
          @else — @endif
        </dd>
      </div>
    </dl>
  </header>
@if(session('ok'))<div class="dm-note ok" role="status">{{ \App\Support\PanelText::text(session('ok')) }}</div>@endif
@if($errors->any())<div class="dm-note danger" role="alert">{{ \App\Support\PanelText::text($errors->first()) }}</div>@endif

{{-- 🔴 کدِ انتقال فقط **یک بار** و فقط از session نشان داده می‌شود: ذخیره‌اش
     نمی‌کنیم چون کلیدِ مالکیت است و هرکس داشته باشد دامنه را می‌برد. --}}
@if(session('authCode'))
  <div class="dm-note warn" role="status">
    <b>{{ __('ui.dpg_epp_label') }}</b>
    <code dir="ltr" style="user-select:all;font-size:14px">{{ session('authCode') }}</code>
    <br><small>{{ __('ui.dpg_epp_note') }}</small>
  </div>
@endif

{{-- 🔴 سفارشِ انتقال پیامِ خودش را دارد. تا ممیزیِ شهریور ۱۴۰۵ این صفحه به
     ردیفِ انتقال هم می‌گفت «در صف ثبت است» — و بدتر: پیامِ بعد از پرداخت
     می‌گفت «کد انتقال را در همین صفحه وارد کنید» ولی فرمی وجود نداشت.
     مشتری پول داده بود و به بن‌بست می‌خورد. --}}
@if($domain->isTransfer() && ! $domain->isActive() && $domain->status !== 'expired')
  <section class="pnl-sec">
    <div class="pnl-sec-h"><h2>{{ __('ui.dpg_transfer_h') }}</h2></div>
    <div class="pnl-sec-b">
      @if($domain->transfer_status === 'pending' && $transferUnpaid !== null)
        <p style="margin-top:0">{{ __('ui.dpg_transfer_pay') }}</p>
        <a class="pnl-btn" href="{{ lroute('account.invoice', $transferUnpaid) }}">{{ __('ui.dpg_transfer_pay_btn') }}</a>
      @elseif($domain->transfer_status === 'pending')
        <p style="margin-top:0">
          {{ __('ui.dpg_transfer_enter') }}
        </p>
        <form method="post" action="{{ lroute('account.domain.transfer.submit', $domain) }}"
              style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
          @csrf
          <input name="auth_code" dir="ltr" class="pnl-input" style="max-width:280px"
                 aria-label="{{ __('ui.dpg_epp_label') }}" autocomplete="off" placeholder="EPP / Auth Code" required minlength="4">
          <button class="pnl-btn" type="submit">{{ __('ui.dpg_transfer_start_btn') }}</button>
        </form>
        <p style="font-size:12px;color:var(--dim);margin-bottom:0;line-height:2">
          {{ __('ui.dpg_epp_not_stored') }}
        </p>
      @elseif($domain->transfer_status === 'submitted')
        <p style="margin:0">
          {{ __('ui.dpg_transfer_wait') }}
        </p>
      @elseif($domain->transfer_status === 'failed')
        <p style="margin:0">
          {{ __('ui.dpg_transfer_fail') }}
        </p>
      @endif
    </div>
  </section>
@elseif($domain->status === 'expired')
  {{-- 🔴 مسیرِ نجات (redemption) — تا شهریور ۱۴۰۵ دامنهٔ منقضی از پنل غیب
       می‌شد و تنها راهش «تماس با پشتیبانی» بود، دقیقاً در پنجره‌ای که هنوز
       می‌شد نجاتش داد. --}}
  <section class="pnl-sec">
    <div class="pnl-sec-h"><h2>{{ __('ui.dpg_restore_h') }}</h2></div>
    <div class="pnl-sec-b">
      @if($domain->provision_status === 'pending' || $domain->provision_status === 'running')
        <p style="margin:0">{{ __('ui.dpg_restore_paid') }}</p>
      @elseif($domain->provision_status === 'manual')
        <p style="margin:0">{{ __('ui.dpg_restore_manual') }}</p>
      @elseif(app(\App\Services\Domain\DomainManagement::class)->registered($domain))
        <p style="margin-top:0">
          {{ __('domain-pricing.note') }}
          <b>{{ __('ui.dpg_restore_urgent') }}</b>
        </p>
        <form method="post" action="{{ lroute('account.domain.restore', $domain) }}">
          @csrf
          <button class="pnl-btn" type="submit">{{ __('ui.dpg_restore_btn') }}</button>
        </form>
        <p style="font-size:12px;color:var(--dim);margin-bottom:0;line-height:2">
          {{ __('ui.dpg_restore_refund') }}
        </p>
      @else
        <p style="margin:0">{{ __('ui.dpg_restore_contact') }}</p>
      @endif
    </div>
  </section>
@elseif(! $domain->isActive())
  <section class="pnl-sec">
    <div class="pnl-sec-b">
      @if($domain->provision_status === 'manual')
        <p>{{ __('ui.dpg_reg_manual') }}</p>
      @else
        <p>{{ __('ui.dpg_reg_queue') }}</p>
      @endif
    </div>
  </section>
@endif


@if($active)
  <div class="ds-main">
    <section class="pnl-sec" id="ds-ns">
      <div class="pnl-sec-h">
        <svg class="ds-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/><path d="M7 6.5h.2M7 17.5h.2M16 6.5h1M16 17.5h1"/></svg>
        <h2>{{ __('ui.dpg_ns_h') }}</h2>
      </div>
      <div class="pnl-sec-b">
        <p id="ds-ns-help">{{ __('ui.dpg_ns_note') }}</p>
        <form method="post" action="{{ lroute('account.domain.ns', $domain) }}" aria-describedby="ds-ns-help">
          @csrf
          @php($currentNs = $domain->effectiveNameServers())
          <div class="ds-fields">
            @foreach(range(0, isset($currentNs[4]) || old('ns.4') ? 4 : 3) as $i)
              <label for="ns{{ $i }}">
                <span>{{ __('ui.dpg_ns_label') }} {{ fa_num($i + 1) }} @if($i < 2)<em aria-hidden="true">*</em>@endif</span>
                <input id="ns{{ $i }}" name="ns[]" dir="ltr" spellcheck="false" autocapitalize="off" autocomplete="off"
                       maxlength="253" value="{{ old('ns.'.$i, $currentNs[$i] ?? '') }}" @required($i < 2)
                       aria-invalid="{{ $errors->has('ns.'.$i) ? 'true' : 'false' }}"
                       placeholder="{{ $defaultNs[$i] ?? 'ns.example.com' }}">
              </label>
            @endforeach
          </div>
          <div class="ds-controls">
            <button type="submit" class="pnl-btn ds-primary">{{ __('ui.dpg_ns_save') }}</button>
            <button type="reset" class="pnl-btn ds-reset">{{ __('ui.wt_cp_reset') }}</button>
          </div>
        </form>
      </div>
    </section>
    <section class="pnl-sec" id="ds-renew">
      <div class="pnl-sec-h">
        <svg class="ds-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11a9 9 0 1 1 2 7M3 5v6h6M12 7v5l3 2"/></svg>
        <h2>{{ __('ui.dpg_renew_h') }}</h2>
      </div>
      <div class="pnl-sec-b">
        @if($canRenew)
          <p>{{ __('domain-pricing.note') }}</p>
          <form method="post" class="ds-renew" action="{{ lroute('account.domain.renew', $domain) }}">
            @csrf
            <select name="years" aria-label="{{ __('ui.dch_years') }}">
              @foreach(range(1, 5) as $y)
                <option value="{{ $y }}">{{ fa_num($y) }} {{ __('ui.lbl_year') }}</option>
              @endforeach
            </select>
            <button class="pnl-btn ds-action" type="submit">{{ __('domain-pricing.quote') }}</button>
          </form>
          @if(($renewUnit ?? 0) > 0)<small class="ds-tax">{{ __('ui.dpg_tax_note') }}</small>@endif
        @else
          <p>{{ __('ui.dpg_renew_noprice') }}</p>
        @endif
        <div class="ds-auto ds-flex">
          <div class="ds-flex">
            <strong>{{ __('ui.dpg_ar_label') }}</strong>
            <span @class(['ds-state', 'enabled' => $domain->auto_renew])>{{ $domain->auto_renew ? __('ui.lbl_on') : __('ui.lbl_off') }}</span>
          </div>
          <form method="post" action="{{ lroute('account.domain.autorenew', $domain) }}">
            @csrf
            <input type="hidden" name="auto_renew" value="{{ $domain->auto_renew ? 0 : 1 }}">
            <button class="pnl-btn" type="submit">{{ $domain->auto_renew ? __('ui.dpg_ar_off_btn') : __('ui.dpg_ar_on_btn') }}</button>
          </form>
        </div>
      </div>
    </section>
  </div>
  <section class="pnl-sec ds-security" id="ds-security">
    <div class="pnl-sec-h">
      <svg class="ds-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2l8 3v6q0 7-8 11-8-4-8-11V5zM8 12l3 3 5-6"/></svg>
      <h2>{{ __('ui.dpg_sec_h') }}</h2>
      <div class="ds-flex ds-lock">
        {{ __('ui.dpg_cur_status') }}
        <span @class(['ds-state', 'enabled' => $domain->is_locked])>{{ $domain->is_locked ? __('ui.lbl_on') : __('ui.lbl_off') }}</span>
      </div>
    </div>
    <div class="pnl-sec-b">
      <p>{{ __('ui.dpg_lock_note') }}</p>
      <div class="ds-controls">
        <form method="post" action="{{ lroute('account.domain.lock', $domain) }}">
          @csrf
          <input type="hidden" name="lock" value="{{ $domain->is_locked ? 0 : 1 }}">
          <button class="pnl-btn {{ $domain->is_locked ? '' : 'ds-action' }}" type="submit">
            {{ $domain->is_locked ? __('ui.dpg_lock_off_btn') : __('ui.dpg_lock_on_btn') }}
          </button>
        </form>
        @unless($domain->is_locked)
          <form method="post" action="{{ lroute('account.domain.authcode', $domain) }}">
            @csrf
            <button class="pnl-btn" type="submit">{{ __('ui.dpg_get_epp_btn') }}</button>
          </form>
        @endunless
      </div>
    </div>
  </section>
@endif

@include('account.domain-management')
</div>

<script>
(() => {
  const button = document.querySelector('.sn-domain .ds-copy');
  if (!button || !navigator.clipboard?.writeText) return;
  const name = document.getElementById('ds-name');
  const label = button.querySelector('span');
  const original = label.textContent;
  let timeout;
  button.hidden = false;
  button.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(name.textContent.trim());
      clearTimeout(timeout);
      label.textContent = button.dataset.copied;
      button.classList.add('done');
      timeout = setTimeout(() => {
        label.textContent = original;
        button.classList.remove('done');
      }, 1800);
    } catch {
      const selection = window.getSelection();
      if (selection) selection.selectAllChildren(name);
    }
  });
})();
</script>
@endsection
