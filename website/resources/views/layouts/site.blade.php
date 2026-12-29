{{-- $isFa / $faUrl / $enUrl / $homeUrl / $contact / $social از AppServiceProvider می‌آیند --}}
@php
    // The public market uses the site's locale middleware for these pages.
    // It is not a full checkout/account locale, and its SEO identity is explicit.
    $isPublicMarket = isset($marketLocale, $marketLanguage, $marketContent, $marketAlternates);
    $isRealMarketHome = $isPublicMarket && ($marketFullHome ?? false);
    $isCompactMarket = $isPublicMarket && ! $isRealMarketHome;
    $isExistingHome = request()->routeIs('home', 'en.home', 'tr.home');
    $documentLocale = $isPublicMarket ? $marketLocale : app()->getLocale();
    $documentDirection = locale_direction($documentLocale);
    /*
    | نوارِ «جای مشتری نشسته‌اید» (impersonation) — یک‌جا برای کلِ سایت.
    |
    | اینجا و نه در panel/layout.blade.php: مدیرِ واردشده در حسابِ مشتری در
    | صفحاتِ سایتِ اصلی هم می‌گردد (فروشگاه، کاتالوگ، بلاگ) و باید همه‌جا راهِ
    | بازگشت داشته باشد. خودِ نوار در partials/header.blade.php رندر می‌شود.
    |
    | هر دو شرط لازم است: کلیدِ نشست **و** مشتریِ واقعاً واردشده. اگر نشستِ
    | گاردِ customer از بین رفته باشد، نوارِ بی‌نام و بی‌فایده نباید رندر شود.
    */
    $impCust = ! $isPublicMarket && session(\App\Http\Controllers\Admin\ImpersonateController::SESSION_KEY)
        ? auth('customer')->user()
        : null;
    $impBar = $impCust !== null;
    $atlasPublic = ! $isCompactMarket && !preg_match('~^(?:en/|tr/)?(?:account|admin|login|register|password|checkout|cart|order|payment|oauth|system|api)(?:/|$)~', request()->path());
@endphp
<!DOCTYPE html>
<html lang="{{ $documentLocale }}" dir="{{ $documentDirection }}">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
@unless($isCompactMarket)
<meta name="csrf-token" content="{{ csrf_token() }}">
@endunless
<title>@yield('title', __('ui.meta_title'))</title>
<meta name="description" content="@yield('description', __('ui.meta_desc'))">
@php
    /*
    | یک URL مرجع برای همهٔ سیگنال‌های identity صفحه.
    |
    | قبلاً canonical می‌توانست از کنترلر `?cat=` یا `?page=` بگیرد ولی
    | `og:url` همیشه `url()->current()` بود و query را حذف می‌کرد؛ یک صفحه با
    | دو نام متناقض به crawler و شبکهٔ اجتماعی معرفی می‌شد. بخش‌های Bladeِ
    | فرزند در این لحظه ثبت شده‌اند، پس مقدار canonical امن و قابل‌استفاده است.
    */
    $canonicalSection = html_entity_decode(
        trim($__env->yieldContent('canonical')),
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );
    $canonicalUrl = $canonicalSection ?: ($isRealMarketHome ? $marketCanonical : url()->current());
@endphp
{{--
  🔴 صفحهٔ خطا نباید خودش را canonical کند و نباید hreflang بدهد.
  قبلاً صفحهٔ ۴۰۴ آدرسِ خرابِ خودش را canonical اعلام می‌کرد و به دو زبانِ
  دیگرِ **همان آدرسِ خراب** لینک می‌داد: کاربری که برای نجاتِ خودش زبان را عوض
  می‌کرد، به یک ۴۰۴ِ دیگر می‌رفت — سه بار پشتِ سرِ هم. و گوگل یک صفحهٔ ۴۰۴ِ
  بی‌noindex و خودcanonical را ایندکس‌پذیر می‌دید.
--}}
@hasSection('noindex')
<meta name="robots" content="noindex,follow">
@else
<link rel="canonical" href="{{ $canonicalUrl }}">
@hasSection('faOnly')
{{-- صفحهٔ فقط‌فارسی: نسخهٔ en/tr ندارد. اگر foreachِ پایین اجرا می‌شد،
     hreflangِ en/tr به «خانهٔ» آن زبان اشاره می‌کرد (fallbackِ سوییچر) —
     یعنی ادعای دروغ به گوگل که ترجمهٔ این صفحه، صفحهٔ اصلی است.
     مصرف‌کننده: صفحاتِ `/urmia/*` (ممیزی نهم، قلم ۲ — نسخهٔ en/tr آن‌ها با
     ۴۱۰ برداشته شد). ⚠️ این دو با هم معنا دارند: اگر روزی مسیرهای en/tr
     برگردند، `@section('faOnly')` هم باید از آن ویوها برداشته شود، وگرنه
     صفحهٔ زنده alternate نمی‌دهد و ترجمه‌هایش برای گوگل نامرئی می‌مانند.
     تستِ `UrmiaIsPersianOnlyTest` هر دو سرِ این قرارداد را نگه می‌دارد. --}}
