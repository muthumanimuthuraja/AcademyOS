/* Simplify Connect service worker.
   Safety rules (exam day):
   - NEVER cache exam answers, API, auth or any POST / non-GET request.
   - HTML pages: network-first, offline fallback page only.
   - Static assets (icons, KaTeX, brand css/js): cache-first. */
const CACHE = 'simplify-static-v3';
const STATIC_ASSETS = [
  '/offline.html',
  '/manifest.webmanifest',
  '/icons/icon-192.png?v=3',
  '/icons/icon-512.png?v=3',
  '/icons/icon-maskable-512.png?v=3',
  '/icons/logo-splash.png?v=3',
  '/vendor/katex/katex-swap.min.css',
  '/vendor/katex/katex.min.js',
  '/vendor/katex/contrib/auto-render.min.js',
];

self.addEventListener('install', event => {
  event.waitUntil(caches.open(CACHE).then(cache => cache.addAll(STATIC_ASSETS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys()
      .then(keys => Promise.all(keys.filter(key => key !== CACHE).map(key => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

function isStaticAsset(url) {
  return url.pathname.startsWith('/icons/')
    || url.pathname.startsWith('/vendor/')
    || url.pathname.startsWith('/brand/')
    || /\.(?:css|js|png|webp|woff2|svg|ico)$/.test(url.pathname);
}

self.addEventListener('fetch', event => {
  const { request } = event;
  // Never touch writes: answer saves, submits, logins, proofread actions.
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Never cache exam console, attempt, result data, API or auth pages.
  if (/^\/(jee|neet|mock-tests|my-results|login|logout|session|t)\b/.test(url.pathname)
      && !isStaticAsset(url)) {
    if (request.mode === 'navigate') {
      event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
    }
    return;
  }

  if (isStaticAsset(url)) {
    event.respondWith(
      caches.match(request).then(cached => cached || fetch(request).then(response => {
        if (response.ok) {
          const copy = response.clone();
          caches.open(CACHE).then(cache => cache.put(request, copy));
        }
        return response;
      }))
    );
    return;
  }

  // Everything else (HTML): network-first, offline shell as fallback.
  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
  }
});
