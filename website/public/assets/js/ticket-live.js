/* Update a visible customer thread, without replacing drafts or file inputs. */
(() => {
    'use strict';
    const thread = document.querySelector('[data-ticket-thread]');
    if (!thread) return;
    const url = new URL(thread.dataset.updatesUrl, location.origin);
    if (url.origin !== location.origin) return;
    let cursor = thread.dataset.lastId || '0';
    let running = false;
    let stopped = false;
    let timer;
    let delay = 20000;
    const status = document.querySelector('[data-ticket-status]');
    const live = document.querySelector('[data-ticket-live-status]');

    function schedule() {
        clearTimeout(timer);
        if (!stopped && !document.hidden) timer = setTimeout(refresh, delay);
    }

    async function refresh() {
        clearTimeout(timer);
        if (stopped || running || document.hidden || navigator.onLine === false) return;
        running = true;
        try {
            url.searchParams.set('after', cursor);
            const response = await fetch(url.href, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {'Accept': 'application/json'},
                redirect: 'error',
            });
            if ([401, 403, 404, 419].includes(response.status)) {
                stopped = true;
                return;
            }
            if (!response.ok) {
                delay = response.status === 429 ? 60000 : 30000;
                return;
            }
            const data = await response.json();
            if (!data.ok || typeof data.last_id !== 'string' || !/^\d+$/.test(data.last_id)) return;
            if (data.count > 0 && typeof data.html === 'string' && data.last_id !== cursor) {
                // Same-origin view, escaped by Blade, only visible messages.
                thread.insertAdjacentHTML('beforeend', data.html);
                cursor = data.last_id;
                if (live) live.hidden = false;
            }
            if (status && data.status && ['ok', 'mute', 'warn'].includes(data.status.tone)) {
                status.textContent = data.status.label;
                status.classList.remove('ok', 'mute', 'warn');
                status.classList.add(data.status.tone);
            }
            const close = document.querySelector('[data-ticket-close]');
            const closed = document.querySelector('[data-ticket-closed-note]');
            const hint = document.querySelector('[data-ticket-reopen-hint]');
            if (close) close.hidden = data.closed === true;
            if (closed) closed.hidden = data.closed !== true;
            if (hint) hint.hidden = data.closed !== true;
            delay = data.count === 50 ? 1000 : 20000;
        } catch (_) {
            delay = 30000;
        } finally {
            running = false;
            schedule();
        }
    }

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.addEventListener('message', event => {
            if (event.data?.type === 'servernet-ticket-replied' && event.data.path === thread.dataset.ticketPath) refresh();
        });
    }
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else refresh();
    });
    window.addEventListener('online', refresh);
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
    window.addEventListener('pagehide', () => clearTimeout(timer));
    schedule();
})();
