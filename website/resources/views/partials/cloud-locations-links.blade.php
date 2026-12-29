{{--
  لینک‌های متنیِ همهٔ مکان‌های ابری — ممیزی ۶ (سئو/رشد):
  «۳۰ صفحهٔ /cloud/* اولویتِ مطلق‌اند — صفحهٔ فروش با قصدِ خریدِ بالا، یتیم.»
  هر مکان یک انکرِ توصیفی می‌گیرد («سرور ابری فرانکفورت — آلمان») نه «اینجا».

  ورودی: $clHeading (عنوان بخش) · $clExcept (کدِ مکانِ جاری، اختیاری)
  ⚠️ پشتِ hasTable تا روی نصبِ مهاجرت‌نخورده چیزی نشکند؛ خالی ⇒ هیچ رندر نمی‌شود.
--}}
@php
  $clLocs = collect();
  try {
      if (\Illuminate\Support\Facades\Schema::hasTable('cloud_locations')) {
          $clLocs = \App\Models\CloudLocation::where('is_active', true)->orderBy('sort')->get()
              ->filter(fn ($l) => \App\Services\Customer\IranSalesVisibility::allowsCountry($l->country)
                  && \App\Services\Customer\IranSalesVisibility::allowsCountry((string) $l->code))
              ->reject(fn ($l) => isset($clExcept) && (string) $l->code === (string) $clExcept)
              // ممیزی ۷: کدِ legacy صفحهٔ مکان ندارد (۳۰۱ به صفحهٔ کشور) —
              // لینک‌دادن به ریدایرکت، همان چیزی است که این پارشال آمده بود حل کند
              ->reject(fn ($l) => \App\Models\CloudLocation::isLegacyCode((string) $l->code))
              // مکانِ GPU صفحهٔ /cloud ندارد؛ محصولش /gpu است (خطِ محصولِ جدا)
              ->reject(fn ($l) => \App\Models\CloudLocation::isGpuCode((string) $l->code));
          // کشوری که صفحهٔ /vps دارد، شهرهایش به همان صفحه ۳۰۱ می‌شوند؛ مقصدِ نهایی را مستقیم لینک کن
          $clUrl = fn ($l) => \App\Services\Cloud\CloudCountry::marketingSlug((string) $l->country) !== null
              ? \App\Services\Cloud\CloudCountry::url((string) $l->country)
              : lroute('cloud.location', (string) $l->code);
      }
  } catch (\Throwable) {
      $clLocs = collect();
  }
@endphp
@if($clLocs->isNotEmpty())
<section class="section" style="padding-top:0">
  <div class="container">
    <div class="section-head reveal" style="margin-bottom:18px">
      <h2 style="font-size:22px">{{ $clHeading ?? __('ui.cl_all_locations') }}</h2>
    </div>
    <div class="loc-strip reveal">
      @foreach($clLocs as $cl)
      <a class="loc" href="{{ $clUrl($cl) }}">
        @include('partials.flag', ['flagSrc' => $cl->flagSvg(), 'flagEmoji' => $cl->flagEmoji(), 'flagSize' => 16])
        {{ __('ui.cl_anchor', ['city' => $cl->cityLabel(), 'country' => $cl->countryLabel()]) }}
      </a>
      @endforeach
    </div>
  </div>
</section>
@endif
