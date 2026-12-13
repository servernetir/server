@extends('admin.layout')
@section('title', __('market.market'))
@section('nav_products','on')
@section('content')
@php
  $fmt = fn($v)=>$v===null ? '—' : fa_num(number_format($v));
  $date = fn($at)=>sdate(\Carbon\Carbon::createFromTimestamp($at,'Asia/Tehran'),true);
  $brands = \App\Services\HostingMarket\MarketSources::BRANDS;
  $urls = \App\Services\HostingMarket\MarketSources::pages();
  $watch = in_array($state['status'],['queued','running'],true);
@endphp
@include('admin.partials.market-desk',['tab'=>'market'])
<div class="mk-area">
  <div class="mk-stamp">
    <div>{{ __('market.last') }} <b>{{ $state['last'] ? sdate(\Carbon\Carbon::createFromFormat('Ymd-His',substr($state['last'],0,15),'Asia/Tehran'),true) : '—' }}</b></div>
    <div>{{ __('market.next') }} <b>{{ sdate($next,true) }}</b></div>
    @if($history)
      <form method="get" action="/admin/products/market">
        <select name="report" aria-label="{{ __('market.history') }}" onchange="this.form.submit()">
          @foreach($history as $id)
            <option value="{{ $id }}" @selected(($report['id']??null)===$id)>{{ sdate(\Carbon\Carbon::createFromFormat('Ymd-His',substr($id,0,15),'Asia/Tehran'),true) }}</option>
          @endforeach
        </select>
        <noscript><button class="mk-btn">{{ __('market.history') }}</button></noscript>
      </form>
    @endif
  </div>
  @if($watch)
    <p class="mk-box" role="status">{{ __('market.'.($state['status']==='queued'?'waiting':'running')) }}</p>
    @if(time()-$state['time']<900 && !request()->filled('report'))
      <script>setTimeout(()=>{if(!document.hidden&&!document.querySelector('.mk-plan[open]')&&!document.querySelector('[data-query]')?.value)location.reload()},18000)</script>
    @else
      <a href="/admin/products/market">{{ __('market.last') }}</a>
    @endif
  @elseif($state['status']==='failed')
    <p class="mk-box mk-warn" role="alert">{{ __('market.failed') }}</p>
  @endif
  @if(!$report)
    <div class="mk-box">{{ __('market.noData') }}</div>
  @else
    @if($report['id']!==$state['last'])
      <a class="mk-box" href="/admin/products/market">{{ __('market.older') }} · {{ __('market.last') }} ←</a>
    @elseif(time()-$report['time']>8*86400)
      <p class="mk-box mk-warn">{{ __('market.stale') }}</p>
    @endif
    <p class="mk-note">{{ __('market.hint') }}</p>
    @if($report['issues'])
    <details class="mk-box"><summary class="mk-warn">{{ __('market.partial') }} · {{ $fmt(count($report['issues'])) }}</summary>
      @foreach($report['issues'] as $src)
        <a class="mk-url" href="{{ $urls[$src]??'#' }}" target="_blank" rel="noopener noreferrer">{{ $src }} ↗</a>
      @endforeach
    </details>
    @endif
    <div class="ad-panel">
      @include('admin.partials.market-filter',['tab'=>'market'])
      <div class="mk-line mk-labels">@foreach(['plan','own','mid','gap','status','details'] as $k)<span>{{ __('market.'.$k) }}</span>@endforeach</div>
      @foreach($report['rows'] as $slug=>$r)
        @php
          $prev=$previous['rows'][$slug]['median']??null;
          $gap=$r['gap']===null?'—':(($r['gap']>0?'+':'').fa_num(number_format($r['gap']/10,1)).'%');
        @endphp
        <details id="mk-peer-{{ $slug }}" class="mk-plan" data-mk-row data-search="{{ $r['name'].' '.$slug.' '.$r['group'].' '.implode(' ',array_intersect_key($brands,$r['offers'])) }}" data-group="{{ $r['group'] }}" data-state="{{ $r['status'] }}">
          <summary class="mk-line">
            <div><b>{{ $r['name'] }}</b><small>{{ $fmt($r['count']) }} {{ __('market.samples') }} · {{ $fmt($r['direct']) }} {{ __('market.direct') }}</small></div>
            <b><em>{{ __('market.own') }}</em>{{ $fmt($r['own']) }}</b>
            <div><em>{{ __('market.mid') }}</em>{{ $fmt($r['median']) }}
              @if($prev)<small>{{ __('market.trend') }} {{ $fmt($prev) }}</small>@endif
            </div>
            <div><em>{{ __('market.gap') }}</em><bdi dir="ltr">{{ $gap }}</bdi></div>
            <div><span class="mk-pill mk-{{ $r['status'] }}">{{ __('market.'.$r['status']) }}</span></div>
            <span class="mk-more" aria-hidden="true">⌄</span>
          </summary>
          <div class="mk-expand">
            <div>
              <a class="mk-url" href="/admin/products#mk-plan-{{ $slug }}">{{ __('market.products') }} · <bdi>{{ $slug }}</bdi> ↗</a>
              @if($r['median'] && $r['status']!=='limited')
              <div class="mk-metric"><span>{{ __('market.range') }}</span><bdi>{{ $fmt($r['median']*.90) }} – {{ $fmt($r['median']*.95) }}</bdi></div>
              @else
              <p class="mk-warn">{{ __('market.limitedNote') }}</p>
              @endif
              <div class="mk-metric"><span>{{ __('market.higher') }}</span>{{ $fmt($r['higher']) }} {{ __('market.from') }} {{ $fmt($r['count']) }}</div>
              <div class="mk-metric"><span>{{ __('market.directory') }} ({{ $fmt($r['public_count']) }})</span>{{ $fmt($r['public_median']) }}</div>
              <div class="mk-metric"><span>{{ __('market.annual') }}</span>{{ $r['annual']?$fmt($r['annual']/12):'—' }}</div>
              <div class="mk-metric"><span>{{ __('market.cap') }}</span>{{ $r['annual']?$fmt(floor($r['annual']/15)):'—' }}</div>
              <small>{{ __('market.caution') }}</small>
            </div>
            <div class="mk-offers">
              @forelse($r['offers'] as $key=>$offer)
                <div class="mk-offer">
                  <div class="mk-metric">
                    <a class="mk-url" href="{{ $urls[$offer['source']]??'#' }}" target="_blank" rel="noopener noreferrer">{{ $brands[$key]??$key }} ↗</a>
                    <b>{{ $fmt($offer['price']) }}</b>
                  </div>
                  <div class="mk-track"><i style="width:{{ round(100*$offer['price']/max(array_column($r['offers'],'price')),2) }}%"></i></div>
                  <small>{{ __('market.'.(str_starts_with($offer['source'],'directory:')?'directory':'direct')) }} · {{ $date($offer['at']) }} @if($offer['detail']) · {{ $offer['detail'] }}@endif</small>
                </div>
              @empty
                <small>{{ __('market.insufficient') }}</small>
              @endforelse
            </div>
          </div>
        </details>
      @endforeach
    </div>
    <p class="mk-note">{{ __('market.caution') }} · {{ __('market.'.$report['kind']) }} · {{ $date($report['time']) }}</p>
  @endif
</div>
@endsection
