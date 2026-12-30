// Cache hanya aset statis dan halaman offline. Halaman dinamis tidak disimpan (berisi data akun).
const V = 'jelajah-v4';
const DASAR = ['assets/app.css?v=4', 'assets/app.js?v=4', 'assets/fonts/jakarta.woff2', 'assets/fonts/fraunces.woff2', 'assets/icons/warak.svg', 'offline'];
self.addEventListener('install', e => e.waitUntil(caches.open(V).then(c => c.addAll(DASAR)).then(() => self.skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(k => Promise.all(k.filter(n => n !== V).map(n => caches.delete(n)))).then(() => clients.claim())));
self.addEventListener('fetch', e => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin) return;
  if (r.mode === 'navigate') return e.respondWith(fetch(r).catch(() => caches.match('offline')));
  if (/\/(assets|uploads)\//.test(u.pathname)) e.respondWith(caches.match(r).then(h => h || fetch(r).then(res => { if (res.ok) { const s = res.clone(); caches.open(V).then(c => c.put(r, s)); } return res; })));
});
