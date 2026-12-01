@extends('layouts.site')

@php
    $marketHub = $marketKnowledgeHub ?? false;
    $kbText = fn (string $key, array $replace = []): string => __(($marketHub ? 'knowledge-public.' : 'ui.').$key, $replace);
@endphp
@section('title', $kbText('kb_title').' — '.__('ui.brand'))
@section('description', $kbText($marketHub ? 'hub_intro' : 'kb_sub'))

@section('content')
{{-- ============ HERO + SEARCH ============ --}}
<section class="hero hero-sub" style="padding-bottom:55px">
  <div class="container">
    <div class="hero-sub-inner">
      <span class="badge reveal"><span class="pulse"></span><span>{{ __('ui.nav_knowledge') }}</span></span>
      <h1 class="reveal" style="transition-delay:.08s">{{ $kbText('kb_h1a') }} <span class="grad">{{ $kbText('kb_h1b') }}</span></h1>
      <p class="lead reveal" style="transition-delay:.16s">{{ $kbText($marketHub ? 'hub_intro' : 'kb_sub') }}</p>
      <div class="kb-search reveal" style="transition-delay:.24s">
        <svg class="icon"><use href="#i-search"/></svg>
        <input type="search" id="kb-search" placeholder="{{ $kbText($marketHub ? 'search_visible' : 'kb_search_ph') }}" @if($marketHub) aria-label="{{ $kbText('search_visible') }}" @endif autocomplete="off">
      </div>
    </div>
  </div>
</section>

{{-- ============ BLOG ============ --}}
<section class="section" id="blog" style="padding-top:20px">
  <div class="container">
    <div class="section-head reveal">
      <span class="badge">{{ $marketHub ? $kbText('menu.blog') : lc(config('servernet.knowledge_menu')[0])['t'] }}</span>
      <h2>{{ $kbText('kb_blog_title') }}</h2>
      <p>{{ $kbText('kb_blog_sub') }}</p>
      @if($marketHub)<p>{{ $kbText('article_handoff') }}</p>@endif
    </div>
    {{-- نوشته‌های **واقعیِ** بلاگ از دیتابیس (همان‌ها که در پنل مدیریت منتشر
         می‌شوند). اگر هنوز نوشته‌ای نیست، کارت‌های نمونهٔ config نشان داده
         می‌شود تا صفحه خالی نماند. --}}
    <div class="kb-grid" id="kb-articles">
      @forelse($posts as $i => $p)
      @php $tag = $p['tags'][0] ?? ($p['category'] ?? ''); @endphp
      <article class="kb-card reveal" style="transition-delay:{{ $i * 60 }}ms" data-search="{{ $p['title'] }} {{ $tag }} {{ $p['excerpt'] }}">
        <div class="kb-card-top">
          @if($tag)<span class="kb-tag">{{ $tag }}</span>@endif
          <span class="kb-min"><svg class="icon"><use href="#i-clock"/></svg>{{ $isFa ? fa_num($p['reading']) : $p['reading'] }} {{ $kbText('kb_min') }}</span>
        </div>
        <span class="kb-ico"><svg class="icon"><use href="#i-{{ $p['icon'] ?: 'book' }}"/></svg></span>
        <h3><a href="{{ lroute('blog', $p['slug']) }}"@if($marketHub) lang="en" hreflang="en"@endif>{{ $p['title'] }}@if($marketHub) (EN)@endif</a></h3>
        <p @if($marketHub) lang="en" @endif>{{ \Illuminate\Support\Str::limit($p['excerpt'], 120) }}</p>
        <div class="kb-card-foot">
          <time>{{ blog_date($p['date']) }}</time>
          {{-- لینکِ واقعی به نوشته؛ قبلاً href="#" بود و هم کاربر را به جایی
               نمی‌برد هم برای گوگل لینکِ مرده بود --}}
          <a class="buy" href="{{ lroute('blog', $p['slug']) }}"@if($marketHub) hreflang="en"@endif>{{ $kbText('kb_read') }}@if($marketHub) <small lang="en">(EN)</small>@endif <svg class="icon dir"><use href="#i-arrow"/></svg></a>
        </div>
      </article>
      @empty
      {{-- 🔴 اگر نوشته‌ای نیست، **هیچ** نشان نده.

           تا شهریور ۱۴۰۵ این‌جا شش مقالهٔ ساختگی با عنوان و توضیح و **تاریخِ
           جعلی** رندر می‌شد تا «صفحه خالی نماند». روی پروداکشن هرگز دیده نشد
           (چون نوشتهٔ واقعی هست)، ولی روی هر نصبِ تازه یا هر لحظه‌ای که
           `BlogRepository` خالی برگردد — مثلاً یک قطعیِ دیتابیس — سایت شش
           مقالهٔ نداشته را تبلیغ می‌کرد.

           صفحهٔ خالی صادق است؛ صفحهٔ پر از محتوای ساختگی نیست. --}}
      @endforelse
    </div>

    {{-- لینک به آرشیوِ کاملِ بلاگ — هم برای کاربر و هم لینک‌سازیِ داخلی --}}
    @if(!empty($posts))
    <div style="text-align:center;margin-top:26px">
      <a class="btn btn-glass" href="{{ lroute('blog.index') }}"@if($marketHub) hreflang="en"@endif>
        {{ $kbText('bl_all') }}@if($marketHub) <small lang="en">(EN)</small>@endif <svg class="icon dir"><use href="#i-arrow"/></svg>
      </a>
    </div>
    @endif
  </div>
