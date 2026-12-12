(() => {
  'use strict';
  const root = document.getElementById('gpu-workspace');
  if (!root || !window.fetch) return;
  const form = root.querySelector('form');
  const message = root.querySelector('[role=status]');
  const actions = [...root.querySelectorAll('[data-act]')];
  let pending = false;
  let generation = 0;
  let timer;

  function clearValues() {
    clearTimeout(timer);
    root.querySelectorAll('[data-value]').forEach(box => {
      box.hidden = true;
      box.querySelector('code').textContent = '';
    });
    message.textContent = '';
  }
  window.addEventListener('pagehide', () => { generation++; clearValues(); });
  root.querySelectorAll('details').forEach(details => {
    details.addEventListener('toggle', () => {
      if (!details.open && details.querySelector('[data-value]')) {
        generation++;
        clearValues();
      }
    });
  });
  document.addEventListener('gpu:sample', e => {
    const data = e.detail || {};
    const number = n => Number.isFinite(n) && n >= 0;
    root.querySelector('[data-usage=cpu]').textContent = number(data.cpu) ? data.cpu + '%' : '—';
    root.querySelector('[data-usage=ram]').textContent = number(data.ram_mb) ? data.ram_mb + ' MB'
      : number(data.ram_percent) ? data.ram_percent + '%' : '—';
  });

  async function request(intent) {
    const body = new FormData(form);
    body.set('workspace', intent);
    const response = await fetch(form.action, {
      method: 'POST', credentials: 'same-origin', mode: 'same-origin', redirect: 'error',
      headers: {Accept: 'application/json'}, cache: 'no-store', body
    });
    if (!response.ok) throw new Error('Unavailable');
    return response.json();
  }

  function go(url) {
    const target = new URL(url);
    if (target.origin !== root.dataset.origin || target.pathname !== '/lab'
        || target.username || target.password || target.hash || !/^\?sn_token=[a-f0-9]{64}$/.test(target.search)) {
      throw new Error('Invalid destination');
    }
    location.assign(target.href);
  }

  async function act(intent) {
    if (pending) return;
    pending = true;
    const job = ++generation;
    clearValues();
    message.textContent = root.dataset.wait;
    actions.forEach(button => { button.disabled = true; });
    try {
      const result = request(intent);
      // Start clipboard access within the click gesture in browsers that require it.
      let write = null;
      if (intent === 'launch' && navigator.clipboard?.write && window.ClipboardItem) {
        try {
          const content = result.then(data => {
            if (job !== generation || !data.password) throw new Error('Cancelled');
            return new Blob([data.password], {type: 'text/plain'});
          });
          content.catch(() => {});
          write = navigator.clipboard.write([new ClipboardItem({'text/plain': content})]).then(() => true, () => false);
        } catch { /* A second, explicit click can copy an already loaded password. */ }
      }
      const data = await result;
      if (job !== generation) return;
      if (intent === 'open') return go(data.url);
      const kind = intent === 'api' ? 'api' : 'password';
      const value = kind === 'api' ? data.gateway : data.password;
      if (typeof value !== 'string' || !value) throw new Error('Missing credential');
      if (intent === 'launch') {
        let copied = false;
        try {
          copied = write ? await write : await navigator.clipboard.writeText(value).then(() => true);
        } catch { /* Leave the customer on the panel with manual instructions. */ }
        if (job !== generation) return;
        if (copied) {
          message.textContent = root.dataset.copied;
          return go(data.url);
        }
        message.textContent = root.dataset.manual;
        root.querySelector('[data-act=password]').disabled = false;
        root.querySelector('[data-act=password]').focus();
        return;
      }

      const box = root.querySelector('[data-value=' + kind + ']');
      box.querySelector('code').textContent = value;
      box.hidden = false;
      message.textContent = '';
      timer = setTimeout(() => { clearValues(); message.textContent = root.dataset.hidden; }, 30000);
      box.querySelector('code').focus();
    } catch {
      if (job === generation) message.textContent = root.dataset.error;
    } finally {
      pending = false;
      actions.forEach(button => { button.disabled = false; });
    }
  }

  const cta = form.querySelector('[data-cta]');
  cta.textContent = cta.dataset.cta;
  form.addEventListener('submit', event => { event.preventDefault(); act('launch'); });
  actions.forEach(button => {
    button.hidden = false;
    if (button.type === 'button') button.addEventListener('click', () => act(button.dataset.act));
  });
  root.querySelectorAll('[data-value]').forEach(box => {
    box.querySelector('[data-hide]').addEventListener('click', () => {
      clearValues();
      root.querySelector('[data-act=' + box.dataset.value + ']').focus();
    });
    box.querySelector('[data-copy-value]').addEventListener('click', async () => {
      const code = box.querySelector('code');
      try {
        await navigator.clipboard.writeText(code.textContent);
        clearValues();
        message.textContent = root.dataset.copied;
      } catch {
        const range = document.createRange();
        range.selectNodeContents(code);
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(range);
        message.textContent = root.dataset.manual;
      }
    });
  });
})();
