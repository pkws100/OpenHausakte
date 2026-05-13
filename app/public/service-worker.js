const CACHE_NAME = 'openhausakte-shell-v6';
const APP_SHELL = [
    '/offline.html',
    '/assets/css/app.css',
    '/assets/js/app.js',
    '/assets/js/statistics.js',
    '/assets/vendor/chart.umd.min.js',
    '/manifest.json',
    '/favicon.ico',
    '/assets/icons/icon-16.png',
    '/assets/icons/icon-32.png',
    '/assets/icons/apple-touch-icon-180.png',
    '/assets/icons/icon-192.png',
    '/assets/icons/icon-512.png',
    '/assets/icons/icon-maskable-512.png',
    '/assets/icons/badge-96.png'
];

const notificationTargetPath = (value) => {
    if (typeof value !== 'string' || !value.startsWith('/') || value.startsWith('//')) {
        return '/maintenance';
    }

    try {
        const url = new URL(value, self.location.origin);

        if (url.origin !== self.location.origin) {
            return '/maintenance';
        }

        return `${url.pathname}${url.search}${url.hash}`;
    } catch (error) {
        return '/maintenance';
    }
};

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(APP_SHELL))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys
                .filter((key) => key.startsWith('openhausakte-') && key !== CACHE_NAME)
                .map((key) => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/offline.html'))
        );
        return;
    }

    if (APP_SHELL.includes(url.pathname)) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    const copy = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                    return response;
                })
                .catch(() => caches.match(request, { ignoreSearch: true })
                    .then((response) => response || caches.match(url.pathname)))
        );
        return;
    }

    event.respondWith(fetch(request));
});

self.addEventListener('push', (event) => {
    let payload = {};

    if (event.data) {
        try {
            payload = event.data.json();
        } catch (error) {
            payload = {
                title: 'OpenHausakte',
                body: event.data.text(),
            };
        }
    }

    const title = typeof payload.title === 'string' && payload.title !== ''
        ? payload.title
        : 'OpenHausakte';
    const options = {
        body: typeof payload.body === 'string' ? payload.body : 'Neue Benachrichtigung',
        icon: '/assets/icons/icon-192.png',
        badge: '/assets/icons/badge-96.png',
        tag: typeof payload.tag === 'string' && payload.tag !== '' ? payload.tag : 'openhausakte-maintenance',
        renotify: true,
        data: {
            url: notificationTargetPath(payload.url),
        },
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = new URL(notificationTargetPath(event.notification.data?.url), self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true })
            .then((clients) => {
                for (const client of clients) {
                    if (client.url === targetUrl && 'focus' in client) {
                        return client.focus();
                    }
                }

                return self.clients.openWindow(targetUrl);
            })
    );
});
