const CACHE_NAME = 'novavision-v1';
const ASSETS = [
  '/',
  '/index.php',
  '/views/products_list.php',
  '/components/css/style.css',
  '/components/img/product-1.jpg',
  '/components/img/icons/logo-192.png',
  '/components/img/icons/logo-512.png',
  '/manifest.webmanifest',
  '/offline.html'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(cache => cache.addAll(ASSETS)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys => Promise.all(keys.map(k => {
      if (k !== CACHE_NAME) return caches.delete(k);
    }))).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  const req = event.request;
  const url = new URL(req.url);

  // navigation requests -> respond with network-first then fallback to offline page
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).then(res => {
        const copy = res.clone();
        caches.open(CACHE_NAME).then(cache => cache.put(req, copy));
        return res;
      }).catch(() => caches.match('/offline.html'))
    );
    return;
  }

  // images and other resources -> cache-first
  event.respondWith(
    caches.match(req).then(cached => cached || fetch(req).then(res => { caches.open(CACHE_NAME).then(c => c.put(req, res.clone())); return res; }).catch(() => {
      // fallback image
      if (req.destination === 'image') return caches.match('/components/img/product-1.jpg');
    }))
  );
});
