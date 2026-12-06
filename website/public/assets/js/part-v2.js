/*
 * صفحهٔ محصولِ فروشگاهِ قطعات — طراحیِ دوم.
 * همه‌چیز افزایشی است: بی‌این فایل، صفحه کامل و خواناست.
 */
(function () {
  'use strict';
  var root = document.getElementById('pv');
  if (!root) return;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ── گالری ─────────────────────────────────────────────────────────── */
  var gallery = root.querySelector('[data-pv-gallery]');
  if (gallery) {
    var stage = gallery.querySelector('.pv-stage');
    var slides = gallery.querySelectorAll('[data-pv-slide]');
    var thumbs = gallery.querySelectorAll('[data-pv-thumb]');
    var idxEl = gallery.querySelector('[data-pv-idx]');
    var current = 0;

    var show = function (i) {
      if (!slides.length) return;
      current = (i + slides.length) % slides.length;
      slides.forEach(function (s, n) { s.classList.toggle('on', n === current); });
      thumbs.forEach(function (t, n) {
        t.classList.toggle('on', n === current);
        t.setAttribute('aria-selected', n === current ? 'true' : 'false');
      });
      if (idxEl) idxEl.textContent = String(current + 1);
    };
    thumbs.forEach(function (t) {
      t.addEventListener('click', function () { show(parseInt(t.getAttribute('data-pv-thumb'), 10)); });
    });

    // بزرگ‌نمایی با حرکتِ موس (فقط دستگاهِ دارای hover)
    if (stage && window.matchMedia('(hover: hover)').matches && !reduce) {
      stage.addEventListener('mousemove', function (e) {
        var r = stage.getBoundingClientRect();
        var x = ((e.clientX - r.left) / r.width) * 100;
        var y = ((e.clientY - r.top) / r.height) * 100;
        var on = stage.querySelector('.pv-slide.on');
        if (on) on.style.transformOrigin = x + '% ' + y + '%';
      });
      stage.addEventListener('mousedown', function (e) {
        if (e.target.closest('button')) return;
        stage.classList.add('zooming');
      });
      ['mouseup', 'mouseleave'].forEach(function (ev) {
        stage.addEventListener(ev, function () { stage.classList.remove('zooming'); });
      });
    }

    // کشیدنِ انگشت روی موبایل
    if (stage && slides.length > 1) {
      var sx = null;
      stage.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
      stage.addEventListener('touchend', function (e) {
        if (sx === null) return;
        var dx = e.changedTouches[0].clientX - sx;
        sx = null;
        if (Math.abs(dx) < 40) return;
        var rtl = document.documentElement.dir === 'rtl';
        show(current + ((dx < 0) !== rtl ? 1 : -1));
      });
    }

    // نمایشِ بزرگ
    var lb = root.querySelector('[data-pv-lightbox]');
    var lbImg = lb && lb.querySelector('[data-pv-lb-img]');
    var openBtn = gallery.querySelector('[data-pv-open]');
    if (lb && lbImg && openBtn && typeof lb.showModal === 'function') {
      openBtn.addEventListener('click', function () {
        var on = gallery.querySelector('.pv-slide.on');
        if (on) { lbImg.src = on.currentSrc || on.src; lbImg.alt = on.alt; }
        lb.showModal();
      });
      lb.addEventListener('click', function (e) { if (e.target === lb) lb.close(); });
    } else if (openBtn) {
      openBtn.hidden = true;
    }
  }

  /* ── شمارندهٔ کاشی‌ها ──────────────────────────────────────────────── */
  var countUp = function (el) {
    var target = parseFloat(el.getAttribute('data-pv-count'));
    if (isNaN(target) || reduce) return;
    var decimals = (el.getAttribute('data-pv-count').split('.')[1] || '').length;
    var start = null, dur = 1100;
    var step = function (t) {
      if (start === null) start = t;
      var p = Math.min(1, (t - start) / dur);
      var eased = 1 - Math.pow(1 - p, 3);
      el.textContent = (target * eased).toFixed(decimals);
      if (p < 1) requestAnimationFrame(step);
      else el.textContent = el.getAttribute('data-pv-count');
    };
    requestAnimationFrame(step);
    // اگر rAF نرسید (تبِ پس‌زمینه)، مقدارِ نهایی حتماً نشان داده شود
    setTimeout(function () { el.textContent = el.getAttribute('data-pv-count'); }, dur + 400);
  };

  /* ── ظاهرشدن هنگامِ اسکرول ─────────────────────────────────────────── */
  var revealTargets = root.querySelectorAll('.pv-sec, .sp-main > .hw-guide, .sp-main > .sp-ask, .pv-check');
  if ('IntersectionObserver' in window && !reduce) {
    revealTargets.forEach(function (el) { el.classList.add('pv-reveal'); });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        en.target.classList.add('is-in');
        io.unobserve(en.target);
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    revealTargets.forEach(function (el) { io.observe(el); });

    var counters = root.querySelectorAll('[data-pv-count]');
    var co = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        countUp(en.target);
        co.unobserve(en.target);
      });
    }, { threshold: .6 });
    counters.forEach(function (el) { co.observe(el); });
  } else {
    revealTargets.forEach(function (el) { el.classList.add('is-in'); });
  }

  /* ── نشانِ متحرکِ دسته: «پرشدن» وقتی دیده شد ─────────────────────── */
  var emblem = root.querySelector('.pv-emblem');
  if (emblem && !reduce && 'IntersectionObserver' in window) {
    emblem.classList.add('pv-anim');
    var eo = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        emblem.classList.add('is-in');
        eo.disconnect();
      });
    }, { threshold: .35 });
    eo.observe(emblem);
  }

  /* ── کارت‌های درخشان (GlowCard): نورِ مشترکِ نشانگر، مختصاتِ پنجره ─── */
  var glowScope = root.querySelector('[data-pv-glow-scope]');
  if (glowScope && !reduce) {
    var gx = 0, gy = 0, gPending = false, gReal = false;
    var tiltEl = root.querySelector('.pv-emblem');
    var glowCards = glowScope.querySelectorAll('[data-glow]');
    var paintGlow = function () {
      gPending = false;
      glowScope.style.setProperty('--xp', (gx / window.innerWidth).toFixed(3));
      glowCards.forEach(function (c) {
        var cr = c.getBoundingClientRect();
        c.style.setProperty('--x', (gx - cr.left).toFixed(1));
        c.style.setProperty('--y', (gy - cr.top).toFixed(1));
      });
      glowScope.style.setProperty('--yp', (gy / window.innerHeight).toFixed(3));
      if (tiltEl) {
        var r = tiltEl.getBoundingClientRect();
        tiltEl.style.setProperty('--tx', Math.max(0, Math.min(1, (gx - r.left) / r.width)).toFixed(3));
        tiltEl.style.setProperty('--ty', Math.max(0, Math.min(1, (gy - r.top) / r.height)).toFixed(3));
      }
    };
    var moveTo = function (x, y) {
      gx = x; gy = y;
      if (!gPending) { gPending = true; requestAnimationFrame(paintGlow); }
    };
    document.addEventListener('pointermove', function (e) {
      if (e.pointerType === 'touch') return;
      gReal = true;
      moveTo(e.clientX, e.clientY);
    }, { passive: true });

    // بی‌نشانگر (لمسی) یا تا پیش از اولین حرکتِ ماوس: نور آرام روی کارت‌ها می‌گردد
    var auto = function (t) {
      if (!gReal) {
        var r = glowScope.getBoundingClientRect();
        if (r.bottom > 0 && r.top < window.innerHeight) {
          var k = t / 1000;
          moveTo(r.left + r.width * (0.5 + 0.42 * Math.sin(k * 0.55)),
                 r.top + r.height * (0.5 + 0.45 * Math.sin(k * 0.9 + 1)));
        }
        requestAnimationFrame(auto);
      }
    };
    requestAnimationFrame(auto);
  }

  /* ── نوارِ بخش‌ها: بخشِ فعال + نمایشِ دکمهٔ خرید پس از چسبیدن ─────── */
  var tabs = root.querySelector('.pv-tabs');
  var links = tabs ? tabs.querySelectorAll('[data-pv-tab]') : [];
  var buy = document.getElementById('pv-buy');
  var dock = root.querySelector('[data-pv-dock]');

  var progress = root.querySelector('[data-pv-progress]');
  var onScroll = function () {
    if (progress) {
      var max = document.documentElement.scrollHeight - window.innerHeight;
      progress.style.setProperty('--p', max > 0 ? Math.min(1, window.scrollY / max).toFixed(4) : 0);
    }
    var headerH = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--header-h')) || 112;
    if (tabs) tabs.classList.toggle('stuck', tabs.getBoundingClientRect().top <= headerH + 1 && window.scrollY > 200);

    var active = null;
    links.forEach(function (a) {
      var sec = document.getElementById(a.getAttribute('data-pv-tab'));
      if (sec && sec.getBoundingClientRect().top - headerH - 90 <= 0) active = a;
    });
    links.forEach(function (a) { a.classList.toggle('on', a === active); });

    if (dock && buy) {
      var r = buy.getBoundingClientRect();
      var show = r.bottom < 0;
      dock.classList.toggle('show', show);
      dock.setAttribute('aria-hidden', show ? 'false' : 'true');
      var cta = dock.querySelector('a');
      if (cta) cta.tabIndex = show ? 0 : -1;
    }
  };
  var ticking = false;
  window.addEventListener('scroll', function () {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(function () { ticking = false; onScroll(); });
  }, { passive: true });
  onScroll();

  /* ── کپیِ مقدارِ مشخصات ────────────────────────────────────────────── */
  root.querySelectorAll('[data-pv-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.getAttribute('data-pv-copy');
      var done = function () {
        b.classList.add('done');
        setTimeout(function () { b.classList.remove('done'); }, 1400);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(v).then(done, function () {});
      }
    });
  });
})();
