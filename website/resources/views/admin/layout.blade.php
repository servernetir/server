<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale()==='fa'?'rtl':'ltr' }}">
<head><meta charset="utf-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'مدیریت') — ServerNet</title>
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="stylesheet" href="{{ asset_ver('assets/css/admin.css') }}">
{{-- استایلِ اختصاصیِ این دو بخش. عمداً اینجا و نه داخل admin.css: آن فایل مشترک
     است و هر خطِ اضافه یک تعارضِ merge بالقوه برای تیم. --}}
@yield('head')
{{-- تم پیش از رنگ‌آمیزی ست می‌شود تا «فلاشِ» تمِ اشتباه نبینیم. همان کوکیِ
     snet-theme سایت اصلی، پس تمِ مدیر بین سایت و کنسول یکی می‌ماند. --}}
<script>(function(){try{var m=document.cookie.match(/(?:^|;\s*)snet-theme=(light|dark)/);var t=m?m[1]:localStorage.getItem('snet-theme');if(t==='light')document.documentElement.dataset.theme='light';}catch(e){}})();</script>
<link rel="stylesheet" href="{{ asset_ver('assets/css/jdate.css') }}">
@auth
  @include('admin.partials.workspace-style')
@endauth
</head>
<body data-admin-screen="{{ request()->is('admin') ? 'home' : (request()->is('admin/posts') ? 'posts' : 'section') }}">
@include('partials.icons')
@auth
<header class="ad-mob" aria-label="نوار مدیریت">
  <button type="button" class="ad-burger" id="ad-burger" aria-controls="ad-side" aria-label="باز و بسته کردن منو" aria-expanded="false">
    <svg class="icon"><use href="#i-list"/></svg>
  </button>
  <a class="ad-mob-brand" href="/admin"><svg class="icon"><use href="#i-server"/></svg>سرورنت <b>مدیریت</b></a>
