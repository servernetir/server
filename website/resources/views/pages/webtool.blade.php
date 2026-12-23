@extends('layouts.site')

@php
    $t = lc($tool);
    $c = lc($cat);
    $url = url()->current();
    $isDateTool = isset(config('calendar.tools', [])[$slug]);
    $calculators = config('cloudcalculators', []);
    if (isset($calculators[$slug][app()->getLocale()]['copy'])) {
        $t['copy'] = $calculators[$slug][app()->getLocale()]['copy'];
        $siblings = array_intersect_key($siblings, $calculators);
    }
    if ($isDateTool) {
        $siblings = [];
    }
@endphp

@section('title', $t['t'].($isDateTool ? '' : ' — '.__('ui.wt_free')).' — '.__('ui.brand'))
@section('description', $t['d'])

@push('head')
<style>
.wt-layout>.wt-main:only-child{grid-column:1/-1}
.wt-layout .wt-pane,.wt-layout .wt-two>*{min-width:0}
@media(max-width:600px){
.wt-wrap:not(.wt-date) .wt-main .wt-app{padding:clamp(10px,3vw,16px)}
.wt-wrap .sn-cost-page .wt-main .wt-app{padding:0}
.wt-main .wt-two,.wt-main .wt-io{grid-template-columns:minmax(0,1fr)}
.wt-main .wt-app :is(.wt-fields,.wt-bar,.wt-range,.wt-chk,.csl-seg,.wt-pane,.wt-input-lg,.wt-select,.btn){max-width:100%;min-width:0;box-sizing:border-box;overflow-wrap:anywhere}
.wt-main .wt-app :is(.wt-range,.csl-seg){flex-wrap:wrap}
.wt-main .wt-range input[type=range]{max-width:100%;min-width:0;flex:1 1 130px}
.wt-main .wt-out-row{flex-wrap:wrap;gap:8px 12px;padding:12px;min-width:0}
.wt-main .wt-out-row span{min-width:0;max-width:100%;overflow-wrap:anywhere}
.wt-main .wt-out-row b{min-width:0;flex:1 1 105px;overflow-wrap:anywhere}
.wt-main .wt-out-row .wt-mini{max-width:100%;white-space:normal;min-height:36px}
.wt-main .wt-bar .btn{white-space:normal;height:auto;min-height:44px}
}
</style>
@endpush
@section('content')

<section class="wt-wrap{{ $isDateTool ? ' wt-date' : '' }}">
  <div class="container">

    <nav class="blog-crumbs">
      <a href="{{ lroute('home') }}">{{ __('ui.bl_home') }}</a><span>/</span>
      <a href="{{ lroute('webtools.index') }}">{{ __('ui.wt_title') }}</a><span>/</span>
      <span>{{ $c['t'] }}</span>
    </nav>

    @if(isset($t['copy']))
<style>
.wt-wrap .wt-layout.sn-cost-page{display:block;width:100%;min-width:0}
.sn-cost-page .wt-main{width:100%;max-width:none;overflow-wrap:anywhere}
.sn-cost-page .wt-head>div{flex:1 1 24rem;min-width:0}
.sn-cost-page .wt-head p{max-width:none}
.sn-cost-page .wt-app{padding:0;background:transparent;border:none}
.sn-cost-page .wt-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.sn-cost-page #sncost label,.sn-cost-page #sncost input{min-width:0}
@media(max-width:680px){
.sn-cost-page .wt-grid,.sn-cost-page #sncost .fields,.sn-cost-page #sncost .results{grid-template-columns:minmax(0,1fr)}
.sn-cost-page .wt-head>div{flex-basis:100%}
}
</style>
@endif
    <div class="wt-layout{{ isset($t['copy']) ? ' sn-cost-page' : '' }}">
    <div class="wt-main">

    <div class="wt-head">
      <span class="wt-head-ic"><svg class="icon"><use href="#i-{{ $tool['icon'] }}"/></svg></span>
      <div>
        <h1>{{ $t['t'] }}</h1>
        <p>{{ $t['d'] }}</p>
      </div>
      <span class="wt-free"><svg class="icon"><use href="#i-check"/></svg>{{ __('ui.wt_free') }}</span>
    </div>

    @unless($isDateTool || isset($t['copy']))
    <div class="wt-note">
      <svg class="icon"><use href="#i-lock"/></svg>
      <span>{{ __('ui.wt_privacy') }}</span>
    </div>

    @endunless
    {{-- ============ خودِ ابزار ============ --}}
    <div class="wt-app">
      @includeIf('webtools.'.$slug)
    </div>

    {{-- ============ محتوای صفحه (برای کاربر و برای گوگل) ============ --}}
    @if($seo['intro'] || count($seo['steps']) || count($seo['faq']))
    <div class="wt-content">
      @if($seo['intro'])
      <section class="wt-sec">
        <h2>{{ __('ui.wt_about', ['tool' => $t['t']]) }}</h2>
        <p>{{ $seo['intro'] }}</p>
      </section>
      @endif

      @if(count($seo['steps']))
      <section class="wt-sec">
        <h2>{{ __('ui.wt_howto', ['tool' => $t['t']]) }}</h2>
        <ol class="wt-steps">
          @foreach($seo['steps'] as $step)
          <li><span>{{ $loop->iteration }}</span><p>{{ $step }}</p></li>
          @endforeach
        </ol>
      </section>
      @endif

      @if(count($seo['faq']))
      <section class="wt-sec">
        <h2>{{ __('ui.wt_faq') }}</h2>
        <div class="wt-faq">
          @foreach($seo['faq'] as $item)
          <details>
            <summary>{{ $item['q'] }}</summary>
            <p>{{ $item['a'] }}</p>
          </details>
          @endforeach
        </div>
      </section>
      @endif
    </div>
    @endif

    @include('partials.tool-next-step')

    {{-- ابزارهای هم‌گروه --}}
    @if(count($siblings))
    <div class="wt-more">
      <h2>{{ __('ui.wt_related') }}</h2>
      <div class="wt-grid">
        @foreach($siblings as $sSlug => $sTool)
        <a class="wt-card" href="{{ lroute('webtools', $sSlug) }}">
          <span class="wt-card-ic"><svg class="icon"><use href="#i-{{ $sTool['icon'] }}"/></svg></span>
          <b>{{ lc($sTool)['t'] }}</b>
          <small>{{ lc($sTool)['d'] }}</small>
        </a>
        @endforeach
      </div>
      <a class="btn btn-glass wt-all" href="{{ lroute('webtools.index') }}">{{ __('ui.wt_all') }}<svg class="icon dir"><use href="#i-arrow"/></svg></a>
    </div>
    @endif

    </div>{{-- /.wt-main --}}

    @unless($isDateTool || isset($t['copy']))
    @include('partials.webtool-sidebar')
    @endunless

    </div>{{-- /.wt-layout --}}

  </div>
