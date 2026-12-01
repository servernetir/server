{{-- Navigation only. These links are not assertions of SEO equivalence. --}}
@php
    $isMarketSwitcher = $marketSwitcher ?? false;
    $identifyCurrentMarket = $isMarketSwitcher || ($highlightMarketLocale ?? false);
@endphp
<nav @class(['lang-links', 'market-site-language-switcher' => $isMarketSwitcher]) @isset($languageSwitcherLabel) aria-label="{{ $languageSwitcherLabel }}" @endisset @if($languageSwitcherWrap ?? false) style="flex-wrap:wrap" @endif>
    @foreach($languageLinks as $languageCode => $languageUrl)
        @unless($loop->first)<span aria-hidden="true">|</span>@endunless
        @php
            $isCurrentLanguage = $languageCode === $activeLanguage;
            $isPilotLanguage = in_array($languageCode, \App\Support\InternationalMarket::PILOT_LOCALES, true);
        @endphp
        <a href="{{ $languageUrl }}"@if($isMarketSwitcher || $isPilotLanguage || ($exactLanguages ?? false)) lang="{{ $languageCode }}"@endif @if($keepN8nSelection ?? false) data-n8n-lang-dest="{{ $languageCode }}"@endif @if($keepDomainSelection ?? false) data-domain-lang-dest="{{ $languageCode }}"@endif @if($identifyCurrentMarket || ! $isPilotLanguage) @class(['active' => $isCurrentLanguage]) @endif @if($identifyCurrentMarket && $isCurrentLanguage) aria-current="page" @endif>{{ \App\Support\InternationalMarket::LANGUAGES[$languageCode]['label'] }}</a>
    @endforeach
</nav>
