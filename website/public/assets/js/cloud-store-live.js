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

  // مرحله‌ای که کاربر الان در آن است. سرور پس از انتخابِ شهر مرحلهٔ «پلن» را باز
  // می‌کند و اسکریپتِ صفحه تا بالای جادو اسکرول می‌کند؛ در جابه‌جاییِ زنده همین
  // «ریست» حسِ ریلود می‌داد (گزارشِ کارفرما، ۱۷ آذر). پس مرحلهٔ فعلی حفظ می‌شود.
  function activeStep() {
    var f = document.getElementById('cvb-form');
    var n = f && f.getAttribute('data-active-step');
    return /^[1-9]$/.test(n || '') ? n : '';
  }

  function swap(html, url, push, focusCity) {
    var keepStep = activeStep();
    if (keepStep) { html = html.replace(/"openStep":\s*"?\d"?/, '"openStep":' + keepStep); }
    var doc = new DOMParser().parseFromString(html, 'text/html');
    var fresh = doc.getElementById(ROOT_ID);
    var cur = root();
    if (!fresh || !cur) { throw new Error('no root'); }
    var keepY = window.pageYOffset;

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

      // صفحه همان‌جا که بود می‌مانَد: نه پرش، نه بسته‌شدنِ فهرست.
      var hold = function () { if (Math.abs(window.pageYOffset - keepY) > 1) { window.scrollTo(0, keepY); } };
      hold();
      requestAnimationFrame(hold);
      if (focusCity) {
        var on = node.querySelector('.cvb-city[aria-current="true"]');
        if (on && on.focus) { try { on.focus({ preventScroll: true }); } catch (e) {} }
      }
      document.dispatchEvent(new CustomEvent('cvb:live-swap', { detail: { url: url } }));
    };

    // عمداً بی‌View Transition: جابه‌جایی همگام است تا خطا به مسیرِ پشتیبان
    // (ناوبریِ معمولی) برسد و کلِ صفحه برای یک کراس‌فید قفل نشود.
    apply();
  }

  // فقط بخش‌هایی که با شهر عوض می‌شوند (پلن، ایمیج، برگهٔ خلاصه) کم‌رنگ
  // می‌شوند؛ فهرستِ کشور/شهر و کره هیچ‌وقت.
  function busy(on) {
    var r = root();
    if (!r) { return; }
    r.querySelectorAll('#cvb-step-3, #cvb-step-4, .cvb-slip').forEach(function (el) {
      el.style.transition = 'opacity .15s ease';
      el.style.opacity = on ? '.55' : '';
    });
  }

  // انتخاب همان لحظهٔ کلیک دیده می‌شود (خوش‌بینانه)؛ داده‌ها پشتِ صحنه می‌رسند.
  function markCity(a) {
    var r = root();
    if (!r || !a) { return; }
    r.querySelectorAll('.cvb-city.on, .cvb-city[aria-current]').forEach(function (c) {
      c.classList.remove('on'); c.removeAttribute('aria-current');
    });
    r.querySelectorAll('.cvb-nat.on').forEach(function (n) { n.classList.remove('on'); });
    a.classList.add('on'); a.setAttribute('aria-current', 'true');
    var box = a.closest('details');
    var nat = box && box.querySelector('summary.cvb-nat');
    if (nat) { nat.classList.add('on'); }
    if (box && !box.open) { box.open = true; }
    var label = a.getAttribute('data-label') || '';
    var v = r.querySelector('#cvb-step-1 .cvb-step-v > span');
    if (v && label) { v.textContent = label; }
    var g = document.getElementById('cvx-globe-name');
    if (g && label) { g.textContent = label; }
  }

  // همان آدرسی که شنوندهٔ کلیکِ خودِ لینکِ شهر می‌سازد: دوره منتقل می‌شود؛
  // plan/image/billing_mode فقط برای همان شهرِ فعلی می‌مانند.
  function cityUrl(a) {
    var u = new URL(a.href, location.href);
    var form = document.getElementById('cvb-form');
    if (!form) { return u; }
    var pick = function (n) { var el = form.querySelector('input[name="' + n + '"]:checked'); return el ? el.value : ''; };
    var here = form.querySelector('input[name="location"]');
    var same = here && a.getAttribute('data-city') === here.value;
    if (pick('cycle')) { u.searchParams.set('cycle', pick('cycle')); }
    ['plan', 'image', 'billing_mode'].forEach(function (k) { u.searchParams.delete(k); });
    if (same) {
      if (pick('plan')) { u.searchParams.set('plan', pick('plan')); }
      if (pick('image')) { u.searchParams.set('image', pick('image')); }
      var hourly = document.getElementById('cvb-hourly');
      if (hourly && hourly.checked) { u.searchParams.set('billing_mode', 'hourly'); }
    }
    return u;
  }

  // اولین شهرِ قابلِ‌فروشِ یک کشور.
  function firstCity(summary) {
    var box = summary && summary.closest('details.cvx-country');
    return box ? box.querySelector('a.cvb-city[href]:not([aria-disabled="true"]):not(.is-shut)') : null;
  }

  function go(url, push, link) {
    var my = ++seq;
    var r = root();
    var busyT = setTimeout(function () { if (my === seq) { busy(true); } }, 160);
    if (link) { markCity(link); link.setAttribute('aria-busy', 'true'); }
    if (r) { r.setAttribute('aria-busy', 'true'); }

    load(url).then(function (html) {
      if (my !== seq) { return; }
      clearTimeout(busyT);
      busy(false);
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
    var t = e.target && e.target.closest ? e.target : null;
    var a = t ? t.closest('a[href]') : null;
    var u = eligible(a);
    if (u) {
      e.preventDefault();
      if (u.href === location.href) { return; }
      go(u.href, true, a);
      return;
    }
    // کلیک روی نامِ کشور: فهرستِ شهرهایش باز می‌شود (رفتارِ خودِ <details>) و
    // همان لحظه اولین شهرش انتخاب می‌شود؛ کاربر می‌تواند از همان فهرستِ باز
    // شهرِ دیگری بردارد. بستنِ کشورِ باز چیزی را عوض نمی‌کند.
    var nat = t ? t.closest('summary.cvb-nat') : null;
    var box = nat && nat.parentNode;
    if (!nat || !box || box.open || nat.classList.contains('is-shut') || nat.getAttribute('aria-disabled') === 'true') { return; }
    var first = firstCity(nat);
    if (!first || first.classList.contains('on') || box.querySelector('.cvb-city.on')) { return; }
    var cu = eligible(first) && cityUrl(first);
    if (!cu || cu.href === location.href) { return; }
    // بازکردن را خودمان انجام می‌دهیم تا toggleِ پیش‌فرضِ <details> بعد از
    // markCity آن را دوباره نبندد.
    e.preventDefault();
    box.open = true;
    go(cu.href, true, first);
  });

  // پیش‌خوانی: قصدِ کلیک (hover، لمس، فوکوس) ⇒ درخواست از همین حالا.
  var warm = function (e) {
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if (!a && e.target && e.target.closest) {
      var nat = e.target.closest('summary.cvb-nat');
      if (nat && !(nat.parentNode && nat.parentNode.open)) { a = firstCity(nat); }
    }
    var u = eligible(a);
    if (!u || u.href === location.href) { return; }
    if (a.classList.contains('cvb-city')) { u = cityUrl(a); }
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
