@extends('layouts.site')
@php
  $store = $sku === 'objects';
  $item = $offers[$sku];
  $title = $store ? 'فضای ذخیره‌سازی ابری ایران' : 'شبکه توزیع محتوای ایران';
  $lead = $store ? 'فایل‌های پروژه را در فضای خصوصی نگه دارید. بدون نصب نرم‌افزار، از پنل سرورنت فایل بفرستید و دریافت کنید.' : 'فایل‌های سایت را از نزدیک‌ترین نقطه به بازدیدکننده برسانید. با اتصال یک زیردامنه، مدیریت DNS اصلی نزد شما می‌ماند.';
  $features = $store ? [
    ['۲۵ گیگابایت فضا','فضایی مستقل از دیسک سرور، برای نگهداری اسناد، تصاویر و فایل‌های پروژه. تا ۱۰۰۰ فایل و حداکثر ۳۲ مگابایت برای هر فایل.'],
    ['۲۵ گیگابایت دانلود','با هر تمدید ۳۰روزه به سهمیهٔ دانلودتان اضافه می‌شود. مصرف و مانده را در پنل ببینید.'],
    ['فقط در حساب شما','مدیریت فایل‌ها در پنل فارسی است. این بسته لینک عمومی، کلید مستقیم S3 یا اشتراک‌گذاری خارجی ندارد.'],
  ] : [
    ['مالکیت زیردامنه','برای نشانی دلخواهتان مثل static.example.com یک رکورد TXT اضافه کنید. پیش از پرداخت آن را بررسی می‌کنیم.'],
    ['اتصال به سرور اصلی','نشانی عمومی IPv4 را ثبت کنید. سرور اصلی باید برای همان دامنه روی پورت ۴۴۳ با HTTPS پاسخ دهد.'],
    ['انتقال ترافیک','پس از آماده شدن سرویس، رکورد CNAME را در DNS خود تنظیم کنید. انتشار رکورد و صدور گواهی زمان می‌برد.'],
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
      <a class="ed-btn ed-lite" href="{{ lroute($store?'iran-edge.cdn':'iran-edge.objects') }}">{{ $store?'شبکه توزیع محتوا':'فضای ذخیره‌سازی ابری' }} ←</a>
      <a href="{{ url('/vps/iran') }}">سرور مجازی ایران</a>
    </div>
  </nav>
  <section class="ed-mast">
    <div class="ed-stack">
      <div class="ed-brow">{{ $store ? 'مدیریت خصوصی فایل‌ها' : 'CDN برای زیردامنهٔ شما' }}</div>
      <h1>{{ $title }}</h1>
      <p>{{ $lead }}</p>
      @if($item['price'])
        <div><div class="ed-hero-price">{{ fa_num(number_format($item['price'])) }} تومان</div>
        <small>برای ۳۰ روز، پیش از مالیات ‌ · ‌ تمدید دستی</small></div>
      @endif
      <div class="ed-actions">
        @if($item['open'])
          <a class="ed-btn ed-mint" href="{{ lroute('account.iran-edge.index',['product'=>$sku]) }}#order">{{ $store?'انتخاب نام و خرید فضا':'بررسی مالکیت و سفارش' }} ‌ ←</a>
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
      @if($store)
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
      @else
        <g stroke="#86caff" opacity=".48"><circle cx="230" cy="172" r="146"/><ellipse cx="230" cy="172" rx="83" ry="146"/>
          <ellipse cx="230" cy="172" rx="146" ry="61"/><path d="M84 172H376M230 26V318"/></g>
        @foreach([[50,128,112,30],[394,74,300,42],[370,289,307,323],[80,269,133,299],[418,192,365,136]] as [$x,$y,$cx,$cy])
          <path d="M230 172 Q{{ $cx }} {{ $cy }} {{ $x }} {{ $y }}" stroke="#358cd0" stroke-width="3"/>
          <path class="ed-travel" d="M230 172 Q{{ $cx }} {{ $cy }} {{ $x }} {{ $y }}" stroke="#98ffed" stroke-width="4" stroke-linecap="round"/>
          <circle cx="{{ $x }}" cy="{{ $y }}" r="16" stroke="#8affea" fill="#113561"/><circle cx="{{ $x }}" cy="{{ $y }}" r="6" fill="#7ef6df"/>
        @endforeach
        <g class="ed-float"><path d="M230 112 284 142V203L230 234 176 203V142Z" fill="url(#ed-sheet)" stroke="#ddfffe" stroke-width="2"/>
          <path d="M176 142 230 172V234L176 203Z" fill="#3972bd"/><path d="M284 142 230 172V234L284 203Z" fill="#205692"/></g>
      @endif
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
    <article class="ed-box"><h2>{{ $store?'اگر سهمیه تمام شود چه می‌شود؟':'چه زمانی سایت از CDN استفاده می‌کند؟' }}</h2>
      <p>{{ $store?'تا آزاد شدن ظرفیت، بارگذاری تازه متوقف می‌شود. اگر سهمیهٔ دانلود تمام شود، برای دریافت فایل باید سهمیهٔ دورهٔ بعد را تهیه کنید. هزینهٔ اضافی خودکار ندارید.':'تحویل به معنی آماده بودن تنظیمات است. پس از انتشار CNAME و تأیید گواهی، وضعیت زیردامنه را پیش از تغییر نشانی فایل‌های سایت بررسی کنید.' }}</p>
    </article>
  </section>
</div>
@endsection
