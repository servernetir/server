@extends('layouts.site')

@if(($category ?? '') === 'vps' && ($slug ?? '') === 'trading')
@php $tr = trans('trading'); @endphp
@section('title', $tr['title'])
@section('description', $tr['description'])
@section('content')
  @include('partials.trading-vps')
@elseif(($category ?? '') === 'services' && ($slug ?? '') === 'site-builder')
@php $b = trans('studio-builder'); @endphp
@section('title', $b['title'])
@section('description', $b['description'])
@section('content')
  @include('partials.studio-builder')
@else

@php
  $productLabels = in_array($category ?? '', ['hosting', 'domain', 'services', 'cloud'], true)
      ? (array) trans('product-labels') : [];
  if (($category ?? '') === 'domain' && $slug === 'reseller') {
      foreach ($product['plans'] as $index => $plan) {
          $product['plans'][$index]['name'] = $productLabels[$plan['name']] ?? $plan['name'];
      }
  }
  $hostingSeo = ($category ?? 'hosting') === 'hosting' && in_array($slug ?? '', ['windows', 'linux'], true)
      ? trans('hosting-seo.'.$slug) : null;
  if (is_array($hostingSeo)) {
      $product[app()->getLocale()]['seo_t'] = $hostingSeo['title'];
      $product[app()->getLocale()]['seo_d'] = $hostingSeo['description'];
  }
  $countryIso = ($category ?? '') === 'vps' ? \App\Services\Cloud\CloudCountry::isoForSlug($slug ?? '') : null;
  $countrySeo = $countryIso ? app(\App\Services\Cloud\CountryLandingSeo::class)->content($countryIso) : null;
  if ($countrySeo) {
      $countryLocale = app()->getLocale();
      $product[$countryLocale]['seo_t'] = $countrySeo['title'];
      $product[$countryLocale]['seo_d'] = $countrySeo['description'];
      $product[$countryLocale]['hero_t'] = $countrySeo['h1'];
      $product[$countryLocale]['hero_g'] = '';
      $product[$countryLocale]['hero_d'] = $countrySeo['intro'];
      $faqs = array_map(fn ($faq) => [$countryLocale => $faq], $countrySeo['faq']);
  }
@endphp


{{-- `seo_t` اختیاری است: عنوانِ تبِ مرورگر جای بیشتری برای کلیدواژه دارد تا
     برچسبِ منو، و یکی‌کردنشان یعنی یا منو طولانی می‌شود یا عنوان لاغر. --}}
@php
    $storefront = ($category ?? '') === 'hosting' && isset(config('hosting.products')[$slug]);
    if ($storefront) {
        $orderable = \App\Support\HostingCheckout::readyPlans($slug, $orderable ?? []);
    }
    $pythonMonthly = ($category ?? '') === 'hosting' && ($slug ?? '') === 'python'
        ? \App\Support\HostingQuote::pythonPrice($product, $orderable ?? [], $restrictedProducts ?? []) : null;
    $intlPurchase = ($category ?? '') === 'hosting' && ($slug ?? '') === 'python' && in_array(app()->getLocale(), ['en','tr','ru','fr','ar','az'], true);
@endphp
@section('title', $intlPurchase ? __('crypto-vps.python_title') : ($countrySeo ? $countrySeo['title'] : (lc($product)['seo_t'] ?? lc($product)['t']).' — '.__('ui.brand')))
{{-- `seo_d` هم اختیاری است: متنِ hero برای خواننده نوشته شده (شعاری، بی‌قیمت)،
     ولی دسکریپشنِ نتیجهٔ جست‌وجو باید نیتِ خرید را جواب دهد — «خرید»، «قیمت»،
     «تحویل آنی». Search Console نشان داد CTR صفحاتِ محصول زیرِ ۱٪ است. --}}
@section('description', $pythonMonthly ? __('hosting-store.description', ['price' => $pythonMonthly]) : ($intlPurchase ? __('crypto-vps.python_description') : (lc($product)['seo_d'] ?? lc($product)['hero_d'])))
@if(in_array($category ?? '', ['vps', 'dedicated', 'hosting'], true) && in_array($slug ?? '', ['iran', 'iran-infrastructure'], true))
@section('faOnly', 'y')
@endif

@section('content')
@php
    $loc = app()->getLocale();
    $category = $category ?? 'hosting';
    $yearlyOnly = ($product['billing'] ?? null) === 'yearly';
    $priceUnit = $yearlyOnly ? (isset($product['unit']) ? lc($product['unit']) : __('ui.domain_year')) : __('ui.mo');
    // قیمت CloudPlan هنگام sync نهایی شده است؛ ضریب عمومیِ هاست نباید دوباره
    // روی آن اعمال شود. وجود planHrefs مرز صریحِ کاتالوگ زنده است.
    $isLiveCloudCatalog = ! empty($planHrefs) && in_array($category, ['vps', 'dedicated'], true);
    $isMetalPage = $category === 'dedicated' && in_array($slug, ['germany', 'finland', 'hetzner', 'budget'], true);
    if ($isMetalPage) {
        $metalCountry = ['germany' => 'de', 'finland' => 'fi'][$slug] ?? '';
        $metalPrefix = $loc === 'fa' ? '' : '/'.$loc;
        $metalCopy = \App\Support\RobotAuctionCopy::forLocale($loc);
    }
@endphp

{{-- ============ دادهٔ ساختاریافته ============
  چرا مهم است: این صفحه جدولِ قیمت و پرسش‌های متداول را از قبل دارد، ولی برای
  موتور جست‌وجو و مدل‌های زبانی فقط «متن» بود. با نشانه‌گذاری، قیمت و پاسخ‌ها
  قابلِ نقل‌قول می‌شوند.

  قیمت اجاره، عکس کاتالوگ جاری است؛ تاریخ تضمین‌شده ساختگی یا اطلاعات
  ارسال کالای فیزیکی برای خدمت میزبانی اعلام نمی‌شود.

  ⚠️⚠️ آرایه‌ها اول در بلوکِ php ساخته می‌شوند، نه درون‌خطی: آرایهٔ درون‌خطی
  پارسرِ Blade را می‌شکند. و در همین کامنت هم نامِ دایرکتیوها با علامتِ «at»
  نوشته نمی‌شود، چون Blade هر «at + کلمه» را — حتی داخلِ کامنت — دایرکتیو
  می‌شمارد. --}}
