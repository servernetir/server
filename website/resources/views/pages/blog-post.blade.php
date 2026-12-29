@extends('layouts.site')

{{-- ترجمهٔ این زبان نرسیده و بدنه fallback فارسی است — نسخهٔ fallback عمداً ۲۰۰
     می‌ماند (تصمیم ثبت‌شده) ولی نه ایندکس می‌شود نه در sitemap است؛ با رسیدنِ
     ترجمه (کرونِ translate-missing) هر دو خودکار برمی‌گردند. (RG-SITEMAP-04) --}}
@if(!empty($post['untranslated']))
@section('noindex', '1')
@endif

@php
    $cats = config('blog.categories');
    $covers = config('blog.covers');
    $cat = $cats[$post['category']] ?? null;
    $url = url()->current();
    $shareTitle = rawurlencode($post['title']);
    $shareUrl = rawurlencode($url);
    /* ⚠️ `img_url()` مقدارِ خرابِ رشتهٔ «null» را هم نال می‌کند؛ وگرنه
       `src="null"` نسبی حل می‌شود و از `/en/blog/<slug>` یک ۴۰۴ روی
       `/en/blog/null` می‌سازد. */
    $img = img_url($post['image'] ?? null);              // تصویر شاخص واقعی (در صورت وجود)
    $author = $post['author'] ?? __('ui.brand');
    $initial = mb_strtoupper(mb_substr(trim($author), 0, 1));
    $reading = $isFa ? fa_num($post['reading']) : $post['reading'];
    $isDiscordGuide = app()->getLocale() === 'fa' && $post['slug'] === 'iranian-discord-servers';
    $intro = $isDiscordGuide
        ? 'در ادامه چند سرور فارسی‌زبان دیسکورد را معرفی می‌کنیم. برای گروه خودتان فضای اختصاصی می‌خواهید؟ با دیسکورد ایرانی سرورنت، کانال‌های متنی و صوتی با میزبانی ایران بسازید.'
        : ($post['excerpt'] ?? '');
    /* پلِ بلاگ→محصول: نگاشت اختصاصی همین راهنما، سپس دستهٔ پست.
       null یعنی نگاشت/محصول نیست و بلاک اصلاً رندر نمی‌شود — لینکِ مرده ممنوع. */
    $relProduct = blog_related_product($post['category'] ?? null, $post['slug'] ?? null);
@endphp

@section('title', $post['title'].' — '.__('ui.brand'))
@section('description', $intro)

@section('ogType', 'article')
@if($img)
@section('image', url($img))
@endif

