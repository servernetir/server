<!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>اتصال آراز به حساب سرورنت</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f1f6fa;color:#102e42;font:16px/2 Tahoma,sans-serif;min-height:100dvh;display:grid;place-items:center}
main{width:min(92%,460px);padding:26px;background:white;border:1px solid #d6e2e9;border-radius:22px;margin:20px 0}
small{color:#06735e}h1{font-size:22px;margin:6px 0}p{color:#38566b}bdi{overflow-wrap:anywhere}button,a{display:block;width:100%;border:0;padding:10px;border-radius:12px;background:#006c60;color:white;text-decoration:none;text-align:center;cursor:pointer;font:inherit;margin-top:16px}
button.danger{background:#9c3041}a.back{background:#ebf0f5;color:#25445b}input{width:18px;height:18px;vertical-align:middle}label{font-size:14px}
</style></head><body><main>
<small>سرورنت / آراز</small><h1>اتصال به بله</h1>
<p>حساب سرورنت <bdi>{{ $customer->displayName() }}</bdi> · شمارهٔ {{ $customer->id }}</p>
@if ($link)
<p>حساب بله با شناسهٔ <bdi>{{ $link['chat'] }}</bdi> متصل است. با قطع اتصال، دسترسی از این شناسه و نشست استودیوی بله لغو می‌شود.</p>
<form method="post">@csrf
<input type="hidden" name="version" value="{{ $link['version'] }}">
<button class="danger" name="action" value="unlink">قطع اتصال آراز</button></form>
@elseif ($pending)
<p>فقط اگر خودت از بله با شناسهٔ <bdi>{{ $pending['chat'] }}</bdi> وارد شدی، ادامه بده.</p>
<p>آراز در گفت‌وگوی خصوصی، خلاصهٔ سرویس‌ها، کیف پول و تیکت‌ها را نشان می‌دهد. هرکس به این حساب بله دسترسی داشته باشد می‌تواند وارد استودیوی تو شود و سایت‌ها و سرویس‌هایت را مدیریت کند. هزینهٔ مدل‌های پولی طبق تعرفه از اعتبارت کم می‌شود.</p>
<p>برای قطع دسترسی در همین صفحه «قطع اتصال» را بزن یا در ربات <bdi>/unlink</bdi> بفرست.</p>
<form method="post">@csrf
<input type="hidden" name="nonce" value="{{ $pending['nonce'] }}">
<label><input type="checkbox" name="notify" value="1"> نتیجهٔ درخواست‌های تغییر و انتشار را در بله خبر بده.</label>
<button name="action" value="allow">اتصال حساب و ورود به استودیو</button></form>
@else
<p>هنوز حسابی متصل نیست. در گفت‌وگوی خصوصی آراز روی «باز کردن» بزن و اتصال را در همین صفحه تأیید کن.</p>
<a href="https://ble.ir/servernetbot">رفتن به ربات سرورنت</a>
@endif
<a class="back" href="/account">بازگشت به پنل</a>
</main></body></html>
