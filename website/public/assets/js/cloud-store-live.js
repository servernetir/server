/*
 * سرورساز — عوض‌کردنِ کشور/شهر **بی‌بارگذاریِ دوبارهٔ صفحه**.
 *
 * تا پیش از این، هر کلیک روی کشور یا شهر یک ناوبریِ کامل بود: صفحه سفید
 * می‌شد، اسکرول به بالا می‌پرید و چند صدم ثانیه هیچ‌چیز جواب نمی‌داد
 * (گزارشِ کارفرما، آذر ۱۴۰۵). کاتالوگِ هر مکان سمتِ سرور ساخته می‌شود
 * (پلن‌ها، قیمت‌ها، ایمیج‌ها، دلیلِ غیرفعال‌بودن‌ها) و نباید در JS تکرار شود؛
 * پس همان HTMLِ سرور را با fetch می‌گیریم و فقط بخشِ سرورساز (#cvb-live) را
 * جابه‌جا می‌کنیم. یک منبعِ حقیقت می‌مانَد، فقط تجربه آنی می‌شود.
 *
 * قواعد:
 *  - آدرس همان آدرسِ واقعی است (history.pushState)؛ رفرش، اشتراکِ لینک و
 *    دکمهٔ «بازگشت» مرورگر دقیقاً همان صفحه را می‌دهند.
 *  - بی‌جاوااسکریپت یا هر خطا ⇒ همان ناوبریِ معمولی (fail-open به رفتارِ قدیم).
 *  - با hover/لمس پیش‌خوانی می‌شود، پس معمولاً پاسخ پیش از کلیک رسیده است.
 *  - اسکریپت‌های داخلیِ بخشِ جابه‌جاشده دوباره اجرا می‌شوند (همه شنونده‌هایشان
 *    روی عناصرِ همان بخش است)؛ اسکریپت‌های بیرونیِ از پیش بارشده دوباره
 *    بارگذاری نمی‌شوند.
 */
