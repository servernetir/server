@extends('panel.layout')
@section('title','فضای ابری و شبکه توزیع محتوای ایران | سرورنت')
@push('panel-head')
  @include('partials.iran-edge-style')
@endpush
@section('panel')
@php
  $objects = $sku === 'objects';
  $item = $offers[$sku];
  $money = static fn($amt) => fa_num(number_format($amt)).' تومان';
@endphp
<div class="snedge ed-stack" dir="rtl">
  <header class="ed-row">
    <div><span class="ed-accent">سرورنت ‌ / ‌ ایران</span><h1>فضای ابری و CDN</h1></div>
    <a class="ed-btn ed-lite" href="{{ lroute('account.topup') }}">شارژ کیف پول ‌ +</a>
  </header>
  @if($errors->any())<div class="ed-note ed-warn" role="alert">{{ $errors->first() }}</div>@endif
  @if($orders->isNotEmpty())
    <h2>سرویس‌های من</h2>
    <div class="ed-service-list">
      @foreach($orders as $row)
        <article class="ed-box ed-stack">
          <div class="ed-row"><span>{{ $row->sku === 'objects' ? 'فضای خصوصی':'شبکه توزیع محتوا' }}</span>@include('partials.iran-edge-status',['edgeRow'=>$row])</div>
          <h3><bdi>{{ $row->input['label'] ?? $row->input['domain'] }}</bdi></h3>
          @if($row->paid_until)<small>پایان دوره ‌ {{ sdate($row->paid_until) }}</small>@endif
          <a class="ed-btn ed-lite" href="{{ lroute('account.iran-edge.show',$row->id) }}">{{ $row->usable() ? ($row->sku==='objects'?'مدیریت فایل‌ها':'تنظیمات اتصال') : 'پیگیری سفارش' }} ←</a>
        </article>
      @endforeach
    </div>
    @if($orders->hasPages())
      <nav class="ed-actions">
        @if($orders->previousPageUrl())<a href="{{ $orders->previousPageUrl() }}">صفحهٔ قبل</a>@endif
        @if($orders->nextPageUrl())<a href="{{ $orders->nextPageUrl() }}">صفحهٔ بعد</a>@endif
      </nav>
    @endif
  @endif
  <section id="order" class="ed-box ed-stack">
    <div class="ed-row"><h2>{{ $pending ? 'تأیید پرداخت' : 'سفارش سرویس' }}</h2><small>موجودی کیف پول ‌ <b>{{ $money($balance) }}</b></small></div>
    <nav class="ed-tabs" aria-label="انتخاب سرویس">
      <a href="{{ lroute('account.iran-edge.index',['product'=>'objects']) }}#order" @if($objects) aria-current="page" @endif>فضای ابری</a>
      <a href="{{ lroute('account.iran-edge.index',['product'=>'cdn']) }}#order" @if(!$objects) aria-current="page" @endif>توزیع محتوا</a>
    </nav>
    <div class="ed-row"><strong>{{ $objects?'فضای خصوصی ۲۵ گیگابایتی':'CDN برای یک زیردامنه' }}</strong>
      @if($item['price'])<b>{{ $money($item['price']) }} ‌ / ‌ ۳۰ روز</b>@endif
    </div>
    <p>{{ $objects ? '۲۵ گیگابایت دانلود در هر دوره. حداکثر ۱۰۰۰ فایل تا ۳۲ مگابایت برای هر فایل. مدیریت فایل‌ها تنها از پنل و بدون کلید مستقیم S3 انجام می‌شود.' : 'ابتدا مالکیت زیردامنه را با یک رکورد TXT تأیید کنید. پس از پرداخت، تنظیمات اتصال را تحویل می‌گیرید. برای انتقال ترافیک باید CNAME را در پنل دامنه ثبت کنید.' }}</p>
    @if(!$item['open'])
      <div class="ed-note ed-warn">فروش و تمدید این سرویس در حال حاضر در دسترس نیست. مبلغی از کیف پول برداشت نمی‌شود.</div>
    @elseif(!$canBuy)
      <div class="ed-row"><span>برای سفارش باید هویت حساب با شاهکار تأیید شود.</span><a class="ed-btn" href="{{ lroute('account.verify') }}">تکمیل احراز هویت</a></div>
    @elseif($pending)
      @php($q=$pending['quote'])
      <div class="ed-bill">
        <div class="ed-row"><strong>{{ $q['renew']?'تمدید':'سفارش جدید' }}</strong><bdi>{{ $q['input']['label'] ?? $q['input']['domain'] }}</bdi></div>
        @if(!$objects)<div class="ed-row"><span>سرور مبدأ</span><bdi>{{ $q['input']['origin'] }}</bdi></div>@endif
        <div class="ed-row"><span>مبلغ پایه</span><b>{{ $money($q['unit_irt']) }}</b></div>
        <div class="ed-row"><span>مالیات ‌ {{ fa_num($q['tax_pct']) }}٪</span><b>{{ $money($q['total']-$q['unit_irt']) }}</b></div>
        <div class="ed-row ed-sum"><strong>مبلغ پرداختی</strong><strong>{{ $money($q['total']) }}</strong></div>
      </div>
      <small>این قیمت از زمان محاسبه ۵ دقیقه اعتبار دارد. وضعیت حساب و ظرفیت در لحظهٔ پرداخت دوباره بررسی می‌شود.</small>
      @if($balance < $q['total'])
        <div class="ed-row"><span>کسری اعتبار ‌ {{ $money($q['total']-$balance) }}</span><a class="ed-btn" href="{{ lroute('account.topup') }}">افزایش موجودی</a></div>
      @else
        <form class="ed-stack" method="post" action="{{ lroute('account.iran-edge.pay') }}">
          @csrf
          <input type="hidden" name="token" value="{{ $pending['token'] }}">
          <label class="ed-check"><input type="checkbox" name="confirm" value="1" required>برداشت {{ $money($q['total']) }} از کیف پول برای {{ $q['renew']?'تمدید':'خرید' }} ۳۰روزه را تأیید می‌کنم. تمدید خودکار نیست.</label>
          <div class="ed-actions"><button class="ed-btn" type="submit">{{ $q['renew']?'پرداخت و تمدید':'پرداخت و تحویل خودکار' }}</button>
          <a class="ed-btn ed-lite" href="{{ lroute('account.iran-edge.index',['product'=>$sku,'edit'=>1]) }}#order">بازگشت</a></div>
        </form>
      @endif
    @elseif($objects)
      <form class="ed-stack" method="post" action="{{ lroute('account.iran-edge.quote') }}">@csrf
        <input type="hidden" name="sku" value="objects">
        <label>نام فضای من<input name="label" placeholder="مثلاً اسناد پروژه" required maxlength="64" autocomplete="off"></label>
        <div class="ed-row"><small>بدون برداشت از کیف پول</small><button type="submit" class="ed-btn">بررسی ظرفیت و قیمت نهایی ←</button></div>
      </form>
    @else
      <form class="ed-stack" method="post" action="{{ lroute('account.iran-edge.proof') }}">@csrf
        <div class="ed-split">
          <label>زیردامنه<input type="text" name="domain" dir="ltr" placeholder="static.example.com" value="{{ $proof['domain'] ?? '' }}" required maxlength="238"></label>
          <label>IPv4 عمومی مبدأ<input type="text" name="origin" dir="ltr" placeholder="203.0.113.10" value="{{ $proof['origin'] ?? '' }}" required maxlength="15"></label>
        </div>
        <div class="ed-row"><small>مبدأ باید روی پورت ۴۴۳ با HTTPS پاسخ دهد.</small><button class="ed-btn ed-lite" type="submit">دریافت رکورد تأیید دامنه</button></div>
      </form>
      @if($proof)
        <form class="ed-stack" method="post" action="{{ lroute('account.iran-edge.quote') }}">@csrf
          <input type="hidden" name="sku" value="cdn"><input type="hidden" name="domain" value="{{ $proof['domain'] }}"><input type="hidden" name="origin" value="{{ $proof['origin'] }}">
          <p>رکورد TXT زیر را در DNS دامنه ایجاد کنید و تا تحویل سرویس نگه دارید. این مرحله ترافیک فعلی را تغییر نمی‌دهد.</p>
          <div>نام رکورد<code>_servernet-cdn.{{ $proof['domain'] }}</code></div>
          <div>مقدار<code>{{ $proof['value'] }}</code></div>
          <button class="ed-btn" type="submit">بررسی مالکیت و قیمت نهایی</button>
        </form>
      @endif
    @endif
    <small>قیمت پایه پیش از مالیات است. دوره از لحظهٔ تحویل شروع می‌شود. در صورت تأیید نشدن تحویل تا یک ساعت، مبلغ به کیف پول برمی‌گردد. تمدید فقط با درخواست شما در هفت روز آخر ممکن است.</small>
  </section>
</div>
@endsection
