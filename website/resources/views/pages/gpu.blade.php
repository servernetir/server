{{--
  سرور گرافیکی ساعتی — /gpu (fa / en / tr؛ ru / az / fr / ar از صفحهٔ اشتراکی).

  ⚠️ هیچ عددی در این ویو ساخته نمی‌شود؛ همه از GpuController می‌آید که خودش از
     CloudPlan می‌خواند. عددِ سخت‌کد این‌جا = قیمتِ دروغ در آیندهٔ نزدیک.
  ⚠️ نخستین بستهٔ در-جریان `.section` است (نه `.hero`) تا جبرانِ هدر را از
     `#main` بگیرد و دو بار جبران نکند (FixedHeaderOffsetTest).
  ⚠️ استایل درجاست با پیشوندِ `gpu-` — site.css مرزِ agentِ دیگری است و کلاسِ
     نبود، بی‌خطا بی‌استایل رندر می‌شود.
  🔴 هر مقداری که واردِ جاوااسکریپت می‌شود از `@json()` می‌رود، نه `{{ }}` —
     قاعدهٔ ثبت‌شده: کوتیشنِ escape‌شده کلِ بلوکِ inline را می‌کُشد.
--}}
@extends('layouts.site')

@php
  $gpuHours = $isFa ? fa_num((string) $minHours) : (string) $minHours;
  $selectedCard = collect($cards)->firstWhere('slug', old('plan', request()->query('card'))) ?? ($cards[0] ?? null);
  $askedApp = is_string(request()->query('app')) ? 'gpu-'.request()->query('app') : '';
  $selectedApp = old('image', in_array($askedApp, $selectedCard['apps'] ?? [], true) ? $askedApp : (in_array('gpu-jupyter', $selectedCard['apps'] ?? [], true) ? 'gpu-jupyter' : ($selectedCard['apps'][0] ?? '')));
  $appDescriptions = ['gpu-ollama' => 'gpu_app_llm_d', 'gpu-comfyui' => 'gpu_app_img_d', 'gpu-jupyter' => 'gpu_app_nb_d'];

  $gpuMetaD = $fromHourly
      ? __('ui.gpu_meta_d', ['price' => $fromHourly])
      : __('ui.gpu_meta_d_nop');

  // Describe the service without claiming that interruptible capacity is
  // reserved or exposing infrastructure names. The configurator owns quotes.
  $gpuService = [
      'name' => __('ui.gpu_h1'),
      'description' => $gpuMetaD,
      'url' => lroute('gpu'),
      'serviceType' => __('ui.gpu_h1'),
      'provider' => ['@'.'id' => rtrim((string) config('app.url'), '/').'/#organization'],
  ];

  $gpuUses = [
      ['i' => 'cpu',   't' => __('ui.gpu_use1_t'), 'd' => __('ui.gpu_use1_d')],
      ['i' => 'zap',   't' => __('ui.gpu_use2_t'), 'd' => __('ui.gpu_use2_d')],
      ['i' => 'flow',  't' => __('ui.gpu_use3_t'), 'd' => __('ui.gpu_use3_d')],
  ];

  /*
  | ⚠️ آرایه **این‌جا** ساخته می‌شود نه درونِ `@json([...])`.
  |
  | تلهٔ ثبت‌شدهٔ Blade: `@json()` با آرایهٔ درون‌خطی پارسر را می‌شکند
  | («Unclosed '[' … does not match ')'») و صفحه ۵۰۰ می‌دهد. همین یک بار هم
  | این‌جا رخ داد و تست گرفتش.
  */
  $gpuCfg = [
      'fa'      => $isFa,
      'unit'    => $isFa ? 'تومان' : null,
      'rate'    => cloud_eur_rate(),
      'perHour' => __('ui.gpu_per_hour'),
      'apps' => array_column($cards, 'apps', 'slug'),
      'minHours' => $minHours,
      'minCredit' => __('ui.gpu_min_credit', ['amount' => '{amount}']),
  ];

  $gpuCrumbs = [[
      '@'.'type' => 'BreadcrumbList',
      'itemListElement' => [
          ['@'.'type' => 'ListItem', 'position' => 1, 'name' => __('ui.brand'), 'item' => lroute('home')],
          ['@'.'type' => 'ListItem', 'position' => 2, 'name' => __('ui.gpu_h1'), 'item' => lroute('gpu')],
      ],
  ]];
@endphp

@php
    $intlPurchase = in_array(app()->getLocale(), ['en','tr','ru','fr','ar','az'], true);
@endphp
@section('title', $intlPurchase ? __('crypto-vps.gpu_title') : (__('ui.gpu_meta_t')))
@section('description', $intlPurchase ? __('crypto-vps.gpu_description') : ($gpuMetaD))
@push('head')
@include('partials.gpu-styles')
@endpush

@section('content')
<script type="application/ld+json">{!! schema_ld($gpuService, 'Service') !!}</script>
<script type="application/ld+json">{!! schema_ld($gpuCrumbs[0], 'BreadcrumbList') !!}</script>

