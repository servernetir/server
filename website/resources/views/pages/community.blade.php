@extends('layouts.site')

@section('faOnly', true)
@section('title', 'دیسکورد ایرانی | ساخت سرور اختصاصی مشابه دیسکورد در ایران - سرورنت')
@section('description', 'به‌دنبال دیسکورد ایرانی هستید؟ سرور گفت‌وگوی مستقل خود را با کانال متنی و صوتی، آدرس اختصاصی و میزبانی در ایران بسازید؛ پلن ساعتی و ماهانه سرورنت را ببینید.')

@section('content')
<script type="application/ld+json">{!! schema_ld([
    'name' => 'میزبانی سرور دیسکورد ایرانی - سرور گفت‌وگوی اختصاصی سرورنت',
    'description' => 'میزبانی مدیریت‌شدهٔ یک سرور گفت‌وگوی مستقل با کانال‌های متنی و صوتی در ایران؛ این سرویس محصول رسمی Discord نیست.',
    'serviceType' => 'میزبانی مدیریت‌شدهٔ گفت‌وگوی گروهی',
    'url' => route('community.show'),
    'provider' => ['@'.'type' => 'Organization', 'name' => 'سرورنت', 'url' => route('home')],
], 'Service') !!}</script>

<section class="hero hero-sub sol-hero sol-cyan" aria-labelledby="community-title">
  <div class="sol-hero-glow" aria-hidden="true"></div>
  <div class="container hero-sub-inner">
    <h1 id="community-title">دیسکورد ایرانی؛ سرور گفت‌وگوی اختصاصی با میزبانی ایران</h1>
    <p class="lead">اگر با جست‌وجوی «دیسکورد ایرانی» به‌دنبال ساخت فضای اختصاصی برای گروهتان هستید، سرور گفت‌وگوی مستقل خود را با کانال‌های متنی و صوتی، آدرس اختصاصی و مدیریت اعضا در زیرساخت ایران راه‌اندازی کنید. این سرویس مستقل از شرکت Discord است.</p>
    <div class="sol-hero-cta">
      <a class="btn btn-primary" href="#community-plans">پلن‌ها و شرایط خرید</a>
      <a class="btn btn-glass" href="#community-delivery">بعد از خرید چه تحویل می‌گیرم؟</a>
    </div>
  </div>
</section>

<section class="section" id="community-delivery" aria-labelledby="community-delivery-title">
  <div class="container">
    <div class="section-head"><h2 id="community-delivery-title">سرور دیسکورد ایرانی با آدرس و مدیریت اختصاصی</h2></div>
    <div class="sol-feat-grid">
      <article class="sol-feat">
        <span class="sol-feat-ic" aria-hidden="true"><svg class="icon"><use href="#i-link"/></svg></span>
        <h3>آدرس اختصاصی با HTTPS</h3>
        <p>پس از پرداخت، سامانه برای سفارش شما یک سرور مستقل در ایران آماده می‌کند. پس از بررسی آماده‌بودن سرویس، آدرس ورود در حساب سرورنت شما نمایش داده می‌شود.</p>
      </article>
      <article class="sol-feat">
        <span class="sol-feat-ic" aria-hidden="true"><svg class="icon"><use href="#i-users"/></svg></span>
        <h3>دسترسی مدیر انجمن</h3>
        <p>با حساب مدیر، کانال خصوصی یا عمومی بسازید، ناظر تعیین کنید و انتخاب کنید چه کسی اجازهٔ ورود، نوشتن یا دعوت اعضای جدید را دارد.</p>
      </article>
      <article class="sol-feat">
        <span class="sol-feat-ic" aria-hidden="true"><svg class="icon"><use href="#i-mic"/></svg></span>
        <h3>گفت‌وگوی متنی و صوتی</h3>
        <p>برای خبرهای گروه یک کانال متنی و برای بازی یا جلسه یک اتاق صوتی بسازید. اعضا با مرورگر به آدرس اختصاصی جمع شما وصل می‌شوند.</p>
      </article>
    </div>
  </div>
