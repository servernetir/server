(() => {
    'use strict';
    document.querySelectorAll('[data-box-access]').forEach((box) => {
        const get = key => box.querySelector('[data-box-' + key + ']');
        const button = get('show');
        const label = button.textContent;
        const secret = get('password');
        let timer, pending;

        function hide() {
            clearTimeout(timer);
            if (pending) pending.abort();
            pending = null;
            secret.textContent = '';
            button.disabled = false;
            button.textContent = label;
            button.setAttribute('aria-expanded', 'false');
        }

        button.addEventListener('click', async () => {
            if (secret.textContent) return hide();
            if (pending) return;
            get('error').hidden = true;
            get('details').hidden = true;
            button.disabled = true;
            button.textContent = button.dataset.wait;
            const request = new AbortController();
            pending = request;
            try {
                const response = await fetch(box.dataset.boxAccess, {
                    method: 'POST', credentials: 'same-origin', mode: 'same-origin',
                    cache: 'no-store', redirect: 'error', signal: request.signal,
                    headers: {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content}
                });
                if (!response.ok) throw new Error();
                const data = await response.json();
                if (pending !== request || document.hidden) return;
                if (![22, 23].includes(data.port) || typeof data.password !== 'string' || !data.password) throw new Error();

                get('port').textContent = String(data.port);
                get('command').textContent = 'sftp -P ' + data.port + ' ' + get('user').textContent + '@' + get('host').textContent;
                if (data.webdav === true) get('link').href = 'https://' + get('host').textContent;
                else get('link').removeAttribute('href');
                get('dav').hidden = get('link').hidden = data.webdav !== true;
                get('details').hidden = false;
                secret.textContent = data.password;
                button.textContent = button.dataset.hide;
                button.setAttribute('aria-expanded', 'true');
                timer = setTimeout(hide, 30000);
            } catch {
                if (pending === request) {
                    hide();
                    get('error').hidden = false;
                }
            } finally {
                if (pending === request) {
                    pending = null;
                    button.disabled = false;
                    if (!secret.textContent) hide();
                }
            }
        });
        document.addEventListener('visibilitychange', () => { if (document.hidden) hide(); });
        window.addEventListener('pagehide', hide);
    });
})();
