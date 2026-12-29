{{-- ============================================================================
     بدنهٔ گزارشِ بررسیِ سایت — مشترکِ ابزار و صفحهٔ عمومیِ گزارش.

     جاوااسکریپت (`tools.js`) دقیقاً همین شناسه‌ها را پر می‌کند، پس هر دو صفحه
     خروجیِ یکسانی نشان می‌دهند: چیزی که برای مشتری می‌فرستیم همان چیزی است که
     خودمان روی ابزار می‌بینیم.

     $reportMode = true  ⇒ صفحهٔ عمومیِ گزارش (بی‌فرم؛ دکمهٔ «بررسی دوباره» به
                           خودِ ابزار می‌رود، و لینکِ اشتراک معنی ندارد)
     ============================================================================ --}}
@php
    $reportMode = $reportMode ?? false;
    $printDate = $printDate ?? null;   // صفحهٔ گزارش تاریخِ واقعیِ بررسی را می‌دهد
    $printUrl  = $printUrl ?? null;
    $pc = site_contact();
@endphp

<section class="section" id="seo-results" tabindex="-1" style="padding-top:10px;display:{{ $reportMode ? 'block' : 'none' }}">

  {{-- ══════════════════════════════════════════════════════════════════════
       سربرگ و پابرگِ چاپ — **فقط** روی کاغذ/PDF دیده می‌شوند.

       چرا لازم است: در چاپ، هدر و فوترِ سایت پنهان می‌شوند، پس بی‌این بلوک
       کاغذ با یک عددِ بی‌صاحب شروع می‌شد — سندی که معلوم نیست مالِ کیست،
       دربارهٔ چه دامنه‌ای است و کِی گرفته شده. مشتری این PDF را برای
       توسعه‌دهنده‌اش می‌فرستد؛ باید روی خودش بایستد.
       ══════════════════════════════════════════════════════════════════════ --}}
  <div class="au-print-head" aria-hidden="true">
    <div class="aph-brand">
      <span class="aph-mark"><svg class="icon"><use href="#i-server"/></svg></span>
      <span class="aph-name">{{ __('ui.brand') }}</span>
    </div>
    <div class="aph-meta">
      <b>{{ __('ui.au_print_title') }}</b>
      <span class="aph-host" id="au-print-host" dir="ltr">{{ $reportMode ? ($report->host ?? '') : '' }}</span>
      <span class="aph-date" id="au-print-date">{{ $printDate ?? '' }}</span>
    </div>
  </div>

  <div class="container">
    {{-- کارت امتیاز کل --}}
    <div class="audit-hero">
      <div class="audit-gauge">
        <svg viewBox="0 0 120 120">
          <circle class="ag-bg" cx="60" cy="60" r="52"/>
          <circle class="ag-fg" cx="60" cy="60" r="52" id="ag-ring"/>
        </svg>
        <div class="ag-center"><b id="ag-score">0</b><span id="ag-grade">—</span></div>
      </div>
      <div class="audit-summary">
        <span class="badge" id="au-badge"></span>
        <h2 id="au-host">—</h2>
        <p id="au-title" class="au-title"></p>
        <div class="au-facts" id="au-facts"></div>
        <div class="au-cta">
          <a class="btn btn-primary" href="{{ lroute('catalog', ['category' => 'services', 'slug' => 'security']) }}"><span>{{ __('ui.tl_seo_fix') }}</span><svg class="icon dir" style="width:16px;height:16px"><use href="#i-arrow"/></svg></a>
          <button class="btn btn-glass" type="button" id="seo-print">{{ __('ui.au_print') }}</button>
          @if($reportMode)
            <a class="btn btn-glass" href="{{ lroute('tools', 'seo') }}">{{ __('ui.au_rescan_own') }}</a>
          @else
            <button class="btn btn-glass" type="button" id="seo-rescan">{{ __('ui.tl_seo_again') }}</button>
          @endif
        </div>

        @unless($reportMode)
          {{-- 🔴 لینکِ اشتراک، نه فیلدِ ایمیل.
               اگر این‌جا فیلدِ ایمیل بگذاریم، سرورِ ما به دستورِ هر ناشناسی به
               هر نشانی‌ای ایمیل می‌فرستد — یعنی یک ابزارِ اسپم و فیشینگ با نامِ
               دامنهٔ خودمان. لینک همان کار را می‌کند بی‌آن خطر؛ ارسالِ ایمیل در
               پنلِ مدیریت است. --}}
          <div class="au-share" id="au-share" hidden>
            <label>{{ __('ui.au_share_lbl') }}</label>
            <div class="au-share-row">
              <input type="text" id="au-share-url" readonly dir="ltr" onclick="this.select()">
              <button class="btn btn-glass" type="button" id="au-share-copy">{{ __('ui.au_copy') }}</button>
            </div>
            <small>{{ __('ui.au_share_hint') }}</small>
          </div>
        @endunless
      </div>
    </div>

    {{-- 🔴 برنامهٔ اقدام — قلبِ این بازطراحی.
         گزارشِ قبلی می‌گفت «۱۷ چک قرمز است» و کاربر را با ۱۷ تصمیم تنها
         می‌گذاشت. این بخش می‌گوید **اول کدام** و **دقیقاً چه کار کن**. --}}
    <div class="audit-plan" id="audit-plan" hidden></div>

    @unless($reportMode)
    <section class="ti-preview" hidden>
      <div>
        <h2>{{ $insight['preview'] }}</h2>
        <p>{{ $insight['draft'] }}</p>
        <label>{{ $insight['title'] }} <output></output><input dir="auto" data-draft="title"></label>
        <label>{{ $insight['desc'] }} <output></output><textarea dir="auto" rows="3" data-draft="desc"></textarea></label>
      </div>
      <div>
        <div class="ti-snippet">
          <small dir="ltr"></small>
          <b dir="auto" data-text="title"></b>
          <p dir="auto" data-text="desc"></p>
        </div>
        <div class="ti-actions">
          <button type="button" class="btn btn-glass" data-download>{{ $insight['export'] }}</button>
          <a class="btn btn-glass" data-lookup>{{ $insight['lookup'] }}</a>
        </div>
      </div>
    </section>
    @endunless
    {{-- امتیاز دسته‌ها --}}
    <div class="audit-cats" id="audit-cats"></div>

    {{-- Core Web Vitals (اگر PageSpeed فعال باشد) --}}
    <div class="audit-vitals" id="audit-vitals" hidden></div>

    {{-- فیلترِ شدت — روی گزارشی با ۶۱ چک، «فقط خطاها» پرکاربردترین نماست --}}
    <div class="audit-filter" id="audit-filter" hidden>
      <button type="button" class="on" data-f="all"></button>
      <button type="button" data-f="fail"></button>
      <button type="button" data-f="warn"></button>
    </div>

    {{-- جزئیات چک‌ها --}}
    <div class="audit-detail" id="audit-detail"></div>

    {{-- پابرگِ چاپ: سند باید بگوید از کجا آمده و چطور به ما برسند --}}
    <div class="au-print-foot" aria-hidden="true">
      <span class="apf-brand">{{ __('ui.brand') }} — servernet.cloud</span>
      <span class="apf-url" id="au-print-url" dir="ltr">{{ $printUrl ?? '' }}</span>
      <span class="apf-contact" dir="ltr">{{ $pc['phone'] ?? '' }}</span>
    </div>
  </div>
</section>

@if($reportMode)
<div class="tool-error" id="seo-error" hidden></div>
@endif
