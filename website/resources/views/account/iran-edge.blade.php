@extends('panel.layout')
@section('title','فضای ذخیره‌سازی ابری ایران | سرورنت')
@push('panel-head')
  @include('partials.iran-edge-style')
@endpush
@section('panel')
@php
  $money = static fn($amt) => fa_num(number_format($amt)).' تومان';
@endphp
<div class="snedge ed-stack" dir="rtl">
  <header class="ed-row">
    <div><span class="ed-accent">سرورنت ‌ / ‌ ایران</span><h1>فضای ذخیره‌سازی ابری</h1></div>
    <a class="ed-btn ed-lite" href="{{ lroute('account.topup') }}">شارژ کیف پول ‌ +</a>
  </header>
  @if($errors->any())<div class="ed-note ed-warn" role="alert">{{ $errors->first() }}</div>@endif
  @if($orders->isNotEmpty())
    <h2>سرویس‌های من</h2>
    <div class="ed-service-list">
      @foreach($orders as $row)
        <article class="ed-box ed-stack">
          <div class="ed-row"><span>فضای خصوصی</span>@include('partials.iran-edge-status',['edgeRow'=>$row])</div>
          <h3><bdi>{{ $row->input['label'] }}</bdi></h3>
          @if($row->paid_until)<small>پایان دوره ‌ {{ sdate($row->paid_until) }}</small>@endif
          <a class="ed-btn ed-lite" href="{{ lroute('account.iran-edge.show',$row->id) }}">{{ $row->usable() ? 'مدیریت فایل‌ها' : 'پیگیری سفارش' }} ←</a>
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
    <div class="ed-row"><strong>فضای خصوصی ۲۵ گیگابایتی</strong>
      @if($item['price'])<b>{{ $money($item['price']) }} ‌ / ‌ ۳۰ روز</b>@endif
    </div>
    <p>۲۵ گیگابایت دانلود در هر دوره. حداکثر ۱۰۰۰ فایل تا ۳۲ مگابایت برای هر فایل. مدیریت فایل‌ها تنها از پنل و بدون کلید مستقیم S3 انجام می‌شود.</p>
    @if(!$item['open'])
      <div class="ed-note ed-warn">فروش و تمدید این سرویس در حال حاضر در دسترس نیست. مبلغی از کیف پول برداشت نمی‌شود.</div>
    @elseif(!$canBuy)
      <div class="ed-row"><span>برای سفارش باید هویت حساب با شاهکار تأیید شود.</span><a class="ed-btn" href="{{ lroute('account.verify') }}">تکمیل احراز هویت</a></div>
    @elseif($pending)
      @php($q=$pending['quote'])
      <div class="ed-bill">
        <div class="ed-row"><strong>{{ $q['renew']?'تمدید':'سفارش جدید' }}</strong><bdi>{{ $q['input']['label'] }}</bdi></div>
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
          <a class="ed-btn ed-lite" href="{{ lroute('account.iran-edge.index',['edit'=>1]) }}#order">بازگشت</a></div>
        </form>
      @endif
    @else
      <form class="ed-stack" method="post" action="{{ lroute('account.iran-edge.quote') }}">@csrf
        <input type="hidden" name="sku" value="objects">
        <label>نام فضای من<input name="label" placeholder="مثلاً اسناد پروژه" required maxlength="64" autocomplete="off"></label>
        <div class="ed-row"><small>بدون برداشت از کیف پول</small><button type="submit" class="ed-btn">بررسی ظرفیت و قیمت نهایی ←</button></div>
      </form>
    @endif
    <small>قیمت پایه پیش از مالیات است. دوره از لحظهٔ تحویل شروع می‌شود. در صورت تأیید نشدن تحویل تا یک ساعت، مبلغ به کیف پول برمی‌گردد. تمدید فقط با درخواست شما در هفت روز آخر ممکن است.</small>
  </section>
</div>
@endsection