<link rel="alternate" hreflang="fa" href="{{ $canonicalUrl }}">
@else
{{-- ⚠️ `$localeUrls` (از AppServiceProvider) فقط پارامترهای **روت** را
     می‌شناسد و رشتهٔ پرس‌وجو را نمی‌بیند. صفحه‌ای که حالتش در query است
     (`/blog?page=2`, `?cat=seo`) با آن، معادلِ انگلیسیِ خودش را `/en/blog`
     یعنی صفحهٔ **اول** اعلام می‌کرد — ادعای غلط به گوگل. چنین صفحه‌ای
     `$altUrls` را از کنترلر می‌فرستد. نامش عمداً با `$localeUrls` فرق
     دارد: view composer با `$view->with()` روی دادهٔ کنترلر می‌نشیند، پس
     هم‌نام‌کردنشان یعنی مقدارِ کنترلر بی‌صدا دور ریخته می‌شود. --}}
@php
    // A fully translated homepage can be equivalent to an existing homepage.
    // Compact discovery guides are not equivalent to full catalog pages.
    $detailRoute = request()->route();
    $detailAlternates = \App\Support\LocalizedPublicDetails::alternates(
        (string) $detailRoute?->getName(),
        $detailRoute ? array_intersect_key($detailRoute->parameters(), array_flip($detailRoute->parameterNames())) : [],
    );
    $hrefLangUrls = match (true) {
        // These translated category links carry the validated filter. Route-only
        // equivalents would point users and crawlers at the unfiltered catalog.
        !empty($categoryPage) && is_array($altUrls ?? null)
            && request()->is('ai/models', '*/ai/models')
            && ($altUrls[app()->getLocale()] ?? null) === $canonicalUrl => $altUrls,
        $isRealMarketHome && ($marketPage ?? 'home') !== 'home' => $marketAlternates,
        $isRealMarketHome, $isExistingHome => \App\Support\InternationalMarket::sharedHomeAlternateUrls(),
        request()->routeIs('vps.hourly', 'en.vps.hourly', 'tr.vps.hourly') => \App\Support\InternationalMarket::sharedPageAlternateUrls('hourly'),
        request()->routeIs('gpu', 'en.gpu', 'tr.gpu') => \App\Support\InternationalMarket::sharedPageAlternateUrls('gpu'),
        request()->routeIs('community.show', 'en.community.show', 'tr.community.show') => \App\Support\InternationalMarket::sharedPageAlternateUrls('community'),
        $isCompactMarket => $marketAlternates,
        $detailAlternates !== [] => $detailAlternates,
        ! empty($altUrls) && is_array($altUrls) => $altUrls,
        default => \App\Support\PublicMenuPages::alternates() ?: $localeUrls,
    };
    // A self alternate must resolve to the same public document, including its query.
    $selfLocale = app()->getLocale();
    if (isset($hrefLangUrls[$selfLocale]) && parse_url($canonicalUrl, PHP_URL_HOST) === parse_url(config('app.url'), PHP_URL_HOST)
        && rtrim((string) parse_url($canonicalUrl, PHP_URL_PATH), '/') === rtrim(request()->getPathInfo(), '/')) {
        $hrefLangUrls[$selfLocale] = $canonicalUrl;
    }
