@extends('layouts.site')

@section('faOnly', true)
@section('title', 'دیسکورد ایرانی | ساخت سرور اختصاصی در ایران | سرورنت')
@section('description', 'دیسکورد ایرانی با میزبانی ایران برای تیم‌ها و گروه‌ها. تصاویر محیط برنامه، امکانات گفت‌وگوی متنی و صوتی، پلن‌های یک‌ماهه تا سالانه و تحویل دسترسی مدیر را ببینید.')

@push('head')
<link rel="stylesheet" href="{{ asset_ver('assets/css/community-product.css') }}">
<script src="{{ asset_ver('assets/js/community-gallery.js') }}" defer></script>
@endpush

@section('content')
<div class="sn-community">
  <script type="application/ld+json">{!! schema_ld([
      'name' => 'گفت‌وگوی اختصاصی سرورنت؛ جایگزین مستقل دیسکورد با میزبانی ایران',
      'description' => 'میزبانی مدیریت‌شدهٔ سرور مستقل گفت‌وگوی متنی و صوتی در ایران، با نشانی HTTPS و دسترسی مدیر انجمن.',
      'serviceType' => 'میزبانی مدیریت‌شدهٔ گفت‌وگوی گروهی',
      'url' => lroute('community.show'),
      'provider' => ['@'.'type' => 'Organization', 'name' => 'سرورنت', 'url' => lroute('home')],
  ], 'Service') !!}</script>

  <section class="community-hero" aria-labelledby="community-title">
    <div class="container">
      <div class="community-hero-copy">
        <p class="community-eyebrow"><span aria-hidden="true"></span>{{ __('community_intro.eyebrow') }}</p>
        <h1 id="community-title">{{ __('community_intro.title') }} <span>{{ __('community_intro.subtitle') }}</span></h1>
        <p class="community-lead">{{ __('community_intro.intro') }}</p>
        <div class="community-actions">
          <a class="btn btn-primary" href="#community-plans">{{ __('community_intro.choose') }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
          <a class="btn btn-glass" href="#community-preview">{{ __('community_intro.preview') }}<svg class="icon" aria-hidden="true"><use href="#i-eye"/></svg></a>
        </div>
        <ul class="community-highlights" aria-label="{{ __('community_intro.features') }}">
          <li><svg class="icon" aria-hidden="true"><use href="#i-server"/></svg>{{ __('community_intro.hosting') }}</li>
          <li><svg class="icon" aria-hidden="true"><use href="#i-link"/></svg>{{ __('community_intro.address') }}</li>
          <li><svg class="icon" aria-hidden="true"><use href="#i-users"/></svg>{{ __('community_intro.admin') }}</li>
        </ul>
      </div>
      <div class="community-preview" id="community-preview" aria-labelledby="community-preview-title">
        <div class="community-preview-heading">
          <h2 id="community-preview-title">{{ __('community_intro.heading') }}</h2>
          <p>{{ __('community_intro.lead') }}</p>
        </div>
        <div class="community-gallery" data-community-gallery>
          <figure class="community-shot community-shot-main">
            <a href="{{ asset_ver('assets/images/community/community-chat.webp') }}" data-community-image data-caption="{{ __('community_intro.chat_caption') }}" aria-label="{{ __('community_intro.chat_zoom') }}">
              <img src="{{ asset_ver('assets/images/community/community-chat.webp') }}" width="1363" height="936" fetchpriority="high" decoding="async" alt="{{ __('community_intro.chat_alt') }}">
              <span class="community-shot-expand" aria-hidden="true"><svg class="icon"><use href="#i-eye"/></svg>{{ __('community_intro.view') }}</span>
            </a>
            <figcaption><span>{{ app()->getLocale() === 'fa' ? '۰۱' : '01' }}</span>{{ __('community_intro.chat_label') }}</figcaption>
          </figure>
          <figure class="community-shot community-shot-channels">
            <a href="{{ asset_ver('assets/images/community/community-channels.webp') }}" data-community-image data-caption="{{ __('community_intro.channels_caption') }}" aria-label="{{ __('community_intro.channels_zoom') }}">
              <img src="{{ asset_ver('assets/images/community/community-channels.webp') }}" width="1363" height="936" loading="lazy" decoding="async" alt="{{ __('community_intro.channels_alt') }}">
              <span class="community-shot-expand" aria-hidden="true"><svg class="icon"><use href="#i-eye"/></svg>{{ __('community_intro.view') }}</span>
            </a>
            <figcaption><span>{{ app()->getLocale() === 'fa' ? '۰۲' : '02' }}</span>{{ __('community_intro.channels_label') }}</figcaption>
          </figure>
          <figure class="community-shot community-shot-roles">
            <a href="{{ asset_ver('assets/images/community/community-roles.webp') }}" data-community-image data-caption="{{ __('community_intro.roles_caption') }}" aria-label="{{ __('community_intro.roles_zoom') }}">
              <img src="{{ asset_ver('assets/images/community/community-roles.webp') }}" width="1363" height="936" loading="lazy" decoding="async" alt="{{ __('community_intro.roles_alt') }}">
              <span class="community-shot-expand" aria-hidden="true"><svg class="icon"><use href="#i-eye"/></svg>{{ __('community_intro.view') }}</span>
            </a>
            <figcaption><span>{{ app()->getLocale() === 'fa' ? '۰۳' : '03' }}</span>{{ __('community_intro.roles_label') }}</figcaption>
          </figure>
        </div>
        <p class="community-preview-note">رابط نسخهٔ فعلی برنامه انگلیسی است؛ پیام‌ها و نام کانال‌ها می‌توانند فارسی باشند. نوشته‌ها و کانال‌های این تصاویر برای نمایش محیط برنامه ساخته شده‌اند. در موبایل، تصاویر را به طرفین بکشید.</p>
      </div>
    </div>
  </section>

  <section class="community-section community-downloads-section" id="community-downloads" aria-labelledby="community-downloads-title">
    <div class="container">
      <div class="community-section-heading">
        <span class="community-eyebrow">روی دستگاه خودت ادامه بده</span>
        <h2 id="community-downloads-title">دانلود برنامهٔ رسمی Fluxer</h2>
        <p>برنامه را از ناشر اصلی دریافت کن؛ سپس نشانی سرور اختصاصی‌ات را از پنل سرورنت در برنامه وارد کن.</p>
      </div>
      <div class="community-download-grid">
        <article class="community-download-card">
          <span class="community-download-icon" aria-hidden="true">▣</span>
          <div><h3>ویندوز ۱۰ و ۱۱</h3><p>نسخهٔ مناسب پردازندهٔ دستگاهت را انتخاب کن.</p></div>
          <div class="community-download-actions">
            <a class="btn btn-primary" href="https://api.fluxer.app/dl/desktop/stable/win32/x64/latest/setup" rel="noopener">دانلود Windows x64</a>
            <a class="community-download-secondary" href="https://api.fluxer.app/dl/desktop/stable/win32/arm64/latest/setup" rel="noopener">Windows ARM64</a>
          </div>
        </article>
        <article class="community-download-card">
          <span class="community-download-icon" aria-hidden="true">▯</span>
          <div><h3>اندروید</h3><p>نسخهٔ رسمی Google Play یا فایل APK از منبع رسمی Fluxer.</p></div>
          <div class="community-download-actions">
            <a class="btn btn-primary" href="https://play.google.com/store/apps/details?id=com.fluxer" target="_blank" rel="noopener noreferrer">دریافت از Google Play</a>
            <a class="community-download-secondary" href="https://github.com/fluxerapp/flutter_client/releases" target="_blank" rel="noopener noreferrer">نسخه‌های APK رسمی</a>
          </div>
        </article>
        <article class="community-download-card community-download-web">
          <span class="community-download-icon" aria-hidden="true">↗</span>
          <div><h3>نسخهٔ وب و نصب روی گوشی</h3><p>بدون نصب فایل؛ در Chrome باز کن و از منو گزینهٔ «Install app» را بزن.</p></div>
          <div class="community-download-actions">
            <a class="btn btn-glass" href="https://web.fluxer.app/" target="_blank" rel="noopener noreferrer">باز کردن Fluxer Web</a>
            <a class="community-download-secondary" href="https://fluxer.com/download" target="_blank" rel="noopener noreferrer">راهنمای همهٔ دانلودها</a>
          </div>
        </article>
      </div>
      <nav class="community-download-note" aria-label="نسخه‌های دیگر برنامه" style="display:flex;flex-wrap:wrap;justify-content:center;gap:12px 24px">
        <a class="community-download-secondary" href="https://pkgs.fluxer.com/desktop/stable/win32/x64/latest/portable" target="_blank" rel="noopener noreferrer">ویندوز بدون نصب x64</a>
        <a class="community-download-secondary" href="https://pkgs.fluxer.com/desktop/stable/win32/arm64/latest/portable" target="_blank" rel="noopener noreferrer">ویندوز بدون نصب ARM64</a>
        <a class="community-download-secondary" href="https://fluxer.com/download/android" target="_blank" rel="noopener noreferrer">انتخاب نسخهٔ APK در Fluxer</a>
        <a class="community-download-secondary" href="https://apps.apple.com/app/id6761338365" target="_blank" rel="noopener noreferrer">آیفون و آیپد</a>
        <a class="community-download-secondary" href="https://pkgs.fluxer.com/desktop/stable/darwin/arm64/latest/dmg" target="_blank" rel="noopener noreferrer">مک با Apple Silicon</a>
        <a class="community-download-secondary" href="https://flathub.org/apps/app.fluxer.Fluxer" target="_blank" rel="noopener noreferrer">لینوکس (Flatpak)</a>
      </nav>
      <p class="community-download-note">برای پیوستن به گروه، نشانی سرور و لینک دعوت را از مدیر گروه بگیر. در ویندوز، هنگام شروع گزینهٔ افزودن Instance را انتخاب کن. در اندروید، کنار Instance گزینهٔ Change را بزن؛ نشانی کامل سرور را وارد کن و Connect را بزن. برای این سرویس باید Instance سرورنت را انتخاب کنی، نه fluxer.com. اعلان‌های Push موبایل به راه‌اندازی جداگانهٔ Push Relay وابسته‌اند و تا فعال‌سازی آن تضمین نمی‌شوند.</p>
    </div>
  </section>

  <section class="community-section community-plans-section" id="community-plans" aria-labelledby="community-plans-title">
    <div class="container">
      <div class="community-section-heading">
        <span class="community-eyebrow">منابع مشخص، انتخاب ساده</span>
        <h2 id="community-plans-title">پلن‌های دیسکورد ایرانی با میزبانی ایران</h2>
        <p>پلن مناسب گروهتان را انتخاب کنید. در مرحلهٔ سفارش می‌توانید دورهٔ یک‌ماهه، سه‌ماهه، شش‌ماهه یا سالانه را انتخاب کنید.</p>
      </div>
      @if(count($plans))
        <div class="community-plan-grid">
          @foreach($plans as $plan)
            @php
              $ramGb = (int) $plan['ram'];
              $tierTitle = $ramGb >= 8 ? 'انجمن' : ($ramGb >= 4 ? 'گروه' : 'شروع');
              $tierDescription = $ramGb >= 8 ? 'منابع بیشتر برای فعالیت گسترده‌تر' : ($ramGb >= 4 ? 'فضای بیشتر برای رشد گروه' : 'برای آغاز و سنجیدن نیاز گروه');
              $planHref = console_lroute('account.community.store', isset($plan['slug']) ? ['plan' => $plan['slug']] : []);
            @endphp
            <article class="community-plan{{ $ramGb === 4 ? ' community-plan-balanced' : '' }}{{ count($plans) === 1 ? ' community-plan-banner' : '' }}" aria-labelledby="community-plan-title-{{ $loop->index }}">
@if(count($plans) === 1)
              <div class="community-plan-banner-art" aria-hidden="true">
                <img class="community-plan-art-main" src="{{ asset_ver('assets/images/community/community-chat.webp') }}" alt="" loading="lazy" decoding="async">
                <img class="community-plan-art-channels" src="{{ asset_ver('assets/images/community/community-channels.webp') }}" alt="" loading="lazy" decoding="async">
                <img class="community-plan-art-roles" src="{{ asset_ver('assets/images/community/community-roles.webp') }}" alt="" loading="lazy" decoding="async">
                <span>فضای اختصاصی گروه شما</span>
              </div>
            @endif
            <div class="community-plan-content">              <div class="community-plan-top"><span class="community-plan-location"><span aria-hidden="true"></span>ایران</span>@if($ramGb === 4)<span class="community-plan-tag">منابع متعادل</span>@endif</div>
              <h3 id="community-plan-title-{{ $loop->index }}">{{ $tierTitle }}</h3>
              <p class="community-plan-description">{{ $tierDescription }}</p>
              <p class="community-plan-code"><bdi>{{ $plan['name'] }}</bdi></p>
              <dl class="community-plan-specs">
                <div><dt>حافظهٔ RAM</dt><dd><bdi>{{ $plan['ram'] }}</bdi></dd></div>
                <div><dt>پردازنده</dt><dd>{{ fa_num($plan['cpu']) }} هستهٔ مجازی</dd></div>
                <div><dt>فضای ذخیره‌سازی</dt><dd><bdi>{{ $plan['disk'] }}</bdi></dd></div>
              </dl>
              <div class="community-plan-price">@if($plan['monthly'] > 0)<strong>{{ cloud_price($plan['monthly']) }}</strong> <span>در ماه</span>@else<strong>ماهانه عرضه نمی‌شود</strong>@endif</div>
              <p class="community-plan-term">حداقل خرید یک ماه · امکان خرید ۳، ۶ و ۱۲ ماهه</p>
              <a class="btn {{ $ramGb === 4 ? 'btn-primary' : 'btn-glass' }}" href="{{ $planHref }}">انتخاب پلن {{ $tierTitle }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
              <p class="community-plan-included"><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>راه‌اندازی خودکار و دسترسی مدیر</p>
            
            </div>
          </article>
          @endforeach
        </div>
        <p class="community-price-note">قیمت‌های ماهانه پیش از مالیات‌اند؛ مبلغ نهایی در مرحلهٔ سفارش نمایش داده می‌شود. مبلغ کل هر دوره را هنگام انتخاب آن می‌بینید. پلن‌های قابل سفارش بر اساس ظرفیت موجود نمایش داده می‌شوند.</p>
      @else
        <div class="community-empty" role="status"><h3>ظرفیت تازه در راه است</h3><p>در حال حاضر پلنی برای خرید این سرویس در دسترس نیست.</p><a class="btn btn-glass" href="{{ lroute('contact') }}">پرسش دربارهٔ زمان عرضه</a></div>
      @endif
    </div>
  </section>

  <section class="community-section" id="community-delivery" aria-labelledby="community-delivery-title">
    <div class="container">
      <div class="community-section-heading"><span class="community-eyebrow">از سفارش تا شروع گفت‌وگو</span><h2 id="community-delivery-title">یک سرور برای جمع خودتان</h2><p>شما روی اعضا و گفت‌وگوها تمرکز کنید؛ آماده‌سازی سرویس را سرورنت انجام می‌دهد.</p></div>
      <div class="community-feature-grid">
        <article class="community-feature"><span class="community-feature-icon" aria-hidden="true"><svg class="icon"><use href="#i-link"/></svg></span><h3>آدرس اختصاصی با HTTPS</h3><p>پس از ثبت و پرداخت سفارش، سرور مستقل شما آماده می‌شود. آدرس ورود پس از بررسی آماده‌بودن سرویس در حساب سرورنت قرار می‌گیرد.</p></article>
        <article class="community-feature"><span class="community-feature-icon" aria-hidden="true"><svg class="icon"><use href="#i-users"/></svg></span><h3>اختیار مدیریت انجمن</h3><p>کانال بسازید، نقش مدیر و ناظر تعریف کنید و سطح دسترسی اعضا را تعیین کنید. فضای گروه مطابق نیاز شما شکل می‌گیرد.</p></article>
        <article class="community-feature"><span class="community-feature-icon" aria-hidden="true"><svg class="icon"><use href="#i-mic"/></svg></span><h3>کنار هم، با متن و صدا</h3><p>برای خبرها و گفت‌وگوهای روزانه کانال متنی داشته باشید و برای بازی یا جلسه، یک اتاق صوتی در همان محیط بسازید.</p></article>
      </div>
      <ol class="community-steps" aria-label="مراحل راه‌اندازی سرویس">
        <li><span>۱</span><div><h3>انتخاب پلن</h3><p>منابع و دورهٔ پرداخت را مشخص کنید.</p></div></li>
        <li><span>۲</span><div><h3>ساخت خودکار سرور</h3><p>سرویس و آدرس اختصاصی آماده می‌شوند.</p></div></li>
        <li><span>۳</span><div><h3>دعوت از اعضا</h3><p>با دسترسی مدیر، گروهتان را راه بیندازید.</p></div></li>
      </ol>
    </div>
  </section>

  <section class="community-section community-guide-section" id="community-seo-guide" aria-labelledby="community-seo-guide-title">
    <div class="container community-guide">
      <div><span class="community-eyebrow">انتخاب مناسب برای نیاز شما</span><h2 id="community-seo-guide-title">دیسکورد ایرانی برای تیم، بازی و انجمن</h2><p>اگر با جست‌وجوی «دیسکورد ایرانی» به‌دنبال ساخت فضایی برای گروه خودتان هستید، این سرویس یک محیط مستقل با میزبانی ایران در اختیارتان می‌گذارد. کانال‌های متنی، اتاق‌های صوتی و نقش اعضا را در یک آدرس اختصاصی مدیریت می‌کنید.</p><p>برای انتخاب منابع، تعداد افراد هم‌زمان در گفت‌وگوی صوتی و حجم فایل‌ها را در نظر بگیرید. می‌توانید با یک دورهٔ یک‌ماهه شروع کنید و نیاز واقعی گروه را بسنجید؛ ظرفیت کاربران به الگوی استفاده بستگی دارد.</p></div>
      <aside class="community-guide-card" aria-labelledby="community-existing-title"><svg class="icon" aria-hidden="true"><use href="#i-users"/></svg><h3 id="community-existing-title">برای اجرای بات دیسکورد سرور می‌خواهید؟</h3><p>این سرویس برای ساخت فضای گفت‌وگوی مستقل است. برای اجرای بات پایتون یا Node.js روی Discord از <a href="{{ lroute('catalog', ['category' => 'vps', 'slug' => 'discord']) }}">هاست بات دیسکورد</a> استفاده کنید.</p><h3>دنبال گروه‌های ایرانی موجود هستید؟</h3><p>برای پیدا کردن گروه‌ها و کامیونیتی‌های فارسی در Discord، راهنمای سرورهای ایرانی را ببینید.</p><a href="{{ lroute('blog', ['slug' => 'iranian-discord-servers']) }}">راهنمای سرورهای ایرانی دیسکورد<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a></aside>
    </div>
  </section>

  <section class="community-section" aria-labelledby="community-faq">
    <div class="container">
      <div class="community-section-heading"><span class="community-eyebrow">پیش از شروع</span><h2 id="community-faq">سؤالات متداول</h2><p>آنچه پیش از خرید سرور گفت‌وگوی اختصاصی لازم است بدانید.</p></div>
      <div class="community-faq-grid">
        <details class="community-faq-item"><summary>آیا این سرویس، برنامهٔ رسمی Discord است؟<span aria-hidden="true">+</span></summary><p>این محصول، اپلیکیشن رسمی Discord یا نمایندگی آن نیست؛ یک سرویس مستقل گفت‌وگوی گروهی با میزبانی ایران است. حساب‌ها، دوستان، پیام‌ها و سرورهای قبلی Discord به‌صورت خودکار منتقل نمی‌شوند.</p></details>
        <details class="community-faq-item"><summary>پس از خرید چه چیزی تحویل می‌گیرم؟<span aria-hidden="true">+</span></summary><p>پس از آماده‌شدن سرویس، آدرس اختصاصی با HTTPS و دسترسی مدیر انجمن در حساب کاربری سرورنت شما نمایش داده می‌شود. از همان پنل می‌توانید وضعیت سرویس خود را ببینید.</p></details>
        <details class="community-faq-item"><summary>اعضای گروه چطور وارد می‌شوند؟<span aria-hidden="true">+</span></summary><p>هر عضو در آدرس اختصاصی سرویس شما حساب می‌سازد و با دعوت‌نامه به انجمن می‌پیوندد. حساب و عضویت او متعلق به همین محیط مستقل است.</p></details>
        <details class="community-faq-item"><summary>کدام پلن برای گروه من مناسب است؟<span aria-hidden="true">+</span></summary><p>تعداد کاربران هم‌زمان، تماس‌های صوتی و حجم فایل‌ها روی منابع موردنیاز اثر می‌گذارند. برای شروع و سنجیدن نیاز گروه، پلن کوچک‌تر را برای یک ماه امتحان کنید؛ برای مصرف بیشتر، منابع بالاتر را در نظر بگیرید.</p></details>
        <details class="community-faq-item"><summary>حداقل دورهٔ خرید و گزینه‌های تمدید چیست؟<span aria-hidden="true">+</span></summary><p>حداقل دورهٔ خرید یک ماه است. برای خرید یا تمدید، یکی از دوره‌های یک‌ماهه، سه‌ماهه، شش‌ماهه یا سالانه را انتخاب کنید. مبلغ کل دوره پیش از پرداخت نمایش داده می‌شود.</p></details>
        <details class="community-faq-item"><summary>مدیر انجمن چه دسترسی‌هایی دارد؟<span aria-hidden="true">+</span></summary><p>مدیر می‌تواند کانال متنی و اتاق صوتی بسازد، نقش اعضا و سطح دسترسی آن‌ها را تنظیم کند و دعوت‌نامه‌های گروه را مدیریت کند.</p></details>
      </div>
      <div class="community-closing"><div><h2>جای گفت‌وگوی گروهتان را بسازید</h2><p>پلن‌ها را مقایسه کنید و از منابع مناسب گروهتان شروع کنید.</p></div><a class="btn btn-primary" href="#community-plans">مشاهدهٔ پلن‌ها<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a></div>
    </div>
  </section>

  <dialog class="community-lightbox" data-community-lightbox aria-labelledby="community-lightbox-caption">
    <div class="community-lightbox-bar"><p id="community-lightbox-caption"></p><button type="button" class="community-lightbox-close" data-community-close aria-label="{{ __('community_intro.close_image') }}">{{ __('community_intro.close') }}<span aria-hidden="true">×</span></button></div>
    <img data-community-full-image alt="" width="1363" height="936">
    <div class="community-lightbox-controls"><button type="button" data-community-previous aria-label="{{ __('community_intro.previous_image') }}">{{ locale_direction() === 'rtl' ? '→' : '←' }} <span>{{ __('community_intro.previous') }}</span></button><span data-community-position aria-live="polite"></span><button type="button" data-community-next aria-label="{{ __('community_intro.next_image') }}"><span>{{ __('community_intro.next') }}</span> {{ locale_direction() === 'rtl' ? '←' : '→' }}</button></div>
  </dialog>
</div>
@include('partials.growth-cta')
@endsection
