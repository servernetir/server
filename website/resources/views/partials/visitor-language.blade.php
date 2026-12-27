{{-- Shared HTML must remain identical for all visitors. Never put the country, IP or choice in this view. --}}
@php($languageEntry = $documentLocale === 'fa' && request()->routeIs('home'))
@if($languageEntry)
<style>
#sn-language-hint:not([hidden]) {
    position:fixed; z-index:180; left:50%; transform:translateX(-50%);
    bottom:calc(22px + env(safe-area-inset-bottom, 0px));
    max-width:calc(100vw - 32px); width:max-content; display:flex; align-items:center;
    padding:6px; gap:4px; background:var(--bg2,#080b16); color:var(--text,#e6eaf3);
    border:1px solid var(--line-2,#475569); border-radius:18px;
    box-shadow:0 6px 32px #02061736; font:600 14px/1.5 system-ui,sans-serif;
}
#sn-language-hint :is(a,button) {
    display:inline-flex; align-items:center; justify-content:center; min-height:42px;
    border:0; border-radius:12px; padding:6px 12px; background:none; color:inherit;
    cursor:pointer; font:inherit; text-decoration:none; text-align:center;
}
#sn-language-hint button:hover { background:var(--surface-2,#64748b30) }
#sn-language-hint a { gap:8px; background:#1d4ed8; color:#fff }
#sn-language-hint a:hover { background:#1e40af }
#sn-language-hint svg { flex:none }
#sn-language-hint button[lang="fa"] { font-family:IRANSans,sans-serif }
#sn-language-hint button:last-child { padding:0; min-width:40px }
#sn-language-hint :focus-visible { outline:2px solid currentColor; outline-offset:-4px }
@media(max-width:620px) {
    #sn-language-hint:not([hidden]) { bottom:calc(82px + env(safe-area-inset-bottom, 0px)); font-size:13px }
    #sn-language-hint :is(a,button) { padding-inline:8px; overflow-wrap:anywhere }
}
@media print { #sn-language-hint:not([hidden]) { display:none } }
</style>
<aside id="sn-language-hint" hidden translate="no" aria-live="polite">
    <a>
        <svg width="18" height="18" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
            <circle cx="12" cy="12" r="10"/><ellipse cx="12" cy="12" rx="4" ry="10"/><path d="M2 12h20"/>
        </svg>
        <span></span>
    </a>
    <button type="button" lang="fa" dir="rtl">ادامه به فارسی</button>
    <button type="button"><svg width="18" height="18" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m6 6 12 12M6 18 18 6"/></svg></button>
</aside>
@endif
<script>
(() => {
    'use strict';
    const languages = ['fa','en','tr','ru','az','fr','ar'];
    const choice = 'snet-language', snooze = 'snet-language-dismissed', seen = 'snet-language-seen';
    const hint = document.getElementById('sn-language-hint');
    let selected = false;
    function remember(code) {
        if (!languages.includes(code)) return;
        selected = true;
        if (hint) hint.hidden = true;
        try {
            localStorage.setItem(choice, code);
            localStorage.removeItem(snooze);
            sessionStorage.setItem(seen, '1');
        } catch (_) {}
    }

    // Only a deliberate switch is a preference. Opening a shared URL is not.
    document.querySelectorAll('nav.lang-links a[href]').forEach(link => {
        link.addEventListener('click', () => {
            const target = new URL(link.href);
            if (target.origin !== location.origin) return;
            const prefix = target.pathname.split('/')[1];
            remember(link.lang || (languages.includes(prefix) ? prefix : 'fa'));
        });
    });

    @if($languageEntry)
    if (!hint || location.pathname !== '/') return;
    // Only a previous explicit selection can navigate the bare homepage.
    // Never personalize shared HTML, indexed paths, signed URLs or deep links.
    function destination(code) {
        if (!languages.includes(code) || code === 'fa') return null;
        const alternate = document.querySelector('link[rel="alternate"][hreflang="' + code + '"]');
        if (!alternate) return null;
        const url = new URL(alternate.href);
        return url.origin === location.origin && url.pathname === '/' + code &&
            !url.search && !url.hash && !url.username && !url.password ? url : null;
    }
    let saved;
    try { saved = localStorage.getItem(choice); } catch (_) { return; }
    if (languages.includes(saved)) {
        const target = destination(saved);
        if (target && !location.search && !location.hash) location.replace(target.href);
        return;
    }
    if (!window.fetch) return;
    const labels = {
        en: ['Switch to English', 'Dismiss'],
        tr: ['Türkçeye geç', 'Kapat'],
        ru: ['Перейти на русский', 'Закрыть'],
        az: ['Azərbaycan dilinə keç', 'Bağla'],
        fr: ['Passer au français', 'Fermer'],
        ar: ['التبديل إلى العربية', 'إغلاق']
    };
    function suggest() {
        try {
            if (sessionStorage.getItem(seen) || Number(localStorage.getItem(snooze)) > Date.now()) return;
        } catch (_) { return; }
        fetch('/language/recommendation', {
            cache: 'no-store', credentials: 'omit', redirect: 'error', referrerPolicy: 'no-referrer',
            headers: {Accept: 'application/json'}
        }).then(response => response.ok ? response.json() : null).then(result => {
            if (selected || !result || !languages.includes(result.language)) return;
            const code = result.language;
            const url = destination(code);
            if (!url || localStorage.getItem(choice) !== saved) return;
            const link = hint.querySelector('a');
            const [stay, close] = hint.querySelectorAll('button');
            hint.dir = code === 'ar' ? 'rtl' : 'ltr';
            hint.lang = code;
            hint.setAttribute('aria-label', labels[code][0]);
            link.href = url.href;
            link.hreflang = code;
            link.querySelector('span').textContent = labels[code][0];
            close.setAttribute('aria-label', labels[code][1]);
            link.addEventListener('click', () => remember(code));
            stay.addEventListener('click', () => remember('fa'));
            function dismiss() {
                hint.hidden = true;
                try { localStorage.setItem(snooze, String(Date.now() + 30 * 86400000)); } catch (_) {}
            }
            close.addEventListener('click', dismiss);
            hint.addEventListener('keydown', event => { if (event.key === 'Escape') dismiss(); });
            window.addEventListener('storage', event => {
                if (event.key === choice || event.key === snooze) hint.hidden = true;
            });
            sessionStorage.setItem(seen, '1');
            hint.hidden = false;
        }).catch(() => {});
    }
    if (window.requestIdleCallback) window.requestIdleCallback(suggest, {timeout:3000});
    else window.setTimeout(suggest, 1000);
    @endif
})();
</script>
