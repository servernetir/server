@extends('layouts.site')
@php
  $regionalPage = in_array($iso, ['DE', 'FI'], true) && empty($catalogRestricted);
  $catalogLocale = app()->getLocale();
  $dualOrders = $budgetOptions = [];
  if ($indexable && empty($catalogRestricted) && \App\Support\ComputeGuide::active()) {
      $featured = in_array($iso, \App\Support\ComputeGuide::REGIONS, true);
      foreach ($vpsRows as $i => $option) {
          if ($orders = \App\Support\ComputeGuide::checkout($option)) {
              $dualOrders[$i] = $orders;
              if ($featured && ($rates = \App\Support\ComputeGuide::rates($option))) {
                  $budgetOptions[] = ['row' => $option, 'rates' => $rates, 'orders' => $orders];
              }
          }
      }
  }
  $dubaiOnly = $iso === 'AE' && $catalogLocale === 'en' && $indexable
      && !($catalogRestricted ?? false) && count($vpsRows) > 0
      && collect($vpsRows)->every(fn ($row) => ($row['location'] ?? '') === 'ae-dubai');
  $lowestMonthly = null;
  if ($indexable && !($catalogRestricted ?? false) && in_array($catalogLocale, ['fa', 'en', 'tr'], true)) {
      foreach ($vpsRows as $option) {
          if (!empty($option['monthly_url']) && ($option['monthly'] ?? 0) > 0
              && !empty($option['monthly_label']) && !empty($option['city'])
              && ($lowestMonthly === null || $option['monthly'] < $lowestMonthly['monthly'])) {
              $lowestMonthly = $option;
          }
      }
  }
@endphp
@section('title', $dubaiOnly ? 'Dubai VPS Hosting in the UAE | Plans and Prices | ServerNet' : $seo['title'])
@section('description', $dubaiOnly ? 'Compare Dubai VPS plans in the UAE by RAM, vCPU, disk and port speed. Check monthly rates and see which plans offer hourly billing.' : (!$regionalPage && $budgetOptions ? __('compute-guide.meta', ['country' => $country]) : $seo['description']))
@if($iso === 'IR')
@section('faOnly', 'y')
@endif
@php $hasHourlyPlans = collect($vpsRows)->contains(fn (array $row) => !empty($row['hourly_url'])); @endphp
@if(!$indexable)
@section('noindex', 'y')
@endif
@section('content')
<script type="application/ld+json">{!! schema_ld($ld['crumbs'], 'BreadcrumbList') !!}</script>
@if($ld['list']['itemListElement'])
<script type="application/ld+json">{!! schema_ld($ld['list'], 'ItemList') !!}</script>
@endif
@if($regionalPage)
<div class="sn-region" data-country-landing="{{ strtolower($iso) }}">
  @php $regionMetal = \App\Support\CountryDedicated::section($iso); @endphp
  @include('partials.region-intro')
@else
<section class="section vpsc-hero">
  <div class="container">
    <nav class="vpsc-crumbs" aria-label="breadcrumb"><a href="{{ lroute('home') }}">{{ __('ui.brand') }}</a><span>/</span><a href="{{ lroute('cloud.index') }}">{{ __('vps-catalog.catalog') }}</a><span>/</span><span>{{ $country }}</span></nav>
    <div class="sn-product-hero sn-product-polish">
      @include('partials.atlas-product-horizon')
      <span class="badge">@include('partials.flag', ['flagSrc' => $flag_svg, 'flagEmoji' => $flag, 'flagSize' => 24, 'flagEager' => true]) {{ $country }}</span>
      <h1>{{ $seo['h1'] }}</h1>
      @if($dubaiOnly)
        <p>These UAE VPS plans are hosted in Dubai. For file delivery, compare port speed as well as traffic allowance. Two plans with unmetered traffic can transfer the same file at very different speeds.</p>
      @else
        <p>{{ $seo['intro'] }}</p>
      @endif
    </div>
    <div class="vpsc-cities">@foreach(collect($vpsRows)->pluck('city')->unique() as $city)<span>{{ $city }}</span>@endforeach</div>
    <nav class="vps-workload-links" aria-label="{{ __('vps-guide.jump') }}">
      @if($budgetOptions)<a href="#vps-budget">{{ __('compute-guide.compare') }}</a>@endif
      <a href="#pricing">{{ __('vps-guide.plans') }}</a>
      <a href="#country-selection">{{ __('vps-guide.selection') }}</a>
      <a href="#vps-country-faq">{{ __('vps-guide.faq') }}</a>
      @if(!empty($budgetOptions) && ($identityGuide = \App\Http\Controllers\VpsIdentityGuideController::link()))
        <a data-id-guide-link href="{{ $identityGuide }}">{{ __('vps-identity.link') }}</a>
      @endif
    </nav>
  </div>
