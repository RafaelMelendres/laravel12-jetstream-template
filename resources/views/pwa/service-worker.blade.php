{{-- Service worker scaffold for the Wallet Core PWA.
     Strategy: stale-while-revalidate for app shell (resources/js, resources/css,
     /manifest.webmanifest, dashboard HTML). Offline transaction queue using
     IndexedDB is V1.1 (see RISKS.md G9 / spec edge case "PWA offline behavior").

     Served by App\Services\Pwa\ManifestRenderer + route in routes/web.php. --}}
const APP_VERSION = '{{ config('pwa.version', '1.0.0') }}';
const CACHE_NAME = `wallet-core-${APP_VERSION}`;
const PRECACHE = @json(config('pwa.precache', []));
const STRATEGY = '{{ config('pwa.cache_strategy', 'stale-while-revalidate') }}';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') {
        return; /* Mutations go straight to network — never cache POST etc. */
    }
    if (STRATEGY === 'stale-while-revalidate') {
        event.respondWith(staleWhileRevalidate(event.request));
    }
});

async function staleWhileRevalidate(request) {
    const cache = await caches.open(CACHE_NAME);
    const cached = await cache.match(request);
    const networkPromise = fetch(request)
        .then((response) => {
            if (response.ok) {
                cache.put(request, response.clone());
            }
            return response;
        })
        .catch(() => cached);

    return cached || networkPromise;
}
