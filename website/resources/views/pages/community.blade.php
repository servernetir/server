@extends('layouts.site')

@section('faOnly', true)
@section('title', 'دیسکورت ایرانی می‌خواهید؟ ساخت سرور گفت‌وگوی اختصاصی در ایران | سرورنت')
@section('description', 'کانال‌های متنی و اتاق‌های صوتی گروهتان را در ایران میزبانی کنید. پلن‌های ساعتی و ماهانه، زیردامنهٔ اختصاصی و دسترسی مدیر را در سرورنت ببینید.')

@section('content')
<script type="application/ld+json">{!! schema_ld([
    'name' => 'سرور گفت‌وگوی اختصاصی ایران',
    'serviceType' => 'میزبانی مدیریت‌شدهٔ گفت‌وگوی گروهی',
    'url' => route('community.show'),
    'provider' => ['@'.'type' => 'Organization', 'name' => 'سرورنت', 'url' => route('home')],
], 'Service') !!}</script>

<section class="hero hero-sub sol-hero sol-cyan" aria-labelledby="community-title">
  <div class="sol-hero-glow" aria-hidden="true"></div>
  <div class="container hero-sub-inner">
    <h1 id="community-title">سرور گفت‌وگوی اختصاصی ایران</h1>
    <p class="lead">برای تیم بازی، کلاس یا انجمن خودتان یک فضای گفت‌وگو بسازید. اعضا با لینک دعوت شما وارد می‌شوند و اختیار کانال‌ها، نقش‌ها و دسترسی‌ها در دست شماست.</p>
    <div class="sol-hero-cta">
      <a class="btn btn-primary" href="#community-plans">پلن‌ها و شرایط خرید</a>
      <a class="btn btn-glass" href="#community-delivery">بعد از خرید چه تحویل می‌گیرم؟</a>
    </div>
  </div>
</section>

<section class="section" id="community-delivery" aria-labelledby="community-delivery-title">
  <div class="container">
    <div class="section-head"><h2 id="community-delivery-title">فضایی با آدرس و مدیریت خودتان</h2></div>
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
        <summary>وقتی «دیسکورت ایرانی» را جست‌وجو می‌کنم، این سرویس به چه دردی می‌خورد؟</summary>
        <p>اگر می‌خواهید برای گروه خودتان فضایی شبیه دیسکورد با میزبانی ایران بسازید، با این سرویس آدرس، حساب اعضا و کانال‌های مستقل خواهید داشت. برای عضویت در گروه‌های موجود دیسکورد، <a href="{{ lroute('blog', ['slug' => 'iranian-discord-servers']) }}">راهنمای سرورهای دیسکورد ایرانی</a> را ببینید.</p>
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
