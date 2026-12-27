const CACHE_NAME = 'kantordonattour-v1';
const STATIC_ASSETS = [
  '/logoDONATTOUR.PNG',
  '/manifest.webmanifest'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(STATIC_ASSETS)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  // Cache-first for compiled build assets & logo
  if (url.pathname.startsWith('/build/') || url.pathname === '/logoDONATTOUR.PNG') {
    event.respondWith(
      caches.match(request).then((cached) => {
        if (cached) return cached;
        return fetch(request).then((response) => {
          if (response.ok) {
            const copy = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
          }
          return response;
        });
      })
    );
    return;
  }

  // Network-first for HTML pages so auth/CSRF & live data stay fresh
  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() =>
        new Response(
          '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline — KANTORDONATTOUR</title><style>body{font-family:system-ui,sans-serif;background:#f8fafc;color:#18181b;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;text-align:center;padding:24px}.card{background:#fff;border:1px solid #e4e4e7;border-radius:20px;padding:32px;max-width:360px}button{background:#18181b;color:#fff;border:0;padding:10px 18px;border-radius:10px;font-weight:600;cursor:pointer;margin-top:12px}</style></head><body><div class="card"><h2>Anda Sedang Offline</h2><p style="font-size:13px;color:#52525b">Periksa koneksi internet Anda lalu muat ulang halaman.</p><button onclick="location.reload()">Coba Lagi</button></div></body></html>',
          { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        )
      )
    );
  }
});
