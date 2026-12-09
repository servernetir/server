@extends('panel.layout')
@section('title', 'ورود مدیر فضای گفت‌وگو')
@section('panel')
<section class="pnl-card" dir="rtl">
  <h1>ورود مدیر فضای گفت‌وگو</h1>
  <p>با این اطلاعات وارد شوید. پس از اولین ورود می‌توانید رمز را در تنظیمات حسابتان تغییر دهید.</p>
  <dl>
    <dt>نام کاربری</dt><dd><code dir="ltr">owner</code></dd>
    <dt>رمز اولیه</dt><dd><code dir="ltr">{{ $initialPassword }}</code></dd>
  </dl>
  <a class="pnl-btn" href="{{ $instance->webUrl() }}/admin" target="_blank" rel="noopener noreferrer">ورود به مدیریت</a>
  <a href="{{ lroute('account.cloud.show', $service) }}">بازگشت به سرویس</a>
</section>
@endsection
