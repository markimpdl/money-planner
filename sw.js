/* =============================================================
   OrtoFin — service worker
   Shell (CSS, JS, marca, ícones, fontes): stale-while-revalidate.
   Páginas: sempre da rede; sem rede, mostra /offline.html.
   Páginas com dados financeiros NÃO são guardadas em cache.
   ============================================================= */
const VERSION = 'ortofin-v1';
const SHELL = [
  'offline.html',
  'assets/css/ortofin.css',
  'assets/js/app.js',
  'assets/brand/wordmark-light.png',
  'assets/brand/wordmark-dark.png',
  'assets/brand/mark-light.png',
  'assets/brand/mark-dark.png',
  'assets/pwa/icon-192.png',
  'assets/pwa/favicon-32.png'
];
const scopeUrl = new URL(self.registration.scope);

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(VERSION)
      .then((c) => c.addAll(SHELL.map((p) => new URL(p, scopeUrl).toString())))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

function isShell(url) {
  if (url.origin === 'https://fonts.googleapis.com' || url.origin === 'https://fonts.gstatic.com') return true;
  return url.origin === scopeUrl.origin && /\/assets\/(css|js|brand|pwa)\//.test(url.pathname);
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);

  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match(new URL('offline.html', scopeUrl).toString()))
    );
    return;
  }

  if (isShell(url)) {
    // Ignora o ?v= na chave do cache: a revalidação traz a versão nova.
    event.respondWith(
      caches.open(VERSION).then((cache) =>
        cache.match(req, { ignoreSearch: true }).then((hit) => {
          const net = fetch(req).then((res) => {
            if (res && (res.ok || res.type === 'opaque')) cache.put(req, res.clone());
            return res;
          }).catch(() => hit);
          return hit || net;
        })
      )
    );
  }
});

// Fila offline do Orto: a página registra 'orto-queue' quando guarda um
// lançamento sem rede; aqui só avisamos as abas para reenviarem.
self.addEventListener('sync', (event) => {
  if (event.tag !== 'orto-queue') return;
  event.waitUntil(
    self.clients.matchAll({ type: 'window' }).then((clients) => {
      clients.forEach((c) => c.postMessage({ type: 'orto-flush' }));
    })
  );
});
