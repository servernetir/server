{{--
  صفحهٔ محصولِ فروشگاهِ قطعات — طراحیِ دوم (تأییدِ مالک، ۶ دسامبر ۲۰۲۶).

  همان داده و همان محتوای `part-detail` (عنوان، توضیح، JSON-LD، مشخصات، معرفی،
  راهنما، چک‌لیست، استعلام، لینک‌های داخلی، محصولاتِ مرتبط)؛ فقط چیدمان و
  تعامل عوض شده است:
    • گالریِ «صحنه»ای با قابِ ثابت و بندانگشتی‌ها، به‌جای دو عکسِ نابرابر کنارِ هم
    • کاشی‌های مشخصاتِ کلیدی با شمارندهٔ متحرک
    • نوارِ ناوبریِ چسبانِ بخش‌ها با نشانگرِ بخشِ فعال
    • نوارِ خریدِ پایینِ صفحه روی موبایل
    • نشانِ شیشه‌ایِ دسته، کارت‌های GlowCard، جدولِ مقایسهٔ سریع و پرسش‌های پرتکرار
  ⚠️ فقط به داده‌ای که `PartsShopController::show` می‌دهد تکیه دارد؛ کنترلر عوض نشده است.
--}}
@extends('layouts.site')
@section('title', __('shop_seo.part_title', ['name' => $part->label()]))
@section('description', \App\Services\Shop\HardwarePresentation::productDescription($part->label(), $part->summary[app()->getLocale()] ?? $part->summary['fa'] ?? __('ui.parts_desc')))
@php $hardwareShots = array_values(array_filter(array_map('img_url', (array) ($part->gallery ?? [])))); @endphp
@if($hardwareShots) @section('image', url($hardwareShots[0])) @endif
@include('partials.hardware-assets')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/part-v2.css') }}?v=20261206-2">
@endpush
@section('content')

