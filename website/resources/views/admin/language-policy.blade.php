@extends('admin.layout')
@section('title', 'زبان و موقعیت جغرافیایی')
@section('nav_settings', 'on')
@section('head')
<style>
.lang-policy{max-width:1180px;margin-inline:auto;line-height:1.9;font-size:14px}
.lang-policy .ad-panel{padding:clamp(16px,2vw,24px);margin:0;min-width:0}
.lang-policy h2{font-size:16px;display:flex;align-items:center;gap:10px}
.lang-policy h2 .icon{color:var(--sn-ink);width:20px;height:20px}
.lang-policy :is(p,small){color:var(--muted);font-size:13px}
.lang-policy p{margin:6px 0 16px}
.lang-policy .lp-row{display:flex;gap:12px;flex-wrap:wrap;align-items:center;justify-content:space-between}
.lang-policy .lp-top{background:linear-gradient(115deg,var(--sn-tint),transparent 54%),var(--surface)}
.lang-policy .lp-top p{margin-bottom:0}
.lang-policy .lp-grid{display:grid;grid-template-columns:1.25fr 1fr;gap:16px;margin-block:16px}
.lang-policy .lp-stack{display:grid;gap:16px;min-width:0;align-content:start}
.lang-policy .lp-groups{display:grid;gap:13px}
.lang-policy .lp-group{display:grid;grid-template-columns:9em minmax(0,1fr);align-items:center;gap:12px}
.lang-policy .lp-group span{display:flex;justify-content:space-between;align-items:center;gap:8px}
.lang-policy .lp-group bdi{direction:ltr;background:var(--sn-tint);color:var(--sn-ink);font:600 12px system-ui;min-width:32px;text-align:center;border-radius:7px;padding:4px 6px}
.lang-policy :is(select,textarea,input[type=text]){width:100%;min-width:0;padding:9px 12px;border:1px solid var(--line2);border-radius:10px;background:var(--surface2);color:var(--text);font:inherit;line-height:1.75;min-height:44px}
.lang-policy :is(textarea,input[type=text]){font-family:ui-monospace,monospace;resize:vertical;display:block}
.lang-policy :is(input,textarea,select,button,a):focus-visible{outline:2px solid var(--sn-ink);outline-offset:3px}
.lang-policy input[readonly]{color:var(--muted);border-style:dashed}
.lang-policy .lp-switch{display:flex;align-items:center;gap:10px;font-weight:600;cursor:pointer}
.lang-policy .lp-switch input{width:21px;height:21px;accent-color:var(--sn-ink)}
.lang-policy .lp-sample{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px}
.lang-policy .lp-sample label:first-child{grid-column:1/-1}
.lang-policy .lp-answer{padding:14px 18px;border:1px solid var(--sn-ink);border-radius:12px;background:var(--sn-tint);margin:0 0 16px}
.lang-policy .lp-answer strong{color:var(--sn-ink)}
.lang-policy .lp-help{padding-block:14px;margin-top:18px;border-top:1px solid var(--line)}
.lang-policy .lp-help summary{cursor:pointer;color:var(--sn-ink);font-weight:600}
.lang-policy .lp-save{border-top:1px solid var(--line);padding-top:16px}
@media(max-width:1060px){.lang-policy .lp-grid{grid-template-columns:1fr}}
@media(max-width:580px){.lang-policy :is(.lp-group,.lp-sample){grid-template-columns:1fr;gap:6px}.lang-policy .btn{width:100%;justify-content:center}.lang-policy .lp-sample{gap:12px}}
</style>
@endsection
@section('content')
@php
    // Invalid submissions may contain arrays where a text field was expected.
    $field = static fn ($path) => is_string($value = data_get($form, $path)) ? $value : '';
    $enabled = in_array($form['enabled'] ?? null, [true, 1, '1'], true);