@push('head')
@if(empty($post['untranslated']))
<meta name="robots" content="max-image-preview:large">
@endif
@if($img)
@if(\App\Services\BlogCoverStudio::srcset($img))
<meta property="og:image:type" content="image/webp">
<meta property="og:image:width" content="1280">
<meta property="og:image:height" content="800">
@endif
<meta property="og:image:alt" content="{{ $post['title'] }}">
<meta name="twitter:image:alt" content="{{ $post['title'] }}">
@endif
@if($cat)
<meta property="article:section" content="{{ lc($cat) }}">
@endif
@if(!empty($post['date']))
<meta property="article:published_time" content="{{ $post['date'] }}">
@endif
@if(!empty($post['updated']))
<meta property="article:modified_time" content="{{ $post['updated'] }}">
@endif
<style id="bp-reader">
#main>.bp-head>.container,#main>.bp-main>.container,#main>.bp-related>.container{max-width:1300px;margin-inline:auto}
#main>.bp-head{padding-block:calc(var(--header-h,112px) + 32px) 0}
.bp-head .blog-crumbs{align-items:center;margin-bottom:18px;gap:10px}
.bp-head .blog-crumbs .blog-post-cat{margin:0;padding:3px 11px;font-size:13px;font-weight:600;color:var(--text)}
.bp-intro{display:grid;grid-template-columns:minmax(0,1.42fr) minmax(0,1fr);align-items:center;gap:clamp(28px,4vw,60px)}
.bp-intro .bp-head-tx{min-width:0;overflow-wrap:anywhere}
.bp-intro h1{font-size:clamp(28px,3vw,42px);line-height:1.2;letter-spacing:-.025em;text-wrap:balance;margin:0 0 14px}
[dir=rtl] .bp-intro h1{line-height:1.55;letter-spacing:normal}
.bp-intro .bp-lead{font-size:clamp(16px,1.3vw,18px);line-height:1.72;margin:0 0 20px;text-wrap:pretty}
.bp-head .bp-community,.bp-main .bp-community{max-width:100%;white-space:normal;text-align:center;min-height:44px}
.bp-intro .bp-community{margin-bottom:16px}
.bp-intro .bp-byline{padding-top:15px;gap:12px}
.bp-intro .bp-byline-tx small{color:var(--muted)}
.bp-intro .bsh{width:42px;height:42px}
.bp-intro .bsh[hidden]{display:none}
.bp-head :focus-visible,.bp-outline :focus-visible{outline:2px solid var(--cyan);outline-offset:3px}
.bp-intro .bp-cover{width:100%;margin:0;min-height:0;aspect-ratio:16/10;border-radius:22px;isolation:isolate;background-color:var(--surface);box-shadow:0 16px 44px -24px #02061770}
.bp-intro .bp-cover img{position:absolute;inset:0;object-fit:contain}
.bp-intro .bp-cover-grid{background:radial-gradient(circle,#fff6 1px,transparent 1.4px) center/18px 18px;mask-image:linear-gradient(110deg,#000,transparent 65%)}
.bp-intro .bp-art{position:absolute;width:100%;height:100%;color:white;filter:drop-shadow(0 8px 12px #08153638)}
#main>.bp-main{padding-top:32px}
.bp-main .bp-layout{padding-top:26px;border-top:1px solid var(--line)}
.bp-main .blog-prose{overflow-wrap:anywhere;line-height:1.88}
.bp-main .blog-prose :is(h2,h3){scroll-margin-top:calc(var(--header-h,112px) + 20px)}
.bp-outline{display:none}
@media(max-width:1000px){
  .bp-main .bp-layout{grid-template-columns:minmax(0,1fr)}
  .bp-outline:not([hidden]){display:block;margin-bottom:18px;border-block:1px solid var(--line)}
  .bp-outline summary{cursor:pointer;padding:12px 0;font-weight:600}
  .bp-outline .bp-toc{margin-bottom:14px}
  .bp-main .bp-layout{border:0;padding:0}
}
@media(max-width:760px){
  #main>.bp-head{padding-top:calc(var(--header-h,112px) + 18px)}
  .bp-head .blog-crumbs{margin-bottom:12px}
  .bp-intro{grid-template-columns:minmax(0,1fr);gap:16px}
  .bp-intro h1{font-size:clamp(23px,5.9vw,30px);line-height:1.28;margin-bottom:10px}
  .bp-intro .bp-lead{font-size:15px;line-height:1.7;margin-bottom:12px}
  .bp-intro .bp-cover{aspect-ratio:auto;height:clamp(104px,29vw,146px);border-radius:16px}
  .bp-intro .bp-cover.has-img{height:clamp(164px,50vw,245px)}
  .bp-intro .bp-byline{padding-top:12px;gap:9px}
  .bp-intro .bp-share-inline{gap:5px}
  #main>.bp-main{padding-top:18px}
}
/* The fixed mobile header can wrap the seven locales across two rows. */
@media(max-width:640px){
  #main{--header-h:156px}
  .bp-intro .bp-share-inline .bsh{width:44px;height:44px}
}
@media(max-width:530px){
  .bp-intro .bp-share-inline{width:100%;margin:0}
  .bp-head .bp-community,.bp-main .bp-community{width:100%}
}
</style>
@endpush

@section('content')
<div class="bp-progress" aria-hidden="true"><span id="bp-bar"></span></div>

<header class="bp-head" aria-labelledby="bp-title">
  <div class="container">
    <nav class="blog-crumbs" aria-label="{{ __('ui.bl_title') }}">
      <a href="{{ lroute('home') }}">{{ __('ui.bl_home') }}</a><span aria-hidden="true">/</span>
      <a href="{{ lroute('blog.index') }}">{{ __('ui.bl_title') }}</a>
      @if($cat)<span aria-hidden="true">/</span><a class="blog-post-cat" href="{{ lroute('blog.index') }}?cat={{ $post['category'] }}">{{ lc($cat) }}</a>@endif
    </nav>
    <div class="bp-intro">
      <div class="bp-head-tx">
        <h1 id="bp-title">{{ $post['title'] }}</h1>
        @if(!empty($intro))
        <p class="bp-lead">{{ $intro }}</p>
        @endif
        @if($isDiscordGuide)
        <a class="btn btn-primary bp-community" href="{{ lroute('community.show') }}">
          مشاهدهٔ دیسکورد ایرانی
          <svg class="icon dir" aria-hidden="true"><use href="#i-arrow"/></svg>
        </a>
        @endif
        <div class="bp-byline">
          <span class="bp-av" aria-hidden="true">{{ $initial }}</span>
          <div class="bp-byline-tx">
            <b>{{ $author }}</b>
            <small>
              <span><svg class="icon"><use href="#i-clock"/></svg><time @if(!empty($post['date'])) datetime="{{ $post['date'] }}" @endif>{{ blog_date($post['date'] ?? '') }}</time></span>
              <i>·</i>
              <span><svg class="icon"><use href="#i-book"/></svg>{{ $reading }} {{ __('ui.bl_min') }}</span>
            </small>
          </div>
          {{-- ممیزی ۴ (QA، ۴ دور): هیچ hrefی با الگوی share نماند — نقطه‌های
               اشتراکِ تلگرام و لینکدین بدونِ کوئری ۴۰۴اند و چهار دور «لینکِ
               اشتراک‌گذاری شکسته» شمرده شدند (Audit4RegressionTest سورسِ همین
               فایل را قفل کرده، پس آن الگوها حتی در کامنت هم ممنوع‌اند).
               جایگزین: لینک ایستا + اشتراکِ بومی (موبایل، تلگرام را هم می‌گیرد). --}}
          <div class="bp-share-inline">
            <a class="bsh wa" href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}" target="_blank" rel="noopener" aria-label="WhatsApp"><svg class="icon"><use href="#i-message"/></svg></a>
            <a class="bsh em" href="mailto:?subject={{ $shareTitle }}&body={{ $shareTitle }}%0A{{ $shareUrl }}" aria-label="Email"><svg class="icon"><use href="#i-mail"/></svg></a>
            <button class="bsh ns" type="button" data-native-share data-title="{{ $post['title'] }}" data-url="{{ $url }}" hidden aria-label="{{ __('ui.bl_share') }}"><svg class="icon"><use href="#i-send"/></svg></button>
            <button class="bsh cp" type="button" id="blog-copy" data-url="{{ $url }}" data-done="{{ __('ui.bl_copied') }}" aria-label="{{ __('ui.lk_copy') }}"><svg class="icon"><use href="#i-link"/></svg></button>
          </div>
        </div>
      </div>
      <figure class="bp-cover {{ $img ? 'has-img' : '' }}" @unless($img) aria-hidden="true" style="background:{{ $covers[$post['cover'] ?? 'a'] ?? '' }}" @endunless>
        @if($img)
          <img src="{{ url($img) }}" alt="{{ $post['title'] }}" fetchpriority="high" decoding="async"
               @if($coverSet = \App\Services\BlogCoverStudio::srcset($img)) width="1280" height="800" srcset="{{ $coverSet }}" sizes="(max-width: 760px) 94vw, (max-width: 1300px) 38vw, 490px" @endif>
        @else
          <span class="bp-cover-grid"></span>
          <span class="bp-cover-glow"></span>
          <svg class="bp-art" viewBox="0 0 480 300" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <circle cx="240" cy="150" r="118" opacity=".22" stroke-dasharray="3 7"/>
            <circle cx="240" cy="150" r="91" opacity=".24"/>
            <path d="M-20 78H95Q114 78 114 97V131Q114 150 133 150H184M-20 224H70Q90 224 90 204V170Q90 150 110 150H149M296 150H356Q375 150 375 131V96Q375 77 395 77H500M335 150Q355 150 355 170V204Q355 224 375 224H500" opacity=".65"/>
            <g fill="currentColor"><circle cx="65" cy="78" r="5"/><circle cx="90" cy="183" r="4"/><circle cx="375" cy="107" r="5"/><circle cx="409" cy="224" r="4"/></g>
            <rect x="184" y="94" width="112" height="112" rx="30" fill="#132449" fill-opacity=".72" stroke-opacity=".7"/>
            <use href="#i-{{ $post['icon'] ?? 'book' }}" x="210" y="120" width="60" height="60" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        @endif
      </figure>
    </div>
  </div>
</header>

{{-- ============ بدنه + سایدبار ============ --}}
<section class="section bp-main">
  <div class="container">
    <div class="bp-layout">

      <div class="bp-col">
        <details class="bp-outline" hidden>
          <summary>{{ __('ui.bl_toc') }}</summary>
          <nav aria-label="{{ __('ui.bl_toc') }}"><ul class="bp-toc"></ul></nav>
        </details>
        <article class="blog-prose" id="bp-article" aria-labelledby="bp-title">{!! app(\App\Services\EditorialPublication::class)->articleBody($post['content'] ?? '', app()->getLocale(), 'blog', $post['slug'], $post['category'] ?? '') !!}</article>
        @if(in_array($post['slug'], ['comfyui-hourly-gpu-guide', 'hourly-vs-monthly-billing'], true))
          @include('partials.related-calculator', [
              'calculatorSlug' => $post['slug'] === 'comfyui-hourly-gpu-guide' ? 'comfyui-gpu-cost' : 'vps-hourly-vs-monthly',
              'calculatorClass' => 'btn btn-glass',
          ])
        @endif
        @if($isDiscordGuide)
          <aside class="sla-doc">
            <h2>دنبال «دیسکورد ایرانی» برای گروه خودتان هستید؟</h2>
            <p>با سرویس اختصاصی سرورنت می‌توانید در ایران کانال‌های متنی و صوتی بسازید و دسترسی اعضای گروهتان را مدیریت کنید.</p>
            <a class="btn btn-primary bp-community" href="{{ lroute('community.show') }}">مشاهدهٔ امکانات و پلن‌های دیسکورد ایرانی</a>
          </aside>
        @endif
        @if(config('growth.article-'.$post['slug']))
        @include('partials.growth-guides', ['growthPage' => 'article-'.$post['slug']])
        @endif

        @if(!empty($post['tags']))
        <div class="blog-post-tags reveal">
          @foreach($post['tags'] as $t)<a href="{{ lroute('blog.index') }}?tag={{ urlencode($t) }}">{{ $t }}</a>@endforeach
        </div>
        @endif

        {{-- کارت نویسنده --}}
        <div class="bp-author reveal">
          <span class="bp-av lg" aria-hidden="true">{{ $initial }}</span>
          <div class="bp-author-tx">
            <b>{{ $author }}</b>
            <p>{{ __('ui.bl_author_bio') }}</p>
          </div>
          {{-- CTA به محصولِ مرتبط، نه /contact: ممیزی ۳ نشان داد ۱۰۷ پست ×
               «تماس با ما» بزرگ‌ترین تغذیه‌کنندهٔ /contact بود (۲۶۰ لینک) در
               حالی که مسیرِ خرید صفر لینک می‌گرفت. تماس در هدر/فوتر هست. --}}
          @if($relProduct)
          <a class="btn btn-glass bp-author-cta" href="{{ $relProduct['href'] }}"><svg class="icon"><use href="#i-server"/></svg>{{ $relProduct['title'] }}</a>
          @else
          <a class="btn btn-glass bp-author-cta" href="{{ lroute('contact') }}"><svg class="icon"><use href="#i-headset"/></svg>{{ __('ui.nav_contact') }}</a>
          @endif
        </div>

        {{-- اشتراک‌گذاری — همان قاعدهٔ ردیفِ بالای صفحه: صفر href با /share|/sharing --}}
        <div class="blog-share reveal">
          <span>{{ __('ui.bl_share') }}</span>
          <a class="bsh wa" href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}" target="_blank" rel="noopener" aria-label="WhatsApp"><svg class="icon"><use href="#i-message"/></svg></a>
          <a class="bsh em" href="mailto:?subject={{ $shareTitle }}&body={{ $shareTitle }}%0A{{ $shareUrl }}" aria-label="Email"><svg class="icon"><use href="#i-mail"/></svg></a>
          <button class="bsh ns" type="button" data-native-share data-title="{{ $post['title'] }}" data-url="{{ $url }}" hidden aria-label="{{ __('ui.bl_share') }}"><svg class="icon"><use href="#i-send"/></svg></button>
          <button class="bsh cp" type="button" data-copy data-url="{{ $url }}" data-done="{{ __('ui.bl_copied') }}" aria-label="{{ __('ui.bl_share') }}"><svg class="icon"><use href="#i-link"/></svg></button>
        </div>

        {{-- ============ نظرات ============ --}}
        <div id="comments" class="bp-comments-wrap">
          <h2 class="blog-comments-h reveal">{{ __('ui.bl_comments') }} <b>{{ $isFa ? fa_num($comments->count()) : $comments->count() }}</b></h2>

          @if(session('comment_status') === 'published')
          <div class="blog-note ok reveal">{{ __('ui.bl_published') }}</div>
          @elseif(session('comment_status') === 'pending')
          <div class="blog-note ok reveal">{{ __('ui.bl_pending') }}</div>
          @elseif(session('comment_status') === 'busy')
          <div class="blog-note reveal">{{ __('ui.bl_busy') }}</div>
          @endif

          @if($comments->count())
          <div class="blog-comments reveal">
            @foreach($comments as $c)
            <div class="blog-comment">
              <span class="blog-comment-av">{{ mb_substr($c->name, 0, 1) }}</span>
              <div class="blog-comment-b">
                <div class="blog-comment-h">
                  <b>{{ $c->name }}</b>
                  <small>{{ blog_date($c->created_at->toDateString()) }}</small>
                  @if($c->isTranslated())<span class="bc-tr" title="{{ __('ui.bl_translated_t') }}"><svg class="icon"><use href="#i-globe"/></svg>{{ __('ui.bl_translated') }}</span>@endif
                </div>
                <p>{{ $c->bodyIn() }}</p>

                @if($c->replyIn())
                <div class="bc-reply">
                  <div class="bc-reply-h">
                    <span class="bc-reply-av"><svg class="icon"><use href="#i-headset"/></svg></span>
                    <b>{{ __('ui.bl_reply_by') }}</b>
                    <span class="bc-ai">{{ __('ui.bl_ai_badge') }}</span>
                  </div>
                  <p>{{ $c->replyIn() }}</p>
                </div>
                @endif
              </div>
            </div>
            @endforeach
          </div>
          @else
          <p class="blog-no-comments reveal">{{ __('ui.bl_no_comments') }}</p>
          @endif

          <form class="blog-comment-form reveal" method="post" action="{{ lroute('blog.comment', $post['slug']) }}">
            @csrf
            <h3>{{ __('ui.bl_leave') }}</h3>
            @if($errors->any())<div class="blog-note err">{{ __('ui.bl_err') }}</div>@endif
            <div class="bcf-row">
              <input type="text" name="name" placeholder="{{ __('ui.bl_name') }}" maxlength="80" required value="{{ old('name') }}">
              <input type="email" name="email" placeholder="{{ __('ui.bl_email') }}" maxlength="120" value="{{ old('email') }}">
            </div>
            <input type="text" name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
            <textarea name="body" rows="4" placeholder="{{ __('ui.bl_your') }}" maxlength="2000" required>{{ old('body') }}</textarea>
            <button class="btn btn-primary" type="submit">{{ __('ui.bl_submit') }}<svg class="icon dir"><use href="#i-send"/></svg></button>
          </form>
        </div>
      </div>

      {{-- سایدبار چسبان با فهرست مطالب --}}
      <div class="bp-side-col">
        @include('partials.blog-sidebar', ['showToc' => true])
      </div>

    </div>
  </div>
</section>

{{-- ============ سرویس مرتبط (پل بلاگ→محصول — ممیزی ۳) ============
     بالای «مطالب مرتبط»، dofollow و با انکرِ توصیفی (نامِ واقعیِ محصول از
     configِ خودش). چون در قالب است، هر ۱۰۷ پستِ موجود و هر پستِ آینده
     خودبه‌خود حداقل یک لینک به صفحهٔ قابلِ خرید می‌دهند. --}}
@if($relProduct)
<section class="section" style="padding-top:0;padding-bottom:0">
  <div class="container">
    <div class="sol-cta reveal" style="padding:38px 30px">
      <div class="sol-cta-glow"></div>
      <span class="badge">{{ __('ui.bl_product_badge') }}</span>
      <h2 style="margin-top:12px">{{ $relProduct['title'] }}</h2>
      @if($relProduct['desc'] !== '')<p>{{ $relProduct['desc'] }}</p>@endif
      <div class="sol-cta-btns">
        <a class="btn btn-primary" href="{{ $relProduct['href'] }}">{{ $relProduct['title'] }} — {{ __(! empty($relProduct['quote_only']) ? 'ui.hp_contact_price' : 'ui.bl_product_cta') }}<svg class="icon dir" style="width:16px;height:16px"><use href="#i-arrow"/></svg></a>
      </div>
    </div>
  </div>
</section>
@endif

{{-- ============ مطالب مرتبط ============ --}}
@if(count($related))
<section class="section bp-related">
  <div class="container">
    <div class="section-head reveal" style="margin-bottom:26px"><h2 style="font-size:24px">{{ __('ui.bl_related') }}</h2></div>
    <div class="blog-grid blog-grid-3">
      @foreach($related as $i => $p)
      @php $rc = $cats[$p['category']] ?? null; @endphp
      <article class="blog-card reveal" style="transition-delay:{{ $i * 50 }}ms">
        @php $pImg = img_url($p['image'] ?? null); @endphp
        <a class="blog-card-cover {{ $pImg ? 'has-img' : '' }}" href="{{ lroute('blog', $p['slug']) }}" @unless($pImg) style="background:{{ $covers[$p['cover'] ?? 'a'] ?? '' }}" @endunless>
          @if($pImg)
            <img src="{{ $pImg }}" alt="{{ $p['title'] }}" loading="lazy" decoding="async"
                  @if($cardSet = \App\Services\BlogCoverStudio::srcset($pImg)) width="1280" height="800" srcset="{{ $cardSet }}" sizes="(max-width: 700px) 95vw, (max-width: 1050px) 46vw, 32vw" @endif>
          @else
            <svg class="icon"><use href="#i-{{ $p['icon'] ?? 'book' }}"/></svg>
          @endif
          @if($rc)<span class="blog-card-cat">{{ lc($rc) }}</span>@endif
        </a>
        <div class="blog-card-body">
          <div class="blog-card-meta"><span>{{ blog_date($p['date'] ?? '') }}</span></div>
          <h2><a href="{{ lroute('blog', $p['slug']) }}">{{ $p['title'] }}</a></h2>
          <p>{{ $p['excerpt'] ?? '' }}</p>
        </div>
      </article>
      @endforeach
    </div>
  </div>
</section>
@endif

{{-- ============ Article schema ============ --}}
@php
    $orgId = rtrim((string) config('app.url'), '/').'/#organization';
    $authorName = trim((string) ($post['author'] ?? ''));
    $author = $authorName !== '' && $authorName !== __('ui.bl_reply_by')
        ? ['@type' => 'Person', 'name' => $authorName]
        : ['@id' => $orgId];
@endphp
<script type="application/ld+json">{!! json_encode(array_filter([
    '@'.'context' => 'https://schema.org', '@type' => 'BlogPosting',
    '@id' => $url.'#post', 'url' => $url,
    'articleSection' => $cat ? lc($cat) : null,
    'isPartOf' => ['@type' => 'Blog', 'url' => lroute('blog.index'), 'name' => __('ui.bl_title')],
    'headline' => $post['title'], 'description' => $intro,
    'image' => $img ? url($img) : null,
    'datePublished' => $post['date'] ?? null,
    'dateModified' => $post['updated'] ?? ($post['date'] ?? null),
    'inLanguage' => app()->getLocale(),
    'wordCount' => word_count_fa($post['content'] ?? '') ?: null,
    'author' => $author,
    'publisher' => ['@id' => $orgId],
    'mainEntityOfPage' => $url,
]), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@php
    $trail = [
        ['name' => __('ui.bl_home'), 'item' => lroute('home')],
        ['name' => __('ui.bl_title'), 'item' => lroute('blog.index')],
    ];
    if ($cat) {
        $trail[] = ['name' => lc($cat), 'item' => lroute('blog.index').'?cat='.rawurlencode($post['category'])];
    }
    $trail[] = ['name' => $post['title'], 'item' => $url];
    $crumbs = [];
    foreach ($trail as $i => $entry) {
        $crumbs[] = ['@type' => 'ListItem', 'position' => $i + 1] + $entry;
    }
@endphp
<script type="application/ld+json">{!! json_encode([
    '@'.'context' => 'https://schema.org', '@type' => 'BreadcrumbList',
    'itemListElement' => $crumbs,
], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

{{-- FAQPage — فقط اگر مقاله واقعاً بخشِ پرسش داشته باشد.
     schemaِ خالی یا پرسشِ بی‌پاسخ، rich resultِ کلِ دامنه را رد می‌کند. --}}
@php($faqLd = article_faq_ld($post['content'] ?? ''))
@if($faqLd)
<script type="application/ld+json">{!! $faqLd !!}</script>
@endif

<script>
(function () {
  const article = document.getElementById('bp-article');

  /* ---- اشتراکِ بومی (موبایل) — فقط وقتی مرورگر پشتیبانی کند دیده می‌شود.
     روی موبایل شیتِ سیستم باز می‌شود و تلگرام/هرچیزِ نصب‌شده را پوشش می‌دهد —
     بدونِ هیچ hrefِ /share که ممیزی ۴ دور شکسته شمرد. ---- */
  document.querySelectorAll('[data-native-share]').forEach(btn => {
    if (!navigator.share) return;
    btn.hidden = false;
    btn.addEventListener('click', () => {
      navigator.share({ title: btn.dataset.title, url: btn.dataset.url }).catch(() => {});
    });
  });

  /* ---- کپی لینک ---- */
  document.querySelectorAll('#blog-copy,[data-copy]').forEach(btn => {
    btn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(btn.dataset.url);
        btn.classList.add('done');
        setTimeout(() => btn.classList.remove('done'), 1500);
      } catch (e) {}
    });
  });

  if (!article) return;

  /* ---- ساخت فهرست مطالب از تیترها ---- */
  const heads = article.querySelectorAll('h2, h3');
  const list = document.getElementById('bp-toc');
  const card = document.getElementById('bp-toc-card');
  const links = [];

  if (list && heads.length >= 2) {
    heads.forEach((h, i) => {
      if (!h.id) {
        const base = (h.textContent || '').trim().toLowerCase()
          .replace(/[^\p{L}\p{N}\s-]/gu, '').replace(/\s+/g, '-').slice(0, 60);
        h.id = base ? base + '-' + i : 'h-' + i;
      }
      const li = document.createElement('li');
      const a = document.createElement('a');
      a.href = '#' + h.id;
      a.textContent = h.textContent;
      if (h.tagName === 'H3') li.className = 'sub';
      a.addEventListener('click', ev => {
        ev.preventDefault();
        h.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block: 'start' });
        history.replaceState(null, '', '#' + h.id);
      });
      li.appendChild(a);
      list.appendChild(li);
      links.push({ el: h, a });
    });
    card.hidden = false;
    const outline = document.querySelector('.bp-outline');
    if (outline) {
      const mobile = outline.querySelector('ul');
      for (const item of list.children) mobile.appendChild(item.cloneNode(true));
      outline.hidden = false;
      outline.addEventListener('click', event => {
        if (event.target.closest('a')) outline.open = false;
      });
    }

    /* ---- هایلایت تیتر فعال هنگام اسکرول ---- */
    const spy = new IntersectionObserver(entries => {
      entries.forEach(en => {
        if (!en.isIntersecting) return;
        links.forEach(l => l.a.classList.toggle('on', l.el === en.target));
      });
    }, { rootMargin: '-90px 0px -70% 0px', threshold: 0 });
    heads.forEach(h => spy.observe(h));
  }

  /* ---- نوار پیشرفت مطالعه ---- */
  const bar = document.getElementById('bp-bar');
  if (bar) {
    let ticking = false;
    const update = () => {
      // موقعیت مطلق مقاله در سند (offsetTop نسبت به offsetParent است و اشتباه می‌شود)
      const top = article.getBoundingClientRect().top + window.scrollY;
      const end = top + article.offsetHeight;
      const mark = window.scrollY + window.innerHeight * 0.65;   // نقطه‌ی مطالعه
      const pct = Math.max(0, Math.min(1, (mark - top) / Math.max(1, end - top)));
      bar.style.transform = 'scaleX(' + pct + ')';
      ticking = false;
    };
    addEventListener('scroll', () => {
      if (!ticking) { ticking = true; requestAnimationFrame(update); }
    }, { passive: true });
    addEventListener('resize', update, { passive: true });
    update();
  }
})();
</script>
@endsection
