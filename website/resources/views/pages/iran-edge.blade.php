@extends('layouts.site')
@php
  $title = 'فضای ذخیره‌سازی ابری ایران';
  $lead = 'فایل‌های پروژه را در فضای خصوصی نگه دارید. بدون نصب نرم‌افزار، از پنل سرورنت فایل بفرستید و دریافت کنید.';
  $features = [
    ['۲۵ گیگابایت فضا','فضایی مستقل از دیسک سرور، برای نگهداری اسناد، تصاویر و فایل‌های پروژه. تا ۱۰۰۰ فایل و حداکثر ۳۲ مگابایت برای هر فایل.'],
    ['۲۵ گیگابایت دانلود','با هر تمدید ۳۰روزه به سهمیهٔ دانلودتان اضافه می‌شود. مصرف و مانده را در پنل ببینید.'],
    ['فقط در حساب شما','مدیریت فایل‌ها در پنل فارسی است. این بسته لینک عمومی، کلید مستقیم S3 یا اشتراک‌گذاری خارجی ندارد.'],
  ];
@endphp
@section('title',$title.' | سرورنت')
@section('description',$lead)
@push('head')
  @include('partials.iran-edge-style')
@endpush
@section('content')
<div class="snedge snedge-public ed-stack" dir="rtl">
  <nav class="ed-row" aria-label="خدمات ابری ایران">
    <strong>سرورنت ‌ / ‌ خدمات ابری ایران</strong>
    <div class="ed-actions">
      <a href="{{ url('/vps/iran') }}">سرور مجازی ایران</a>
    </div>
  </nav>
  <section class="ed-mast">
    <div class="ed-stack">
      <div class="ed-brow">مدیریت خصوصی فایل‌ها</div>
      <h1>{{ $title }}</h1>
      <p>{{ $lead }}</p>
      @if($item['price'])
        <div><div class="ed-hero-price">{{ fa_num(number_format($item['price'])) }} تومان</div>
        <small>برای ۳۰ روز، پیش از مالیات ‌ · ‌ تمدید دستی</small></div>
      @endif
      <div class="ed-actions">
        @if($item['open'])
          <a class="ed-btn ed-mint" href="{{ lroute('account.iran-edge.index',['product'=>'objects']) }}#order">انتخاب نام و خرید فضا ‌ ←</a>
        @else
          <span class="ed-tag ed-warn">پذیرش سفارش جدید فعلاً بسته است</span>
        @endif
        <a class="ed-btn ed-lite" href="#details">جزئیات سرویس</a>
      </div>
      <small>خرید با حساب فارسی و تأیید شاهکار، از اعتبار کیف پول</small>
    </div>
    <svg class="ed-visual" aria-hidden="true" viewBox="0 0 460 352" fill="none">
      <defs>
        <linearGradient id="ed-sheet" x1="0" x2="1" y1="0" y2="1">
          <stop stop-color="#90f8ea"/><stop offset="1" stop-color="#438af1"/>
        </linearGradient>
        <linearGradient id="ed-side"><stop stop-color="#224383"/><stop offset="1" stop-color="#3b81c3"/></linearGradient>
        <pattern id="ed-grid" width="46" height="24" patternUnits="userSpaceOnUse"><path d="M0 12 23 0 46 12 23 24Z" stroke="#9cdafc" opacity=".14"/></pattern>
      </defs>
      <path d="M0 147 230 20 460 147 460 214 230 346 0 214Z" fill="url(#ed-grid)"/>
        <g class="ed-float">
          @foreach([124,67,10] as $dy)
            <g transform="translate(0 {{ $dy }})">
              <path d="M65 103 230 20 395 103V136L230 219 65 136Z" fill="url(#ed-side)" stroke="#82e9fb" stroke-width="1.5"/>
              <path d="M65 103 230 20 395 103 230 186Z" fill="url(#ed-sheet)" stroke="#bbfff4" stroke-width="2"/>
              <path d="M230 186V219L65 136V103Z" fill="#192d59" opacity=".7"/>
              <path d="M93 134 165 170" stroke="#7ee8f2" stroke-width="4" stroke-linecap="round"/>
              <circle cx="336" cy="151" r="4" fill="#88ffe4"/><circle cx="351" cy="143" r="4" fill="#88ffe4"/>
            </g>
          @endforeach
          <path d="M172 117 208 97 234 101 270 82 310 103 234 144Z" fill="#10396e" opacity=".9"/>
          <path d="M172 117 210 137 234 144 310 103 277 134 233 156Z" fill="#efffff"/>
        </g>
    </svg>
  </section>
  <section id="details" class="ed-trio">
    @foreach($features as [$heading,$description])
      <article class="ed-box"><span class="ed-num">{{ fa_num($loop->iteration) }}</span><h2>{{ $heading }}</h2><p dir="auto">{{ $description }}</p></article>
    @endforeach
  </section>
  <section class="ed-split">
    <article class="ed-box ed-blue"><h2>از سفارش تا تحویل</h2>
      <p>مبلغ نهایی با مالیات را پیش از پرداخت می‌بینید. پس از تأیید شما، سرویس خودکار ساخته می‌شود. اگر تا یک ساعت تحویل تأیید نشود، پردازشگر سفارش مبلغ را به کیف پول برمی‌گرداند.</p>
    </article>
    <article class="ed-box"><h2>اگر سهمیه تمام شود چه می‌شود؟</h2>
      <p>تا آزاد شدن ظرفیت، بارگذاری تازه متوقف می‌شود. اگر سهمیهٔ دانلود تمام شود، برای دریافت فایل باید سهمیهٔ دورهٔ بعد را تهیه کنید. هزینهٔ اضافی خودکار ندارید.</p>
    </article>
  </section>
</div>
@endsection
