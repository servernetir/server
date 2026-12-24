@extends('layouts.site')
@section('title', $copy['title'])
@section('description', $copy['description'])
@section('canonical', $pageUrl)
@section('content')
<script type="application/ld+json" data-compute-service>{!! json_encode(\App\Support\ComputeGuide::service($plans, $pageUrl, $copy), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_THROW_ON_ERROR) !!}</script>
<div class="sn-crypto" data-crypto-vps>
  <div class="sc-hero">
    <div class="sc-intro">
      <a class="sc-back" href="{{ lroute('cloud.index') }}"><span aria-hidden="true">‹</span> {{ $copy['catalog'] }}</a>
      <h1>{{ $copy['heading'] }}</h1>
      <p>{{ $copy['intro'] }}</p>
      <div class="sc-actions">
        <a class="sc-primary" href="#crypto-plans">{{ $copy['plans'] }} <span aria-hidden="true">↓</span></a>
        <a href="#crypto-guide">{{ $copy['how'] }}</a>
      </div>
    </div>
    <aside class="sc-rail">
      <svg class="sc-illustration" viewBox="0 0 308 104" aria-hidden="true" fill="none" stroke-linecap="round" stroke-linejoin="round">
        <defs>
          <linearGradient id="sc-face" x1="0" x2="1" y2="1"><stop stop-color="#4c79fe"/><stop offset="1" stop-color="#272969"/></linearGradient>
          <g id="sc-slab" stroke="#90b5ff"><path d="m0 22 51-21 50 21v11L51 54 0 33Z" fill="#192c67"/><path d="m0 22 51 21 50-21-50-21Z" fill="url(#sc-face)"/><path d="m8 31 16 6.5" stroke="#95ffe0" stroke-width="3"/><path d="m83 34 8-3" stroke-width="3"/></g>
        </defs>
        <path d="M82 52h45l17 16h48M82 52h30l20-20h69" stroke="#7793d6" stroke-dasharray="4 5"/>
        <circle cx="142" cy="32" r="4" fill="#8dffe1"/><circle cx="165" cy="68" r="4" fill="#98c1ff"/>
        <circle cx="48" cy="52" r="35" fill="#0c564e" stroke="#8affda" stroke-width="2"/>
        <circle cx="48" cy="52" r="27" stroke="#5dd8bc"/>
        <path d="M36 42h24M48 43v23" stroke="#c3ffea" stroke-width="6"/><ellipse cx="48" cy="53" rx="18" ry="3" stroke="#c3ffea" stroke-width="2"/>
        <use href="#sc-slab" x="188" y="46"/><use href="#sc-slab" x="188" y="25"/><use href="#sc-slab" x="188" y="4"/>
      </svg>
      <h2>{{ $copy['networks'] }}</h2>
      <div class="sc-chips">
        @forelse($networks as $net)
          <bdi dir="ltr">{{ $net }}</bdi>
        @empty
          <span>{{ $copy['offline'] }}</span>
        @endforelse
      </div>
      <p>{{ $copy['match'] }}</p>
    </aside>
  </div>
  <section id="crypto-plans">
    <div class="sc-head">
      <h2>{{ $copy['compare'] }}</h2>
      <a href="{{ lroute('vps.hourly') }}">{{ $copy['hourly'] }} ↗</a>
    </div>
    <p>{{ $copy['billing'] }}</p>
    <div class="sc-grid">
      @forelse($plans as $plan)
        <article class="sc-plan" id="plan-{{ $plan['country'] }}">
          <h3><span aria-hidden="true">{{ $plan['flag'] }}</span> <bdi>{{ $plan['city'] }}</bdi></h3>
          <div class="sc-country">{{ $plan['country_label'] }} · <bdi>{{ $plan['name'] }}</bdi></div>
          <div class="sc-resources"><bdi>{{ $plan['cpu'] }} vCPU</bdi><bdi>{{ $plan['ram'] }} RAM</bdi><bdi>{{ $plan['disk'] }}</bdi></div>
          @if($plan['setup_label'])
            <small>{{ $copy['setup'] }} <bdi dir="ltr">{{ $plan['setup_label'] }}</bdi></small>
          @endif
          <div class="sc-rates">
            @foreach(['hourly', 'monthly'] as $mode)
              <a href="{{ $plan[$mode.'_url'] }}" data-growth-cta="cloud-store" data-growth-placement="crypto-{{ $mode }}">
                <span>{{ $copy[$mode] }}</span><strong dir="ltr">{{ $plan[$mode.'_label'] }}</strong>
                <span class="sc-order">{{ $copy['select'] }} ↗</span>
              </a>
            @endforeach
          </div>
        </article>
      @empty
        <p>{{ $copy['empty'] }}</p>
      @endforelse
    </div>
    <a class="sc-more" href="{{ lroute('cloud.index') }}">{{ $copy['catalog'] }} ↗</a>
  </section>
  @include('partials.compute-links', ['showServices' => true])
  <section id="crypto-guide">
    <h2>{{ $copy['how'] }}</h2>
    <ol class="sc-grid">
      @foreach(['choose','fund','confirm'] as $step)
        <li><span aria-hidden="true">0{{ $loop->iteration }}</span><h3>{{ $copy[$step] }}</h3><p>{{ $copy[$step.'_body'] }}</p></li>
      @endforeach
    </ol>
    <div class="sc-faq">
      @foreach(['identity','balance','refund'] as $topic)
        <details @if($loop->first) open @endif>
          <summary>{{ $copy[$topic] }}</summary>
          <p>{{ $copy[$topic.'_body'] }}</p>
          @if($topic === 'identity' && ($identityGuide = \App\Http\Controllers\VpsIdentityGuideController::link()))
            <a class="sc-more" data-id-guide-link href="{{ $identityGuide }}">{{ __('vps-identity.link') }} ↗</a>
          @endif
        </details>
      @endforeach
    </div>
    <div class="sc-actions">
      <a class="sc-primary" href="#crypto-plans">{{ $copy['plans'] }} ↑</a>
      <a href="{{ lroute('contact') }}">{{ __('order-checks.contact') }}</a>
    </div>
  </section>
