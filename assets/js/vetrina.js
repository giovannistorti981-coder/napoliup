// NapoliUp – animazioni e mappa della pagina In Vetrina
document.addEventListener('DOMContentLoaded', function () {
  'use strict';
  var calmo = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  // aperto ora? (orari in formato HHMM, oltre 2400 = dopo mezzanotte)
  var op = document.querySelector('.vt-open[data-oh]');
  if (op) {
    try {
      var oh = JSON.parse(op.getAttribute('data-oh')), d = new Date();
      var g = (d.getDay() + 6) % 7, m = d.getHours() * 100 + d.getMinutes();
      var oggi = oh[g], ieri = oh[(g + 6) % 7], aperto = false, fino = '';
      if (oggi && m >= oggi[0] && m < Math.min(oggi[1], 2400)) { aperto = true; fino = oggi[1]; }
      if (!aperto && ieri && ieri[1] > 2400 && m < ieri[1] - 2400) { aperto = true; fino = ieri[1]; }
      var hh = function (x) { x = x % 2400; return String(Math.floor(x / 100)).padStart(2, '0') + ':' + String(x % 100).padStart(2, '0'); };
      op.classList.toggle('on', aperto);
      op.querySelector('span').textContent = aperto ? 'Aperto ora · chiude alle ' + hh(fino) : 'Chiuso ora';
    } catch (e) {}
  }

  // mappa con pin oro
  var mp = document.getElementById('vt-map');
  if (mp && window.L) {
    var ll = [parseFloat(mp.dataset.lat), parseFloat(mp.dataset.lon)];
    var map = L.map(mp, { scrollWheelZoom: false, zoomControl: true, attributionControl: true }).setView(ll, 16);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(map);
    var acc = getComputedStyle(document.querySelector('.vt-wrap')).getPropertyValue('--acc').trim() || '#c9a45c';
    var ic = L.divIcon({ className: 'vt-pin', iconSize: [46, 46], iconAnchor: [23, 44],
      html: '<svg viewBox="0 0 24 24"><path fill="' + acc + '" d="M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7z"/><circle cx="12" cy="9" r="2.6" fill="#fff"/></svg>' });
    L.marker(ll, { icon: ic, title: mp.dataset.n }).addTo(map);
  }

  if (!window.gsap || calmo) return;
  if (window.ScrollTrigger) gsap.registerPlugin(ScrollTrigger);
  gsap.from('.vt-cover-in > *', { y: 40, opacity: 0, duration: 1.1, stagger: .12, ease: 'power3.out', delay: .15 });
  gsap.from('.vt-seal', { scale: .6, opacity: 0, duration: 1.2, ease: 'back.out(1.6)', delay: .6 });
  if (!window.ScrollTrigger) return;
  var els = gsap.utils.toArray('[data-vt]');
  gsap.set(els, { opacity: 0, y: 36 });
  ScrollTrigger.batch(els, { start: 'top 90%', once: true, onEnter: function (b) { gsap.to(b, { opacity: 1, y: 0, duration: .9, stagger: .1, ease: 'power3.out', overwrite: true }); } });
  // parallasse nelle foto del mosaico
  gsap.utils.toArray('.vt-mosaic .px').forEach(function (im) {
    gsap.fromTo(im, { yPercent: -8 }, { yPercent: 8, ease: 'none', scrollTrigger: { trigger: im.parentNode, start: 'top bottom', end: 'bottom top', scrub: true } });
  });
  // la copertina scorre più lenta del testo
  gsap.to('.vt-cover-img', { yPercent: 18, ease: 'none', scrollTrigger: { trigger: '.vt-cover', start: 'top top', end: 'bottom top', scrub: true } });
});