</header>
<div class="ad-scrim" id="ad-scrim" hidden></div>
<div class="ad-shell">
  <aside class="ad-side" id="ad-side">
    <div class="sn-side-head">
    <a class="ad-logo" href="/admin"><span class="ad-logo-m"><svg class="icon"><use href="#i-server"/></svg></span> سرورنت <b>مدیریت</b></a>
      <button type="button" class="sn-close" aria-label="بستن منو"><svg class="icon"><use href="#i-x"/></svg></button>
    </div>
    <label class="sn-find"><svg class="icon"><use href="#i-search"/></svg>
        <input id="sn-find" type="search" placeholder="جست‌وجو در منو" aria-label="جست‌وجو در منو" autocomplete="off">
        <kbd dir="ltr">Ctrl K</kbd>
    </label>
    @php
      $navUser  = auth()->user();
      $navAdmin = (bool) $navUser?->isAdmin();
      $navSup   = (bool) $navUser?->isSupport();
      $workLinks = $navAdmin ? \App\Services\Growth\GrowthDesk::links() : [];
      $activeWork = match (true) {
          request()->is('admin/ai-growth') && request('tab') === 'desk' => 'desk',
          request()->is('admin/ai-growth*') => 'ai_growth',
          request()->is('admin/posts*') => $__env->hasSection('nav_kb') || request('type') === 'kb' ? 'kb' : 'blog',
          request()->is('admin/comments*') => 'comments',
          request()->is('admin/occasions*') => 'occasions',
          request()->is('admin/marketing*') => 'marketing',
          request()->is('admin/email-marketing*') => 'email_marketing',
          request()->is('admin/mail','admin/mail/*') => 'mail',
          default => null,
      };
    @endphp
    <nav class="ad-nav" aria-label="منوی مدیریت">
      <a href="/admin" class="@yield('nav_dash')"><svg class="icon"><use href="#i-layout"/></svg>داشبورد</a>
      <div class="ad-nav-sep">{{ $navSup ? 'پشتیبانی' : 'کسب‌وکار' }}</div>
      @php $custCount = \Illuminate\Support\Facades\Schema::hasTable('customers')
              ? \App\Models\Customer::count() : 0; @endphp
      <a href="/admin/customers" class="@yield('nav_customers')"><svg class="icon"><use href="#i-users"/></svg>مشتریان@if($custCount)<span class="ad-pill" style="background:rgba(34,211,238,.18);color:#22d3ee">{{ $custCount }}</span>@endif</a>
      @php $openTickets = \Illuminate\Support\Facades\Schema::hasTable('tickets')
              ? \App\Models\Ticket::where('status', 'open')->count() : 0; @endphp
      <a href="/admin/tickets" class="@yield('nav_tickets')"><svg class="icon"><use href="#i-lifebuoy"/></svg>تیکت‌ها@if($openTickets)<span class="ad-pill">{{ $openTickets }}</span>@endif</a>
      {{-- ⚠️ شمارش فقط تماس‌های از‌دست‌رفتهٔ **۲۴ ساعت اخیر** است، نه کل تاریخ.
           نشانِ دائمیِ سه‌رقمی که هیچ‌وقت صفر نمی‌شود، از روز دوم نادیده گرفته
           می‌شود — همان درسِ «اعلانِ تکراری بدتر از نبودِ هشدار» که در
           SystemHealth ثبت شده.
           و `answered = false` صریح: تماسِ در جریان از‌دست‌رفته نیست. --}}
      @unless($navSup)
      @php $missedCalls = \Illuminate\Support\Facades\Schema::hasTable('phone_calls')
              ? \App\Models\PhoneCall::where('answered', false)
                  ->where('started_at', '>=', now()->subDay())->count() : 0; @endphp
      <a href="/admin/calls" class="@yield('nav_calls')"><svg class="icon"><use href="#i-phone"/></svg>تماس‌ها@if($missedCalls)<span class="ad-pill">{{ fa_num($missedCalls) }}</span>@endif</a>
        <a href="/admin/calendar" class="@yield('nav_calendar')"><svg class="icon"><use href="#i-calendar"/></svg>تقویم کسب‌وکار</a>
      @if($navAdmin)<a href="/admin/madar" class="@yield('nav_madar')"><svg class="icon"><use href="#i-users"/></svg>{{ __('madar.nav') }}</a>@endif
      @php
        try {
          $provStuck = \Illuminate\Support\Facades\Cache::remember('admin.nav.prov-stuck', 60,
              fn () => \Illuminate\Support\Facades\Schema::hasTable('services')
                  ? \App\Models\Service::whereNotIn('status', \App\Models\Service::DEAD_STATUSES)
                      ->where(fn ($q) => $q->whereIn('provision_status', ['failed', 'manual'])
                          ->orWhere(fn ($qq) => $qq->where('provision_status', 'running')
                              ->where('updated_at', '<', now()->subMinutes(15))))
                      ->count()
                  : 0);
        } catch (\Throwable) { $provStuck = 0; }
      @endphp
        <a href="/admin/provisioning" class="@yield('nav_provisioning')"><svg class="icon"><use href="#i-box"/></svg>تحویل‌ها@if($provStuck)<span class="ad-pill">{{ fa_num($provStuck) }}</span>@endif</a>
    @endunless
    @unless($navSup)
      <div class="ad-nav-sep">{{ $navAdmin ? 'رشد و ارتباطات' : 'محتوا' }}</div>
      @php $pendingComments = \Illuminate\Support\Facades\Schema::hasTable('comments') ? \App\Models\Comment::where('approved', false)->count() : 0; @endphp
      @if($navAdmin)
      @php $crmPending = \Illuminate\Support\Facades\Schema::hasTable('crm_messages')
              ? \App\Models\CrmMessage::where('direction', 'out')->where('status', 'queued')->count() : 0; @endphp
      @php $mailOpen = \Illuminate\Support\Facades\Schema::hasTable('mailbox_messages')
              ? \App\Models\MailboxMessage::open()->where('needs_reply', true)->count() : 0; @endphp
        @foreach($workLinks as $sectionKey => [$linkUrl, $linkLabel, $linkIcon])
          <a href="{{ $linkUrl }}" @if($activeWork === $sectionKey) class="on" aria-current="page" @endif>
            <svg class="icon"><use href="#i-{{ $linkIcon }}"/></svg>{{ $linkLabel }}
            @php $badge = ['comments'=>$pendingComments, 'marketing'=>$crmPending, 'mail'=>$mailOpen][$sectionKey] ?? 0; @endphp
            @if($badge)<span class="ad-pill">{{ fa_num($badge) }}</span>@endif
          </a>
        @endforeach
      @else
        <a href="/admin/posts?type=blog" class="@yield('nav_blog')"><svg class="icon"><use href="#i-book"/></svg>بلاگ</a>
        <a href="/admin/posts?type=kb" class="@yield('nav_kb')"><svg class="icon"><use href="#i-lifebuoy"/></svg>پایگاه دانش</a>
        <a href="/admin/comments" class="@yield('nav_comments')"><svg class="icon"><use href="#i-message"/></svg>کامنت‌ها@if($pendingComments)<span class="ad-pill">{{ $pendingComments }}</span>@endif</a>
      @endif
      @can('marketing.manage')<a href="/admin/marketing/campaigns"><svg class="icon"><use href="#i-tag"/></svg>کمپین‌ها و تخفیف‌ها</a>@endcan
      <a href="/admin/broadcasts" class="@yield('nav_broadcasts')"><svg class="icon"><use href="#i-bell"/></svg>اعلان‌ها</a>
      <a href="/admin/seo" class="@yield('nav_seo')"><svg class="icon"><use href="#i-gauge"/></svg>بررسی سایت</a>
      <div class="ad-nav-sep">هاست</div>
      <a href="/admin/products" class="@yield('nav_products')" @if(request()->routeIs('admin.products','admin.hosting-market')) aria-current="page" @endif><svg class="icon"><use href="#i-box"/></svg>{{ __('market.desk') }}</a>
      @if($navAdmin)<a href="/admin/servers" class="@yield('nav_servers')"><svg class="icon"><use href="#i-server"/></svg>سرورهای تحویل هاست</a>@endif
      <div class="ad-nav-sep">سرور</div>
      <a href="/admin/cloud" class="@yield('nav_cloud')"><svg class="icon"><use href="#i-cloud"/></svg>زیرساختِ ابری</a>
      {{-- «ناوگان» جدا از «زیرساختِ ابری» است و باید بماند: آن‌جا کاتالوگ و
           توکن تنظیم می‌شود، این‌جا ماشین‌های واقعی و پولی که بابتشان می‌رود. --}}
      <a href="/admin/fleet" class="@yield('nav_fleet')"><svg class="icon"><use href="#i-server"/></svg>ناوگان زیرساخت</a>
      <a href="/admin/server-shop" class="@yield('nav_server_shop')"><svg class="icon"><use href="#i-server"/></svg>سرورِ فیزیکی</a>
      <a href="/admin/parts" class="@yield('nav_parts')"><svg class="icon"><use href="#i-cpu"/></svg>قطعاتِ سرور</a>
      <a href="/admin/exit-infra" class="@yield('nav_exit_infra')"><svg class="icon"><use href="#i-flow"/></svg>زیرساختِ اکسیت</a>

      {{-- [ai-admin-nav:start] ─ بلوکِ نشان‌دار: روی سرور با scripts/apply-marked-block.php
           جابه‌جا می‌شود، نه با ادغامِ کلِ layout. هر آیتمِ تازهٔ دروازه (مصرف، بازبینی،
           تطبیقِ فاکتور) داخلِ همین دو نشان اضافه شود.
           فقط مدیر: این‌جا پولِ مشتری و قراردادِ ارائه‌دهنده تنظیم می‌شود. --}}
      @if(auth()->user()->isAdmin())
      <div class="ad-nav-sep">درگاه هوش مصنوعی</div>
      <a href="{{ lroute('admin.identity.index') }}" class="@yield('nav_identity')"><svg class="icon"><use href="#i-shield"/></svg>{{ __('identity.menu') }}</a>
      <a href="/admin/ai" class="@yield('nav_ai_providers')"><svg class="icon"><use href="#i-cpu"/></svg>ارائه‌دهنده‌ها</a>
      <a href="/admin/ai/models" class="@yield('nav_ai_models')"><svg class="icon"><use href="#i-box"/></svg>مدل‌ها</a>
      <a href="/admin/ai/pricing" class="@yield('nav_ai_pricing')"><svg class="icon"><use href="#i-coins"/></svg>قیمت و پیش‌نمایش</a>
      <a href="/admin/settings?tab=pricing#ai-sales" class="@yield('nav_ai_sales')"><svg class="icon"><use href="#i-gauge"/></svg>حاشیه و درِ فروش</a>
      @endif
      {{-- [ai-admin-nav:end] --}}
      <div class="ad-nav-sep">دامنه</div>
      <a href="/admin/domains" class="@yield('nav_domains')"><svg class="icon"><use href="#i-globe"/></svg>دامنه‌ها</a>
      <a href="{{ route('admin.domain-suppliers') }}" class="@yield('nav_domain_suppliers')"><svg class="icon"><use href="#i-server"/></svg>{{ __('domain-suppliers.title') }}</a>
      {{-- [managed-dns:start] --}}
      <a href="/admin/dns" class="@yield('nav_dns')"><svg class="icon"><use href="#i-link"/></svg>مدیریت DNS</a>
      {{-- [managed-dns:end] --}}

      @if($navAdmin)
      <div class="ad-nav-sep">مالی</div>
      @php
        $financeOpen = request()->routeIs(
            'admin.finance', 'admin.finance.*', 'admin.accounting', 'admin.accounting.*',
            'admin.bank-reconciliation', 'admin.bank-reconciliation.*', 'admin.bank_transfers',
            'admin.bank-transfers.*', 'admin.wallet-refunds', 'admin.wallet-refunds.*',
            'admin.transactions', 'admin.transactions.*', 'admin.snapppay', 'admin.snapppay.*', 'admin.reports'
        );
        $pendingRefunds = app(\App\Services\Finance\WalletRefunds::class)->ready()
            ? \App\Models\WalletRefundRequest::whereIn('status', \App\Models\WalletRefundRequest::OPEN)->count() : 0;
        $pendingBank = \Illuminate\Support\Facades\Schema::hasTable('bank_transfer_receipts')
            ? \App\Models\BankTransferReceipt::where('status', 'pending')->count() : 0;
      @endphp
      <a href="{{ route('admin.finance') }}" class="{{ $financeOpen ? 'on' : '' }}"
         @if($financeOpen) aria-current="{{ request()->routeIs('admin.finance') ? 'page' : 'location' }}" @endif>
        <svg class="icon"><use href="#i-coins"/></svg>{{ __('finance_center.home') }}
        @if($pendingRefunds + $pendingBank > 0)
          <span class="ad-pill" title="{{ __('finance_center.queue_bank') }} {{ fa_num($pendingBank) }} · {{ __('finance_center.queue_refunds') }} {{ fa_num($pendingRefunds) }}">{{ fa_num($pendingBank + $pendingRefunds) }}</span>
        @endif
      </a>
      @endif
      <div class="ad-nav-sep">سیستم</div>
      @php $errCount = \App\Support\ErrorTracker::recent(150, 'error');
              $errCount = count(array_filter($errCount, fn($e)=>in_array(($e['type']??''), ['error','incident'], true))); @endphp
      <a href="/admin/errors" class="@yield('nav_errors')"><svg class="icon"><use href="#i-zap"/></svg>ردیاب خطا@if($errCount)<span class="ad-pill">{{ $errCount }}</span>@endif</a>
      @if(\App\Services\Mcp\AdminAccess::owner(auth()->user()))
      <a href="/admin/radar" class="@yield('nav_radar')" @if(request()->routeIs('admin.radar'))aria-current="page"@endif>
        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><path d="M12 12 19 5"/><circle cx="12" cy="12" r="1" fill="currentColor"/></svg>{{ __('radar.title') }}
      </a>
      @endif
      @if(auth()->user()->isAdmin())
      <a href="/admin/status" class="@yield('nav_status')"><svg class="icon"><use href="#i-gauge"/></svg>صفحهٔ وضعیت</a>
      {{-- «الگوی پیام‌ها» هم به تنظیمات رفت (تبِ پیام‌ها). --}}
      <a href="/admin/settings" class="@yield('nav_settings')"><svg class="icon"><use href="#i-wrench"/></svg>تنظیمات</a>
      <a href="/admin/users" class="@yield('nav_users')"><svg class="icon"><use href="#i-user"/></svg>کاربران پنل</a>
      <a href="/admin/mcp"><svg class="icon"><use href="#i-lock"/></svg>{{ __('mcp_admin.title') }}</a>
      @if(\App\Services\Mcp\AdminAccess::owner(auth()->user()))
      @if(\Illuminate\Support\Facades\Route::has('admin.araz-org'))
      <a href="{{ route('admin.araz-org') }}" class="@yield('nav_araz_organization')" @if(request()->routeIs('admin.araz-org'))aria-current="page"@endif><svg class="icon"><use href="#i-bot"/></svg>سازمان هوشمند آراز</a>
      @endif
      <a href="https://araz.servernet.cloud/" target="_blank" rel="noopener noreferrer" title="{{ __('araz_dashboard.tooltip') }}"><svg class="icon"><use href="#i-zap"/></svg>{{ __('araz_dashboard.nav') }}</a>
      @endif
      @endif
      @endunless {{-- پایانِ بخش‌های غیرپشتیبانی (از «هاست» تا این‌جا) --}}
      <div class="ad-nav-sep">حساب من</div>
      <a href="/admin/security" class="@yield('nav_security')"><svg class="icon"><use href="#i-lock"/></svg>امنیت حساب من</a>
      <a href="/" target="_blank"><svg class="icon"><use href="#i-globe"/></svg>مشاهده‌ی سایت</a>
    </nav>
    <p class="sn-empty" id="sn-no-result" hidden role="status">بخشی پیدا نشد.</p>
    <form class="ad-logout" method="post" action="/admin/logout">@csrf<button type="submit"><svg class="icon"><use href="#i-x"/></svg>خروج</button></form>
  </aside>
  <main class="ad-main">
    <header class="ad-top">
      <h1>@yield('title', 'مدیریت')</h1>
      <div class="ad-top-side">
        <button type="button" class="ad-theme" id="ad-theme" aria-label="تمِ روشن / تاریک" title="تمِ روشن / تاریک">
          <svg class="icon tt-sun"><use href="#i-sun"/></svg>
          <svg class="icon tt-moon"><use href="#i-moon"/></svg>
        </button>
      <div class="ad-user"><span>{{ auth()->user()->name }}</span><b>{{ $navAdmin ? 'مدیر' : ($navSup ? 'پشتیبان' : 'نویسنده') }}</b></div>
      </div>
    </header>
    @if(session('ok'))<div class="ad-flash ok">{{ session('ok') }}</div>@endif
    {{-- 🔴 این خط جا افتاده بود و ده‌ها `back()->with('err', …)` در کنترلرهای
         مدیریت **بی‌صدا** گم می‌شدند: «پلن پیدا نشد»، «زیرساخت ناشناخته»،
         «هیچ توکنی ذخیره نشده» — همه فلش می‌شدند و هیچ‌جا رندر نمی‌شدند، پس
         مدیر یک ریدایرکتِ بی‌پیام می‌دید و می‌گفت دکمه کار نمی‌کند. --}}
    {{-- ⚠️ «نمی‌دانیم» رنگِ خودش را دارد.
         بدونِ این، یک نتیجهٔ نامعلوم یا سبز نشان داده می‌شود (دروغِ خوش‌بینانه)
         یا قرمز (دروغِ بدبینانه). هر دو بار مدیر را گمراه می‌کند. --}}
    @if(session('warn'))<div class="ad-flash" style="background:rgba(251,191,36,.12);border-color:rgba(251,191,36,.35);color:#fbbf24">{{ session('warn') }}</div>@endif
    @if(session('err'))<div class="ad-flash err">{{ session('err') }}</div>@endif
    @if($errors->any())<div class="ad-flash err">{{ $errors->first() }}</div>@endif
    @if($navAdmin && isset($workLinks[$activeWork]))
      <nav class="sn-work-nav" aria-label="بخش‌های رشد و ارتباطات">
        <a href="/admin/ai-growth?tab=desk"><svg class="icon"><use href="#i-trend"/></svg>خانهٔ رشد</a>
        <select aria-label="تغییر بخش رشد" data-sn-switch>
          @foreach($workLinks as $sectionKey=>[$linkUrl,$linkLabel])
            <option value="{{ $linkUrl }}" @selected($activeWork === $sectionKey)>{{ $linkLabel }}</option>
          @endforeach
        </select>
        @if($activeWork !== 'desk')<a href="/admin/ai-growth?tab=hermes"><svg class="icon"><use href="#i-bot"/></svg>هرمس</a>@endif
      </nav>
    @endif
    @if($navAdmin && in_array($activeWork, ['ai_growth','marketing'], true))
      <div class="sn-scope" style="border-inline-start:3px solid var(--sn-ink);padding:6px 12px;margin:0 0 16px">
        @if($activeWork==='ai_growth')
          <b>تولید محتوا</b> · موضوع، پیش‌نویس، بازبینی و زمان‌بندی را اینجا مدیریت کنید.
          <a href="/admin/ai-growth?tab=desk">نتیجهٔ انتشار و ورودی گوگل</a>
        @else
          <b>پیگیری فروش</b> · هدف این بخش تبدیل سرنخ به مشتری است. پیگیری خودکار فروش {{ config('crm.autopilot') ? 'روشن' : 'خاموش' }} است.
          <a href="/admin/ai-growth?tab=desk">مشاهدهٔ وضعیت محتوا</a>
        @endif
      </div>
    @endif
    @if($navAdmin && preg_match('~^admin/customers/([0-9]+)$~D',request()->path(),$crmPath))
      <div class="sn-shortcuts" style="margin-bottom:14px"><a href="/admin/customers/{{ $crmPath[1] }}/history">تاریخچهٔ ارتباط و پیگیری مشتری ←</a></div>
    @endif
    @if(request()->is('admin'))
      <section class="sn-today">
        <div><small>{{ sdate_full(now()) }}</small><h2>میز کار امروز</h2></div>
        <div class="sn-today-links">
          <a href="/admin/tickets?status=open"><b>{{ fa_num($openTickets) }}</b> تیکت باز</a>
          @if($navAdmin)
          <a href="/admin/calls?f=missed"><b>{{ fa_num($missedCalls) }}</b> بی‌پاسخ در ۲۴ ساعت</a>
          <a href="/admin/ai-growth?tab=desk"><svg class="icon"><use href="#i-trend"/></svg>رشد و ارتباطات</a>
          @endif
        </div>
      </section>
    @endif
    <div class="ad-content">@yield('content')</div>
  </main>
