/* Explicit, device-scoped browser notification consent. No automatic permission prompt. */
(() => {
    'use strict';
    const deferKey = 'servernet.browser-push.defer-until';
    const snooze = 30 * 24 * 60 * 60 * 1000;
    const workerPath = '/servernet-push-sw.js';

    const pushSupported = () => window.isSecureContext && 'serviceWorker' in navigator &&
        'PushManager' in window && 'Notification' in window;
    const iosTab = () => (/iPad|iPhone|iPod/.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) &&
        !navigator.standalone && !window.matchMedia('(display-mode: standalone)').matches;
    const snoozed = () => {
        try { return Number(window.localStorage.getItem(deferKey) || 0) > Date.now(); } catch (_) { return false; }
    };
    function decodeKey(key) {
        const base = key.replace(/-/g, '+').replace(/_/g, '/');
        return Uint8Array.from(atob(base + '='.repeat((4 - base.length % 4) % 4)), ch => ch.charCodeAt(0));
    }
    async function fingerprint(endpoint) {
        const bytes = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(endpoint));
        return Array.from(new Uint8Array(bytes), value => value.toString(16).padStart(2, '0')).join('');
    }
    function isOurWorker(reg) {
        const sw = reg && (reg.active || reg.waiting || reg.installing);
        return sw && new URL(sw.scriptURL).origin === location.origin && new URL(sw.scriptURL).pathname === workerPath;
    }
    async function prepare() {
        // Do not replace an unrelated existing origin-wide worker.
        const old = await navigator.serviceWorker.getRegistration('/');
        if (old && !isOurWorker(old)) throw new Error('worker-conflict');
        const registration = old || await navigator.serviceWorker.register(workerPath, {scope: '/', updateViaCache: 'none'});
        if (registration.active) return registration;
        const ready = await Promise.race([
            navigator.serviceWorker.ready,
            new Promise((_, reject) => setTimeout(() => reject(new Error('worker-timeout')), 8000)),
        ]);
        if (!isOurWorker(ready)) throw new Error('worker-conflict');
        return ready;
    }

    function attach(card) {
        const offer = card.dataset.mode === 'offer';
        const states = card.querySelectorAll('[data-push-state]');
        const enable = card.querySelector('[data-push-enable]');
        const reset = card.querySelector('[data-push-reset]');
        const later = card.querySelector('[data-push-later]');
        const disable = card.querySelector('[data-push-disable]');
        const disableAll = card.querySelector('[data-push-disable-all]');
        const test = card.querySelector('[data-push-test]');
        const count = card.querySelector('[data-push-device-count]');
        let registration = null;
        let localSubscription = null;
        let state = {active: false, devices: 0};
        let sameDevice = false;
        let activatedHere = false;
        let busy = false;

        async function api(url, method = 'GET', body) {
            const target = new URL(url, location.origin);
            if (target.origin !== location.origin) throw new Error('origin');
            const response = await fetch(target.href, {
                method, credentials: 'same-origin', cache: 'no-store', redirect: 'error',
                headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': card.dataset.csrf},
                ...(body === undefined ? {} : {body: JSON.stringify(body)}),
            });
            const result = await response.json();
            if (!response.ok || !result.ok) {
                const error = new Error('browser-push-request');
                error.code = result.code;
                throw error;
            }
            return result;
        }
        function render(name) {
            for (const item of states) item.hidden = item.dataset.pushState !== name;
            enable.hidden = !registration || !['inactive', 'error'].includes(name) ||
                !pushSupported() || Notification.permission === 'denied';
            reset.hidden = !registration || name !== 'conflict';
            if (later) later.hidden = busy || name === 'active' || activatedHere;
            if (test) test.hidden = !sameDevice || busy;
            if (disable) disable.hidden = !state.active || busy;
            if (disableAll) disableAll.hidden = !state.devices || busy;
            if (count) {
                count.hidden = false;
                count.querySelector('b').textContent = String(state.devices || 0);
            }
            card.hidden = offer && !activatedHere && (
                name === 'loading' || name === 'active' || name === 'blocked' ||
                name === 'unsupported' || (name === 'error' && !registration)
            );
        }
        function problem(error) {
            busy = false;
            if (pushSupported() && Notification.permission === 'denied') render('blocked');
            else if (error.code === 'device_limit') render('limit');
            else if (error.code === 'subscription_conflict' || error.name === 'InvalidStateError') render('conflict');
            else render('error');
        }

        async function initialize() {
            if (offer && snoozed()) return;
            try {
                state = await api(card.dataset.statusUrl);
                if (iosTab()) { render('ios'); return; }
                if (!pushSupported()) { render('unsupported'); return; }
                if (Notification.permission === 'denied') {
                    // The browser's revocation is also an opt-out on the server.
                    if (state.active) state = await api(card.dataset.disableUrl, 'DELETE');
                    render('blocked');
                    return;
                }
                registration = await prepare();
                localSubscription = await registration.pushManager.getSubscription();
                sameDevice = state.active && localSubscription !== null && Notification.permission === 'granted'
                    && state.fingerprint === await fingerprint(localSubscription.endpoint);
                render(sameDevice ? 'active' : 'inactive');
            } catch (error) {
                problem(error);
            }
        }

        // IMPORTANT: subscribe() is invoked synchronously inside the click
        // handler (the registration was prepared without requesting permission).
        // Safari, Chrome and Firefox can now show their real permission dialog.
        enable.addEventListener('click', () => {
            if (busy || !registration) return;
            busy = true;
            render('busy');
            let pending;
            try {
                pending = registration.pushManager.subscribe({
                    userVisibleOnly: true, applicationServerKey: decodeKey(card.dataset.publicKey),
                });
            } catch (error) {
                problem(error);
                return;
            }
            Promise.resolve(pending).then(async subscription => {
                localSubscription = subscription;
                state = await api(card.dataset.subscribeUrl, 'POST', {
                    consent: true, category: 'ticket_reply', subscription: subscription.toJSON(),
                });
                sameDevice = state.active === true;
                activatedHere = true;
                busy = false;
                try { window.localStorage.removeItem(deferKey); } catch (_) {}
                render('active');
            }).catch(problem);
        });

        if (later) later.addEventListener('click', () => {
            try { window.localStorage.setItem(deferKey, String(Date.now() + snooze)); } catch (_) {}
            card.hidden = true;
        });

        async function revoke(all = false) {
            if (busy) return;
            busy = true;
            render('busy');
            try {
                // Remove server consent first; the browser can no longer receive
                // new replies even if its local unsubscribe call fails.
                state = await api(all ? card.dataset.disableAllUrl : card.dataset.disableUrl, 'DELETE');
                if (localSubscription) {
                    try { await localSubscription.unsubscribe(); } catch (_) {}
                }
                localSubscription = null;
                sameDevice = false;
                busy = false;
                render(iosTab() ? 'ios' : !pushSupported() ? 'unsupported' :
                    Notification.permission === 'denied' ? 'blocked' : 'inactive');
            } catch (error) { problem(error); }
        }
        reset.addEventListener('click', () => revoke());
        if (disable) disable.addEventListener('click', () => revoke());
        if (disableAll) disableAll.addEventListener('click', () => {
            if (window.confirm(card.dataset.confirmAll)) revoke(true);
        });
        if (test) test.addEventListener('click', async () => {
            if (!sameDevice || busy || !registration) return;
            try {
                // Local display check, explicitly not a server delivery receipt.
                await registration.showNotification(test.dataset.testTitle, {
                    body: test.dataset.testBody,
                    icon: '/assets/img/servernet-push-192.png',
                    tag: 'sn-browser-push-test',
                    data: {path: location.pathname},
                });
                render('test');
            } catch (error) { problem(error); }
        });
        initialize();
    }

    document.querySelectorAll('[data-browser-push]').forEach(attach);
})();
