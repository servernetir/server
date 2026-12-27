@push('head')
<link rel="stylesheet" href="/assets/css/site-studio-27.css">
<link rel="preload" as="image" href="/assets/img/sb-haven-27.webp" fetchpriority="high">
@endpush
@php
  $siteStudio = 'https://studio.servernet.cloud/';
  $hostingLink = lroute('hosting','linux');
  $domainLink = lroute('domain.search');
  $dataGraph = [
      '@context'=>'https://schema.org',
      '@graph'=>[
          ['@type'=>'Service','name'=>$b['eyebrow'],'description'=>$b['description'],
            'url'=>url()->current(),'provider'=>['@type'=>'Organization','name'=>'ServerNet','url'=>'https://servernet.cloud/']],
          ['@type'=>'FAQPage','name'=>$b['qr'],'inLanguage'=>app()->getLocale(),
            'mainEntity'=>array_map(fn ($n)=>['@type'=>'Question','name'=>$b['q'.$n],
                'acceptedAnswer'=>['@type'=>'Answer','text'=>$b['a'.$n]]],range(1,4))],
      ]
  ];
@endphp
<script type="application/ld+json">@json($dataGraph)</script>
<div id="snb" data-demo="0">
  <svg xmlns="http://www.w3.org/2000/svg" class="sb-def" aria-hidden="true" width="0" height="0">
    <symbol id="sb-flare" viewBox="0 0 32 32"><path d="M14 2C15.7 12.1 17 14 27 16C17.7 17.7 16 19.7 14 30C12 19.8 10.5 18 1 16C10.4 14 12.3 12.2 14 2Z" stroke="none" fill="currentColor"/><path d="M25 0Q25.8 5.3 31 6Q26 6.8 25 12Q24.2 6.8 19 6Q24 5.1 25 0Z" stroke="none" fill="currentColor"/></symbol>
    <symbol id="sb-arrow" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></symbol>
    <symbol id="sb-full" viewBox="0 0 24 24"><path d="M4 9V4h5m6 0h5v5m0 6v5h-5M9 20H4v-5"/></symbol>
    <symbol id="sb-edit" viewBox="0 0 24 24"><path d="M13 5H6a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3v-7M9 15l1-4 8-8a2 2 0 0 1 3 3l-8 8zM16 5l3 3"/></symbol>
    <symbol id="sb-cabin" viewBox="0 0 24 24"><path d="m2 12 10-9 10 9m-18-1v10h16V11m-11 9v-7h6v7"/></symbol>
    <symbol id="sb-coffee" viewBox="0 0 24 24"><path d="M3 8h14v6a6 6 0 0 1-6 6H9a6 6 0 0 1-6-6zM17 9h2a3 3 0 0 1 0 6h-2M5 3v2m5-3v3m5-2v2"/></symbol>
    <symbol id="sb-art" viewBox="0 0 24 24"><path d="M3 3h18v18H3z"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-4-10 10"/></symbol>
    <symbol id="sb-mouse" viewBox="0 0 24 24"><rect x="6" y="2" width="12" height="20" rx="6"/><path d="M12 7v3"/></symbol>
  </svg>
  <section class="sb-hero" aria-labelledby="sb-title">
    <div class="sb-sky" aria-hidden="true">
      <svg viewBox="0 0 1600 880" preserveAspectRatio="none" width="100%" height="100%">
        <defs>
          <linearGradient id="sb-aurora"><stop stop-color="#69e7fc"/><stop offset=".39" stop-color="#6e66ff"/><stop offset=".62" stop-color="#3e72ff"/><stop offset="1" stop-color="#30eddd"/></linearGradient>
          <linearGradient id="sb-shade" x2="0" y2="1"><stop stop-color="#0b1c51" stop-opacity="0"/><stop offset=".6" stop-color="#135b92" stop-opacity=".09"/><stop offset="1" stop-color="#070e1d"/></linearGradient>
        </defs>
        <g id="sb-stars"></g>
        <path d="M-5 310Q445 1090 965 653T1625 518V900H-5Z" fill="url(#sb-shade)"/>
        <g id="sb-ribbon" fill="none" stroke="url(#sb-aurora)"></g>
      </svg>
    </div>
    <div class="sb-inner">
      <div class="sb-pitch">
        <div class="sb-label"><svg><use href="#sb-flare"/></svg>{{ $b['eyebrow'] }}</div>
        <h1 id="sb-title"><span>{{ $b['h1'] }}</span> <strong>{{ $b['h2'] }}</strong></h1>
        <p>{{ $b['body'] }}</p>
        <div class="sb-actions">
          <a href="{{ $siteStudio }}" class="sb-btn sb-go" data-sb-link="studio">{{ $b['primary'] }} <svg class="sb-arr"><use href="#sb-arrow"/></svg></a>
          <a href="#sb-start" class="sb-btn sb-buy">{{ $b['secondary'] }}</a>
        </div>
        <div class="sb-sure"><svg><use href="#i-check"/></svg>{{ $b['integrations'] }}</div>
      </div>
      <div class="sb-show" role="group" aria-label="{{ $b['demo'] }}">
        <div class="sb-stage" id="sb-stage">
          <div class="sb-studio">
            <div class="sb-tools">
              <span class="sb-logo" dir="ltr" lang="en"><svg><use href="#sb-flare"/></svg>ServerNet <span>Studio</span></span>
              <div class="sb-device">
                <button type="button" data-screen="wide" aria-pressed="true" title="{{ $b['desktop'] }}" aria-label="{{ $b['desktop'] }}"><svg><use href="#i-monitor"/></svg></button>
                <button type="button" data-screen="phone" aria-pressed="false" title="{{ $b['mobile'] }}" aria-label="{{ $b['mobile'] }}"><svg><use href="#i-smartphone"/></svg></button>
              </div>
              <button type="button" class="sb-max" title="{{ $b['open'] }}" aria-label="{{ $b['open'] }}" aria-haspopup="dialog"><svg><use href="#sb-full"/></svg></button>
            </div>
            <div class="sb-screen">
              <div class="sb-site">
                <img class="sb-shot sb-lodge" width="1312" height="738" src="/assets/img/sb-haven-27.webp" alt="{{ $b['demos'][0][6] }}" fetchpriority="high">
                <img class="sb-shot sb-espresso" width="1536" height="1024" data-src="/assets/img/studio-coffee-campaign.webp" alt="{{ $b['demos'][1][6] }}" hidden>
                <svg class="sb-orbit" viewBox="0 0 460 400" role="img" aria-label="{{ $b['demos'][2][6] }}" hidden>
                  <defs><linearGradient id="sb-ring" gradientTransform="rotate(35 .5 .5)"><stop stop-color="#fae7ff"/><stop offset=".27" stop-color="#ffaedb"/><stop offset=".52" stop-color="#b090ff"/><stop offset=".76" stop-color="#4950fc"/><stop offset="1" stop-color="#ff8738"/></linearGradient></defs>
                  <g id="sb-loop" fill="none" stroke="url(#sb-ring)" stroke-width="2.6"></g>
                </svg>
                <div class="sb-site-head" dir="ltr">
                  <span class="sb-brand"><svg viewBox="0 0 42 30"><path d="m1 27 14-24 14 24H1Zm15 0L29 7l12 20H16Z"/></svg><span>PANĀH</span></span>
                  <span class="sb-mark" dir="auto">{{ $b['demo'] }}</span>
                </div>
                <div class="sb-site-intro">
                  <div class="sb-site-name" aria-live="polite"><span>{{ $b['demos'][0][2] }}</span><span>{{ $b['demos'][0][3] }}</span></div>
                  <p class="sb-detail" hidden></p>
                  <button type="button" class="sb-more" data-prev="{{ $b['previous'] }}" aria-expanded="false"><span>{{ $b['demos'][0][4] }}</span><svg class="sb-arr"><use href="#sb-arrow"/></svg></button>
                </div>
                <div class="sb-progress" aria-hidden="true"><i></i><i></i><i></i></div>
              </div>
            </div>
            <div class="sb-request">
              <svg><use href="#i-message"/></svg>
              <p>{{ $b['demos'][0][1] }}</p>
              <a href="#sb-compose" title="{{ $b['edit'] }}" aria-label="{{ $b['edit'] }}"><svg><use href="#sb-edit"/></svg></a>
            </div>
          </div>
          <div class="sb-nav" role="group" aria-label="{{ $b['examples'] }}">
            <button type="button" data-example="0" aria-pressed="true"><svg><use href="#sb-cabin"/></svg>{{ $b['demos'][0][0] }}</button>
            <button type="button" data-example="1" aria-pressed="false"><svg><use href="#sb-coffee"/></svg>{{ $b['demos'][1][0] }}</button>
            <button type="button" data-example="2" aria-pressed="false"><svg><use href="#sb-art"/></svg>{{ $b['demos'][2][0] }}</button>
          </div>
        </div>
        <dialog class="sb-zoom" aria-label="{{ $b['demo'] }}"><button type="button" class="sb-close" aria-label="{{ $b['close'] }}"><svg><use href="#i-x"/></svg></button></dialog>
      </div>
    </div>
    <a class="sb-down" href="#sb-start"><svg><use href="#sb-mouse"/></svg>{{ $b['guide'] }}</a>
  </section>
  <div class="sb-rest">
    <section id="sb-start" aria-labelledby="sb-steps">
      <h2 id="sb-steps">{{ $b['steps'] }}</h2>
      <ol class="sb-steps">
        <li><div class="sb-step"><svg><use href="#i-globe"/></svg></div><h3>{{ $b['s1'] }}</h3><p>{{ $b['d1'] }}</p>
          <div><a href="{{ $hostingLink }}" data-sb-link="hosting">{{ $b['link1'] }} <svg class="sb-arr"><use href="#sb-arrow"/></svg></a><a href="{{ $domainLink }}" data-sb-link="domain">{{ $b['link2'] }} <svg class="sb-arr"><use href="#sb-arrow"/></svg></a></div></li>
        <li><div class="sb-step"><svg><use href="#i-message"/></svg></div><h3>{{ $b['s2'] }}</h3><p>{{ $b['d2'] }}</p>
          <div><a href="#sb-compose">{{ $b['link3'] }} <svg class="sb-arr"><use href="#sb-arrow"/></svg></a></div></li>
        <li><div class="sb-step"><svg><use href="#i-rocket"/></svg></div><h3>{{ $b['s3'] }}</h3><p>{{ $b['d3'] }}</p>
          <div><a href="{{ $siteStudio }}" data-sb-link="studio">{{ $b['primary'] }} <svg class="sb-arr"><use href="#sb-arrow"/></svg></a></div></li>
      </ol>
    </section>
    <section id="sb-compose" aria-labelledby="sb-hint">
      <div>
        <div class="sb-label"><svg><use href="#sb-flare"/></svg>{{ $b['write'] }}</div>
        <h2 id="sb-hint">{{ $b['compose'] }}</h2><p>{{ $b['composeHelp'] }}</p>
      </div>
      <div class="sb-pad">
        <textarea aria-labelledby="sb-hint" rows="4" dir="auto" maxlength="2000" placeholder="{{ $b['placeholder'] }}">{{ $b['demos'][0][1] }}</textarea>
        <div class="sb-actions">
          <button type="button" class="sb-btn sb-buy sb-copy"><svg><use href="#i-copy"/></svg><span>{{ $b['copy'] }}</span></button>
          <a class="sb-btn sb-go" href="{{ $siteStudio }}" data-sb-link="studio">{{ $b['primary'] }}<svg class="sb-arr"><use href="#sb-arrow"/></svg></a>
        </div>
        <div role="status" class="sb-status" data-manual="{{ $b['manual'] }}" data-copied="{{ $b['copied'] }}"></div>
      </div>
    </section>
    <section class="sb-qa" aria-labelledby="sb-faq">
      <h2 id="sb-faq">{{ $b['faq'] }}</h2>
      <div>
        @foreach(range(1,4) as $n)
          <details><summary>{{ $b['q'.$n] }}<svg><use href="#i-plus"/></svg></summary><p>{{ $b['a'.$n] }}</p></details>
        @endforeach
      </div>
    </section>
  </div>
  <script type="application/json" id="sb-data">@json($b['demos'])</script>
  <script src="/assets/js/site-studio-27.js" defer></script>
</div>