@endphp
<form class="lang-policy" method="post" action="{{ route('admin.languages.save') }}" autocomplete="off" dir="rtl">
  @csrf
  @if($problem !== null)
    <div role="alert" class="ad-flash err">{{ $problem }}</div>
  @elseif($preview !== null)
    <div role="status" class="lp-answer">
      زبان پیشنهادی برای این نمونه <strong>{{ $languages[$preview] }} <bdi dir="ltr">({{ $preview }})</bdi></strong> است.
      @unless($enabled)پیشنهاد خودکار خاموش است و بازدیدکننده پیامی نمی‌بیند.@endunless
      شبیه‌سازی چیزی را ذخیره نکرد.
    </div>
  @endif
  <section class="ad-panel lp-top lp-row">
    <div>
      <label class="lp-switch">
        <input type="hidden" name="enabled" value="0">
        <input type="checkbox" name="enabled" value="1" @checked($enabled)>
        پیشنهاد زبان در اولین بازدید
      </label>
      <p>انتخاب کاربر بر تشخیص موقعیت اولویت دارد. زبان نشانی‌های مستقیم تغییر نمی‌کند.</p>
    </div>
    <a class="btn btn-glass" href="{{ route('admin.settings') }}">بازگشت به تنظیمات</a>
  </section>
  <div class="lp-grid">
    <section class="ad-panel">
      <h2><svg aria-hidden="true" class="icon"><use href="#i-globe"/></svg>زبان هر کشور</h2>
      <p>کدهای دوحرفی کشورها را با فاصله یا ویرگول جدا کنید. هر کشور فقط در یک ردیف قرار می‌گیرد.</p>
      <div class="lp-groups">
        @foreach($languages as $code => $name)
          <label class="lp-group">
            <span>{{ $name }} <bdi>{{ $code }}</bdi></span>
            <input type="text" name="countries[{{ $code }}]" value="{{ $code === 'fa' ? 'IR' : $field('countries.'.$code) }}"
                   dir="ltr" spellcheck="false" maxlength="1500" autocapitalize="characters" @readonly($code === 'fa')>
          </label>
        @endforeach
        <label class="lp-group">
          <span>سایر کشورها</span>
          <select name="fallback" required>
            @foreach($languages as $code => $name)
              @if($code !== 'fa')
                <option value="{{ $code }}" @selected($field('fallback') === $code)>{{ $name }}</option>
              @endif
            @endforeach
          </select>
        </label>
        <small>برای موقعیت نامشخص هم زبان «سایر کشورها» پیشنهاد می‌شود. فارسی به ایران و نشانی‌های اختصاصی ثبت‌شده محدود است.</small>
      </div>
      <details class="lp-help">
        <summary>راهنمای کد کشورها</summary>
        <p>برای نمونه، ترکیه <bdi>TR</bdi>، آذربایجان <bdi>AZ</bdi>، آلمان <bdi>DE</bdi>، روسیه <bdi>RU</bdi>، فرانسه <bdi>FR</bdi>، امارات <bdi>AE</bdi> و عربستان <bdi>SA</bdi> است. برای بازگرداندن یک کشور به زبان پیش‌فرض، کد آن را از ردیف مربوط حذف کنید.</p>
      </details>
    </section>
    <div class="lp-stack">
      <section class="ad-panel">
        <h2><svg aria-hidden="true" class="icon"><use href="#i-server"/></svg>استثناهای آلمان</h2>
        <p id="lp-ip-help">برای پیشنهاد فارسی، هر نشانی اختصاصی یا شبکهٔ سرورنت را در یک سطر بنویسید. فقط نشانی‌های تأییدشدهٔ خودمان را وارد کنید.</p>
        <textarea name="exceptions" aria-label="نشانی‌های اختصاصی آلمان" aria-describedby="lp-ip-help lp-ip-size"
                  rows="4" dir="ltr" maxlength="8192" spellcheck="false" placeholder="203.0.113.7&#10;2001:db8:1::/64">{{ $field('exceptions') }}</textarea>
        <small id="lp-ip-size">طول پیشوند مجاز برای IPv4 از ۲۴ تا ۳۲ و برای IPv6 از ۶۴ تا ۱۲۸ است.</small>
      </section>
      <section class="ad-panel">
        <h2><svg aria-hidden="true" class="icon"><use href="#i-gauge"/></svg>شبیه‌سازی پیشنهاد</h2>
        <p>نتیجه را با همین تنظیمات پیش از ذخیره ببینید. برای آزمایش موقعیت نامشخص، کشور را خالی بگذارید.</p>
        <div class="lp-sample">
          <label>نشانی IP نمونه
            <input name="sample_ip" type="text" dir="ltr" spellcheck="false" maxlength="45" placeholder="203.0.113.7" value="{{ $field('sample_ip') }}">
          </label>
          <label>کد کشور
            <input name="sample_country" type="text" dir="ltr" spellcheck="false" maxlength="2" placeholder="DE" autocapitalize="characters" value="{{ $field('sample_country') }}">
          </label>
          <label>انتخاب قبلی کاربر
            <select name="preference">
              <option value="">بدون انتخاب</option>
              @foreach($languages as $code => $name)
                <option value="{{ $code }}" @selected($field('preference') === $code)>{{ $name }}</option>
              @endforeach
            </select>
          </label>
        </div>
        <button type="submit" class="btn btn-glass" name="intent" value="simulate">بررسی بدون ذخیره</button>
      </section>
    </div>
  </div>
  <div class="lp-row lp-save">
    <small>اطلاعات نمونه در تنظیمات سایت ذخیره نمی‌شود.</small>
    <button type="submit" class="btn btn-primary" name="intent" value="save">ذخیرهٔ تنظیمات زبان</button>
  </div>
</form>
@endsection
