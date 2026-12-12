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
<body class="desk-page">
  <header class="top">
    <div class="desk-brand"><img src="{{ asset('favicon.svg') }}" width="36" height="36" alt=""><h1>میز پذیرش تلفنی سرورنت</h1></div>
    <div class="top-end">
      <span id="connection" class="pill" role="status">در حال اتصال…</span>
      <button id="ring-toggle" class="secondary" type="button" aria-pressed="false">فعال‌کردن زنگ و اعلان</button>
      <button id="fullscreen" class="secondary" type="button" aria-pressed="false" hidden><span class="screen-icon" aria-hidden="true"></span><span id="fullscreen-label">تمام‌صفحه</span></button>
      <details class="account-menu"><summary>حساب منشی</summary><div class="account-actions">
        <button class="secondary" type="button" id="security-open">تغییر رمز میز پذیرش</button>
        <form method="post" action="{{ route('reception.logout', [], false) }}">@csrf<button class="secondary" type="submit">خروج از میز</button></form>
      </div></details>
    </div>
  </header>
  <main id="desk" data-poll="{{ route('reception.poll', [], false) }}" data-history="{{ route('reception.history', [], false) }}" data-detail="{{ route('reception.detail', ['id' => 0], false) }}" data-login="{{ route('reception.login', [], false) }}">
    <div id="ring-banner" class="ring-banner" hidden>
      <strong id="ring-message" role="status" aria-live="assertive"></strong>
      <button id="ring-show" class="secondary" type="button">نمایش تماس</button>
    </div>
    <div class="notice" id="notice" role="status" hidden></div>
    <div class="layout">
      <section class="panel primary" aria-labelledby="call-title">
        <h2 class="panel-heading" id="call-title">پروندهٔ تماس</h2>
        <div id="empty" class="empty"><span class="empty-symbol" aria-hidden="true">☎</span><h2>آماده پذیرش تماس</h2><p>با زنگ بعدی، مشخصات تماس اینجا نمایش داده می‌شود.</p></div>
        <div id="selected" hidden>
          <div class="call-top">
            <div><span id="state" class="pill">تماس</span><h2 id="number" dir="ltr"></h2><p id="started" class="muted"></p><p id="ended" class="muted small"></p></div>
            <div class="clock"><span id="time-label" class="small muted">زمان سپری‌شده</span><strong id="duration" dir="ltr">—</strong></div>
          </div>
          <div class="call-entry">
            <section class="customer">
              <div class="customer-head"><div><h2 id="customer-name">در حال بررسی…</h2><span id="match-status" class="muted small"></span></div></div>
              <div class="greeting"><p id="greeting"></p><select aria-label="نحوهٔ خطاب" id="honorific" hidden>
                <option value="">بدون عنوان</option><option value="آقای">آقای</option><option value="خانم">خانم</option>
              </select></div>
            </section>

            <form id="note-form" class="note" aria-labelledby="note-title">
              <h3 id="note-title">ثبت درخواست تماس‌گیرنده</h3>

              <label for="caller-name" id="name-label">نام و نام خانوادگی تماس‌گیرنده</label>
              <input id="caller-name" maxlength="120" autocomplete="off" placeholder="نام اعلام‌شده توسط تماس‌گیرنده">
              <label for="summary">درخواست و راهنمایی انجام‌شده</label>
              <textarea id="summary" rows="2" maxlength="4000" required placeholder="مشتری چه خواست و چه راهنمایی یا پیگیری‌ای براش انجام شد؟"></textarea>
              <p class="small muted">رمز و اطلاعات بانکی را در یادداشت ننویسید.</p>
              <div class="form-actions"><button type="submit" id="save" class="primary-button">ذخیره خلاصه تماس</button><button type="button" id="reload" class="secondary" hidden>بازخوانی نسخه سرور</button><span role="status" id="save-state" class="muted small"></span></div>
            </form>
          </div>
          <div id="customer-data" hidden>
            <section id="hosting-panel" class="hosting" hidden><h3>نیم‌سرورهای هاست</h3><div id="hosting-results"></div></section>
            <details class="fold" id="account-fold"><summary>سرویس‌ها و اعتبار مشتری</summary>
            <p class="small muted">اطلاعات حساب را پس از احراز هویت از مسیر رسمی اعلام کنید.</p>
            <div class="wallet">
              <div><span>موجودی کیف پول</span><strong id="balance">—</strong></div>
              <div><span>اعتبار قابل استفاده</span><strong id="available">—</strong></div>
            </div>
            <div id="services" class="services"></div>
            </details>
          </div>
        </div>
      </section>

      <aside class="desk-tools">
        @include('reception.guide')
      <details class="panel inbox"><summary>تاریخچهٔ تماس‌ها</summary>
        <p class="muted small">سوابق ۳۰ روز اخیر • فقط خط مجاز</p>
        <div class="history-nav"><button id="recent" type="button" class="secondary">تماس‌های تازه</button><button id="older" type="button" class="secondary">سوابق قدیمی‌تر</button></div>
        <div id="recording-player" hidden>
          <p id="recording-status" role="status" class="small"></p>
          <audio id="recording-audio" controls preload="none" aria-label="پخش مکالمهٔ انتخاب‌شده" hidden></audio>
        </div>
        <div id="calls" class="calls" aria-label="فهرست تماس‌ها"></div>
        <div class="history-nav" id="pages" hidden><button id="prev" class="secondary" type="button">قبلی</button><span id="page-number"></span><button id="next" class="secondary" type="button">بعدی</button></div>
        <p class="muted small" id="last-event"></p>
      </details>

      </aside>
    </div>
    <section class="panel araz" aria-labelledby="araz-title">
      <h2 id="araz-title">از آراز بپرس</h2>
      <form id="araz-form" method="post" action="{{ route('reception.araz', [], false) }}">
        @csrf
        <label for="araz-question">مشتری می‌پرسه:</label>
        <input id="araz-question" name="question" type="text" list="araz-examples" autocomplete="off" minlength="3" maxlength="350" required placeholder="مثلاً روی GPU ترمینال دارم؟">
        <datalist id="araz-examples">
          @foreach(\App\Services\Hermes\ReceptionAraz::QUICK as [$examples, $answer])
            @foreach($examples as $example)
              <option value="{{ $example }}" data-answer="{{ $answer }}"></option>
            @endforeach
          @endforeach
        </datalist>
        <button class="primary-button" type="submit">پاسخ آراز</button>
      </form>
      <div id="araz-result" aria-live="polite" aria-atomic="true"></div>
    </section>
  </main>
  <dialog id="security-dialog"><form id="security-form" class="note"><h3>تغییر رمز ورود</h3><label>رمز فعلی</label><input id="current-pin" type="password" inputmode="numeric" required><label>رمز جدید (۶ تا ۱۲ رقم)</label><input id="new-pin" type="password" inputmode="numeric" pattern="[0-9]{6,12}" minlength="6" maxlength="12" required><label>تکرار رمز جدید</label><input id="new-pin-confirm" type="password" required><div class="form-actions"><button class="primary-button">ذخیره</button><button type="button" id="security-close" class="secondary">بستن</button></div><p id="security-state"></p></form></dialog>
  <script defer src="{{ asset_ver('assets/js/reception-desk.js') }}"></script>
</body>
</html>
