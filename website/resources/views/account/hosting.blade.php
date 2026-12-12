@extends('panel.layout')
@section('title', __('ui.sec_page_hosting'))

{{-- اتاقِ هاست. هیچ padding-top این‌جا نیست: فضای هدرِ ثابت را `#main` یک‌جا
     رزرو می‌کند (CLAUDE.md §۳ «قانونِ هدرِ ثابت»). --}}

@section('panel')

<header class="cw-hero sn-assets">
  <div>
    <p class="cw-eyebrow">{{ __('workspace.eyebrow') }}</p>
    <h1>{{ __('ui.sec_hosting') }}</h1>
    <p class="cw-lead">{{ __('ui.sec_hosting_lead') }}</p>
  </div>
  <div class="cw-orbit" aria-hidden="true"><svg class="icon"><use href="#i-hdd"/></svg></div>
</header>

@include('account.partials.lens', ['secCounts' => $secCounts, 'secLens' => 'hosting'])
@include('account.partials.sec-hosting', ['items' => $services, 'room' => true])
@include('account.partials.svc-js')
@endsection
