@extends('layouts.site')

@section('title', __('crypto-hosting.title').' | ServerNet')
@section('description', __('crypto-hosting.description'))
@section('canonical', lroute('crypto-hosting'))

@include('partials.home-discovery-style')

@push('head')
<script type="application/ld+json">{!! schema_ld(['itemListElement' => [
    ['@'.'type' => 'ListItem', 'position' => 1, 'name' => __('ui.brand'), 'item' => lroute('home')],
    ['@'.'type' => 'ListItem', 'position' => 2, 'name' => __('crypto-hosting.title'), 'item' => lroute('crypto-hosting')],
]], 'BreadcrumbList') !!}</script>
@endpush

@section('content')
@php
    $products = [
        'cloud' => ['cloud.index', []],
        'hourly' => ['vps.hourly', []],
        'gpu' => ['gpu', []],
        'ai' => ['ai.models', []],
        'domains' => ['domain.search', []],
        'n8n' => ['cloud.location', ['n8n']],
    ];
    $networks = array_column(array_filter(
        \App\Services\Payment\CryptoIssuer::ASSETS,
        fn (array $asset) => $asset['asset'] === 'USDT',
    ), 'network');
@endphp

<section class="sn-discovery-hero" aria-labelledby="crypto-title">
  <div class="container">
    <nav aria-label="{{ __('crypto-hosting.breadcrumb') }}">
      <a class="sn-discovery-link" href="{{ lroute('home') }}">{{ __('ui.brand') }}</a>
      <span aria-hidden="true"> / </span>
      <span aria-current="page">{{ __('crypto-hosting.title') }}</span>
    </nav>
    <div class="sn-discovery-head">
      <h1 id="crypto-title">{{ __('crypto-hosting.title') }}</h1>
      <p>{{ __('crypto-hosting.description') }}</p>
      <div class="sn-discovery-actions">
        <a class="btn btn-primary" href="#crypto-products">{{ __('crypto-hosting.products') }}</a>
        <a class="btn btn-glass" href="#crypto-payment">{{ __('crypto-hosting.payment') }}</a>
      </div>
    </div>
  </div>
</section>

<section class="sn-discovery" id="crypto-products" aria-labelledby="crypto-products-title">
  <div class="container">
    <div class="sn-discovery-head">
      <h2 id="crypto-products-title">{{ __('crypto-hosting.products') }}</h2>
      <p>{{ __('crypto-hosting.catalog') }}</p>
    </div>
    <div class="sn-discovery-grid">
      @foreach($products as $product => [$route, $params])
      <article class="sn-discovery-card">
        <h3>{{ __('crypto-hosting.cards.'.$product.'.name') }}</h3>
        <p>{{ __('crypto-hosting.cards.'.$product.'.detail') }}</p>
        <a class="sn-discovery-link" href="{{ lroute($route, $params) }}">{{ __('crypto-hosting.cards.'.$product.'.cta') }}</a>
      </article>
      @endforeach
    </div>
  </div>
</section>

<section class="sn-discovery" id="crypto-payment" aria-labelledby="crypto-payment-title">
  <div class="container">
    <div class="sn-discovery-head">
      <h2 id="crypto-payment-title">{{ __('crypto-hosting.payment') }}</h2>
      <p>{{ __('crypto-hosting.networks') }} <bdi>{{ implode(' · ', $networks) }}</bdi></p>
    </div>
    @foreach(__('crypto-hosting.faq') as $item)
    <div class="sn-discovery-q">
      <h3>{{ $item['question'] }}</h3>
      <p>{{ $item['answer'] }}</p>
    </div>
    @endforeach
    <div class="sn-discovery-actions">
      <a class="btn btn-primary" href="{{ \App\Http\Middleware\ConsoleHost::panelUrl(parse_url(lroute('account.topup'), PHP_URL_PATH)) }}">{{ __('crypto-hosting.topup') }}</a>
      <a class="btn btn-glass" href="{{ lroute('terms') }}">{{ __('crypto-hosting.terms') }}</a>
      <a class="btn btn-glass" href="{{ lroute('contact') }}">{{ __('crypto-hosting.contact') }}</a>
    </div>
  </div>
</section>
@endsection
