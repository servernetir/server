/* ServerNet console: push and notification clicks only. No fetch/cache handler. */
'use strict';

const ticketPath = /^\/(?:fa\/|en\/|tr\/|ru\/|az\/|fr\/|ar\/)?account\/tickets\/[1-9][0-9]*$/;
const testPath = /^\/(?:en\/|tr\/|ru\/|az\/|fr\/|ar\/)?account\/notifications$/;
const eventTag = /^sn-ticket-reply-[1-9][0-9]*$/;
const locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

function approvedPath(path, test = false) {
    return typeof path === 'string' && (ticketPath.test(path) || (test && testPath.test(path))) ? path : null;
}

self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));

self.addEventListener('push', event => {
    event.waitUntil((async () => {
        let data;
        try {
            data = event.data && event.data.json();
        } catch (_) {
            return;
        }
        if (!data || data.version !== 1 || data.event !== 'ticket_reply' ||
            !approvedPath(data.path) || typeof data.tag !== 'string' || !eventTag.test(data.tag) ||
            typeof data.title !== 'string' || typeof data.body !== 'string' ||
            data.title.length > 120 || data.body.length > 350 || !locales.includes(data.locale)) {
            return;
        }

        // A retry keeps the same tag: replace the visible notification without
        // re-alerting. Safari requires a visible notification for each push.
        await self.registration.showNotification(data.title, {
            body: data.body,
            icon: '/assets/img/servernet-push-192.png',
            tag: data.tag,
            renotify: false,
            lang: data.locale,
            dir: ['fa', 'ar'].includes(data.locale) ? 'rtl' : 'ltr',
            data: {path: data.path},
        });

        // Refresh the existing foreground thread without replacing its form.
        const windows = await self.clients.matchAll({type: 'window', includeUncontrolled: true});
        for (const client of windows) {
            const url = new URL(client.url);
            if (url.origin === self.location.origin && url.pathname === data.path) {
                client.postMessage({type: 'servernet-ticket-replied', path: data.path});
            }
        }
    })());
});

self.addEventListener('notificationclick', event => {
    event.notification.close();
    const path = approvedPath(event.notification.data && event.notification.data.path, true);
    if (!path) return;

    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({type: 'window', includeUncontrolled: true});
        for (const client of windows) {
            const url = new URL(client.url);
            if (url.origin === self.location.origin && url.pathname === path && 'focus' in client) {
                await client.focus();
                return;
            }
        }
        // A same-origin, authenticated customer route. No arbitrary navigation.
        await self.clients.openWindow(new URL(path, self.location.origin).href);
    })());
});
