/*
 * Service worker for the admin app (registered on /admin pages only).
 * It only shows phone notifications for new requests: nothing is cached, so the
 * admin panel and website always load fresh from the server.
 */

self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let message = {};

    try {
        message = event.data ? event.data.json() : {};
    } catch {
        message = { body: event.data ? event.data.text() : '' };
    }

    const tasks = [
        self.registration.showNotification(message.title || 'New request', {
            body: message.body || '',
            tag: message.tag || undefined,
            icon: '/images/app/icon-192.png',
            badge: '/images/app/icon-192.png',
            data: { url: message.url || '/admin' },
        }),
    ];

    if (typeof message.badge === 'number' && 'setAppBadge' in self.navigator) {
        tasks.push((message.badge > 0 ? self.navigator.setAppBadge(message.badge) : self.navigator.clearAppBadge()).catch(() => {}));
    }

    event.waitUntil(Promise.all(tasks));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const url = new URL(event.notification.data?.url || '/admin', self.location.origin);

    // Only ever open pages of this website.
    if (url.origin !== self.location.origin) {
        return;
    }

    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });

        for (const client of windows) {
            try {
                await client.focus();
                await client.navigate(url.href);

                return;
            } catch {
                // Not controlled by this worker (e.g. a public page): open a new window instead.
            }
        }

        await self.clients.openWindow(url.href);
    })());
});