@php
    $loc     = app()->getLocale();
    $label   = $meta[$loc] ?? $meta['fa'];
    $price   = $part->displayPrice();
    $gens    = (array) ($part->compat_gens ?? []);
    $hwMeta  = \App\Services\Shop\HardwarePresentation::metadata($part->slug);
    $specs   = (array) ($part->specs ?? []);
    $body    = $part->body[$loc] ?? $part->body['fa'] ?? null;
    $paras   = $body ? array_values(array_filter(array_map('trim', preg_split('/\R{2,}/u', $body)))) : [];
    $tag     = $part->tagline[$loc] ?? $part->tagline['fa'] ?? null;
    $sum     = $part->summary[$loc] ?? $part->summary['fa'] ?? null;
    $catIcon = $categories[$part->category]['icon'] ?? 'cpu';

    // کاشی‌های کلیدی: شش ردیفِ اولِ مشخصات که مقدارِ کوتاه دارند.
    $keySpecs = collect($specs)
        ->map(fn ($row) => ['label' => lc((array) ($row['label'] ?? [])), 'value' => (string) lc((array) ($row['value'] ?? []))])
        ->filter(fn ($r) => $r['value'] !== '' && $r['value'] !== $part->label() && mb_strlen($r['value']) <= 22)
        ->take(6)
        ->values();

    $attrs    = (array) ($part->attrs ?? []);
    $units    = (int) ($attrs['cores'] ?? 8);
    $catLabel = $label;
    $condTxt  = \App\Services\Shop\HardwarePresentation::condition($part->condition);
    $stockTxt = \App\Services\Shop\HardwarePresentation::stock($part);

    // مقایسهٔ سریع: ویژگی‌های عددیِ همین قطعه در برابرِ حداکثر سه گزینهٔ نزدیک.
    $vsParts = collect([$part])->merge($related->take(3))->values();
    $vsRows  = [];
    foreach (\App\Models\ServerPart::ATTR_LABELS as $key => $meta2) {
        if (! is_numeric($attrs[$key] ?? null)) {
            continue;
        }
        $vals = $vsParts->map(fn ($p) => is_numeric(((array) ($p->attrs ?? []))[$key] ?? null) ? (float) $p->attrs[$key] : null)->all();
        $nums = array_filter($vals, fn ($v) => $v !== null);
        $best = count($nums) > 1 ? (($meta2['higher_better'] ?? true) ? max($nums) : min($nums)) : null;
        $vsRows[] = ['label' => $meta2[$loc] ?? $meta2['en'], 'unit' => $meta2['unit'] ?? '', 'vals' => $vals, 'best' => $best];
    }

    // پرسش‌های متداول — فقط از داده‌ای که همین صفحه نشان می‌دهد ساخته می‌شوند.
    $priceNote = $part->localToman() !== null ? __('shop_seo.part_compat_note') : __('ui.parts_eur_note');
    $faq = [];
    if ($keySpecs->isNotEmpty()) {
        $faq[] = [__('part_page.faq_specs_q', ['name' => $part->label()]),
                  $keySpecs->map(fn ($r) => $r['label'].': '."\u{2068}".$r['value']."\u{2069}")->implode(' · ')];
    }
    if ($gens) {
        $faq[] = [__('part_page.faq_compat_q', ['name' => $part->label()]),
                  __('part_page.faq_compat_a', ['name' => $part->label(), 'gens' => implode('، ', array_map(fn ($g) => str_replace('gen', 'Gen', $g), $gens)), 'note' => __('shop_seo.part_compat_note')])];
    }
    $faq[] = [__('part_page.faq_cond_q', ['name' => $part->label()]),
              __('part_page.faq_cond_a', ['cond' => $condTxt, 'stock' => $stockTxt, 'photo' => \App\Services\Shop\HardwarePresentation::text('photo_reference')])];
    $faq[] = [__('part_page.faq_price_q', ['name' => $part->label()]),
              $price !== null
                ? __('part_page.faq_price_a', ['name' => $part->label(), 'price' => $price, 'note' => $priceNote])
                : __('part_page.faq_price_quote', ['copy' => __('shop_seo.stock_copy')])];
    $faq[] = [__('part_page.faq_quote_q'), __('shop_seo.stock_copy')];

    $faqLd = [
        '@'.'context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn ($qa) => [
            '@type' => 'Question', 'name' => $qa[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $qa[1]],
        ], $faq),
    ];

    $ld = [
        '@'.'context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $part->label(),
        'category' => $label,
        'brand' => ['@type' => 'Brand', 'name' => $part->brand],
        'url' => lroute('parts.show', [$part->category, $part->slug]),
    ];
    if ($hardwareShots) {
        $ld['image'] = array_map(fn ($u) => url($u), $hardwareShots);
    }
    if ($sum) {
        $ld['description'] = $sum;
    }
    if (in_array($part->condition, ['new', 'refurb', 'used'], true)) {
        $ld['itemCondition'] = 'https://schema.org/'.(['new' => 'NewCondition', 'refurb' => 'RefurbishedCondition', 'used' => 'UsedCondition'][$part->condition]);
    }
    if ($offer = \App\Services\Shop\HardwarePresentation::offer($part)) {
        $ld['offers'] = $offer;
    }
    $ld['sku'] = $part->slug;
    if (!empty($attrs['part_number'])) {
        $ld['mpn'] = $attrs['part_number'];
    }
    if ($part->brand === '') {
        unset($ld['brand']);
    }
    if ($specs) {
        $ld['additionalProperty'] = array_values(array_map(fn ($row) => [
            '@type' => 'PropertyValue',
            'name' => (string) lc((array) ($row['label'] ?? [])),
            'value' => (string) lc((array) ($row['value'] ?? [])),
        ], $specs));
    }

    $crumbs = [
        '@'.'context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('ui.parts_title'), 'item' => lroute('parts.index')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $label, 'item' => lroute('parts.category', $part->category)],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $part->label()],
        ],
    ];

    $quoteUrl   = lroute('contact', ['part' => $part->slug]).'#hardware-quote';
    $compareAction = lroute('parts.compare');
    $compareSelection = collect([$part->slug])->merge($related->pluck('slug')->take(3))->implode(',');

    $sections = array_filter([
        'pv-specs'    => $specs ? __('ui.parts_specs') : null,
        'pv-vs'       => count($vsRows) && $vsParts->count() > 1 ? __('part_page.vs_title') : null,
        'pv-overview' => $paras ? __('ui.parts_overview') : null,
        'pv-guide'    => \App\Services\Shop\HardwarePresentation::text('decision_guide'),
        'pv-check'    => __('shop_seo.part_check_title', ['name' => $part->label()]),
        'pv-faq'      => __('part_page.faq_title', ['name' => $part->label()]),
        'pv-related'  => $related->isNotEmpty() ? __('ui.parts_related') : null,
    ]);