@php
  $sdHome = lroute('home');
  $sdName = lc($product)['t'];

  // نرخِ ارز و قیمت از همان منبعی که کاربر می‌بیند — وگرنه عددِ نشانه‌گذاری
  // با عددِ صفحه فرق می‌کرد و همان تناقض به موتور جست‌وجو گزارش می‌شد.
  $sdIsFa = app()->getLocale() === 'fa';
  $sdCur  = $sdIsFa ? 'IRR' : 'EUR';
  $sdIsService = in_array($category, ['hosting', 'vps', 'dedicated'], true);

  $sdOffers = [];
  foreach ($product['plans'] as $sdIndex => $sdP) {
      if ($storefront && (!isset($orderable[$slug.'-'.($sdIndex+1)]) || isset($restrictedProducts[$slug.'-'.($sdIndex+1)])
          || !empty($sdP['iran_restricted']) || !empty($sdP['quote']))) {
          continue;
      }
      if (! ($product['offer_schema'] ?? true) || ($sdP['contact'] ?? false) || ! isset($sdP['irt'])) {
          continue;                      // «تماس بگیرید» قیمت نیست
      }

      /*
      | 🔴 نیمهٔ فراموش‌شدهٔ همان باگِ `eur`.
      |
      | `site_price()` محافظ گرفت و صفحه دیگر ۵۰۰ نمی‌دهد، ولی این‌جا `?? 0`
      | مانده بود: صفحاتِ دامنه عمداً `eur` ندارند (قیمت زنده و تومانی است)،
      | پس روی `/en` و `/tr` یک `Offer` با «price: 0, priceCurrency: EUR»
      | منتشر می‌شد — یعنی به گوگل و مدل‌های زبانی می‌گفتیم دامنه **رایگان**
      | است. همان چیزی که کامنتِ `site_price()` صریح ممنوعش کرده: «€۰ یعنی
      | رایگان، و آن از خطا بدتر است.» ۵۰۰ را کارفرما در ردیاب می‌بیند؛ این
      | یکی را هیچ‌کس نمی‌دید.
      |
      | نداشتنِ قیمتِ ارزی ⇒ اصلاً `Offer` نساز. نشانه‌گذاریِ نبود، از
      | نشانه‌گذاریِ غلط بهتر است.
      */
      $sdToman = $isMetalPage ? (int) $sdP['irt'] : site_price_toman($sdP);
      $sdRate = cloud_eur_rate();
      $sdPrice = $sdToman === null ? null : ($sdIsFa
          ? schema_price_irr($sdToman)
          : ($sdRate > 0 ? round($sdToman / $sdRate, 2) : null));

      if ($sdPrice === null || (float) $sdPrice <= 0) {
          continue;
      }

      // Rental services do not have parcel shipping or an invented quote expiry.
      $sdOffers[] = ($sdIsService ? [] : schema_offer_extras($sdCur) + [
          'priceValidUntil' => now()->addDays(30)->toDateString(),
      ]) + [
          '@type'           => 'Offer',
          'name'            => $sdP['name'] ?? '',
          // 🔴 IRR یعنی **ریال**، پس عدد باید ریال باشد نه تومان.
          //
          // قبلاً همان عددِ رویِ صفحه (تومان) نوشته می‌شد با این استدلال که
          // «تناقضی گزارش نشود» — ولی تناقضِ واقعی همان‌جا ساخته می‌شد: گوگل و
          // مدل‌های زبانی قیمت را یک‌دهم می‌دیدند، و صفحاتِ ابری که ×۱۰ می‌کردند
          // با این صفحات نمی‌خواندند. حالا یک منبعِ واحد.
          'price'           => $sdPrice,
          'priceCurrency'   => $sdCur,
          'availability'    => $intlPurchase ? 'https://schema.org/LimitedAvailability' : 'https://schema.org/InStock',
          'url'             => url()->current(),
      ];
  }

  $sdFaq = [];
  foreach ($faqs as $sdF) {
      $sdFaq[] = [
          '@type'          => 'Question',
          'name'           => lc($sdF)['q'],
          'acceptedAnswer' => ['@type' => 'Answer', 'text' => lc($sdF)['a']],
      ];
  }

  $sdCrumbs = ['itemListElement' => [
      ['@type' => 'ListItem', 'position' => 1, 'name' => __('ui.brand'), 'item' => $sdHome],
      ['@type' => 'ListItem', 'position' => 2, 'name' => $sdName, 'item' => url()->current()],
  ]];

  $sdProduct = [
      'name'        => $sdName,
      'description' => lc($product)['hero_d'],
      'url'         => url()->current(),
      // «image» برای Merchant listings الزامی‌ست — نبودش هر ۶۷ آیتم را در
      // Search Console از دورِ نتایجِ غنی حذف کرده بود. تا وقتی تصویرِ
      // اختصاصیِ محصول نداریم، همان og برند (۱۲۰۰×۶۳۰، URL مطلق).
      'image'       => [asset('assets/img/og.png')],
      'brand'       => ['@type' => 'Brand', 'name' => __('ui.brand')],
      'offers'      => $sdOffers,
  ];
  if ($sdIsService) {
      unset($sdProduct['brand'], $sdProduct['image']);
      $sdProduct['serviceType'] = $sdName;
      $sdProduct['provider'] = ['@'.'id' => rtrim((string) config('app.url'), '/').'/#organization'];
  }
@endphp
@if($sdIsService || $sdOffers)
<script type="application/ld+json">{!! schema_ld($sdProduct, $sdIsService ? 'Service' : 'Product') !!}</script>
@endif
@if($sdFaq)
<script type="application/ld+json">{!! schema_ld(['mainEntity' => $sdFaq], 'FAQPage') !!}</script>
@endif
<script type="application/ld+json">{!! schema_ld($sdCrumbs, 'BreadcrumbList') !!}</script>
{{-- ============ HERO ============ --}}
@if($storefront)
  @include('partials.hosting-layout')
  <div class="hs-shop">
  <section class="hs-hero" @if($intlPurchase) data-purchase="python" @endif>
    @include('partials.hosting-deck')
  </section>
