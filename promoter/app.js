/* App Promoter NapoliUp */
(function () {
  'use strict';
  var P = window.PRO || {}, $ = function (s, c) { return (c || document).querySelector(s); }, $$ = function (s, c) { return [].slice.call((c || document).querySelectorAll(s)); };
  var ultimo = 0, vista = 'home', timer = null, inviando = false;

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function toast(t, err) { var el = $('[data-toast]'); el.textContent = t; el.className = 'toast' + (err ? ' err' : ''); el.hidden = false; clearTimeout(toast.t); toast.t = setTimeout(function () { el.hidden = true; }, 3500); }
  function api(a, dati, metodo) {
    var opt = { credentials: 'same-origin', headers: { 'X-CSRF': P.csrf } };
    var url = 'api.php?a=' + a;
    if (metodo === 'POST') { opt.method = 'POST'; opt.body = dati; } else if (dati) url += '&' + new URLSearchParams(dati);
    return fetch(url, opt).then(function (r) {
      return r.json().catch(function () { return { err: 'Risposta non valida dal server.' }; }).then(function (j) {
        if (j.login) location.reload();
        if (!r.ok || j.err) throw new Error(j.err || 'Errore ' + r.status);
        return j;
      });
    });
  }

  // ---------------------------------------------------------------- navigazione
  function mostra(v) {
    if (!document.getElementById('v-' + v)) v = 'home';
    vista = v;
    $$('.view').forEach(function (s) { s.hidden = s.id !== 'v-' + v; });
    $$('.rail [data-v]').forEach(function (a) { a.classList.toggle('on', a.dataset.v === v && !a.classList.contains('rail-brand')); });
    window.scrollTo(0, 0);
    if (v === 'supporto') { sync(); segnaLetti(); setTimeout(function () { var l = $('[data-chat]'); l.scrollTop = l.scrollHeight; }, 50); }
    pianifica();
  }
  window.addEventListener('hashchange', function () { mostra(location.hash.slice(1)); });
  mostra(location.hash.slice(1) || 'home');

  var oggi = $('[data-oggi]');
  if (oggi) oggi.textContent = new Date().toLocaleDateString('it-IT', { weekday: 'long', day: 'numeric', month: 'long' });

  // stato della connessione
  function rete() { var n = $('[data-net]'); if (!n) return; n.classList.toggle('off', !navigator.onLine); n.lastElementChild.textContent = navigator.onLine ? 'Online' : 'Offline: kit disponibile'; }
  window.addEventListener('online', function () { rete(); sync(); }); window.addEventListener('offline', rete); rete();

  // ---------------------------------------------------------------- ricerca della scheda esistente
  var fF = $('[data-find]'), fR = $('[data-find-r]'), fT;
  if (fF) {
    fF.addEventListener('submit', function (e) { e.preventDefault(); cerca(); });
    fF.q.addEventListener('input', function () { clearTimeout(fT); fT = setTimeout(cerca, 300); });
  }
  function cerca() {
    var q = fF.q.value.trim();
    if (q.length < 2) { fR.innerHTML = ''; return; }
    api('cerca', { q: q }).then(function (j) {
      if (fF.q.value.trim() !== q) return;
      if (!j.r.length) { fR.innerHTML = '<p class="muted">Nessuna attività trovata con «' + esc(q) + '». Se non c\'è, il titolare può aggiungerla gratis da napoliup.it/registra.</p>'; return; }
      fR.innerHTML = j.r.map(function (x) {
        var st = x.dest ? '<em class="st st-v">In Vetrina</em>' : x.tit ? '<em class="st st-t">Rivendicata</em>' : '<em class="st">Da rivendicare</em>';
        return '<button type="button" class="res" data-open="' + esc(x.url) + '" data-title="' + esc(x.n) + '">' + (x.img ? '<img src="' + esc(x.img) + '" alt="" loading="lazy">' : '<span class="res-ph">' + esc(x.n.charAt(0)) + '</span>') +
          '<span><b>' + esc(x.n) + '</b><small>' + esc([x.sub, x.d, x.q].filter(Boolean).join(' · ')) + '</small></span>' + st + '</button>';
      }).join('');
    }).catch(function (e) { fR.innerHTML = '<p class="muted">' + esc(navigator.onLine ? e.message : 'Sei offline: la ricerca funziona solo con la connessione.') + '</p>'; });
  }

  // ---------------------------------------------------------------- visore a schermo intero (demo e schede)
  var V = $('[data-viewer]'), VF = $('[data-viewer-f]');
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-open]');
    if (b) {
      e.preventDefault();
      if (!/(?:^|; )nup_ck=/.test(document.cookie)) document.cookie = 'nup_ck=0; Max-Age=15724800; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : ''); // niente banner cookie durante la demo (solo cookie tecnici)
      VF.src = b.dataset.open; $('[data-viewer-t]').textContent = b.dataset.title || ''; $('[data-viewer-ext]').href = b.dataset.open.replace(/^demo\.php/, '/vetrina-demo.php');
      V.hidden = false; document.body.classList.add('lock');
      if (document.documentElement.requestFullscreen && !document.fullscreenElement) document.documentElement.requestFullscreen().catch(function () {});
    }
    if (e.target.closest('[data-close]')) chiudiViewer();
    if (e.target.closest('[data-goto-rich]')) { setTimeout(apriRich, 100); }
  });
  function chiudiViewer() { V.hidden = true; VF.src = 'about:blank'; document.body.classList.remove('lock'); if (document.fullscreenElement) document.exitFullscreen().catch(function () {}); }
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !V.hidden) chiudiViewer(); });

  // ---------------------------------------------------------------- invio dei file del kit al cliente
  $$('[data-share]').forEach(function (b) {
    b.addEventListener('click', function () {
      var f = b.dataset.share, url = 'api.php?a=kit&f=' + f + '.pdf', nome = 'NapoliUp-' + f.replace(/^doc-/, '') + '.pdf';
      b.disabled = true;
      fetch(url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(); return r.blob(); }).then(function (bl) {
        var file = new File([bl], nome, { type: 'application/pdf' });
        if (navigator.canShare && navigator.canShare({ files: [file] })) return navigator.share({ files: [file], title: b.dataset.title, text: b.dataset.title + ' – NapoliUp' }).catch(function () {});
        var a = document.createElement('a'); a.href = URL.createObjectURL(bl); a.download = nome; document.body.appendChild(a); a.click(); a.remove();
        toast('Questo dispositivo non può condividere: file scaricato.');
      }).catch(function () { toast('File non disponibile: controlla la connessione.', true); }).then(function () { b.disabled = false; });
    });
  });

  // ---------------------------------------------------------------- chat di supporto
  var L = $('[data-chat]'), F = $('[data-chat-f]'), FI = $('[data-chat-file]');
  function ora(q) { var d = new Date(q), oggi = new Date(); return (d.toDateString() === oggi.toDateString() ? '' : d.toLocaleDateString('it-IT', { day: 'numeric', month: 'short' }) + ' ') + d.toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit' }); }
  function bolla(m) {
    var c = 'b b-' + (m.da === 'p' ? 'io' : 'nu'), h = '';
    if (m.tipo === 'rich') {
      c += ' b-rich';
      h = '<b>Richiesta materiali' + (m.urgente ? ' · urgente' : '') + '</b><ul>' + m.voci.map(function (v) { return '<li>' + esc(v[1]) + ' × ' + esc(v[0]) + '</li>'; }).join('') + '</ul>' +
        (m.t ? '<p>' + esc(m.t) + '</p>' : '') + '<small>' + (m.consegna === 'spedizione' ? 'Spedizione' : 'Ritiro') + ' · stato: <em>' + esc(m.stato_t) + '</em></small>';
    } else if (m.tipo === 'stato') { c = 'b b-sys'; h = esc(m.t); }
    else h = m.t ? '<p>' + esc(m.t).replace(/\n/g, '<br>').replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener">$1</a>') + '</p>' : '';
    if (m.file) h += m.file.img ? '<a class="b-img" href="' + esc(m.file.url) + '" target="_blank"><img src="' + esc(m.file.url) + '" alt="' + esc(m.file.nome) + '"></a>'
      : '<a class="b-file" href="' + esc(m.file.url) + '" target="_blank"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm-1 7V3.5L18.5 9H13z"/></svg><span>' + esc(m.file.nome) + '<small>' + m.file.kb + ' KB · tocca per aprire</small></span></a>';
    return '<div class="' + c + '" data-id="' + m.id + '">' + (m.da === 'a' && m.tipo !== 'stato' ? '<span class="b-who">NapoliUp</span>' : '') + h + '<time>' + ora(m.q) + '</time></div>';
  }
  function applica(j) {
    if (j.msgs && j.msgs.length) {
      var giu = L.scrollHeight - L.scrollTop - L.clientHeight < 80, nuovi = j.msgs.filter(function (m) { return m.id > ultimo; });
      if (nuovi.length) {
        var v = $('.chat-vuota', L); if (v) v.remove();
        L.insertAdjacentHTML('beforeend', nuovi.map(bolla).join(''));
        ultimo = Math.max.apply(null, [ultimo].concat(nuovi.map(function (m) { return m.id; })));
        if (giu || vista === 'supporto') L.scrollTop = L.scrollHeight;
        if (ultimo && sync.primo && vista !== 'supporto' && nuovi.some(function (m) { return m.da === 'a'; })) toast('Nuovo messaggio da NapoliUp');
      }
    }
    sync.primo = true;
    if (vista === 'supporto' && document.visibilityState === 'visible') { if (j.nonletti) segnaLetti(); j.nonletti = 0; }
    $$('[data-badge]').forEach(function (b) { b.hidden = !j.nonletti; b.textContent = j.nonletti; });
    if (navigator.setAppBadge) (j.nonletti ? navigator.setAppBadge(j.nonletti) : navigator.clearAppBadge()).catch(function () {});
    if (j.rich) $('[data-rich-l]').innerHTML = j.rich.length ? j.rich.map(function (r) {
      return '<div class="rq rq-' + esc(r.stato) + '"><div><b>' + esc(r.stato_t) + '</b><time>' + ora(r.q) + '</time></div><p>' + r.voci.map(function (v) { return esc(v[1]) + ' × ' + esc(v[0]); }).join(', ') + '</p></div>';
    }).join('') : '<p class="muted small">Nessuna richiesta di materiali.</p>';
  }
  function sync() { if (!navigator.onLine) return; return api('sync', { dopo: ultimo }).then(applica).catch(function () {}); }
  function segnaLetti() { if (!ultimo) return; var fd = new FormData(); fd.append('fino', ultimo); api('letto', fd, 'POST').catch(function () {}); }
  function pianifica() { clearTimeout(timer); timer = setTimeout(function () { var p = sync(); (p || Promise.resolve()).then(pianifica); }, document.visibilityState !== 'visible' ? 60000 : vista === 'supporto' ? 5000 : 20000); }
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { sync(); pianifica(); } });
  sync();

  var TA = F.t, FILE = $('input[type=file]', F);
  TA.addEventListener('input', function () { TA.style.height = 'auto'; TA.style.height = Math.min(TA.scrollHeight, 160) + 'px'; });
  TA.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && window.matchMedia('(hover:hover)').matches) { e.preventDefault(); F.requestSubmit(); } });
  FILE.addEventListener('change', function () { FI.hidden = !FILE.files.length; FI.innerHTML = FILE.files.length ? 'Allegato: <b>' + esc(FILE.files[0].name) + '</b> <button type="button" data-tolgi>Togli</button>' : ''; });
  FI.addEventListener('click', function (e) { if (e.target.closest('[data-tolgi]')) { FILE.value = ''; FILE.dispatchEvent(new Event('change')); } });
  F.addEventListener('submit', function (e) {
    e.preventDefault();
    if (inviando || (!TA.value.trim() && !FILE.files.length)) return;
    if (!navigator.onLine) { toast('Sei offline: il messaggio partirà quando torna la connessione. Riprova tra poco.', true); return; }
    inviando = true; F.classList.add('busy');
    var fd = new FormData(F); fd.append('dopo', ultimo);
    api('invia', fd, 'POST').then(function (j) { TA.value = ''; TA.style.height = ''; FILE.value = ''; FILE.dispatchEvent(new Event('change')); applica(j); L.scrollTop = L.scrollHeight; segnaLetti(); })
      .catch(function (er) { toast(er.message, true); }).then(function () { inviando = false; F.classList.remove('busy'); });
  });

  // ---------------------------------------------------------------- richiesta materiali
  var D = $('[data-rich]'), DF = $('[data-rich-f]'), DE = $('[data-rich-err]');
  function apriRich() { if (location.hash !== '#supporto') location.hash = 'supporto'; DE.hidden = true; D.showModal ? D.showModal() : D.setAttribute('open', ''); }
  $$('[data-rich-open]').forEach(function (b) { b.addEventListener('click', apriRich); });
  DF.addEventListener('submit', function (e) {
    if (e.submitter && e.submitter.value === 'no') return;
    e.preventDefault();
    var fd = new FormData(DF); fd.append('dopo', ultimo);
    api('rich', fd, 'POST').then(function (j) { DF.reset(); D.close(); applica(j); toast('Richiesta inviata ✔ Ti aggiorniamo qui.'); L.scrollTop = L.scrollHeight; })
      .catch(function (er) { DE.textContent = er.message; DE.hidden = false; });
  });

  // ---------------------------------------------------------------- profilo
  var PW = $('[data-pw]');
  PW.addEventListener('submit', function (e) {
    e.preventDefault(); var m = $('[data-pw-msg]');
    api('pw', new FormData(PW), 'POST').then(function (j) { PW.reset(); m.textContent = j.ok; m.className = 'small ok'; }).catch(function (er) { m.textContent = er.message; m.className = 'small err'; });
  });
  $('[data-esci]').addEventListener('click', function (e) { if (!confirm('Vuoi uscire? Dovrai rifare l\'accesso su questo tablet.')) e.preventDefault(); else if (navigator.serviceWorker && navigator.serviceWorker.controller) navigator.serviceWorker.controller.postMessage({ esci: true }); });

  // ---------------------------------------------------------------- PWA: installazione e kit offline
  var promptInst = null, bI = $('[data-install]');
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); promptInst = e; bI.hidden = false; });
  bI.addEventListener('click', function () { if (promptInst) { promptInst.prompt(); promptInst = null; bI.hidden = true; } });
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').then(function () { return navigator.serviceWorker.ready; }).then(function (reg) {
      var lista = []; P.kit.forEach(function (f) { lista.push('api.php?a=kit&f=' + f + '.pdf', 'api.php?a=kit&f=' + f + '.jpg'); });
      lista.push('demo.php?a=lampara', 'demo.php?a=sorella-luna', 'demo.php?a=lampara&ban=1', 'demo.php?a=sorella-luna&ban=1');
      reg.active.postMessage({ precache: lista });
    });
    navigator.serviceWorker.addEventListener('message', function (e) {
      var o = $('[data-offline]'); if (o && e.data && e.data.cache) o.textContent = 'Disponibili offline: ' + e.data.cache.ok + ' file su ' + e.data.cache.tot + (e.data.cache.ok < e.data.cache.tot ? ' (gli altri si scaricano alla prossima connessione).' : ' ✔');
    });
  }
})();