@endphp
@foreach($hrefLangUrls as $langCode => $langUrl)
<link rel="alternate" hreflang="{{ $langCode }}" href="{{ $langUrl }}">
@endforeach
@unless($isCompactMarket)
<link rel="alternate" hreflang="x-default" href="{{ $hrefLangUrls['fa'] ?? reset($hrefLangUrls) }}">
@endunless
@endif
@endif
<meta property="og:title" content="@yield('title', __('ui.meta_title'))">
<meta property="og:description" content="@yield('description', __('ui.meta_desc'))">
<meta property="og:type" content="@yield('ogType', 'website')">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:site_name" content="{{ $isPublicMarket ? 'ServerNet' : __('ui.brand') }}">
<meta property="og:locale" content="{{ $isPublicMarket ? $marketLanguage['og'] : (['fa' => 'fa_IR', 'en' => 'en_US', 'tr' => 'tr_TR'][$documentLocale] ?? 'en_US') }}">
@foreach(($hrefLangUrls ?? []) as $otherCode => $otherUrl)
@if($otherCode !== $documentLocale && isset(\App\Support\InternationalMarket::LANGUAGES[$otherCode]['og']))
<meta property="og:locale:alternate" content="{{ \App\Support\InternationalMarket::LANGUAGES[$otherCode]['og'] }}">
@endif
@endforeach
<meta property="og:image" content="@yield('image', asset('assets/img/og.png'))">
@unless($__env->hasSection('image'))
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
@endunless
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="@yield('title', __('ui.meta_title'))">
<meta name="twitter:description" content="@yield('description', __('ui.meta_desc'))">
<meta name="twitter:image" content="@yield('image', asset('assets/img/og.png'))">
<meta name="theme-color" content="#0A0E17">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('assets/img/og.png') }}">
@php
    $siteCssSource = public_asset_path('assets/css/site.css');
    $siteCssMin = public_asset_path('assets/css/site.min.css');
    $siteCss = $siteCssSource && $siteCssMin
        && @filemtime($siteCssMin) >= @filemtime($siteCssSource)
        ? 'assets/css/site.min.css' : 'assets/css/site.css';
    $landingPageCss = app(\App\Services\Cloud\LandingPageStyles::class)->inline($siteCss);
    $publicPageCss = $landingPageCss === null ? app(\App\Services\PublicPageStyles::class)->inline($siteCss) : null;
@endphp
@if($publicPageCss !== null && request()->is('vps/hourly', 'en/vps/hourly', 'tr/vps/hourly'))
@foreach(['IRANSans-Bold-web', 'IRANSans-web', 'IRANSans-Medium-web'] as $hourlyFont)
<link rel="preload" href="/assets/font/woff2/{{ $hourlyFont }}.woff2" as="font" type="font/woff2" crossorigin>
@endforeach
@elseif($landingPageCss === null && $publicPageCss === null)
<link rel="preload" href="{{ asset('assets/font/woff2/IRANSans-web.woff2') }}" as="font" type="font/woff2" crossorigin>
@elseif($landingPageCss !== null)
<link rel="preload" href="{{ asset('assets/font/woff2/IRANSans-location-20261011-400.woff2') }}" as="font" type="font/woff2" crossorigin fetchpriority="high">
<link rel="preload" href="{{ asset('assets/font/woff2/IRANSans-location-20261011-700.woff2') }}" as="font" type="font/woff2" crossorigin>
@endif
@php
    // A title-only font preserves the original glyphs and metrics.
    // Source-font or title changes safely fall back until the subset is rebuilt.
    $heroFont = 'assets/font/woff2/IRANSans-hero-20261010.woff2';
    $heroFontPath = public_asset_path($heroFont);
    $heroFontSource = public_asset_path('assets/font/woff2/IRANSans-Bold-web.woff2');
    $heroTextHashes = ['fa' => 'daf1f2e8e29bff2ae16d5b6aab750bb24c5059602feca82250c44496ccb75210', 'en' => '6024c94f0dca06eda3c93bd40aeaec2a12adbd5e84243dab1e4ff4f2ee13acf8', 'tr' => 'abaad352927b32e8829dcb52f4dbadb8279336682e9f1615f3f1c3a8512b7cb9'];
    $useHeroFont = request()->routeIs('home', 'en.home', 'tr.home')
        && $heroFontPath && $heroFontSource
        && @filemtime($heroFontPath) >= @filemtime($heroFontSource)
        && hash('sha256', __('ui.hero_h1a')."\n".__('ui.hero_h1b')) === ($heroTextHashes[app()->getLocale()] ?? '');
