@extends('layouts.site')

@php
    $total = collect($categories)->sum(fn ($c) => count($c['tools'] ?? []));
@endphp

@section('title', __('ui.wt_title').' — '.__('ui.brand'))
@section('description', __('ui.wt_sub'))

@section('content')
@php
    $suite = 'webtools';
    $sx = $suite ? require resource_path('content/tool-suite.php') : [];
@endphp
@if($suite)
    @include('partials.tools._suite-open')
@endif

<section class="hero hero-sub docs-hero" style="padding-bottom:32px">
  @if($suite)
    @include('partials.tools._suite-art')
  @endif
  <div class="container">
    <span class="badge reveal"><svg class="icon"><use href="#i-wrench"/></svg>{{ __('ui.wt_badge') }}</span>
    <h1 class="reveal" style="transition-delay:.06s">{{ __('ui.wt_h1a') }} <span class="grad">{{ __('ui.wt_h1b') }}</span></h1>
    <p class="hero-lead reveal" style="transition-delay:.12s;max-width:660px">{{ __('ui.wt_sub') }}</p>

    <div class="wt-privacy reveal" style="transition-delay:.16s">
      <svg class="icon"><use href="#i-lock"/></svg>{{ __('ui.wt_privacy') }}
    </div>

    @include('partials.tools._suite-find', ['sxSearch'=>__('ui.wt_search_ph', ['n' => $isFa ? fa_num($total) : $total])])
  </div>
</section>

<section class="section" id="sx-results" tabindex="-1" style="padding-top:8px;padding-bottom:78px">
  <div class="container">
    @foreach($categories as $key => $cat)
    <div class="wt-cat reveal" data-cat="{{ $key }}">
      <div class="wt-cat-h">
        <span class="wt-cat-ic"><svg class="icon"><use href="#i-{{ $cat['icon'] }}"/></svg></span>
        <div>
          <h2>{{ lc($cat)['t'] }}</h2>
          <p>{{ lc($cat)['d'] }}</p>
        </div>
        <span class="wt-cat-n">{{ $isFa ? fa_num(count($cat['tools'])) : count($cat['tools']) }}</span>
      </div>

      <div class="wt-grid">
        @foreach($cat['tools'] as $slug => $tool)
        <a class="wt-card" href="{{ lroute('webtools', $slug) }}"
           data-name="{{ lc($tool)['t'] }}" data-desc="{{ lc($tool)['d'] }}">
          <span class="wt-card-ic"><svg class="icon"><use href="#i-{{ $tool['icon'] }}"/></svg></span>
          <b>{{ lc($tool)['t'] }}</b>
          <small>{{ lc($tool)['d'] }}</small>
        </a>
        @endforeach
      </div>
    </div>
    @endforeach

    <p class="docs-empty" id="wt-noresult" hidden>{{ __('ui.wt_noresult') }}</p>
  </div>
</section>

@include('partials.tools._suite-guide')
@if($suite)
</div>
@endif
@endsection
