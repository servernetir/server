/* Synthetic service worker and permission states. Never contacts a push broker. */
const {test} = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const {webcrypto, createHash} = require('node:crypto');
const {TextEncoder} = require('node:util');

const root = path.resolve(__dirname, '../..');
const clientScript = fs.readFileSync(path.join(root, 'public/assets/js/browser-push.js'), 'utf8');
const workerScript = fs.readFileSync(path.join(root, 'public/servernet-push-sw.js'), 'utf8');

const delay = ms => new Promise(resolve => setTimeout(resolve, ms));

async function waitForState(fixture, expected) {
    // The endpoint digest can finish after any number of event-loop turns.
    const deadline = performance.now() + 2000;
    while (fixture.current() !== expected && performance.now() < deadline) {
        await delay(5);
    }
    assert.equal(fixture.current(), expected, 'browser push UI did not reach the expected state');
}

function element(dataset = {}) {
    const listeners = {};
    return {
        hidden: true, dataset, textContent: '',
        addEventListener(name, fn) { listeners[name] = fn; },
        click() { return listeners.click?.(); },
    };
}

function client(options = {}) {
    const mode = options.mode || 'offer';
    const origin = 'https://console.servernet.cloud';
    const endpoint = 'https://fcm.googleapis.com/fcm/send/synthetic';
    const calls = [];
    const elements = Object.fromEntries(['enable', 'reset', 'later', 'test', 'disable', 'disable-all'].map(name => [name, element()]));
    const states = ['loading','inactive','active','blocked','ios','unsupported','busy','error','conflict','limit','test'].map(name => element({pushState: name}));
    const count = element();
    count.querySelector = () => count;
    const card = element({
        mode, statusUrl: '/account/browser-push/status', subscribeUrl: '/account/browser-push/subscribe',
        disableUrl: '/account/browser-push/device', disableAllUrl: '/account/browser-push/all',
        publicKey: Buffer.from([4, ...Array(64).fill(9)]).toString('base64url'), csrf: 'fixture',
        confirmAll: 'Confirm',
    });
    card.hidden = mode === 'offer';
    card.querySelectorAll = () => states;
    card.querySelector = selector => {
        if (selector === '[data-push-device-count]') return mode === 'settings' ? count : null;
        const name = selector.replace('[data-push-', '').replace(']', '');
        if (mode === 'offer' && ['test', 'disable', 'disable-all'].includes(name)) return null;
        if (mode === 'settings' && name === 'later') return null;
        return elements[name];
    };
    const sub = {
        endpoint,
        toJSON: () => ({endpoint, keys: {p256dh: 'fixture', auth: 'fixture'}}),
        unsubscribe: async () => { calls.push({type: 'unsubscribe'}); return true; },
    };
    const notification = {permission: options.permission || 'default'};
    const registration = {
        active: {scriptURL: origin + (options.conflict ? '/another-worker.js' : '/servernet-push-sw.js')},
        pushManager: {
            getSubscription: async () => options.local ? sub : null,
            subscribe: () => {
                calls.push({type: 'subscribe'});
                notification.permission = 'granted';
                return Promise.resolve(sub);
            },
        },
        showNotification: async () => calls.push({type: 'local-display'}),
    };
    const serviceWorker = {
        getRegistration: async () => options.conflict ? registration : undefined,
        register: async () => { calls.push({type: 'register'}); return registration; },
        ready: Promise.resolve(registration),
    };
    const map = new Map();
    if (options.deferred) map.set('servernet.browser-push.defer-until', String(Date.now() + 60000));
    const status = options.active ? {ok: true, active: true, devices: 1, fingerprint: createHash('sha256').update(endpoint).digest('hex')} :
        {ok: true, active: false, devices: 0, fingerprint: null};
    const location = {origin, pathname: '/account/notifications'};
    const context = {
        window: {
            isSecureContext: true, PushManager: function () {}, Notification: notification,
            matchMedia: () => ({matches: false}), confirm: () => options.confirm !== false,
            localStorage: {getItem: k => map.get(k), setItem: (k,v) => map.set(k,v), removeItem: k => map.delete(k)},
        },
        navigator: {serviceWorker, userAgent: options.ios ? 'iPhone' : 'Chromium', platform: 'Linux'},
        Notification: notification, location,
        crypto: options.delayDigest ? {subtle: {digest: async (...args) => {
            await delay(25);
            return webcrypto.subtle.digest(...args);
        }}} : webcrypto,
        TextEncoder, URL, Uint8Array, atob, setTimeout, clearTimeout,
        document: {querySelectorAll: () => [card]},
        fetch: async (url, args) => {
            const parsed = new URL(url);
            calls.push({type: 'fetch', path: parsed.pathname, method: args.method, body: args.body && JSON.parse(args.body), headers: args.headers});
            const body = args.method === 'GET' ? status : args.method === 'DELETE'
                ? {ok: true, active: false, devices: 0}
                : {ok: true, active: true, devices: 1, fingerprint: status.fingerprint};
            return {ok: true, json: async () => body};
        },
    };
    vm.runInNewContext(clientScript, context);
    return {card, elements, states, calls, map, current: () => states.find(s => !s.hidden)?.dataset.pushState};
}

