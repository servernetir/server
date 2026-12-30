{{--
  صفحهٔ فرودِ «سرور مجازی ساعتی» — /vps/hourly (fa / en / tr).

  نقشِ سئویی: تنها صفحه‌ای که برای کلیدواژهٔ «سرور مجازی ساعتی» و مشتقاتش
  («سرور ساعتی ایران»، «خرید سرور ساعتی») رتبه می‌گیرد. ساختارش عمداً
  پرسش‌محور است (تیترها همان سؤال‌هایی‌اند که کاربر واقعاً می‌پرسد) و هر بخش با
  یک پاسخِ مستقیم شروع می‌شود تا موتورهای پاسخ (AI Overview، Perplexity،
  ChatGPT) بتوانند قطعهٔ خودبسنده استخراج کنند.

  ⚠️ هیچ عددی در این ویو ساخته نمی‌شود؛ همه از HourlyVpsController می‌آید که
     خودش از CloudPlan می‌خواند. عددِ سخت‌کد این‌جا = قیمتِ دروغ در آیندهٔ نزدیک.
  ⚠️ نخستین بستهٔ در-جریان `.section` است (نه `.hero`) تا جبرانِ هدر را از
     `#main` بگیرد و دو بار جبران نکند (FixedHeaderOffsetTest).
  ⚠️ استایل درجاست با پیشوندِ `hv-` — site.css مرزِ agentِ دیگری است و کلاسِ
     نبود، بی‌خطا بی‌استایل رندر می‌شود.
--}}
@extends('layouts.site')