</section>

<script type="application/ld+json">{!! json_encode([
    '@'.'context' => 'https://schema.org', '@type' => 'WebApplication',
    'name' => $t['t'], 'description' => $t['d'], 'url' => $url,
    'applicationCategory' => $isDateTool ? 'UtilitiesApplication' : 'DeveloperApplication',
    'operatingSystem' => 'Any', 'inLanguage' => app()->getLocale(),
    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'IRR'],
    'publisher' => ['@'.'id' => rtrim((string) config('app.url'), '/').'/#organization'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

{{-- پرسش‌های متداول — گوگل این را به شکل آکاردئون در نتایج نشان می‌دهد --}}
@if(count($seo['faq']))
<script type="application/ld+json">{!! json_encode([
    '@'.'context' => 'https://schema.org', '@type' => 'FAQPage',
    'mainEntity' => array_map(fn ($f) => [
        '@type' => 'Question', 'name' => $f['q'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
    ], $seo['faq']),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif

{{-- راهنمای گام‌به‌گام --}}
@if(count($seo['steps']))
<script type="application/ld+json">{!! json_encode([
    '@'.'context' => 'https://schema.org', '@type' => 'HowTo',
    'name' => __('ui.wt_howto', ['tool' => $t['t']]),
    ...($isDateTool ? [] : ['totalTime' => 'PT2M']),
    'step' => array_map(fn ($s, $i) => [
        '@type' => 'HowToStep', 'position' => $i + 1, 'text' => $s,
    ], $seo['steps'], array_keys($seo['steps'])),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif

{{-- مسیر راهنما — تا گوگل به جای آدرس خام، مسیر دسته را نشان دهد --}}
<script type="application/ld+json">{!! json_encode([
    '@'.'context' => 'https://schema.org', '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => __('ui.bl_home'), 'item' => lroute('home')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => __('ui.wt_title'), 'item' => lroute('webtools.index')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $t['t'], 'item' => $url],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

<script>
@unless($isDateTool || isset($t['copy']))
/* کمکی مشترک همه‌ی ابزارها: کپی در کلیپ‌بورد با بازخورد */
if (window.ServerNetAnalytics) {
  window.ServerNetAnalytics.useTool('{{ addslashes($t['t']) }}', '{{ addslashes($c['t']) }}');
}
window.wtCopy = function (btn, text) {
  if (window.ServerNetAnalytics) {
    window.ServerNetAnalytics.copyInfo('webtool_result', text ? text.substring(0, 50) : '');
  }
  navigator.clipboard.writeText(text).then(() => {
    const old = btn.textContent;
    btn.textContent = btn.dataset.done || '✓';
    btn.classList.add('ok');
    setTimeout(() => { btn.textContent = old; btn.classList.remove('ok'); }, 1400);
  }).catch(() => {});
};
@endunless
</script>
@endsection