@else
<section class="hero hero-sub">
  <div class="container sn-product-hero{{ in_array($category, ['hosting','vps']) ? ' sn-product-polish' : '' }}">
    @if(in_array($category, ['hosting','vps']))
      @include('partials.atlas-product-horizon')
    @endif
    <div class="hero-sub-inner">
      <span class="badge reveal"><span class="pulse"></span><span>{{ lc($product)['tag'] }}</span></span>
      <h1 class="reveal" style="transition-delay:.08s">{{ lc($product)['hero_t'] }} <span class="grad">{{ lc($product)['hero_g'] }}</span></h1>
      <p class="lead reveal" style="transition-delay:.16s">{{ lc($product)['hero_d'] }}</p>
      @if($intlPurchase)
        @include('partials.international-purchase', ['purchaseKind' => 'python'])
      @elseif($pythonMonthly)
        <p class="sn-python-price" data-monthly-base>{{ __('hosting-quote.monthly', ['price' => $pythonMonthly]) }}</p>
      @endif
      <div class="hero-ctas reveal" style="transition-delay:.24s">
        @if($isMetalPage)
        @if($slug === 'budget')
        <a class="btn btn-primary" href="{{ $metalPrefix }}/dedicated/auction?sort=price">{{ $metalCopy['title'] }}</a>
        @else
        <a class="btn btn-primary" href="#pricing">{{ $metalCopy['regular'] }}</a>
        @endif
        <a class="btn btn-glass" href="{{ $metalPrefix }}/gpu#gpu-dedicated"><svg class="icon" aria-hidden="true"><use href="#i-cpu"/></svg>{{ __('dedicated_gpu.title') }}</a>
        @else
        <a class="btn btn-primary" href="#pricing"><span>{{ __('ui.hero_cta1') }}</span><svg class="icon dir" style="width:17px;height:17px"><use href="#i-arrow"/></svg></a>
        <a class="btn btn-glass" href="tel:{{ $contact['phone_link'] }}" data-growth-cta="consultation" data-growth-placement="hero"><svg class="icon" style="width:16px;height:16px"><use href="#i-phone"/></svg>{{ __('ui.hp_consult') }}</a>
        @endif
      </div>
      <div class="chip-row reveal" style="transition-delay:.32s">
        @foreach($product['chips'] as $chip)
        @if($category === 'hosting' && $slug === 'python' && $chip === 'Django / Flask / FastAPI')
          @php $chip = 'Django / Flask · WSGI'; @endphp
        @endif
        <span class="tech-chip"><svg class="icon"><use href="#i-check"/></svg>{{ $category === 'hosting' && $slug === 'python' && $chip === 'Git Deploy' ? __('hosting-product.git_deploy') : ($productLabels[$chip] ?? $chip) }}</span>
        @endforeach
      </div>
    </div>
    @include('partials.atlas-product-stage', ['atlasStage'=>in_array($category, ['vps','dedicated']) ? $category : 'hosting'])
  </div>
</section>
@endif{{-- end storefront hero --}}
@if($category === 'hosting' && $slug === 'email')
@push('head')
<link rel="stylesheet" href="{{ asset_ver('assets/css/email-showcase.css') }}">
@endpush
@include('partials.email-product-choice')
@endif

{{-- ============ AI SITE BUILDER (المان اختصاصی صفحه سایت‌ساز) ============ --}}
@if(($product['signature']['type'] ?? '') === 'ai-builder')
  @include('partials.sig-ai-builder', ['product' => $product])
@endif

{{-- ============ PLANS ============ --}}
@if($isMetalPage && $slug === 'budget')
  @include('partials.robot-auction-teaser', ['marketCountry' => ''])