</div>
@else
<div class="ad-auth">@yield('content')</div>
@endauth
@yield('scripts')
{{-- فیلتر و مرتب‌سازیِ همهٔ جدول‌ها — عمومی است و هیچ ویویی لازم نیست چیزی
     اضافه کند. انصراف با `data-no-enhance` روی خودِ <table>. --}}
<script src="{{ asset_ver('assets/js/admin-tables.js') }}" defer></script>
{{-- دیت‌پیکرِ شمسی. خودمیزبان و بی‌کتابخانه (CSP هر CDN را بی‌صدا بلاک
     می‌کند)، و هیچ ریاضیِ جلالی در مرورگر ندارد — شبکهٔ ماه از سرور می‌آید. --}}
<script src="{{ asset_ver('assets/js/jdate.js') }}" defer></script>
<script>
(function(){
  var b = document.getElementById('ad-theme');
  if (!b) return;
  b.addEventListener('click', function(){
    var light = document.documentElement.dataset.theme === 'light';
    if (light) delete document.documentElement.dataset.theme;
    else document.documentElement.dataset.theme = 'light';
    var val = light ? 'dark' : 'light';
    try { localStorage.setItem('snet-theme', val); } catch (e) {}
    // کوکی روی دامنهٔ ریشه تا بین سایت و کنسول مشترک بماند
    try {
      var h = location.hostname,
          d = /(^|\.)servernet\.cloud$/i.test(h) ? '; domain=.servernet.cloud' : '';
      document.cookie = 'snet-theme=' + val + '; path=/; max-age=31536000; samesite=lax'
        + d + (location.protocol === 'https:' ? '; secure' : '');
    } catch (e) {}
  });
})();
</script>
@auth
@include('admin.partials.workspace-nav')
@endauth
@include('partials.ui-dialog')
</body>
</html>
