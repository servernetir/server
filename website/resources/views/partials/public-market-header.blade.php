@php
    $marketLanguageLinks = \App\Support\InternationalMarket::establishedSwitcher($marketPage) + $marketAlternates;
@endphp
<div class="site-header-wrap market-site-header">
    <div class="topbar market-site-topbar">
        <div class="container">
            @include('partials.language-switcher', [
                'languageLinks' => $marketLanguageLinks,
                'activeLanguage' => $marketLocale,
                'languageSwitcherLabel' => $marketContent['lang_label'],
                'marketSwitcher' => true,
            ])
        </div>
    </div>
    <header class="market-site-primary">
        <div class="container market-site-primary-inner">
            <a href="{{ \App\Support\InternationalMarket::url($marketLocale, 'home') }}" class="logo">
                <span class="logo-mark"><svg class="icon" aria-hidden="true"><use href="#i-server"/></svg></span> ServerNet
            </a>
            <nav class="market-site-nav" aria-label="{{ $marketContent['nav_label'] }}">
                @foreach(\App\Support\InternationalMarket::PAGES as $marketPageKey => $marketDefinition)
                    <a class="nav-link" href="{{ \App\Support\InternationalMarket::url($marketLocale, $marketPageKey) }}" @if($marketPageKey === $marketPage) aria-current="page" @endif>{{ $marketContent['pages'][$marketPageKey]['nav'] }}</a>
                @endforeach
            </nav>
            <div class="header-actions">
                <a class="login-btn" href="{{ url()->query($marketLoginUrl, ['panel_lang' => $marketLocale]) }}"><svg class="icon" aria-hidden="true"><use href="#i-user"/></svg><span>{{ $marketContent['login'] }}</span></a>
            </div>
        </div>
    </header>
</div>
