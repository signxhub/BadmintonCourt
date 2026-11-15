/* ChapDe service worker
 * - Network-first for pages, falls back to the last cached copy (read-only offline).
 * - Never caches POST / Livewire requests: scores and payments are never final offline.
 * - Shows Web Push notifications.
 */
// Works at the site root or inside a club folder (scope "/clubone/").
const BASE = new URL(self.registration.scope).pathname;
const VERSION = 'chapde-v2|' + BASE;
const OFFLINE_URL = BASE + 'offline';

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(VERSION).then((c) => c.addAll([OFFLINE_URL])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys()
            // Only this copy's old caches (the main site and club folders share one origin).
            .then((keys) => Promise.all(keys.filter((k) => k !== VERSION && (k.split('|')[1] === BASE || (k === 'chapde-v1' && BASE === '/'))).map((k) => caches.delete(k))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (e) => {
    const req = e.request;
    const url = new URL(req.url);
    if (req.method !== 'GET' || url.origin !== location.origin) return;
    if (!url.pathname.startsWith(BASE)) return; // another copy's pages (e.g. a club folder)
    if (url.pathname.startsWith(BASE + 'livewire') || url.pathname.startsWith(BASE + 'feed/')) return;

    // Static build assets: cache-first (file names are content-hashed).
    if (url.pathname.startsWith(BASE + 'build/') || url.pathname.startsWith(BASE + 'icons/')) {
        e.respondWith(
            caches.match(req).then((hit) => hit || fetch(req).then((res) => {
                const copy = res.clone();
                caches.open(VERSION).then((c) => c.put(req, copy));
                return res;
            })),
        );
        return;
    }

    if (req.mode === 'navigate') {
        e.respondWith(
            fetch(req)
                .then((res) => {
                    if (res.ok) {
                        const copy = res.clone();
                        caches.open(VERSION).then((c) => c.put(req, copy));
                    }
                    return res;
                })
                .catch(() => caches.match(req).then((hit) => hit || caches.match(OFFLINE_URL))),
        );
    }
});

self.addEventListener('push', (e) => {
    let d = {};
    try { d = e.data ? e.data.json() : {}; } catch (_) { d = { body: e.data ? e.data.text() : '' }; }
    e.waitUntil(self.registration.showNotification(d.title || 'ChapDe', {
        body: d.body || '',
        tag: d.tag,
        icon: d.icon || BASE + 'icons/icon-192.png',
        badge: BASE + 'icons/badge-96.png',
        vibrate: [200, 80, 200],
        data: { url: d.url || BASE },
    }));
});

self.addEventListener('notificationclick', (e) => {
    e.notification.close();
    const url = new URL(e.notification.data?.url || BASE, self.registration.scope).href;
    e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
        for (const c of list) if (c.url === url && 'focus' in c) return c.focus();
        return self.clients.openWindow(url);
    }));
});
