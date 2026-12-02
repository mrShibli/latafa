/* Latafa Admin service worker — caches shell assets only, never admin HTML/data. */
const CACHE = 'latafa-admin-shell-v1';
const PRECACHE = [
    '/admin/offline.html',
    '/admin/manifest.webmanifest',
    '/admin/icons/icon-192.png',
    '/admin/icons/icon-512.png',
    '/admin/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key)))
        ).then(() => self.clients.claim())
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

    // Never cache Livewire/Filament application documents or API-ish paths.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/admin/offline.html'))
        );
        return;
    }

    const isShell =
        url.pathname.startsWith('/admin/icons/') ||
        url.pathname === '/admin/manifest.webmanifest' ||
        url.pathname === '/admin/offline.html' ||
        url.pathname.startsWith('/build/') ||
        url.pathname.startsWith('/fonts/');

    if (!isShell) {
        return;
    }

    event.respondWith(
        caches.match(request).then((cached) => {
            const fetchPromise = fetch(request)
                .then((response) => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(CACHE).then((cache) => cache.put(request, clone));
                    }
                    return response;
                })
                .catch(() => cached);

            return cached || fetchPromise;
        })
    );
});