</section>

<section class="section" id="community-seo-guide" aria-labelledby="community-seo-guide-title">
  <div class="container">
    <div class="section-head"><h2 id="community-seo-guide-title">دیسکورد ایرانی؛ عضویت در سرورهای موجود یا ساخت سرور خودتان؟</h2></div>
    <div class="content-narrow">
      <p>عبارت <strong>دیسکورد ایرانی</strong> برای همه یک معنی ندارد. بعضی کاربران می‌خواهند سرورهای فارسی و کامیونیتی‌های ایرانی را پیدا کنند و به آن‌ها بپیوندند؛ بعضی دیگر می‌خواهند برای دوستان، تیم بازی، کلاس یا انجمن خودشان یک فضای مستقل بسازند. این صفحه برای گروه دوم است: راه‌اندازی و میزبانی سرور گفت‌وگوی اختصاصی در ایران.</p>
      <h3>سرور دیسکورد ایرانیِ اختصاصی چه امکاناتی دارد؟</h3>
      <p>در این سرویس، یک نمونهٔ مستقل از نرم‌افزار گفت‌وگوی گروهی مبتنی بر Fluxer برای شما آماده می‌شود. اعضای گروه از طریق نشانی اختصاصی وارد می‌شوند؛ مدیر می‌تواند کانال متنی و اتاق صوتی ایجاد کند، نقش و سطح دسترسی تعریف کند و با دعوت‌نامه اعضای جدید را اضافه کند. منابع هر سرور از سفارش همان مشتری تأمین می‌شود و فضای گفت‌وگو با حساب‌های عمومی Discord یکی نیست.</p>
      <h3>تفاوت این سرویس با سرورهای عمومی Discord چیست؟</h3>
      <p>اگر قصدتان پیدا کردن کامیونیتی‌های موجود، دنبال‌کردن استریمرها یا پیوستن به گروه‌های عمومی است، این محصول جای فهرست سرورهای عمومی را نمی‌گیرد؛ <a href="{{ lroute('blog', ['slug' => 'iranian-discord-servers']) }}">راهنمای سرورهای ایرانی و فارسی دیسکورد</a> برای آن نیاز مناسب‌تر است. اما اگر می‌خواهید فضای گفت‌وگوی جداگانه‌ای داشته باشید که مدیریت و منابع میزبانی آن در اختیار خودتان باشد، می‌توانید سرور اختصاصی سرورنت را سفارش دهید.</p>
      <p><strong>نکتهٔ شفافیت:</strong> این محصول، اپلیکیشن رسمی Discord یا نمایندگی آن نیست و حساب‌ها، دوستان، پیام‌ها و سرورهای قبلی Discord را به‌صورت خودکار منتقل نمی‌کند. شما یک محیط مستقل برای اعضای خودتان دریافت می‌کنید.</p>
      <h3>برای انتخاب پلن دیسکورد ایرانی به چه چیزی توجه کنیم؟</h3>
      <p>تعداد کاربران هم‌زمان، تعداد افرادی که هم‌زمان از تماس صوتی استفاده می‌کنند و میزان تبادل فایل روی مصرف CPU، RAM و فضای ذخیره‌سازی اثر می‌گذارند. برای شروع، پلن‌های موجود را بر اساس منابع و دورهٔ پرداخت مقایسه کنید. ظرفیت واقعی به الگوی استفادهٔ گروه بستگی دارد؛ بنابراین بدون آزمون بار نمی‌توان عدد ثابتی برای تعداد تماس هم‌زمان تضمین کرد.</p>
      <p>پس از انتخاب پلن، سفارش از طریق حساب سرورنت ثبت می‌شود. پس از تأیید پرداخت و آماده‌شدن ماشین، آدرس HTTPS و اطلاعات ورود مدیر در حساب کاربری شما قرار می‌گیرد. برای دیدن منابع و هزینه‌ها به <a href="#community-plans">جدول پلن‌های میزبانی سرور دیسکورد ایرانی</a> بروید.</p>
    </div>
  </div>