</section>
@endif
<section class="section vpsc-plans" id="pricing"><div class="container">
  @if(!$regionalPage && $budgetOptions)
    @include('partials.compute-budget')
  @endif
  @if($iso === 'IR' && $indexable && empty($catalogRestricted) && $vpsRows && \App\Services\Customer\PersianCloudSales::allows())
    @include('partials.iran-vps-picker')
  @endif
  @if(!$regionalPage && $lowestMonthly !== null)
    @php
      $summaryLabels = [
          'fa' => ['کمترین نرخ ماهانه در فهرست فعلی', 'هزینهٔ راه‌اندازی', 'مقایسه با هزینهٔ ساعتی'],
          'en' => ['Lowest monthly rate currently listed', 'Setup fee', 'Compare hourly costs'],
          'tr' => ['Listedeki en düşük aylık ücret', 'Kurulum ücreti', 'Saatlik maliyeti karşılaştır'],
      ][$catalogLocale];
    @endphp
    <div class="vpsc-info" data-plan-summary>
      <p><strong>{{ $summaryLabels[0] }}</strong> · <bdi>{{ $lowestMonthly['monthly_label'] }}</bdi> ·
        <bdi>{{ $lowestMonthly['city'] }}</bdi> · <bdi>{{ $lowestMonthly['name'] }}</bdi> ·
        <bdi dir="ltr">{{ $lowestMonthly['cpu'] }} vCPU / {{ $lowestMonthly['ram'] }} RAM</bdi> ·
        <bdi>{{ $lowestMonthly['disk'] }}</bdi> · <bdi>{{ $lowestMonthly['traffic'] }}</bdi>
        @if(!empty($lowestMonthly['setup_label']))
          · {{ $summaryLabels[1] }} <bdi>{{ $lowestMonthly['setup_label'] }}</bdi>
        @endif
      </p>
      @if(!empty($lowestMonthly['hourly_url']) && ($lowestMonthly['hourly'] ?? 0) > 0)
        <a href="{{ lroute('vps.hourly') }}#hourly-calculator">{{ $summaryLabels[2] }} · <bdi>{{ $lowestMonthly['hourly_label'] }}</bdi> {{ __('vps-catalog.per_hour') }}</a>
      @endif
    </div>
  @endif
  @include('partials.vps-plan-table', ['hourlyPage' => false])
</div></section>
@if($regionalPage)
  @include('partials.country-dedicated', ['metalIso' => $iso, 'metalData' => $regionMetal ?? null])
  @if($budgetOptions)
    <div class="container rg-after">@include('partials.compute-budget')</div>
  @endif
@endif
@include('partials.country-selection-guide', [
  'countrySeo' => $seo,
  'hasHourlyPlans' => $hasHourlyPlans,
])
@include('partials.country-workloads')
<section class="section" id="vps-country-faq"><div class="container vpsc-info">
  <h2>{{ __('vps-catalog.faq') }}</h2>
  @foreach($seo['faq'] as $faq)<details><summary>{{ $faq['q'] }}</summary><p>{{ $faq['a'] }}</p></details>@endforeach
  <script type="application/ld+json">{!! schema_ld($seo['faq_ld'], 'FAQPage') !!}</script>
</div></section>
@if($regionalPage)</div>@endif
@include('partials.growth-cta')
@endsection

