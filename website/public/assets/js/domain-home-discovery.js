/* View-scoped homepage domain discovery; legacy supplier/payment contracts stay unchanged. */
(function () {
  'use strict';
  const form = document.getElementById('discovery-domain-form');
  const input = document.getElementById('discovery-domain-input');
  const result = document.getElementById('discovery-domain-result');
  if (!form || !input || !result || form.dataset.discoveryReady) return;
  form.dataset.discoveryReady = '1';
  const t = input.dataset;
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  const digits = value => document.documentElement.lang === 'fa'
    ? String(value).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]) : String(value);
  const esc = value => {
    const el = document.createElement('span'); el.textContent = value == null ? '' : String(value);
    return el.innerHTML.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  };
  const safeHref = value => {
    if (typeof value !== 'string' || !value.trim()) return null;
    try { const url = new URL(value, location.href); return ['https:', 'http:'].includes(url.protocol) ? url.href : null; }
    catch (_) { return null; }
  };
  let requestId = 0, activeRequest, promotionTimer, timeoutTimer;
  const chips = document.getElementById('discovery-tld-strip');
  const submit = form.querySelector('button[type="submit"]');
  function ideasLink(submitted) {
    // Capture the exact submitted input. A legacy more_url may normalize/drop its suffix.
    const url = new URL(form.dataset.suggestionsUrl || form.action, location.href);
    url.searchParams.set('q', submitted);
    return '<a class="ddh-ideas" href="' + esc(url.href) + '">' + esc(t.i18nIdeas || t.i18nSuggest) + '<span aria-hidden="true">↗</span></a>';
  }
  function expired(r) {
    const end = Date.parse(r.promotion_ends_at || '');
    return r.is_promotion === true && (!Number.isFinite(end) || end <= Date.now());
  }
  function promotion(r) {
    if (r.is_promotion !== true || expired(r) || typeof r.regular_price !== 'string' || !r.regular_price.trim()) return '';
    const percent = Number(r.discount_percent);
    const badge = Number.isInteger(percent) && percent > 0 && percent < 100
      ? '<span class="ddh-discount">' + esc((t.i18nDiscount || ':percent%').replace(':percent', digits(percent))) + '</span>' : '';
    return '<span class="ddh-reference"><del aria-label="' + esc(t.i18nRegular) + '">' + esc(digits(r.regular_price)) + '</del>' + badge + '</span>';
  }
  const symbols = {
    free: 'M5 12l4 4L19 6',
    taken: 'M5 8v11h14V8H5z M8 8V6a4 4 0 0 1 8 0v2 M12 12v3',
    pending: 'M12 7v5l3 2 M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0',
    info: 'M12 11v5m0-9v.4 M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0'
  };
  function icon(type) {
    return '<span class="ddh-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="' + symbols[type] + '"/></svg></span>';
  }
  function headline(domain, type, status, note) {
    return '<div class="ddh-identity">' + icon(type) + '<div><bdi dir="ltr" class="dr-domain">' + esc(domain)
      + '</bdi><div class="dr-msg"><strong>' + esc(status) + '</strong>'
      + (note ? '<span>' + esc(note) + '</span>' : '') + '</div></div></div>';
  }
  function controls(submitted, retry) {
    return '<div class="ddh-actions">' + (retry ? '<button type="button" class="ddh-retry">' + esc(t.i18nRetry) + '</button>' : '')
      + ideasLink(submitted) + '</div>';
  }
  // Alternate names are shortcuts to a new check, never unverified offers.
  function quickChecks(domain) {
    const label = String(domain).split('.')[0];
    if (!label || !chips) return '';
    const options = Array.from(chips.querySelectorAll('[data-tld]'), node => node.dataset.tld)
      .filter(suffix => /^\.[a-z0-9-]+$/i.test(suffix) && label + suffix !== domain).slice(0, 3);
    return options.map(suffix => {
      const fqdn = label + suffix;
      return '<button type="button" class="ddh-quick" data-check="' + esc(fqdn) + '">'
        + esc(t.i18nCheckName).replace(':name', '<bdi dir="ltr">' + esc(suffix) + '</bdi>') + '</button>';
    }).join('');
  }
  function render(data, submitted, id) {
    const r = data.result || {};
    const domain = r.domain || submitted;
    clearTimeout(promotionTimer);
    const isExpired = expired(r);
    let state = r.state || (r.available === true ? 'free' : (r.available === false && data.lookup_ok === true ? 'taken' : 'unchecked'));
    const cart = safeHref(r.cart_url);
    if (isExpired || r.registration_paused === true || ((state === 'free' || state === 'premium')
        && (!r.price || !cart || r.orderable === false || r.available === false))) state = 'no_price';
    const paused = state === 'no_price' && !isExpired && r.registration_paused === true && r.available === true;
    const sale = state === 'free' || state === 'premium';
    const taken = state === 'taken';
    const alts = !sale && !paused && Array.isArray(data.suggestions)
      ? data.suggestions.filter(s => s && s.available !== false && s.orderable !== false && s.domain && s.price && safeHref(s.cart_url) && !expired(s)).slice(0, 3) : [];
    const ends = [r, ...alts].filter(s => s.is_promotion === true && !expired(s)).map(s => Date.parse(s.promotion_ends_at));
    if (ends.length) {
      promotionTimer = setTimeout(() => { if (id === requestId) render(data, submitted, id); }, Math.min(Math.min(...ends) - Date.now() + 25, 2147483647));
    }
    result.dataset.state = paused ? 'paused' : state;
    result.className = 'domain-result ' + (sale ? 'ok' : taken ? 'no' : 'warn');
    if (sale) {
      const price = '<div class="dr-price">' + promotion(r) + '<span>' + esc(digits(r.price)) + '</span><small>'
        + esc(r.period_label || t.i18nYear) + '</small></div>';
      result.innerHTML = '<div class="dr-row">' + headline(domain, 'free', t.i18nFree, state === 'premium' ? t.i18nPremium : '')
        + price + '<a class="btn btn-primary ddh-cart" href="' + esc(cart) + '">' + esc(t.i18nCart)
        + '</a></div>' + controls(submitted, false);
      return;
    }
    const suggestions = alts.map(s => '<a class="dr-alt" href="' + esc(safeHref(s.cart_url)) + '"><b dir="ltr">' + esc(s.domain)
      + '</b><i>' + promotion(s) + esc(digits(s.price)) + (s.period_label ? ' <small>' + esc(s.period_label) + '</small>' : '') + '</i></a>').join('');
    const availableLabel = r.is_premium === true && t.i18nPremium
      ? t.i18nAvailable + ' · ' + t.i18nPremium : t.i18nAvailable;
    const message = isExpired ? t.i18nPromotionExpired : paused ? availableLabel : taken ? t.i18nTaken
      : state === 'unsupported' ? t.i18nUnsupported
      : state === 'no_price' || state === 'noPrice' ? t.i18nNoprice : t.i18nUnchecked;
    const shortcuts = paused || (taken && !suggestions) ? quickChecks(domain) : '';
    result.innerHTML = '<div class="dr-row">' + headline(domain, paused ? 'pending' : taken ? 'taken' : 'info', message, paused ? t.i18nPaused : '')
      + (shortcuts ? '<div class="ddh-checks">' + shortcuts + '</div>' : '') + controls(submitted, !paused && !taken && state !== 'unsupported') + '</div>'
      + (suggestions ? '<div class="dr-suggest"><p>' + esc(t.i18nSuggest) + '</p><div class="dr-alts">' + suggestions + '</div></div>' : '');
  }

  function busy(value) {
    result.setAttribute('aria-busy', String(value));
    if (submit) submit.disabled = value;
  }
  function resetResult() {
    ++requestId;
    activeRequest?.abort();
    clearTimeout(timeoutTimer);
    clearTimeout(promotionTimer);
    busy(false);
    result.hidden = true;
    result.replaceChildren();
    const current = input.value.trim().toLowerCase();
    chips?.querySelectorAll('[data-tld]').forEach(chip => {
      chip.classList.toggle('ddh-selected', current.endsWith(chip.dataset.tld));
    });
  }
  input.addEventListener('input', resetResult);
  result.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button || !result.contains(button)) return;
    if (button.dataset.check) {
      input.value = button.dataset.check;
      resetResult();
    } else if (!button.classList.contains('ddh-retry')) return;
    form.requestSubmit();
  });
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const submitted = input.value.trim();
    if (!submitted) { input.focus(); return; }
    resetResult();
    const id = requestId;
    const controller = activeRequest = new AbortController();
    result.hidden = false;
    busy(true);
    result.dataset.state = 'checking';
    result.className = 'domain-result';
    result.innerHTML = '<div class="dr-row"><span class="dr-spin" aria-hidden="true"></span><span class="dr-msg">' + esc(t.i18nChecking) + '</span></div>';
    let invalid = false;
    try {
      const request = fetch(form.dataset.endpoint, {method:'POST',signal:controller.signal,headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({domain:submitted,exact_only:true})});
      timeoutTimer = setTimeout(() => controller.abort(), 30000);
      try { window.ServerNetAnalytics?.domainSearch?.(submitted); } catch (_) { /* Optional analytics */ }
      const response = await request;
      invalid = response.status === 422;
      if (!response.ok) throw new Error('domain_lookup_unavailable');
      const data = await response.json();
      if (id === requestId) render(data, submitted, id);
    } catch (error) {
      if (id !== requestId) return;
      result.dataset.state = 'error';
      result.className = 'domain-result warn';
      result.innerHTML = '<div class="dr-row">' + headline(submitted, 'info', invalid ? t.i18nInvalid : t.i18nError)
        + (invalid ? '' : controls(submitted, true)) + '</div>';
    } finally {
      if (id === requestId) { clearTimeout(timeoutTimer); busy(false); }
    }
  });
  chips?.addEventListener('click', event => {
    const chip = event.target.closest('[data-tld]');
    if (!chip || !chips.contains(chip)) return;
    const tld = String(chip.dataset.tld || '').replace(/^\./, '');
    if (!/^[a-z0-9-]+(?:\.[a-z0-9-]+)*$/i.test(tld)) return;
    const label = input.value.trim().replace(/^https?:\/\//i, '').replace(/^www\./i, '').split(/[./?#]/)[0];
    if (!label) { input.focus(); return; }
    input.value = label + '.' + tld;
    resetResult();
    input.focus();
  });
  // Preserve the Atlas mobile behavior without changing its shared script or IDs.
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(entries => { document.body.dataset.domainDiscoveryVisible = entries.some(entry => entry.isIntersecting) ? 'true' : 'false'; }, {rootMargin:'0px 0px 70px 0px'}).observe(form);
  }
})();
