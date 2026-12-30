{{-- Navigation only. These links are not assertions of SEO equivalence. --}}
@php
    $isMarketSwitcher = $marketSwitcher ?? false;
    if (request()->routeIs('account.*', 'en.account.*', 'tr.account.*')
        && auth('customer')->check() && isset($languageLinks['en'])) {
        // The composer has already resolved route parameters and removed
        // arbitrary query data. Never forward a signed URL or payment token.
        $accountUrl = $languageLinks['en'];
        if (! preg_match('~^/en/account(?:/|$)~', (string) parse_url($accountUrl, PHP_URL_PATH))) {
            $accountUrl = route('en.account.home');
        }
        foreach (['en', ...\App\Support\InternationalMarket::PILOT_LOCALES] as $code) {
            $languageLinks[$code] = url()->query($accountUrl, ['panel_lang' => $code]);
        }
        $languageSwitcherWrap = true;
        $highlightMarketLocale = true;
    }
    if (request()->isMethod('GET') && preg_match('~^(?:(?:en|tr)/)?(login(?:/code|/2fa)?|register(?:/verify|/identity|/finish)?)$~D', request()->path(), $authPath)) {
        // Rebuild from a known path only. Never copy callback or verification query parameters.
        $languageLinks = ['fa' => url($authPath[1]), 'en' => url('en/'.$authPath[1]), 'tr' => url('tr/'.$authPath[1])];
        foreach (['en', ...\App\Support\InternationalMarket::PILOT_LOCALES] as $code) {
            $languageLinks[$code] = url()->query('en/'.$authPath[1], ['panel_lang' => $code]);
        }
        $languageSwitcherWrap = $highlightMarketLocale = true;
    }
    if (isset($languageLinks['en']) && request()->routeIs('console-store.*', 'account.cloud.store', 'en.account.cloud.store', 'tr.account.cloud.store')) {
        // Explicit selection must win over the language stored by a previous visit.
        $languageLinks['en'] = url()->query(route('en.account.cloud.store'), ['panel_lang' => 'en']);
    }
    $resolvedLanguages = \App\Support\PageLanguages::navigation(request(), $languageLinks, $hrefLangUrls ?? [], $activeLanguage);
    if ($resolvedLanguages !== $languageLinks || request()->routeIs('dedicated.auction', '*.dedicated.auction')) {
        $languageLinks = $resolvedLanguages;
        $languageSwitcherWrap = $highlightMarketLocale = true;
    }
    $identifyCurrentMarket = $isMarketSwitcher || ($highlightMarketLocale ?? false);
@endphp
<nav translate="no" @class(['lang-links', 'market-site-language-switcher' => $isMarketSwitcher]) @isset($languageSwitcherLabel) aria-label="{{ $languageSwitcherLabel }}" @endisset @if($languageSwitcherWrap ?? false) style="flex-wrap:wrap" @endif>
    @foreach($languageLinks as $languageCode => $languageUrl)
        @unless($loop->first)<span aria-hidden="true">|</span>@endunless
        @php
            $isCurrentLanguage = $languageCode === $activeLanguage;
            $isPilotLanguage = in_array($languageCode, \App\Support\InternationalMarket::PILOT_LOCALES, true);
        @endphp
        <a href="{{ $languageUrl }}"@if($isMarketSwitcher || $isPilotLanguage) lang="{{ $languageCode }}"@endif @if($identifyCurrentMarket || ! $isPilotLanguage) @class(['active' => $isCurrentLanguage]) @endif @if($identifyCurrentMarket && $isCurrentLanguage) aria-current="page" @endif>{{ \App\Support\InternationalMarket::LANGUAGES[$languageCode]['label'] }}</a>
    @endforeach
</nav>
