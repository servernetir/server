@extends('layouts.site')

@php
    $lang = app()->getLocale();
    $text = \App\Support\RobotAuctionCopy::forLocale($lang);
    $links = [];
    foreach (['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'] as $code) {
        $links[$code] = url(($code === 'fa' ? '' : '/'.$code).'/dedicated/auction');
    }
    $altUrls = $links;
    $prefix = $lang === 'fa' ? '' : '/'.$lang;
    $currencyLabel = $market['currency'] === 'IRT' ? 'تومان' : '€';
    $fmt = fn ($price) => $market['currency'] === 'IRT' ? fa_num(number_format($price)).' تومان' : '€'.number_format($price, 2);
    $sample = collect($market['live'] ? $market['offers'] : [])->sortBy('price')->take(12);
@endphp
@section('title', __('dedicated-guide.title.auction').' | ServerNet')
@section('description', $text['intro'].' '.$text['de'].' · '.$text['fi'])
@section('canonical', $links[$lang])

@section('content')
<style>
#sn-auction{--a-edge:var(--line-2,var(--line));--a-fold:var(--surface);--a-green:#54e2b3;--a-soft:#21c9d511;--a-mid:#112038;--a-title:#f2f7ff;--a-cta:#62dfef;--a-cta-ink:#042232;position:relative;text-align:start;padding-block:clamp(28px,4vw,70px) 68px;color:inherit;font-size:14px;line-height:1.75;font-variant-numeric:tabular-nums}
html[data-theme="light"] #sn-auction{--a-green:#087556;--a-mid:#e6f4f8;--a-title:#0f2542;--a-cta:#046a83;--a-cta-ink:white}
#sn-auction *{box-sizing:border-box}
#sn-auction [hidden]{display:none!important}
#sn-auction :is(a,button,input,select,summary):focus-visible{outline:2px solid var(--cyan);outline-offset:3px}
#sn-auction :is(button,input,select){min-height:42px;font:inherit;color:inherit;border:1px solid var(--a-edge);background:var(--a-fold);border-radius:11px;padding:7px 12px;max-width:100%}
#sn-auction :is(select,button,summary){cursor:pointer}
#sn-auction select{color-scheme:dark}
html[data-theme="light"] #sn-auction select{color-scheme:light}
#sn-auction :is(input,select){width:100%;min-width:0}
#sn-auction :is(select,button):hover,#sn-auction button[aria-pressed=true]{border-color:var(--cyan);background-color:var(--a-soft);color:var(--cyan)}
#sn-auction :disabled{opacity:.64;cursor:default}
#sn-auction :is(h1,h2,h3,p,dl,dd){margin:0}
#sn-auction :is(h1,h2,h3,strong,dd){line-height:1.55;color:var(--a-title)}
#sn-auction :is(small,dt,label>span,.sa-hint){color:var(--muted);font-size:13px}
#sn-auction .sa-shell{width:min(1480px,94%);margin:auto}
#sn-auction .sa-heading{display:grid;grid-template-columns:1.35fr 1fr;gap:clamp(20px,4vw,60px);align-items:center;margin-bottom:28px}
#sn-auction .sa-eyebrow{display:flex;align-items:center;gap:10px;font-size:12px;letter-spacing:.13em;color:var(--cyan);font-weight:700;width:max-content}
#sn-auction .sa-eyebrow:before{content:"";height:2px;width:34px;background:var(--cyan)}
#sn-auction h1{font-size:clamp(27px,3vw,46px);margin:7px 0 9px;line-height:1.4;letter-spacing:normal}
#sn-auction .sa-heading p{max-width:67ch;color:var(--muted);font-size:15px;line-height:1.95}
#sn-auction .sa-board{position:relative;border-radius:20px;overflow:hidden;padding:18px 22px;background:linear-gradient(115deg,#15405960,transparent),var(--a-mid);border:1px solid var(--a-edge);isolation:isolate}
#sn-auction .sa-board:before{content:"";position:absolute;inset:0;z-index:-1;background:radial-gradient(circle,#68dded38 1px,transparent 1.2px) 0 0/14px 14px;mask-image:linear-gradient(120deg,transparent 36%,#000)}
#sn-auction .sa-line{display:flex;gap:10px;justify-content:space-between;align-items:center;flex-wrap:wrap}
#sn-auction .sa-board dl{display:grid;grid-template-columns:auto auto;gap:14px;margin:12px 0;padding:13px 0;border-block:1px solid var(--a-edge)}
#sn-auction .sa-board dd{font-size:clamp(18px,1.8vw,26px);font-weight:700;overflow-wrap:anywhere}
#sn-auction .sa-live{display:inline-flex;align-items:center;gap:8px;color:var(--a-green);font-weight:700}
#sn-auction .sa-live:before{content:"";width:8px;height:8px;background:currentColor;border-radius:50%;box-shadow:0 0 0 4px #23d4a924}
#sn-auction .sa-panel{border:1px solid var(--a-edge);border-radius:16px;background:var(--a-fold);padding:16px;margin-block:16px}
#sn-auction .sa-search{display:grid;grid-template-columns:minmax(210px,1fr) repeat(3,auto);gap:10px}
#sn-auction .sa-quick{display:flex;align-items:center;gap:7px;flex-wrap:wrap}
#sn-auction .sa-filters{margin-top:14px}
#sn-auction .sa-filters summary{color:var(--cyan);font-size:13px;width:max-content}
#sn-auction .sa-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr));gap:15px;align-items:end;margin-top:12px}
#sn-auction .sa-grid label{min-width:0;display:grid;gap:4px}
#sn-auction .sa-grid input[type=checkbox]{accent-color:var(--cyan);width:18px;min-height:18px;height:18px}
#sn-auction .sa-grid .sa-ecc{display:flex;gap:6px;align-items:center;min-height:42px;cursor:pointer}
#sn-auction .sa-note{border-inline-start:3px solid var(--cyan);background:var(--a-soft);padding:14px 18px;margin-block:16px;border-radius:8px}
#sn-auction .sa-card{display:grid;grid-template-columns:minmax(172px,1.65fr) minmax(136px,1.25fr) minmax(124px,1fr) minmax(145px,1.25fr) minmax(130px,1fr);align-items:center;gap:16px;border:1px solid var(--a-edge);padding:18px 21px;border-radius:16px;margin-top:11px;background:var(--a-fold);overflow-wrap:anywhere}
#sn-auction .sa-card:hover{border-color:var(--cyan)}
#sn-auction .sa-card h3{font-size:17px}
#sn-auction .sa-card :is(strong,small){display:block}
#sn-auction .sa-card .sa-price{font-size:19px}
#sn-auction .sa-card .sa-drop{color:var(--a-green);font-size:13px;font-weight:600}
#sn-auction .sa-timer{color:var(--cyan);font-family:ui-monospace,monospace;font-size:17px;line-height:1.6}
#sn-auction .sa-card button{font-size:13px;padding:5px 10px;min-height:36px}
#sn-auction .sa-card .sa-quick{margin-top:8px}
#sn-auction .sa-card .sa-inspect{border:0;background:none;color:var(--cyan);padding-inline:0;text-align:start}
#sn-auction .sa-buy{display:block;color:var(--a-cta-ink);background:var(--a-cta);text-align:center;padding:11px 12px;border-radius:11px;font-weight:700;line-height:1.45;text-decoration:none}
#sn-auction a.sa-buy:hover{filter:brightness(1.09)}
#sn-auction .sa-off{color:var(--muted);text-align:center;padding:9px;border:1px dashed var(--a-edge);border-radius:10px;font-size:13px}
#sn-auction .sa-actions{display:grid;gap:7px}
#sn-auction .sa-foot{margin-block:24px;padding-top:16px;border-top:1px solid var(--a-edge)}
#sn-auction .sa-foot a{color:var(--cyan)}
#sn-auction dialog{inset:0;position:fixed;background:var(--bg,#0b1528);color:var(--text,#e6effc);max-width:95vw;width:720px;max-height:88dvh;overflow:auto;margin:auto;border:1px solid var(--a-edge);border-radius:20px;padding:clamp(16px,3vw,28px)}
#sn-auction dialog::backdrop{background:#010818b8;backdrop-filter:blur(4px)}
#sn-auction dialog h2{font-size:20px}
#sn-auction dialog .sa-scroll{overflow:auto;max-height:45vh;margin-block:14px}
#sn-auction .sa-target{display:flex;gap:10px;flex-wrap:wrap;align-items:end}
#sn-auction .sa-target label{flex:1;min-width:160px}
#sn-auction .sa-target button{font-size:13px}
#sn-auction dialog table{width:100%;text-align:start;border-spacing:0;border-collapse:collapse;font-size:14px}
#sn-auction dialog :is(td,th){border-bottom:1px solid var(--a-edge);padding:10px 8px;text-align:start;min-width:112px}
#sn-auction dialog th{color:var(--muted)}
#sn-auction .sa-history{margin-top:12px}
#sn-auction .sa-history meter{accent-color:var(--cyan);flex:1;min-width:45px}
#sn-auction .sa-more{display:block;margin:20px auto}
#sn-auction .sa-focus{border-color:var(--cyan)}
#sn-auction .sa-tray{position:sticky;bottom:max(15px,env(safe-area-inset-bottom));display:flex;align-items:center;gap:12px;padding:8px 12px;width:fit-content;max-width:100%;margin:12px auto 0;border-radius:16px;border:1px solid var(--a-edge);background:var(--a-mid);box-shadow:0 12px 30px #03091938;z-index:5}
#sn-auction #sa-run:not(:disabled){background:var(--a-cta);color:var(--a-cta-ink);font-weight:700}
#sn-auction .sa-note{overflow-wrap:anywhere}
@media(max-width:1050px){
  #sn-auction .sa-card{grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
  #sn-auction .sa-card header{grid-column:1/-1;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
  #sn-auction .sa-search{grid-template-columns:1fr 1fr}
  #sn-auction .sa-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
}
@media(max-width:780px){
  #sn-auction .sa-heading{grid-template-columns:1fr;gap:16px;margin-bottom:18px}
  #sn-auction .sa-card,#sn-auction .sa-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
  #sn-auction .sa-card{padding:15px;gap:14px}
  #sn-auction .sa-card .sa-actions{align-self:end}
  #sn-auction .sa-card .sa-price{font-size:17px}
  #sn-auction .sa-shell{width:calc(100% - 28px)}
  #sn-auction .sa-board{padding:12px 16px}
  #sn-auction .sa-board dl{margin:8px 0;padding:8px 0}
  #sn-auction .sa-search{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
  #sn-auction .sa-search :is(input,select){grid-column:1/-1}
  #sn-auction :is(input,select){font-size:16px}
  #sn-auction :is(button,.sa-board dt){overflow-wrap:anywhere}
  #sn-auction .sa-panel{padding:12px}
  #sn-auction .sa-card button{min-height:41px}
}
@media(prefers-reduced-motion:no-preference){#sn-auction :is(button,a,.sa-card){transition:border-color .15s,background-color .15s}}
</style>
<section class="section" id="sn-auction">
<div class="sa-shell">
    <div class="sa-heading">
        <div>
            <div class="sa-eyebrow" dir="ltr">SERVERNET / BARE METAL</div>
            <h1>{{ $text['title'] }}</h1>
            <p>{{ $text['intro'] }}</p>
        </div>
        <div class="sa-board">
            <div class="sa-line"><span id="sa-live" class="sa-live" hidden>{{ $text['live'] }}</span><small>{{ $text['refresh'] }}</small></div>
            <dl>
                <div><dt>{{ $text['offers'] }}</dt><dd id="sa-total">{{ $market['live'] ? fa_num(count($market['offers'])) : '—' }}</dd></div>
                <div><dt>{{ $text['least'] }}</dt><dd id="sa-min">{{ $sample->isNotEmpty() ? $fmt($sample->first()['price']) : '—' }}</dd></div>
            </dl>
            <div class="sa-line"><small>{{ $text['updated'] }}</small><bdi id="sa-updated">—</bdi></div>
        </div>
    </div>
    <div id="sa-alert" class="sa-note" role="status" hidden></div>
    <div id="sa-stale" class="sa-note" role="status" @if($market['live']) hidden @endif>{{ $text['stale'] }}</div>
    <div class="sa-panel" id="sa-panel" hidden>
        <div class="sa-search">
            <input id="sa-search" type="search" placeholder="{{ $text['search'] }}" aria-label="{{ $text['search'] }}" maxlength="100">
            <select data-native-select id="sa-sort" aria-label="{{ $text['sort'] }}">
                @foreach(['price','soon','new','drop'] as $key)
                    <option value="{{ $key }}">{{ $text[$key] }}</option>
                @endforeach
            </select>
            <button type="button" id="sa-saved" aria-pressed="false">{{ $text['saved'] }} <bdi id="sa-stars"></bdi></button>
            <button type="button" id="sa-compare" disabled>{{ $text['compare'] }} <bdi id="sa-chosen">0/3</bdi></button>
        </div>
        <details class="sa-filters" id="sa-filters">
            <summary>{{ $text['filters'] }} <bdi id="sa-filter-count"></bdi></summary>
            <div class="sa-grid">
                @foreach(['country','dc','cores','ram','disk'] as $key)
                    <label><span>{{ $text[$key] }}</span><select data-native-select id="sa-{{ $key }}"><option value="">{{ $text['all'] }}</option></select></label>
                @endforeach
                <label><span>{{ $text['max'] }} ({{ $currencyLabel }})</span><input id="sa-max" type="text" inputmode="decimal" maxlength="16" dir="ltr" placeholder="—"></label>
                <label class="sa-ecc"><input id="sa-ecc" type="checkbox"> ECC</label>
                <button id="sa-reset" type="button">{{ $text['reset'] }}</button>
            </div>
        </details>
    </div>
    <div id="sa-caption" class="sa-line" hidden><strong id="sa-results" aria-live="polite"></strong><small>{{ $text['compare3'] }}</small></div>
    <p id="sa-none" class="sa-note" hidden></p>
    <div id="sa-list">
        @foreach($sample as $offer)
            <article class="sa-card">
                <h3 dir="auto">{{ $offer['cpu'] }}</h3>
                <bdi>{{ $offer['ram'] }} GB RAM · {{ $offer['disk'] }}</bdi>
                <span>{{ $text[$offer['country']] }} · <bdi>{{ $offer['dc'] }}</bdi></span>
                <span>{{ $text['monthly'] }} <strong>{{ $fmt($offer['price']) }}</strong></span>
                <small>{{ $text['setup'] }} <bdi>{{ $fmt($offer['setup']) }}</bdi></small>
            </article>
        @endforeach
    </div>
    <button id="sa-more" class="sa-more" type="button" hidden>{{ $text['more'] }}</button>
    <div class="sa-tray" id="sa-tray" hidden>
        <button id="sa-run" type="button" disabled>{{ $text['compare'] }} <bdi id="sa-basket">0/3</bdi></button>
        <button id="sa-uncheck" type="button" aria-label="{{ $text['close'] }} · {{ $text['compare'] }}">×</button>
    </div>
    <div class="sa-foot">
        <p>{{ $text['terms'] }}</p>
        <div class="sa-quick">
            <span class="sa-hint">{{ $text['regular'] }}</span>
            <a href="{{ $prefix }}/dedicated/germany">{{ $text['de'] }}</a>
            <a href="{{ $prefix }}/dedicated/finland">{{ $text['fi'] }}</a>
        </div>
    </div>
    <dialog id="sa-dialog" aria-labelledby="sa-modal-title">
        <div class="sa-line">
            <h2 id="sa-modal-title"></h2>
            <button type="button" id="sa-close" aria-label="{{ $text['close'] }}">×</button>
        </div>
        <div id="sa-modal-body"></div>
        <form class="sa-target" id="sa-target" hidden>
            <label><span>{{ $text['target'] }} ({{ $currencyLabel }})</span><input id="sa-value" dir="ltr" inputmode="decimal" required maxlength="16" autocomplete="off"></label>
            <button type="submit">{{ $text['save'] }}</button>
            <button type="button" id="sa-remove">{{ $text['remove'] }}</button>
            <small>{{ $text['hint'] }}</small>
        </form>
    </dialog>
</div>
</section>
<script>
(() => {
    'use strict';
    const t = @json($text);
    const lang = @json($lang);
    let market = @json($market);
    const byId = name => document.getElementById('sa-' + name);
    const params = new URLSearchParams(location.search);
    let pin = params.get('offer') || '';
    const pageSize = 24;
    let limit = pageSize, savedOnly = false, detailsId = '', loading = false;
    const comparison = new Set();
    const modal = byId('dialog');
    const storageKey = 'sn:auction:v1:' + market.currency;
    let favorites = new Set(), targets = new Map();
    try {
        const previous = JSON.parse(localStorage.getItem(storageKey) || '{}');
        favorites = new Set(previous.saved);
        targets = new Map(previous.targets);
    } catch {}
    function persist() {
        try {
            localStorage.setItem(storageKey, JSON.stringify({
                saved: [...favorites].slice(-250), targets: [...targets].slice(-250)
            }));
        } catch {}
    }
    const moneyFormat = new Intl.NumberFormat(lang, {
        maximumFractionDigits: market.currency === 'EUR' ? 2 : 0,
        minimumFractionDigits: market.currency === 'EUR' ? 2 : 0
    });
    const money = n => market.currency === 'EUR' ? '€' + moneyFormat.format(n) : moneyFormat.format(n) + ' تومان';
    const dateTime = new Intl.DateTimeFormat(lang, {month:'short', day:'numeric', hour:'2-digit', minute:'2-digit'});
    const when = seconds => seconds > 0 ? dateTime.format(new Date(seconds * 1000)) : '—';
    const normalize = s => s.replace(/[۰-۹٠-٩]/g, c => String(c.charCodeAt(0) & 15));
    function amount(s) {
        let n = normalize(s).replace(/[٬\s]/g, '');
        if (/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/.test(n)) n = n.replace(/,/g,'');
        if (/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/.test(n)) n = n.replace(/\./g,'');
        n = n.replace(/[٫,]/, '.');
        return /^\d{1,13}(\.\d{1,2})?$/.test(n) ? Number(n) : 0;
    }
    let arrival = Date.now();
    const now = () => Number(market.now) + Math.max(0, Math.floor((Date.now() - arrival) / 1000));
    const valid = () => market.live === true && market.updated > 0 && market.updated <= now()+2 && now() - market.updated < 90;
    const key = row => String(row.id);
    const hit = row => targets.has(key(row)) && Number(row.price) <= targets.get(key(row));
    let current = new Map();
    let lastValid = valid();
    const sorters = {
        price: (a,b) => a.price - b.price,
        soon: (a,b) => (a.next > now() ? a.next : Infinity) - (b.next > now() ? b.next : Infinity),
        new: (a,b) => b.since - a.since,
        drop: (a,b) => b.reduction - a.reduction
    };
    function node(tag, cls, value) {
        const el = document.createElement(tag);
        if (cls) el.className = cls;
        if (value !== undefined) el.textContent = value;
        return el;
    }
    function action(label, name, pressed) {
        const button = node('button', '', label);
        button.type = 'button';
        button.dataset.action = name;
        if (pressed !== undefined) button.setAttribute('aria-pressed', String(pressed));
        return button;
    }
    function orderUrl(row) {
        if (!row.url || !valid()) return '';
        try {
            const url = new URL(row.url, location.origin);
            const sameSite = url.origin === location.origin || url.origin === 'https://console.servernet.cloud';
            if (sameSite && !url.username && !url.password &&
                /^\/(?:(?:en|tr|fr|ar|ru|az|fa)\/)?account\/robot-order\/[^/]+$/.test(url.pathname)) {
                return url.href;
            }
        } catch {}
        return '';
    }
    const spec = row => row.ram + ' GB RAM' + (row.ecc ? ' · ECC' : '');
    const zone = row => t[row.country] + ' · ' + row.dc;
    const fee = row => Number(row.setup) === 0 ? t.free : money(row.setup);
    function card(row) {
        const id = key(row), marked = favorites.has(id), checked = comparison.has(id);
        const box = node('article','sa-card' + (pin === id ? ' sa-focus' : ''));
        box.dataset.offer = id;
        const head = node('header'), identity = node('div');
        const name = node('h3');
        name.append(node('bdi','',row.cpu));
        identity.append(name,node('small','',t.cores + ' · ' + row.cores + '  /  ' + zone(row)));
        const tools = node('div','sa-quick');
        const compareButton = action(t.compare, 'compare', checked);
        compareButton.disabled = !checked && comparison.size >= 3;
        const star = action(marked ? '★' : '☆','star',marked);
        star.setAttribute('aria-label', t.save + ' · ' + row.cpu);
        tools.append(star, compareButton);
        head.append(identity, tools);
        const hardware = node('div');
        hardware.append(node('strong','',spec(row)),node('bdi','',row.disk));
        const schedule = node('div');
        const timer = node('bdi','sa-timer','—');
        timer.dir = 'ltr';
        timer.dataset.until = String(row.next || 0);
        const inspect = action(t.details, 'history');
        inspect.className = 'sa-inspect';
        schedule.append(node('small','',t.next),timer,node('br'),inspect);
        const price = node('div');
        price.append(node('small','',t.monthly),node('strong','sa-price',money(row.price)),
            node('small','',t.setup + ' · ' + fee(row)));
        if (row.reduction > 0) price.append(node('bdi','sa-drop','↓ ' + money(row.reduction)));
        const order = node('div','sa-actions');
        const url = orderUrl(row);
        if (url) {
            const buy = node('a','sa-buy',t.buy);
            buy.href = url;
            order.append(buy);
        } else {
            order.append(node('div','sa-off',t.pending));
        }
        if (targets.has(id)) order.append(node('small',hit(row) ? 'sa-drop' : '',(hit(row) ? t.reached : t.target) + ' · ' + money(targets.get(id))));
        box.append(head,hardware,schedule,price,order);
        return box;
    }
    function tick() {
        if (lastValid !== valid()) { render(); return; }
        for (const el of byId('list').querySelectorAll('[data-until]')) {
            const left = Number(el.dataset.until) - now();
            const pad = n => String(n).padStart(2,'0');
            el.textContent = left > 0 ? [Math.floor(left/3600),Math.floor(left/60)%60,left%60].map(pad).join(':') : '—';
        }
    }
    function render() {
        lastValid = valid();
        const rows = lastValid ? [...current.values()] : [];
        const max = amount(byId('max').value), ecc = byId('ecc').checked;
        const q = normalize(byId('search').value.toLowerCase().trim()).split(/\s+/);
        const [country,dc,cores,ram,disk] = ['country','dc','cores','ram','disk'].map(k => byId(k).value);
        const visible = rows.filter(row => (!savedOnly || favorites.has(key(row))) &&
            (!country || row.country === country) && (!dc || row.dc === dc) &&
            (!cores || row.cores >= Number(cores)) && (!ram || row.ram >= Number(ram)) &&
            (!disk || row.type === disk) && (!ecc || row.ecc) && (!max || row.price <= max) &&
            q.every(term => row.search.includes(term)));
        const sort = sorters[byId('sort').value] || sorters.price;
        visible.sort((a,b) => Number(key(b) === pin) - Number(key(a) === pin) || sort(a,b) || a.price-b.price || key(a).localeCompare(key(b)));
        const n = [country,dc,cores,ram,disk,ecc,max].filter(Boolean).length;
        byId('filter-count').textContent = n ? '(' + n + ')' : '';
        byId('saved').setAttribute('aria-pressed',String(savedOnly));
        byId('stars').textContent = rows.filter(row=>favorites.has(key(row))).length.toLocaleString(lang);
        byId('chosen').textContent = comparison.size + '/3';
        byId('compare').disabled = comparison.size < 2 || !lastValid;
        byId('tray').hidden = !lastValid || !comparison.size;
        byId('basket').textContent = byId('chosen').textContent;
        byId('run').disabled = byId('compare').disabled;
        byId('live').hidden = !lastValid;
        byId('stale').hidden = lastValid;
        byId('total').textContent = lastValid ? rows.length.toLocaleString(lang) : '—';
        byId('min').textContent = rows.length ? money(rows.reduce((lowest,row)=>Math.min(lowest,row.price), Infinity)) : '—';
        byId('updated').textContent = when(market.updated);
        byId('results').textContent = t.offers + ' · ' + visible.length.toLocaleString(lang);
        byId('caption').hidden = !lastValid;
        byId('none').hidden = visible.length > 0 || !lastValid;
        byId('none').textContent = rows.length ? t.none : t.empty;
        byId('more').hidden = visible.length <= limit;
        const alerts = rows.filter(hit).map(row => row.cpu + ' ' + money(row.price));
        const messages = [];
        if (pin && lastValid && !current.has(pin)) messages.push(t.sold);
        if (alerts.length) messages.push(t.reached + ' · ' + alerts.slice(0,3).join(' / ') +
            (alerts.length > 3 ? ' +' + (alerts.length - 3).toLocaleString(lang) : ''));
        byId('alert').hidden = !messages.length;
        const notice = messages.join(' — ');
        if (byId('alert').textContent !== notice) byId('alert').textContent = notice;
        const active = document.activeElement;
        const focused = active?.closest('#sa-list [data-offer]')?.dataset.offer;
        byId('list').replaceChildren(...visible.slice(0,limit).map(card));
        if (focused && active.dataset.action) {
            const item = [...byId('list').children].find(c=>c.dataset.offer===focused);
            item?.querySelector('[data-action="' + active.dataset.action + '"]')?.focus({preventScroll:true});
        }
        if (modal.open) drawModal();
        tick();
    }
    function drawModal() {
        const body = byId('modal-body');
        byId('target').hidden = true;
        body.replaceChildren();
        const unavailable = !lastValid ? t.stale : t.sold;
        const scroll = node('div','sa-scroll');
        if (detailsId) {
            const row = current.get(detailsId);
            byId('modal-title').textContent = t.details;
            if (!row || !lastValid) { body.textContent = unavailable; return; }
            byId('target').hidden = false;
            byId('remove').hidden = !targets.has(detailsId);
            const history = row.timeline.slice().reverse();
            const largest = Math.max(row.price,...history.map(p=>p[1]));
            for (const [at,value] of history) {
                const line = node('div','sa-line sa-history');
                const meter = node('meter');
                meter.max = largest;
                meter.value = value;
                meter.setAttribute('aria-label',money(value));
                line.append(node('small','',when(at)),meter,node('bdi','',money(value)));
                scroll.append(line);
            }
            body.append(node('h3','',row.cpu + ' · ' + zone(row)),node('p','sa-hint',t.history),scroll);
        } else {
            byId('modal-title').textContent = t.compare;
            if (!lastValid || comparison.size<2) { body.textContent = unavailable; return; }
            const table = node('table');
            for (const [label,get] of [['CPU',r=>r.cpu],[t.cores,r=>r.cores],[t.ram,spec],[t.disk,r=>r.disk],[t.dc,zone],
                [t.monthly,r=>money(r.price)],[t.setup,fee],[t.next,r=>when(r.next)]]) {
                const tr = node('tr');
                tr.append(node('th','',label));
                for (const id of comparison) tr.append(node('td','',get(current.get(id))));
                table.append(tr);
            }
            scroll.append(table);
            body.append(scroll);
        }
    }
    function open(id) {
        detailsId = id;
        byId('value').value = targets.get(id) || '';
        byId('value').setCustomValidity('');
        drawModal();
        modal.showModal();
    }
    byId('close').onclick = () => modal.close();
    byId('compare').onclick = () => open('');
    byId('run').onclick = () => open('');
    byId('uncheck').onclick = () => { comparison.clear(); render(); };
    byId('remove').onclick = () => { targets.delete(detailsId); modal.close(); persist(); render(); };
    byId('value').oninput = e => e.target.setCustomValidity('');
    byId('target').onsubmit = e => {
        e.preventDefault();
        const field = byId('value'), value = amount(field.value);
        if (!value) { field.setCustomValidity(t.target + ' > 0'); field.reportValidity(); return; }
        if (valid() && current.has(detailsId)) {
            targets.set(detailsId,value);
            favorites.add(detailsId);
            persist();
        }
        modal.close();
        render();
    };
    byId('list').onclick = e => {
        if (!valid()) { e.preventDefault(); render(); return; }
        const button = e.target.closest('button[data-action]');
        if (!button) return;
        const id = button.closest('[data-offer]').dataset.offer;
        if (button.dataset.action === 'history') { open(id); return; }
        const set = button.dataset.action === 'star' ? favorites : comparison;
        if (set.has(id)) set.delete(id);
        else if (set !== comparison || set.size < 3) set.add(id);
        persist();
        render();
    };
    byId('saved').onclick = () => { savedOnly = !savedOnly; limit = pageSize; render(); };
    byId('more').onclick = () => { limit += pageSize; render(); };
    byId('reset').onclick = () => {
        for (const k of ['country','dc','cores','ram','disk','search','max']) byId(k).value='';
        byId('ecc').checked = savedOnly = false;
        pin = '';
        limit = pageSize;
        render();
    };
    byId('panel').addEventListener('input', () => { pin=''; limit = pageSize; render(); });
    function options(field, values, label) {
        const select = byId(field);
        const old = select.value;
        const items = [...new Set(values.filter(Boolean))];
        if (old && !items.map(String).includes(old)) items.push(old);
        items.sort((a,b)=>String(a).localeCompare(String(b),lang,{numeric:true}));
        if (select.dataset.options === JSON.stringify(items)) return;
        select.dataset.options = JSON.stringify(items);
        select.replaceChildren(new Option(t.all,''), ...items.map(v=>new Option(label(v),v)));
        select.value = old;
    }
    function update(data, first=false) {
        market = data;
        arrival = Date.now();
        current = new Map();
        const start = new Date(now()*1000).setHours(0,0,0,0)/1000;
        for (const row of market.offers) {
            if (!row || !row.id || !(row.price>0) || !['de','fi'].includes(row.country)) continue;
            const timeline = Array.isArray(row.history) ? row.history.filter(p=>Array.isArray(p) && p[0]>0 && p[1]>0).sort((a,b)=>a[0]-b[0]) : [];
            if (!timeline.length || Number(timeline[timeline.length-1][1]) !== Number(row.price)) timeline.push([market.updated,row.price]);
            const before = timeline.filter(p=>p[0]<=start);
            const base = (before[before.length-1] || timeline[0])[1];
            const reduction = Math.max(0,base-row.price);
            const search = [row.cpu,row.disk,row.type,zone(row),spec(row)].join(' ').toLowerCase();
            current.set(key(row),{...row,timeline,reduction,search});
        }
        if (valid()) for (const id of comparison) if (!current.has(id)) comparison.delete(id);
        const rows = [...current.values()];
        options('country',['de','fi'],v=>t[v]);
        options('dc',rows.map(r=>r.dc),v=>v);
        options('ram',rows.map(r=>r.ram),v=>v+' GB+');
        options('cores',rows.map(r=>r.cores),v=>v+'+');
        options('disk',rows.map(r=>r.type),v=>v);
        if (first) {
            const sort = params.get('sort'), country = params.get('country');
            if (Object.prototype.hasOwnProperty.call(sorters,sort)) byId('sort').value=sort;
            if (['de','fi'].includes(country)) { byId('country').value=country; byId('filters').open=true; }
        }
        byId('panel').hidden = false;
        render();
    }
    async function refresh() {
        if (loading || document.hidden) return;
        loading = true;
        const abort = new AbortController();
        const timeout = setTimeout(()=>abort.abort(),12500);
        try {
            const res = await fetch(location.pathname+'?feed=1',{
                cache:'no-store', credentials:'same-origin', headers:{Accept:'application/json'}, signal:abort.signal
            });
            if (!res.ok) throw new Error();
            const data = await res.json();
            if (data.currency !== market.currency || !Array.isArray(data.offers) || !(data.now>0)) throw new Error();
            update(data);
        } catch {
            market.live = false;
            render();
        } finally {
            clearTimeout(timeout);
            loading = false;
        }
    }
    update(market,true);
    setInterval(tick,1000);
    setInterval(refresh,30000);
    document.addEventListener('visibilitychange',()=>{ if(!document.hidden){ tick(); refresh(); } });
    window.addEventListener('pageshow',e=>{ if(e.persisted){ tick(); refresh(); } });
})();
</script>
@endsection
