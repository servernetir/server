@extends('layouts.site')
@section('title', $identityCopy['title'])
@section('description', $identityCopy['meta'])
@section('canonical', $pageUrl)
@section('content')
@php
  $idText = $identityCopy;
  $overview = lroute('cloud.index');
  $items = [
      ['name' => __('ui.brand'), 'item' => lroute('home')],
      ['name' => __('order-checks.cloud'), 'item' => $overview],
      ['name' => $idText['link'], 'item' => $pageUrl],
  ];
  $crumbs = [];
  foreach ($items as $i => $item) {
      $crumbs[] = ['@type' => 'ListItem', 'position' => $i + 1] + $item;
  }
  $guideData = [
      '@context' => 'https://schema.org', '@type' => 'WebPage',
      '@id' => $pageUrl.'#guide', 'url' => $pageUrl, 'inLanguage' => app()->getLocale(),
      'name' => $idText['heading'], 'description' => $idText['meta'],
      'breadcrumb' => ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs],
  ];
  $cases = ['standard' => 'usual', 'iran' => 'match', 'gpu' => 'usual', 'dedicated' => 'profile', 'n8n' => 'location'];
@endphp
<script type="application/ld+json" data-identity-schema>{!! json_encode($guideData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_THROW_ON_ERROR) !!}</script>
<div class="sn-id" data-identity-guide>
  <nav class="si-crumbs" aria-label="{{ $idText['link'] }}">
    @foreach($items as $step)
      @if($loop->last)
        <span aria-current="page">{{ $step['name'] }}</span>
      @else
        <a href="{{ $step['item'] }}">{{ $step['name'] }}</a><span aria-hidden="true">/</span>
      @endif
    @endforeach
  </nav>
  <section class="si-cover">
    <div>
      <h1>{{ $idText['heading'] }}</h1>
      <p>{{ $idText['answer'] }}</p>
      <div class="si-actions">
        <a class="si-main" href="#requirements">{{ $idText['compare'] }} ↓</a>
        <a href="{{ $overview }}">{{ __('order-checks.cloud') }}</a>
      </div>
    </div>
    <aside aria-labelledby="si-signup">
      <svg viewBox="0 0 270 72" width="270" height="72" aria-hidden="true" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <g stroke="#5983b8" stroke-dasharray="3 5"><path d="M56 36h48m62 0h46"/></g>
        <g fill="#183965" stroke="#4872a4"><circle cx="30" cy="36" r="26"/><circle cx="135" cy="36" r="26"/><circle cx="240" cy="36" r="26"/></g>
        <g stroke="#addaff"><circle cx="30" cy="30" r="6"/><path d="M18 48c0-13 24-13 24 0"/><rect x="127" y="22" width="16" height="28" rx="3"/><path d="M133 45h4"/><rect x="226" y="26" width="28" height="20" rx="3"/><path d="m227 28 13 10 13-10"/></g>
        <g stroke="#7cf2d4"><circle fill="#114841" cx="254" cy="47" r="9"/><path d="m250 47 3 3 5-6"/></g>
      </svg>
      <h2 id="si-signup">{{ $idText['signup'] }}</h2>
      <ul>
        @foreach(['name', 'phone', 'email'] as $field)
          <li>{{ $idText[$field] }}</li>
        @endforeach
      </ul>
      <p>{{ $idText['sms'] }}</p>
    </aside>
  </section>

  <section id="requirements" class="si-grid" aria-labelledby="si-question">
    <div>
      <h2 id="si-question">{{ $idText['compare'] }}</h2>
      <p>{{ $idText['hint'] }}</p>
      <a class="si-ask" href="{{ lroute('contact') }}">{{ __('order-checks.contact') }} ↗</a>
    </div>
    <div class="si-cases">
      @foreach($cases as $case => $status)
        <details name="si-service" @if($loop->first) open @endif>
          <summary>
            <strong>{{ $idText[$case] }}</strong>
            <span class="si-tag" data-condition="{{ $status }}">{{ $idText[$status] }}</span>
          </summary>
          <div class="si-copy">
            <p>{{ $idText[$case.'_body'] }}</p>
            @if($case === 'standard')
              <div class="si-actions">
                <a href="{{ $overview }}">{{ __('order-checks.cloud') }}</a>
                <a href="{{ lroute('vps.hourly') }}#hourly-calculator">{{ __('order-checks.hourly') }}</a>
              </div>
            @elseif($case === 'gpu')
              <a href="{{ lroute('gpu') }}">{{ __('order-checks.gpu') }}</a>
            @elseif($case === 'n8n' && ($managed = \App\Support\ComputeGuide::destination('n8n')))
              <a href="{{ $managed }}">{{ __('n8n.configure_title') }}</a>
            @else
              <a href="{{ lroute('contact') }}">{{ __('order-checks.contact') }}</a>
            @endif
          </div>
        </details>
      @endforeach
    </div>
  </section>

  @if($regions)
    <section class="si-regions" aria-labelledby="si-regions-title">
      <h2 id="si-regions-title">{{ $idText['places'] }}</h2>
      <p>{{ $idText['caution'] }}</p>
      <div class="si-actions">
        @foreach($regions as $url => $region)
          <a href="{{ $url }}">{{ __('compute-guide.region', ['country' => $region]) }} ↗</a>
        @endforeach
      </div>
    </section>
  @endif
  <div class="si-notes">
    @foreach(['payment', 'privacy', 'review'] as $topic)
      <section>
        <h2>{{ $idText[$topic] }}</h2>
        <p>{{ $idText[$topic.'_body'] }}</p>
        @if($topic === 'payment' && $paymentGuide)
          <a href="{{ $paymentGuide }}">{{ __('crypto-vps.how') }} ↗</a>
        @endif
      </section>
    @endforeach
  </div>