test('offer prepares a worker without permission, then subscribes immediately inside the click', async () => {
    const c = client();
    await waitForState(c, 'inactive');
    assert.equal(c.card.hidden, false);
    assert.equal(c.current(), 'inactive');
    assert.equal(c.calls.some(x => x.type === 'subscribe'), false);
    c.elements.enable.click();
    assert.equal(c.calls.filter(x => x.type === 'subscribe').length, 1, 'gesture invokes subscribe without awaiting a request');
    await waitForState(c, 'active');
    const post = c.calls.find(x => x.method === 'POST');
    assert.equal(post.body.consent, true);
    assert.equal(post.body.category, 'ticket_reply');
    assert.equal(post.headers['X-CSRF-TOKEN'], 'fixture');
    assert.equal(c.current(), 'active');
    assert.equal(c.card.hidden, false);
});

test('snooze, denied permission and existing active device do not repeatedly prompt', async () => {
    const c = client();
    await waitForState(c, 'inactive');
    c.elements.later.click();
    assert.equal(c.card.hidden, true);
    assert.ok(Number(c.map.get('servernet.browser-push.defer-until')) > Date.now());
    const deferred = client({deferred: true});
    assert.equal(deferred.card.hidden, true);
    assert.equal(deferred.calls.length, 0);
    for (const [options, state] of [[{permission: 'denied'}, 'blocked'],
        [{active: true, permission: 'granted', local: true}, 'active']]) {
        const hidden = client(options);
        await waitForState(hidden, state);
        assert.equal(hidden.card.hidden, true);
        assert.equal(hidden.calls.some(x => x.type === 'subscribe'), false);
    }
});

test('iOS tab shows install guidance, not an automatic subscription', async () => {
    const c = client({ios: true});
    await waitForState(c, 'ios');
    assert.equal(c.card.hidden, false);
    assert.equal(c.current(), 'ios');
    assert.equal(c.elements.enable.hidden, true);
    assert.equal(c.calls.some(x => x.type === 'subscribe' || x.type === 'register'), false);
});

test('does not replace an unrelated service worker and all-device opt-out requires confirmation', async () => {
    const conflict = client({mode: 'settings', conflict: true});
    await waitForState(conflict, 'error');
    assert.equal(conflict.current(), 'error');
    assert.equal(conflict.calls.some(x => x.type === 'register'), false);
    const settings = client({mode: 'settings', active: true, local: true, permission: 'granted',
        confirm: false, delayDigest: true});
    await waitForState(settings, 'active');
    assert.equal(settings.current(), 'active');
    settings.elements['disable-all'].click();
    assert.equal(settings.calls.some(x => x.method === 'DELETE'), false);
    settings.elements.disable.click();
    await waitForState(settings, 'inactive');
    assert.equal(settings.calls.find(x => x.method === 'DELETE').path, '/account/browser-push/device');
    assert.equal(settings.calls.some(x => x.type === 'unsubscribe'), true);
    assert.equal(settings.current(), 'inactive');
});

function worker(clients = []) {
    const events = new Map();
    const notifications = [], opens = [];
    const self = {
        location: {origin: 'https://console.servernet.cloud'},
        registration: {showNotification: async (title, options) => notifications.push({title, options})},
        clients: {matchAll: async () => clients, openWindow: async url => opens.push(url)},
        addEventListener: (event, handler) => events.set(event, handler), skipWaiting: async () => {},
    };
    vm.runInNewContext(workerScript, {self, URL});
    async function emit(event, data) {
        let pending;
        events.get(event)({...data, waitUntil(promise) { pending = promise; }});
        await pending;
    }
    return {events, notifications, opens, emit};
}

test('worker displays localized ticket notification, uses stable tag and focuses exact console tab', async () => {
    let messages = 0, focused = 0, closed = 0;
    const w = worker([{
        url: 'https://console.servernet.cloud/en/account/tickets/17',
        postMessage() { messages++; }, focus: async () => { focused++; },
    }]);
    const data = {version: 1, event: 'ticket_reply', tag: 'sn-ticket-reply-22', title: 'ServerNet | Support',
        body: 'A new reply', path: '/en/account/tickets/17', locale: 'en'};
    await w.emit('push', {data: {json: () => data}});
    assert.equal(w.notifications.length, 1);
    assert.equal(w.notifications[0].options.tag, data.tag);
    assert.equal(w.notifications[0].options.renotify, false);
    assert.equal(messages, 1);
    await w.emit('notificationclick', {notification: {data: {path: data.path}, close() { closed++; }}});
    assert.equal(focused, 1); assert.equal(closed, 1); assert.equal(w.opens.length, 0);
    assert.equal(w.events.has('fetch'), false);
});

test('worker ignores invalid navigation and only opens owned console route for valid notification', async () => {
    const w = worker();
    await w.emit('notificationclick', {notification: {data: {path: 'https://example.invalid/'}, close(){}}});
    assert.equal(w.opens.length, 0);
    await w.emit('notificationclick', {notification: {data: {path: '/tr/account/tickets/42'}, close(){}}});
    assert.equal(w.opens[0], 'https://console.servernet.cloud/tr/account/tickets/42');
    await w.emit('push', {data: {json: () => ({version: 1, event: 'not_supported'})}});
    assert.equal(w.notifications.length, 0);
});
