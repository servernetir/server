@extends('layouts.site')
@php $lm = lc($model); @endphp
@section('title', __('shop_seo.server_title', ['name' => $lm['name']]))
@section('description', \App\Services\Shop\HardwarePresentation::productDescription($lm['name'], $lm['hero_d']))
@php $hardwareShots = array_values(array_filter(array_map('img_url', \App\Services\Shop\HardwarePresentation::images($slug, (array) ($model['gallery'] ?? []))))); @endphp
@if($hardwareShots) @section('image', url($hardwareShots[0])) @endif
@include('partials.hardware-assets')
@section('content')

@php
  /* ⚠️ هر قابِ گالری از صافیِ `img_url()` رد می‌شود: یک ردیفِ خرابِ رشتهٔ
     «null» در گالری، `src="null"` می‌ساخت که مرورگر نسبی حل می‌کرد و از
     `/servers/<slug>` یک ۴۰۴ روی `/servers/null` درمی‌آمد. */
  $imgs = array_values(array_filter(array_map('img_url', \App\Services\Shop\HardwarePresentation::images($slug, (array) ($model['gallery'] ?? [])))));
  $condLbl = ['new' => __('ui.srv_new'), 'refurb' => __('ui.srv_refurb'), 'catalog' => \App\Services\Shop\HardwarePresentation::text('configuration')];
  $bc = $brand['color'] ?? 'var(--cyan)';
  $partGen = null;
  if (str_starts_with($slug, 'hpe-proliant-') && !str_contains($slug, '-plus') && preg_match('/-gen(8|9|10|11|12)(?:-|$)/', $slug, $genMatch)) {
    $partGen = 'gen'.$genMatch[1];
  }
  // اسکیمای Product برای سئو — schema_ld خودش @context/@type را می‌گذارد.
  $ld = [
    'name' => $lm['name'], 'description' => $lm['hero_d'],
    'brand' => ['@'.'type' => 'Brand', 'name' => $brand['label'] ?? $model['brand']],
    'category' => __('ui.srv_title'),
  ];
  // «image» برای Product الزامی‌ست (Search Console بدونش آیتم را invalid می‌کند)؛
  // الگوی part-detail: فقط وقتی عکس هست، و همیشه URL مطلق — آرایهٔ خالی از نبودنِ
  // کلید بدتر است.
  if ($imgs !== []) {
    $ld['image'] = array_map(fn ($u) => url($u), $imgs);
  }
  if (empty($model['price_from']['contact'])) {
    // ⚠️ `schema_price_irr()` چون IRR یعنی ریال؛ عددِ تومان ده برابر کمتر بود.
    // ⚠️ `priceValidUntil` هم نبود، در حالی که `/llms.txt` به مدل‌های زبانی
    //    وعده می‌دهد **همهٔ** صفحاتِ محصول دارندش — یعنی قیمتِ این صفحه بی‌تاریخِ
    //    انقضا نقل می‌شد و در بازارِ تورمی ماه‌ها بعد هم تکرار می‌شد.
    // 🔴 `?? 0` حذف شد: `price_eur` روی سرورهای فیزیکی می‌تواند نال باشد
    //    (`PhysicalServer::price_from` کلیدِ نال را حذف می‌کند)، و آن‌وقت روی
    //    `/en` و `/tr` یک Offerِ «€۰» منتشر می‌شد — یعنی «رایگان». قیمتِ نبود
    //    را نشانه‌گذاری **نمی‌کنیم**؛ همان قاعدهٔ `site_price()`.
    $sdRaw = app()->getLocale() === 'fa'
      ? (int) ($model['price_from']['irt'] ?? 0)
      : (float) ($model['price_from']['eur'] ?? 0);

    if ($sdRaw > 0) {
      // + schema_offer_extras: هشدارهای Merchant listings (ممیزی ۲۴ اوت ۲۰۲۶)
      $ld['offers'] = schema_offer_extras(app()->getLocale() === 'fa' ? 'IRR' : 'EUR')
        + ['@'.'type' => 'Offer', 'priceCurrency' => app()->getLocale() === 'fa' ? 'IRR' : 'EUR',
        'price' => app()->getLocale() === 'fa' ? schema_price_irr((int) $sdRaw) : $sdRaw,
        'priceValidUntil' => now()->addDays(30)->toDateString(),
        'availability' => 'https://schema.org/InStock'];
    }
  }
