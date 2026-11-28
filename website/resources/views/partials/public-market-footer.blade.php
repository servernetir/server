<footer class="market-site-footer">
    <div class="container market-site-footer-inner">
        <div class="f-about">
            <a href="{{ \App\Support\InternationalMarket::url($marketLocale, 'home') }}" class="logo">
                <span class="logo-mark"><svg class="icon" aria-hidden="true"><use href="#i-server"/></svg></span> ServerNet
            </a>
            <p>{{ $marketContent['footer_note'] }}</p>
        </div>
        <nav class="f-links market-site-footer-links" aria-label="ServerNet">
            @foreach(['contact', 'terms', 'privacy', 'status'] as $marketFooterKey)
                <a href="{{ \App\Http\Middleware\ConsoleHost::siteUrl(route('en.'.$marketFooterKey, [], false)) }}">{{ $marketContent[$marketFooterKey] }}</a>
            @endforeach
        </nav>
    </div>
</footer>