@php
  $hvUx = trans('hourly');
  $hvLive = $hvUx['live'];
  $hvN = count($countries);
  $hvNLabel = $isFa ? fa_num($hvN) : (string) $hvN;
  $hvHours = $isFa ? fa_num($minHours) : (string) $minHours;

  $hvMetaD = $fromHourly
      ? __('ui.hv_meta_d', ['price' => $fromHourly, 'n' => $hvNLabel])
      : __('ui.hv_meta_d_nop');

  // جای‌نگهدارهای مشترک — لاراول `:key` را جایگزین می‌کند
  $hvRep = ['hours' => $hvHours, 'min' => $minStart ?? ''];
  $hvStep1 = $minStart ? __('ui.hv_step1_d', $hvRep) : __('ui.hv_step1_d_nop', $hvRep);
  $hvFaq2 = $minStart ? __('ui.hv_faq2_a', $hvRep) : __('ui.hv_faq2_a_nop', $hvRep);
  $hvFaq5 = $irCities ? __('ui.hv_faq5_a', ['cities' => implode($isFa ? '، ' : ', ', $irCities)]) : __('ui.hv_faq5_a_nop');

  $hvFaq = [
      ['q' => __('ui.hv_faq1_q'), 'a' => __('ui.hv_faq1_a')],
      ['q' => __('ui.hv_faq2_q'), 'a' => $hvFaq2],
      ['q' => __('ui.hv_faq3_q'), 'a' => __('ui.hv_faq3_a', ['hours' => $isFa ? fa_num(\App\Services\Cloud\HourlyHold::GRACE_HOURS) : (string) \App\Services\Cloud\HourlyHold::GRACE_HOURS] + $hvRep)],
      ['q' => __('ui.hv_faq4_q'), 'a' => __('ui.hv_faq4_a')],
      ['q' => __('ui.hv_faq5_q'), 'a' => $hvFaq5],
      ['q' => __('ui.hv_faq6_q'), 'a' => __('ui.hv_faq6_a')],
      ['q' => __('ui.hv_faq7_q'), 'a' => __('ui.hv_faq7_a')],
      ['q' => __('ui.hv_faq8_q'), 'a' => __('ui.hv_faq8_a')],
  ];

  $hvFaq = array_merge($hvFaq, $hvUx['faq']);

  // پرسش‌های داده‌محور برای موتورهای پاسخ: «ارزان‌ترین کجاست؟» از همان نرخ‌های
  // جدول ساخته می‌شود؛ پرسشِ ترافیک فقط وقتی هست که پلنِ حجم‌نامحدود واقعاً هست.
  $hvCheapest = collect($countries)->sortBy('hourly_raw')->first();
  if ($hvCheapest && $hvCheapest['hourly'] !== '') {
      $hvFaq[] = ['q' => $hvLive['cheapest_q'], 'a' => __('hourly.live.cheapest_a', ['country' => $hvCheapest['label'], 'price' => $hvCheapest['hourly']])];
  }
  if (collect($vpsRows)->contains(fn ($r) => ! empty($r['unmetered']))) {
      $hvFaq[] = ['q' => $hvLive['traffic_q'], 'a' => $hvLive['traffic_a']];
  }


  $hvSteps = [
      ['t' => __('ui.hv_step1_t'), 'd' => $hvStep1],
      ['t' => __('ui.hv_step2_t'), 'd' => __('ui.hv_step2_d')],
      ['t' => __('ui.hv_step3_t'), 'd' => __('ui.hv_step3_d')],
      ['t' => __('ui.hv_step4_t'), 'd' => __('ui.hv_step4_d')],
  ];

  $hvUses = [
      ['i' => 'check',  't' => __('ui.hv_use1_t'), 'd' => __('ui.hv_use1_d')],
      ['i' => 'cpu',    't' => __('ui.hv_use2_t'), 'd' => __('ui.hv_use2_d')],
      ['i' => 'cloud',  't' => __('ui.hv_use3_t'), 'd' => __('ui.hv_use3_d')],
      ['i' => 'globe',  't' => __('ui.hv_use4_t'), 'd' => __('ui.hv_use4_d')],
      ['i' => 'arrow',  't' => __('ui.hv_use5_t'), 'd' => __('ui.hv_use5_d')],
      ['i' => 'db',     't' => __('ui.hv_use6_t'), 'd' => __('ui.hv_use6_d')],
  ];

  $hvVsRows = [
      [__('ui.hv_vs_r1'), __('ui.hv_vs_r1_h'), __('ui.hv_vs_r1_m')],
      [__('ui.hv_vs_r2'), __('ui.hv_vs_r2_h', $hvRep), __('ui.hv_vs_r2_m')],
      [__('ui.hv_vs_r3'), __('ui.hv_vs_r3_h'), __('ui.hv_vs_r3_m')],
      [__('ui.hv_vs_r4'), __('ui.hv_vs_r4_h'), __('ui.hv_vs_r4_m')],
      [__('ui.hv_vs_r5'), __('ui.hv_vs_r5_h'), __('ui.hv_vs_r5_m')],
  ];

  /*
  | دادهٔ ساختاریافته.
  |
  | Service + Offer با UnitPriceSpecification (unitCode HUR = ساعت) تا موتور
  | جست‌وجو و مدل‌های زبانی بفهمند این قیمت **ساعتی** است، نه ماهانه. IRR یعنی
  | ریال، پس عددِ تومانی ×۱۰ می‌شود (همان قاعدهٔ hosting.blade). بدونِ قیمتِ ارزی
  | روی en/tr، اصلاً Offer ساخته نمی‌شود — نشانه‌گذاریِ نبود از غلط بهتر است.
  */
  $hvCur = $isFa ? 'IRR' : 'EUR';
  $hvOffers = [];
  foreach ($featured as $hvF) {
      $hvRaw = $hvF['ld_price'] ?? null;
      if ($hvRaw === null || $hvRaw <= 0) {
          continue;
      }
      $hvOffers[] = [
          '@type' => 'Offer',
          'name' => $hvF['name'].' — '.$hvF['city'],
          'priceCurrency' => $hvCur,
          'price' => $hvRaw,
          'priceSpecification' => [
              '@type' => 'UnitPriceSpecification',
              'price' => $hvRaw,
              'priceCurrency' => $hvCur,
              'unitCode' => 'HUR',
              'unitText' => $isFa ? 'ساعت' : 'hour',
          ],
          'availability' => 'https://schema.org/InStock',
          'url' => $hvF['buy_url'],
      ];
  }
  $hvService = [
      'name' => __('ui.hv_badge'),
      'description' => $hvMetaD,
      'url' => url()->current(),
      'serviceType' => __('ui.hv_badge'),
      'provider' => ['@'.'id' => rtrim((string) config('app.url'), '/').'/#organization'],
      'offers' => $hvOffers,
  ];

  // کاتالوگِ کشورها: برای هر کشور یک AggregateOffer (کمترین/بیشترین نرخِ ساعتی و
  // تعدادِ پلن) با لینکِ صفحهٔ همان کشور — پاسخِ «سرور ساعتی کدام کشورها؟» برای
  // موتورهای جست‌وجو و مدل‌های زبانی، از همان اعدادِ جدولِ صفحه.
  $hvCatalog = [];
  foreach ($countries as $hvC) {
      if (($hvC['ld_low'] ?? null) === null) {
          continue;
      }
      $hvCatalog[] = [
          '@type' => 'AggregateOffer',
          'name' => __('ui.hv_badge').' '.$hvC['label'],
          'areaServed' => ['@type' => 'Country', 'name' => $hvC['label']],
          'priceCurrency' => $hvCur,
          'lowPrice' => $hvC['ld_low'],
          'highPrice' => $hvC['ld_high'],
          'offerCount' => (int) $hvC['plans'],
          'priceSpecification' => ['@type' => 'UnitPriceSpecification', 'price' => $hvC['ld_low'], 'priceCurrency' => $hvCur, 'unitCode' => 'HUR', 'unitText' => $isFa ? 'ساعت' : 'hour'],
          'url' => $hvC['url'] ?: url()->current(),
      ];
  }
  if ($hvCatalog) {
      $hvService['areaServed'] = array_map(fn ($c) => $c['areaServed'], $hvCatalog);
      $hvService['hasOfferCatalog'] = [
          '@type' => 'OfferCatalog',
          'name' => __('ui.hv_rates_t'),
          'numberOfItems' => count($hvCatalog),
          'itemListElement' => $hvCatalog,
      ];
  }
  $hvFaqLd = [];
  foreach ($hvFaq as $hvQ) {
      $hvFaqLd[] = ['@type' => 'Question', 'name' => $hvQ['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $hvQ['a']]];
  }
  $hvCrumbs = ['itemListElement' => [
      ['@type' => 'ListItem', 'position' => 1, 'name' => __('ui.brand'), 'item' => $homeUrl],
      ['@type' => 'ListItem', 'position' => 2, 'name' => __('ui.f_p2'), 'item' => $cloudUrl],
      ['@type' => 'ListItem', 'position' => 3, 'name' => __('ui.hv_badge'), 'item' => url()->current()],
  ]];
  $hvHowLd = ['name' => __('ui.hv_how_t'), 'step' => []];
  foreach ($hvSteps as $hvI => $hvS) {
      $hvHowLd['step'][] = ['@type' => 'HowToStep', 'position' => $hvI + 1, 'name' => $hvS['t'], 'text' => $hvS['d']];
  }
@endphp

@php
    $intlPurchase = in_array(app()->getLocale(), ['en','tr','ru','fr','ar','az'], true);
@endphp
@section('title', $intlPurchase ? __('crypto-vps.hourly_title') : (__('ui.hv_meta_t')))
@section('description', $intlPurchase && app()->getLocale() !== 'en' ? __('crypto-vps.hourly_description') : ($hvMetaD))

@section('content')

<script type="application/ld+json">{!! schema_ld($hvService, 'Service') !!}</script>
<script type="application/ld+json">{!! schema_ld(['mainEntity' => $hvFaqLd], 'FAQPage') !!}</script>
<script type="application/ld+json">{!! schema_ld($hvCrumbs, 'BreadcrumbList') !!}</script>
<script type="application/ld+json">{!! schema_ld($hvHowLd, 'HowTo') !!}</script>

{{-- ═══════════ سرتیتر ═══════════ --}}
<section class="section hv-top">
  <div class="container">
    <nav class="hv-crumbs" aria-label="breadcrumb">
      <a href="{{ $homeUrl }}">{{ __('ui.brand') }}</a>
      <span aria-hidden="true">/</span>
      <a href="{{ $cloudUrl }}">{{ __('ui.f_p2') }}</a>
      <span aria-hidden="true">/</span>
      <span>{{ __('ui.hv_badge') }}</span>
    </nav>

    <div class="hv-hero">
    @include('partials.atlas-product-horizon')
    <div class="hv-head">
      <span class="badge reveal"><span class="pulse"></span><span>{{ __('ui.hv_badge') }}</span></span>
      <h1 class="reveal" style="transition-delay:.08s">{{ __('ui.hv_h1') }} <span class="grad">{{ __('ui.hv_h1_g') }}</span></h1>
      {{-- پاسخِ مستقیم در ۴۰–۶۰ کلمهٔ اول: همین پاراگراف است که نقل می‌شود --}}
      <p class="lead reveal" style="transition-delay:.16s">{{ __('ui.hv_lead') }}</p>
      @if($intlPurchase)
        @include('partials.international-purchase', ['purchaseKind' => 'hourly'])
      @endif

      <div class="hv-pills reveal" style="transition-delay:.22s">
        @if($fromHourly)
          <span class="hv-pill hv-pill-p">{{ __('ui.from') }} <b>{{ $fromHourly }}</b> {{ __('ui.hv_per_hour') }}</span>
        @endif
        <span class="hv-pill">{{ __('ui.hv_pill_deliver') }}</span>
        <span class="hv-pill">{{ __('ui.hv_pill_nocommit') }}</span>
        @if($hvN > 0)
          <span class="hv-pill">{{ $irCities ? __('ui.hv_pill_iran').' · ' : '' }}{{ __('ui.hv_pill_countries', ['n' => $hvNLabel]) }}</span>
        @endif
      </div>

      <div class="hero-ctas reveal" style="transition-delay:.28s">
        <a class="btn btn-primary" href="{{ $store ? '#store' : $storeUrl }}" @if(! $store) rel="nofollow" @endif><span>{{ __('ui.hv_cta_order') }}</span><svg class="icon dir" style="width:17px;height:17px"><use href="#i-arrow"/></svg></a>
        <a class="btn btn-glass" href="#hourly-calculator">{{ $hvUx['jump_calc'] }}</a>
      </div>
    </div>
    </div>

    @if($store)
    @php
      $hvSel = $store[0];
      $hvSelCity = $hvSel['cities'][0];
      $hvSelPlan = $hvSelCity['plans'][0];
      $hvMinor = fn ($n) => $isFa ? fa_num(number_format($n)).' تومان' : '€'.number_format($n / 100, 2);
      $hvRegions = collect($store)->pluck('region')->unique()->values();
      $hvGlobeNodes = collect($store)->mapWithKeys(fn ($c) => [$c['iso'] => ['label' => $c['label'], 'url' => $c['url'] ?: '#rates']])->all();
      $hvStoreCfg = ['locale' => app()->getLocale(), 'minor' => $isFa ? 1 : 100, 'minHours' => $minHours, 'countries' => $store,
          'text' => ['per_hour' => __('ui.hv_per_hour'), 'from' => __('ui.from'), 'hours' => $hvLive['m_hours'], 'days' => $hvLive['m_days'],
              'country_link' => __('vps-guide.country_link'), 'no_match' => $hvUx['no_country']]];
    @endphp
    {{-- ═══ فروشگاهِ ساعتی: لیستِ کشورها (لینکِ واقعی به صفحهٔ هر کشور)، کره و برگهٔ زنده.
         انتخابِ کشور/شهر/اندازه بی‌درنگ است و صفحه را دوباره بارگذاری نمی‌کند؛ بی‌جاوااسکریپت
         هم لیست، لینک‌ها و دکمه‌های سفارشِ ارزان‌ترین پلن کار می‌کنند. کلاسِ sn-product-stage
         همان قابِ صحنهٔ محصول است. ═══ --}}
    <div class="sn-product-stage hv-store" id="store" data-sn-region-group data-hv-store data-sn-selected="{{ $hvSel['iso'] }}" data-sn-nodes="{{ json_encode($hvGlobeNodes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">
      <div class="hv-store-h">
        <span class="hv-store-eyebrow"><span class="hv-live-dot" aria-hidden="true"></span>{{ $hvLive['store_eyebrow'] }}</span>
        <h2>{{ $hvLive['store_title'] }}</h2>
        {{-- تازگیِ قیمت برای کاربر و موتورهای پاسخ: همان لحظهٔ ساختِ صفحه از کاتالوگ --}}
        <p class="hv-store-upd"><time datetime="{{ now()->toIso8601String() }}">{{ __('hourly.live.store_updated', ['date' => sdate(now(), true)]) }}</time></p>
      </div>
      <div class="hv-store-grid">
        <div class="hv-store-list">
          <input type="search" autocomplete="off" class="hv-store-search" placeholder="{{ $hvLive['store_search'] }}" aria-label="{{ $hvLive['store_search'] }}" data-hv-store-search data-hourly-enhance hidden>
          <div class="hv-regions" role="group" aria-label="{{ $hvLive['store_eyebrow'] }}" data-hourly-enhance hidden>
            <button type="button" data-hv-region="" aria-pressed="true">{{ $hvLive['region_all'] }}</button>
            @foreach($hvRegions as $hvR)<button type="button" data-hv-region="{{ $hvR }}" aria-pressed="false">{{ $hvLive['region_'.$hvR] }}</button>@endforeach
          </div>
          <ul class="hv-nats" data-hv-nats>
            @foreach($store as $c)
              <li data-hv-region-of="{{ $c['region'] }}" data-hv-q="{{ $c['label'] }} {{ $c['iso'] }} {{ collect($c['cities'])->pluck('label')->implode(' ') }}">
                {{-- ردیف دکمه است (انتخابِ بی‌درنگ، چرخشِ کره)؛ لینکِ صفحهٔ کشور جداست تا کلیک هرگز صفحه را عوض نکند --}}
                <button type="button" class="hv-nat" data-hv-nat="{{ $c['iso'] }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                  @include('partials.flag', ['flagSrc' => $c['flag_svg'], 'flagSize' => 26])
                  <span class="hv-nat-t"><b>{{ $c['label'] }}</b><small>{{ $c['iso'] }}@if(count($c['cities']) > 1) · {{ __('hourly.live.cities_n', ['n' => $isFa ? fa_num(count($c['cities'])) : count($c['cities'])]) }}@endif</small></span>
                  <span class="hv-nat-p"><small>{{ __('ui.from') }}</small> <b>{{ $c['from'] }}</b> <small>{{ __('ui.hv_per_hour') }}</small></span>
                </button>
                @if($c['url'])<a class="hv-nat-go" href="{{ $c['url'] }}" title="{{ __('vps-guide.country_link', ['country' => $c['label']]) }}"><span class="hv-sr">{{ __('vps-guide.country_link', ['country' => $c['label']]) }}</span><svg class="icon dir" aria-hidden="true"><use href="#i-arrow"/></svg></a>@endif
              </li>
            @endforeach
          </ul>
          <p class="hv-nats-empty" data-hv-nats-empty hidden>{{ $hvUx['no_country'] }}</p>
        </div>

        <div class="hv-store-globe">
          @include('partials.atlas-home-globe', ['atlasRouteCountries' => array_keys($hvGlobeNodes), 'atlasDefault' => $hvSel['iso']])
          {{-- عنصرهایی که کرهٔ مشترک هنگامِ کلیک روی نقطه پر می‌کند --}}
          <p class="hv-globe-cap"><strong data-sn-region-label>{{ $hvSel['label'] }}</strong> <span data-sn-region-description>{{ $hvSelCity['label'] }}</span> <a data-sn-region-link href="{{ $hvSel['url'] ?: '#rates' }}" data-hv-link>{{ __('vps-guide.country_link', ['country' => $hvSel['label']]) }}</a></p>
        </div>

        <aside class="hv-slip" aria-live="polite" data-hv-slip>
          <header><b>{{ $hvLive['slip_title'] }}</b><span class="hv-slip-live"><span class="hv-live-dot" aria-hidden="true"></span>{{ $hvLive['slip_live'] }}</span></header>
          <div class="hv-slip-country"><img data-hv-s-flag src="{{ $hvSel['flag'] }}" width="34" height="34" alt="" aria-hidden="true" decoding="async"><div><b data-hv-s-country>{{ $hvSel['label'] }}</b><small data-hv-s-city>{{ $hvSelCity['label'] }}</small></div></div>
          <div class="hv-slip-row" data-hv-cities-wrap @if(count($hvSel['cities']) < 2) hidden @endif><span>{{ $hvLive['slip_city'] }}</span><div class="hv-chips" data-hv-cities>@foreach($hvSel['cities'] as $i => $city)<button type="button" data-hv-city="{{ $i }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}">{{ $city['label'] }}</button>@endforeach</div></div>
          <div class="hv-slip-row"><span>{{ $hvLive['slip_size'] }}</span><div class="hv-chips hv-sizes" data-hv-sizes>@foreach($hvSelCity['plans'] as $i => $p)<button type="button" data-hv-size="{{ $i }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"><b dir="ltr">{{ $p['cpu'] }} vCPU · {{ $p['ram'] }}</b><small>{{ $hvMinor($p['hourly']) }}</small></button>@endforeach</div></div>
          <p class="hv-slip-spec" data-hv-spec><span dir="ltr">{{ $hvSelPlan['name'] }}</span> · <span dir="ltr">{{ $hvSelPlan['disk'] }}</span> · {{ $hvSelPlan['traffic'] }}</p>
          <div class="hv-slip-price"><b data-hv-s-price>{{ $hvMinor($hvSelPlan['hourly']) }}</b><span>{{ __('ui.hv_per_hour') }}</span></div>
          <dl class="hv-meter" aria-label="{{ $hvLive['slip_meter'] }}">
            <dt>@if(app()->isLocale('en') && empty($marketLocale))Estimated cost at <span data-hv-m="1">{{ $hvMinor($hvSelPlan['hourly']) }}</span> per hour @else{{ $hvLive['slip_meter'] }}@endif</dt>
            @foreach([24, 168] as $h)<div><span>{{ $h < 168 ? __('hourly.live.m_hours', ['n' => $isFa ? fa_num($h) : $h]) : __('hourly.live.m_days', ['n' => $isFa ? fa_num($h / 24) : $h / 24]) }}</span><b data-hv-m="{{ $h }}">{{ $hvMinor($hvSelPlan['hourly'] * $h) }}</b></div>@endforeach
          </dl>
          <ul class="hv-slip-meta">
            <li><span>@if(app()->isLocale('en') && empty($marketLocale))Starting balance ({{ $minHours }} {{ $minHours == 1 ? 'hour' : 'hours' }})@else{{ __('hourly.live.slip_start', ['hours' => $hvHours]) }}@endif</span><b data-hv-s-start>{{ $hvMinor($hvSelPlan['hourly'] * $minHours) }}</b></li>
            <li><span>{{ $hvLive['slip_monthly'] }}</span><b data-hv-s-monthly>{{ $hvMinor($hvSelPlan['monthly']) }}</b></li>
          </ul>
          @if(app()->isLocale('en') && empty($marketLocale))
            <p class="hv-slip-spec" data-hourly-cost-note>One day uses 24 hours and a week uses 168. The starting balance counts toward usage. Delete the VPS to stop hourly charges.</p>
          @endif
          @if($intlPurchase && isset(\App\Http\Controllers\CryptoVpsController::alternates()[app()->getLocale()]))
            <div class="hv-slip-spec" data-crypto-cost>{{ __('crypto-vps.hourly_short') }}
              <a style="color:inherit;text-decoration:underline;text-underline-offset:3px" href="{{ route(app()->getLocale().'.vps.crypto') }}">{{ __('crypto-vps.buy') }}</a>
            </div>
          @endif
          <div class="hv-panel-cta">
            <a class="hv-buy" data-hv-buy href="{{ $hvSelPlan['buy'] }}" rel="nofollow">{{ __('vps-catalog.order_hourly') }}</a>
            <a class="hv-buy hv-buy-alt" data-hv-buy-monthly href="{{ $hvSelPlan['buy_monthly'] }}" rel="nofollow">{{ __('vps-catalog.order_monthly') }}</a>
          </div>
        </aside>
      </div>
      <script type="application/json" id="hourly-store-config">{!! json_encode($hvStoreCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    </div>
    {{-- نوارِ ثابتِ موبایل: قیمتِ همین ساعت و دکمهٔ سفارش، وقتی برگه از دید خارج شد --}}
    <div class="hv-bar" data-hv-bar hidden>
      <img data-hv-bar-flag src="{{ $hvSel['flag'] }}" width="26" height="26" alt="" aria-hidden="true" decoding="async">
      <div><b data-hv-bar-name>{{ $hvSel['label'] }} · {{ $hvSelCity['label'] }}</b><small><span data-hv-bar-price>{{ $hvMinor($hvSelPlan['hourly']) }}</span> {{ __('ui.hv_per_hour') }}</small></div>
      <a class="hv-buy" data-hv-bar-buy href="{{ $hvSelPlan['buy'] }}" rel="nofollow">{{ __('vps-catalog.order_hourly') }}</a>
    </div>
    @else
    @include('partials.atlas-product-stage', ['atlasStage'=>'vps'])
    @endif
  </div>
</section>

<nav class="hv-jump container" aria-label="{{ $hvUx['jump'] }}">
  @if($store)<a href="#store">{{ $hvLive['store_eyebrow'] }}</a>@endif
  <a href="#hourly-calculator">{{ $hvUx['jump_calc'] }}</a>
  <a href="#plans">{{ $hvUx['jump_plans'] }}</a>
  <a href="#rates">{{ $hvUx['jump_rates'] }}</a>
  <a href="#countries">{{ lc(['fa' => 'کشورها', 'en' => 'Countries', 'tr' => 'Ülkeler', 'ru' => 'Страны', 'az' => 'Ölkələr', 'fr' => 'Pays', 'ar' => 'الدول']) }}</a>
  <a href="#buying-guide">{{ $hvUx['jump_guide'] }}</a>
  <a href="#linux-hourly-guide">{{ lc(['fa' => 'راهنمای لینوکس و SSH', 'en' => 'Linux and SSH guide', 'tr' => 'Linux ve SSH rehberi', 'ru' => 'Руководство по Linux и SSH', 'az' => 'Linux və SSH bələdçisi', 'fr' => 'Guide Linux et SSH', 'ar' => 'دليل Linux وSSH']) }}</a>
  <a href="#faq">{{ $hvUx['jump_faq'] }}</a>
</nav>
@include('partials.hourly-calculator')
@include('partials.compute-links', ['showServices' => false])

{{-- ═══════════ چطور کار می‌کند ═══════════ --}}
<section class="section hv-sec" id="how">
  <div class="container">
    <div class="hv-sec-h">
      <h2>{{ __('ui.hv_how_t') }}</h2>
      <p>{{ __('ui.hv_how_d') }}</p>
    </div>
    <ol class="hv-steps">
      @foreach($hvSteps as $i => $s)
        <li class="hv-step reveal" style="transition-delay:{{ $i * 60 }}ms">
          <span class="hv-step-n">{{ $isFa ? fa_num($i + 1) : $i + 1 }}</span>
          <h3>{{ $s['t'] }}</h3>
          <p>{{ $s['d'] }}</p>
        </li>
      @endforeach
    </ol>
  </div>
</section>

{{-- ═══════════ نمونه پلن‌ها ═══════════ --}}
@if($featured)
<section class="section hv-sec" id="plans">
  <div class="container">
    <div class="hv-sec-h">
      <h2>{{ __('ui.hv_featured_t') }}</h2>
      <p>{{ __('ui.hv_featured_d') }}</p>
    </div>
    <div class="hv-filter" data-hourly-enhance hidden>
      <label for="hourly-country">{{ $hvUx['country'] }}<select id="hourly-country"><option value="">{{ $hvUx['all'] }}</option>@foreach(collect($featured)->unique('iso') as $f)<option value="{{ $f['iso'] }}">{{ $f['country'] }}</option>@endforeach</select></label>
      <label for="hourly-ram">{{ $hvUx['ram'] }}<select id="hourly-ram"><option value="0">{{ $hvUx['all'] }}</option>@foreach([2, 4, 8] as $ram)<option value="{{ $ram * 1024 }}">{{ $isFa ? fa_num($ram) : $ram }} {{ $hvUx['gb'] }}</option>@endforeach</select></label>
      <button type="button" class="hv-reset" id="hourly-reset">{{ $hvUx['reset'] }}</button>
      <p id="hourly-plan-status" role="status" aria-live="polite"></p>
    </div>
    <div class="hv-cards">
      @foreach($featured as $i => $f)
        <article class="hv-card reveal" data-hourly-plan="{{ $i }}" style="transition-delay:{{ ($i % 4) * 50 }}ms">
          <header>
            <span class="hv-card-loc">@include('partials.flag', ['flagSrc' => $f['flag_svg'], 'flagEmoji' => $f['flag'], 'flagSize' => 24]) <span><b>{{ $f['country'] }}</b>@if($f['city'] !== $f['country'])<small>{{ $f['city'] }}</small>@endif</span></span>
            <span class="hv-card-plan">
              <b class="hv-card-name" dir="ltr">{{ $f['name'] }}</b>
              <label class="hv-compare-check" data-hourly-enhance hidden><input type="checkbox" data-hourly-compare="{{ $i }}" aria-label="{{ $hvUx['compare'] }} · {{ $f['name'] }} · {{ $f['city'] }}"><span>{{ $hvUx['compare_short'] }}</span></label>
            </span>
          </header>
          <dl>
            <div><dt>vCPU</dt><dd dir="ltr">{{ $isFa ? fa_num($f['vcpu']) : $f['vcpu'] }}</dd></div>
            <div><dt>RAM</dt><dd dir="ltr">{{ $f['ram'] }}</dd></div>
            <div><dt>{{ $f['disk_type'] ?: 'Disk' }}</dt><dd dir="ltr">{{ $f['disk'] }}</dd></div>
            <div><dt>{{ __('ui.traffic') }}</dt><dd dir="ltr">{{ $f['traffic'] }}</dd></div>
          </dl>
          <div class="hv-card-price">
            <b>{{ $f['hourly'] }}</b><span>{{ __('ui.hv_per_hour') }}</span>
          </div>
          <ul class="hv-card-meta">
            <li><span>{{ __('ui.hv_card_monthly') }}</span><b>{{ $f['monthly'] }}</b></li>
            <li><span>{{ __('ui.hv_card_min') }}</span><b>{{ $f['min_start'] }}</b></li>
          </ul>
          <div class="hv-card-cta">
            <a class="hv-buy" href="{{ $f['buy_url'] }}" rel="nofollow">{{ __('ui.hv_card_buy') }}</a>
            <a class="hv-buy hv-buy-alt" href="{{ $f['monthly_url'] }}" rel="nofollow">{{ __('vps-catalog.order_monthly') }}</a>
          </div>
        </article>
      @endforeach
    </div>
  </div>
</section>
@endif

@include('partials.hourly-comparison')

{{-- ═══════════ نرخ‌ها به تفکیک کشور ═══════════ --}}
<section class="section hv-sec" id="rates">
  <div class="container">
    <div class="hv-sec-h">
      <h2>{{ __('ui.hv_rates_t') }}</h2>
      <p>{{ __('ui.hv_rates_d') }}</p>
    </div>

    @include('partials.vps-plan-table', ['hourlyPage' => true])

    @if($countries || ($unavailableCountries ?? []))
      <div class="hv-filter" data-hourly-enhance hidden>
        <label for="hourly-country-search">{{ $hvUx['search'] }}<input id="hourly-country-search" type="search" autocomplete="off" aria-controls="hourly-rates-body"></label>
        <p id="hourly-country-status" role="status" aria-live="polite"></p>
      </div>
      <div class="hv-table-wrap">
        <table class="hv-table hv-rates">
          <thead>
            <tr>
              <th>{{ __('ui.hv_th_country') }}</th>
              <th>{{ __('ui.hv_th_hourly') }}</th>
              <th>{{ __('ui.hv_th_monthly') }}</th>
              <th>{{ __('ui.hv_th_plans') }}</th>
              <th>{{ __('ui.hv_th_link') }}</th>
            </tr>
          </thead>
          <tbody id="hourly-rates-body">
            @foreach($countries as $c)
              <tr data-hourly-country="{{ $c['label'] }} {{ $c['iso'] }}">
                <td class="hv-td-c">@include('partials.flag', ['flagSrc' => $c['flag_svg'], 'flagEmoji' => $c['flag'], 'flagSize' => 18]) <span>{{ $c['label'] }}</span></td>
                <td class="hv-td-p" data-label="{{ __('ui.hv_th_hourly') }}"><b>{{ $c['hourly'] }}</b> <small>{{ __('ui.hv_per_hour') }}</small></td>
                <td data-label="{{ __('ui.hv_th_monthly') }}">{{ $c['monthly'] }}</td>
                <td data-label="{{ __('ui.hv_th_plans') }}">{{ $isFa ? fa_num($c['plans']) : $c['plans'] }}</td>
                <td class="hv-td-buy"><a class="hv-link" href="{{ $c['url'] }}">{{ __('vps-guide.country_link', ['country' => $c['label']]) }}</a></td>
              </tr>
            @endforeach
            @foreach($unavailableCountries ?? [] as $c)
              <tr data-hourly-country="{{ $c['label'] }} {{ $c['iso'] }}" aria-disabled="true" style="filter:grayscale(1);opacity:.6">
                <td>@include('partials.flag', ['flagSrc' => $c['flag_svg'], 'flagEmoji' => $c['flag'], 'flagSize' => 18]) {{ $c['label'] }}</td>
                <td colspan="4">{{ __('ui.choice_country_hourly') }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @else
      <div class="hv-empty">
        <p>{{ __('ui.hv_rates_empty') }}</p>
        <a class="btn btn-primary" href="{{ $storeUrl }}" rel="nofollow">{{ __('ui.hv_cta_order') }}</a>
      </div>
    @endif
  </div>
</section>

{{-- ═══════════ سرور مجازی هر کشور (لینکِ داخلی به صفحهٔ همهٔ کشورها) ═══════════ --}}
@php
  $hvDir = collect($countries)->map(fn ($c) => $c + ['hourly_on' => true])
      ->concat(collect($unavailableCountries ?? [])->map(fn ($c) => $c + ['hourly_on' => false, 'hourly' => '']))
      ->filter(fn ($c) => ! empty($c['url']))->values();
@endphp
@if($hvDir->isNotEmpty())
<section class="section hv-sec" id="countries">
  <div class="container">
    <div class="hv-sec-h">
      <h2>{{ __('hourly.live.dir_title', ['n' => $isFa ? fa_num($hvDir->count()) : $hvDir->count()]) }}</h2>
      <p>{{ $hvLive['dir_intro'] }}</p>
    </div>
    <ul class="hv-dir">
      @foreach($hvDir as $c)
        <li><a href="{{ $c['url'] }}" @class(['hv-dir-off' => ! $c['hourly_on']])>
          @include('partials.flag', ['flagSrc' => $c['flag_svg'], 'flagEmoji' => $c['flag'], 'flagSize' => 30])
          <span><b>{{ __('vps-guide.country_link', ['country' => $c['label']]) }}</b>
          <small>@if($c['hourly_on']){{ __('ui.from') }} {{ $c['hourly'] }} {{ __('ui.hv_per_hour') }}@else{{ $hvLive['dir_monthly_only'] }}@endif</small></span>
        </a></li>
      @endforeach
    </ul>
  </div>
</section>
@endif

@include('partials.order-checks', ['orderKind' => 'hourly'])
@include('partials.hourly-guide')
@include('partials.hourly-linux-guide')
@include('partials.seo-hourly-estimate')

{{-- ═══════════ ساعتی یا ماهانه ═══════════ --}}
<section class="section hv-sec" id="hourly-vs-monthly">
  <div class="container">
    <div class="hv-sec-h">
      <h2>{{ __('ui.hv_vs_t') }}</h2>
      <p>{{ __('ui.hv_vs_lead') }}</p>
    </div>
    <div class="hv-table-wrap">
      <table class="hv-table hv-table-vs">
        <thead>
          <tr>
            <th>{{ __('ui.hv_vs_h_item') }}</th>
            <th>{{ __('ui.hv_vs_h_hourly') }}</th>
            <th>{{ __('ui.hv_vs_h_monthly') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach($hvVsRows as $r)
            <tr><th scope="row">{{ $r[0] }}</th><td>{{ $r[1] }}</td><td>{{ $r[2] }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>

{{-- ═══════════ کاربردها ═══════════ --}}
<section class="section hv-sec" id="use-cases">
  <div class="container">
    <div class="hv-sec-h">
      <h2>{{ __('ui.hv_uses_t') }}</h2>
    </div>
    <div class="hv-uses">
      @foreach($hvUses as $i => $u)
        <div class="hv-use reveal" style="transition-delay:{{ $i * 40 }}ms">
          <svg class="icon"><use href="#i-{{ $u['i'] }}"/></svg>
          <h3>{{ $u['t'] }}</h3>
          <p>{{ $u['d'] }}</p>
        </div>
      @endforeach
    </div>
  </div>
</section>

{{-- ═══════════ پرسش‌های متداول ═══════════ --}}
<section class="section hv-sec" id="faq">
  <div class="container">
    <div class="hv-sec-h">
      <h2>{{ __('ui.faq_title') }}</h2>
    </div>
    <div class="hv-faq">
      @foreach($hvFaq as $i => $row)
        <details @if($i === 0) open @endif>
          <summary>{{ $row['q'] }}</summary>
          <div>{{ $row['a'] }}</div>
        </details>
      @endforeach
    </div>
  </div>
</section>

{{-- ═══════════ لینک‌سازی داخلی ═══════════ --}}
<section class="section hv-sec hv-cross-sec">
  <div class="container">
    <h2 class="hv-cross-t">{{ __('ui.hv_cross_t') }}</h2>
    <div class="hv-cross">
      @if(app()->getLocale() === 'fa')<a href="{{ lroute('catalog', ['category' => 'vps', 'slug' => 'iran']) }}">{{ __('ui.hv_cross_iran') }}</a>@endif
      <a href="{{ $cloudUrl }}">{{ __('ui.hv_cross_all') }}</a>
      <a href="{{ lroute('catalog', ['category' => 'vps', 'slug' => 'trading']) }}">{{ __('ui.hv_cross_trading') }}</a>
      <a href="{{ lroute('catalog', ['category' => 'cloud', 'slug' => 'iaas']) }}">{{ __('ui.hv_cross_iaas') }}</a>
      <a href="{{ lroute('domain.search') }}">{{ __('ui.hv_cross_domains') }}</a>
      <a href="{{ lroute('hosting', 'python') }}">{{ lc(['fa' => 'هاست پایتون برای Django و Flask', 'en' => 'Python hosting for Django and Flask', 'tr' => 'Django ve Flask için Python hosting', 'ru' => 'Python-хостинг для Django и Flask', 'az' => 'Django və Flask üçün Python hostinqi', 'fr' => 'Hébergement Python pour Django et Flask', 'ar' => 'استضافة Python لتطبيقات Django وFlask']) }}</a>
      <a href="{{ lroute('contact') }}">{{ __('ui.nav_contact') }}</a>
    </div>
  </div>
</section>

@include('partials.growth-guides', ['growthPage' => 'hourly'])

{{-- راهنماهای بلاگ (پل محصول→بلاگ) --}}
@include('partials.product-guides', ['guidesCat' => config('blog.product_guides.cloud')])

@push('head')
@php $hourlyExplorerCss = app(\App\Services\PublicPageStyles::class)->auxiliary('assets/css/hourly-explorer.css'); @endphp
@if($hourlyExplorerCss !== null)
<style id="hourly-explorer-css">{!! $hourlyExplorerCss !!}</style>
@else
<link rel="stylesheet" href="{{ asset_ver('assets/css/hourly-explorer.css') }}">
@endif
<style>
/* صفحهٔ سرور ساعتی — استایلِ درجا با پیشوندِ hv- */
.hv-top{ padding-bottom:30px }
.hv-sec{ padding:44px 0 }
.hv-crumbs{ display:flex; align-items:center; gap:8px; font-size:12.5px; color:var(--dim); margin-bottom:18px; flex-wrap:wrap }
.hv-crumbs a{ color:var(--muted) }
.hv-crumbs a:hover{ color:var(--cyan) }
.hv-head{ max-width:860px }
.hv-head h1{ font-family:var(--font-disp); font-size:clamp(27px,4.4vw,44px); font-weight:700;
  letter-spacing:-.6px; line-height:1.25; margin:14px 0 16px; text-wrap:balance }
.hv-head .lead{ color:var(--muted); font-size:15px; line-height:2.1; max-width:760px }
.hv-pills{ display:flex; flex-wrap:wrap; gap:9px; margin-top:22px }
.hv-pill{ font-size:12.5px; color:var(--muted); border:1px solid var(--line);
  border-radius:30px; padding:6px 14px; background:var(--surface) }
.hv-pill-p{ border-color:rgba(34,211,238,.3); color:var(--text) }
.hv-pill-p b{ color:var(--cyan); font-weight:700 }
.hv-head .hero-ctas{ margin-top:22px }

.hv-sec-h{ margin-bottom:22px; max-width:860px }
.hv-sec-h h2{ font-family:var(--font-disp); font-size:clamp(20px,3vw,27px); font-weight:700; letter-spacing:-.5px; margin-bottom:10px }
.hv-sec-h p{ color:var(--muted); font-size:14.2px; line-height:2 }

.hv-steps{ list-style:none; display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:14px; counter-reset:none }
.hv-step{ border:1px solid var(--line); border-radius:18px; background:var(--surface); padding:20px }
.hv-step-n{ display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:50%;
  background:var(--grad); color:#fff; font-weight:700; font-size:14px; margin-bottom:12px }
.hv-step h3{ font-size:15px; font-weight:700; margin-bottom:8px }
.hv-step p{ color:var(--muted); font-size:13.2px; line-height:1.95 }

.hv-table-wrap{ overflow-x:auto; border:1px solid var(--line); border-radius:18px; background:var(--surface) }
.hv-table{ width:100%; border-collapse:collapse; font-size:13.4px; min-width:560px }
.hv-table th, .hv-table td{ padding:13px 16px; text-align:start; border-bottom:1px solid var(--line); vertical-align:middle }
.hv-table thead th{ font-size:12.2px; color:var(--dim); font-weight:600; background:var(--surface-2) }
.hv-table tbody tr:last-child td, .hv-table tbody tr:last-child th{ border-bottom:0 }
.hv-table small{ font-size:11.5px; color:var(--dim) }
.hv-td-c{ white-space:nowrap }
.hv-td-c span{ margin-inline-start:6px }
.hv-td-p b{ color:var(--cyan); font-weight:700; font-size:14.5px }
.hv-link{ color:var(--muted); text-decoration:underline; text-underline-offset:3px }
.hv-link:hover{ color:var(--cyan) }
.hv-table-vs tbody th{ font-weight:600; color:var(--text); background:var(--surface-2); white-space:nowrap }

.hv-cards{ display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:14px }
.hv-card{ display:flex; flex-direction:column; border:1px solid var(--line); border-radius:18px;
  background:var(--surface); padding:18px; transition:border-color .18s var(--ease), transform .18s var(--ease) }
.hv-card:hover{ border-color:var(--line-2); transform:translateY(-3px) }
.hv-card header{ display:flex; align-items:flex-start; justify-content:space-between; gap:10px; padding-bottom:12px; border-bottom:1px solid var(--line) }
.hv-card-loc{ font-size:11.8px; color:var(--dim); display:flex; align-items:center; gap:6px }
.hv-card header b{ font-size:15.5px; font-weight:700 }
.hv-card header small{ font-size:11.5px; color:var(--dim) }
.hv-card dl{ display:flex; flex-direction:column; gap:7px; margin:12px 0 }
.hv-card dl div{ display:flex; justify-content:space-between; gap:10px }
.hv-card dt{ font-size:12px; color:var(--dim) }
.hv-card dd{ font-size:12.8px; font-weight:600 }
.hv-card-price{ display:flex; align-items:baseline; justify-content:center; gap:6px; margin-top:auto; padding-top:10px; border-top:1px solid var(--line); text-align:center }
.hv-card-price b{ font-size:20px; font-weight:700; color:var(--cyan); letter-spacing:-.3px }
.hv-card-price span{ font-size:12px; color:var(--dim) }
.hv-card-meta{ list-style:none; margin:10px 0 14px; display:flex; flex-direction:column; gap:5px }
.hv-card-meta li{ display:flex; justify-content:space-between; gap:10px; font-size:11.8px; color:var(--dim) }
.hv-card-meta li b{ color:var(--muted); font-weight:600 }
.hv-buy{ display:block; text-align:center; font-size:13px; font-weight:700; color:#fff; background:var(--grad);
  border-radius:10px; padding:10px 16px }
.hv-buy:hover{ box-shadow:0 6px 20px rgba(34,211,238,.32) }

.hv-uses{ display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:14px }
.hv-use{ border:1px solid var(--line); border-radius:18px; background:var(--surface); padding:20px }
.hv-use .icon{ width:22px; height:22px; color:var(--cyan); margin-bottom:10px }
.hv-use h3{ font-size:14.5px; font-weight:700; margin-bottom:6px }
.hv-use p{ color:var(--muted); font-size:13px; line-height:1.9 }

.hv-empty{ border:1px dashed var(--line-2); border-radius:20px; background:var(--surface);
  padding:34px 24px; text-align:center; max-width:600px }
.hv-empty p{ color:var(--muted); font-size:13.6px; line-height:2; margin-bottom:16px }

.hv-faq{ display:flex; flex-direction:column; gap:10px; max-width:860px }
.hv-faq details{ border:1px solid var(--line); border-radius:14px; background:var(--surface); padding:14px 18px }
.hv-faq summary{ font-size:14px; font-weight:600; list-style:none; cursor:pointer }
.hv-faq summary::-webkit-details-marker{ display:none }
.hv-faq details[open] summary{ color:var(--cyan) }
.hv-faq details div{ margin-top:10px; color:var(--muted); font-size:13.2px; line-height:2 }

.hv-cross-sec{ padding-top:14px }
.hv-cross-t{ font-size:15px; font-weight:700; margin-bottom:14px }
.hv-cross{ display:flex; flex-wrap:wrap; gap:9px }
.hv-cross a{ font-size:12.8px; color:var(--muted); border:1px solid var(--line);
  border-radius:30px; padding:7px 15px; transition:.16s }
.hv-cross a:hover{ border-color:var(--cyan); color:var(--cyan) }

/* ── فروشگاهِ ساعتی (لیستِ کشور، کره، برگهٔ زنده) ── */
.hv-hero{ position:relative }
.hv-store.sn-product-stage{ display:block; min-height:0; max-height:none; margin-top:30px; padding:22px; gap:0; overflow:visible; isolation:isolate;
  border:1px solid var(--line); border-radius:26px; background:radial-gradient(ellipse at 50% 35%,rgba(34,211,238,.09),transparent 60%),var(--surface) }
.hv-store-h{ display:flex; flex-direction:column; gap:4px; margin-bottom:16px }
.hv-store-eyebrow{ display:inline-flex; align-items:center; gap:8px; font-size:12.5px; color:var(--cyan); font-weight:600 }
.hv-store-h h2{ font-size:clamp(18px,2.2vw,24px); font-weight:700; margin:0 }
.hv-store-upd{ margin:0; font-size:11.5px; color:var(--dim) }
.hv-live-dot{ width:8px; height:8px; border-radius:50%; background:#22c55e; animation:hv-pulse 2s infinite; flex:none }
@keyframes hv-pulse{ 0%{ box-shadow:0 0 0 0 rgba(34,197,94,.55) } 70%{ box-shadow:0 0 0 9px rgba(34,197,94,0) } 100%{ box-shadow:0 0 0 0 rgba(34,197,94,0) } }
.hv-store-grid{ display:grid; grid-template-columns:minmax(250px,.9fr) minmax(0,1.15fr) minmax(290px,1fr); gap:18px; align-items:start }
.hv-store-list{ display:flex; flex-direction:column; gap:10px; min-width:0 }
.hv-store-search{ width:100%; min-height:44px; border:1px solid var(--line); border-radius:12px; background:var(--surface-2); color:var(--text); padding:8px 14px; font:inherit; font-size:13px }
.hv-store-search:focus{ outline:none; border-color:var(--cyan) }
.hv-store-search[hidden],.hv-regions[hidden],.hv-nats-empty[hidden],.hv-slip-row[hidden],.hv-bar[hidden]{ display:none }
.hv-regions{ display:flex; gap:6px; overflow-x:auto; scrollbar-width:none }
.hv-regions button,.hv-chips button{ flex:none; min-height:34px; padding:5px 12px; border:1px solid var(--line); border-radius:999px; background:transparent; color:var(--muted); font:inherit; font-size:12.2px; cursor:pointer; transition:border-color .15s,color .15s,background .15s }
.hv-regions button[aria-pressed="true"],.hv-chips button[aria-pressed="true"]{ color:var(--text); border-color:var(--cyan); background:rgba(34,211,238,.1) }
.hv-nats{ list-style:none; margin:0; padding:0 0 0 2px; display:flex; flex-direction:column; gap:6px; max-height:480px; overflow-y:auto; overscroll-behavior:contain; scrollbar-width:thin }
.hv-nats li[hidden]{ display:none }
.hv-nats li{ position:relative }
.hv-nat{ display:flex; align-items:center; gap:10px; width:100%; padding:10px 12px; padding-inline-end:44px; border:1px solid var(--line); border-radius:14px; background:rgba(255,255,255,.02); color:var(--text); font:inherit; text-align:start; cursor:pointer;
  transition:border-color .25s var(--ease,ease),background .25s var(--ease,ease),transform .25s var(--ease,ease),box-shadow .25s var(--ease,ease) }
.hv-nat:active{ transform:scale(.985) }
.hv-nat-go{ position:absolute; inset-inline-end:8px; top:50%; transform:translateY(-50%); display:grid; place-items:center; width:30px; height:30px; border-radius:50%; color:var(--dim); transition:color .2s,background .2s }
.hv-nat-go:hover,.hv-nat-go:focus-visible{ color:var(--cyan); background:rgba(34,211,238,.1) }
.hv-nat-go .icon{ width:14px; height:14px }
.hv-sr{ position:absolute; width:1px; height:1px; overflow:hidden; clip-path:inset(50%); white-space:nowrap }
.hv-nat:hover{ border-color:var(--line-2); background:rgba(255,255,255,.04) }
.hv-nat[aria-pressed="true"]{ border-color:var(--cyan); background:rgba(34,211,238,.08); box-shadow:inset 3px 0 0 var(--cyan) }
.hv-nat-t{ display:flex; flex-direction:column; min-width:0; line-height:1.45 }
.hv-nat-t b{ font-size:13.6px }
.hv-nat-t small{ font-size:11px; color:var(--dim) }
.hv-nat-p{ margin-inline-start:auto; text-align:end; line-height:1.3; white-space:nowrap }
.hv-nat-p b{ color:var(--cyan); font-size:13px }
.hv-nat-p small{ font-size:10.5px; color:var(--dim) }
.hv-nat-p small:first-child{ display:block }
.hv-nats-empty{ font-size:12.5px; color:var(--dim) }
.hv-store-globe{ min-width:0; display:flex; flex-direction:column; align-items:center; gap:6px; scroll-margin-top:calc(var(--header-h,80px) + 12px) }
.hv-store .sn-home-globe{ position:relative; contain:layout style; direction:ltr; width:100%; aspect-ratio:1; cursor:grab; touch-action:pan-y; isolation:isolate }
.hv-store .sn-home-globe.is-dragging{ cursor:grabbing }
.hv-store .sn-home-globe.is-marker-hover{ cursor:pointer }
.hv-store .sn-globe-canvas,.hv-store .sn-globe-fallback{ position:absolute; inset:0; width:100%; height:100%; object-fit:contain }
.hv-store .sn-globe-canvas{ pointer-events:none }
.hv-store .sn-globe-fallback{ opacity:.8; transition:opacity .3s }
.hv-store .sn-globe.is-ready .sn-globe-fallback{ opacity:0 }
.hv-store .sn-home-globe .sn-globe-fallback[hidden]{ display:none }
.hv-globe-cap{ display:flex; flex-wrap:wrap; justify-content:center; align-items:baseline; gap:8px; font-size:12.5px; color:var(--muted); margin:0; text-align:center }
.hv-globe-cap strong{ color:var(--text); font-size:15px }
.hv-globe-cap a{ color:var(--cyan) }
.hv-slip{ display:flex; flex-direction:column; gap:12px; padding:16px; border:1px solid var(--line-2); border-radius:20px;
  background:linear-gradient(160deg,rgba(255,255,255,.07),rgba(255,255,255,.015)); backdrop-filter:blur(12px); -webkit-backdrop-filter:blur(12px); min-width:0 }
.hv-slip header{ display:flex; align-items:center; justify-content:space-between; font-size:13px }
.hv-slip-live{ display:inline-flex; align-items:center; gap:6px; font-size:11.5px; color:#86efac }
.hv-slip-country{ display:flex; align-items:center; gap:10px }
.hv-slip-country img{ width:34px; height:34px; border-radius:50%; box-shadow:0 0 0 3px rgba(34,211,238,.18) }
.hv-slip-country div{ display:flex; flex-direction:column; line-height:1.45 }
.hv-slip-country b{ font-size:16px }
.hv-slip-country small{ font-size:12px; color:var(--dim) }
.hv-slip-row{ display:flex; flex-direction:column; gap:6px }
.hv-slip-row > span{ font-size:11.5px; color:var(--dim) }
.hv-chips{ display:flex; flex-wrap:wrap; gap:6px }
.hv-sizes button{ display:flex; flex-direction:column; align-items:flex-start; border-radius:12px; padding:6px 10px; line-height:1.4 }
.hv-sizes button b{ font-size:11.8px; font-weight:600 }
.hv-sizes button small{ font-size:10.8px; color:var(--cyan) }
.hv-slip-spec{ font-size:11.8px; color:var(--muted); margin:0 }
.hv-slip-price{ display:flex; align-items:baseline; gap:8px; padding-top:10px; border-top:1px solid var(--line) }
.hv-slip-price b{ font-size:28px; font-weight:800; color:var(--cyan); letter-spacing:-.5px; transition:opacity .15s }
.hv-slip-price span{ font-size:12.5px; color:var(--dim) }
.hv-meter{ display:grid; grid-template-columns:repeat(2,1fr); gap:6px; margin:0 }
.hv-meter dt{ grid-column:1/-1; font-size:11.5px; color:var(--dim) }
.hv-meter div{ border:1px solid var(--line); border-radius:12px; padding:7px 8px; display:flex; flex-direction:column; gap:2px; background:rgba(255,255,255,.02) }
.hv-meter span{ font-size:11px; color:var(--dim) }
.hv-meter b{ font-size:12.4px; font-weight:700; white-space:nowrap }
.hv-slip-meta{ list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:5px }
.hv-slip-meta li{ display:flex; justify-content:space-between; gap:10px; font-size:11.8px; color:var(--dim) }
.hv-slip-meta b{ color:var(--muted); font-weight:600; white-space:nowrap }
.hv-panel-cta{ display:grid; grid-template-columns:1fr 1fr; gap:8px }
.hv-buy[hidden]{ display:none }
.hv-bar{ position:fixed; z-index:70; inset-inline:10px; bottom:10px; display:flex; align-items:center; gap:10px; padding:10px 12px; border:1px solid var(--line-2); border-radius:16px;
  background:rgba(8,12,24,.9); backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px); box-shadow:0 12px 40px rgba(0,0,0,.45) }
.hv-bar img{ width:26px; height:26px; border-radius:50% }
.hv-bar div{ display:flex; flex-direction:column; min-width:0; line-height:1.35 }
.hv-bar b{ font-size:12.5px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis }
.hv-bar small{ font-size:11.5px; color:var(--cyan) }
.hv-bar .hv-buy{ margin-inline-start:auto; white-space:nowrap; padding:9px 14px }
@media(max-width:1100px){
  .hv-store-grid{ grid-template-columns:minmax(0,1fr) minmax(0,1fr) }
  .hv-store-globe{ grid-column:1/-1; order:-1 }
  .hv-store .sn-home-globe{ aspect-ratio:2.1; max-width:620px }
}
@media(max-width:760px){
  .hv-store.sn-product-stage{ padding:14px; border-radius:20px; margin-top:22px }
  .hv-store-grid{ grid-template-columns:minmax(0,1fr) }
  .hv-store-globe{ order:0 }
  .hv-store-list{ order:-1 }
  .hv-store .sn-home-globe{ aspect-ratio:1.7; max-width:340px }
  .hv-nats{ max-height:330px }
  .hv-meter b{ font-size:10.8px }
  .hv-meter div{ padding:6px }
}
@media(min-width:761px){ .hv-bar{ display:none } }
@media(prefers-reduced-motion:reduce){ .hv-live-dot{ animation:none } }

/* ── کارت‌ها: دو دکمه ── */
.hv-card-loc > span{ display:flex; flex-direction:column; line-height:1.4 }
.hv-card-loc b{ font-size:13px; color:var(--text); font-weight:700 }
.hv-card-loc small{ font-size:11px; color:var(--dim) }
.hv-card-cta{ display:grid; grid-template-columns:1fr 1fr; gap:8px }
.hv-card-cta .hv-buy,.hv-panel-cta .hv-buy{ white-space:nowrap; padding-inline:8px }
.hv-buy-alt{ background:transparent; color:var(--text); border:1px solid var(--line-2) }
.hv-buy-alt:hover{ border-color:var(--cyan); color:var(--cyan); box-shadow:none }

/* ── کمبوباکسِ ماشین‌حساب ── */
.hv-combo{ position:relative; z-index:5 }
/* لیستِ بازشده نباید با overflow:hiddenِ قابِ ماشین‌حساب بریده شود */
.hv-explorer .hv-estimator{ overflow:visible }
.hv-explorer .hv-estimator-result{ border-start-end-radius:24px; border-end-end-radius:24px }
@media(max-width:760px){ .hv-explorer .hv-estimator-result{ border-start-end-radius:0; border-end-start-radius:24px; border-end-end-radius:24px } }
.hv-combo-pop input{ width:100%; min-height:44px; border:1px solid var(--line); border-radius:12px; background:rgba(255,255,255,.04); color:var(--text); padding:8px 14px; font:inherit; font-size:13px;
  transition:border-color .2s var(--hv-ease),box-shadow .2s var(--hv-ease) }
.hv-combo-pop input:focus,.hv-combo-pop input:focus-visible{ outline:none; border-color:var(--cyan); box-shadow:0 0 0 3px rgba(34,211,238,.12) }
.hv-combo.is-enhanced select{ position:absolute; inset:0; opacity:0; pointer-events:none }
.hv-combo-btn{ display:flex; align-items:center; gap:10px; width:100%; min-height:52px; padding:8px 14px; border:1px solid var(--line-2); border-radius:14px;
  background:linear-gradient(160deg,rgba(255,255,255,.06),rgba(255,255,255,.015)); color:var(--text); font:inherit; font-size:13.4px; text-align:start; cursor:pointer;
  transition:border-color .25s var(--hv-ease),box-shadow .25s var(--hv-ease),background .25s var(--hv-ease) }
.hv-combo-btn:hover{ border-color:rgba(34,211,238,.45) }
.hv-combo-btn[hidden],.hv-combo-pop[hidden],.hv-combo-empty[hidden],.hv-combo-btn img[hidden]{ display:none }
.hv-combo-btn:focus-visible,.hv-combo-btn[aria-expanded="true"]{ outline:none; border-color:var(--cyan); box-shadow:0 0 0 4px rgba(34,211,238,.12) }
.hv-combo-btn img{ width:24px; height:24px; border-radius:50%; flex:none }
.hv-combo-btn span{ flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap }
.hv-combo-caret{ width:8px; height:8px; border-right:2px solid var(--muted); border-bottom:2px solid var(--muted); transform:rotate(45deg); margin-top:-4px; flex:none; transition:transform .3s var(--hv-ease),margin .3s var(--hv-ease) }
.hv-combo-btn[aria-expanded="true"] .hv-combo-caret{ transform:rotate(225deg); margin-top:4px }
.hv-combo-pop{ position:absolute; z-index:30; inset-inline:0; top:calc(100% + 8px); display:flex; flex-direction:column; gap:8px; padding:10px;
  border:1px solid var(--line-2); border-radius:18px; background:rgba(10,14,28,.97); backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px);
  box-shadow:0 24px 60px rgba(0,0,0,.45),0 0 0 1px rgba(34,211,238,.06); transform-origin:top center; animation:hv-pop .28s var(--hv-ease) both }
@keyframes hv-pop{ from{ opacity:0; transform:translateY(-6px) scale(.98) } to{ opacity:1; transform:none } }
.hv-combo-pop ul{ list-style:none; margin:0; padding:0; max-height:340px; overflow-y:auto; overscroll-behavior:contain; scroll-behavior:smooth; scrollbar-width:thin }
.hv-combo-pop li[role="presentation"]{ position:sticky; top:0; z-index:1; display:flex; align-items:center; gap:7px; padding:8px 8px 6px; font-size:11.5px; font-weight:700; color:var(--dim); background:rgba(10,14,28,.97) }
.hv-combo-pop li[role="presentation"] img{ width:16px; height:16px; border-radius:50% }
.hv-combo-pop li[role="option"]{ display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:12px; cursor:pointer; font-size:12.8px;
  transition:background .2s var(--hv-ease),transform .2s var(--hv-ease) }
.hv-combo-pop li[role="option"] span{ flex:1; min-width:0; color:var(--muted); transition:color .2s }
.hv-combo-pop li[role="option"] b{ color:var(--cyan); font-weight:700; white-space:nowrap }
.hv-combo-pop li[role="option"].is-active,.hv-combo-pop li[role="option"]:hover{ background:rgba(34,211,238,.09) }
.hv-combo-pop li[role="option"].is-active span,.hv-combo-pop li[role="option"]:hover span{ color:var(--text) }
.hv-combo-pop li[role="option"][aria-selected="true"]{ background:rgba(34,211,238,.13); box-shadow:inset 3px 0 0 var(--cyan) }
.hv-combo-pop li[role="option"][aria-selected="true"] span{ color:var(--text) }
.hv-combo-pop li[hidden]{ display:none }
.hv-combo-empty{ font-size:12.5px; color:var(--dim); margin:4px }

/* ── حرکت‌های نرم ── */
.hv-top,.hv-sec{ --hv-ease:cubic-bezier(.22,.8,.24,1) }
.hv-bar{ --hv-ease:cubic-bezier(.22,.8,.24,1) }
.hv-chips button{ animation:hv-in .32s var(--hv-ease) both }
.hv-chips button:nth-child(2){ animation-delay:.03s } .hv-chips button:nth-child(3){ animation-delay:.06s } .hv-chips button:nth-child(4){ animation-delay:.09s } .hv-chips button:nth-child(5){ animation-delay:.12s } .hv-chips button:nth-child(6){ animation-delay:.15s }
@keyframes hv-in{ from{ opacity:0; transform:translateY(4px) } to{ opacity:1; transform:none } }
.hv-slip-country,.hv-slip-spec{ transition:opacity .25s var(--hv-ease) }
.hv-slip.is-swapping .hv-slip-country,.hv-slip.is-swapping .hv-slip-spec{ opacity:.25 }
.hv-slip-country img{ transition:transform .4s var(--hv-ease) }
.hv-slip.is-swapping .hv-slip-country img{ transform:scale(.8) rotate(-12deg) }
.hv-bar:not([hidden]){ animation:hv-bar-in .35s var(--hv-ease) both }
@keyframes hv-bar-in{ from{ opacity:0; transform:translateY(16px) } to{ opacity:1; transform:none } }
.hv-faq{ interpolate-size:allow-keywords }
.hv-faq details::details-content{ block-size:0; overflow:hidden; transition:block-size .35s var(--hv-ease),content-visibility .35s allow-discrete }
.hv-faq details[open]::details-content{ block-size:auto }
.hv-faq details{ transition:border-color .25s var(--hv-ease),background .25s var(--hv-ease) }
.hv-faq details[open]{ border-color:rgba(34,211,238,.35) }
.hv-faq summary{ display:flex; align-items:center; justify-content:space-between; gap:12px }
.hv-faq summary::after{ content:""; width:8px; height:8px; flex:none; border-right:2px solid var(--muted); border-bottom:2px solid var(--muted); transform:rotate(45deg); transition:transform .3s var(--hv-ease) }
.hv-faq details[open] summary::after{ transform:rotate(225deg) }
@media(prefers-reduced-motion:reduce){ .hv-chips button,.hv-combo-pop,.hv-bar:not([hidden]){ animation:none } .hv-faq details::details-content{ transition:none } }

/* ── فهرستِ کشورها ── */
.hv-dir{ list-style:none; margin:0; padding:0; display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:10px }
.hv-dir a{ display:flex; align-items:center; gap:11px; padding:12px 14px; border:1px solid var(--line); border-radius:14px; background:var(--surface);
  color:var(--text); text-decoration:none; transition:border-color .18s,transform .18s,background .18s }
.hv-dir a:hover,.hv-dir a:focus-visible{ border-color:rgba(34,211,238,.45); background:rgba(34,211,238,.06); transform:translateY(-2px) }
.hv-dir a > span{ display:flex; flex-direction:column; min-width:0 }
.hv-dir b{ font-size:13.4px; font-weight:700 }
.hv-dir small{ font-size:11.6px; color:var(--cyan); white-space:nowrap }
.hv-dir .hv-dir-off small{ color:var(--dim) }

/* ── پرسش‌ها در دو ستون ── */
.hv-faq{ display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; max-width:none; align-items:start }
@media(max-width:820px){ .hv-faq{ grid-template-columns:1fr } }
@media(max-width:540px){ .hv-card-cta{ grid-template-columns:1fr } }
@media(prefers-reduced-motion:reduce){ .hv-dir a,.hv-card{ transition:none } }

@media(min-width:641px) and (max-width:1000px){
  .hv-rates .hv-link{display:inline-flex;align-items:center;min-height:44px}
}
@media(max-width:640px){
  .hv-sec{ padding:32px 0 }
  .hv-table{min-width:0;table-layout:fixed}
  .hv-table th,.hv-table td{padding:10px;font-size:12px;overflow-wrap:anywhere}
  .hv-table-vs tbody th{white-space:normal}
  .hv-rates,.hv-rates tbody{display:block;width:100%}
  .hv-rates thead{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
  .hv-rates tr{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);padding:14px;gap:12px;border-bottom:1px solid var(--line)}
  .hv-rates tr:last-child{border-bottom:0}
  .hv-rates td{display:block;min-width:0;padding:0;border:0;white-space:normal}
  .hv-rates .hv-td-c{grid-column:1/-1;font-weight:700;font-size:15px}
  .hv-rates td[data-label]::before{content:attr(data-label);display:block;color:var(--dim);font-size:11px;margin-bottom:4px}
  .hv-rates .hv-td-buy{display:flex;align-items:center}
  .hv-rates .hv-link{display:flex;align-items:center;justify-content:center;min-height:44px;width:100%;border:1px solid var(--line);border-radius:10px;padding:8px;color:var(--cyan);text-decoration:none;text-align:center}
  .hv-card,.hv-card dl div,.hv-card-meta li{min-width:0;overflow-wrap:anywhere}
}
/* Card header: plan name + compact compare toggle facing the location */
.hv-card-plan{ display:flex; flex-direction:column; align-items:flex-end; gap:6px; flex:0 0 auto; text-align:end }
.hv-card header .hv-card-name{ font-size:14px; font-weight:700; letter-spacing:.2px; color:var(--text); white-space:nowrap }
.hv-card .hv-compare-check{ display:inline-flex; align-items:center; gap:6px; min-height:0; margin:0; padding-block:3px; padding-inline:4px 9px; border:1px solid var(--line); border-radius:999px; font-size:11px; color:var(--dim); background:var(--surface-2); cursor:pointer; user-select:none; transition:border-color .2s var(--hv-ease,ease), color .2s var(--hv-ease,ease), background .2s var(--hv-ease,ease) }
.hv-card .hv-compare-check[hidden]{ display:none }
.hv-card .hv-compare-check input{ appearance:none; -webkit-appearance:none; width:16px; height:16px; margin:0; border-radius:50%; border:1.5px solid var(--line-2,var(--line)); background:transparent; display:grid; place-content:center; cursor:pointer; transition:border-color .2s, background .2s }
.hv-card .hv-compare-check input::after{ content:""; width:7px; height:4px; border:solid #04121c; border-width:0 0 2px 2px; transform:rotate(-45deg) scale(0); margin-top:-2px; transition:transform .18s var(--hv-ease,ease) }
.hv-card .hv-compare-check input:checked{ background:var(--cyan); border-color:var(--cyan) }
.hv-card .hv-compare-check input:checked::after{ transform:rotate(-45deg) scale(1) }
.hv-card .hv-compare-check:has(input:checked){ border-color:var(--cyan); color:var(--text); background:color-mix(in srgb,var(--cyan) 12%,transparent) }
.hv-card .hv-compare-check:hover{ border-color:var(--line-2,var(--line)); color:var(--muted) }
.hv-card .hv-compare-check input:focus-visible{ outline:2px solid var(--text); outline-offset:2px }

/* Calculator duration: the slider carries its own value; no separate number box */
.hv-explorer .hv-hours-heading{ margin-bottom:2px }
.hv-explorer .hv-hours-heading span{ font-weight:600; font-size:13px; color:var(--text) }
.hv-range{ --hv-p:3.199%; --hv-f:.03199; position:relative; padding-top:34px; direction:ltr }
.hv-range #hourly-range{ -webkit-appearance:none; appearance:none; display:block; width:100%; height:6px; min-height:0; margin:14px 0 18px; border-radius:999px; outline:none;
  background:linear-gradient(90deg,var(--cyan) 0,var(--cyan) var(--hv-p),var(--line-2,var(--line)) var(--hv-p)) }
.hv-range #hourly-range::-webkit-slider-thumb{ -webkit-appearance:none; width:22px; height:22px; border-radius:50%; background:#fff; border:3px solid var(--cyan); box-shadow:0 2px 10px rgba(0,0,0,.35); cursor:grab; transition:transform .18s var(--hv-ease,ease) }
.hv-range #hourly-range::-moz-range-thumb{ width:16px; height:16px; border-radius:50%; background:#fff; border:3px solid var(--cyan); box-shadow:0 2px 10px rgba(0,0,0,.35); cursor:grab }
.hv-range #hourly-range:focus-visible::-webkit-slider-thumb{ outline:2px solid var(--text); outline-offset:3px }
.hv-range.is-dragging #hourly-range::-webkit-slider-thumb{ transform:scale(1.15); cursor:grabbing }
.hv-range-bubble{ position:absolute; top:0; left:clamp(34px, calc(var(--hv-p) + 11px - 22px * var(--hv-f)), calc(100% - 34px)); transform:translateX(-50%) scale(.92); transform-origin:50% 100%;
  display:inline-flex; align-items:baseline; gap:4px; padding:4px 10px; border-radius:999px; white-space:nowrap; pointer-events:none;
  font-size:11.5px; color:var(--muted); background:var(--surface-2); border:1px solid var(--line-2,var(--line)); direction:rtl;
  transition:transform .2s var(--hv-ease,ease), color .2s, border-color .2s, background .2s }
[dir="ltr"] .hv-range-bubble{ direction:ltr }
.hv-range-bubble b{ font-size:14px; font-weight:700; color:var(--text) }
.hv-range-bubble::after{ content:""; position:absolute; left:50%; bottom:-5px; width:8px; height:8px; transform:translateX(-50%) rotate(45deg); background:inherit; border-right:1px solid var(--line-2,var(--line)); border-bottom:1px solid var(--line-2,var(--line)) }
.hv-range.is-dragging .hv-range-bubble{ transform:translateX(-50%) scale(1.06); color:var(--text); border-color:var(--cyan); background:color-mix(in srgb,var(--cyan) 16%,var(--surface-2)) }
.hv-range.is-dragging .hv-range-bubble::after{ border-color:var(--cyan) }
@media(prefers-reduced-motion:reduce){ .hv-range-bubble,.hv-range #hourly-range::-webkit-slider-thumb{ transition:none } }
</style>
@endpush
<script src="{{ asset_ver('assets/js/hourly-explorer.js') }}" defer></script>
@include('partials.growth-cta')
@include('partials.crypto-hosting-link')
@endsection