</section>

{{-- ============ WEBINARS ============
     🔴 فقط وقتی وبینارِ **واقعی** ثبت شده باشد.

     تا امروز سه وبینارِ ساختگی با تاریخ و ساعتِ مشخص («پنجشنبه ۲۵ تیر · ۱۸:۰۰»)
     نشان داده می‌شد و دکمهٔ «ثبت‌نام»شان به `href="#"` می‌رفت — یعنی روی همان
     صفحه‌ای که قرار است اعتبارِ فنیِ تیم را نشان دهد، رویدادی تبلیغ می‌شد که
     وجود نداشت و کلیکش هیچ کاری نمی‌کرد.

     همان قاعدهٔ صفحهٔ `/status` که عمداً هیچ عددِ آپتایمِ ساختگی نمی‌سازد:
     بخشی که مشتری برای راستی‌آزمایی نگاهش می‌کند، با محتوای ساختگی از نبودنش
     بدتر است. آرایه‌اش در `config/knowledge.php` خالی شد؛ هر وقت وبینارِ
     واقعی داشتید همان‌جا اضافه کنید و این بخش خودش برمی‌گردد. --}}
@if(!empty($kb['webinars']))
<section class="section" id="webinars" style="padding-top:40px">
  <div class="container">
    <div class="section-head reveal">
      <span class="badge">{{ lc(config('servernet.knowledge_menu')[1])['t'] }}</span>
      <h2>{{ __('ui.kb_web_title') }}</h2>
      <p>{{ __('ui.kb_web_sub') }}</p>
    </div>
    <div class="kb-webinars">
      @foreach($kb['webinars'] as $i => $w)
      <div class="kb-webinar reveal" style="transition-delay:{{ $i * 70 }}ms">
        <span class="dc-icon know"><svg class="icon"><use href="#i-{{ $w['icon'] }}"/></svg></span>
        <div class="kb-web-txt">
          <b>{{ lc($w)['t'] }}</b>
          <small>{{ lc($w)['d'] }}</small>
          <span class="kb-web-meta"><svg class="icon"><use href="#i-video"/></svg>{{ lc($w)['date'] }} · <i dir="ltr">{{ $w['len'] }}</i></span>
        </div>
        <a class="btn btn-glass" href="#">{{ __('ui.kb_register') }}</a>
      </div>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- ============ DOCS ============ --}}
<section class="section" id="docs" style="padding-top:40px">
  <div class="container">
    <div class="section-head reveal">
      <span class="badge">{{ $marketHub ? $kbText('menu.docs') : lc(config('servernet.knowledge_menu')[2])['t'] }}</span>
      <h2>{{ $kbText('kb_docs_title') }}</h2>
      <p>{{ $kbText($marketHub ? 'docs_intro' : 'kb_docs_sub') }}</p>
    </div>
    {{-- 🔴 شمارش از خودِ پایگاه دانش می‌آید، نه از عددِ سخت‌کد. پیش از این شش
         دستهٔ ساختگی جمعاً «۱۶۴ مقاله» ادعا می‌کردند در حالی که کلِ مستندات
         ۳۵ سند است. چراییِ کامل در `SiteController::knowledge()`. --}}
    <div class="kb-docs">
      @foreach($docSections as $i => $d)
      <a class="kb-doc reveal" style="transition-delay:{{ $i * 50 }}ms"
         href="{{ $d['first'] ? lroute('docs', $d['first']) : lroute('docs.index') }}"@if($marketHub) hreflang="en"@endif>
        <span class="dc-icon"><svg class="icon"><use href="#i-{{ $d['icon'] }}"/></svg></span>
        <b>{{ $marketHub ? $kbText('doc_sections.'.$d['key'].'.t') : lc($d['meta'])['t'] }}</b>
        @if($marketHub)
        <small>{{ $kbText('docs_count', ['count' => $d['count']]) }} <span lang="en">(EN)</span></small>
        @else
        <small>{{ $isFa ? fa_num($d['count']) : $d['count'] }} {{ __('ui.kb_articles') }}</small>
        @endif
      </a>
      @endforeach
    </div>
  </div>
</section>