(function () {
  'use strict';

  var ROOT_ID = 'cvb-live';
  if (!document.getElementById(ROOT_ID) || !window.fetch || !window.DOMParser || !window.history || !history.pushState) {
    return;
  }

  var cache = {};          // url → {at, p: Promise<string>}
  var TTL = 30000;         // قیمت‌ها زنده‌اند؛ پیش‌خوانیِ کهنه‌تر از ۳۰ ثانیه دور ریخته می‌شود
  var seq = 0;             // فقط آخرین کلیک برنده است
  var basePath = location.pathname;

  function root() { return document.getElementById(ROOT_ID); }

  // فقط لینک‌هایی که همین صفحه را با query دیگری باز می‌کنند (کشور، شهر،
  // دیتاسنتر، «تغییر کشور»). n8n کنترلرِ دیگری دارد، پس کنار گذاشته می‌شود.
  function eligible(a) {
    if (!a || !a.href || a.target && a.target !== '_self' || a.hasAttribute('download')) { return null; }
    if (a.getAttribute('aria-disabled') === 'true' || a.hasAttribute('data-no-live')) { return null; }
    var r = root();
    if (!r || !r.contains(a) || r.hasAttribute('data-live-off')) { return null; }
    var u;
    try { u = new URL(a.href, location.href); } catch (e) { return null; }
    if (u.origin !== location.origin || u.pathname !== basePath) { return null; }
    if (!u.searchParams.has('location') && !u.searchParams.has('loc')) { return null; }
    if (u.searchParams.get('application') === 'n8n') { return null; }
    return u;
  }

  function load(url) {
    var hit = cache[url];
    if (hit && Date.now() - hit.at < TTL) { return hit.p; }
    var p = fetch(url, {
      credentials: 'same-origin',
      headers: { 'Accept': 'text/html', 'X-Cvb-Live': '1' }
    }).then(function (res) {
      // ریدایرکت (مثلاً نشستِ منقضی ⇒ صفحهٔ ورود) یعنی این‌جا جای جابه‌جایی نیست.
      if (!res.ok || res.redirected) { throw new Error('http ' + res.status); }
      return res.text();
    });
    cache[url] = { at: Date.now(), p: p };
    p.catch(function () { delete cache[url]; });
    return p;
  }

  // اسکریپتی که از innerHTML/importNode بیاید اجرا نمی‌شود؛ پس دوباره ساخته می‌شود.
  function runScripts(scope) {
    var loaded = {};
    document.querySelectorAll('script[src]').forEach(function (s) {
      if (!scope.contains(s)) { loaded[s.src] = true; }
    });
    scope.querySelectorAll('script').forEach(function (old) {
      if (old.src && loaded[old.src]) { return; }
      var s = document.createElement('script');
      for (var i = 0; i < old.attributes.length; i++) {
        s.setAttribute(old.attributes[i].name, old.attributes[i].value);
      }
      if (!old.src) { s.textContent = old.textContent; }
      old.parentNode.replaceChild(s, old);
    });
  }

  // هدرِ سایت ثابت است (CLAUDE.md §۳): اسکرولِ برنامه‌ای باید از --header-h کم کند.
  function headerH() {
    var v = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--header-h'), 10);
    return isNaN(v) ? 112 : v;
  }

  function inView(el) {
    var r = el.getBoundingClientRect();
    return r.top >= headerH() && r.top < window.innerHeight * 0.6;
  }

  function swap(html, url, push, focusCity) {
    var doc = new DOMParser().parseFromString(html, 'text/html');
    var fresh = doc.getElementById(ROOT_ID);
    var cur = root();
    if (!fresh || !cur) { throw new Error('no root'); }

    var apply = function () {
      var node = document.importNode(fresh, true);

      // کرهٔ زمین (cloud-store-globe.js) یک canvasِ زنده با شنونده‌های خودش است؛
      // همان گره را نگه می‌داریم تا چرخش و حالتش قطع نشود و دوباره بوت نشود.
      var oldGlobe = cur.querySelector('.cvx-globe-panel');
      var newGlobe = node.querySelector('.cvx-globe-panel');
      if (oldGlobe && newGlobe) { newGlobe.parentNode.replaceChild(oldGlobe, newGlobe); }

      // جست‌وجو و اسکرولِ فهرستِ کشورها همان‌جا که کاربر رها کرده بود می‌ماند.
      var oldSearch = cur.querySelector('#cvx-search');
      var newSearch = node.querySelector('#cvx-search');
      var query = oldSearch ? oldSearch.value : '';
      if (newSearch && query) { newSearch.value = query; }
      var oldList = cur.querySelector('#cvx-results');
      var listTop = oldList ? oldList.scrollTop : 0;

      cur.parentNode.replaceChild(node, cur);
      var newList = node.querySelector('#cvx-results');
      if (newList && listTop) { newList.scrollTop = listTop; }
      if (doc.title) { document.title = doc.title; }
      if (push) { history.pushState({ cvbLive: 1 }, '', url); }
      runScripts(node);

      // مرحلهٔ بازِ تازه را در دید نگه دار — بی‌پرشِ اسکرول به بالای صفحه.
      var open = node.querySelector('.cvb-step:not(.is-shut)');
      if (open && !inView(open)) {
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var y = open.getBoundingClientRect().top + window.pageYOffset - headerH() - 12;
        window.scrollTo({ top: Math.max(0, y), behavior: reduce ? 'auto' : 'smooth' });
      }
      if (focusCity) {
        var on = node.querySelector('.cvb-city[aria-current="true"], .cvb-nat[aria-current="true"]');
        var h = open && open.querySelector('.cvb-step-h');
        var target = (open && open.getAttribute('data-step') !== '2' && h) ? h : on;
        if (target && target.focus) { try { target.focus({ preventScroll: true }); } catch (e) {} }
      }
      document.dispatchEvent(new CustomEvent('cvb:live-swap', { detail: { url: url } }));
    };

    // عمداً بی‌View Transition: جابه‌جایی همگام است تا خطا به مسیرِ پشتیبان
    // (ناوبریِ معمولی) برسد و کلِ صفحه برای یک کراس‌فید قفل نشود.
    apply();
  }

  function go(url, push, link) {
    var my = ++seq;
    var r = root();
    var busyT = setTimeout(function () { if (my === seq && root()) { root().classList.add('is-live-busy'); } }, 120);
    if (link) { link.classList.add('is-live-pending'); link.setAttribute('aria-busy', 'true'); }
    if (r) { r.setAttribute('aria-busy', 'true'); }

    load(url).then(function (html) {
      if (my !== seq) { return; }
      clearTimeout(busyT);
      // پاسخِ مصرف‌شده دوباره استفاده نمی‌شود: ممکن است CSRF/موجودی عوض شده باشد.
      delete cache[url];
      swap(html, url, push, !!link);
    }).catch(function () {
      if (my !== seq) { return; }
      // هر خطا ⇒ همان رفتارِ قدیمی. بدتر از ریلود، «هیچ‌اتفاقی‌نیفتادن» است.
      location.assign(url);
    });
  }

  // ثبت روی document در فازِ حباب: شنوندهٔ خودِ .cvb-city (که plan/cycle/image
  // فعلی را روی href سوار می‌کند) پیش از این اجرا شده است.
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    var u = eligible(a);
    if (!u) { return; }
    e.preventDefault();
    if (u.href === location.href) { return; }
    go(u.href, true, a);
  });

  // پیش‌خوانی: قصدِ کلیک (hover، لمس، فوکوس) ⇒ درخواست از همین حالا.
  var warm = function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    var u = eligible(a);
    if (!u || u.href === location.href) { return; }
    // شنوندهٔ کلیکِ خودِ لینکِ شهر سرِ کلیک دوره را روی href می‌گذارد و
    // plan/image/billing_mode را فقط برای همان شهرِ فعلی نگه می‌دارد. همان
    // قاعده این‌جا ساخته می‌شود تا پیش‌خوانی و کلیک یک آدرس باشند.
    if (a.classList.contains('cvb-city')) {
      var form = document.getElementById('cvb-form');
      if (form) {
        var pick = function (n) { var el = form.querySelector('input[name="' + n + '"]:checked'); return el ? el.value : ''; };
        var here = form.querySelector('input[name="location"]');
        var same = here && a.getAttribute('data-city') === here.value;
        u.searchParams.set('cycle', pick('cycle'));
        ['plan', 'image', 'billing_mode'].forEach(function (k) { u.searchParams.delete(k); });
        if (same) {
          if (pick('plan')) { u.searchParams.set('plan', pick('plan')); }
          if (pick('image')) { u.searchParams.set('image', pick('image')); }
          var hourly = document.getElementById('cvb-hourly');
          if (hourly && hourly.checked) { u.searchParams.set('billing_mode', 'hourly'); }
        }
      }
    }
    load(u.href).catch(function () {});
  };
  var hoverT = null;
  document.addEventListener('pointerover', function (e) {
    if (hoverT) { clearTimeout(hoverT); }
    hoverT = setTimeout(function () { warm(e); }, 60);
  }, { passive: true });
  document.addEventListener('touchstart', warm, { passive: true });
  document.addEventListener('focusin', warm);

  history.replaceState({ cvbLive: 1 }, '', location.href);
  window.addEventListener('popstate', function (e) {
    if (location.pathname !== basePath) { return; }
    if (!e.state || !e.state.cvbLive) { return; }
    go(location.href, false, null);
  });
})();
