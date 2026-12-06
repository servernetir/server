/* Progressive enhancement; public content and order links work without JS. */
(function (root, factory) {
  'use strict';
  var api = factory();
  if (typeof module === 'object' && module.exports) module.exports = api;
  else api.init(root.document, root);
})(typeof window === 'undefined' ? {} : window, function () {
  'use strict';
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
  function normalize(value) { return String(value).normalize('NFKC').replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[\u200c\u200d]/g, '').trim().toLowerCase(); }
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
      li.append(make('span', '', p.city + ' · ' + p.name + ' · ' + p.cpu + ' vCPU / ' + (p.ram / 1024) + ' GB'), make('b', '', priceOf(p)));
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
  /* Live country panel beside the globe. Globe markers set data-sn-selected on
     the group (atlas-home-globe.js); the picker does the same and asks the globe
     to turn. Everything is local data, so a choice never waits on the network. */
  function liveGlobe(d, track) {
    var group = d.querySelector('[data-hv-globe]');
    if (!group) return;
    var nodes;
    try { nodes = JSON.parse(group.dataset.snNodes || '{}'); } catch (_) { return; }
    var q = function (sel) { return group.querySelector(sel); };
    var buttons = Array.prototype.slice.call(group.querySelectorAll('[data-hv-iso]'));
    var shown = group.dataset.snSelected;
    function render(iso) {
      var n = nodes[iso]; if (!n) return;
      shown = iso;
      q('[data-sn-region-label]').textContent = n.label;
      q('[data-sn-region-description]').textContent = n.plans;
      q('[data-hv-price]').textContent = n.hourly;
      q('[data-hv-monthly]').textContent = n.monthly;
      q('[data-hv-link]').textContent = n.link;
      q('[data-sn-region-link]').href = n.url;
      q('[data-hv-buy]').href = n.buy;
      var monthly = q('[data-hv-buy-monthly]'); if (n.buy_monthly) { monthly.href = n.buy_monthly; monthly.hidden = false; } else monthly.hidden = true;
      var img = q('[data-hv-flag]'); if (img && n.flag) img.src = n.flag;
      buttons.forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.hvIso === iso)); });
    }
    new MutationObserver(function () {
      var iso = group.dataset.snSelected;
      if (iso && iso !== shown) { render(iso); track('globe_country'); }
    }).observe(group, {attributes: true, attributeFilter: ['data-sn-selected']});
    buttons.forEach(function (b) {
      b.addEventListener('click', function () {
        var iso = b.dataset.hvIso;
        group.dataset.snSelected = iso;
        group.dispatchEvent(new CustomEvent('sn-atlas-region', {detail: iso}));
      });
    });
    var input = q('[data-hv-picker-search]');
    if (input) input.addEventListener('input', function () {
      var match = new Set(search(buttons, input.value, function (b) { return b.dataset.hvQ; }));
      buttons.forEach(function (b) { b.hidden = !match.has(b); });
    });
    if (input) input.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      var first = buttons.find(function (b) { return !b.hidden; }); if (first) { e.preventDefault(); first.click(); }
    });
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
    var formatNumber = new Intl.NumberFormat(cfg.locale === 'fa' ? 'fa-IR' : cfg.locale === 'tr' ? 'tr-TR' : 'en-GB', {maximumFractionDigits:1});
    var moneyFormat = new Intl.NumberFormat(cfg.locale === 'fa' ? 'fa-IR' : cfg.locale === 'tr' ? 'tr-TR' : 'en-GB', {minimumFractionDigits:cfg.minor === 1 ? 0 : 2, maximumFractionDigits:cfg.minor === 1 ? 0 : 2});
    function money(n) { return n === null ? '—' : cfg.minor === 1 ? moneyFormat.format(n) + ' تومان' : '€' + moneyFormat.format(n / cfg.minor); }
    function track(action) {
      if (w.ServerNetAnalytics && typeof w.ServerNetAnalytics.track === 'function') w.ServerNetAnalytics.track('hourly_vps_interaction', {interaction_type:action, content_language:cfg.locale, product_line:'hourly_vps'});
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
      if (combo) combo.sync();
      var order = get('hourly-order');
      if (state.hours === null) { order.removeAttribute('href'); order.setAttribute('aria-disabled','true'); }
      else { order.href = p.url; order.removeAttribute('aria-disabled'); }
      d.querySelectorAll('[data-hourly-preset]').forEach(function (b) { b.setAttribute('aria-pressed',String(Number(b.dataset.hourlyPreset) === state.hours)); });
      renderComparison();
    }
    function setHours(value) {
      state.hours = hours(value);
      var invalid = state.hours === null;
      get('hourly-hours-error').hidden = !invalid;
      number.setAttribute('aria-invalid', String(invalid));
      if (!invalid) { number.value = String(state.hours); range.value = String(state.hours); }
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
    function renderComparison() {
      var target = get('hourly-compare-cards');
      if (!target) return;
      target.replaceChildren();
      get('hourly-compare-status').textContent = state.selected.length ? formatNumber.format(state.selected.length) + ' ' + text.results : text.compare_empty;
      state.selected.forEach(function (id) {
        var p = byId.get(id), q = quote(p, state.hours, min), card = el('article');
        card.append(el('h3',p.name),el('p',p.city + ' · ' + p.cpu + ' vCPU · ' + (p.ram/1024) + ' GB RAM · ' + p.disk + ' ' + p.diskType));
        var list = el('dl');
        [[text.price,money(p.hourly)],[text.estimate,money(q.total)],[text.monthly,money(q.monthly)]].forEach(function (row) { var line=el('div');line.append(el('dt',row[0]),el('dd',row[1]));list.append(line); });
        card.append(list);
        var link = el('a',text.choose); link.href=p.url;link.rel='nofollow';link.className='hv-buy';card.append(link);
        var remove = el('button',text.remove);remove.type='button';remove.setAttribute('aria-label',text.remove+' · '+p.name+' · '+p.city);remove.addEventListener('click',function () { state.selected=state.selected.filter(function (x) { return x!==id; }); var box=d.querySelector('[data-hourly-compare="'+id+'"]');if(box)box.checked=false;renderComparison();var next=d.querySelector('[data-hourly-compare="'+id+'"]');if(next&&!next.closest('[hidden]'))next.focus(); });card.append(remove);target.append(card);
      });
    }
    var combo = selector ? planCombo(d, selector, plans, function (p) { return money(p.hourly) + ' ' + text.per_hour; }) : null;
    if (selector) {
      selector.addEventListener('change',function () {renderQuote();track('plan_select');});
      number.addEventListener('input',function () {setHours(number.value);});
      range.addEventListener('input',function () {setHours(range.value);});
      number.addEventListener('change',function () {if(state.hours!==null)track('duration_change');});
      range.addEventListener('change',function () {track('duration_change');});
      d.querySelectorAll('[data-hourly-preset]').forEach(function (b) { b.addEventListener('click',function () {setHours(b.dataset.hourlyPreset);track('duration_preset');}); });
      d.querySelectorAll('[data-hourly-scenario]').forEach(function (b) { b.addEventListener('click',function () {
        var p = recommend(plans, Number(b.dataset.ram), Number(b.dataset.cpu));
        d.querySelectorAll('[data-hourly-scenario]').forEach(function (s) {s.setAttribute('aria-pressed',String(s===b));});
        get('hourly-suggestion').textContent = p ? text.suggested + ' ' + p.city + ' · ' + p.name : text.no_match;
        if (p) {selector.value=String(p.id);renderQuote();}
        track('use_case');
      }); });
    }
    if (country && ram) {
      country.addEventListener('change',function () {filterPlans();track('country_filter');});
      ram.addEventListener('change',function () {filterPlans();track('resource_filter');});
      get('hourly-reset').addEventListener('click',function () {country.value='';ram.value='0';filterPlans();});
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
      if (box.checked && state.selected.length>=3) {box.checked=false;get('hourly-compare-status').textContent=text.compare_limit;return;}
      state.selected=state.selected.filter(function (x) {return x!==id;});
      if (box.checked) state.selected.push(id);
      renderComparison();track('plan_compare');
    }); });
    liveGlobe(d, track);
    d.querySelectorAll('[data-hourly-enhance]').forEach(function (e) {e.hidden=false;});
    d.documentElement.dataset.hourlyExplorerReady='true';
    renderQuote();filterPlans();
  }
  return {hours:hours,quote:quote,matches:matches,recommend:recommend,normalize:normalize,search:search,init:init};
});