<style>
  .gpu-wrap{max-width:1120px;margin:0 auto;padding:0 20px}
  .gpu-head{text-align:center;margin:0 0 34px}
  .gpu-head h1{font-size:clamp(26px,4vw,40px);margin:0 0 12px;line-height:1.35}
  .gpu-head p{color:var(--muted);font-size:15.5px;line-height:2;max-width:680px;margin:0 auto}
  .gpu-from{display:inline-block;margin-top:16px;padding:7px 16px;border-radius:999px;
    background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.28);color:var(--cyan);font-size:14px}

  /* چیپ‌های اعتماد زیرِ تیتر */
  .gpu-chips{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-top:18px}
  .gpu-chip{display:inline-flex;align-items:center;gap:7px;padding:7px 14px;border-radius:999px;
    background:var(--surface);border:1px solid var(--line-2);color:var(--muted);font-size:13px}
  .gpu-chip .icon{width:15px;height:15px;color:var(--cyan)}

  /* 🔴 صداقتِ «قطع‌شدنی» حذف نشده — بازروایت شده. متن هنوز صریح می‌گوید
     ماشین ممکن است جابه‌جا شود و برای کارِ بی‌وقفه مناسب نیست؛ فقط به‌جای
     نوارِ زردِ ترسناک، به‌عنوانِ «چرا این قیمت ممکن است» گفته می‌شود.
     همان تستِ GpuPageTest همچنان وجود و جایگاهش (پیش از پیکربند) را قفل می‌کند. */
  .gpu-warn{margin:0 auto 34px;max-width:900px;border-radius:16px;padding:20px 22px;
    background:linear-gradient(135deg,rgba(34,211,238,.07),rgba(34,211,238,.02));
    border:1px solid rgba(34,211,238,.25)}
  .gpu-warn b{display:block;color:var(--cyan);font-size:15px;margin:0 0 8px}
  .gpu-warn p{margin:0;color:var(--muted);font-size:13.5px;line-height:2.1}

  /* «چطور کار می‌کند» — سه گامِ شماره‌دار */
  .gpu-how{margin:44px 0 0}
  .gpu-how h2{text-align:center;font-size:20px;margin:0 0 22px}
  .gpu-how-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px}
  .gpu-step-card{position:relative;background:var(--surface);border:1px solid var(--line);
    border-radius:14px;padding:20px 18px 18px}
  .gpu-step-n{position:absolute;top:-13px;inset-inline-start:16px;width:26px;height:26px;
    border-radius:999px;background:var(--cyan);color:#04252b;font-size:13.5px;font-weight:700;
    display:flex;align-items:center;justify-content:center}
  .gpu-step-card b{display:block;font-size:14.5px;margin:4px 0 7px}
  .gpu-step-card p{margin:0;color:var(--muted);font-size:13px;line-height:2}

  /* برنامه‌های آماده */
  .gpu-apps{margin:44px 0 0;text-align:center}
  .gpu-apps h2{font-size:20px;margin:0 0 6px}
  .gpu-apps > p{color:var(--muted);font-size:13.5px;margin:0 0 20px}
  .gpu-apps-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px;text-align:start}
  .gpu-app{background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:18px}
  .gpu-app b{display:block;font-size:14.5px;margin:0 0 6px}
  .gpu-app b small{color:var(--dim);font-weight:400;margin-inline-start:6px;font-size:11.5px}
  .gpu-app p{margin:0;color:var(--muted);font-size:12.5px;line-height:2}

  .gpu-cfg{display:grid;grid-template-columns:1fr 320px;gap:22px;align-items:start}
  @media(max-width:900px){.gpu-cfg{grid-template-columns:1fr}}

  .gpu-panel{background:var(--surface);border:1px solid var(--line);border-radius:16px;overflow:hidden}
  .gpu-panel-h{padding:16px 18px;border-bottom:1px solid var(--line)}
  .gpu-panel-h h2{margin:0 0 4px;font-size:16px}
  .gpu-panel-h span{color:var(--muted);font-size:13px}

  .gpu-cards{display:grid;gap:0}
  .gpu-card{display:grid;grid-template-columns:24px 1fr auto;gap:14px;align-items:center;
    padding:15px 18px;border-top:1px solid var(--line);cursor:pointer;transition:background .15s}
  .gpu-card:first-child{border-top:0}
  .gpu-card:hover{background:var(--surface-2)}
  .gpu-card.on{background:rgba(34,211,238,.07)}
  .gpu-card input{margin:0;width:17px;height:17px;accent-color:var(--cyan)}
  .gpu-card b{display:block;font-size:15px;margin:0 0 3px}
  .gpu-card .gpu-spec{color:var(--muted);font-size:12.5px}
  .gpu-card .gpu-rate{text-align:end;white-space:nowrap;font-size:14px;color:var(--cyan)}
  .gpu-card .gpu-rate small{display:block;color:var(--dim);font-size:11.5px}
  .gpu-badge{display:inline-block;margin-inline-start:7px;padding:2px 8px;border-radius:999px;
    background:var(--surface-2);border:1px solid var(--line-2);color:var(--muted);font-size:11px}

  /* ⚠️ جبرانِ هدر از `--header-h` می‌آید، نه عددِ دستی: قاعدهٔ ثبت‌شدهٔ پروژه.
     عددِ پراکنده همان چیزی است که چند بار «صفحه رفته زیرِ هدر» ساخت، و زیرِ
     ۴۰۰px هدر بلندتر می‌شود (۱۳۲px) که هر عددِ ثابتی را می‌شکند. */
  .gpu-side{position:sticky;top:calc(var(--header-h) + 14px);background:var(--surface);border:1px solid var(--line);
    border-radius:16px;padding:18px}
  @media(max-width:900px){.gpu-side{position:static}}
  .gpu-side h2{margin:0 0 4px;font-size:15px}
  .gpu-side .gpu-hint{color:var(--muted);font-size:12.5px;line-height:1.9;margin:0 0 14px}
  .gpu-steps{display:flex;align-items:center;gap:10px;margin:0 0 16px}
  .gpu-steps button{width:38px;height:38px;border-radius:10px;border:1px solid var(--line-2);
    background:var(--surface-2);color:var(--text);font-size:19px;cursor:pointer;line-height:1}
  .gpu-steps button:hover{border-color:var(--cyan)}
  .gpu-steps output{flex:1;text-align:center;font-size:20px;font-weight:700}
  .gpu-sum{border-top:1px solid var(--line);padding-top:14px;margin-top:4px}
  .gpu-sum-row{display:flex;justify-content:space-between;align-items:baseline;margin:0 0 8px}
  .gpu-sum-row span{color:var(--muted);font-size:13px}
  .gpu-sum-row b{font-size:18px;color:var(--cyan)}
  .gpu-sum-row.sub b{font-size:13.5px;color:var(--muted);font-weight:400}
  .gpu-side .btn{width:100%;margin-top:14px;justify-content:center}

  .gpu-empty{text-align:center;padding:44px 20px}
  .gpu-empty b{display:block;font-size:17px;margin:0 0 8px}
  .gpu-empty p{color:var(--muted);font-size:14px;line-height:2;max-width:520px;margin:0 auto}

  .gpu-notes{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:18px;margin-top:44px}
  .gpu-note{background:var(--surface);border:1px solid var(--line);border-radius:14px;padding:18px}
  .gpu-note b{display:block;font-size:14.5px;margin:0 0 7px}
  .gpu-note p{margin:0;color:var(--muted);font-size:13.5px;line-height:2}
  .gpu-note .icon{width:19px;height:19px;color:var(--cyan);margin:0 0 9px}
  .gpu-decision{margin-top:44px;scroll-margin-top:calc(var(--header-h) + 20px)}
  .gpu-decision > h2{font-size:20px;margin:0 0 20px}
  .gpu-decision-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}
  .gpu-decision-card{padding:20px;border:1px solid var(--line);border-radius:14px;background:var(--surface);overflow-wrap:anywhere}
  .gpu-decision-card h3{font-size:15px;line-height:1.8;margin:0 0 10px}
  .gpu-decision-card p{font-size:13.5px;line-height:2;color:var(--muted);margin:0 0 12px}
  .gpu-decision-links{display:flex;flex-wrap:wrap;gap:10px 16px}
  .gpu-decision-links a{font-size:13px;line-height:1.9;color:var(--cyan);text-decoration:underline;text-underline-offset:4px}
  .gpu-decision-links a:focus-visible{outline:2px solid currentColor;outline-offset:4px}
  @media(max-width:900px){.gpu-decision-grid{grid-template-columns:1fr}}
  .gpu-cards{max-height:640px;overflow:auto;overscroll-behavior:contain}
  .gpu-app-options{display:grid;gap:9px;margin:14px 0 20px}
  .gpu-app-option{display:flex;gap:10px;align-items:flex-start;border:1px solid var(--line);border-radius:12px;padding:12px;cursor:pointer}
  .gpu-app-option:has(input:checked){border-color:var(--cyan);background:rgba(34,211,238,.08)}
  .gpu-app-option[hidden]{display:none}
  .gpu-filter-row:not([hidden]),.gpu-filter-row label{display:flex;align-items:center;gap:8px 12px;flex-wrap:wrap}
  .gpu-filter-row{font-size:13px;margin-top:12px;color:var(--muted)}
  .gpu-filter-row select,.gpu-filter-row button{font:inherit;background:var(--surface);color:var(--cyan);border:1px solid var(--line-2);border-radius:9px;padding:6px 10px;min-height:42px;cursor:pointer}
  .gpu-filter-row button{margin-inline-start:auto}
  #gpu-filter-notice:not([hidden]){margin:10px 0 0;color:var(--cyan)}
  #gpu-filter-row[hidden],#gpu-clear[hidden],#gpu-filter-notice[hidden]{display:none!important}

  .gpu-app-option input{accent-color:var(--cyan);margin-top:4px}
  .gpu-app-option b{display:block;font-size:13px;line-height:1.6}
  .gpu-app-option small{display:block;color:var(--muted);font-size:12px;line-height:1.8;margin-top:3px}
  .gpu-name{display:grid;gap:8px;font-size:13px;margin-bottom:18px}
  .gpu-name input{width:100%;box-sizing:border-box;padding:12px;border:1px solid var(--line);border-radius:10px;background:var(--surface-2);color:var(--text);font:inherit}
  .gpu-name input:focus{outline:2px solid var(--cyan);outline-offset:2px}
  .gpu-faq{margin-top:48px}
  .gpu-faq h2{text-align:center;margin-bottom:24px}
  .gpu-faq details{border:1px solid var(--line);border-radius:12px;background:var(--surface);padding:16px 18px;margin-bottom:10px}
  .gpu-faq summary{cursor:pointer;font-weight:600;line-height:1.8}
  .gpu-faq p{color:var(--muted);font-size:14px;line-height:2;margin:12px 0 0}
  .gpu-errors{padding:16px;border:1px solid var(--line);border-radius:12px;margin-bottom:20px}
  .gpu-side button:disabled{opacity:.5;cursor:not-allowed}
  @include('partials.gpu-visual-styles')
