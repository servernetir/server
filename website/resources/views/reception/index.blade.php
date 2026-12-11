<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>میز پذیرش تلفنی | ServerNet</title>
  <link rel="icon" href="{{ asset('favicon.svg') }}">
  <link rel="stylesheet" href="{{ asset_ver('assets/css/reception-desk.css') }}">
</head>
<body>
  <header class="top">
    <div><span class="brand">SERVERNET</span><h1>میز پذیرش تلفنی</h1></div>
    <div class="top-end">
      <span id="connection" class="pill" role="status">در حال اتصال به پنل…</span>
      <span class="operator">{{ auth('web')->user()->name }}</span>
      <button class="secondary" type="button" id="security-open">تغییر رمز میز پذیرش</button>
      @if(auth('web')->user()->isAdmin())
      <a class="secondary" href="/admin">پنل مدیریت</a>
      @endif
      <form method="post" action="/admin/logout">@csrf<button class="secondary" type="submit">خروج</button></form>
    </div>
  </header>
  <main id="desk" data-poll="{{ route('reception.poll', [], false) }}" data-history="{{ route('reception.history', [], false) }}" data-detail="{{ route('reception.detail', ['id' => 0], false) }}" data-login="{{ route('reception.login', [], false) }}">
    <div class="notice" id="notice" role="status">تماس از دفتر شما دریافت می‌شود؛ وضعیت زنده پس از دریافت رویداد نمایش داده خواهد شد.</div>
    <div class="layout">
      <aside class="panel inbox">
        <h2>تماس‌های ورودی</h2>
        <p class="muted small">سوابق ۳۰ روز اخیر • فقط خط مجاز</p>
        <div class="history-nav"><button id="recent" type="button" class="secondary">تماس‌های تازه</button><button id="older" type="button" class="secondary">سوابق قدیمی‌تر</button></div>
        <div id="calls" class="calls" aria-label="فهرست تماس‌ها"></div>
        <div class="history-nav" id="pages" hidden><button id="prev" class="secondary" type="button">قبلی</button><span id="page-number"></span><button id="next" class="secondary" type="button">بعدی</button></div>
        <p class="muted small" id="last-event"></p>
      </aside>

      <section class="panel primary">
        <div id="empty" class="empty"><span class="empty-symbol" aria-hidden="true">☎</span><h2>آماده پذیرش تماس</h2><p>با دریافت اولین رویداد تماس، شماره تماس‌گیرنده و پرونده مرتبط نمایش داده می‌شود.</p></div>
        <div id="selected" hidden>
          <div class="call-top">
            <div><span id="state" class="pill">تماس</span><h2 id="number" dir="ltr"></h2><p id="started" class="muted"></p><p id="ended" class="muted small"></p></div>
            <div class="clock"><span id="time-label" class="small muted">زمان سپری‌شده</span><strong id="duration" dir="ltr">—</strong><small>مدت کل تماس؛ ممکن است شامل انتظار باشد</small></div>
          </div>
          <section class="customer">
            <div class="customer-head"><span class="avatar" aria-hidden="true">SN</span><div><h2 id="customer-name">در حال بررسی…</h2><span id="match-status" class="muted small"></span></div></div>
            <p id="greeting" class="greeting">سلام، وقت شما بخیر. سرورنت، بفرمایید در خدمتم.</p>
            <p class="privacy">شماره تماس احراز هویت نیست؛ ابتدا هویت را تأیید کنید. اطلاعات حساب و اعتبار را بدون احراز هویت از مسیر رسمی اعلام نکنید.</p>
            <div id="customer-data" hidden>
              <div class="wallet">
                <div><span>موجودی کیف پول</span><strong id="balance">—</strong></div>
                <div><span>اعتبار قابل استفاده</span><strong id="available">—</strong></div>
              </div>
              <h3>سرویس‌ها و دامنه‌های مشتری</h3>
              <div id="services" class="services"></div>
              <p class="muted small">وضعیت ثبت‌شده سرویس، نه نتیجه آزمون زنده ماشین.</p>
            </div>
          </section>

          <form id="note-form" class="note">
            <h3>ثبت نتیجه تماس</h3>
            <label for="caller-name" id="name-label">نام و نام خانوادگی تماس‌گیرنده</label>
            <input id="caller-name" maxlength="120" autocomplete="off" placeholder="نام اعلام‌شده توسط تماس‌گیرنده">
            <label for="summary">خلاصه درخواست مشتری</label>
            <textarea id="summary" rows="5" maxlength="4000" required placeholder="موضوع تماس، درخواست، نتیجه راهنمایی یا ارجاع به تیکت…"></textarea>
            <p class="small muted">رمز عبور، کد یک‌بارمصرف، کلید API و داده بانکی ثبت نکنید.</p>
            <div class="form-actions"><button type="submit" id="save" class="primary-button">ذخیره خلاصه تماس</button><button type="button" id="reload" class="secondary" hidden>بازخوانی نسخه سرور</button><span role="status" id="save-state" class="muted small"></span></div>
          </form>
        </div>
      </section>

      <aside class="panel assistant">
        <div class="assistant-brand">A<span>راز</span></div>
        <h2>دستیار هوشمند منشی</h2>
        <p class="muted">محل اختصاصی اتصال آراز در مرحله بعد. در این نسخه، هیچ داده‌ای به مدل هوش مصنوعی ارسال نمی‌شود.</p>
        <div class="assistant-placeholder"><strong>راهنمای تماس</strong><p>برای موضوعات تخصصی، مشتری را به بخش تیکت در پنل کاربری سرورنت هدایت کنید.</p><span dir="ltr" class="address">console.servernet.cloud</span></div>
        <div class="assistant-placeholder"><strong>خوشامدگویی استاندارد</strong><p>سلام، وقت شما بخیر. سرورنت، بفرمایید در خدمتم.</p></div>
        <div class="assistant-placeholder"><strong>تماس‌گیرنده جدید</strong><p>نام و نام خانوادگی، موضوع و خلاصه درخواست را ثبت کنید. اگر نام اعلام نشد، آن را حدس نزنید.</p></div>
      </aside>
    </div>
  </main>
  <dialog id="security-dialog"><form id="security-form" class="note"><h3>تغییر رمز ورود</h3><label>رمز فعلی</label><input id="current-pin" type="password" inputmode="numeric" required><label>رمز جدید (۶ تا ۱۲ رقم)</label><input id="new-pin" type="password" inputmode="numeric" pattern="[0-9]{6,12}" minlength="6" maxlength="12" required><label>تکرار رمز جدید</label><input id="new-pin-confirm" type="password" required><div class="form-actions"><button class="primary-button">ذخیره</button><button type="button" id="security-close" class="secondary">بستن</button></div><p id="security-state"></p></form></dialog>
  <script defer src="{{ asset_ver('assets/js/reception-desk.js') }}"></script>
</body>
</html>
