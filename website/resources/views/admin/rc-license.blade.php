@extends('admin.layout')
@section('title', 'اتصال لایسنس‌ها')
@section('nav_settings', 'on')
@section('content')
<section dir="rtl" style="max-width:760px;margin:2rem auto;line-height:2;padding:20px">
  <h1>لایسنس‌های RCLicense</h1>
  <p>{{ $connected ? 'کلید رمزگذاری شده است' : 'کلید ثبت نشده است' }} · {{ $enabled ? 'فروش فعال است' : 'فقط استعلام' }} · {{ $review->total() }} سفارش در انتظار بررسی یا اجرا</p>
  @if(isset($status['balance']))
    <p role="status">هر سه پاسخ تأیید شد. ۲۶ محصول و ۷ بسته، دوره‌های ۱ و ۳ ماهه، موجودی Bronze برابر <bdi>USD {{ $status['balance'] }}</bdi> است.</p>
  @elseif($status)
    <p role="alert">اتصال یا تطبیق کاتالوگ انجام نشد. فروش جدید را تا بررسی وضعیت متوقف نگه دارید.</p>
  @endif
  @unless($connected)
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
        <label><input type="checkbox" name="verified" value="1" required> فروش هر ۳۳ مورد و ارجاع سفارش‌های نیازمند بررسی به صف دستی را فعال می‌کنم. آزمون پولی صدور و تمدید انجام نشده است.</label>
        <button name="action" value="enable">فعال‌سازی فروش با پیگیری دستی</button>
      </form>
    @endunless
  @endif
  @if($review->count())
    <h2>سفارش‌های پرداخت‌شده در انتظار تحویل</h2>
    <p>پیش از هر اقدام، وضعیت آی‌پی و سوابق برداشت نمایندگی را تطبیق دهید. درخواست نامشخص را تکرار نکنید.</p>
    @foreach($review as $row)
      @php
        $job = \App\Services\Billing\RcOrders::job($row);
        $reason = match ($job['reason'] ?? $job['state']) {
          'capacity' => 'نیاز به تأمین اعتبار و تحویل دستی · ارسال نشده',
          'paid' => 'در صف خودکار',
          'preflight' => 'بررسی تأمین‌کننده پیش از ارسال ناموفق بود',
          'dispatching' => 'در حال ارسال یا در انتظار تطبیق',
          'payment' => 'بررسی مشخصات فاکتور',
          default => 'پاسخ نامشخص · ابتدا سوابق نمایندگی بررسی شود',
        };
      @endphp
      <article style="padding:1rem;border-block-start:1px solid #8794ab66">
        <b>سرویس #{{ $row->id }} · فاکتور #{{ $job['invoice'] }} · {{ isset($job['remote']) ? 'تمدید' : 'صدور' }}</b>
        <p><bdi>{{ $row->name }} · {{ $row->domain }}</bdi> · {{ $job['months'] }} ماه · {{ $reason }}</p>
      </article>
    @endforeach
    {{ $review->links() }}
  @endif
</section>
@endsection
