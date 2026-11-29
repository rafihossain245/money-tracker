// Only the offline notice is cached. Pages carry private balances, so they are
// always fetched live and never stored on the device by this worker.
const CACHE = 'mt-offline-v1';
const OFFLINE = @js(route('pwa.offline'));

self.addEventListener('install', event => {
    event.waitUntil(caches.open(CACHE).then(cache => cache.add(OFFLINE)));
    self.skipWaiting();
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys()
            .then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    if (event.request.mode !== 'navigate') return;

    event.respondWith(fetch(event.request).catch(() => caches.match(OFFLINE)));
});