</style>

<section class="section gpu-experience">
  <div class="gpu-wrap">

    <div class="sn-product-hero sn-product-polish">
    @include('partials.atlas-product-horizon')
    <div class="gpu-head">
      <h1>{{ __('ui.gpu_h1') }}</h1>
      <p>{{ __('ui.gpu_lead') }}</p>
      @if($intlPurchase)
        @include('partials.international-purchase', ['purchaseKind' => 'gpu'])
      @endif
      @if($fromHourly)
        <div class="gpu-from">{{ __('ui.gpu_from', ['price' => $fromHourly]) }}</div>
      @endif
      <div class="gpu-chips">
        <span class="gpu-chip"><svg class="icon"><use href="#i-coins"/></svg>{{ __('ui.gpu_chip1') }}</span>
        <span class="gpu-chip"><svg class="icon"><use href="#i-zap"/></svg>{{ __('gpu.delivery_auto') }}</span>
        <span class="gpu-chip"><svg class="icon"><use href="#i-key"/></svg>{{ __('ui.gpu_chip3') }}</span>
      </div>
      <div class="gpu-hero-links">
        <a class="btn btn-primary" href="#gpu-configure">{{ __('gpu.configure') }} <span aria-hidden="true">↓</span></a>
        <a class="gpu-secondary" href="#gpu-dedicated">{{ __('dedicated_gpu.nav') }}</a>
        <a class="gpu-secondary" href="#gpu-app-guide">{{ __('gpu.explore_apps') }}</a>
      </div>
      <button type="button" class="gpu-motion-toggle" id="gpu-motion-toggle" hidden data-pause="{{ __('gpu.motion_pause') }}" data-play="{{ __('gpu.motion_play') }}">
        <svg viewBox="0 0 16 16" aria-hidden="true"><path class="gpu-pause" d="M4 3h3v10H4zm5 0h3v10H9z"/><path class="gpu-play" d="m4 2 9 6-9 6z"/></svg>
        <span>{{ __('gpu.motion_pause') }}</span>
      </button>
    </div>
    @include('partials.gpu-compute-art')
    </div>

    {{-- 🔴 پیش از پیکربند، نه بعدش: تصمیمِ خرید بعد از دیدنِ قیمت گرفته
         می‌شود، پس هشدار باید **قبلش** دیده شود نه زیرِ دکمه. --}}
    @if($interruptible)
      <div class="gpu-warn">
        <b>💡 {{ __('ui.gpu_warn_t') }}</b>
        <p>{{ __('ui.gpu_warn_d') }}</p>
        @if(config('gpu_idle.enabled', false))
          <p>{{ __(config('gpu_idle.enforce', false) ? 'gpu-idle.hourly_policy' : 'gpu-idle.preview_policy') }}</p>
        @endif
      </div>
    @endif

    @if($errors->any())
      <div class="gpu-errors" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    @if($cards)
      <form class="gpu-cfg" id="gpu-configure" method="post" action="{{ lroute('gpu.order') }}">
        @csrf
        @if(in_array($marketLocale ?? app()->getLocale(), ['en', ...\App\Support\InternationalMarket::PILOT_LOCALES], true))
          <input type="hidden" name="panel_lang" value="{{ $marketLocale ?? app()->getLocale() }}">
        @endif

        <div class="gpu-panel">
          <div class="gpu-panel-h">
            <div class="gpu-section-kicker"><span aria-hidden="true">01</span>{{ __('gpu.hardware') }}</div>
            <h2>{{ __('ui.gpu_pick_t') }}</h2>
            <span>{{ __('ui.gpu_pick_d') }}</span>
            <label class="gpu-search" hidden id="gpu-search-wrap">
              <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" stroke="currentColor" stroke-width="1.5"/><path d="m16 16 5 5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
              <input type="search" id="gpu-search" placeholder="{{ __('gpu.search') }}" aria-label="{{ __('gpu.search') }}" autocomplete="off">
            </label>
            @php
              $gpuFilterText = [
                'fa' => ["حداقل حافظهٔ گرافیکی", "همه", "حذف فیلترها", "تعداد نتایج", "کارت انتخابی خارج از نتایج است. یک کارت را انتخاب کنید یا فیلترها را بردارید."],
                'en' => ["Minimum VRAM", "Any", "Clear filters", "Results", "Your selected GPU is outside the results. Choose a GPU below or clear the filters."],
                'tr' => ["En az VRAM", "Tümü", "Filtreleri temizle", "Sonuç sayısı", "Seçtiğiniz GPU sonuçlarda yok. Listeden bir GPU seçin veya filtreleri temizleyin."],
                'ru' => ["Минимум видеопамяти", "Любой", "Сбросить фильтры", "Найдено", "Выбранной карты нет в результатах. Выберите другую карту или сбросьте фильтры."],
                'fr' => ["Mémoire vidéo minimale", "Toutes", "Effacer les filtres", "Résultats", "Le GPU sélectionné est hors filtre. Choisissez un autre GPU ou effacez les filtres."],
                'az' => ["Minimum video yaddaşı", "Hamısı", "Filtrləri sil", "Nəticələrin sayı", "Seçdiyiniz GPU nəticələrdə yoxdur. Başqa GPU seçin və ya filtrləri silin."],
                'ar' => ["الحد الأدنى لذاكرة الفيديو", "الكل", "مسح عوامل التصفية", "عدد النتائج", "البطاقة المحددة خارج النتائج. اختر بطاقة من القائمة أو امسح عوامل التصفية."],
              ];
              $filterText = $gpuFilterText[app()->getLocale()] ?? $gpuFilterText['en'];
            @endphp
            <div class="gpu-filter-row" id="gpu-filter-row" hidden>
              <label>{{ $filterText[0] }}
                <select id="gpu-vram" data-native-select autocomplete="off" aria-controls="gpu-cards">
                  <option value="0">{{ $filterText[1] }}</option>
                  @foreach([8,12,16,24,32,48,96] as $gb)
                    <option value="{{ $gb }}">{{ $isFa ? fa_num((string) $gb) : $gb }} GB</option>
                  @endforeach
                </select>
              </label>
              <span role="status">{{ $filterText[3] }} <b id="gpu-matches"></b></span>
              <button type="button" id="gpu-clear" hidden>{{ $filterText[2] }}</button>
            </div>
            <p class="gpu-hint" id="gpu-filter-notice" role="status" hidden>{{ $filterText[4] }}</p>
          </div>
          <div class="gpu-cards" id="gpu-cards">
            @foreach($cards as $i => $c)
              <label class="gpu-card{{ $c['slug'] === $selectedCard['slug'] ? ' on' : '' }}">
                <input type="radio" name="plan" value="{{ $c['slug'] }}"
                       data-rate="{{ $c['hourly_raw'] }}" data-gpu="{{ $c['gpu'] }}" @checked($c['slug'] === $selectedCard['slug']) required>
                <input type="hidden" name="quotes[{{ $c['slug'] }}]" value="{{ $c['hourly_raw'] }}">
                <span>
                  <b>{{ $c['gpu'] }}@if($c['gpu_count'] > 1)<span class="gpu-badge">{{ $isFa ? fa_num((string) $c['gpu_count']) : $c['gpu_count'] }} {{ __('ui.gpu_cards_n') }}</span>@endif</b>
                  <span class="gpu-spec">
                    {{ $isFa ? fa_num((string) $c['vcpu']) : $c['vcpu'] }} {{ __('ui.gpu_spec_cpu') }}
                    · {{ $isFa ? fa_num((string) $c['ram_gb']) : $c['ram_gb'] }}GB {{ __('ui.gpu_spec_ram') }}
                    · {{ $isFa ? fa_num((string) $c['disk_gb']) : $c['disk_gb'] }}GB {{ __('ui.gpu_spec_disk') }}
                  </span>
                </span>
                <span class="gpu-rate">{{ $c['hourly'] }}<small>{{ __('ui.gpu_per_hour') }}</small></span>
              </label>
            @endforeach
          </div>
          <p class="gpu-search-empty" id="gpu-search-empty" role="status" hidden>{{ __('gpu.search_empty') }}</p>
        </div>

        <div class="gpu-side">
          <div class="gpu-section-kicker"><span aria-hidden="true">02</span>{{ __('gpu.environment') }}</div>
          <h2>{{ __('ui.cvb_gpu_app_title') }}</h2>
          <p class="gpu-hint">{{ __('ui.gpu_units_d') }}</p>
          <div class="gpu-selected-card"><span>{{ __('gpu.selected_gpu') }}</span><b id="gpu-selected-name" dir="ltr">{{ $selectedCard['gpu'] }}</b></div>
          <div class="gpu-app-options">
            @foreach($apps as $key => $app)
              <label class="gpu-app-option" data-app="{{ $key }}">
                <input type="radio" name="image" value="{{ $key }}" @checked($selectedApp === $key) required>
                @include('partials.gpu-app-art', ['art'=>str_replace('gpu-', '', $key)])
                <span><b dir="ltr">{{ $app['label'] }}</b><small>{{ $key === 'gpu-comfyui' ? __('gpu.comfy_short') : __('ui.'.$appDescriptions[$key]) }}</small></span>
              </label>
            @endforeach
          </div>
          <p id="gpu-app-empty" class="gpu-hint" @if($selectedCard['apps']) hidden @endif>{{ __('gpu.apps_unavailable') }}</p>
          <label class="gpu-name"><span class="gpu-section-kicker"><span aria-hidden="true">03</span>{{ __('gpu.name_label') }}</span>
            <input name="label" type="text" maxlength="32" pattern="[a-z][a-z0-9\-]*" required autocomplete="off" dir="ltr" value="{{ old('label') }}" placeholder="my-gpu-project" aria-describedby="gpu-name-help">
            <small id="gpu-name-help" class="gpu-hint">{{ __('gpu.name_help') }}</small>
          </label>

          <div class="gpu-sum">
            <div class="gpu-sum-row">
              <span>{{ __('ui.gpu_total') }} · {{ __('ui.gpu_per_hour') }}</span>
              <b id="gpu-total">{{ $selectedCard['hourly'] }}</b>
            </div>
            <div class="gpu-sum-row sub">
              <span>{{ __('ui.gpu_per_day') }}</span>
              <b id="gpu-daily">—</b>
            </div>
          </div>

          <p class="gpu-hint">{{ __('gpu.continue_note') }}</p>
          <p class="gpu-hint" id="gpu-start-credit">{{ __('ui.gpu_min_credit', ['amount' => cloud_price($selectedCard['hourly_raw'] * $minHours)]) }}</p>
          <button class="btn btn-primary" id="gpu-cta" type="submit" @disabled(! $selectedCard['apps'])>
            {{ __('ui.gpu_cta') }} <span aria-hidden="true">{{ locale_direction() === 'rtl' ? '←' : '→' }}</span>
          </button>
        </div>

      </form>
    @else
      <div class="gpu-panel gpu-empty">
        <b>{{ __('ui.gpu_empty_t') }}</b>
        <p>{{ __('ui.gpu_empty_d') }}</p>
      </div>
    @endif

    @include('partials.dedicated-gpu', ['dedicatedCards' => $dedicatedCards ?? []])

    @if($cards && \App\Support\ComputeGuide::active())
      @include('partials.compute-payment', ['computeService' => 'gpu'])
    @endif
    @include('partials.order-checks', ['orderKind' => 'gpu'])

    <div class="gpu-how">
      <h2>{{ __('ui.gpu_how_t') }}</h2>
      <div class="gpu-how-grid">
        @foreach([1, 2, 3] as $n)
          <div class="gpu-step-card">
            <span class="gpu-step-n">{{ $isFa ? fa_num((string) $n) : $n }}</span>
            <b>{{ __('ui.gpu_how'.$n.'_t') }}</b>
            <p>{{ __('ui.gpu_how'.$n.'_d') }}</p>
          </div>
        @endforeach
      </div>
    </div>

    <div class="gpu-apps" id="gpu-app-guide">
      <h2>{{ __('ui.gpu_apps_t') }}</h2>
      <p>{{ __('ui.gpu_apps_d') }}</p>
      <div class="gpu-apps-grid">
        <div class="gpu-app" data-art="ollama"><div class="gpu-app-visual">@include('partials.gpu-app-art', ['art'=>'ollama'])</div><span class="gpu-app-tag">01 / LANGUAGE</span><b>Ollama <small>OpenAI API</small></b><p>{{ ($ollamaSalesPaused ?? false) ? __('ui.gpu_app_sales_paused', ['app' => 'Ollama']) : __('gpu.app_llm_details') }}</p></div>
        <div class="gpu-app" data-art="comfyui"><div class="gpu-app-visual">@include('partials.gpu-app-art', ['art'=>'comfyui'])</div><span class="gpu-app-tag">02 / VISION</span><b>ComfyUI <small>Stable Diffusion</small></b><p>{{ ($comfyuiSalesPaused ?? false) ? __('ui.gpu_app_sales_paused', ['app' => 'ComfyUI']) : __('gpu.app_img_details') }}</p></div>
        <div class="gpu-app" data-art="jupyter"><div class="gpu-app-visual">@include('partials.gpu-app-art', ['art'=>'jupyter'])</div><span class="gpu-app-tag">03 / NOTEBOOKS</span><b>Jupyter <small>PyTorch</small></b><p>{{ ($jupyterSalesPaused ?? false) ? __('ui.gpu_jupyter_sales_paused') : __('gpu.app_nb_details') }}</p></div>
      </div>
    </div>

    @php
      $gpuDecision = lc([
        'fa' => [
          'title' => 'پیش از اجاره GPU، نیاز پروژه را مشخص کنید',
          'memory_title' => 'RAM سیستم با VRAM کارت متفاوت است',
          'memory_text' => 'RAM درج‌شده در مشخصات، حافظهٔ سیستم است و مقدار VRAM را نشان نمی‌دهد. نیاز حافظهٔ مدل را جدا بررسی کنید؛ اگر VRAM کارت مشخص نیست، پیش از سفارش نام مدل و نوع کارتان را برای پشتیبانی بفرستید.',
          'work_title' => 'مدل، هم‌زمانی و برنامه را با هم بسنجید',
          'work_text' => 'آموزش و اجرای مدل نیاز یکسانی ندارند. دقت عددی، طول کانتکست، اندازهٔ batch و تعداد درخواست‌های هم‌زمان روی حافظه اثر دارند؛ در تولید تصویر، ابعاد خروجی هم مهم است. فقط ترکیب کارت و برنامهٔ قابل انتخاب در پیکربند را مبنا بگیرید.',
          'save_text' => 'برای کار طولانی، checkpoint و خروجی‌های مهم را بیرون از دیسک موقت نگه دارید و بازیابی یک نمونه را بررسی کنید.',
          'route_title' => 'API آماده می‌خواهید یا محیط پردازش؟',
          'route_text' => 'اگر فقط مدل را از نرم‌افزار خودتان فراخوانی می‌کنید، مدل‌ها و مستندات AI Gateway را مقایسه کنید. برای نوت‌بوک و آزمایش مدل، برنامهٔ سازگار GPU را بررسی کنید؛ برای کنترل سیستم‌عامل و پورت‌ها، VPS گزینهٔ دیگری است.',
          'models_link' => 'مقایسهٔ API مدل‌های هوش مصنوعی',
          'docs_link' => 'مستندات اتصال به AI Gateway',
          'vps_link' => 'سرور مجازی ساعتی',
          'jupyter_link' => 'راهنمای Jupyter و checkpoint',
          'comfyui_link' => 'راهنمای ComfyUI و ذخیرهٔ خروجی',
        ],
        'en' => [
          'title' => 'Define your workload before renting a GPU',
          'memory_title' => 'System RAM and GPU VRAM are different',
          'memory_text' => 'The RAM in the specifications is system memory, not the card’s VRAM. Check your model’s memory requirements separately. If GPU memory is not specified, send support your model name and workload before ordering.',
          'work_title' => 'Consider the model, concurrency and app together',
          'work_text' => 'Training and inference have different requirements. Numeric precision, context length, batch size and concurrent requests affect memory; image dimensions matter for image generation too. Use only card and app combinations available in the configurator.',
          'save_text' => 'For long jobs, keep checkpoints and important outputs outside the temporary disk and verify a sample restore.',
          'route_title' => 'Do you need a hosted API or a compute environment?',
          'route_text' => 'If you only call a model from your software, compare the AI Gateway models and integration docs. For notebooks and model experiments, assess a compatible GPU app; for OS and port control, consider a VPS.',
          'models_link' => 'Compare AI model APIs',
          'docs_link' => 'AI Gateway integration docs',
          'vps_link' => 'Hourly cloud VPS',
          'jupyter_link' => 'Jupyter and checkpoint guide',
          'comfyui_link' => 'ComfyUI and output saving guide',
        ],
        'tr' => [
          'title' => 'GPU kiralamadan önce iş yükünüzü belirleyin',
          'memory_title' => 'Sistem RAM’i ile GPU VRAM’i farklıdır',
          'memory_text' => 'Özelliklerdeki RAM, sistem belleğidir; kartın VRAM miktarını göstermez. Modelinizin bellek ihtiyacını ayrıca inceleyin. GPU belleği belirtilmemişse siparişten önce model adını ve iş yükünü desteğe iletin.',
          'work_title' => 'Modeli, eşzamanlılığı ve uygulamayı birlikte değerlendirin',
          'work_text' => 'Eğitim ve çıkarımın gereksinimleri farklıdır. Sayısal hassasiyet, bağlam uzunluğu, batch boyutu ve eşzamanlı istekler bellek kullanımını etkiler; görsel üretiminde çıktı boyutları da önemlidir. Yalnızca yapılandırıcıda seçilebilen kart ve uygulama birleşimlerini esas alın.',
          'save_text' => 'Uzun işler için checkpoint ve önemli çıktıları geçici disk dışında saklayın ve örnek bir geri yüklemeyi doğrulayın.',
          'route_title' => 'Hazır API mi, işlem ortamı mı gerekiyor?',
          'route_text' => 'Yazılımınızdan yalnızca model çağıracaksanız AI Gateway modellerini ve bağlantı belgelerini karşılaştırın. Notebook ve model denemeleri için uyumlu GPU uygulamasını, işletim sistemi ve port kontrolü için VPS’yi değerlendirin.',
          'models_link' => 'Yapay zekâ modeli API’lerini karşılaştırın',
          'docs_link' => 'AI Gateway bağlantı belgeleri',
          'vps_link' => 'Saatlik bulut VPS',
          'jupyter_link' => 'Jupyter ve checkpoint rehberi',
          'comfyui_link' => 'ComfyUI ve çıktı kaydetme rehberi',
        ],
        'ru' => [
          'title' => 'Определите задачу, прежде чем арендовать GPU',
          'memory_title' => 'Системная RAM и видеопамять GPU — не одно и то же',
          'memory_text' => 'RAM в характеристиках — это системная память, а не VRAM карты. Требования вашей модели к памяти проверяйте отдельно. Если объём памяти GPU не указан, до заказа отправьте в поддержку название модели и описание задачи.',
          'work_title' => 'Оценивайте модель, параллельность и приложение вместе',
          'work_text' => 'У обучения и инференса разные требования. На расход памяти влияют числовая точность, длина контекста, размер batch и число одновременных запросов; при генерации изображений важны и размеры результата. Ориентируйтесь только на сочетания карты и приложения, доступные в конфигураторе.',
          'save_text' => 'Для долгих задач храните checkpoint и важные результаты вне временного диска и проверьте восстановление на примере.',
          'route_title' => 'Нужен готовый API или вычислительная среда?',
          'route_text' => 'Если вы только вызываете модель из своего ПО, сравните модели AI Gateway и документацию по подключению. Для ноутбуков и экспериментов с моделями подберите совместимое GPU-приложение; для контроля над ОС и портами рассмотрите VPS.',
          'models_link' => 'Сравнить API моделей ИИ',
          'docs_link' => 'Документация по подключению AI Gateway',
          'vps_link' => 'Почасовой облачный VPS',
          'jupyter_link' => 'Руководство по Jupyter и checkpoint',
          'comfyui_link' => 'Руководство по ComfyUI и сохранению результатов',
        ],
        'az' => [
          'title' => 'GPU icarəyə götürməzdən əvvəl iş yükünüzü müəyyənləşdirin',
          'memory_title' => 'Sistem RAM-ı ilə GPU VRAM-ı fərqlidir',
          'memory_text' => 'Xüsusiyyətlərdəki RAM sistem yaddaşıdır, kartın VRAM həcmini göstərmir. Modelinizin yaddaş tələbini ayrıca yoxlayın. GPU yaddaşı göstərilməyibsə, sifarişdən əvvəl model adını və iş yükünü dəstəyə göndərin.',
          'work_title' => 'Modeli, eyni vaxtlılığı və tətbiqi birlikdə qiymətləndirin',
          'work_text' => 'Təlim və inferensin tələbləri fərqlidir. Ədədi dəqiqlik, kontekst uzunluğu, batch ölçüsü və eyni vaxtda gələn sorğular yaddaşa təsir edir; şəkil yaradılmasında nəticənin ölçüləri də vacibdir. Yalnız konfiquratorda seçilə bilən kart və tətbiq birləşmələrini əsas götürün.',
          'save_text' => 'Uzun işlər üçün checkpoint və vacib nəticələri müvəqqəti diskdən kənarda saxlayın və nümunə bərpanı yoxlayın.',
          'route_title' => 'Hazır API, yoxsa hesablama mühiti lazımdır?',
          'route_text' => 'Modeli yalnız öz proqramınızdan çağırırsınızsa, AI Gateway modellərini və qoşulma sənədlərini müqayisə edin. Notebook və model sınaqları üçün uyğun GPU tətbiqini, əməliyyat sistemi və port nəzarəti üçün isə VPS-i nəzərdən keçirin.',
          'models_link' => 'Süni intellekt modeli API-lərini müqayisə edin',
          'docs_link' => 'AI Gateway qoşulma sənədləri',
          'vps_link' => 'Saatlıq bulud VPS',
          'jupyter_link' => 'Jupyter və checkpoint bələdçisi',
          'comfyui_link' => 'ComfyUI və nəticələrin saxlanması bələdçisi',
        ],
        'fr' => [
          'title' => 'Définissez votre charge de travail avant de louer un GPU',
          'memory_title' => 'La RAM système et la VRAM du GPU sont différentes',
          'memory_text' => 'La RAM indiquée dans les caractéristiques est la mémoire système, pas la VRAM de la carte. Vérifiez séparément les besoins en mémoire de votre modèle. Si la mémoire du GPU n’est pas indiquée, envoyez au support le nom du modèle et votre charge de travail avant de commander.',
          'work_title' => 'Évaluez ensemble le modèle, la concurrence et l’application',
          'work_text' => 'L’entraînement et l’inférence n’ont pas les mêmes besoins. La précision numérique, la longueur du contexte, la taille de batch et les requêtes simultanées influent sur la mémoire ; pour la génération d’images, les dimensions de sortie comptent aussi. Ne retenez que les combinaisons carte et application proposées dans le configurateur.',
          'save_text' => 'Pour les tâches longues, conservez les checkpoints et les résultats importants hors du disque temporaire et vérifiez une restauration test.',
          'route_title' => 'Avez-vous besoin d’une API hébergée ou d’un environnement de calcul ?',
          'route_text' => 'Si vous appelez seulement un modèle depuis votre logiciel, comparez les modèles AI Gateway et la documentation d’intégration. Pour les notebooks et les essais de modèles, choisissez une application GPU compatible ; pour contrôler le système et les ports, envisagez un VPS.',
          'models_link' => 'Comparer les API de modèles d’IA',
          'docs_link' => 'Documentation d’intégration AI Gateway',
          'vps_link' => 'VPS cloud à l’heure',
          'jupyter_link' => 'Guide Jupyter et checkpoints',
          'comfyui_link' => 'Guide ComfyUI et sauvegarde des résultats',
        ],
        'ar' => [
          'title' => 'حدّد احتياجات مشروعك قبل استئجار GPU',
          'memory_title' => 'ذاكرة RAM للنظام تختلف عن ذاكرة VRAM للبطاقة',
          'memory_text' => 'ذاكرة RAM المذكورة في المواصفات هي ذاكرة النظام ولا تمثل ذاكرة VRAM للبطاقة. تحقّق من متطلبات الذاكرة لنموذجك بشكل منفصل. إذا لم تكن ذاكرة GPU محددة، فأرسل اسم النموذج وطبيعة العمل إلى الدعم قبل الطلب.',
          'work_title' => 'قيّم النموذج والتزامن والتطبيق معًا',
          'work_text' => 'متطلبات التدريب تختلف عن متطلبات الاستدلال. الدقة العددية وطول السياق وحجم batch وعدد الطلبات المتزامنة كلها تؤثر في الذاكرة، وفي توليد الصور تهم أبعاد المخرجات أيضًا. اعتمد فقط على تركيبات البطاقة والتطبيق المتاحة في أداة الإعداد.',
          'save_text' => 'في المهام الطويلة احفظ نقاط checkpoint والمخرجات المهمة خارج القرص المؤقت، وتحقّق من استعادة نموذجية.',
          'route_title' => 'هل تحتاج إلى API جاهز أم إلى بيئة معالجة؟',
          'route_text' => 'إذا كنت تستدعي النموذج من برنامجك فقط، فقارن نماذج AI Gateway ووثائق الربط. للدفاتر وتجارب النماذج اختر تطبيق GPU متوافقًا، وللتحكم في نظام التشغيل والمنافذ فكّر في VPS.',
          'models_link' => 'مقارنة واجهات API لنماذج الذكاء الاصطناعي',
          'docs_link' => 'وثائق الربط مع AI Gateway',
          'vps_link' => 'خادم VPS سحابي بالساعة',
          'jupyter_link' => 'دليل Jupyter ونقاط checkpoint',
          'comfyui_link' => 'دليل ComfyUI وحفظ المخرجات',
        ],
      ]);
      $gpuDecisionPosts = collect(app(\App\Services\BlogRepository::class)->index())->keyBy('slug');
    @endphp
    <section class="gpu-decision" id="gpu-decision-guide" aria-labelledby="gpu-decision-title">
      <h2 id="gpu-decision-title">{{ $gpuDecision['title'] }}</h2>
      @if(app()->isLocale('en') && empty($marketLocale) && $gpuCfg['rate'] > 0)
        @php
          $gpuCostExamples = [];
          $compatibleApps = [
            'gpu-comfyui' => ['ComfyUI', $comfyuiSalesPaused ?? false],
            'gpu-jupyter' => ['Jupyter', $jupyterSalesPaused ?? false],
            'gpu-ollama' => ['Ollama', $ollamaSalesPaused ?? false],
          ];
          foreach ($cards as $costCard) {
              if ($costCard['gpu_count'] !== 1 || $costCard['hourly_raw'] <= 0
                  || ! preg_match('/\(([0-9]+) GB\)$/', $costCard['gpu'], $memory)
                  || str_contains($costCard['gpu'], ',')) {
                  continue;
              }
              $gb = (int) $memory[1];
              if (! in_array($gb, [8, 12, 16, 24], true) || isset($gpuCostExamples[$gb])) {
                  continue;
              }
              $tools = [];
              foreach ($compatibleApps as $key => [$name, $paused]) {
                  if (! $paused && isset($apps[$key]) && in_array($key, $costCard['apps'], true)) {
                      $tools[] = $name;
                  }
              }
              if (in_array('ComfyUI', $tools, true)) {
                  $gpuCostExamples[$gb] = [$costCard, implode(', ', $tools)];
              }
              if (count($gpuCostExamples) === 4) {
                  break;
              }
          }
          ksort($gpuCostExamples);
        @endphp
        @if($gpuCostExamples)
          <article class="gpu-decision-card" data-gpu-cost-examples style="margin-block:16px">
            <h3>How much would two hours of ComfyUI cost?</h3>
            <p>For a two-hour session with one GPU, multiply the hourly rate by two. The examples below use current plan prices before rounding. Your workflow, model and image size determine how much memory and time you need.</p>
            <div style="overflow-x:auto" tabindex="0" role="region" aria-label="GPU cost comparison">
              <table style="width:100%;text-align:start;border-spacing:10px;font-size:14px">
                <caption>Single GPU plans compatible with ComfyUI</caption>
                <thead><tr><th scope="col">Card</th><th scope="col">VRAM</th><th scope="col">Supported apps</th><th scope="col">1 hour</th><th scope="col">2 hours</th></tr></thead>
                <tbody>
                  @foreach($gpuCostExamples as $gb => [$sample, $toolsLabel])
                    <tr><th scope="row">{{ preg_replace('/\s*\([0-9]+ GB\)$/', '', $sample['gpu']) }}</th><td>{{ $gb }} GB</td><td>{{ $toolsLabel }}</td><td>{{ $sample['hourly'] }}</td><td>{{ cloud_price($sample['hourly_raw'] * 2) }}</td></tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <p>These are cost estimates. Check current capacity and the minimum starting credit in the <a href="#gpu-configure">GPU configurator</a>. Save your output before ending the session.</p>
          </article>
        @endif
      @endif
      <div class="gpu-decision-grid">
        <article class="gpu-decision-card">
          <h3>{{ $gpuDecision['memory_title'] }}</h3>
          <p>{{ $gpuDecision['memory_text'] }}</p>
        </article>
        <article class="gpu-decision-card">
          <h3>{{ $gpuDecision['work_title'] }}</h3>
          <p>{{ $gpuDecision['work_text'] }}</p>
          <p>{{ $gpuDecision['save_text'] }}</p>
          <div class="gpu-decision-links">
            @foreach(['jupyter-hourly-gpu-guide' => 'jupyter_link', 'comfyui-hourly-gpu-guide' => 'comfyui_link'] as $guideSlug => $guideLabel)
              @if(($gpuDecisionPosts[$guideSlug] ?? null) && empty($gpuDecisionPosts[$guideSlug]['untranslated']))
                <a href="{{ lroute('blog', $guideSlug) }}">{{ $gpuDecision[$guideLabel] }}</a>
              @endif
            @endforeach
          </div>
        </article>
        <article class="gpu-decision-card">
          <h3>{{ $gpuDecision['route_title'] }}</h3>
          <p>{{ $gpuDecision['route_text'] }}</p>
          <div class="gpu-decision-links">
            <a href="{{ lroute('ai.models') }}">{{ $gpuDecision['models_link'] }}</a>
            <a href="{{ lroute('ai.docs') }}">{{ $gpuDecision['docs_link'] }}</a>
            <a href="{{ lroute('vps.hourly') }}">{{ $gpuDecision['vps_link'] }}</a>
          </div>
        </article>
      </div>
    </section>

    <div class="gpu-notes">
      <div class="gpu-note">
        <svg class="icon"><use href="#i-coins"/></svg>
        <b>{{ __('ui.gpu_hourly_t') }}</b>
        <p>{{ __('ui.gpu_hourly_d', ['hours' => $gpuHours]) }}</p>
      </div>
      <div class="gpu-note">
        <svg class="icon"><use href="#i-key"/></svg>
        <b>{{ __('ui.gpu_ssh_t') }}</b>
        <p>{{ __('ui.gpu_ssh_d') }}</p>
      </div>
      @foreach($gpuUses as $u)
        <div class="gpu-note">
          <svg class="icon"><use href="#i-{{ $u['i'] }}"/></svg>
          <b>{{ $u['t'] }}</b>
          <p>{{ $u['d'] }}</p>
        </div>
      @endforeach
    </div>

    @php($cardPages = array_filter((array) config('gpu_cards'), fn ($cardSpec) => in_array($cardSpec['model'], array_column($cards, 'gpu'), true)))
    <p class="gpu-decision-links" data-gpu-app-pages style="margin-top:32px">{{ __('gpu-app.guides') }}
      @foreach(\App\Http\Controllers\GpuAppController::APPS as $appPage => $appSpec)<a href="{{ lroute('gpu.app', ['app' => $appPage]) }}"><bdi dir="ltr">{{ $appSpec['name'] }}</bdi></a>@endforeach</p>
    @if($cardPages)<p class="gpu-decision-links" data-gpu-card-pages style="margin-top:32px">{{ __('gpu-card.popular') }}
      @foreach($cardPages as $cardPage => $cardSpec)<a href="{{ lroute('gpu.card', ['card' => $cardPage]) }}"><bdi dir="ltr">{{ $cardSpec['name'] }}</bdi></a>@endforeach
    </p>@endif
    @include('partials.search-growth-guide', ['searchTopic' => 'gpu'])
    @include('partials.growth-guides', ['growthPage' => 'gpu'])

    <section class="gpu-faq" aria-labelledby="gpu-faq-title">
      <h2 id="gpu-faq-title">{{ __('gpu.faq_title') }}</h2>
      @foreach(range(1, 12) as $n)
        <details><summary>{{ __('gpu.faq'.$n.'_q') }}</summary><p>{{ __('gpu.faq'.$n.'_a') }}</p></details>
      @endforeach
    </section>

  </div>
