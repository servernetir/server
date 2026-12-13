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


  // The optional file input is never named. Only the derived fingerprint is submitted.
  const keyFile = root.querySelector('[data-public-file]');
  if (keyFile && window.crypto?.subtle) {
    const input = keyFile.querySelector('input');
    const fp = root.querySelector('#gpu-ssh-fingerprint');
    const error = root.querySelector('[data-file-error]');
    keyFile.hidden = false;
    let version = 0;
    fp.addEventListener('input', () => { version++; error.hidden = true; });
    input.addEventListener('change', async () => {
      const current = ++version;
      const file = input.files?.[0];
      input.value = '';
      if (!file) return;
      fp.value = '';
      error.hidden = true;
      try {
        if (file.size > 4096 || !/\.pub$/i.test(file.name)) throw new Error();
        const match = /^ssh-ed25519[ \t]+([a-zA-Z0-9+/]{68})(?:[ \t]+[^\n\r]*)?$/.exec((await file.text()).trim());
        if (!match) throw new Error();
        const wire = atob(match[1]);
        if (wire.length !== 51 || !wire.startsWith('\x00\x00\x00\x0bssh-ed25519\x00\x00\x00\x20')) throw new Error();
        const sum = await window.crypto.subtle.digest('SHA-256', Uint8Array.from(wire, c => c.charCodeAt(0)));
        if (current === version) fp.value = 'SHA256:' + btoa(String.fromCharCode(...new Uint8Array(sum))).replace(/=+$/, '');
      } catch {
        if (current === version) error.hidden = false;
      }
    });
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
