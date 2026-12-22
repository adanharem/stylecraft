const CACHE_NAME = 'stylecraft-v12';
const STATIC_ASSETS = [
    '/favicon.ico',
    '/static/css/style.css',
    '/static/css/controls.css',
    '/static/js/main.js',
    '/static/js/shirt3d.js',
    '/static/js/luxury.js',
    '/static/js/magic.js',
    '/static/img/logo-ui.webp',
    '/static/img/icon-32.png',
    '/static/img/icon-192.png'
];

self.addEventListener('install', event => {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE_NAME).then(cache => {
            return Promise.allSettled(STATIC_ASSETS.map(url => cache.add(url)));
        })
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys().then(cacheNames =>
            Promise.all(
                cacheNames.map(cacheName => {
                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }
                })
            )
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Nunca cachear endpoints API ni páginas PHP dinámicas con sesiones/carritos (Network-Only / Network-First)
    if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/admin/') || url.pathname.endsWith('.php') || url.pathname === '/') {
        return;
    }

    // Cache-First con actualización en segundo plano únicamente para estáticos (/static/)
    if (url.pathname.startsWith('/static/')) {
        event.respondWith(
            caches.match(req).then(cached => {
                const networkFetch = fetch(req).then(res => {
                    if (res && res.status === 200) {
                        const copy = res.clone();
                        caches.open(CACHE_NAME).then(cache => cache.put(req, copy));
                    }
                    return res;
                }).catch(() => cached);
                return cached || networkFetch;
            })
        );
    }
});
