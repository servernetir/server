(function () {
  'use strict';
  function normalize(text) {
    return String(text).normalize('NFKC').replace(/[۰-۹٠-٩]/g, d => String(d.charCodeAt(0) & 15))
      .replace(/ي/g, 'ی').replace(/ك/g, 'ک').replace(/[\u200c\u200d]/g, '')
      .toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
  }
  document.querySelectorAll('[data-vps-catalog]').forEach(function (root) {
    const get = key => root.querySelector('[data-vps-' + key + ']');
    const form = get('filters'), tbody = root.querySelector('tbody');
    if (!form || !tbody) return;
    const rest = get('rest'), search = get('search'), country = get('country'), city = get('city');
    const cpu = get('cpu'), ram = get('ram'), traffic = get('traffic'), billing = get('billing'), sort = get('sort');
    const more = get('more'), back = get('prev'), count = get('count'), empty = get('empty');
    const modes = get('modes'), clear = get('reset'), pager = get('pages'), index = get('index');
    const locale = document.documentElement.lang || 'en', num = new Intl.NumberFormat(locale);
    const rows = Array.from(tbody.querySelectorAll('[data-vps-row]'));
    // Keep the original, server-rendered links and eligibility controls on each row.
    // Read inert template rows directly. Only matching rows on this page enter the table.
    if (rest) rows.push(...rest.content.querySelectorAll('[data-vps-row]'));
    const paged = !!(pager && back && index);
    const size = paged ? Number(root.dataset.vpsSize) || 8 : 50;
    let page = 0, previousKey = '';
    const searchIndex = new Map(rows.map(row => {
      const d = row.dataset;
      const fields = Array.from(row.cells, cell => cell.textContent).join(' ');
      return [row, normalize([fields, d.country, d.city, d.cpu + ' vCPU', Number(d.ram) / 1024 + ' GB'].join(' '))];
    }));
    function draw(reset) {
      const region = country ? country.value : '';
      for (const option of city.options) {
        const mismatch = !!(option.value && region && option.dataset.country !== region);
        option.hidden = mismatch;
        option.disabled = mismatch;
      }
      if (city.selectedOptions[0]?.hidden) city.value = '';
      const terms = normalize(search.value).split(/\s+/).filter(Boolean);
      const key = JSON.stringify([region, city.value, terms, cpu.value, ram.value, traffic?.value, billing.value, sort.value]);
      if (reset && key === previousKey) return;
      if (reset) page = 0;
      previousKey = key;
      const matched = rows.filter(row => {
        const d = row.dataset;
        return (!region || d.country === region) && (!city.value || d.city === city.value)
          && (!cpu.value || d.cpu === cpu.value) && (!ram.value || d.ram === ram.value)
          && (!traffic?.value || d.unmetered === '1')
          && (!billing.value || (billing.value === 'hourly' ? Number(d.hourly) > 0 : Number(d.hourly) === 0))
          && terms.every(term => searchIndex.get(row).includes(term));
      });
      const by = sort.value;
      function value(row) {
        const v = Number(row.dataset[by]);
        return by === 'hourly' && !v ? Infinity : v;
      }
      matched.sort((a, b) => value(a) - value(b) || Number(a.dataset.monthly) - Number(b.dataset.monthly));
      const pages = Math.max(1, Math.ceil(matched.length / size));
      page = Math.max(0, Math.min(page, pages - 1));
      const first = paged ? page * size : 0, shown = matched.slice(first, (page + 1) * size);
      if (paged || rest) {
        tbody.replaceChildren(...shown);
      } else {
        // Older cached country pages keep their complete HTML fallback.
        const visible = new Set(shown);
        for (const row of rows) row.hidden = !visible.has(row);
        tbody.replaceChildren(...shown, ...rows.filter(row => !visible.has(row)));
      }
      const range = count.dataset.vpsRange;
      count.textContent = range
        ? range.replace(':first', num.format(shown.length ? first + 1 : 0))
          .replace(':last', num.format(first + shown.length)).replace(':matches', num.format(matched.length))
        : (count.dataset.vpsCountTemplate || ':shown / :total').replace(':shown', num.format(shown.length)).replace(':total', num.format(rows.length));
      empty.hidden = matched.length > 0;
      if (paged) {
        root.querySelector('.vpsc-table-wrap').hidden = !matched.length;
        pager.hidden = pages <= 1;
        more.hidden = false;
        more.disabled = page + 1 >= pages;
        back.disabled = page === 0;
        index.textContent = num.format(page + 1) + ' / ' + num.format(pages);
      } else more.hidden = page + 1 >= pages;
      if (modes) modes.querySelectorAll('button').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.vpsMode === billing.value)));
    }
    function move(step) {
      page += step;
      draw(false);
      if (paged) {
        const panel = root.querySelector('.vpsc-table-wrap');
        panel.focus({preventScroll:true});
        panel.scrollIntoView({block:'start', behavior:'instant'});
      }
    }
    if (modes) {
      modes.hidden = false;
      billing.closest('label').hidden = true;
      modes.querySelectorAll('button').forEach(b => b.addEventListener('click', function () {
        billing.value = b.dataset.vpsMode;
        draw(true);
      }));
    }
    if (clear) {
      clear.hidden = false;
      clear.addEventListener('click', function () {
        form.reset();
        previousKey = '';
        draw(true);
        search.focus({preventScroll:true});
      });
    }
    form.addEventListener('submit', e => e.preventDefault());
    for (const type of ['input', 'change']) form.addEventListener(type, () => draw(true));
    more.addEventListener('click', () => move(1));
    if (back) back.addEventListener('click', () => move(-1));
    draw(true);
  });
}());
