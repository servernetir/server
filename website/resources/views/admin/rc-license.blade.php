@extends('admin.layout')
@section('title', 'اتصال لایسنس‌ها')
@section('nav_settings', 'on')
@section('content')
<section dir="rtl" style="max-width:760px;margin:2rem auto;line-height:2;padding:20px">
  <h1>لایسنس‌های RCLicense</h1>
  <p>{{ $connected ? 'کلید رمزگذاری شده است' : 'کلید ثبت نشده است' }} · {{ $enabled ? 'فروش فعال است' : 'فقط استعلام' }} · {{ $review }} سفارش در انتظار بررسی یا اجرا</p>
  @if(isset($status['balance']))
    <p role="status">هر سه پاسخ تأیید شد. ۲۶ محصول و ۷ بسته، دوره‌های ۱ و ۳ ماهه، موجودی Bronze برابر <bdi>USD {{ $status['balance'] }}</bdi> است.</p>
  @elseif($status)
    <p role="alert">اتصال یا تطبیق کاتالوگ انجام نشد. فروش جدید را تا بررسی وضعیت متوقف نگه دارید.</p>
  @endif
  @unless($enabled)
    <form method="post" autocomplete="off">@csrf
      <label>کلید API نمایندگی <input required type="password" name="password" dir="ltr" autocomplete="new-password" maxlength="32" minlength="32"></label>
      <button type="submit" name="action" value="connect">بررسی و ذخیرهٔ رمزگذاری‌شده</button>
    </form>
    <p>فقط موجودی و قیمت‌ها خوانده می‌شوند. اتصال، سفارشی ثبت نمی‌کند و فروش را باز نمی‌کند.</p>
  @endunless
  @if($connected)
    <form method="post">@csrf
      <button name="action" value="check">آزمایش بدون خرید</button>
      @if($enabled)<button name="action" value="pause">توقف فروش و اجرای سفارش‌ها</button>@endif
    </form>
    @unless($enabled)
      <form method="post" style="margin-top:2rem">@csrf
        <label><input type="checkbox" name="verified" value="1" required> مجوز فروش و آزمون صدور، تمدید، مبلغ برداشت و تاریخ انقضا را تأیید کرده‌ام.</label>
        <button name="action" value="enable">فعال‌سازی فروش خودکار</button>
      </form>
    @endunless
  @endif
</section>
@endsection
