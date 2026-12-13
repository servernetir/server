@extends('layouts.site')

@section('title', '404 — '.__('ui.brand'))

@section('noindex', 1)

@section('content')
@php
  $loc = app()->getLocale();
  $market = \App\Support\InternationalMarket::class;
  $englishHandoff = [
      'ru' => 'англоязычная версия',
      'az' => 'ingiliscə versiya',
      'fr' => 'version anglaise',
      'ar' => 'النسخة الإنجليزية',
  ][$loc] ?? null;
  $prefix = \App\Providers\AppServiceProvider::LOCALES[$loc] ?? ($englishHandoff ? 'en.' : '');
  $hasLocalizedHome = $englishHandoff !== null
      && ($market::isPublished($loc) || $market::isSharedHomeLocale($loc))
      && \Illuminate\Support\Facades\Route::has($market::routeNamePrefix($loc).'home');
  $home = $hasLocalizedHome ? $market::url($loc, 'home') : route($prefix.'home');
  $homeHandoff = $hasLocalizedHome ? null : $englishHandoff;
@endphp
<section class="hero hero-sub err-page" style="min-height:70vh;display:flex;align-items:center">
  <div class="container">
    <div class="hero-sub-inner">
      <div class="err-code reveal">
        <span>4</span>
        <span class="err-orb"><svg class="icon"><use href="#i-server"/></svg></span>
        <span>4</span>
      </div>
      <h1 class="reveal" style="transition-delay:.08s">{{ __('ui.e404_h1a') }} <span class="grad">{{ __('ui.e404_h1b') }}</span></h1>
      <p class="lead reveal" style="transition-delay:.16s">{{ __('ui.e404_lead') }}</p>
      <div class="hero-ctas reveal" style="transition-delay:.24s;justify-content:center">
        <a class="btn btn-primary" href="{{ $home }}" @if($homeHandoff) data-handoff-lang="en" @endif><span>{{ __('ui.e404_home') }}@if($homeHandoff) ({{ $homeHandoff }})@endif</span><svg class="icon dir" style="width:17px;height:17px"><use href="#i-arrow"/></svg></a>
        <a class="btn btn-glass" href="{{ route($prefix.'contact') }}" @if($englishHandoff) data-handoff-lang="en" @endif>{{ __('ui.nav_contact') }}@if($englishHandoff) ({{ $englishHandoff }})@endif</a>
      </div>
    </div>
  </div>
</section>
@endsection
