@extends('panel.layout')
@section('title', __('ui.sec_page_servers'))

{{-- اتاقِ سرور. کارت است نه جدول، و این عمدی است: IP و خطِ SSH داخلِ
     `.pnl-tw{overflow-x:auto}` روی گوشی افقی اسکرول می‌شدند. --}}

@section('panel')

<header class="cw-hero sn-assets">
  <div>
    <p class="cw-eyebrow">{{ __('workspace.eyebrow') }}</p>
    <h1>{{ __('ui.sec_servers') }}</h1>
    <p class="cw-lead">{{ __('ui.sec_servers_lead') }}</p>
  </div>
  <div class="cw-orbit" aria-hidden="true"><svg class="icon"><use href="#i-cloud"/></svg></div>
</header>

@include('account.partials.lens', ['secCounts' => $secCounts, 'secLens' => 'servers'])
@include('account.partials.sec-servers', ['items' => $services, 'room' => true])
@include('account.partials.svc-js')
@endsection
