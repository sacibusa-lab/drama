/* ViralStories AI — service worker (PWA shell).
 * - Static assets (hashed build output, icons, fonts, images) are cached.
 * - HTML navigations are always network-first: pages can contain a user's
 *   session/CSRF token, so they are never cached; when offline we show
 *   /offline.html instead.
 * - Dynamic endpoints (API, payments, video streams, admin) are never cached.
 */
const CACHE = 'viralstories-v2';
const OFFLINE_URL = '/offline.html';
const PRECACHE = [
  OFFLINE_URL,
  '/pwa/icon-192.png',
  '/pwa/icon-512.png',
  '/pwa/maskable-192.png',
  '/pwa/maskable-512.png',
  '/pwa/apple-touch-icon.png',
  '/pwa/favicon-32.png',
];

const NEVER_CACHE = [
  '/api/',
  '/admin',
  '/dashboard',
  '/login',
  '/register',
  '/logout',
  '/password',
  '/video-stream',
  '/wallet/pay',
  '/payments/',
  '/my-account',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches
      .open(CACHE)
      .then((cache) => cache.addAll(PRECACHE))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
      .then(() => self.clients.claim())
  );
});

function isNeverCached(url) {
  return NEVER_CACHE.some((path) => url.pathname === path || url.pathname.startsWith(path));
}

function cacheable(url, response) {
  if (!response || !response.ok) return false;
  if (response.type !== 'basic' && response.type !== 'cors') return false;
  return response.type !== 'basic' || !isNeverCached(url);
}

async function cacheFirst(request, url) {
  const cache = await caches.open(CACHE);
  const cached = await cache.match(request);
  if (cached) return cached;
  const response = await fetch(request);
  if (cacheable(url, response)) cache.put(request, response.clone());
  return response;
}

async function staleWhileRevalidate(request, url) {
  const cache = await caches.open(CACHE);
  const cached = await cache.match(request);
  const network = fetch(request)
    .then((response) => {
      if (cacheable(url, response)) cache.put(request, response.clone());
      return response;
    })
    .catch(() => cached);
  return cached || network;
}

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);

  // Never intercept dynamic/secure endpoints or cross-origin requests (except web fonts).
  if (url.origin !== self.location.origin) {
    if (url.hostname === 'fonts.gstatic.com' || url.hostname === 'fonts.googleapis.com') {
      event.respondWith(cacheFirst(request, url));
    }
    return;
  }
  if (isNeverCached(url)) return;

  // Navigations: network first, offline page when the network fails.
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(async () => {
        const cache = await caches.open(CACHE);
        return (await cache.match(OFFLINE_URL)) || Response.error();
      })
    );
    return;
  }

  // Immutable build output, icons, scripts and images: cache first.
  if (/^\/(build|pwa|js|img|images)\//.test(url.pathname)) {
    event.respondWith(cacheFirst(request, url));
    return;
  }

  // Uploaded media (posters, settings logos): serve cached copy, refresh in the background.
  if (/^\/(storage|uploads)\//.test(url.pathname)) {
    event.respondWith(staleWhileRevalidate(request, url));
  }
});

self.addEventListener('message', (event) => {
  if (event.data === 'skipWaiting') self.skipWaiting();
});

// Web push: the server sends { title, body, url, icon }.
self.addEventListener('push', (event) => {
  let payload = {};
  try {
    payload = event.data ? event.data.json() : {};
  } catch (error) {
    payload = { body: event.data ? event.data.text() : '' };
  }
  const title = payload.title || 'ViralStories';
  const options = {
    body: payload.body || '',
    icon: payload.icon || '/pwa/icon-192.png',
    badge: '/pwa/favicon-32.png',
    data: { url: payload.url || '/' },
    tag: payload.tag || undefined,
    renotify: Boolean(payload.tag),
  };
  event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const target = (event.notification.data && event.notification.data.url) || '/';
  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if ('focus' in client) {
          client.navigate(target).catch(() => {});
          return client.focus();
        }
      }
      return self.clients.openWindow(target);
    })
  );
});