@endphp
@if($useHeroFont)
<link rel="preload" href="{{ asset_ver($heroFont) }}" as="font" type="font/woff2" crossorigin fetchpriority="high">
<style id="hero-font">@font-face{font-family:IRANSansHero;src:url('{{ asset_ver($heroFont) }}') format('woff2');font-weight:700;font-style:normal;font-display:swap}body .hero h1{font-family:IRANSansHero,var(--font-disp)}</style>
@elseif($landingPageCss === null && $publicPageCss === null)
<link rel="preload" href="{{ asset('assets/font/woff2/IRANSans-Bold-web.woff2') }}" as="font" type="font/woff2" crossorigin>
@endif
<script>(function(){try{var m=document.cookie.match(/(?:^|;\s*)snet-theme=(light|dark)/);var t=m?m[1]:localStorage.getItem('snet-theme');if(t==='light')document.documentElement.dataset.theme='light';}catch(e){}})();</script>
@if($landingPageCss !== null)
<style id="cloud-location-lcp">{!! $landingPageCss !!}</style>
@elseif($publicPageCss !== null)
@foreach($publicPageCss as $publicStyleName => $publicStyleCss)
<style id="public-page-{{ $publicStyleName }}-css">{!! $publicStyleCss !!}</style>
@endforeach
@else
<link rel="stylesheet" href="{{ asset_ver($siteCss) }}">
@unless($isCompactMarket)
<link rel="stylesheet" href="{{ asset_ver('assets/css/server-menu.css') }}">
@endunless
@endif
@if(! $isPublicMarket && $publicPageCss === null)
<link rel="stylesheet" href="{{ asset_ver('assets/css/site-select.css') }}">
@endif
{{-- صفحه‌هایی مثل پنل که CSS اختصاصی دارند، از اینجا تزریق می‌کنند --}}
@stack('head')
@php
    $salesGuide = ($atlasPublic || $isCompactMarket)
        && !$impBar && request()->isMethod('GET')
        && in_array(request()->getHost(), ['servernet.cloud', 'www.servernet.cloud'], true)
        && ! $__env->hasSection('console') && ! $__env->hasSection('private_report')
        && ! $__env->hasSection('noindex') && ! $__env->hasSection('faOnly')
        ? \App\Support\SalesGuide::page(request()->getPathInfo(), $documentLocale)
        : null;
@endphp
@if($salesGuide)
<link rel="stylesheet" href="{{ asset_ver('assets/css/sales-guide.css') }}">
<script src="{{ asset_ver('assets/js/sales-guide.js') }}" defer></script>
@endif
@if($atlasPublic)
@include('partials.atlas-public-assets')
@endif
@php
/*
| دادهٔ ساختاریافتهٔ سازمان — این‌جاست که نشانه‌های اعتماد واقعاً کار می‌کنند.
|
| گوگل و مدل‌های زبانی نامِ ثبتی و نشانی و شناسه را از همین می‌خوانند، نه از
| متنِ فوتر. ولی **فقط اگر پر باشند**: `legalName` یا `address`ِ خالی در
| schema بدتر از نبودنش است، چون داده‌ای می‌سازد که خودش می‌گوید ناقص است.
|
| ⚠️ `company_identity()` خالی‌ها را حذف کرده برمی‌گرداند، پس این‌جا فقط
| بررسیِ وجود لازم است نه دوباره trim.
*/
$org = [
    '@'.'context' => 'https://schema.org',
    '@type' => 'Organization',
    '@'.'id' => rtrim((string) config('app.url'), '/').'/#organization',
    'name' => 'ServerNet',
    'url' => config('app.url'),
    'logo' => url('/favicon.svg'),
    'foundingDate' => (string) config('company.founded', '2009'),
    // ⚠️ `social_profiles()` نه `$social`: `sameAs` باید **همهٔ** حساب‌های
    //    رسمی را بدهد تا گوگل بفهمد سه اینستاگرامِ ما یک شرکت‌اند، نه سه
    //    شرکت. `$social` عمداً فقط حسابِ همین زبان است — آن برای لینکِ
    //    دیداری درست است و برای schema غلط.
    'sameAs' => social_profiles(),
    'contactPoint' => [
        '@type' => 'ContactPoint',
        'telephone' => $contact['phone'],
        'email' => $contact['email'],
        'contactType' => 'customer support',
        'availableLanguage' => ['fa', 'en', 'tr'],
    ],
];

