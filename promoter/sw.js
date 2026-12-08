/* Service worker dell'App Promoter: kit e vetrine demo disponibili anche senza connessione */
var V = 'nup-pro-6', KIT = 'nup-pro-kit', SHELL = ['./', 'app.css', 'app.js', 'manifest.webmanifest', '/assets/img/icon.svg', '/assets/fonts/poppins-latin-400-normal.woff2', '/assets/fonts/poppins-latin-600-normal.woff2', '/assets/fonts/poppins-latin-700-normal.woff2', '/assets/fonts/poppins-latin-800-normal.woff2'];

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(V).then(function (c) { return Promise.all(SHELL.map(function (u) { return c.add(u).catch(function () {}); })); }).then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (k) { return Promise.all(k.filter(function (n) { return n !== V && n !== KIT; }).map(function (n) { return caches.delete(n); })); }).then(function () { return self.clients.claim(); }));
});

// Dall'app: scarica in anticipo kit e demo (dopo l'accesso); all'uscita cancella i file riservati
self.addEventListener('message', function (e) {
  var d = e.data || {};
  if (d.esci) { caches.delete(KIT); caches.open(V).then(function (c) { c.delete('./'); }); return; }
  if (!d.precache) return;
  e.waitUntil(caches.open(KIT).then(function (c) {
    var ok = 0;
    return Promise.all(d.precache.map(function (u) {
      return c.match(u).then(function (h) {
        if (h) { ok++; return; }
        return fetch(u, { credentials: 'same-origin' }).then(function (r) { if (r.ok) { ok++; return c.put(u, r); } }).catch(function () {});
      });
    })).then(function () { if (e.source) e.source.postMessage({ cache: { ok: ok, tot: d.precache.length } }); });
  }));
});

self.addEventListener('fetch', function (e) {
  var r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin) return;
  var p = u.pathname;
  // file del kit: dalla cache, poi rete
  if (p.endsWith('/promoter/api.php') && u.searchParams.get('a') === 'kit') {
    e.respondWith(caches.open(KIT).then(function (c) { return c.match(r).then(function (h) { return h || fetch(r).then(function (res) { if (res.ok) c.put(r, res.clone()); return res; }); }); }));
    return;
  }
  if (p.endsWith('/promoter/api.php') && u.searchParams.get('a') === 'rubrica') { // rubrica: rete, altrimenti l'ultima copia salvata
    e.respondWith(caches.open(KIT).then(function (c) { return fetch(r).then(function (res) { if (res.ok) c.put(r, res.clone()); return res; }).catch(function () { return c.match(r); }); }));
    return;
  }
  if (p.endsWith('/promoter/api.php')) return; // chat e ricerca: sempre in rete
  // risorse statiche (css, js, font, foto delle demo): cache e aggiornamento in background
  if (/^\/(assets|uploads\/demo)\//.test(p) || /\/promoter\/(app\.(css|js))$/.test(p)) {
    e.respondWith(caches.open(V).then(function (c) {
      return c.match(r).then(function (h) {
        var net = fetch(r).then(function (res) { if (res.ok) c.put(r, res.clone()); return res; }).catch(function () { return h; });
        return h || net;
      });
    }));
    return;
  }
  // pagine dell'app e demo: prima la rete, se manca la connessione l'ultima copia salvata
  if (r.mode === 'navigate' || /\/promoter\/demo(-home)?\.php$/.test(p) || p.endsWith('/promoter/')) {
    e.respondWith(fetch(r).then(function (res) {
      if (res.ok && (/\/promoter\/demo(-home)?\.php$/.test(p) || p.endsWith('/promoter/'))) { var cp = res.clone(); caches.open(/demo/.test(p) ? KIT : V).then(function (c) { c.put(r, cp); }); }
      return res;
    }).catch(function () {
      return caches.match(r, { ignoreVary: true }).then(function (h) { return h || caches.match('./'); });
    }));
  }
});