{{-- ============ LEARNING ============
     🔴 مثلِ وبینارها: فقط وقتی چیزِ واقعی هست.

     سه ادعای مشخص این‌جا بود که هیچ‌کدام وجود نداشتند و هیچ لینکی هم نداشتند:
     «دورهٔ رایگان — ۱۲ جلسه ویدیویی»، «پادکست — هر دو هفته»، «میتاپ DevOps
     تهران — میزبانی فصلی». اینها آرزو نیستند، **ادعای واقعی**اند: بازدیدکننده
     می‌خوانَد و راهی برای اقدام ندارد، و اگر بپرسد باید بگوییم وجود ندارد.

     ⚠️ اگر این‌ها در برنامه‌اند، همان `config/knowledge.php` را پر کنید و بخش
     خودش برمی‌گردد — ولی آن‌وقت باید لینکِ واقعی هم داشته باشند. --}}
@if(!empty($kb['learning']))
<section class="section" id="learning" style="padding-top:40px">
  <div class="container">
    <div class="section-head reveal">
      <span class="badge">{{ lc(config('servernet.knowledge_menu')[3])['t'] }}</span>
      <h2>{{ __('ui.kb_learn_title') }}</h2>
    </div>
    <div class="why-grid">
      @foreach($kb['learning'] as $i => $l)
      <div class="witem reveal" style="transition-delay:{{ $i * 60 }}ms">
        <div class="wicon"><svg class="icon"><use href="#i-{{ $l['icon'] }}"/></svg></div>
        <div>
          <h4>{{ lc($l)['t'] }} <span class="free-badge">{{ lc($l['tag']) }}</span></h4>
          <p>{{ lc($l)['d'] }}</p>
        </div>
      </div>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- ============ DEVELOPERS ============ --}}
<section class="section" id="developers" style="padding-top:40px;padding-bottom:60px">
  <div class="container">
    <div class="sig-panel sig-term reveal">
      <div class="section-head">
        <span class="badge">{{ $kbText('kb_dev_badge') }}</span>
        <h2>{{ $kbText('kb_dev_title') }}</h2>
        <p>{{ $kbText($marketHub ? 'dev_intro' : 'kb_dev_sub') }}</p>
      </div>
      @unless($marketHub)
      <div class="terminal" aria-hidden="true">
        <div class="bar"><i class="r"></i><i class="y"></i><i class="g"></i><span>api.servernet.cloud</span></div>
        <div class="body">
          <div class="ln p">$ curl -H "Authorization: Bearer $SNET_TOKEN" \</div>
          <div class="ln w">    https://api.servernet.cloud/v1/servers</div>
          <div class="ln ok">{ "servers": [ { "id": "srv-8f2a", "status": "running", "ip": "185.xx.xx.42" } ] }</div>
          <div class="ln c"># Full REST API · OpenAPI docs · Python & Node SDKs</div>
        </div>
      </div>
      @endunless
      <div style="text-align:center;margin-top:30px">
        <a class="btn btn-glass" href="{{ $marketHub ? lroute('developers.platform') : '#' }}"@if($marketHub) hreflang="en"@endif>{{ $kbText('kb_dev_cta') }}@if($marketHub) <small lang="en">(EN)</small>@endif<svg class="icon dir" style="width:16px;height:16px"><use href="#i-arrow"/></svg></a>
      </div>
    </div>
  </div>
</section>

{{-- ============ NEWSLETTER CTA ============ --}}
<section class="cta-wrap reveal">
  <div class="cta">
    @if($marketHub)
    <h2>{{ $kbText('archive_title') }}</h2>
    <p>{{ $kbText('archive_intro') }}</p>
    <a class="btn btn-primary" href="{{ lroute('blog.index') }}" hreflang="en">{{ $kbText('archive_link') }} <small lang="en">(EN)</small></a>
    @else
    <h2>{{ __('ui.kb_nl_title') }}</h2>
    <p>{{ __('ui.kb_nl_sub') }}</p>
    <form class="kb-nl" onsubmit="event.preventDefault(); this.querySelector('.kb-nl-ok').hidden=false; this.reset();">
      <input type="email" required placeholder="{{ __('ui.kb_nl_ph') }}" dir="ltr" aria-label="Email">
      <button class="btn btn-primary" type="submit">{{ __('ui.kb_nl_btn') }}</button>
      <span class="kb-nl-ok" hidden>✓ {{ __('ui.kb_nl_ok') }}</span>
    </form>
    @endif
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  // جستجوی زنده روی کارت‌های مقاله
  const input = document.getElementById('kb-search');
  if (!input) return;
  input.addEventListener('input', () => {
    const q = input.value.trim().toLowerCase();
    document.querySelectorAll('#kb-articles .kb-card').forEach((c) => {
      c.style.display = !q || (c.dataset.search + c.textContent).toLowerCase().includes(q) ? '' : 'none';
    });
    if (q) document.getElementById('blog').scrollIntoView({ behavior: 'smooth' });
  });
});
</script>
@endsection
