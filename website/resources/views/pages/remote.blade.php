@extends('layouts.site')
@php
    $suite = 'remote';
    $more = lc(config("solutions.remote"));
    $sx = require resource_path('content/tool-suite.php');
    $r = require resource_path('content/remote-downloads.php');
    $formats = ['windows'=>'ZIP · x64', 'android'=>'APK · ARM64', 'mac'=>'DMG · Apple silicon', 'ios'=>'IPA'];
    $shots = ['tablet'=>[742,990], 'phone'=>[457,990]];
    $faq = [['q'=>$r['choose'],'a'=>$r['builds']], ['q'=>'iOS · IPA','a'=>$r['ipa']], ['q'=>$r['check'],'a'=>$r['verify']]];
@endphp
@section('title', $r['title'].' '.$r['name'].' · Windows, Android, macOS, iOS')
@section('description', $r['lead'].' '.$r['builds'])
@section('content')
@include('partials.tools._suite-open')
@push('head')
<link rel="stylesheet" href="{{ asset_ver('assets/css/remote-downloads.css') }}">
<script defer src="{{ asset_ver('assets/js/remote-downloads.js') }}"></script>
@endpush
<section class="hero hero-sub rm-hero" id="download">
  @include('partials.tools._suite-art')
  <div class="container">
    <span class="badge"><span class="pulse"></span><bdi dir="ltr">ServerNet Remote · v{{ $version }}</bdi></span>
    <h1>{{ $r['title'] }} <span class="grad">{{ $r['name'] }}</span></h1>
    <p class="lead">{{ $r['lead'] }}</p>
    <div class="rm-grid" aria-label="{{ $r['download'] }}">
    @foreach($downloads as $platform => $item)
      <a class="rm-card rm-{{ $platform }}" data-os="{{ $platform }}" href="{{ $item['url'] }}" download="{{ $item['file'] }}" @if($platform==='ios') aria-describedby="rm-ipa" @endif>
        <span class="rm-os">
          <svg viewBox="0 0 32 32" aria-hidden="true" fill="currentColor">
            @if($platform==='windows')
            <path d="M2 5.5 14.5 4v11H2zm14-1.7L30 2v13H16zM2 16.5h12.5V28L2 26.4zm14 0h14V30l-14-1.8z"/>
            @elseif($platform==='android')
            <path d="m7 4 3 5a14 14 0 0 0-8 12h28A14 14 0 0 0 22 9l3-5-1.5-.8-3.1 5a16 16 0 0 0-8.8 0l-3.1-5zM10 14a1.6 1.6 0 1 1 0 3.2A1.6 1.6 0 0 1 10 14m12 0a1.6 1.6 0 1 1 0 3.2A1.6 1.6 0 0 1 22 14" fill-rule="evenodd"/><rect x="2" y="23" width="28" height="3" rx="1.5"/>
            @elseif($platform==='mac')
            <rect x="2" y="4" width="28" height="20" rx="4" stroke="currentColor" stroke-width="2" fill="none"/><path d="M14 23h4l1 5h4v2H9v-2h4zM7 17 18 8l-4 6 4 2 6-5-4 9H6z"/>
            @else
            <rect x="7" y="1.5" width="18" height="29" rx="4" stroke="currentColor" stroke-width="2" fill="none"/><rect x="12" y="4" width="8" height="2.6" rx="1.3"/><path d="M12 26h8v1.5h-8z"/>
            @endif
          </svg>
        </span>
        <strong>{{ $r[$platform] }}</strong>
        <small><bdi dir="ltr">{{ $formats[$platform] }}</bdi> @if($platform==='ios') · {{ $r['unsigned'] }} @endif</small>
        <small dir="ltr">{{ $item['mib'] }} MiB</small>
        <span class="rm-action"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m-5-5 5 5 5-5M4 16v4h16v-4"/></svg>{{ $r['download'] }}</span>
      </a>
    @endforeach
    </div>
    <p id="rm-ipa"><bdi>iOS</bdi> · {{ $r['ipa'] }}</p>
    <div class="rm-nav">
      <a class="btn btn-glass" href="#screens">{{ $r['preview'] }} <svg class="icon" aria-hidden="true"><use href="#i-monitor"/></svg></a>
      <a href="#steps">{{ $r['steps'] }}</a>
    </div>
  </div>
</section>
@include('partials.tools._suite-guide')
<section class="rm-stage" id="screens" aria-labelledby="rm-showcase">
  <div class="rm-devices" dir="ltr">
    @foreach($shots as $model => $dims)
      @php $src = asset_ver('assets/img/remote-'.$model.'.webp'); @endphp
      <a class="rm-view rm-{{ $model }}" href="{{ $src }}" aria-label="{{ $r[$model] }}">
        <img src="{{ $src }}" width="{{ $dims[0] }}" height="{{ $dims[1] }}" alt="{{ $r[$model] }}" loading="lazy" decoding="async">
        <span aria-hidden="true">＋</span>
      </a>
    @endforeach
  </div>
  <div class="rm-copy" id="steps">
    <span class="kicker">{{ $r['devices'] }}</span>
    <h2 id="rm-showcase">{{ $r['steps'] }}</h2>
    <ol>
      @foreach(['s1','s2','s3'] as $step)
      <li><span aria-hidden="true">{{ fa_num($loop->iteration) }}</span>{{ $r[$step] }}</li>
      @endforeach
    </ol>
    <p>{{ $r['caption'] }}</p>
  </div>
</section>
<dialog id="rm-lightbox" aria-labelledby="rm-light-title">
  <form method="dialog"><span id="rm-light-title"></span><button type="submit" aria-label="{{ $r['close'] }}" autofocus>×</button></form>
  <img alt="">
</dialog>
<section class="rm-help" aria-labelledby="rm-help-title">
  <h2 id="rm-help-title">{{ $r['faq'] }}</h2>
  @foreach($faq as $entry)
    <details><summary>{{ $entry['q'] }}</summary><p>{{ $entry['a'] }}</p></details>
  @endforeach
  <details id="checksums"><summary>{{ $r['hash'] }} · SHA-256</summary>
    @foreach($downloads as $platform => $item)
    <p><b>{{ $r[$platform] }}</b> <bdi>{{ $item['file'] }}</bdi><code dir="ltr">{{ $item['sha256'] }}</code></p>
    @endforeach
  </details>
  <a class="btn btn-primary" href="#download">{{ $r['title'].' '.$r['name'] }}</a>
  <a class="btn btn-glass" href="{{ lroute('contact') }}">{{ $more['cta_btn2'] ?? __('ui.nav_contact') }}</a>
</section>
@php
    $application = ['name'=>'ServerNet Remote', 'applicationCategory'=>'UtilitiesApplication',
        'softwareVersion'=>$version, 'operatingSystem'=>['Windows', 'Android', 'macOS', 'iOS'],
        'downloadUrl'=>array_column($downloads, 'url'), 'url'=>url()->current(),
        'screenshot'=>array_map(fn ($m)=>asset_ver('assets/img/remote-'.$m.'.webp'),array_keys($shots)),
        'description'=>$r['lead'], 'inLanguage'=>app()->getLocale()];
    $questions = ['mainEntity'=>array_map(fn ($f)=>['@type'=>'Question','name'=>$f['q'],
        'acceptedAnswer'=>['@type'=>'Answer','text'=>$f['a']]], $faq)];
@endphp
<script type="application/ld+json">{!! schema_ld($application,'SoftwareApplication') !!}</script>
<script type="application/ld+json">{!! schema_ld($questions,'FAQPage') !!}</script>
</div>
@endsection
