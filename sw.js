// sw.js — bounded static-asset cache for same-origin assets only.
// HTML/PHP pages are NEVER cached: a cached page could replay stale markup or
// an old language switcher. Cross-origin responses (Unsplash, flagcdn, fonts)
// are never stored, so Cache Storage cannot grow without limit.
const CACHE_NAME = 'skyweb-shell-v9';
const MAX_CACHE_ENTRIES = 80;
const ASSETS_TO_CACHE = [
  './manifest.json',
  './assets/css/sky.css',
  './assets/js/main.js',
  './assets/js/auth-ajax.js',
  './assets/js/sky-i18n.js'
];

function trimCache(cache) {
  return cache.keys().then((keys) => {
    if (keys.length <= MAX_CACHE_ENTRIES) return;
    return Promise.all(
      keys.slice(0, keys.length - MAX_CACHE_ENTRIES).map((req) => cache.delete(req))
    );
  });
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(ASSETS_TO_CACHE))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.map((key) => (key !== CACHE_NAME ? caches.delete(key) : Promise.resolve(false)))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET') return;

  let url;
  try { url = new URL(request.url); } catch (e) { return; }

  // Only cache same-origin static assets under /assets/ (and the root icon).
  if (url.origin !== self.location.origin) return;
  if (!/\/(?:assets|icon\.svg)(?:\/|$)/.test(url.pathname)) return;

  // Never intercept documents or PHP endpoints.
  const acceptsHtml = (request.headers.get('accept') || '').indexOf('text/html') !== -1;
  if (request.mode === 'navigate' || acceptsHtml || /\.php(?:[?#]|$)/.test(url.pathname)) {
    return;
  }

  event.respondWith(
    caches.open(CACHE_NAME).then((cache) =>
      cache.match(request).then((cached) => {
        const network = fetch(request)
          .then((response) => {
            if (response && response.status === 200 && response.type === 'basic') {
              const copy = response.clone();
              cache.put(request, copy).then(() => trimCache(cache)).catch(() => {});
            }
            return response;
          })
          .catch(() => cached || Response.error());
        return cached || network;
      })
    )
  );
});
