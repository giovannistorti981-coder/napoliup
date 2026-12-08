// NapoliUp – comportamenti lato browser (Leaflet, GSAP e Swiper ospitati in locale)
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // ---- menu mobile
  var burger = $('.burger'), mob = $('#menuMob');
  if (burger && mob) burger.addEventListener('click', function () {
    var open = burger.getAttribute('aria-expanded') === 'true';
    burger.setAttribute('aria-expanded', String(!open)); mob.hidden = open;
  });

  // ---- consenso cookie (Google Analytics solo dopo «Accetta»)
  var CK = 'nup_ck', box = $('#cookie');
  function leggi() { var m = document.cookie.match(/(?:^|; )nup_ck=([01])/); return m ? m[1] : null; }
  function scrivi(v) { document.cookie = CK + '=' + v + '; Max-Age=' + 60 * 60 * 24 * 182 + '; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : ''); }
  function avviaGA() {
    if (!window.GA_ID || window._ga) return; window._ga = 1;
    var s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(window.GA_ID); document.head.appendChild(s);
    window.dataLayer = window.dataLayer || []; window.gtag = function () { dataLayer.push(arguments); };
    gtag('js', new Date()); gtag('config', window.GA_ID, { anonymize_ip: true });
  }
  var scelta = leggi();
  if (scelta === '1') avviaGA();
  if (box && scelta === null && window.GA_ID) box.hidden = false;
  if (box) box.addEventListener('click', function (e) {
    var b = e.target.closest('[data-ck]'); if (!b) return;
    scrivi(b.dataset.ck); box.hidden = true; if (b.dataset.ck === '1') avviaGA();
  });
  document.addEventListener('click', function (e) { if (e.target.closest('[data-cookie-open]')) { e.preventDefault(); if (box) box.hidden = false; } });

  // ---- statistiche anonime dei contatti dalle schede
  var scheda = $('[data-scheda]');
  document.addEventListener('click', function (e) {
    var a = e.target.closest('[data-ev]'); if (!a) return;
    var card = a.closest('[data-id]'); var id = scheda ? scheda.dataset.scheda : (card ? card.dataset.id : '');
    if (!id) return;
    var f = new FormData(); f.append('id', id); f.append('t', a.dataset.ev);
    if (!(navigator.sendBeacon && navigator.sendBeacon('/evento.php', f))) fetch('/evento.php', { method: 'POST', body: f, keepalive: true });
  });

  // ---- condividi
  $$('[data-share]').forEach(function (b) {
    b.addEventListener('click', function () {
      var url = b.dataset.url, t = b.dataset.title;
      if (navigator.share) { navigator.share({ title: t, text: t + ' su NapoliUp', url: url }).catch(function () {}); return; }
      window.open('https://wa.me/?text=' + encodeURIComponent(t + ' su NapoliUp\n' + url), '_blank', 'noopener');
    });
  });

  // ---- galleria foto (lightbox)
  if (window.GALLERIA) {
    var foto = window.GALLERIA, idx = 0, lb;
    function mostra(i) {
      idx = (i + foto.length) % foto.length;
      if (!lb) {
        lb = document.createElement('div'); lb.className = 'lb'; lb.setAttribute('role', 'dialog');
        lb.innerHTML = '<img alt=""><button class="x" aria-label="Chiudi">✕</button><button class="pv" aria-label="Precedente">‹</button><button class="nx" aria-label="Successiva">›</button><span></span>';
        lb.addEventListener('click', function (e) { if (e.target === lb || e.target.classList.contains('x')) chiudi(); else if (e.target.classList.contains('pv')) mostra(idx - 1); else if (e.target.classList.contains('nx')) mostra(idx + 1); });
        document.addEventListener('keydown', function (e) { if (!lb.parentNode) return; if (e.key === 'Escape') chiudi(); if (e.key === 'ArrowLeft') mostra(idx - 1); if (e.key === 'ArrowRight') mostra(idx + 1); });
      }
      $('img', lb).src = foto[idx]; $('span', lb).textContent = (idx + 1) + ' / ' + foto.length;
      $$('.pv,.nx', lb).forEach(function (b) { b.hidden = foto.length < 2; });
      if (!lb.parentNode) document.body.appendChild(lb);
    }
    function chiudi() { lb.remove(); }
    $$('[data-lb]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); mostra(+a.dataset.lb); }); });
  }

  // ---- mappe
  var ICONE = { 'ristoranti': '🍝', 'pizzerie': '🍕', 'bar-caffe': '☕', 'pasticcerie-gelaterie': '🥐', 'street-food': '🍟', 'pub-locali': '🍸', 'alimentari': '🧺', 'shopping': '🛍️', 'bellezza': '💇', 'salute': '🩺', 'hotel': '🛏️', 'cultura': '🎭', 'sport': '🏋️', 'servizi': '🛠️' };
  var COLORI = { 'ristoranti': '#e9573f', 'pizzerie': '#d23f2a', 'bar-caffe': '#8a5a3b', 'pasticcerie-gelaterie': '#d9668f', 'street-food': '#ef9a2e', 'pub-locali': '#6a4fd0', 'alimentari': '#3d9a5b', 'shopping': '#bf3b78', 'bellezza': '#c76aa6', 'salute': '#20a092', 'hotel': '#2c8fd6', 'cultura': '#7b5cc7', 'sport': '#178f7e', 'servizi': '#566b80' };
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function base(el, centro, zoom) {
    var m = L.map(el, { scrollWheelZoom: false }).setView(centro || [40.8466, 14.2490], zoom || 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' }).addTo(m);
    m.on('focus click', function () { m.scrollWheelZoom.enable(); });
    return m;
  }
  function icona(cat, dest) { return L.divIcon({ className: '', html: '<div class="mk' + (dest ? ' d' : '') + '" style="--c:' + (COLORI[cat] || '#2c8fd6') + '"><i>' + (ICONE[cat] || '📍') + '</i></div>', iconSize: [28, 28], iconAnchor: [14, 28], popupAnchor: [0, -26] }); }
  function marker(p) { return L.marker([p[0], p[1]], { icon: icona(p[4], p[5]), title: p[2] }).bindPopup('<a href="/attivita/' + esc(p[3]) + '/">' + esc(p[2]) + '</a>'); }
  function gruppo() { return L.markerClusterGroup ? L.markerClusterGroup({ showCoverageOnHover: false, maxClusterRadius: 48 }) : L.layerGroup(); }
  function quandoLeaflet(fn) { if (window.L) fn(); else window.addEventListener('load', function () { if (window.L) fn(); }); }

  // mappa nella scheda
  var ms = $('#mapScheda');
  if (ms) quandoLeaflet(function () {
    var c = [+ms.dataset.lat, +ms.dataset.lon], m = base(ms, c, 16);
    L.marker(c).addTo(m).bindPopup(esc(ms.dataset.n));
  });

  // mappa negli elenchi (si apre con il pulsante)
  var me = $('#mapElenco'), tg = $('[data-toggle-map]'), mapE;
  if (me && tg) tg.addEventListener('click', function () {
    me.hidden = !me.hidden; tg.classList.toggle('on', !me.hidden);
    if (me.hidden || mapE) { if (mapE) mapE.invalidateSize(); return; }
    quandoLeaflet(function () {
      mapE = base(me); var g = gruppo();
      (window.PUNTI || []).forEach(function (p) { g.addLayer(marker(p)); });
      g.addTo(mapE);
      if ((window.PUNTI || []).length) mapE.fitBounds(g.getBounds(), { padding: [30, 30], maxZoom: 16 });
    });
  });

  // mappa completa: filtro per categoria, «vai a» quartiere/comune/zona e «vicino a me» con raggio e lista dei più vicini
  var mf = $('#mapFull');
  if (mf) quandoLeaflet(function () {
    var m = base(mf, null, 13); m.scrollWheelZoom.enable();
    var g = gruppo().addTo(m), tutti = [], cat = '', io = null, raggio = 1000, cerchio = null, punto = null;
    var nb = $('#nearBox'), CEN = window.CENTRI || {};
    function togli(x) { if (x) m.removeLayer(x); return null; }
    function dist(a, b) { // metri, formula dell'emisenoverso
      var R = 6371000, r = Math.PI / 180, dLa = (b[0] - a[0]) * r, dLo = (b[1] - a[1]) * r;
      var h = Math.sin(dLa / 2) * Math.sin(dLa / 2) + Math.cos(a[0] * r) * Math.cos(b[0] * r) * Math.sin(dLo / 2) * Math.sin(dLo / 2);
      return 2 * R * Math.asin(Math.sqrt(h));
    }
    function fmt(d) { return d < 1000 ? Math.round(d / 10) * 10 + ' m' : (d / 1000).toFixed(d < 10000 ? 1 : 0).replace('.', ',') + ' km'; }
    function disegna() {
      g.clearLayers();
      var vis = tutti.filter(function (p) { return (!cat || p[4] === cat) && (!io || dist(io, p) <= raggio); });
      vis.forEach(function (p) { g.addLayer(marker(p)); });
      if (io) lista(vis);
    }
    function lista(vis) {
      vis = vis.map(function (p) { return [dist(io, p), p]; }).sort(function (a, b) { return a[0] - b[0]; });
      $('.near-n', nb).textContent = vis.length ? vis.length.toLocaleString('it-IT') + ' attività entro ' + fmt(raggio) + (cat ? ' in questa categoria' : '') : 'Nessuna attività entro ' + fmt(raggio) + ': prova ad allargare il raggio.';
      $('.near-l', nb).innerHTML = vis.slice(0, 30).map(function (x) {
        var p = x[1];
        return '<li><a href="/attivita/' + esc(p[3]) + '/"><i>' + (ICONE[p[4]] || '📍') + '</i><span><b>' + esc(p[2]) + '</b><small>' + fmt(x[0]) + '</small></span></a></li>';
      }).join('');
      nb.hidden = false;
    }
    fetch(mf.dataset.src).then(function (r) { return r.json(); }).then(function (j) {
      tutti = j.p || []; disegna();
      var l = (location.search.match(/[?&]l=([a-z0-9-]+)/) || [])[1];
      if (l && CEN[l]) { m.setView([CEN[l][0], CEN[l][1]], CEN[l][2]); var sel = $('#mapGo'); if (sel) sel.value = l; }
      else if (/vicino=1/.test(location.search)) vicino();
    });
    $$('#mapCats .chip').forEach(function (b) {
      b.addEventListener('click', function () { $$('#mapCats .chip').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on'); cat = b.dataset.cat; disegna(); });
    });
    var go = $('#mapGo');
    if (go) go.addEventListener('change', function () { var c = CEN[go.value]; if (c) m.setView([c[0], c[1]], c[2]); });
    function raggioVis() {
      cerchio = togli(cerchio);
      cerchio = L.circle(io, { radius: raggio, color: '#0a7cc1', weight: 1.5, fillOpacity: .06 }).addTo(m);
      m.fitBounds(cerchio.getBounds(), { padding: [20, 20] });
    }
    function vicino() {
      if (!navigator.geolocation) { alert('Il tuo browser non permette di leggere la posizione.'); return; }
      navigator.geolocation.getCurrentPosition(function (pos) {
        io = [pos.coords.latitude, pos.coords.longitude];
        punto = togli(punto);
        punto = L.circleMarker(io, { radius: 9, color: '#fff', weight: 3, fillColor: '#0a7cc1', fillOpacity: 1 }).addTo(m).bindPopup('Sei qui');
        raggioVis(); disegna();
      }, function () { alert('Non riusciamo a leggere la tua posizione: controlla i permessi del browser.'); }, { enableHighAccuracy: true, timeout: 10000 });
    }
    var bv = $('[data-vicino-map]'); if (bv) bv.addEventListener('click', vicino);
    if (nb) {
      $$('.near-r .chip', nb).forEach(function (b) {
        b.addEventListener('click', function () { $$('.near-r .chip', nb).forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on'); raggio = +b.dataset.r; if (io) { raggioVis(); disegna(); } });
      });
      $('.near-x', nb).addEventListener('click', function () { io = null; nb.hidden = true; cerchio = togli(cerchio); punto = togli(punto); disegna(); });
    }
  });

  // «vicino a me» dalla home
  $$('[data-vicino]').forEach(function (b) { b.addEventListener('click', function () { location.href = '/mappa/?vicino=1'; }); });

  // ---------- animazioni (GSAP + ScrollTrigger) e carosello (Swiper)
  var calmo = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (window.Swiper && $('.vetrina-sw')) {
    new Swiper('.vetrina-sw', {
      slidesPerView: 1.15, spaceBetween: 16, grabCursor: true, speed: 550,
      autoplay: calmo ? false : { delay: 4800, disableOnInteraction: true, pauseOnMouseEnter: true },
      pagination: { el: '.sw-pag', clickable: true },
      navigation: { prevEl: '.sw-prev', nextEl: '.sw-next' },
      a11y: { prevSlideMessage: 'Precedenti', nextSlideMessage: 'Successivi' },
      breakpoints: { 560: { slidesPerView: 2.1 }, 860: { slidesPerView: 3, spaceBetween: 20 }, 1100: { slidesPerView: 4, spaceBetween: 22 } }
    });
  }

  // parola che ruota nel titolo
  var rot = $('.rot[data-rot]');
  if (rot && !calmo) {
    var parole = JSON.parse(rot.getAttribute('data-rot')), ir = 0;
    setInterval(function () {
      ir = (ir + 1) % parole.length;
      if (window.gsap) {
        gsap.to(rot, { y: -14, opacity: 0, duration: .3, ease: 'power2.in', onComplete: function () {
          rot.textContent = parole[ir];
          gsap.fromTo(rot, { y: 14, opacity: 0 }, { y: 0, opacity: 1, duration: .45, ease: 'power3.out' });
        } });
      } else rot.textContent = parole[ir];
    }, 2800);
  }

  if (window.gsap && !calmo) {
    if (window.ScrollTrigger) gsap.registerPlugin(ScrollTrigger);
    // skyline disegnata a mano
    $$('.skyline .sk-line').forEach(function (p, i) {
      var l = p.getTotalLength ? p.getTotalLength() : 0; if (!l) return;
      gsap.fromTo(p, { strokeDasharray: l, strokeDashoffset: l }, { strokeDashoffset: 0, duration: 2.2, delay: .2 + i * .15, ease: 'power2.inOut' });
    });
    gsap.from('.skyline .sk-fill', { opacity: 0, duration: 1.6, delay: 1.2 });
    gsap.from('.skyline .sk-sun', { y: 40, opacity: 0, duration: 1.6, delay: .8, ease: 'power3.out' });
    gsap.from('.hero-in > *', { y: 26, opacity: 0, duration: .8, stagger: .08, ease: 'power3.out' });
    // contatori
    $$('[data-count]').forEach(function (el) {
      var n = parseInt(el.getAttribute('data-count'), 10) || 0, o = { v: 0 };
      gsap.to(o, { v: n, duration: 1.8, delay: .5, ease: 'power2.out', onUpdate: function () { el.textContent = Math.round(o.v).toLocaleString('it-IT'); } });
    });
    // comparsa allo scroll
    if (window.ScrollTrigger) {
      var sel = '.sec-head, .sec h2, .cat-card, .grid > .card, .q-group, .plan, .faq-sec details, .map-teaser, .side-box';
      var els = $$(sel).filter(function (e) { return !e.closest('.hero'); });
      gsap.set(els, { opacity: 0, y: 24 });
      ScrollTrigger.batch(els, { start: 'top 92%', once: true, onEnter: function (b) { gsap.to(b, { opacity: 1, y: 0, duration: .7, stagger: .06, ease: 'power3.out', overwrite: true }); } });
    }
  }
})();
