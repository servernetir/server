/* Progressive enhancements. No remote dependencies or persistent query history. */
(() => {
  'use strict';
  const root = document.querySelector('[data-snx]');
  if (!root) return;
  const one = selector => root.querySelector(selector);
  const all = selector => [...root.querySelectorAll(selector)];
  const locale = document.documentElement.lang || 'en';
  const number = new Intl.NumberFormat(locale);
  const motion = one('.sx-motion');
  if (motion) {
    motion.hidden = false;
    motion.addEventListener('click', () => {
      const paused = root.classList.toggle('sx-still');
      motion.setAttribute('aria-pressed', String(!paused));
    });
  }

  async function copy(value, status, fallback) {
    fallback.value = value;
    status.textContent = '';
    try {
      await navigator.clipboard.writeText(value);
      if (fallback.value === value) status.textContent = root.dataset.copied;
    } catch {
      fallback.hidden = false;
      fallback.focus();
      fallback.select();
    }
  }

  const search = one('#wt-q');
  if (search) {
    const clean = s => s.toLocaleLowerCase(locale).normalize('NFKD').replace(/\p{M}/gu, '')
      .replace(/ي|ى/g, 'ی').replace(/ك/g, 'ک').replace(/[\s‌ـ—-]+/g, ' ').trim();
    const cards = all('.wt-card,.sol-card').map(node => {
      const category = node.closest('.wt-cat')?.querySelector('h2')?.textContent || '';
      return {node, index:clean([category, node.textContent, node.pathname.split('/').pop()].join(' '))};
    });
    const cats = all('.wt-cat'), clear = one('[data-reset]'), jump = one('[data-jump]');
    const status = one('#sx-status'), count = one('#sx-count'), results = one('#sx-results');
    function filter() {
      const terms = clean(search.value).split(' ');
      let hits = 0;
      for (const {node, index} of cards) {
        node.hidden = !terms.every(word => index.includes(word));
        if (!node.hidden) hits++;
      }
      for (const category of cats) {
        const matches = category.querySelectorAll('.wt-card:not([hidden])').length;
        category.hidden = !matches;
        category.querySelector('.wt-cat-n').textContent = number.format(matches);
      }
      count.textContent = number.format(hits);
      jump.hidden = !hits;
      clear.hidden = !search.value;
      status.textContent = hits ? '' : status.dataset.none;
      if (one('#wt-noresult')) one('#wt-noresult').hidden = !!hits;
    }
    one('.sx-quick').hidden = false;
    for (const button of all('[data-term]')) {
      const term = button.dataset.term;
      button.hidden = !cards.some(card => card.index.includes(clean(term)));
      button.addEventListener('click', () => {search.value = term; filter(); search.focus();});
    }
    count.setAttribute('aria-live', 'polite');
    search.addEventListener('input', filter);
    clear.addEventListener('click', () => {search.value = ''; filter(); search.focus();});
    function go(e) {
      e.preventDefault();
      if (jump.hidden) return;
      results.focus({preventScroll:true});
      results.scrollIntoView({block:'start', behavior:'instant'});
    }
    jump.addEventListener('click', go);
    search.addEventListener('keydown', e => {
      if (!e.isComposing && e.key === 'Enter') go(e);
      if (e.key === 'Escape') clear.click();
    });
    filter();
  }

  const meet = one('#meet-form');
  if (meet) {
    const name = meet.querySelector('input'), link = one('#sx-room');
    const copyLink = one('#sx-copy-room'), status = one('#sx-room-status');
    function url() {
      let room = name.value.trim().normalize('NFC').replace(/[^\p{L}\p{N}\p{M}-]+/gu, '-').replace(/^-+|-+$/g, '');
      if (!room) {
        const bytes = crypto.getRandomValues(new Uint8Array(12));
        room = 'servernet-' + [...bytes].map(b => b.toString(16).padStart(2, '0')).join('');
      }
      name.value = room;
      link.value = new URL('/' + encodeURIComponent(room), meet.dataset.roomUrl).href;
      link.hidden = false;
      return link.value;
    }
    name.addEventListener('input', () => {link.hidden = true; link.value = ''; status.textContent = '';});
    copyLink.hidden = false;
    copyLink.addEventListener('click', () => copy(url(), status, link));
    meet.addEventListener('submit', event => {
      event.preventDefault();
      window.open(url(), '_blank', 'noopener,noreferrer');
    });
  }

  const ip = one('#ip-result');
  if (ip) {
    const jump = one('#sx-ip');
    function update() {
      const address = one('#ip-result .ipr-id b')?.textContent;
      jump.hidden = ip.hidden || !address;
      jump.querySelector('bdi').textContent = address || '';
    }
    new MutationObserver(update).observe(ip, {attributes:true, attributeFilter:['hidden'], childList:true});
    update();
  }

  const grid = one('#ideas-grid');
  if (grid) {
    const filter = one('#sx-ideas-filter'), status = one('#sx-ideas-status');
    const copyNames = one('#sx-copy-ideas'), fallback = one('#ideas-result textarea');
    const visible = () => all('#ideas-grid .lk-tile:not([hidden]) > span[dir=ltr]').map(n => n.textContent);
    function show() {
      for (const node of grid.children) node.hidden = filter.checked && node.tagName === 'SPAN';
      const count = visible().length;
      copyNames.disabled = !count;
      status.textContent = count ? number.format(count) : status.dataset.none;
      fallback.hidden = true;
      fallback.value = '';
    }
    filter.addEventListener('change', show);
    copyNames.addEventListener('click', () => copy(visible().join('\n'), status, fallback));
    new MutationObserver(show).observe(grid, {childList:true});
  }
})();
