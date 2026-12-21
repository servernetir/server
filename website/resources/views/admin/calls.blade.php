@extends('admin.layout')
@section('title', 'تماس‌ها')
@section('nav_calls', 'on')
@section('content')

@if(auth()->user()->isAdmin())
<section class="sn-desk-head">
  <div><h2>میز تماس و پذیرش</h2><p>گفت‌وگو، یادداشت منشی و صدای ضبط‌شده را کنار هم مرور کنید.</p></div>
  <a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="https://servernet.cloud/reception/"><svg class="icon"><use href="#i-headset"/></svg>ورود به میز منشی</a>
</section>
@if(request()->filled('customer'))
  <p class="sn-scope">پروندهٔ مشتری {{ fa_num(request()->integer('customer')) }} · <a href="/admin/calls">نمایش همهٔ مشتریان</a></p>
@endif
@endif
<div class="ad-toolbar sn-call-tools" style="justify-content:space-between;flex-wrap:wrap;gap:12px">
  <div class="ad-tabs">
    <a href="{{ request()->fullUrlWithQuery(['f'=>'all','page'=>null]) }}"       class="{{ $filter === 'all' ? 'on' : '' }}">همه ({{ fa_num($counts['all']) }})</a>
    <a href="{{ request()->fullUrlWithQuery(['f'=>'missed','page'=>null]) }}"    class="{{ $filter === 'missed' ? 'on' : '' }}">از دست رفته ({{ fa_num($counts['missed']) }})</a>
    <a href="{{ request()->fullUrlWithQuery(['f'=>'incoming','page'=>null]) }}"  class="{{ $filter === 'incoming' ? 'on' : '' }}">ورودی ({{ fa_num($counts['incoming']) }})</a>
    <a href="{{ request()->fullUrlWithQuery(['f'=>'outgoing','page'=>null]) }}"  class="{{ $filter === 'outgoing' ? 'on' : '' }}">خروجی ({{ fa_num($counts['outgoing']) }})</a>
    <a href="{{ request()->fullUrlWithQuery(['f'=>'unmatched','page'=>null]) }}" class="{{ $filter === 'unmatched' ? 'on' : '' }}">ناشناس ({{ fa_num($counts['unmatched'] ?? 0) }})</a>
    @if(auth()->user()->isAdmin())
      @foreach(['desk'=>'پذیرش', 'notes'=>'دارای یادداشت', 'recorded'=>'ضبط‌های شناسایی‌شده'] as $key => $label)
        <a href="{{ request()->fullUrlWithQuery(['f'=>$key,'page'=>null]) }}" class="{{ $filter === $key ? 'on' : '' }}">{{ $label }}</a>
      @endforeach
    @endif
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <form method="get" action="/admin/calls" style="display:flex;gap:8px">
      @if(request()->filled('customer'))<input type="hidden" name="customer" value="{{ request()->integer('customer') }}">@endif
      <input type="hidden" name="f" value="{{ $filter }}">
      <input type="search" name="q" value="{{ $q }}" placeholder="شمارهٔ تماس‌گیرنده…"
             style="background:var(--surface2);border:1px solid var(--line);border-radius:9px;color:var(--text);padding:8px 12px;min-width:200px;font:inherit">
      <button class="btn btn-glass" type="submit"><svg class="icon"><use href="#i-search"/></svg>جستجو</button>
    </form>

    {{-- ══ شماره‌گیرِ دلخواه ══
         خواستهٔ کارفرما: «مشتریم نبود هم بتوانم تماس بگیرم.»

         ⚠️ این فقط برای **مدیر** است، نه نقشِ نویسنده — تماس پول خرج می‌کند و
         از خطِ شرکت می‌رود. همان تفکیکی که روتِ تماس با مشتری دارد.

         ⚠️ فرم `data-confirm` دارد چون برخلافِ دکمهٔ تماس با مشتری، این‌جا
         مقصد **تایپ** می‌شود و یک رقمِ اشتباه یعنی زنگ‌زدن به یک غریبه با
         شمارهٔ ما روی کالر آی‌دی. --}}
    @if(auth()->user()->isAdmin() && $dialer['ready'])
      <form method="post" action="/admin/calls/dial" style="display:flex;gap:8px"
            data-confirm="با این شماره تماس گرفته شود؟ اول {{ $dialer['agent'] }} زنگ می‌خورد، بعد مقصد.">
        @csrf
        <input type="tel" name="number" required inputmode="tel" dir="ltr" placeholder="۰۹۱۲۳۴۵۶۷۸۹"
               style="background:var(--surface2);border:1px solid var(--line);border-radius:9px;color:var(--text);padding:8px 12px;min-width:170px;font:inherit">
        <button class="btn btn-primary" type="submit"><svg class="icon"><use href="#i-phone"/></svg>تماس</button>
      </form>
    @elseif(auth()->user()->isAdmin())
      {{-- علتِ نبودن دیده می‌شود، وگرنه «چرا دکمه نیست؟» خودش یک تیکت است --}}
      <span style="font-size:12px;color:#fbbf24;align-self:center">{{ $dialer['why'] }}</span>
    @endif
  </div>
</div>

@if($notReady)
  <div class="ad-panel"><p style="padding:20px;color:#fbbf24">جدول تماس‌ها روی این سرور هنوز ساخته نشده. پس از اجرای مهاجرت، تماس‌ها این‌جا نمایش داده می‌شوند.</p></div>
@else
<div class="ad-panel">
  <div class="ad-panel-h"><h2>گزارش تماس‌ها</h2></div>

  @if($calls->isEmpty())
    <p style="padding:20px;color:var(--muted)">
      {{ $q !== '' || $filter !== 'all' || request()->filled('customer') ? 'تماسی با این جستجو پیدا نشد.' : 'هنوز تماسی ثبت نشده. اگر وبهوک تازه وصل شده، اولین تماس چند لحظه بعد این‌جا می‌آید.' }}
    </p>
  @else
    @include('admin.partials.call-history', ['profileId' => auth()->user()->isAdmin() && request()->filled('customer') ? request()->integer('customer') : null, 'report' => true])
  @endif
</div>

{{ $calls->links() }}
@endif

@endsection
