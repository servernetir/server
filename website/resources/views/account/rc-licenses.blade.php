@extends('panel.layout')
@section('title', $copy['title'])
@section('panel')
@include('account.partials.license-assets')
@php
  $directory = \App\Support\LicenseDirectory::ITEMS;
  $guides = trans('license-guide', [], $lang);
  $lp = trans('license-panel', [], $lang);
  $names = fn ($key) => ($directory[$key][1] === 'bundle' ? $guides['pack'].' · ' : '').$directory[$key][0];
  $cards = $licenses->getCollection()->map(fn ($license) => \App\Support\LicensePanel::card($license))->filter();
  $groups = $cards->countBy('group');
  $builder = 'https://servernet.cloud'.($lang==='fa'?'':'/'.$lang).'/services/licenses#builder';
@endphp
<section class="lp-root" data-license-panel lang="{{ $lang }}" dir="{{ in_array($lang,['fa','ar'])?'rtl':'ltr' }}">
  <header class="lp-hero">
    <div>
      <span class="lp-eyebrow"><svg class="icon" aria-hidden="true"><use href="#i-key"/></svg>{{ $lp['overview'] }}</span>
      <h1>{{ $copy['title'] }}</h1>
      <a class="lp-btn lp-primary" href="{{ $builder }}"><svg class="icon" aria-hidden="true"><use href="#i-plus"/></svg>{{ $copy['new'] }}</a>
    </div>
    @include('account.partials.license-art')
  </header>
  @if(session('license_unavailable') || ($token && !$quote))<p class="lp-error" role="alert">{{ $copy['error'] }}</p>@endif
  @if($quote)
    <form class="lp-checkout" method="post" action="{{ route($prefix.'account.licenses.order') }}">
      @csrf
      <input type="hidden" name="panel_lang" value="{{ $lang }}">
      <input type="hidden" name="nonce" value="{{ $nonce }}">
      <h2>{{ $copy['next'] }}</h2>
      <div class="lp-quote">
        <div><strong><bdi>{{ $names($quote['sku']) }}</bdi> · {{ $guides[$quote['months'] === 1 ? 'one':'three'] }}</strong>
          <p>IPv4 · <bdi>{{ $quote['ip'] }}</bdi></p></div>
        <div>{{ $copy['total'] }}<strong><bdi>{{ \App\Services\Billing\RcCatalog::display($quote) }}</bdi></strong></div>
      </div>
      <p>{{ $guides['notice'] }}</p>
      <p><strong>{{ $copy['manual'] }}</strong> {{ $copy['rate'] }}</p>
      <label><input type="checkbox" required value="1" name="confirm"> {{ $copy['consent'] }}</label>
      <button class="lp-btn lp-primary" type="submit">{{ $copy['confirm'] }}</button>
    </form>
  @endif
  @if($cards->count() > 1)
    <div class="lp-tools" data-lp-tools hidden>
      <div class="lp-filters" role="group" aria-label="{{ $copy['title'] }}">
        @foreach(['all'=>$lp['all'],'active'=>$copy['active'],'due'=>$lp['due'],'attention'=>$lp['attention']] as $group=>$name)
          @php($count = $group === 'all' ? $cards->count() : ($groups[$group] ?? 0))
          @if($count)
            <button type="button" data-filter="{{ $group }}" aria-pressed="{{ $group==='all'?'true':'false' }}">{{ $name }} <b>{{ $count }}</b></button>
          @endif
        @endforeach
      </div>
      <label class="lp-search"><svg class="icon" aria-hidden="true"><use href="#i-search"/></svg><input type="search" aria-label="{{ $lp['search'] }}" placeholder="{{ $lp['search'] }}"></label>
    </div>
    @if($licenses->hasPages())<small>{{ $lp['page'] }}</small>@endif
    <div class="lp-empty" data-lp-none hidden role="status">{{ $lp['none'] }} <button type="button" class="lp-btn" data-clear>{{ $lp['clear'] }}</button></div>
  @endif
  @if($cards->isNotEmpty())
    <div class="lp-grid">
      @foreach($cards as $card)
        @include('account.partials.license-card', ['compact'=>false])
      @endforeach
    </div>
  @elseif(!$quote)
    <div class="lp-empty"><svg class="icon" aria-hidden="true"><use href="#i-box"/></svg><strong>{{ $lp['empty'] }}</strong>
      <p>{{ $copy['intro'] }}</p><a class="lp-btn lp-tint" href="{{ $builder }}">{{ $copy['new'] }}</a></div>
  @endif
  {{ $licenses->links() }}
  <details class="lp-extra lp-policy">
    <summary><svg class="icon" aria-hidden="true"><use href="#i-info"/></svg>{{ $lp['renewInfo'] }}</summary>
    <p>{{ $copy['renewal'] }} {{ $copy['rate'] }}</p>
  </details>
</section>
@endsection