</div>
@endsection
@push('head')
<style>
.sn-id{--accent:#94ddff;width:min(1140px,92%);margin:clamp(20px,4vw,48px) auto 76px;text-align:start;overflow-wrap:anywhere}
[data-theme=light] .sn-id{--accent:#124fa2}
.sn-id *{min-width:0;box-sizing:border-box}
.sn-id h1,.sn-id h2,.sn-id p{margin:0;text-align:start}
.sn-id p{color:var(--muted);font-size:1rem;line-height:1.75;margin-block:10px}
.sn-id h2{font-size:clamp(1.25rem,2.2vw,1.7rem);line-height:1.38;text-wrap:balance}
.sn-id a{color:var(--accent);line-height:1.55;text-underline-offset:.25em;font-weight:600;white-space:normal}
.sn-id a:hover,.sn-id .si-ask{text-decoration:underline}
.sn-id :focus-visible{outline:3px solid #e8a43c;outline-offset:3px}
.si-crumbs,.si-actions{display:flex;align-items:center;gap:8px 16px;flex-wrap:wrap}
.si-crumbs{font-size:.875rem;gap:4px 10px;margin-block-end:20px}
.si-cover,.si-grid{display:grid;align-items:center;grid-template-columns:1.5fr 1fr;gap:clamp(18px,4vw,48px)}
.sn-id .si-cover{--accent:#b9e8ff;color:#fff;border-radius:26px;padding:clamp(20px,4vw,46px);background:radial-gradient(ellipse at 87% 1%,#214d88,transparent 58%),linear-gradient(130deg,#08152d,#112245);border:1px solid #305479}
.si-cover h1{font-size:clamp(2rem,4vw,3.35rem);line-height:1.16;letter-spacing:-.025em;text-wrap:balance;color:#fff}
.si-cover:dir(rtl) h1{letter-spacing:normal;line-height:1.45}
.si-cover p{color:#d2e0fa;margin-block:16px}
.si-actions a,.si-copy a,.si-notes a,.si-ask{display:inline-flex;align-items:center;min-height:44px}
.si-cover .si-main{padding:10px 17px;border-radius:12px;background:#87f4d8;color:#07253b}
.si-cover aside{border-radius:20px;background:#0e2547d9;border:1px solid #5077ab;padding:clamp(16px,2.2vw,26px)}
.si-cover aside h2,.si-notes h2{font-size:1.14rem}
.si-cover svg{display:block;width:100%;height:auto;max-height:72px;margin-block-end:12px}
.si-cover ul{padding-inline-start:20px;margin-block:10px 0;line-height:1.8}
.si-cover li::marker{color:#87f4d8}.si-cover aside p{font-size:.91rem;margin:6px 0 0}
.si-grid{scroll-margin-block-start:120px;grid-template-columns:1fr 1.8fr;align-items:start;margin-block:clamp(30px,5vw,56px)}
.si-cases{display:grid;gap:9px}
.si-cases details,.si-regions,.si-notes section{background:var(--surface);border:1px solid var(--line);border-radius:16px}
.si-cases details[open]{border-color:#308caa;background:linear-gradient(110deg,#3fa9df12,#38d7a306),var(--surface)}
.si-cases summary{list-style:none;display:grid;align-items:center;grid-template-columns:1fr auto 18px;gap:8px 12px;cursor:pointer;padding:18px;line-height:1.5}
.si-cases summary::-webkit-details-marker{display:none}
.si-cases summary::after{content:"";width:9px;height:9px;border-inline-end:2px solid currentColor;border-block-end:2px solid currentColor;transform:rotate(45deg);justify-self:center}
.si-cases:dir(rtl) summary::after{transform:rotate(-45deg)}
.si-cases details[open] summary::after{transform:rotate(225deg)}.si-cases:dir(rtl) details[open] summary::after{transform:rotate(135deg)}
.si-tag{font-size:.84rem;font-weight:650;padding:4px 10px;background:#5592fc22;color:var(--accent);border-radius:9px;max-width:22em}
.si-tag[data-condition=usual]{background:#31cdb023;color:#79ebd0}
[data-theme=light] .si-tag[data-condition=usual]{color:#056852}
.si-copy{padding:0 18px 14px}.si-copy p{margin:0 0 6px}
.si-regions,.si-notes section{padding:clamp(16px,2.4vw,26px)}
.si-regions a{padding:8px 13px;border:1px solid var(--line);border-radius:11px}
.si-notes{margin-block-start:18px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
@media(max-width:850px){.si-cover,.si-grid,.si-notes{grid-template-columns:minmax(0,1fr)}}
@media(max-width:620px){.si-cases summary{grid-template-columns:minmax(0,1fr) 18px;padding:15px}.si-cases summary::after{grid-column:2;grid-row:1/3}.si-tag{grid-column:1;justify-self:start}.si-actions{gap:6px 10px}}
@media(prefers-reduced-motion:no-preference){.si-cases summary::after{transition:transform .18s ease}.si-cases details[open] .si-copy{animation:si-in .18s ease-out}@keyframes si-in{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:none}}}
</style>
@endpush