/*
| ⚠️ همه از `company_value()` — نه `config()`.
|
| این مقدارها حالا از **پنلِ مدیریت** وارد می‌شوند و `.env` فقط راهِ دوم است.
| اگر این‌جا `config()` می‌ماند، مدیر آن‌ها را در پنل پر می‌کرد، روی صفحهٔ تماس
| می‌دیدشان، و در schema هیچ‌کدام نمی‌آمد — یعنی همان‌جایی که گوگل و مدل‌های
| زبانی واقعاً نگاه می‌کنند خالی می‌مانْد، آن هم بی‌هیچ خطایی.
*/
if ($legalName = company_value('legal_name')) {
    $org['legalName'] = $legalName;
}

$street = company_value('address.street');
$city = company_value('address.city');
if ($street !== '' && $city !== '') {
    $org['address'] = array_filter([
        '@type' => 'PostalAddress',
        'streetAddress' => $street,
        'addressLocality' => $city,
        'addressRegion' => company_value('address.province'),
        'postalCode' => company_value('address.postcode'),
        // کشور فیلدِ پنل ندارد: همیشه ایران است و پرسیدنش فقط یک فیلدِ اضافه بود
        'addressCountry' => trim((string) config('company.address.country', 'IR')),
    ], fn ($v) => $v !== '');
}

// شناسهٔ ملی/ثبت — `identifier` جای استانداردِ schema برای همین است
$ids = array_values(array_filter([
    company_value('national_id'),
    company_value('registration_no'),
]));
if ($ids) {
    $org['identifier'] = count($ids) === 1 ? $ids[0] : $ids;
}
@endphp
<script type="application/ld+json">{!! json_encode($org, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@php
    $website = [
        '@'.'context' => 'https://schema.org',
        '@type' => 'WebSite',
        '@'.'id' => rtrim((string) config('app.url'), '/').'/#website',
        'url' => config('app.url'),
        'name' => 'ServerNet',
        'publisher' => ['@'.'id' => $org['@id']],
        'inLanguage' => array_keys(\App\Providers\AppServiceProvider::LOCALES),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($website, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@unless($isPublicMarket || \Illuminate\Support\Facades\View::hasSection('private_report'))@include('partials.gtm-head')@endunless
</head>
{{-- imp-on: به بدنه به اندازهٔ ارتفاعِ نوار padding-top می‌دهد تا نوار هیچ
     محتوایی را نپوشاند و padding-topهای موجود (hero ۱۷۰، pnl-wrap ۱۱۸، …)
     دست‌نخورده بمانند. قاعده‌هایش انتهای site.css است. --}}
<body @class(['imp-on' => $impBar, 'sn-public' => $atlasPublic, 'sn-console' => $__env->hasSection('console'), 'sn-market' => $isCompactMarket])>
@unless($isPublicMarket || \Illuminate\Support\Facades\View::hasSection('private_report'))@include('partials.gtm-body')@endunless

<a class="skip-link" href="#main">{{ $isCompactMarket ? $marketContent['skip'] : __('ui.skip') }}</a>
<div id="progress"></div>
<div class="aurora" aria-hidden="true"><div class="blob b1"></div><div class="blob b2"></div><div class="blob b3"></div></div>
<div class="grid-overlay" aria-hidden="true"></div>

@include('partials.icons')
@if($isCompactMarket)
@include('partials.public-market-header')
@else
@include('partials.header')
@endif

<main id="main">
    @yield('content')
    @if($salesGuide)
        @include('partials.sales-guide')
    @endif
</main>

@if($isCompactMarket)
@include('partials.public-market-footer')
@else
@include('partials.footer')
@unless($isPublicMarket || \Illuminate\Support\Facades\View::hasSection('private_report'))@include('partials.chat')@endunless
@endif

<script src="{{ asset_ver('assets/js/site.js') }}" defer></script>
@unless($isCompactMarket)
<script src="{{ asset_ver('assets/js/server-menu.js') }}" defer></script>
<script src="{{ asset_ver('assets/js/site-select.js') }}" defer></script>
@endunless
@if(in_array(request()->getHost(), ['servernet.cloud','www.servernet.cloud'], true) && ($atlasPublic || $isCompactMarket) && ! $__env->hasSection('console') && ! $__env->hasSection('private_report') && !preg_match('~^(?:(?:en|tr|ru|fr|az|ar|fa)/)?(?:account|admin|login|register|password|checkout|cart|order|payment|oauth|system|api)(?:/|$)~', request()->path()))
@unless($impBar || $__env->hasSection('noindex'))
@include('partials.visitor-language')
@endunless
@include('partials.sn-winter27',['dashboard'=>false,'occasion'=>\App\Support\Occasions::active($documentLocale)])
@endif
</body>
</html>
