{{-- One local inventory projection for the product switcher and account drawer. --}}
@once
<style>
  .server-menu a.sm-metal-auction,.pnl-nav a.sm-metal-auction{
    display:grid;grid-template-columns:40px minmax(0,1fr) 22px;align-items:center;gap:12px;position:relative;
    margin:0 0 12px;padding:10px 14px;min-height:60px;min-width:0;isolation:isolate;overflow:hidden;
    border-radius:14px;border:1px solid #41648b;text-align:start;text-decoration:none;line-height:1.5;
    color:#fff;background:radial-gradient(120px 100px at 8% 0,#0e94a633,transparent),linear-gradient(108deg,#0c263e,#162344 65%,#2a2861);
  }
  .sm-metal-auction::before{content:"";position:absolute;inset-block:0;inset-inline-end:0;width:115px;z-index:-1;pointer-events:none;background:radial-gradient(circle,#7eaeff66 1px,transparent 1.2px) 0 0/9px 9px;mask-image:linear-gradient(90deg,transparent,#000)}
  [dir=rtl] .sm-metal-auction::before,[dir=rtl] .sm-metal-auction .sm-auction-arrow{transform:scaleX(-1)}
  .sm-metal-auction .sm-auction-hammer{display:block;width:40px;height:40px;color:#67ebfa;background:#49dfec12;border:1px solid #67e9fe40;border-radius:12px;padding:5px}
  .sm-metal-auction .sm-auction-label{display:flex;align-items:center;gap:5px 12px;flex-wrap:wrap;min-width:0;justify-content:space-between}
  .sm-metal-auction .sm-auction-label b{color:#fff;font-size:14px;font-weight:750;flex:0 1 auto;min-width:0;white-space:normal;overflow-wrap:anywhere}
  .sm-metal-auction [data-sm-stock]{display:inline-flex;min-width:0;max-width:100%;align-items:center;gap:6px;flex:0 1 auto;line-height:1.5;min-height:24px;font-size:11px;font-weight:600;white-space:normal;color:#9bf5f5;background:#0b374e;border-radius:7px;padding:3px 8px;overflow-wrap:anywhere}
  .sm-metal-auction [data-sm-stock]::before{content:"";width:6px;height:6px;border-radius:50%;background:#63e9d6;box-shadow:0 0 0 3px #63e9d622;flex:none}
  .sm-metal-auction .sm-auction-arrow{width:22px;height:22px;display:block;color:#c2e5ff}
  .server-menu a.sm-metal-auction:is(:hover,:focus-visible),.pnl-nav a.sm-metal-auction:is(:hover,:focus-visible){border-color:#64ecff;color:#fff;background-color:#162f50;box-shadow:0 3px 16px #0a8fb329}
  .server-menu a.sm-metal-auction:focus-visible,.pnl-nav a.sm-metal-auction:focus-visible{outline:2px solid #16b8d4;outline-offset:2px}
  .pnl-nav a.sm-metal-auction{grid-template-columns:30px minmax(0,1fr);gap:8px;padding:9px 10px;margin:2px 0 4px;border-radius:11px}
  .pnl-nav .sm-metal-auction .sm-auction-hammer{width:30px;height:30px;padding:2px;border-radius:9px}
  .pnl-nav .sm-metal-auction .sm-auction-label b{font-size:12px}
  .pnl-nav .sm-metal-auction .sm-auction-arrow{display:none}
  .pnl-nav .sm-metal-auction [data-sm-stock]{font-size:10px;color:#9bf5f5;background:transparent;padding:0 3px;min-height:15px}
  @media(max-width:540px){
    .server-menu a.sm-metal-auction{padding:11px 10px;grid-template-columns:36px minmax(0,1fr) 20px;gap:9px}
    .server-menu .sm-auction-hammer{width:36px;height:36px}
    .server-menu .sm-auction-label{display:grid;justify-content:stretch}
    .server-menu .sm-auction-label b{font-size:13px}
    .server-menu .sm-metal-auction [data-sm-stock]{justify-self:start;padding:0 3px;min-height:17px;background:transparent}
  }
  @media(prefers-reduced-motion:no-preference){
    @keyframes sn-auction-tap{0%,80%,100%{transform:rotate(0)}37%{transform:rotate(14deg)}62%{transform:rotate(-14deg)}}
    .sm-metal-auction .sm-auction-mallet{transform-origin:24px 22px}
    .sm-metal-auction:is(:hover,:focus-visible) .sm-auction-mallet,
    .acc.open .sm-metal-auction .sm-auction-mallet,
    #menu-products.open .mega-pane.active .sm-metal-auction .sm-auction-mallet{animation:sn-auction-tap .8s ease-in-out 1}
  }
</style>
@endonce
@php
  $smAuctionHref = strtolower(request()->getHost()) === 'console.servernet.cloud'
    ? \App\Http\Middleware\ConsoleHost::siteUrl($smAuction['url']) : $smAuction['url'];
@endphp
<a class="sm-metal-auction" href="{{ $smAuctionHref }}">
  <svg class="sm-auction-hammer" aria-hidden="true" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round">
    <path d="M3 28h16m-14 0v-2.5A1.5 1.5 0 0 1 6.5 24h9a1.5 1.5 0 0 1 1.5 1.5V28" fill="#70efff29"/>
    <g class="sm-auction-mallet">
      <g transform="translate(12 12) rotate(41)">
        <rect x="-5" y="-7.5" width="10" height="15" rx="1.5" fill="#70efff29"/>
        <path d="M-6-8h12M-6 8h12M5-1.6h13a1.6 1.6 0 0 1 0 3.2H5"/>
      </g>
    </g>
  </svg>
  <span class="sm-auction-label">
    <b>{{ $smAuction['label'] }}</b>
    @if($smAuction['count'] > 0)
      <span class="sm-metal-count" data-sm-stock>{{ app()->getLocale() === 'fa' ? fa_num($smAuction['count']) : $smAuction['count'] }} {{ $smAuction['units'] }}</span>
    @endif
  </span>
  <svg class="sm-auction-arrow" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h15m-6-6 6 6-6 6"/></svg>
</a>