</section>

<script>
(function () {
  var root = document.querySelector('.gpu-experience');
  var toggle = document.getElementById('gpu-motion-toggle');
  if (!root || !toggle) { return; }
  toggle.hidden = false;
  root.setAttribute('data-motion-ready', '');
  toggle.addEventListener('click', function () {
    var paused = root.toggleAttribute('data-motion-paused');
    toggle.querySelector('span').textContent = toggle.getAttribute(paused ? 'data-play' : 'data-pause');
  });
  function visibility() { root.toggleAttribute('data-motion-away', document.hidden); }
  document.addEventListener('visibilitychange', visibility);
  visibility();
})();
</script>

@if($cards)
{{-- 🔴 هر مقدار از `@json()` می‌رود، نه `{{ }}`: کوتیشنِ HTML-escape‌شده کلِ
     این بلوک را با SyntaxError می‌کُشد و صفحه ۲۰۰ و ظاهراً سالم می‌مانَد. --}}
<script>
(function () {
  'use strict';

  var CFG = @json($gpuCfg);

  var cards = document.getElementById('gpu-cards');
  var total = document.getElementById('gpu-total');
  var daily = document.getElementById('gpu-daily');
  var cta   = document.getElementById('gpu-cta');

  if (!cards || !total || !cta) { return; }

  function digits(s) {
    if (!CFG.fa) { return s; }
    return String(s).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[+d]; });
  }

  /* ⚠️ همان قاعدهٔ `cloud_price()` سمتِ سرور، چون این عدد **زنده** عوض می‌شود
     و نمی‌شود از PHP گرفت. فارسی تومان، بقیه یورو با نرخِ همان صفحه. */
  function money(toman) {
    if (CFG.fa) {
      return digits(Math.round(toman).toLocaleString('en-US')) + ' ' + CFG.unit;
    }

    if (CFG.rate > 0) {
      return '€' + (toman / CFG.rate).toFixed(2);
    }

    return Math.round(toman).toLocaleString('en-US');
  }

  function picked() {
    return cards.querySelector('input[name="plan"]:checked');
  }

  function paint() {
    var p = picked();

    if (!p) { return; }

    var rate = parseInt(p.getAttribute('data-rate'), 10) || 0;

    total.textContent = money(rate);
    document.getElementById('gpu-selected-name').textContent = p.getAttribute('data-gpu');
    daily.textContent = money(rate * 24);
    document.getElementById('gpu-start-credit').textContent = CFG.minCredit.replace('{amount}', money(rate * CFG.minHours));
    var allowed = CFG.apps[p.value] || [];
    var selected = document.querySelector('input[name="image"]:checked');
    Array.prototype.forEach.call(document.querySelectorAll('.gpu-app-option'), function (el) {
      var input = el.querySelector('input');
      var compatible = allowed.indexOf(input.value) !== -1;
      el.hidden = !compatible;
      input.disabled = !compatible;
      if (!compatible) { input.checked = false; }
    });
    if (!selected || allowed.indexOf(selected.value) === -1) {
      var first = document.querySelector('.gpu-app-option input:not(:disabled)');
      if (first) { first.checked = true; }
    }
    cta.disabled = allowed.length === 0;
    document.getElementById('gpu-app-empty').hidden = allowed.length > 0;

    Array.prototype.forEach.call(cards.querySelectorAll('.gpu-card'), function (el) {
      el.classList.toggle('on', el.contains(p));
    });
  }

  cards.addEventListener('change', paint);

  var search = document.getElementById('gpu-search');
  document.getElementById('gpu-search-wrap').hidden = false;
  search.addEventListener('keydown', function (event) {
    if (event.key === 'Enter') { event.preventDefault(); }
  });
  var vram = document.getElementById('gpu-vram');
  var clear = document.getElementById('gpu-clear');
  var notice = document.getElementById('gpu-filter-notice');
  var rows = Array.from(cards.querySelectorAll('.gpu-card')).map(function (row) {
    var plan = row.querySelector('input[name="plan"]');
    var name = plan.getAttribute('data-gpu');
    var size = name.match(/\((\d+)\s*GB\)\s*$/i);
    return {row:row, plan:plan, name:normalize(name), gb:size ? Number(size[1]) : 0};
  });
  function normalize(value) {
    return value.toLowerCase().replace(/[۰-۹٠-٩]/g, function (n) {
      return String(n.charCodeAt(0) & 15);
    }).replace(/\s+/g,'');
  }
  function filterCards() {
    var query = normalize(search.value);
    var minimum = Number(vram.value);
    var count = 0;
    rows.forEach(function (item) {
      var show = item.gb >= minimum && item.name.indexOf(query) !== -1;
      item.row.hidden = !show;
      if (show) { count++; }
    });
    cards.scrollTop = 0;
    document.getElementById('gpu-matches').textContent = digits(String(count));
    document.getElementById('gpu-search-empty').hidden = count !== 0;
    clear.hidden = !query && !minimum;
    guardSelection();
  }
  function guardSelection() {
    var plan = picked();
    var excluded = !plan || plan.closest('.gpu-card').hidden;
    notice.hidden = !excluded;
    cta.disabled = excluded || !(CFG.apps[plan.value] || []).length;
    return !cta.disabled;
  }
  search.addEventListener('input', filterCards);
  vram.addEventListener('change', filterCards);
  clear.addEventListener('click', function () {
    search.value = '';
    vram.value = '0';
    filterCards();
    search.focus();
  });
  cards.addEventListener('change', guardSelection);
  document.getElementById('gpu-configure').addEventListener('submit', function (event) {
    if (!guardSelection()) { event.preventDefault(); search.focus(); }
  });
  document.getElementById('gpu-filter-row').hidden = false;
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) { paint(); filterCards(); }
  });
  filterCards();

  paint();
})();
</script>
@endif
@include('partials.growth-cta')
@include('partials.crypto-hosting-link')
@endsection