@endphp
{{-- Productِ بدونِ offers/review/aggregateRating در Search Console «آیتمِ
     invalid» است (خطای واقعیِ hpe-proliant-dl380-gen9 — همهٔ مدل‌ها فعلاً
     «تماس بگیرید»اند). نشانه‌گذاریِ ناقص از نبودنش بدتر است؛ بدونِ قیمت فقط
     Breadcrumb صفحه می‌ماند و با آمدنِ قیمت خودبه‌خود برمی‌گردد. --}}
@if(isset($ld['offers']))
<script type="application/ld+json">{!! schema_ld($ld, 'Product') !!}</script>
@endif
<script type="application/ld+json">{!! schema_ld(['itemListElement' => [
  ['@type' => 'ListItem', 'position' => 1, 'name' => __('ui.brand'), 'item' => lroute('home')],
  ['@type' => 'ListItem', 'position' => 2, 'name' => __('ui.srv_title'), 'item' => lroute('servers.index')],
  ['@type' => 'ListItem', 'position' => 3, 'name' => $lm['name'], 'item' => lroute('servers.show', $slug)],
]], 'BreadcrumbList') !!}</script>

<section class="container sd-wrap">
  <nav class="blog-crumbs" style="margin-bottom:16px">
    <a href="{{ lroute('home') }}">{{ __('ui.brand') }}</a><span>/</span>
    <a href="{{ lroute('servers.index') }}">{{ __('ui.srv_title') }}</a><span>/</span>
    <span>{{ $lm['name'] }}</span>
  </nav>

  <div class="sd-top">
    {{-- گالری --}}
    <div class="sd-gallery">
      @if($imgs !== [])
        <div class="sd-main" id="sd-main" role="button" tabindex="0" aria-label="{{ __('ui.srv_zoom') }}">
          <img id="sd-main-img" src="{{ $imgs[0] }}" alt="{{ \App\Services\Shop\HardwarePresentation::imageAlt($slug, $lm['name'], $imgs[0]) }}" width="960" height="720" loading="eager" decoding="async" fetchpriority="high">
          <span class="sd-zoom"><svg class="icon"><use href="#i-search"/></svg></span>
        </div>
        @if(count($imgs) > 1)
        <div class="sd-thumbs">
          @foreach($imgs as $i => $src)
            <button type="button" class="sd-thumb @if($i === 0) on @endif" data-src="{{ $src }}"><img src="{{ $src }}" alt="" loading="lazy"></button>
          @endforeach
        </div>
        @endif
      @else
        <div class="sd-main"><div class="srv-ph"><svg class="icon"><use href="#i-server"/></svg></div></div>
        <p class="sd-nophoto">{{ __('ui.srv_photos_soon') }}</p>
      @endif
    </div>

    {{-- خلاصه و خرید --}}
    <div class="sd-buy">
      <span class="sd-brand" style="color:{{ $bc }}">{{ $brand['label'] ?? $model['brand'] }}</span>
      <h1 class="sd-name">{{ $lm['name'] }}</h1>
      <p class="sd-tag">{{ $lm['tag'] }}</p>
      <div class="sd-badges">
        <span class="srv-cond {{ $model['condition'] }}">{{ $condLbl[$model['condition']] ?? '' }}</span>
        @if(!empty($model['popular']))<span class="srv-pop static">{{ __('ui.srv_popular') }}</span>@endif
      </div>
      <p class="sd-desc">{{ $lm['hero_d'] }}</p>

      <div class="sd-pricebox">
        @if(!empty($model['price_from']['contact']))
          <span class="sd-price contact">{{ __('ui.srv_quote') }}</span>
        @else
          <span class="sd-price"><small>{{ __('ui.srv_from') }}</small> {{ site_price($model['price_from']) }}</span>
          <small class="sd-pricenote">{{ __('ui.srv_price_note') }}</small>
        @endif
      </div>

      <div class="sd-ctas">
        <a class="btn btn-primary" href="{{ lroute('contact') }}"><svg class="icon"><use href="#i-headset"/></svg>{{ __('ui.srv_order') }}</a>
        @if(!empty($contact['phone_link']))
          <a class="btn btn-glass" href="tel:{{ $contact['phone_link'] }}"><svg class="icon"><use href="#i-phone"/></svg>{{ __('ui.srv_call') }}</a>
        @endif
      </div>
      <p><a class="hw-compare-link" href="{{ lroute('servers.index').'?compare='.urlencode(collect([$slug])->merge($related->keys())->take(4)->implode(',')) }}">{{ \App\Services\Shop\HardwarePresentation::text('compare_servers') }}</a></p>
      <p class="sd-deliver"><svg class="icon"><use href="#i-info"/></svg>{{ __('ui.srv_deliver') }}</p>
    </div>
  </div>

  @include('partials.hardware-guide', ['hardwareCategory' => 'server', 'hardwareSlug' => $slug])
  @include('partials.hardware-stock-quote')
  @if($partGen)
    @include('partials.hardware-topic-links', ['topicGeneration' => $partGen])
  @endif

  {{-- مشخصات --}}
  <div class="sd-specs">
    <h2>{{ __('ui.srv_specs_h') }}</h2>
    <table>
      <tbody>
        @foreach($model['specs'] as $s)
          <tr><th>{{ lc($s['label']) }}</th><td>{{ lc($s) }}</td></tr>
        @endforeach
      </tbody>
    </table>
  </div>

  {{-- توضیحِ بلند + تحلیلِ خلاقانه (سئو) --}}
  <div class="sd-about">
    <h2>{{ __('ui.srv_about_h') }}</h2>
    <p class="sd-lead">{{ $lm['desc'] }}</p>
    @if(!empty($lm['body']))
      @foreach(preg_split('/\n\s*\n/', trim($lm['body'])) as $para)
        @php $para = trim($para); @endphp
        @if($para !== '')<p>{{ $para }}</p>@endif
      @endforeach
    @endif
  </div>

  @if(!empty($lm['strengths']) || !empty($lm['weaknesses']))
  <div class="sd-analysis">
    <h2>{{ __('ui.srv_analysis_h') }}</h2>
    <div class="sd-sw">
      @if(!empty($lm['strengths']))
      <div class="sd-sw-col strong">
        <h3><svg class="icon"><use href="#i-check"/></svg>{{ __('ui.srv_strengths') }}</h3>
        <ul>@foreach($lm['strengths'] as $s)<li>{{ $s }}</li>@endforeach</ul>
      </div>
      @endif
      @if(!empty($lm['weaknesses']))
      <div class="sd-sw-col weak">
        <h3><svg class="icon"><use href="#i-info"/></svg>{{ __('ui.srv_weaknesses') }}</h3>
        <ul>@foreach($lm['weaknesses'] as $w)<li>{{ $w }}</li>@endforeach</ul>
      </div>
      @endif
    </div>
  </div>
  @endif

  @if($partGen)
  <section class="sd-analysis" aria-labelledby="server-parts-title">
    <h2 id="server-parts-title">{{ __('shop_seo.server_parts_title') }}</h2>
    <div class="sp-pro warn">
      <p>{{ __('shop_seo.server_parts_note', ['gen' => ucfirst($partGen), 'name' => $lm['name']]) }}</p>
      <div class="sp-compat">
        @foreach(['cpu', 'ram', 'disk', 'raid'] as $partCategory)
          <a class="sp-chip sm" href="{{ lroute('parts.category', $partCategory).'?gen='.$partGen }}">{{ __('shop_seo.server_part_'.$partCategory, ['gen' => ucfirst($partGen)]) }}</a>
        @endforeach
      </div>
    </div>
  </section>
  @endif

  {{-- مرتبط --}}
  @if($related->isNotEmpty())
  <div class="sd-related">
    <h2>{{ __('ui.srv_related') }}</h2>
    <div class="srv-grid">
      @foreach($related as $rslug => $rm)
        @php $rb = ($brands = config('servers.brands'))[$rm['brand']] ?? ['label' => $rm['brand'], 'color' => 'var(--cyan)']; $rlm = lc($rm);
             $rimg = img_url($rm['gallery'][0] ?? null) ?? '/assets/servers/placeholder.svg'; @endphp
        <a class="srv-card" href="{{ lroute('servers.show', $rslug) }}">
          <div class="srv-thumb"><img src="{{ $rimg }}" alt="{{ $rlm['name'] }}" loading="lazy"></div>
          <div class="srv-body">
            <span class="srv-brand" style="color:{{ $rb['color'] }}">{{ $rb['label'] }}</span>
            <h3>{{ $rlm['name'] }}</h3>
            <p class="srv-tag">{{ $rlm['tag'] }}</p>
          </div>
          <div class="srv-foot">
            @if(!empty($rm['price_from']['contact']))<span class="srv-price contact">{{ __('ui.srv_quote') }}</span>
            @else<span class="srv-price"><small>{{ __('ui.srv_from') }}</small> {{ site_price($rm['price_from']) }}</span>@endif
            <span class="srv-go">{{ __('ui.srv_view') }} <svg class="icon dir"><use href="#i-arrow"/></svg></span>
          </div>
        </a>
      @endforeach
    </div>
  </div>
  @endif
