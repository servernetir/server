@php
  $jcDays = [__('ui.wt_sat'), __('ui.wt_sun'), __('ui.wt_mon'), __('ui.wt_tue'), __('ui.wt_wed'), __('ui.wt_thu'), __('ui.wt_fri')];
  $jcFields = lc([
    'fa' => [
      'jy' => 'سال جلالی',
      'jm' => 'ماه جلالی',
      'jd' => 'روز ماه جلالی',
      'gy' => 'سال میلادی',
      'gm' => 'ماه میلادی',
      'gd' => 'روز ماه میلادی',
    ],
    'en' => [
      'jy' => 'Jalali year',
      'jm' => 'Jalali month',
      'jd' => 'Jalali day of the month',
      'gy' => 'Gregorian year',
      'gm' => 'Gregorian month',
      'gd' => 'Gregorian day of the month',
    ],
    'tr' => [
      'jy' => 'Celali yılı',
      'jm' => 'Celali ayı',
      'jd' => 'Celali ayının günü',
      'gy' => 'Miladi yıl',
      'gm' => 'Miladi ay',
      'gd' => 'Miladi ayın günü',
    ],
    'ru' => [
      'jy' => 'Год по календарю Джалали',
      'jm' => 'Месяц по календарю Джалали',
      'jd' => 'День месяца по календарю Джалали',
      'gy' => 'Год по григорианскому календарю',
      'gm' => 'Месяц по григорианскому календарю',
      'gd' => 'День месяца по григорианскому календарю',
    ],
    'az' => [
      'jy' => 'Cəlali təqvimi üzrə il',
      'jm' => 'Cəlali təqvimi üzrə ay',
      'jd' => 'Cəlali təqvimi üzrə ayın günü',
      'gy' => 'Qriqorian təqvimi üzrə il',
      'gm' => 'Qriqorian təqvimi üzrə ay',
      'gd' => 'Qriqorian təqvimi üzrə ayın günü',
    ],
    'fr' => [
      'jy' => 'Année du calendrier jalali',
      'jm' => 'Mois du calendrier jalali',
      'jd' => 'Jour du mois du calendrier jalali',
      'gy' => 'Année du calendrier grégorien',
      'gm' => 'Mois du calendrier grégorien',
      'gd' => 'Jour du mois du calendrier grégorien',
    ],
    'ar' => [
      'jy' => 'السنة في التقويم الجلالي',
      'jm' => 'الشهر في التقويم الجلالي',
      'jd' => 'اليوم من الشهر في التقويم الجلالي',
      'gy' => 'السنة في التقويم الميلادي',
      'gm' => 'الشهر في التقويم الميلادي',
      'gd' => 'اليوم من الشهر في التقويم الميلادي',
    ],
  ]);
@endphp
<div class="wt-two">
  <div class="wt-pane">
    <label>{{ __('ui.wt_jalali') }}</label>
    <div class="wt-date">
      <input type="number" id="jy" placeholder="1405" min="1" max="1700" aria-label="{{ $jcFields['jy'] }}">
      <input type="number" id="jm" placeholder="1" min="1" max="12" aria-label="{{ $jcFields['jm'] }}">
      <input type="number" id="jd" placeholder="1" min="1" max="31" aria-label="{{ $jcFields['jd'] }}">
    </div>
  </div>
  <div class="wt-pane">
    <label>{{ __('ui.wt_gregorian') }}</label>
    <div class="wt-date">
      <input type="number" id="gy" placeholder="2026" min="622" max="2322" aria-label="{{ $jcFields['gy'] }}">
      <input type="number" id="gm" placeholder="3" min="1" max="12" aria-label="{{ $jcFields['gm'] }}">
      <input type="number" id="gd" placeholder="21" min="1" max="31" aria-label="{{ $jcFields['gd'] }}">
    </div>
  </div>
</div>
<div class="wt-bar">
  <button class="btn btn-primary" id="d-today">{{ __('ui.wt_today') }}</button>
  <span class="wt-status" id="d-msg"></span>
</div>
<div class="wt-out-box" id="d-out"></div>

