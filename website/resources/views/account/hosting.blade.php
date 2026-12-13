@extends('panel.layout')
@section('title', __('ui.sec_page_hosting'))

@push('head')
<link rel="stylesheet" href="{{ asset_ver('assets/css/service-workspaces.css') }}">
<link rel="stylesheet" href="{{ asset_ver('assets/css/workspace-motion.css') }}">
@endpush

@section('panel')
<div class="sn-workbench sw-hosting">
  <header class="sw-hero">
    <div class="pnl-head">
      <div class="sw-intro">
        <nav class="blog-crumbs">
          <a href="{{ lroute('account.home') }}">{{ __('workspace.eyebrow') }}</a><span>/</span>
          <a href="{{ lroute('account.services') }}">{{ __('ui.svc_heading') }}</a>
        </nav>
        <div class="sw-title">
          <h1>{{ __('ui.sec_hosting') }}</h1>
          <span class="sw-count">{{ fa_num($services->count()) }} {{ __('ui.svc_th_service') }}</span>
        </div>
        <p>{{ __('ui.sec_hosting_lead') }}</p>
      </div>
      <svg class="sw-art" viewBox="0 0 248 142" fill="none" aria-hidden="true">
        <defs>
          <linearGradient id="sw-orbit" x2="1" y2="1"><stop stop-color="#65f6dd"/><stop offset="1" stop-color="#4797ff"/></linearGradient>
          <linearGradient id="sw-screen" x2=".95" y2="1"><stop stop-color="#54ffe2" stop-opacity=".16"/><stop offset="1" stop-color="#3d75ff" stop-opacity=".04"/></linearGradient>
        </defs>
        <g stroke="url(#sw-orbit)" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
          <path d="M7 68h24l12-12h14m139 16h26l14 14m-33-46h17l8-8M51 111h-9l-10 10H17" opacity=".8"/>
          <path class="wm-wire" d="M11 45h17m186 65h24" stroke-dasharray="3 6"/>
          <rect x="61" y="12" width="137" height="96" rx="13" fill="url(#sw-screen)" opacity=".48"/>
          <rect x="49" y="24" width="137" height="96" rx="13" fill="url(#sw-screen)"/>
          <path d="M50 46h136m-99 18h66m-66 14h40m-40 14h50M66 64h3m-3 14h3m-3 14h3"/>
          <g class="wm-leds" fill="#6df4db" stroke="none">
            <circle cx="64" cy="35" r="2.5"/><circle cx="73" cy="35" r="2.5"/><circle cx="82" cy="35" r="2.5"/>
          </g>
          <g transform="translate(176 98) rotate(-17)">
            <circle r="40" stroke-dasharray="2 4" opacity=".38" stroke-width="1"/>
            <g stroke="#71ffee" stroke-dasharray=".1 99.9">
              <circle class="wm-orbit" r="40" pathLength="100" stroke-width="12" opacity=".2"/>
              <circle class="wm-orbit" r="40" pathLength="100" stroke-width="5"/>
            </g>
            <circle r="35" fill="#103254"/><ellipse rx="16" ry="35"/>
            <path d="M0-35v70M-35 0h70M-30-18q30 10 60 0M-30 18q30-10 60 0"/>
          </g>
        </g>
        <g fill="#4ee5d5"><circle cx="8" cy="68" r="3.5"/><circle cx="236" cy="86" r="3.5"/><circle cx="228" cy="32" r="3"/><circle class="wm-halo" cx="228" cy="32" r="9" opacity=".13"/><circle cx="17" cy="121" r="3.5"/></g>
      </svg>
    </div>
    @if($services->count() > 1)
      <details class="sw-index">
        <summary><svg class="sw-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7l9-5 9 5v10l-9 5-9-5zM3 7l9 5 9-5M12 12v10"/></svg>{{ __('ui.pnl_quick') }}</summary>
        <nav aria-label="{{ __('ui.sec_hosting') }}">
          @foreach($services as $host)
            <a href="#sw-host-{{ $host->id }}"><bdi>{{ $host->domain ?: \App\Support\PanelText::text($host->name) }}</bdi></a>
          @endforeach
        </nav>
      </details>
    @endif
  </header>

  @include('account.partials.lens', ['secCounts' => $secCounts, 'secLens' => 'hosting'])
  @include('account.partials.sec-hosting', ['items' => $services, 'room' => true, 'hostingWorkspace' => true])
</div>
@include('account.partials.svc-js')
@endsection
