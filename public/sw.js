/* Simplify Connect service worker.
   Safety rules (exam day):
   - NEVER cache exam answers, API, auth or any POST / non-GET request.
   - HTML pages: network-first, offline fallback page only.
   - Static assets (icons, KaTeX, brand css/js): cache-first. */
const CACHE = 'simplify-static-v107';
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

// Web Push: exam/results alerts. Payload JSON {title, body, url}.
self.addEventListener('push', event => {
  let data = {};
  try { data = event.data ? event.data.json() : {}; } catch (e) { data = { body: event.data && event.data.text() }; }
  event.waitUntil(self.registration.showNotification(data.title || 'Simplify Connect', {
    body: data.body || 'You have an update.',
    icon: '/icons/icon-192.png?v=3',
    badge: '/icons/icon-192.png?v=3',
    data: { url: data.url || '/mock-tests' },
  }));
});
self.addEventListener('notificationclick', event => {
  event.notification.close();
  const url = (event.notification.data && event.notification.data.url) || '/mock-tests';
  event.waitUntil(clients.matchAll({ type: 'window', includeUncontrolled: true }).then(list => {
    for (const client of list) { if ('focus' in client) { client.navigate(url); return client.focus(); } }
    return clients.openWindow(url);
  }));
});
