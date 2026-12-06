// Service worker sederhana: halaman = network-first (data selalu segar, cadangan dari cache saat offline), aset statis = cache-first.
const V = 'bk-v3';
self.addEventListener('install', (e) => e.waitUntil(
  caches.open(V).then((c) => c.addAll(['/offline.html', '/manifest.webmanifest', '/img/icons/icon-192.png', '/img/icons/icon-512.png'])).then(() => self.skipWaiting())
));
self.addEventListener('activate', (e) => e.waitUntil(
  caches.keys().then((k) => Promise.all(k.filter((x) => x !== V).map((x) => caches.delete(x)))).then(() => self.clients.claim())
));
self.addEventListener('fetch', (e) => {
  const r = e.request;
  if (r.method !== 'GET') return;
  const u = new URL(r.url);
  if (u.origin !== location.origin) return;
  if (r.mode === 'navigate') {
    e.respondWith(fetch(r).then((res) => {
      // Simpan salinan halaman agar form belanja tetap bisa dibuka saat offline.
      if (res.ok && !u.pathname.startsWith('/login')) {
        const cp = res.clone();
        caches.open(V).then((c) => c.put(r, cp));
      }
      return res;
    }).catch(() => caches.match(r).then((m) => m || caches.match('/offline.html'))));
    return;
  }
  if (u.pathname.startsWith('/build/') || u.pathname.startsWith('/img/icons/')) {
    e.respondWith(caches.match(r).then((m) => m || fetch(r).then((res) => {
      if (res.ok) { const cp = res.clone(); caches.open(V).then((c) => c.put(r, cp)); }
      return res;
    })));
  }
});
