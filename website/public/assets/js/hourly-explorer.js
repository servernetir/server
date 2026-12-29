/* Progressive enhancement; public content and order links work without JS. */
(function (root, factory) {
  'use strict';
  var api = factory();
  if (typeof module === 'object' && module.exports) module.exports = api;
  else api.init(root.document, root);
})(typeof window === 'undefined' ? {} : window, function () {
  'use strict';
  function numberLocale(lang) {
    switch (lang) {
      case 'fa': return 'fa-IR';
      case 'tr': return 'tr-TR';
      case 'ru': return 'ru-RU';
      case 'az': return 'az-AZ';
      case 'fr': return 'fr-FR';
      case 'ar': return 'ar-EG';
      default: return 'en-GB';
    }
  }
  function hours(value) {
    if (typeof value !== 'number' && typeof value !== 'string') return null;
    if (String(value).trim() === '') return null;
    var n = Number(value);
    return Number.isInteger(n) && n >= 1 && n <= 720 ? n : null;
  }
  function quote(plan, duration, minHours) {
    var h = hours(duration), rate = Number(plan.hourly), monthly = Number(plan.monthly);
    if (!Number.isSafeInteger(rate) || rate <= 0 || !Number.isSafeInteger(minHours) || minHours < 1) return null;
    return {total: h === null ? null : rate * h, credit: rate * minHours, monthly: monthly > 0 ? monthly : null, breakEven: monthly > 0 ? monthly / rate : null};
  }
  function matches(plan, country, ram) { return (!country || plan.country === country) && plan.ram >= Number(ram || 0); }
  function recommend(plans, ram, cpu) {
    return plans.filter(function (p) { return p.ram >= ram && p.cpu >= cpu && p.hourly > 0; }).sort(function (a, b) { return a.hourly - b.hourly || a.id - b.id; })[0] || null;
  }
  function search(items, query, text) {
    var q = normalize(query || '');
    return items.filter(function (item) { return !q || normalize(text(item)).indexOf(q) !== -1; });
  }
  function normalize(value) { return String(value).normalize('NFKC').replace(/[۰-۹٠-٩]/g, function (n) { return String(n.charCodeAt(0) & 15); }).replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[\u200c\u200d]/g, '').trim().toLowerCase(); }
  /* Searchable plan picker: the native select stays the value source (forms,
     no-JS, scenario buttons); this list only presents it with flags and prices. */
  function planCombo(d, selector, plans, priceOf) {
    var wrap = selector.closest('[data-hv-combo]');
    if (!wrap) return null;
    var button = wrap.querySelector('[data-hv-combo-button]'), pop = wrap.querySelector('[data-hv-combo-pop]');
    var input = wrap.querySelector('[data-hv-combo-search]'), list = wrap.querySelector('[data-hv-combo-list]'), empty = wrap.querySelector('[data-hv-combo-empty]');
    var flag = button.querySelector('[data-hv-combo-flag]'), label = button.querySelector('[data-hv-combo-text]');
    var items = [], heads = {}, active = -1;
    function make(tag, cls, value) { var e = d.createElement(tag); if (cls) e.className = cls; if (value !== undefined) e.textContent = value; return e; }
    plans.forEach(function (p, i) {
      if (!heads[p.country]) {
        var head = make('li'); head.setAttribute('role', 'presentation');
        if (p.flag) { var hi = make('img'); hi.src = p.flag; hi.alt = ''; hi.loading = 'lazy'; head.append(hi); }
        head.append(make('span', '', p.countryLabel || p.country)); list.append(head); heads[p.country] = head;
      }
      var li = make('li'); li.id = 'hv-plan-opt-' + p.id; li.setAttribute('role', 'option'); li.dataset.id = String(p.id);
      li.append(make('span', '', p.city + ' · ' + p.name + ' · ' + p.cpu + ' vCPU / ' + (p.memory || (p.ram / 1024) + ' GB')), make('b', '', priceOf(p)));
      li.addEventListener('mousedown', function (e) { e.preventDefault(); });
      li.addEventListener('click', function () { choose(p.id); });
      list.append(li);
      items.push({plan: p, el: li});
    });
    function visible() { return items.filter(function (it) { return !it.el.hidden; }); }
    function highlight(index) {
      var shown = visible(); if (!shown.length) return;
      active = Math.max(0, Math.min(index, shown.length - 1));
      items.forEach(function (it) { it.el.classList.remove('is-active'); });
      shown[active].el.classList.add('is-active'); input.setAttribute('aria-activedescendant', shown[active].el.id);
      if (shown[active].el.scrollIntoView) shown[active].el.scrollIntoView({block: 'nearest'});
    }
    function filter() {
      var match = search(items, input.value, function (it) { return [it.plan.countryLabel, it.plan.country, it.plan.city, it.plan.name, it.plan.cpu + ' vcpu', (it.plan.ram / 1024) + ' gb'].join(' '); });
      var keep = new Set(match);
      items.forEach(function (it) { it.el.hidden = !keep.has(it); });
      Object.keys(heads).forEach(function (iso) { heads[iso].hidden = !match.some(function (it) { return it.plan.country === iso; }); });
      empty.hidden = match.length > 0; active = -1; if (match.length) highlight(0);
    }
    function open() {
      pop.hidden = false; button.setAttribute('aria-expanded', 'true'); input.value = ''; filter();
      var current = visible().findIndex(function (it) { return String(it.plan.id) === selector.value; });
      highlight(current < 0 ? 0 : current); input.focus();
    }
    function close(focus) { if (pop.hidden) return; pop.hidden = true; button.setAttribute('aria-expanded', 'false'); if (focus) button.focus(); }
    function choose(id) {
      selector.value = String(id); selector.dispatchEvent(new Event('change', {bubbles: true})); sync(); close(true);
    }
    function sync() {
      var p = plans.find(function (x) { return String(x.id) === selector.value; }); if (!p) return;
      label.textContent = (p.countryLabel || p.country) + ' · ' + p.city + ' · ' + p.name + ' — ' + priceOf(p);
      if (p.flag) { flag.src = p.flag; flag.hidden = false; } else flag.hidden = true;
      items.forEach(function (it) { it.el.setAttribute('aria-selected', String(String(it.plan.id) === selector.value)); });
    }
    button.addEventListener('click', function () { if (pop.hidden) open(); else close(true); });
    input.addEventListener('input', filter);
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); highlight(active + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); highlight(active - 1); }
      else if (e.key === 'Enter') { e.preventDefault(); var shown = visible(); if (shown[active]) choose(shown[active].plan.id); }
      else if (e.key === 'Escape') { e.preventDefault(); close(true); }
    });
    d.addEventListener('pointerdown', function (e) { if (!wrap.contains(e.target)) close(false); });
    wrap.addEventListener('focusout', function (e) { if (e.relatedTarget && !wrap.contains(e.relatedTarget)) close(false); });
    input.setAttribute('role', 'combobox'); input.setAttribute('aria-controls', list.id || (list.id = 'hv-plan-options')); input.setAttribute('aria-autocomplete', 'list');
    wrap.classList.add('is-enhanced'); selector.tabIndex = -1; selector.setAttribute('aria-hidden', 'true'); button.hidden = false;
    sync();
    return {sync: sync};
  }
  /* Hourly store: country list (real links to country pages), shared globe and a
     live slip. All data ships in #hourly-store-config, so every choice renders
     at once with no request and no reload. Without JS the list links and the
     slip's order buttons for the cheapest plan still work. */
  function hourlyStore(d, w, track, onSelection) {
    var group = d.querySelector('[data-hv-store]'), node = d.getElementById('hourly-store-config');
    if (!group || !node) return;
    var cfg;
    try { cfg = JSON.parse(node.textContent); } catch (_) { return; }
    var list = cfg.countries || [], byIso = {}, text = cfg.text || {};
    list.forEach(function (c) { byIso[c.iso] = c; });
    if (!list.length) return;
    var locale = numberLocale(cfg.locale);
    var whole = new Intl.NumberFormat(locale, {minimumFractionDigits: cfg.minor === 1 ? 0 : 2, maximumFractionDigits: cfg.minor === 1 ? 0 : 2});
    var count = new Intl.NumberFormat(locale);
    function money(n) { return cfg.minor === 1 ? whole.format(n) + ' تومان' : '€' + whole.format(n / cfg.minor); }
    var still = w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // عددِ قیمت نرم از مقدارِ قبلی به مقدارِ تازه می‌رسد (۳۵۰ میلی‌ثانیه)
    function tween(node, to) {
      var from = Number(node.dataset.hvValue || to);
      node.dataset.hvValue = String(to);
      if (still || from === to || !w.requestAnimationFrame) { node.textContent = money(to); return; }
      var start = null, token = {};
      node.hvTween = token;
      w.requestAnimationFrame(function step(now) {
        if (node.hvTween !== token) return;
        if (start === null) start = now;
        var k = Math.min(1, (now - start) / 350), e = 1 - Math.pow(1 - k, 3);
        node.textContent = money(Math.round(from + (to - from) * e));
        if (k < 1) w.requestAnimationFrame(step);
      });
    }
    function q(sel) { return group.querySelector(sel); }
    function all(sel) { return Array.prototype.slice.call(d.querySelectorAll(sel)); }
    function el(tag, value) { var e = d.createElement(tag); if (value !== undefined) e.textContent = value; return e; }
    var state = {iso: group.dataset.snSelected || list[0].iso, city: 0, size: 0};
    function plan() { var c = byIso[state.iso]; return c && c.cities[state.city] && c.cities[state.city].plans[state.size]; }
    function chip(attr, index, pressed, content) {
      var b = el('button'); b.type = 'button'; b.setAttribute(attr, String(index)); b.setAttribute('aria-pressed', String(pressed));
      content.forEach(function (x) { b.append(x); }); return b;
    }
    var slip = q('[data-hv-slip]'), lastIso = null;
    var positions = new Map();
    list.forEach(c => c.cities.forEach((city, i) => city.plans.forEach((p, j) => {
      if (p.buy) positions.set(p.buy, {iso:c.iso, city:i, size:j});
    })));
    function render() {
      var c = byIso[state.iso]; if (!c) return;
      if (slip && lastIso && lastIso !== c.iso && !still) {
        slip.classList.add('is-swapping');
        w.setTimeout(function () { slip.classList.remove('is-swapping'); }, 180);
      }
      lastIso = c.iso;
      var city = c.cities[state.city], p = plan(); if (!city || !p) return;
      all('[data-hv-nat]').forEach(function (a) { a.setAttribute('aria-pressed', String(a.dataset.hvNat === c.iso)); });
      var flag = q('[data-hv-s-flag]'); if (flag && c.flag) flag.src = c.flag;
      q('[data-hv-s-country]').textContent = c.label;
      q('[data-hv-s-city]').textContent = city.label;
      var cities = q('[data-hv-cities]');
      cities.replaceChildren.apply(cities, c.cities.map(function (x, i) { return chip('data-hv-city', i, i === state.city, [x.label]); }));
      q('[data-hv-cities-wrap]').hidden = c.cities.length < 2;
      var sizes = q('[data-hv-sizes]');
      sizes.replaceChildren.apply(sizes, city.plans.map(function (x, i) {
        var b = el('b', x.cpu + ' vCPU · ' + x.ram); b.dir = 'ltr';
        return chip('data-hv-size', i, i === state.size, [b, el('small', money(x.hourly))]);
      }));
      var spec = q('[data-hv-spec]'), n = el('span', p.name), k = el('span', p.disk); n.dir = 'ltr'; k.dir = 'ltr';
      spec.replaceChildren(n, ' · ', k, ' · ' + p.traffic);
      tween(q('[data-hv-s-price]'), p.hourly);
      all('[data-hv-m]').forEach(function (m) { tween(m, p.hourly * Number(m.dataset.hvM)); });
      tween(q('[data-hv-s-start]'), p.hourly * cfg.minHours);
      var monthly = q('[data-hv-s-monthly]'); monthly.textContent = p.monthly > 0 ? money(p.monthly) : '—';
      q('[data-hv-buy]').href = p.buy;
      onSelection(p.buy);
      q('[data-hv-buy-monthly]').href = p.buy_monthly;
      q('[data-sn-region-label]').textContent = c.label;
      q('[data-sn-region-description]').textContent = city.label;
      var link = q('[data-sn-region-link]'); link.href = c.url || '#rates'; link.textContent = String(text.country_link || '').replace(':country', c.label);
      var bar = d.querySelector('[data-hv-bar]');
      if (bar) {
        var bf = bar.querySelector('[data-hv-bar-flag]'); if (bf && c.flag) bf.src = c.flag;
        bar.querySelector('[data-hv-bar-name]').textContent = c.label + ' · ' + city.label;
        bar.querySelector('[data-hv-bar-price]').textContent = money(p.hourly);
        bar.querySelector('[data-hv-bar-buy]').href = p.buy;
      }
    }
    function select(iso, fromGlobe) {
      if (!byIso[iso]) return;
      if (iso !== state.iso) { state.iso = iso; state.city = 0; state.size = 0; }
      if (!fromGlobe) {
        group.dataset.snSelected = iso;
        group.dispatchEvent(new CustomEvent('sn-atlas-region', {detail: iso}));
      }
      render();
    }
    new MutationObserver(function () {
      var iso = group.dataset.snSelected;
      if (iso && iso !== state.iso) { select(iso, true); track('store_globe_country'); }
      else if (iso === state.iso) render();
    }).observe(group, {attributes: true, attributeFilter: ['data-sn-selected']});
    all('[data-hv-nat]').forEach(function (b) {
      b.addEventListener('click', function () {
        select(b.dataset.hvNat, false); track('store_country');
        // Selection should take a mobile user straight to the price and options.
        var globe = slip || q('.hv-store-globe');
        if (globe && w.matchMedia && w.matchMedia('(max-width: 760px)').matches) globe.scrollIntoView({behavior: still ? 'auto' : 'smooth', block: 'start'});
      });
    });
    q('[data-hv-cities]').addEventListener('click', function (e) {
      var b = e.target.closest('[data-hv-city]'); if (!b) return;
      state.city = Number(b.dataset.hvCity); state.size = 0; render(); track('store_city');
    });
    q('[data-hv-sizes]').addEventListener('click', function (e) {
      var b = e.target.closest('[data-hv-size]'); if (!b) return;
      state.size = Number(b.dataset.hvSize); render(); track('store_size');
    });
    var search = q('[data-hv-store-search]'), region = '';
    function filter() {
      var query = normalize(search ? search.value : ''), shown = 0;
      all('[data-hv-region-of]').forEach(function (li) {
        li.hidden = !!(region && li.dataset.hvRegionOf !== region) || (query && normalize(li.dataset.hvQ).indexOf(query) === -1);
        if (!li.hidden) shown++;
      });
      var empty = q('[data-hv-nats-empty]'); if (empty) empty.hidden = shown > 0;
    }
    if (search) {
      search.addEventListener('input', filter);
      search.addEventListener('keydown', function (e) {
        if (e.key !== 'Enter') return;
        var first = all('[data-hv-region-of]').filter(function (li) { return !li.hidden; })[0];
        if (first) { e.preventDefault(); select(first.querySelector('[data-hv-nat]').dataset.hvNat, false); }
      });
    }
    all('[data-hv-region]').forEach(function (b) {
      b.addEventListener('click', function () {
        region = b.dataset.hvRegion; all('[data-hv-region]').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); });
        filter();
      });
    });
    // نوارِ ثابتِ موبایل: پس از رسیدن به فروشگاه، وقتی دکمه‌های برگه دیده نمی‌شوند
    var bar = d.querySelector('[data-hv-bar]'), cta = q('[data-hv-buy]');
    if (bar && cta && 'IntersectionObserver' in w) {
      var ctaVisible = true, reached = false;
      var update = function () { bar.hidden = !(reached && !ctaVisible); };
      new IntersectionObserver(function (entries) { ctaVisible = entries[0].isIntersecting; update(); }).observe(cta);
      w.addEventListener('scroll', function () { var r = group.getBoundingClientRect(); reached = r.top < w.innerHeight * .6 && r.bottom > 0; update(); }, {passive: true});
    }
    render();
    // A calculator choice uses the store's existing public URL, never a reconstructed plan name.
    return function (url) {
      var pick = positions.get(url);
      if (!pick || plan()?.buy === url) return;
      state.iso = pick.iso; state.city = pick.city; state.size = pick.size;
      if (search) search.value = '';
      region = '';
      all('[data-hv-region]').forEach(b => b.setAttribute('aria-pressed', String(!b.dataset.hvRegion)));
      filter();
      select(pick.iso, false);
      var selected = q('[data-hv-nat][aria-pressed="true"]'), listBox = q('[data-hv-nats]');
      if (selected && listBox) listBox.scrollTop += selected.getBoundingClientRect().top - listBox.getBoundingClientRect().top;
    };
  }
  function init(d, w) {
    if (!d || d.documentElement.dataset.hourlyExplorerReady) return;
    var configNode = d.getElementById('hourly-explorer-config');
    if (!configNode) return;
    var cfg;
    try { cfg = JSON.parse(configNode.textContent); } catch (_) { return; }
    if (!Array.isArray(cfg.plans) || !cfg.text) return;
    var plans = cfg.plans, text = cfg.text, min = cfg.minHours, state = {hours:24, selected:[]};
    var byId = new Map(plans.map(function (p) { return [String(p.id), p]; }));
    var get = function (id) { return d.getElementById(id); };
    var selector = get('hourly-plan'), number = get('hourly-hours'), range = get('hourly-range'), country = get('hourly-country'), ram = get('hourly-ram');
    var formatNumber = new Intl.NumberFormat(numberLocale(cfg.locale), {maximumFractionDigits:1});
    var moneyFormat = new Intl.NumberFormat(numberLocale(cfg.locale), {minimumFractionDigits:cfg.minor === 1 ? 0 : 2, maximumFractionDigits:cfg.minor === 1 ? 0 : 2});
    function money(n) { return n === null ? '—' : cfg.minor === 1 ? moneyFormat.format(n) + ' تومان' : '€' + moneyFormat.format(n / cfg.minor); }
    function track(action) {
      if (w.ServerNetAnalytics && typeof w.ServerNetAnalytics.track === 'function') w.ServerNetAnalytics.track('hourly_vps_interaction', {interaction_type:action, content_language:cfg.locale, product_line:'hourly_vps'});
    }
    var labels = text.picker || {}, syncStore, selectionCount, selectionNotice;
    var byUrl = new Map(plans.map(p => [p.url, p]));
    function renderChoice(p, q) {
      var monthly = get('hourly-order-monthly'), panel = d.querySelector('[data-cost-chart]');
      var label = get('hv-estimate-label');
      if (label && labels.budget) label.textContent = q.total === null ? text.estimate : labels.budget.replace(':hours', formatNumber.format(state.hours));
      if (monthly) {
        monthly.hidden = !(q.total !== null && q.monthly && p.monthlyUrl);
        if (monthly.hidden) monthly.removeAttribute('href');
        else monthly.href = p.monthlyUrl;
      }
      if (!panel || !labels.same) return;
      panel.hidden = q.total === null || !q.monthly;
      if (panel.hidden) return;
      var max = Math.max(q.total, q.monthly);
      panel.querySelector('[data-cost-hours]').style.width = (100 * q.total / max) + '%';
      panel.querySelector('[data-cost-month]').style.width = (100 * q.monthly / max) + '%';
      var delta = q.monthly - q.total;
      panel.querySelector('[data-cost-delta]').textContent = (delta > 0 ? labels.hourly : delta < 0 ? labels.monthly : labels.same)
        .replace(':amount', '⁨' + money(Math.abs(delta)) + '⁩');
    }
    function clearScenario() {
      d.querySelectorAll('[data-hourly-scenario]').forEach(b => b.setAttribute('aria-pressed','false'));
      var note = get('hourly-suggestion');
      if (note) note.textContent = '';
    }
    function renderQuote() {
      if (!selector) return;
      var p = byId.get(selector.value), q = p && quote(p, state.hours, min);
      if (!q) return;
      get('hourly-total').textContent = money(q.total);
      get('hourly-credit').textContent = money(q.credit);
      get('hourly-monthly').textContent = money(q.monthly);
      get('hourly-monthly-row').hidden = q.monthly === null;
      get('hourly-break-row').hidden = q.breakEven === null;
      get('hourly-break-note').hidden = q.breakEven === null;
      get('hourly-break').textContent = q.breakEven === null ? '—' : formatNumber.format(q.breakEven) + ' ' + text.hours;
      renderChoice(p, q);
      if (combo) combo.sync();
      var order = get('hourly-order');
      if (state.hours === null) { order.removeAttribute('href'); order.setAttribute('aria-disabled','true'); }
      else { order.href = p.url; order.removeAttribute('aria-disabled'); }
      d.querySelectorAll('[data-hourly-preset]').forEach(function (b) { b.setAttribute('aria-pressed',String(Number(b.dataset.hourlyPreset) === state.hours)); });
      renderComparison();
    }
    var rangeWrap = range && range.closest('[data-hv-range]'), bubble = get('hourly-hours-out');
    function paintRange() {
      if (!range || state.hours === null) return;
      var lo = Number(range.min) || 1, hi = Number(range.max) || 720;
      var f = (state.hours - lo) / (hi - lo);
      if (rangeWrap) { rangeWrap.style.setProperty('--hv-p', (f * 100).toFixed(3) + '%'); rangeWrap.style.setProperty('--hv-f', f.toFixed(5)); }
      var label = formatNumber.format(state.hours) + ' ' + text.hours;
      if (bubble) { var b = bubble.querySelector('b'); if (b) b.textContent = formatNumber.format(state.hours); }
      range.setAttribute('aria-valuetext', label);
    }
    function setHours(value) {
      state.hours = hours(value);
      var invalid = state.hours === null;
      var error = get('hourly-hours-error');
      if (error) error.hidden = !invalid;
      if (number) number.setAttribute('aria-invalid', String(invalid));
      if (!invalid) { if (number) number.value = String(state.hours); if (range) range.value = String(state.hours); paintRange(); }
      renderQuote();
    }
    function filterPlans() {
      if (!country || !ram) return;
      var count = 0;
      d.querySelectorAll('[data-hourly-plan]').forEach(function (card) {
        var p = byId.get(card.dataset.hourlyPlan);
        card.hidden = !p || !matches(p, country.value, ram.value);
        if (!card.hidden) count++;
      });
      get('hourly-plan-status').textContent = count ? formatNumber.format(count) + ' ' + text.results : text.no_match;
    }
    function el(tag, value) { var e = d.createElement(tag); if (value !== undefined) e.textContent = value; return e; }
    // Keep quantities together in mixed-direction copy (e.g. dual-disk plans).
    function isolateSizes(node) {
      var value = node.textContent;
      if (!/[\u0620-\u064A\u066E-\u06D3]/.test(value)) return;
      var parts = value.split(/([0-9۰-۹٠-٩]+(?:[.,٫][0-9۰-۹٠-٩]+)?\s*(?:[KMGT]i?B)\b)/i);
      if (parts.length === 1) return;
      if (node.tagName === 'DD') node.dir = 'rtl';
      node.replaceChildren();
      parts.forEach(function (part, i) {
        if (i % 2 === 0) { node.append(part); return; }
        var amount = el('bdi', part); amount.dir = 'ltr'; node.append(amount);
      });
    }
    d.querySelectorAll('#plans .hv-card dd').forEach(isolateSizes);
    function renderComparison() {
      var target = get('hourly-compare-cards');
      if (!target) return;
      if (selectionCount) {
        selectionCount.hidden = !state.selected.length;
        selectionCount.textContent = formatNumber.format(state.selected.length) + ' / ' + formatNumber.format(3);
        selectionNotice.textContent = '';
      }
      target.replaceChildren();
      get('hourly-compare-status').textContent = state.selected.length ? formatNumber.format(state.selected.length) + ' ' + text.results : text.compare_empty;
      state.selected.forEach(function (id) {
        var p = byId.get(id), q = quote(p, state.hours, min), card = el('article');
        card.append(el('h3',p.name),el('p',p.city + ' · ' + p.cpu + ' vCPU · ' + (p.ram/1024) + ' GB RAM · ' + p.disk + ' ' + p.diskType));
        isolateSizes(card.querySelector('p'));
        var list = el('dl');
        [[text.price,money(p.hourly)],[text.estimate,money(q.total)],[text.monthly,money(q.monthly)]].forEach(function (row) { var line=el('div');line.append(el('dt',row[0]),el('dd',row[1]));list.append(line); });
        card.append(list);
        var link = el('a',text.choose); link.href=p.url;link.rel='nofollow';link.className='hv-buy';card.append(link);
        var remove = el('button',text.remove);remove.type='button';remove.setAttribute('aria-label',text.remove+' · '+p.name+' · '+p.city);remove.addEventListener('click',function () { state.selected=state.selected.filter(function (x) { return x!==id; }); var box=d.querySelector('[data-hourly-compare="'+id+'"]');if(box)box.checked=false;renderComparison();var next=d.querySelector('[data-hourly-compare="'+id+'"]');if(next&&!next.closest('[hidden]'))next.focus(); });card.append(remove);target.append(card);
      });
    }
    var combo = selector ? planCombo(d, selector, plans, function (p) { return money(p.hourly) + ' ' + text.per_hour; }) : null;
    if (selector) {
      selector.addEventListener('change', function () {
        clearScenario();
        var p = byId.get(selector.value);
        if (p && syncStore) syncStore(p.url);
        renderQuote(); track('plan_select');
      });
      if (number) number.addEventListener('input', function () {
        var raw = normalize(number.value);
        setHours(/^\d{1,3}$/.test(raw) ? raw : '');
      });
      if (number) number.addEventListener('change',function () {if(state.hours!==null)track('duration_change');});
      if (range) {
        range.addEventListener('input',function () {setHours(range.value);});
        range.addEventListener('change',function () {track('duration_change');});
        var drag = function (on) { if (rangeWrap) rangeWrap.classList.toggle('is-dragging', on); };
        range.addEventListener('pointerdown',function () {drag(true);});
        ['pointerup','pointercancel','blur'].forEach(function (ev) { range.addEventListener(ev,function () {drag(false);}); });
        w.addEventListener('pointerup',function () {drag(false);});
        range.addEventListener('keydown',function () {drag(true);});
        range.addEventListener('keyup',function () {drag(false);});
      }
      d.querySelectorAll('[data-hourly-preset]').forEach(function (b) { b.addEventListener('click',function () {setHours(b.dataset.hourlyPreset);track('duration_preset');}); });
      d.querySelectorAll('[data-hourly-scenario]').forEach(function (b) { b.addEventListener('click',function () {
        var p = recommend(plans, Number(b.dataset.ram), Number(b.dataset.cpu));
        d.querySelectorAll('[data-hourly-scenario]').forEach(function (s) {s.setAttribute('aria-pressed',String(s===b));});
        get('hourly-suggestion').textContent = p ? text.suggested + ' ' + p.city + ' · ' + p.name : text.no_match;
        if (p) {selector.value=String(p.id);if(syncStore) syncStore(p.url);renderQuote();}
        track('use_case');
      }); });
    }
    if (country && ram) {
      country.addEventListener('change',function () {filterPlans();track('country_filter');});
      ram.addEventListener('change',function () {filterPlans();track('resource_filter');});
      get('hourly-reset').addEventListener('click',function () {country.value='';ram.value='0';filterPlans();
        // Keep the site's enhanced select labels in sync with the native controls.
        [country, ram].forEach(function (field) { field.dispatchEvent(new Event('input',{bubbles:true})); });});
    }
    var search = get('hourly-country-search');
    if (search) search.addEventListener('input',function () {
      var query=normalize(search.value), count=0;
      d.querySelectorAll('[data-hourly-country]').forEach(function (row) {row.hidden=!normalize(row.dataset.hourlyCountry).includes(query);if(!row.hidden)count++;});
      get('hourly-country-status').textContent = count ? formatNumber.format(count) : text.no_country;
    });
    d.querySelectorAll('[data-hourly-compare]').forEach(function (box) { box.addEventListener('change',function () {
      var id=box.dataset.hourlyCompare;
      if (!byId.has(id)) {box.checked=false;return;}
      if (box.checked && state.selected.length>=3) {box.checked=false;get('hourly-compare-status').textContent=text.compare_limit;
        if (selectionNotice) selectionNotice.textContent=text.compare_limit;
        return;}
      state.selected=state.selected.filter(function (x) {return x!==id;});
      if (box.checked) state.selected.push(id);
      renderComparison();track('plan_compare');
    }); });
    syncStore = hourlyStore(d, w, track, function (url) {
      var p = byUrl.get(url);
      if (!selector || !p || selector.value === String(p.id)) return;
      clearScenario();
      selector.value = String(p.id);
      renderQuote();
    });
    var lane = d.querySelector('#plans .hv-cards'), tools = d.querySelector('#plans .hv-filter');
    if (lane && tools && labels.start) {
      lane.id = 'hourly-featured';
      lane.tabIndex = 0;
      lane.setAttribute('role', 'region');
      lane.setAttribute('aria-label', get('plans').querySelector('h2').textContent);
      var nav = el('div'); nav.className = 'hv-plan-nav';
      var prev = el('button', labels.start), next = el('button', labels.end);
      var compare = el('a', labels.compare); compare.href = '#hourly-comparison';
      var position = el('bdi'); position.dir = 'ltr'; position.className = 'hv-window';
      selectionCount = el('bdi'); selectionCount.dir = 'ltr'; selectionCount.hidden = true;
      selectionNotice = el('span'); selectionNotice.setAttribute('role','status');
      compare.append(selectionCount);
      [prev, next].forEach(function (b) {
        b.type = 'button';
        b.setAttribute('aria-controls',lane.id);
        b.setAttribute('aria-label',b.textContent);
      });
      nav.append(prev, position, next, selectionNotice, compare); tools.after(nav);
      // The same anchor and translated label are available below the store.
      var hero = d.querySelector('.hv-head .hero-ctas'), jump = d.querySelector('.hv-jump a[href="#plans"]');
      if (hero && jump && !hero.querySelector('a[href="#plans"]')) {
        var shortcut = jump.cloneNode(true);
        shortcut.className = 'btn btn-glass';
        hero.append(shortcut);
      }
      var rtl = w.getComputedStyle(lane).direction === 'rtl';
      var stride = 0, perView = 0, total = 0, end = 0;
      function refresh() {
        var offset = Math.abs(lane.scrollLeft);
        prev.disabled = offset < 2;
        next.disabled = offset >= end - 2;
        if (!stride || !end) return;
        var first = Math.max(0, Math.min(total - perView, Math.round(offset / stride)));
        var last = Math.min(total, first + perView);
        var label = formatNumber.format(first + 1) + (perView > 1 ? '–' + formatNumber.format(last) : '') +
          ' / ' + formatNumber.format(total);
        if (position.textContent !== label) position.textContent = label;
      }
      function measure() {
        var cards = lane.querySelectorAll('[data-hourly-plan]:not([hidden])');
        var gap = parseFloat(w.getComputedStyle(lane).columnGap) || 0;
        total = cards.length;
        stride = total ? cards[0].getBoundingClientRect().width + gap : 0;
        perView = stride ? Math.max(1, Math.floor((lane.clientWidth + gap + 1) / stride)) : 0;
        end = Math.max(0, lane.scrollWidth - lane.clientWidth);
        prev.hidden = next.hidden = position.hidden = end < 2 || !total;
        refresh();
      }
      function step(delta) {
        if (!stride) return;
        lane.scrollBy({left:stride * delta * (rtl ? -1 : 1), behavior:'auto'});
      }
      prev.addEventListener('click', () => step(-1));
      next.addEventListener('click', () => step(1));
      lane.addEventListener('scroll',refresh,{passive:true});
      w.addEventListener('resize',measure,{passive:true});
      if ('ResizeObserver' in w) new w.ResizeObserver(measure).observe(lane);
      var resetLane = function () { lane.scrollTo({left:0,behavior:'instant'}); measure(); };
      if (country) country.addEventListener('change',resetLane);
      if (ram) ram.addEventListener('change',resetLane);
      get('hourly-reset')?.addEventListener('click', resetLane);
      w.requestAnimationFrame(measure);
    }
    d.querySelectorAll('[data-hourly-enhance]').forEach(function (e) {e.hidden=false;});
    d.documentElement.dataset.hourlyExplorerReady='true';
    renderQuote();filterPlans();
  }
  return {numberLocale:numberLocale,hours:hours,quote:quote,matches:matches,recommend:recommend,normalize:normalize,search:search,init:init};
});