</div>
@endsection
@push('head')
<style>
.sn-crypto{--ink:#94dcff;--wash:rgba(95,150,255,.085);width:min(1140px,92%);margin:clamp(28px,5vw,62px) auto 84px;text-align:start;overflow-wrap:anywhere}
[data-theme=light] .sn-crypto{--ink:#174eae}
.sn-crypto *{box-sizing:border-box;min-width:0}
.sn-crypto h1,.sn-crypto h2,.sn-crypto h3,.sn-crypto p{margin:0;text-align:start}
.sn-crypto h1{font-size:clamp(30px,4.1vw,53px);line-height:1.16;color:#fff;text-wrap:balance;letter-spacing:-.025em;margin-block:16px}
.sn-crypto:dir(rtl) h1{letter-spacing:normal;line-height:1.48}
.sn-crypto h2{font-size:clamp(22px,2.4vw,31px);line-height:1.4;text-wrap:balance}
.sn-crypto h3{font-size:19px;line-height:1.4}
.sn-crypto a{color:var(--ink);font-weight:600;line-height:1.5;text-underline-offset:4px}
.sn-crypto a:hover{text-decoration:underline}
.sn-crypto :focus-visible{outline:3px solid currentColor;outline-offset:4px}
.sn-crypto p{margin-block-start:10px;font-size:16px;line-height:1.75;color:var(--muted);max-width:76ch}
.sn-crypto .sc-hero{--ink:#aee4ff;display:grid;grid-template-columns:1.45fr 1fr;gap:clamp(22px,4vw,60px);align-items:center;color:#fff;background:radial-gradient(ellipse at 92% 10%,#214d91,transparent 58%),linear-gradient(130deg,#08152d,#112245);border:1px solid #264577;border-radius:28px;padding:clamp(20px,4.2vw,55px)}
.sn-crypto .sc-hero p{color:#d2e0fa}
.sc-back span{display:inline-block;font-size:24px;line-height:1;vertical-align:-1px;margin-inline-end:5px}
.sc-back:dir(rtl) span{transform:scaleX(-1)}
.sc-rail{padding:22px;border-radius:20px;border:1px solid #5281bd;background:linear-gradient(140deg,#142c53,#0b1936)}
.sc-illustration{display:block;width:100%;height:auto;max-height:116px;margin-block-end:20px}
.sn-crypto .sc-rail h2{font-size:18px;color:#fff}
.sn-crypto .sc-rail p{font-size:14px}
.sc-actions,.sc-head,.sc-chips,.sc-resources{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.sc-chips,.sc-resources{margin-block-start:14px;gap:6px}
.sc-chips bdi,.sc-resources bdi{font-size:13px;font-weight:600;padding:6px 9px;border-radius:8px;background:var(--wash);white-space:normal}
.sc-chips bdi{color:#affdea;background:#103d49;border:1px solid #286266}
.sc-actions{margin-block-start:24px;gap:10px 24px}
.sc-actions a,.sc-head a,.sc-more{display:inline-flex;align-items:center;justify-content:center;min-height:46px}
.sn-crypto .sc-primary{background:#96f1da;color:#08253a;border-radius:13px;padding:12px 19px;gap:15px}
.sn-crypto .sc-primary:focus-visible{outline-color:#468aff}
.sn-crypto section{margin-block-start:clamp(34px,5vw,60px);scroll-margin-top:106px}
.sc-head{justify-content:space-between}
.sn-crypto .sc-grid{list-style:none;padding:0;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:22px 0 8px}
.sc-plan,.sc-grid li{display:flex;flex-direction:column;align-items:stretch;padding:clamp(17px,2vw,24px);background:var(--surface);border:1px solid var(--line);border-radius:20px}
.sc-country,.sc-plan small{margin-block-start:6px;color:var(--muted);font-size:14px}
.sc-rates{display:grid;grid-template-columns:1fr 1fr;gap:9px;padding-block-start:20px;margin-block-start:auto}
.sn-crypto .sc-rates a{display:flex;flex-direction:column;border-radius:14px;border:1px solid var(--line);padding:11px;color:inherit;font-size:14px}
.sn-crypto .sc-rates a:first-child{background:var(--wash)}
.sn-crypto .sc-rates a:hover{border-color:var(--ink);text-decoration:none}
.sc-rates strong{font-size:clamp(18px,1.8vw,22px);margin-block:3px 12px;text-align:inherit;unicode-bidi:isolate}
.sc-order{color:var(--ink);margin-block-start:auto}
.sc-grid li>span{display:inline-block;align-self:start;font-size:14px;font-weight:700;color:var(--ink);border-radius:12px;background:var(--wash);padding:7px 12px;margin-block-end:14px}
.sn-crypto li p,.sn-crypto details p{font-size:15px}
.sc-faq{margin-block-start:28px}
.sc-faq details{border-bottom:1px solid var(--line);padding-block:5px 13px}
.sc-faq summary{font-weight:650;font-size:17px;cursor:pointer;padding:14px 0;line-height:1.55}
.sn-crypto .sc-faq p{margin-block:0 6px}
@media(max-width:980px){.sn-crypto .sc-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.sn-crypto .sc-hero{grid-template-columns:1fr 1fr}}
@media(max-width:720px){.sn-crypto .sc-hero,.sn-crypto .sc-grid{grid-template-columns:1fr}.sn-crypto .sc-hero{border-radius:19px}.sc-rail{padding:16px}.sc-illustration{max-height:78px;margin-block-end:12px}.sc-actions{gap:7px 18px;font-size:15px}.sc-head{gap:2px}.sn-crypto p{font-size:15px}.sc-rates strong{font-size:20px}}
@media(max-width:350px){.sc-rates{grid-template-columns:1fr}}
</style>
@endpush