</section>

{{-- راهنماهای بلاگ (پل محصول→بلاگ — ممیزی ۳) --}}
@include('partials.product-guides', ['guidesCat' => config('blog.product_guides.servers')])

{{-- لایت‌باکسِ گالری — فقط وقتی عکسِ واقعی هست (وگرنه img با src خالی = عکسِ شکسته) --}}
@if($imgs !== [])
<div class="sd-lightbox" id="sd-lightbox" hidden>
  <button type="button" class="sd-lb-close" id="sd-lb-close" aria-label="{{ __('ui.close') }}"><svg class="icon"><use href="#i-x"/></svg></button>
  <img id="sd-lb-img" src="" alt="{{ $lm['name'] }}">
</div>
@endif

<script>
(function(){
  var main = document.getElementById('sd-main-img');
  var thumbs = document.querySelectorAll('.sd-thumb');
  thumbs.forEach(function(t){
    t.addEventListener('click', function(){
      var src = t.getAttribute('data-src'); if (!src || !main) return;
      main.src = src;
      thumbs.forEach(function(x){ x.classList.toggle('on', x === t); });
    });
  });
  // لایت‌باکس
  var lb = document.getElementById('sd-lightbox'), lbImg = document.getElementById('sd-lb-img');
  var open = function(){ if (!lb || !main) return; lbImg.src = main.src; lb.hidden = false; document.body.style.overflow = 'hidden'; };
  var close = function(){ if (!lb) return; lb.hidden = true; document.body.style.overflow = ''; };
  var m = document.getElementById('sd-main');
  if (m) { m.addEventListener('click', open); m.addEventListener('keydown', function(e){ if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } }); }
  document.getElementById('sd-lb-close')?.addEventListener('click', close);
  lb?.addEventListener('click', function(e){ if (e.target === lb) close(); });
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape') close(); });
})();
</script>
@endsection