@endphp

@push('head')
@if(isset($ld['offers']))
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
<script type="application/ld+json">{!! json_encode($faqLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script type="application/ld+json">{!! json_encode($crumbs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

<div class="pv" id="pv">

{{-- ═══════════════ HERO ═══════════════ --}}
<section class="pv-hero">
  <div class="pv-hero-bg" aria-hidden="true"><i class="pv-orb a"></i><i class="pv-orb b"></i></div>
  <div class="container">
    <nav class="pv-crumbs" aria-label="breadcrumb">
      <a href="{{ lroute('home') }}">{{ __('ui.brand') }}</a><span aria-hidden="true">›</span>
      <a href="{{ lroute('parts.index') }}">{{ __('ui.parts_title') }}</a><span aria-hidden="true">›</span>
      <a href="{{ lroute('parts.category', $part->category) }}">{{ $label }}</a><span aria-hidden="true">›</span>
      <span aria-current="page">{{ $part->label() }}</span>
    </nav>

    <div class="pv-top">

      {{-- گالری --}}
      <div class="pv-gallery pv-in" data-pv-gallery>
        @if($hardwareShots)
          <figure class="pv-stage">
            <div class="pv-stage-grid" aria-hidden="true"></div>
            @foreach($hardwareShots as $i => $shot)
              <img src="{{ $shot }}"
                   alt="{{ \App\Services\Shop\HardwarePresentation::imageAlt($part->slug, $part->label(), $shot) }}"
                   width="960" height="720" decoding="async"
                   @if($i === 0) fetchpriority="high" @endif
                   loading="{{ $i === 0 ? 'eager' : 'lazy' }}"
                   data-pv-slide="{{ $i }}"
                   @class(['pv-slide', 'svg' => str_ends_with($shot, '.svg'), 'on' => $i === 0])>
            @endforeach
            <span class="pv-stage-badge">
              <svg class="icon"><use href="#i-{{ $catIcon }}"/></svg>{{ $part->brand }}
            </span>
            @if(count($hardwareShots) > 1)
              <span class="pv-stage-count" aria-hidden="true"><bdi dir="ltr"><b data-pv-idx>1</b> / {{ count($hardwareShots) }}</bdi></span>
            @endif
            <button type="button" class="pv-zoom" data-pv-open aria-label="{{ __('ui.parts_overview') }}">
              <svg class="icon"><use href="#i-search"/></svg>
            </button>
          </figure>

          @if(count($hardwareShots) > 1)
            <div class="pv-thumbs" role="tablist">
              @foreach($hardwareShots as $i => $shot)
                <button type="button" role="tab" data-pv-thumb="{{ $i }}"
                        aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                        @class(['pv-thumb', 'on' => $i === 0])>
                  <img src="{{ $shot }}" alt="" width="96" height="72" loading="lazy" decoding="async">
                </button>
              @endforeach
            </div>
          @endif

          @if(!empty($hwMeta['credit']))
            <p class="pv-credit"><svg class="icon"><use href="#i-info"/></svg>{{ \App\Services\Shop\HardwarePresentation::text('reference_image') }}: {{ $hwMeta['credit']['title'] }}</p>
          @endif
        @elseif(isset(\App\Models\ServerPart::EQUIPMENT_CATEGORIES[$part->category]))
          <figure class="pv-stage">@include('partials.equipment-schematic')</figure>
        @else
          <figure class="pv-stage pv-stage-empty">
            <div class="pv-stage-grid" aria-hidden="true"></div>
            @if(!empty($attrs['part_number']) || $part->condition === 'catalog')
              <div class="sn-part-plate" dir="ltr">
                <svg class="icon"><use href="#i-{{ $catIcon }}"/></svg>
                <span>{{ $part->brand }}</span>
                <strong>{{ $attrs['part_number'] ?? $part->label() }}</strong>
                @if($gens)<span>{{ implode(' · ', array_map('ucfirst', $gens)) }}</span>@endif
              </div>
            @else
              <svg class="icon pv-stage-icon"><use href="#i-{{ $catIcon }}"/></svg>
            @endif
          </figure>
        @endif
      </div>

      {{-- معرفی --}}
      <div class="pv-info pv-in" style="--d:.08s">
        <div class="pv-pills">
          <span class="pv-pill brand">{{ $part->brand }}</span>
          <span class="pv-pill cond {{ $part->condition }}">{{ \App\Services\Shop\HardwarePresentation::condition($part->condition) }}</span>
          <span @class(['pv-pill', 'stock', 'out' => ! $part->in_stock])><i class="pv-dot"></i>{{ \App\Services\Shop\HardwarePresentation::stock($part) }}</span>
        </div>

        <h1 class="sp-detail-name">{{ $part->label() }}</h1>

        @if($tag)
          <p class="sp-detail-tag">{{ $tag }}</p>
        @endif

        @if($sum)
          <p class="sp-detail-sum">{{ $sum }}</p>
        @endif

        <div class="pv-compat">
          <span class="pv-compat-k"><svg class="icon"><use href="#i-server"/></svg>{{ __('ui.parts_compat') }}</span>
          @if($gens)
            @foreach($gens as $g)
              <a class="pv-gen" href="{{ lroute('servers.generation', $g) }}">{{ str_replace('gen', 'Gen', $g) }}</a>
            @endforeach
          @else
            <span class="pv-compat-v">{{ \App\Services\Shop\HardwarePresentation::compatibility($part) }}</span>
          @endif
        </div>

        {{-- کارتِ خرید --}}
        <aside class="sp-buy" id="pv-buy">
          <div class="pv-buy-price">
            @if($price === null)
              <span class="pv-price contact">{{ __('ui.parts_quote') }}</span>
            @else
              <span class="pv-price">{{ $price }}</span>
              <span class="pv-price-note">{{ $priceNote }}</span>
            @endif
          </div>
          <div class="pv-buy-actions">
            <a class="btn btn-primary pv-cta" href="{{ $quoteUrl }}">
              <svg class="icon"><use href="#i-headset"/></svg>{{ __('ui.parts_quote') }}
            </a>
            {{-- «مقایسه» و «افزودن به مقایسه» یکی شدند: یک دکمهٔ دووضعیتی روی همان
                 چک‌باکسِ `.sp-cmp-box` که نوارِ شناورِ مقایسه می‌شنود. --}}
            <label class="btn btn-glass pv-cmp-toggle">
              <input type="checkbox" class="sp-cmp-box" value="{{ $part->slug }}">
              <svg class="icon pv-cmp-off"><use href="#i-plus"/></svg><svg class="icon pv-cmp-on"><use href="#i-check"/></svg>
              <span class="pv-cmp-off">{{ __('ui.parts_compare_add') }}</span><span class="pv-cmp-on">{{ __('part_page.cmp_added') }}</span>
            </label>
          </div>
        </aside>
      </div>
    </div>

    @include('partials.parts-rental', ['rentalCategory' => $part->category])

    {{-- کاشی‌های مشخصاتِ کلیدی --}}
    @if($keySpecs->isNotEmpty())
      <ul class="pv-stats" data-pv-glow-scope>
        <li class="pv-emblem pv-glow pv-in" data-glow>
          <span class="pv-glow-o" aria-hidden="true"></span>
          @include('partials.part-emblem', ['emblemCat' => $part->category, 'emblemUnits' => $units])
          <span class="pv-emblem-cap">
            <b>{{ $catLabel }}</b>
            <small><bdi>{{ $part->brand }}</bdi>@if($part->category === 'cpu' && isset($attrs['cores'])) · {{ __('part_page.emblem_units', ['count' => $attrs['cores']]) }}@endif</small>
          </span>
        </li>
        @foreach($keySpecs as $i => $ks)
          @php
            // فقط عددِ ابتدای مقدار شمرده می‌شود («2.6 GHz» ⇒ 2.6 + « GHz»)؛
            // مقدارِ متنی (مثلاً «Ivy Bridge-EP») همان‌طور که هست می‌ماند.
            $num = preg_match('/^(\d+(?:\.\d+)?)(.*)$/u', $ks['value'], $mm) ? $mm : null;
          @endphp
          <li class="pv-stat pv-glow pv-in" data-glow style="--d:{{ 0.05 * $i }}s">
            <span class="pv-glow-o" aria-hidden="true"></span>
            <span class="pv-stat-k">{{ $ks['label'] }}</span>
            <b class="pv-stat-v" dir="ltr">
              @if($num)
                <span data-pv-count="{{ $num[1] }}">{{ $num[1] }}</span><small>{{ $num[2] }}</small>
              @else
                {{ $ks['value'] }}
              @endif
            </b>
          </li>
        @endforeach
      </ul>
    @endif
  </div>
</section>

{{-- ═══════════════ ناوبریِ بخش‌ها ═══════════════ --}}
<nav class="pv-tabs" aria-label="{{ $part->label() }}">
  <i class="pv-progress" data-pv-progress aria-hidden="true"></i>
  <div class="container pv-tabs-in">
    @foreach($sections as $id => $title)
      <a href="#{{ $id }}" data-pv-tab="{{ $id }}">{{ \Illuminate\Support\Str::limit($title, 34) }}</a>
    @endforeach
    <a class="pv-tabs-cta" href="{{ $quoteUrl }}">
      @if($price !== null)<b>{{ $price }}</b>@endif
      <span>{{ __('ui.parts_quote') }}</span>
    </a>
  </div>
</nav>

{{-- ═══════════════ بدنه ═══════════════ --}}
<div class="container pv-shell">
  <div class="sp-main">

    @if($specs)
      <section class="pv-sec" id="pv-specs">
        <h2 class="pv-h2"><svg class="icon"><use href="#i-list"/></svg>{{ __('ui.parts_specs') }}</h2>
        {{-- ⚠️ کلاس‌های `sp-spec-table`، `sp-detail-*` و `sp-body` قراردادِ آزمون‌های
             محتوای چندزبانه‌اند (XPath با @class دقیق)؛ ظاهرِ تازه از `.pv` می‌آید. --}}
        <div class="pv-spec">
          <table class="sp-spec-table">
            <tbody>
            @foreach($specs as $row)
              <tr class="pv-spec-row">
                <th scope="row" class="pv-spec-k">{{ lc((array) ($row['label'] ?? [])) }}</th>
                {{-- 🔴 بدونِ `fa_num()`: مقدار شمارهٔ فنی است («LGA2011»)، نه کمیت. --}}
                <td class="pv-spec-v" dir="auto">{{ lc((array) ($row['value'] ?? [])) }}</td>
                <td class="pv-spec-c">
                  <button type="button" class="pv-copy" data-pv-copy="{{ lc((array) ($row['value'] ?? [])) }}" aria-label="copy">
                    <svg class="icon"><use href="#i-copy"/></svg>
                  </button>
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      </section>
    @endif

    @if(isset($sections['pv-vs']))
      <section class="pv-sec" id="pv-vs">
        <h2 class="pv-h2"><svg class="icon"><use href="#i-gauge"/></svg>{{ __('part_page.vs_title') }}</h2>
        <p class="pv-muted">{{ __('part_page.vs_note') }}</p>
        <div class="pv-vs-wrap">
          <table class="pv-vs">
            <thead>
              <tr>
                <th scope="col"></th>
                @foreach($vsParts as $j => $vp)
                  <th scope="col" @class(['me' => $j === 0])>
                    @if($j === 0)<span class="pv-vs-me">{{ __('part_page.vs_this') }}</span>@endif
                    @if($j === 0){{ $vp->label() }}@else<a href="{{ lroute('parts.show', [$vp->category, $vp->slug]) }}">{{ $vp->label() }}</a>@endif
                  </th>
                @endforeach
              </tr>
            </thead>
            <tbody>
              @foreach($vsRows as $row)
                <tr>
                  <th scope="row">{{ $row['label'] }}</th>
                  @foreach($row['vals'] as $j => $v)
                    @php $pct = ($v !== null && $row['best']) ? max(6, min(100, round($v / max($row['vals']) * 100))) : 0; @endphp
                    <td @class(['me' => $j === 0, 'best' => $v !== null && $row['best'] !== null && (float) $v === (float) $row['best']])>
                      @if($v === null)
                        <span class="pv-vs-na">—</span>
                      @else
                        <span class="pv-vs-v" dir="ltr">{{ rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') }}<small>{{ $row['unit'] }}</small></span>
                        <i class="pv-vs-bar" style="--w:{{ $pct }}%"></i>
                      @endif
                    </td>
                  @endforeach
                </tr>
              @endforeach
              <tr class="pv-vs-price">
                <th scope="row">{{ __('part_page.vs_price') }}</th>
                @foreach($vsParts as $j => $vp)
                  <td @class(['me' => $j === 0])>{{ $vp->displayPrice() ?? __('ui.parts_quote') }}</td>
                @endforeach
              </tr>
            </tbody>
          </table>
        </div>
        <form class="sn-compare-form" method="get" action="{{ $compareAction }}">
          <input type="hidden" name="parts" value="{{ $compareSelection }}">
          <button type="submit" class="pv-vs-open">{{ __('part_page.vs_open') }} <svg class="icon dir" aria-hidden="true"><use href="#i-arrow"/></svg></button>
        </form>
      </section>
    @endif

    @if($paras)
      <section class="pv-sec" id="pv-overview">
        <h2 class="pv-h2"><svg class="icon"><use href="#i-book"/></svg>{{ __('ui.parts_overview') }}</h2>
        {{-- ⚠️ `{{ }}` و نه `{!! !!}`: متن از پنلِ مدیریت می‌آید. --}}
        <div class="pv-article"><div class="sp-body">{{ $body }}</div></div>
      </section>
    @endif

    <div class="pv-sec" id="pv-guide">
      @if(!empty($attrs['reference_docs']) && is_array($attrs['reference_docs']))
        <nav class="hw-related-links sn-guides" aria-label="HPE QuickSpecs">
          @foreach($attrs['reference_docs'] as $ref)
            @php
              $modelRef = ['a00073551enw'=>'DL380 Gen12','a50006984enw'=>'DL360 Gen12','a50004307enw'=>'DL380 Gen11','a50004309enw'=>'DL380a Gen11','a00008180enw'=>'DL380 Gen10','a50002553enw'=>'DL380 Gen10 Plus','c04346247'=>'DL380 Gen9','c04123238'=>'DL380p Gen8'][$ref] ?? null;
            @endphp
            @if($modelRef)
              <a dir="ltr" href="https://www.hpe.com/psnow/doc/{{ $ref }}" target="_blank" rel="noopener noreferrer">HPE QuickSpecs · {{ $modelRef }} ↗</a>
            @endif
          @endforeach
        </nav>
      @endif
      @if(!empty($hwMeta['benefit']) && !empty($hwMeta['limitation']))
        <section class="hw-guide">
          <h2>{{ __('equipment.decide') }}</h2>
          <div class="hw-guide-grid">
            <article class="pro"><h3>{{ __('equipment.benefit') }}</h3><p>{{ lc($hwMeta['benefit']) }}</p></article>
            <article class="con"><h3>{{ __('equipment.limitation') }}</h3><p>{{ lc($hwMeta['limitation']) }}</p></article>
          </div>
          <a href="{{ lroute('parts.planner') }}">{{ __('equipment.planner_title') }}</a>
        </section>
      @endif
      @include('partials.hardware-guide', ['hardwareCategory' => $part->category, 'hardwareSlug' => $part->slug])
    </div>

    <section class="hw-guide pv-check" id="pv-check">
      <h2>{{ __('shop_seo.part_check_title', ['name' => $part->label()]) }}</h2>
      <p>{{ __('shop_seo.part_check_intro') }}</p>
      <ol class="pv-checklist">
        @foreach((array) __('shop_seo.checks.'.$part->category) as $check)
          <li><span class="pv-tick" aria-hidden="true"><svg class="icon"><use href="#i-check"/></svg></span>{{ $check }}</li>
        @endforeach
      </ol>
      <p>{{ __('shop_seo.part_compat_note') }}</p>
    </section>

    <section class="pv-sec" id="pv-faq">
      <h2 class="pv-h2"><svg class="icon"><use href="#i-message"/></svg>{{ __('part_page.faq_title', ['name' => $part->label()]) }}</h2>
      <div class="pv-faq">
        @foreach($faq as $i => $qa)
          <details class="faq pv-faq-item" @if($i === 0) open @endif>
            <summary>{{ $qa[0] }}<svg class="icon"><use href="#i-plus"/></svg></summary>
            <div class="body">{{ $qa[1] }}</div>
          </details>
        @endforeach
      </div>
    </section>

    @include('partials.hardware-stock-quote', ['quoteSlug' => $part->slug, 'quoteLabel' => __('ui.parts_quote')])
    @if($part->category === 'gpu')
      <p class="hw-note"><a href="{{ lroute('gpu') }}">{{ __('shop_seo.rent_gpu') }}</a></p>
    @endif
    @include('partials.hardware-topic-links', ['topicCategory' => $part->category])

    @if($related->isNotEmpty())
      <section class="pv-sec" id="pv-related">
        <h2 class="pv-h2"><svg class="icon"><use href="#i-sparkles"/></svg>{{ __('ui.parts_related') }}</h2>
        <p class="pv-muted">{{ __('shop_seo.part_compare_note') }}</p>
        <div class="sp-grid pv-related">
          @foreach($related as $r)
            @include('partials.part-card', ['part' => $r])
          @endforeach
        </div>
        <nav class="hw-related-links" aria-label="{{ __('ui.parts_compare') }}">
          @foreach($related as $r)
            <form class="sn-compare-form" method="get" action="{{ $compareAction }}">
              <input type="hidden" name="parts" value="{{ $part->slug.','.$r->slug }}">
              <button type="submit">{{ __('shop_seo.part_compare', ['name' => $part->label(), 'other' => $r->label()]) }}</button>
            </form>
          @endforeach
        </nav>
      </section>
    @endif
  </div>

  <aside class="pv-aside">
    @include('partials.parts-sidebar', ['activeCat' => $part->category])
  </aside>
</div>

{{-- نوارِ خریدِ موبایل --}}
<div class="pv-dock" data-pv-dock aria-hidden="true">
  <div>
    <b>{{ $part->label() }}</b>
    <span>{{ $price ?? __('ui.parts_quote') }}</span>
  </div>
  <a class="btn btn-primary" href="{{ $quoteUrl }}" tabindex="-1">{{ __('ui.parts_quote') }}</a>
</div>

{{-- نمایشِ بزرگِ تصویر --}}
@if($hardwareShots)
<dialog class="pv-lightbox" data-pv-lightbox>
  <form method="dialog"><button class="pv-lb-close" aria-label="close"><svg class="icon"><use href="#i-x"/></svg></button></form>
  <img src="{{ $hardwareShots[0] }}" alt="{{ $part->label() }}" data-pv-lb-img>
</dialog>
@endif

</div>

@include('partials.parts-compare-bar')
<script src="{{ asset('assets/js/part-v2.js') }}?v=20261206-1" defer></script>
@endsection