@endif
<section class="section" id="pricing" style="padding-top:30px">
  <div class="container">
    <div class="section-head reveal">
      @if($isMetalPage)
      <h2>{{ $metalCopy['regular'] }}</h2>
      <p>{{ __('server-menu.metal_note') }}</p>
      @else
      <span class="badge">{{ __('ui.hp_plans_badge') }}</span>
      <h2>{{ __('ui.hp_plans_title') }}</h2>
      @if($storefront && empty($product['plan_note']))
      <p>{{ !empty($orderable) ? __('hosting-store.delivery') : __('hosting-store.studio') }}</p>
      @else
      <p>{{ isset($product['plan_note']) ? lc($product['plan_note']) : __($category === 'domain' ? 'ui.hp_domain_plans_sub' : 'ui.hp_plans_sub') }}</p>
      @endif{{-- delivery --}}
      @endif
    </div>
    @php
      // سرورِ مجازی/اختصاصی با پلنِ زنده = **جدولِ کامل**، نه کارت.
      // کارت برای شش پلن خوب است؛ آلمان ده‌ها پلن دارد و کارت‌کردنشان یعنی یا
      // دیوارِ کارت یا — کاری که قبلاً می‌کردیم — پنهان‌کردنِ بقیه.
      $asTable = $isLiveCloudCatalog;
    @endphp

    {{-- در نمای جدولی فقط قیمتِ ماهانه ستون دارد. محصول استعلامی هم دوره و
         تخفیف قطعی ندارد؛ انتخاب ماهانه/سالانه برای این حالت‌ها گمراه‌کننده است. --}}
    @if($storefront)<div class="hs-plan-bar">@endif
    @unless($yearlyOnly || $asTable || ($product['quote_only'] ?? false))
    <div class="bill-toggle reveal" role="group" aria-label="{{ __('ui.cvb_s4') }}">
      <button type="button" class="active" data-bill="monthly">{{ __('ui.bill_monthly') }}</button>
      <button type="button" data-bill="yearly">{{ __('ui.bill_yearly') }}<span class="save">{{ __('ui.bill_save', ['percent' => $isFa ? fa_num(config('billing.cycles.yearly.discount_pct')) : config('billing.cycles.yearly.discount_pct')]) }}</span></button>
    </div>
    @endunless
    @if($storefront)
      <div class="hs-plans-nav" hidden>
        <button type="button" aria-controls="plans" aria-label="{{ __('hosting-store.prev') }}" data-step="-1">←</button>
        <button type="button" aria-controls="plans" aria-label="{{ __('hosting-store.next') }}" data-step="1">→</button>
      </div>
    </div>
    @endif
    @if($asTable)
    @php
      /*
      | دو گروه: ابریِ عمومی (پردازندهٔ اشتراکی) و پردازندهٔ اختصاصی.
      |
      | نام‌گذاری از مشورتِ مدیر مارکتینگ آمده و عمداً «اختصاصی» را تنها
      | نمی‌گذارد: در بازار ایران «سرور اختصاصی» یعنی سرورِ فیزیکی، و ما جای
      | دیگرِ همین سایت واقعاً سرورِ فیزیکی می‌فروشیم. پس اسمِ محصول در هر دو
      | جدول «سرور ابری» می‌مانَد و تفاوت فقط یک صفت روی **پردازنده** است.
      */
      $groups = [];
      foreach ($product['plans'] as $i => $p) {
          $groups[($p['row']['dedicated'] ?? false) ? 'ded' : 'std'][] = $i;
      }

      // شهرهای موجود برای فیلتر — فقط آن‌هایی که واقعاً **قابلِ خرید**اند.
      //
      // ⚠️ شهرِ ناموجود عمداً این‌جا نمی‌آید: در انتخابگرِ داخلِ ردیف دیده می‌شود
      // (پنهان نیست)، ولی گزینهٔ فیلتری که هیچ ردیفِ خریدنی نمی‌دهد بدترین
      // تجربه است.
      $cityOpts = [];
      foreach ($product['plans'] as $p) {
          foreach (($p['row']['picker'] ?? []) as $pc) {
              if (! empty($pc['ok']) && ($pc['label'] ?? '') !== '') { $cityOpts[$pc['label']] = true; }
          }
          if (empty($p['row']['picker']) && ($p['row']['city'] ?? '') !== '') {
              $cityOpts[$p['row']['city']] = true;
          }
      }
      $cityOpts = array_keys($cityOpts);
      sort($cityOpts);

      $ramOpts = [];
      foreach ($product['plans'] as $p) {
          $mb = (int) ($p['row']['ram_mb'] ?? 0);
          if ($mb > 0) { $ramOpts[$mb] = $p['row']['ram']; }
      }
      ksort($ramOpts);

      $cpuOpts = [];
      foreach ($product['plans'] as $p) {
          $v = (int) ($p['row']['vcpu'] ?? 0);
          if ($v > 0) { $cpuOpts[$v] = true; }
      }
      $cpuOpts = array_keys($cpuOpts);
      sort($cpuOpts);
    @endphp

    {{-- فیلترها داخلِ هدرِ جدول‌اند (پایین‌تر). این نوار فقط راهنما و
         «پاک‌کردنِ فیلترها» را دارد، تا بالای صفحه شلوغ نشود. --}}
    <div class="pt-tools reveal" id="plans">
      <p class="pt-hint">{{ __('ui.pt_hint') }}</p>
      <button type="button" class="pt-clear" hidden>{{ __('ui.pt_clear') }}</button>
    </div>

    @foreach(['std' => 'ui.pt_g_std', 'ded' => 'ui.pt_g_ded'] as $key => $titleKey)
      @if(! empty($groups[$key]))
      {{-- جدول خرید نباید به IntersectionObserver وابسته باشد. با صدها ردیف،
           ارتفاع عنصر آن‌قدر زیاد می‌شود که threshold دوازده‌درصدیِ reveal
           هرگز رد نمی‌شود و کل جدول با opacity:0 نامرئی می‌ماند. --}}
      <section class="pt-group" data-group="{{ $key }}">
        <header class="pt-group-head">
          @if($isMetalPage)
          <h3>{{ lc($product)['t'] }}</h3>
          @else
          <h3>{{ __($titleKey) }}</h3>
          <p>{{ __($key === 'std' ? 'ui.pt_g_std_d' : 'ui.pt_g_ded_d') }}</p>
          @endif
        </header>
        <div class="plan-table-wrap">
          <table class="plan-table">
            <thead>
              <tr>
                <th>{{ __('ui.pt_row') }}</th>
                <th>{{ __('ui.pt_plan') }}</th>

                {{-- ستون‌های فیلترپذیر: آیکنِ قیف کنارِ عنوان، و یک منوی کوچک
                     که با کلیک باز می‌شود. `<details>` عمداً به‌جای جاوااسکریپت
                     برای باز/بسته‌شدن: بدونِ JS هم کار می‌کند و صفحه‌خوان
                     خودش وضعیتِ باز/بسته را اعلام می‌کند. --}}
                <th class="pt-th">
                  <details class="pt-menu">
                    <summary>{{ __('ui.cvb_cores') }}<svg class="icon pt-ico"><use href="#i-filter"/></svg></summary>
                    <div class="pt-pop">
                      <button type="button" data-f="cpu" data-v="">{{ __('ui.pt_f_all') }}</button>
                      @foreach($cpuOpts as $v)
                        <button type="button" data-f="cpu" data-v="{{ $v }}">{{ $isFa ? fa_num($v) : $v }}+</button>
                      @endforeach
                    </div>
                  </details>
                </th>

                <th class="pt-th">
                  <details class="pt-menu">
                    <summary>{{ __('ui.cvb_ram') }}<svg class="icon pt-ico"><use href="#i-filter"/></svg></summary>
                    <div class="pt-pop">
                      <button type="button" data-f="ram" data-v="">{{ __('ui.pt_f_all') }}</button>
                      @foreach($ramOpts as $mb => $label)
                        <button type="button" data-f="ram" data-v="{{ $mb }}">{{ $label }}+</button>
                      @endforeach
                    </div>
                  </details>
                </th>

                <th>{{ __('ui.pt_disk') }}</th>
                <th>{{ __('ui.pt_traffic') }}</th>

                <th class="pt-th">
                  <details class="pt-menu">
                    <summary>{{ __('ui.pt_location') }}<svg class="icon pt-ico"><use href="#i-filter"/></svg></summary>
                    <div class="pt-pop">
                      <button type="button" data-f="city" data-v="">{{ __('ui.pt_f_all') }}</button>
                      @foreach($cityOpts as $c)
                        <button type="button" data-f="city" data-v="{{ $c }}">{{ $c }}</button>
                      @endforeach
                    </div>
                  </details>
                </th>

                {{-- قیمت فیلتر ندارد، مرتب‌سازی دارد --}}
                <th class="pt-th">
                  <details class="pt-menu">
                    <summary>{{ __('ui.pt_price') }}<svg class="icon pt-ico"><use href="#i-filter"/></svg></summary>
                    <div class="pt-pop">
                      <button type="button" data-f="sort" data-v="price">{{ __('ui.pt_sort_cheap') }}</button>
                      <button type="button" data-f="sort" data-v="-price">{{ __('ui.pt_sort_dear') }}</button>
                      <button type="button" data-f="sort" data-v="-cpu">{{ __('ui.pt_sort_cpu') }}</button>
                      <button type="button" data-f="sort" data-v="-ram">{{ __('ui.pt_sort_ram') }}</button>
                    </div>
                  </details>
                </th>

                <th></th>
              </tr>
            </thead>
            <tbody>
              @foreach($groups[$key] as $i)
              @php
                $p = $product['plans'][$i];
                $r = $p['row'] ?? [];
                $picker = $r['picker'] ?? [];

                /*
                | `data-city` عمداً **یکی** در هر ردیف می‌مانَد: شهرِ سرصفحه‌ای
                | (ارزان‌ترین). فیلترِ سمتِ مرورگر از `data-cities` می‌خوانَد که
                | همهٔ شهرهای خریدنیِ همین ردیف را دارد — وگرنه ردیفی که چهار
                | شهر می‌فروشد با فیلترِ سه‌تای دیگر ناپدید می‌شد.
                */
                $cityList = [];
                foreach ($picker as $pc) {
                    if (! empty($pc['ok'])) { $cityList[] = $pc['label']; }
                }
                $cityAttr = $cityList === [] ? '' : '|'.implode('|', $cityList).'|';
              @endphp
              <tr data-city="{{ $r['city'] ?? '' }}"
                  data-cities="{{ $cityAttr }}"
                  data-cpu="{{ (int) ($r['vcpu'] ?? 0) }}"
                  data-ram="{{ (int) ($r['ram_mb'] ?? 0) }}"
                  data-price="{{ (int) ($r['price_n'] ?? 0) }}">
                <td class="pt-num"></td>
                <td class="pt-name"><b>{{ $p['name'] }}</b>
                  @if(! empty($r['cpu']))<span class="pt-tag">{{ $r['cpu'] }}</span>@endif
                </td>
                <td dir="ltr">{{ $isFa ? fa_num($r['vcpu'] ?? '') : ($r['vcpu'] ?? '') }}</td>
                <td dir="ltr">{{ $r['ram'] ?? '' }}</td>
                <td dir="ltr">{{ $r['disk'] ?? '' }}</td>
                <td dir="ltr">{{ $r['traffic'] ?? '' }}</td>
                {{-- ستونِ مکان: شهر یک **انتخاب** است، نه دلیلی برای تکرارِ ردیف.
                     هر شهر یک لینکِ واقعی است، پس بدونِ جاوااسکریپت هم مستقیم به
                     تسویهٔ همان شهر می‌رود؛ با جاوااسکریپت فقط ردیف را به‌روز
                     می‌کند. عمداً `<details>` نیست: ظرفِ جدول اسکرولِ افقی دارد و
                     هر پاپ‌آورِ مطلق داخلش بریده می‌شود. --}}
                <td class="pt-loc">
                  @if(count($picker) > 1)
                  <div class="pt-cities" role="group" aria-label="{{ __('ui.pt_pick_city') }}">
                    @foreach($picker as $pc)
                      @if(! empty($pc['ok']))
                      <a class="pt-c{{ $pc['code'] === ($r['loc_code'] ?? '') ? ' is-on' : '' }}"
                         href="{{ $pc['href'] }}"
                         data-pf="{{ $pc['price_f'] }}"
                         data-min="{{ (int) $pc['irt'] === (int) ($r['price_n'] ?? 0) ? '1' : '0' }}"
                         @if($pc['code'] === ($r['loc_code'] ?? '')) aria-current="true" @endif
                      >{{ $pc['label'] }}</a>
                      @else
                      <span class="pt-c is-off"
                            title="{{ __(($pc['reason'] ?? '') === 'price' ? 'ui.cvb_off_price' : 'ui.cvb_off_stock') }}"
                      >{{ $pc['label'] }}<i>{{ __('ui.pt_city_out') }}</i></span>
                      @endif
                    @endforeach
                  </div>
                  @else
                  {{ $r['city'] ?? '' }}
                  @endif
                </td>
                <td class="pt-price">
                  @if(! empty($r['from']))<span class="pt-from">{{ __('ui.from') }}</span>@endif
                  <b class="pt-price-v">{{ cloud_price((int) ($p['irt'] ?? 0)) }}</b><span>{{ __('ui.mo') }}</span>
                  @if($isMetalPage && !empty($p['setup_irt']))
                    <div class="pt-metal-fee">{{ __('dedicated_gpu.setup') }} <bdi>{{ cloud_price((int) $p['setup_irt']) }}</bdi></div>
                  @endif
                </td>
                <td class="pt-buy">
                  @if($isMetalPage && empty($planHrefs[$i]))
                  <small>{{ $metalCopy['pending'] }}</small>
                  @else
                  <a class="btn btn-primary" href="{{ $planHrefs[$i] ?? $cloudStoreHref }}">{{ __('ui.choose') }}</a>
                  @endif
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <p class="pt-empty" hidden>{{ __('ui.pt_nomatch') }}</p>
      </section>
      @endif
    @endforeach

    <p class="plan-table-count reveal" id="pt-count"
       data-tpl="{{ __('ui.pt_count', ['n' => '__N__']) }}">
      {{ __('ui.pt_count', ['n' => $isFa ? fa_num(count($product['plans'])) : count($product['plans'])]) }}
    </p>
    @else
    {{-- 🔴 حالتِ «هیچ پلنی نیست» هرگز نباید یک بخشِ **خالی** باشد.
         کارفرما گزارش داد `/vps/iran` «نشون نمیده»؛ در این شاخه صفحه با کدِ ۲۰۰
         برمی‌گشت ولی جای پلن‌ها هیچ‌چیز نبود و هیچ‌کجا نمی‌گفت چرا. یک جملهٔ
         صریح، هم به بازدیدکننده می‌گوید چه‌کار کند و هم به ما می‌گوید صفحه
         سالم است و **داده** نیست. --}}
    @if($product['plans'] === [])
    @if($isMetalPage)
    @if($metalCountry !== '')
      <p class="pt-empty">{{ __('dedicated_gpu.quote_pending') }}</p>
    @else
      <div class="loc-strip">
        @foreach(['germany' => 'de', 'finland' => 'fi'] as $marketSlug => $marketCode)
          <a class="loc" href="{{ $metalPrefix }}/dedicated/{{ $marketSlug }}"><svg class="icon" aria-hidden="true"><use href="#i-server"/></svg>{{ lc($related[$marketSlug])['t'] ?? $metalCopy[$marketCode] }}</a>
        @endforeach
      </div>
    @endif
    @elseif($category === 'vps' && $slug === 'international' && isset($product['directory']))
    @include('partials.international-vps-directory', ['directoryCopy' => lc($product['directory'])])
    @else
    <p class="pt-empty reveal">{{ __('ui.hp_no_plans') }}</p>
    @endif
    @else
    {{-- کشور صفحه دارد ولی کاتالوگِ زنده‌اش همین حالا چیزی برای فروش ندارد
         (رایج‌ترین علت: نرخِ روزِ یورو نیامده ⇒ `price_irt = 0` ⇒ ناموجود).
         مشخصات برای مقایسه می‌مانَد، ولی قیمتِ ساختگی نمی‌گذاریم. --}}
    @if(($liveStock ?? null) === false && ! ($product['quote_only'] ?? false))
    <p class="pt-empty reveal">{{ __('ui.hp_stock_out') }}</p>
    @endif
    <div class="plans {{ $storefront ? 'hs-scroll' : '' }} {{ count($product['plans']) === 3 ? 'plans-3' : '' }} {{ count($product['plans']) >= 5 ? 'plans-many' : '' }}" id="plans" @if($storefront) style="--hs-count:{{ max(1,count($product['plans'])) }}" role="region" aria-label="{{ __('hosting-store.choose') }}" tabindex="0" @endif>
      @foreach($product['plans'] as $i => $p)
      @php
        $isContact = $p['contact'] ?? false;
        // خرید داخلی: مستقیم به تسویهٔ همان پکیج در پنل (slug = «محصول-شمارهٔ‌پلن»).
        // هاست → سفارشِ همان پکیج؛ سرورِ مجازی/اختصاصی → فروشگاهِ کنسول با مکانِ
        // همین کشورِ ازپیش‌انتخاب‌شده. هیچ‌کدام دیگر به WHMCSِ بیرونی نمی‌روند.
        // پلنِ زندهٔ ابری لینکِ اختصاصیِ خودش را دارد (مکان + پلن ازپیش‌انتخاب‌شده)
        // تا همان چیزی که این‌جا می‌بیند، سرِ پرداخت هم همان باشد.
        // ⚠️ فقط اگر پکیج واقعاً در کاتالوگ و فعال باشد. وگرنه دکمهٔ خرید
        //    کاربر را بی‌پیام به صفحهٔ اول پرت می‌کرد.
        $orderSlug = $slug.'-'.($i + 1);

        // پلنِ وصل‌شده به پکیجِ واقعی (لایسنس‌ها) لینکِ خریدِ خودش را از
        // کنترلر می‌آورد؛ بقیه همان دو مسیرِ قبلی.
        // ممیزی ۴: «انتخاب» دیگر مستقیم به دیوارِ ورودِ console نمی‌خورد؛
        // اول خلاصهٔ سفارشِ بی‌نشست روی خودِ سایت (قیمت، دوره‌ها، جمعِ کل،
        // ضمانت)، و فقط دکمهٔ پرداختِ آن صفحه به console می‌رود.
        $storeHref = ($p['order_url'] ?? null)
            ?: (($category === 'hosting')
                ? (isset($orderable[$orderSlug]) ? \App\Support\HostingCheckout::summaryLink($orderSlug) : null)
                : (($planHrefs[$i] ?? null) ?: ($cloudStoreHref ?? null)));
      @endphp
      <article class="plan {{ ($p['popular'] ?? false) ? 'popular' : '' }} reveal" style="transition-delay:{{ $i * 80 }}ms">
        @if($p['popular'] ?? false)<span class="pop-badge">{{ __('ui.popular') }}</span>@endif
        <h3>{{ $p['name'] }}</h3>
        <div class="p-price">
          @if($p['quote'] ?? false)
          {{-- دامنه: قیمت به نرخِ روزِ ارز و نامِ خودِ دامنه بستگی دارد، پس
               عددِ ثابت روی این صفحه همیشه غلط است. --}}
          <span class="pr"><b style="font-size:19px">{{ __('ui.dsr_quote_price') }}</b></span>
          @elseif($isContact)
          <span class="pr"><b style="font-size:23px">{{ __('ui.hp_contact_price') }}</b></span>
          @elseif($yearlyOnly)
          <span class="pr"><b>{{ site_price($p) }}</b><span>{{ ($p['min_years'] ?? 1) > 1 ? __('ui.domain_period_years', ['years' => fa_num((string) $p['min_years'])]) : $priceUnit }}</span></span>
          @else
          <span class="pr pr-m"><b>{{ site_price($p) }}</b><span>{{ __('ui.mo') }}</span></span>
          <span class="pr pr-y"><s>{{ site_price($p) }}</s><b>{{ site_price_yearly($p) }}</b><span>{{ __('ui.bill_yearly_note') }}</span></span>
          @endif
        </div>
        <ul>
          @foreach($p['specs'] as $j => $spec)
          <li @if($j === 0) class="hl" @endif><svg class="icon"><use href="#i-check"/></svg>@if(is_array($spec)){{ lc($spec) }}@else<span dir="ltr">{{ $spec }}</span>@endif</li>
          @endforeach
        </ul>
        @if($p['search_btn'] ?? false)
        {{-- دامنه → جستجو. «‎.com» را نمی‌شود خرید، یک **نام** را می‌شود. --}}
        <a class="btn {{ ($p['popular'] ?? false) ? 'btn-primary' : 'btn-glass' }}" href="{{ lroute('domain.search') }}">
          <svg class="icon" style="width:15px;height:15px"><use href="#i-search"/></svg>{{ __('ui.dsr_check_btn') }}
        </a>
        @elseif($storefront && ($isContact || (!$storeHref && !isset($p['route']))))
        <p class="hs-unavailable">{{ __('hosting-store.unavailable') }}</p>
        @elseif($isContact)
        <a class="btn btn-glass" href="tel:{{ $contact['phone_link'] }}" data-growth-cta="consultation" data-growth-placement="plans"><svg class="icon" style="width:15px;height:15px"><use href="#i-phone"/></svg>{{ __('ui.hp_consult') }}</a>
        @elseif(isset($p['route']))
        {{--
          پلنی که مقصدش **داخلِ خودِ سایت** است.

          🔴 بی‌این شاخه، تنها راهِ دادنِ مقصد به یک پلنِ config کلیدِ `url` بود —
          و آن از `whmcs_url()` رد می‌شود، یعنی همیشه به WHMCSِ بیرونی می‌رود.
          برای محصولی که تسویه‌اش در پنلِ خودمان است (نمایندگی دامنه)، آن لینک
          یک بن‌بستِ بی‌صدا می‌سازد: دکمه کار می‌کند، صفحه باز می‌شود، و کاربر
          جایی می‌رسد که این محصول در آن وجود ندارد.
        --}}
        <a class="btn {{ ($p['popular'] ?? false) ? 'btn-primary' : 'btn-glass' }}"
           href="{{ lroute($p['route'][0], $p['route'][1] ?? []) }}">{{ lc($p['cta'] ?? []) ?: __('ui.choose') }}</a>
        @elseif($storeHref)
        <a class="btn {{ ($p['popular'] ?? false) ? 'btn-primary' : 'btn-glass' }}" href="{{ $storeHref }}" @if($storefront) data-hosting-order @endif>{{ $storefront ? __('hosting-store.order', ['plan' => $p['name']]) : __('ui.choose') }}</a>
        @else
        {{-- 🔴 این‌جا قبلاً دو شاخهٔ `buy_url()` بود که به سبدِ WHMCSِ بیرونی
             می‌رفتند. خزندهٔ لینکِ ممیزیِ سوم (مرداد ۱۴۰۵) نشان داد آن مقصد
             **مرده** است: `my.servernet.cloud` اصلاً resolve نمی‌شود و
             `cart.php` روی `my.servernet.ir` به هر درخواستی — حتی بی‌پارامتر —
             ۵۰۰ می‌دهد؛ ۴۴ دکمهٔ «انتخاب» در services/* و cloud/* به آن صفحهٔ
             مرده می‌رفتند. دکمه‌ای که دیده و کلیک می‌شود و می‌شکند بدترین
             کلاسِ خطاست، پس پلنی که مسیرِ خریدِ داخلی ندارد صادقانه «مشاوره»
             می‌گیرد — همان رفتارِ شاخهٔ `contact`. مسیرِ برگشت: اتصالِ پلن به
             پکیجِ واقعی با کلیدِ `product` (نه احیای WHMCS). --}}
        <a class="btn btn-glass" href="tel:{{ $contact['phone_link'] }}" data-growth-cta="consultation" data-growth-placement="plans"><svg class="icon" style="width:15px;height:15px"><use href="#i-phone"/></svg>{{ __('ui.hp_consult') }}</a>
        @endif
      </article>
      @endforeach
    </div>
    @endif{{-- پایانِ «پلن دارد / ندارد» --}}
    @endif{{-- پایانِ «جدول / کارت» --}}
    {{-- نوارِ «در همه‌ی پلن‌ها» شاملِ «تحویل آنی» است؛ محصولی که تحویلش دستی
         است (لایسنس‌ها) با inc_strip=false در config خاموشش می‌کند تا صفحه
         چیزی را قول ندهد که این محصول ندارد. --}}
    @if($product['inc_strip'] ?? true)
    <div class="inc-strip reveal">
      <b>{{ __('ui.hp_inc_title') }}</b>
      <div class="inc-items">
        {{-- hp_inc5 (ضمانتِ ۱۴روزه) فقط برای دسته‌های مشمول — حقوقی/شورا: سرور اختصاصی و لایسنس مشمول نیستند --}}
        @php $incKeys = in_array($category, ['hosting', 'reseller'], true) ? ['hp_inc1', 'hp_inc2', 'hp_inc3', 'hp_inc4', 'hp_inc5', 'hp_inc6'] : ['hp_inc1', 'hp_inc2', 'hp_inc3', 'hp_inc4', 'hp_inc6']; @endphp
        @foreach($incKeys as $inc)
        <span><svg class="icon"><use href="#i-check"/></svg>{{ __('ui.'.$inc) }}</span>
        @endforeach
      </div>
    </div>
    @endif
  </div>
</section>

@if($isMetalPage && $slug !== 'budget')
  @include('partials.robot-auction-teaser', ['marketCountry' => $metalCountry])
@endif

@if($storefront)
  @include('partials.hosting-controls')
@endif
@if($category === 'hosting' && in_array($slug, ['linux', 'wordpress', 'woocommerce', 'python', 'email', 'backup', 'windows'], true))
  @include('partials.order-checks', [
    'orderKind' => $slug === 'windows' ? 'windows' : 'hosting',
    'orderProduct' => lc($product)['t'],
  ])
@endif

@if($countrySeo)
@include('partials.country-selection-guide', ['countrySeo' => $countrySeo])
@endif

{{-- ============ FEATURES ============ --}}
<section class="section" style="padding-top:40px">
  <div class="container">
    <div class="section-head reveal">
      <span class="badge">{{ __('ui.hp_feat_badge') }}</span>
      <h2>{{ __('ui.hp_feat_title', ['name' => lc($product)['t']]) }}</h2>
    </div>
    <div class="why-grid">
      @foreach($features as $i => $f)
      <div class="witem reveal" style="transition-delay:{{ $i * 50 }}ms">
        <div class="wicon"><svg class="icon"><use href="#i-{{ $f['icon'] }}"/></svg></div>
        <div><h4>{{ lc($f)['t'] }}</h4><p>{{ lc($f)['d'] }}</p></div>
      </div>
      @endforeach
    </div>
  </div>
</section>

{{-- ============ راهنمای انتخاب برای محصول پایتون ============ --}}
@if($category === 'hosting' && $slug === 'python')
@include('partials.seo-python-fit')
@endif
@if($category === 'hosting' && is_array($hostingSeo))
@include('partials.hosting-stack-guide', ['copy' => $hostingSeo])
@endif

{{-- ============ BAND (پیشنهاد مرتبط، مثل ایمیل تراکنشی) ============ --}}
@if(isset($product['band']) && !($category === 'hosting' && $slug === 'email'))
@php $band = $product['band']; $bl = lc($band); @endphp
<section class="section" style="padding-top:0">
  <div class="container">
    <div class="hp-band reveal">
      <div class="hp-band-glow"></div>
      <div class="hp-band-main">
        <span class="hp-band-ic"><svg class="icon"><use href="#i-{{ $band['icon'] }}"/></svg></span>
        <div>
          @if(!empty($band['badge_key']))<span class="hp-band-badge">{{ $band['badge_key'] }}</span>@endif
          <h3>{{ $bl['t'] }}</h3>
          <p>{{ $bl['d'] }}</p>
        </div>
      </div>
      <ul class="hp-band-points">
        @foreach($bl['points'] as $pt)<li><svg class="icon"><use href="#i-check"/></svg>{{ $pt }}</li>@endforeach
      </ul>
      <a class="btn btn-primary" href="{{ isset($band['route']) ? lroute($band['route'][0], $band['route'][1] ?? []) : lroute('contact') }}"><span>{{ $bl['cta'] }}</span><svg class="icon dir" style="width:16px;height:16px"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
</section>
@endif

{{-- ============ SIGNATURE (المان اختصاصی هر محصول) ============ --}}
@isset($product['signature'])
@if(! $countrySeo && $product['signature']['type'] !== 'ai-builder')
<section class="section" style="padding-top:0">
  <div class="container">
    @includeIf('partials.sig-'.$product['signature']['type'], ['sig' => $product['signature']])
  </div>
</section>
@endif
@endisset

{{-- ============ HOW TO (اختیاری — محصولی که «شروع کردن»ش چند قدم دارد) ============

  چرا این بلوک ارزش دارد و چرا JSON-LD جدا می‌گیرد:

  یک محصولِ خودسرویس که چهار قدم تا اولین فروش دارد، بزرگ‌ترین ریزشش در همان
  چهار قدم است — بازدیدکننده نمی‌داند از کجا شروع کند و می‌رود. نوشتنِ صریحِ
  قدم‌ها هم آن ریزش را کم می‌کند و هم `HowTo` را واجدِ نتیجهٔ غنیِ گوگل می‌کند.

  ⚠️ هر قدم می‌تواند `route` داشته باشد. لینکِ داخلی این‌جا تزئین نیست: صفحهٔ
  محصول بدونِ لینک به جایی که کار واقعاً انجام می‌شود، یک بن‌بستِ سئویی است.
--}}
@isset($product['howto'])
@php
  $howto = $product['howto'];
  $sdHowto = ['name' => lc($howto)['t'], 'step' => []];

  foreach ($howto['steps'] as $iStep => $st) {
      $sdHowto['step'][] = array_filter([
          '@type'    => 'HowToStep',
          'position' => $iStep + 1,
          'name'     => lc($st)['t'],
          'text'     => lc($st)['d'],
          'url'      => isset($st['route']) ? lroute($st['route'][0], $st['route'][1] ?? []) : null,
      ]);
  }
@endphp
<script type="application/ld+json">{!! schema_ld($sdHowto, 'HowTo') !!}</script>
<section class="section" id="howto" style="padding-top:10px;padding-bottom:20px">
  <div class="container">
    <div class="section-head reveal">
      <span class="badge">{{ lc($howto)['badge'] }}</span>
      <h2>{{ lc($howto)['t'] }}</h2>
      @isset($howto['fa']['d'])<p>{{ lc($howto)['d'] }}</p>@endisset
    </div>
    <ol class="howto-steps reveal">
      @foreach($howto['steps'] as $iStep => $st)
      <li class="howto-step">
        <span class="howto-n">{{ app()->getLocale() === 'fa' ? fa_num((string) ($iStep + 1)) : $iStep + 1 }}</span>
        <div>
          <b>{{ lc($st)['t'] }}</b>
          <p>{{ lc($st)['d'] }}</p>
          @isset($st['route'])
          <a href="{{ lroute($st['route'][0], $st['route'][1] ?? []) }}">{{ lc($st['cta'] ?? []) ?: __('ui.choose') }}</a>
          @endisset
        </div>
      </li>
      @endforeach
    </ol>
  </div>
</section>
@endisset

@if(! $countrySeo)
{{-- ============ INFRASTRUCTURE ============ --}}
@if($product['show_infra'] ?? true)
<section class="section" style="padding-top:30px;padding-bottom:40px">
  <div class="container">
    <div class="infra-panel reveal">
      <div class="infra-head">
        <span class="badge">{{ __('ui.hp_infra_badge') }}</span>
        <h2>{{ __('ui.hp_infra_title') }}</h2>
        <p>{{ __('ui.hp_infra_sub') }}</p>
      </div>
      <div class="infra-stats">
        <div class="istat"><b>Tier III+</b><span>{{ __('ui.hp_infra1') }}</span></div>
        <div class="istat"><b>NVMe RAID-10</b><span>{{ __('ui.hp_infra2') }}</span></div>
        <div class="istat"><b>{{ $isFa ? fa_num('99.9') : '99.9' }}%</b><span>{{ __('ui.hp_infra3') }}</span></div>
        <div class="istat"><b>Anti-DDoS</b><span>{{ __('ui.hp_infra4') }}</span></div>
      </div>
    </div>
  </div>
</section>
@endif

@endif

{{-- ============ FAQ ============ --}}
<section class="section" id="faq" style="padding-top:40px">
  <div class="container">
    <div class="section-head reveal">
      <span class="badge">{{ __('ui.faq_badge') }}</span>
      <h2>{{ __('ui.faq_title') }}</h2>
    </div>
    <div class="faq-list reveal">
      @foreach($faqs as $f)
      <details class="faq">
        <summary>{{ lc($f)['q'] }}<svg class="icon"><use href="#i-plus"/></svg></summary>
        <div class="body">{{ lc($f)['a'] }}</div>
      </details>
      @endforeach
    </div>
  </div>
</section>

{{-- نسخهٔ خارج از ایران / سایر مکان‌های ابری — ممیزی ۶ (سئو): «از /vps/iran و
     /hosting/* به de-dedicated، nl-shared… با انکرِ توصیفی». فقط خطوطِ سرور. --}}
@if(!$isMetalPage && in_array($category, ['vps', 'dedicated', 'cloud'], true))
@include('partials.cloud-locations-links', ['clHeading' => __('ui.cl_other_locations')])
@endif

{{-- ============ راهنماهای بلاگ (پل محصول→بلاگ — ممیزی ۳) ============ --}}
@if(($category === 'cloud' && $slug === 'n8n') || ($category === 'hosting' && $slug === 'python'))
@include('partials.growth-guides', ['growthPage' => $slug])
@endif
@if($category === 'vps' && $slug === 'gpu')
@include('partials.growth-guides', ['growthPage' => 'gpu-vps'])
@endif
@include('partials.product-guides', ['guidesCat' => config('blog.product_guides.'.$category), 'guidesSeed' => $category.'/'.$slug])

{{-- ============ RELATED ============ --}}
<section class="section" style="padding-top:0;padding-bottom:70px">
  <div class="container">
    <div class="section-head reveal" style="margin-bottom:36px">
      <h2 style="font-size:27px">{{ __('ui.hp_related_title') }}</h2>
    </div>
    <div class="loc-strip reveal">
      {{-- «سرور مجازی ساعتی» روتِ صریح دارد نه ورودیِ config، پس در `$related`
           نمی‌آید؛ ولی هر صفحهٔ VPS باید به آن لینک دهد — هم برای خریدارِ
           «فقط چند ساعت می‌خواهم»، هم برای اینکه لنگرِ دقیقِ کلیدواژه از همهٔ
           صفحاتِ هم‌خانواده به صفحهٔ فرود برسد. --}}
      @if($category === 'vps')
      <a class="loc" href="{{ lroute('vps.hourly') }}"><svg class="icon"><use href="#i-clock"/></svg>{{ __('ui.hv_badge') }}</a>
      @endif
      @foreach($related as $rSlug => $r)
      @continue($isMetalPage && $metalCountry === '' && in_array($rSlug, ['germany', 'finland'], true))
      @php $relatedHref = $category === 'hosting' ? lroute('hosting', $rSlug) : lroute('catalog', ['category' => $category, 'slug' => $rSlug]); @endphp
      @if(\App\Services\Customer\IranSalesVisibility::allowsUrl($relatedHref))
      <a class="loc" href="{{ $relatedHref }}"><svg class="icon"><use href="#i-{{ $r['icon'] }}"/></svg>{{ lc($r)['t'] }}</a>
      @endif
      @endforeach
    </div>
  </div>
</section>

{{-- ============ CTA + CONTACT ============ --}}
<section class="cta-wrap reveal" id="contact">
  <div class="cta">
    <h2>{{ __('ui.cta_title') }}</h2>
    <p>{{ __('ui.cta_sub') }}</p>
    <a class="btn btn-primary" href="#pricing"><span>{{ __('ui.hero_cta1') }}</span><svg class="icon dir" style="width:17px;height:17px"><use href="#i-arrow"/></svg></a>
    <div class="cta-contacts">
      <a href="tel:{{ $contact['phone_link'] }}" data-growth-cta="consultation" data-growth-placement="contact"><svg class="icon"><use href="#i-phone"/></svg>{{ $contact['phone'] }}</a>
      <a href="mailto:{{ $contact['email'] }}" data-growth-cta="consultation" data-growth-placement="contact"><svg class="icon"><use href="#i-mail"/></svg>{{ $contact['email'] }}</a>
      <a href="https://wa.me/{{ $contact['whatsapp'] }}" target="_blank" rel="noopener" data-growth-cta="consultation" data-growth-placement="contact"><svg class="icon"><use href="#i-message"/></svg>WhatsApp</a>
    </div>
  </div>
</section>

@endif

{{-- رویدادِ product_page_view (ممیزی ۶ — رشد): از مرورگر، چون صفحهٔ HIT به PHP
     نمی‌رسد. هیچ دادهٔ شخصی؛ فقط sku/خطِ محصول/دسته‌ی Referer. --}}
@php $ppvCfg = ['u' => lroute('api.funnel'), 'sku' => $slug, 'line' => $category]; @endphp
<script>
(function () {
  var c = @json($ppvCfg);
  try {
    var m = document.querySelector('meta[name="csrf-token"]');
    var ref = /\/blog\//.test(document.referrer) ? 'blog' : (document.referrer ? (document.referrer.indexOf(location.host) > -1 ? 'site' : 'external') : 'direct');
    var b = new Blob([JSON.stringify({ event: 'product_page_view', sku: c.sku, product_line: c.line, ref: ref, _token: m ? m.content : '' })], { type: 'application/json' });
    if (navigator.sendBeacon) { navigator.sendBeacon(c.u, b); }
    if (window.ServerNetAnalytics) { window.ServerNetAnalytics.trackFunnel('product_page_view', {sku:c.sku,product_line:c.line,ref:ref}); }
  } catch (e) {}
})();
</script>
@if(($category === 'hosting' && $slug === 'python') || ($category === 'cloud' && $slug === 'n8n') || ($category === 'vps' && $slug === 'gpu'))
@include('partials.growth-cta')
@endif
@if($storefront ?? false)</div>@endif
@endsection