</section>

<section class="section" id="community-plans" aria-labelledby="community-plans-title">
  <div class="container">
    <div class="section-head"><h2 id="community-plans-title">پلن‌های میزبانی در ایران</h2></div>
    @if(count($plans))
      <div class="plan-table-wrap">
        <table class="plan-table">
          <thead><tr><th scope="col">پلن</th><th scope="col">هستهٔ مجازی</th><th scope="col">رم</th><th scope="col">فضای ذخیره‌سازی</th><th scope="col">ساعتی</th><th scope="col">ماهانه</th></tr></thead>
          <tbody>
          @foreach($plans as $plan)
            <tr>
              <th scope="row">{{ $plan['name'] }}</th>
              <td>{{ fa_num($plan['cpu']) }}</td><td><bdi>{{ $plan['ram'] }}</bdi></td><td><bdi>{{ $plan['disk'] }}</bdi></td>
              <td>{{ $plan['hourly'] > 0 ? cloud_hourly_price($plan['hourly']) : 'عرضه نمی‌شود' }}</td>
              <td>{{ $plan['monthly'] > 0 ? cloud_price($plan['monthly']) : 'عرضه نمی‌شود' }}</td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
      <div class="sol-hero-cta"><a class="btn btn-primary" href="{{ console_lroute('account.community.store') }}">انتخاب پلن و ادامهٔ سفارش</a></div>
    @else
      <div class="sla-doc">
        <p>در حال حاضر پلنی برای خرید این سرویس در دسترس نیست.</p>
        <a href="{{ lroute('contact') }}">پرسش دربارهٔ زمان عرضه</a>
      </div>
    @endif
  </div>
</section>

<section class="section" aria-labelledby="community-faq">
  <div class="container">
    <div class="section-head"><h2 id="community-faq">پیش از سفارش</h2></div>
    <div class="lk-faq">
      <details class="lk-faq-item">
        <summary>آیا این سرویس همان دیسکورد ایرانی یا برنامهٔ رسمی Discord است؟</summary>
        <p>خیر. این یک سرویس مستقل میزبانی سرور گفت‌وگوی گروهی مبتنی بر Fluxer است و به شرکت Discord وابستگی یا نمایندگی رسمی ندارد. اگر منظورتان پیدا کردن گروه‌های عمومی هستید، <a href="{{ lroute('blog', ['slug' => 'iranian-discord-servers']) }}">راهنمای سرورهای ایرانی و فارسی دیسکورد</a> را ببینید.</p>
      </details>
      <details class="lk-faq-item">
        <summary>آیا می‌توانم سرور یا حساب فعلی Discord را منتقل کنم؟</summary>
        <p>خیر؛ انتقال خودکار حساب‌ها، پیام‌ها، دوستان یا سرورهای موجود Discord در این محصول ارائه نمی‌شود. این سفارش یک محیط مستقل با حساب‌های جداگانه برای اعضای گروه شما ایجاد می‌کند.</p>
      </details>
      <details class="lk-faq-item">
        <summary>اعضا با چه حسابی وارد می‌شوند؟</summary>
        <p>هر عضو در آدرس اختصاصی انجمن شما حساب می‌سازد. گفت‌وگوی سرورنت مستقل از شرکت Discord است. عضویت‌ها و پیام‌های قبلی در حساب دیسکورد هر فرد می‌مانند.</p>
      </details>
      <details class="lk-faq-item">
        <summary>چطور منابع مورد نیاز گروه را انتخاب کنم؟</summary>
        <p>تعداد افرادی که هم‌زمان در تماس هستند و حجم فایل‌هایی که به اشتراک می‌گذارند روی مصرف منابع اثر می‌گذارد. برای سنجیدن نیاز گروه، می‌توانید ابتدا یک پلن ساعتی در دسترس را با اعضای خود امتحان کنید.</p>
      </details>
    </div>
  </div>
</section>
@endsection