<script>
(function () {
  /* الگوریتم استاندارد تبدیل جلالی ↔ میلادی بر پایه‌ی شمارش روز ژولیَن.
     جدول BREAKS سال‌های کبیسه‌ی تقویم جلالی را دقیق تعیین می‌کند؛ بدون آن،
     تبدیل در بازه‌های طولانی چند روز خطا پیدا می‌کند. */
  const div = (a, b) => Math.trunc(a / b);
  const BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210,
                  1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

  function jalCal(jy) {
    const bl = BREAKS.length;
    let leapJ = -14, jp = BREAKS[0], jm, jump = 0, n, i;
    if (jy < jp || jy >= BREAKS[bl - 1]) return null;
    for (i = 1; i < bl; i++) {
      jm = BREAKS[i];
      jump = jm - jp;
      if (jy < jm) break;
      leapJ += div(jump, 33) * 8 + div(jump % 33, 4);
      jp = jm;
    }
    n = jy - jp;
    leapJ += div(n, 33) * 8 + div((n % 33) + 3, 4);
    if ((jump % 33) === 4 && (jump - n) === 4) leapJ += 1;
    const gy = jy + 621;
    const leapG = div(gy, 4) - div((div(gy, 100) + 1) * 3, 4) - 150;
    const march = 20 + leapJ - leapG;
    if (jump - n < 6) n = n - jump + div(jump + 4, 33) * 33;
    let leap = (((n + 1) % 33) - 1) % 4;
    if (leap === -1) leap = 4;
    return { leap: leap, gy: gy, march: march };
  }

  function g2d(gy, gm, gd) {
    const d = div((gy + div(gm - 8, 6) + 100100) * 1461, 4)
            + div(153 * ((gm + 9) % 12) + 2, 5) + gd - 34840408;
    return d - div(div(gy + 100100 + div(gm - 8, 6), 100) * 3, 4) + 752;
  }

  function d2g(jdn) {
    let j = 4 * jdn + 139361631;
    j += div(div(4 * jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
    const i = div(j % 1461, 4) * 5 + 308;
    const gd = div(i % 153, 5) + 1;
    const gm = div(i, 153) % 12 + 1;
    const gy = div(j, 1461) - 100100 + div(8 - gm, 6);
    return [gy, gm, gd];
  }

  function j2d(jy, jm, jd) {
    const r = jalCal(jy);
    if (!r) return null;
    return g2d(r.gy, 3, r.march) + (jm - 1) * 31 - div(jm, 7) * (jm - 7) + jd - 1;
  }

  function d2j(jdn) {
    const gy = d2g(jdn)[0];
    let jy = gy - 621;
    let r = jalCal(jy);
    if (!r) return null;
    let start = g2d(r.gy, 3, r.march);
    if (jdn < start) {
      jy -= 1;
      r = jalCal(jy);
      if (!r) return null;
      start = g2d(r.gy, 3, r.march);
    }
    // Measure from the actual first day of the selected Jalali year.
    // This avoids a one-day offset when the previous year was a leap year.
    let k = jdn - start;
    if (k <= 185) return [jy, 1 + div(k, 31), (k % 31) + 1];
    k -= 186;
    return [jy, 7 + div(k, 30), (k % 30) + 1];
  }

  const $ = id => document.getElementById(id);
  const msg = $('d-msg'), out = $('d-out');
  const DAYS = @json($jcDays);
  const L = {
    jal:  @json(__('ui.wt_jalali')),
    greg: @json(__('ui.wt_gregorian')),
    wd:   @json(__('ui.wt_weekday')),
    err:  @json(__('ui.wt_date_err')),
  };
  let busy = false;

  const limits = { j: [1, 1700], g: [622, 2322] };
  const ids = prefix => [prefix + 'y', prefix + 'm', prefix + 'd'];
  const readDate = prefix => {
    const raw = ids(prefix).map(id => String($(id).value).trim());
    return raw.some(value => value === '') ? null : raw.map(Number);
  };
  const validParts = (prefix, date) => date !== null
    && date.every(Number.isInteger)
    && date[0] >= limits[prefix][0] && date[0] <= limits[prefix][1]
    && date[1] >= 1 && date[1] <= 12 && date[2] >= 1 && date[2] <= 31;
  const sameDate = (a, b) => a !== null && b !== null && a.every((value, i) => value === b[i]);
  function writeDate(prefix, date) {
    busy = true;
    ids(prefix).forEach((id, i) => { $(id).value = date[i]; });
    busy = false;
  }
  function reset(prefix, invalid) {
    writeDate(prefix === 'j' ? 'g' : 'j', ['', '', '']);
    msg.textContent = invalid ? L.err : '';
    msg.className = invalid ? 'wt-status err' : 'wt-status';
    out.innerHTML = '';
  }

  function render(jy, jm, jd, gy, gm, gd, jdn) {
    const iso = gy + '-' + String(gm).padStart(2, '0') + '-' + String(gd).padStart(2, '0');
    const jal = jy + '/' + String(jm).padStart(2, '0') + '/' + String(jd).padStart(2, '0');
    out.innerHTML =
        '<div class="wt-out-row"><span>' + L.jal + '</span><b dir="ltr">' + jal + '</b></div>'
      + '<div class="wt-out-row"><span>' + L.greg + '</span><b dir="ltr">' + iso + '</b></div>'
      // JDN%7==5 یعنی شنبه، و DAYS از شنبه شروع می‌شود → افست ۲
      + '<div class="wt-out-row"><span>' + L.wd + '</span><b>' + DAYS[(jdn + 2) % 7] + '</b></div>';
    msg.textContent = ''; msg.className = 'wt-status';
  }

  function fromJ() {
    if (busy) return;
    const j = readDate('j');
    if (j === null) return reset('j', false);
    if (!validParts('j', j)) return reset('j', true);
    const jdn = j2d(...j);
    // Reject invalid civil dates rather than normalizing to the next month.
    if (jdn === null || !sameDate(j, d2j(jdn))) return reset('j', true);
    const g = d2g(jdn);
    if (!validParts('g', g)) return reset('j', true);
    writeDate('g', g);
    render(...j, ...g, jdn);
  }

  function fromG() {
    if (busy) return;
    const g = readDate('g');
    if (g === null) return reset('g', false);
    if (!validParts('g', g)) return reset('g', true);
    const jdn = g2d(...g);
    if (!sameDate(g, d2g(jdn))) return reset('g', true);
    const j = d2j(jdn);
    if (!validParts('j', j)) return reset('g', true);
    writeDate('j', j);
    render(...j, ...g, jdn);
  }

  ['jy', 'jm', 'jd'].forEach(id => $(id).addEventListener('input', fromJ));
  ['gy', 'gm', 'gd'].forEach(id => $(id).addEventListener('input', fromG));
  $('d-today').onclick = () => {
    const d = new Date();
    writeDate('g', [d.getFullYear(), d.getMonth() + 1, d.getDate()]);
    fromG();
  };
  $('d-today').click();
})();
</script>
