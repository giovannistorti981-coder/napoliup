<?php
// App Promoter NapoliUp: kit vendita, vetrine demo, demo con banner e supporto in tempo reale. Installabile sul tablet (PWA).
require __DIR__ . '/lib-promoter.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
pro_sessione();

if (isset($_GET['esci'])) { pro_esci(); header('Location: ./'); exit; }

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['a'] ?? '') === 'login') {
  [$bloq, $marcar] = freno('promoter', 8, 900);
  $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
  $trovata = null;
  foreach (pro_tutti() as $p) if (mb_strtolower($p['email']) === $email) $trovata = $p;
  if ($bloq) $err = 'Troppi tentativi. Riprova tra 15 minuti.';
  elseif (!$trovata || !password_verify((string)($_POST['pw'] ?? ''), $trovata['hash'])) { $marcar(); $err = 'Email o password non corretti.'; }
  elseif (($trovata['stato'] ?? '') !== 'attiva') $err = 'Il tuo accesso è sospeso: contatta NapoliUp.';
  else {
    session_regenerate_id(true); $_SESSION['pid'] = $trovata['id'];
    pro_ricordami($trovata['id']);
    header('Location: ./'); exit;
  }
}
$P = pro_utente();
$wa = preg_replace('/\D/', '', (string)cfg('whatsapp_vendite', ''));
if ($wa && strlen($wa) <= 10) $wa = '39' . $wa;
?><!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title>NapoliUp</title>
<meta name="theme-color" content="#0b1f33">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="NapoliUp">
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" href="/assets/img/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/img/icon-180.png">
<link rel="preload" href="/assets/fonts/poppins-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="app.css?v=<?= VER ?>.2">
</head>
<?php if (!$P): ?>
<body class="pa-login">
<main class="login">
  <div class="login-card">
    <div class="brand"><?= logo_svg(46) ?><span class="brand-w">napoli<b>up</b></span></div>
    <p class="login-tag">App Promoter</p>
    <h1>Bentornata in squadra</h1>
    <p class="muted">Accedi con l'email e la password che ti ha dato NapoliUp. Il tablet resterà collegato.</p>
    <?php if ($err) echo '<div class="msg err">' . h($err) . '</div>'; ?>
    <form method="post" class="form">
      <input type="hidden" name="a" value="login">
      <label>Email<input type="email" name="email" required autocomplete="username" value="<?= h($_POST['email'] ?? '') ?>"></label>
      <label>Password<input type="password" name="pw" required autocomplete="current-password"></label>
      <button class="btn btn-block">Entra</button>
    </form>
    <p class="muted small">Non hai ancora un accesso? Chiedilo al tuo Team Leader o a NapoliUp.</p>
  </div>
</main>
<script>if ('serviceWorker' in navigator) navigator.serviceWorker.register('sw.js');</script>
</body></html>
<?php exit; endif;

$nome1 = explode(' ', trim($P['nome']))[0];
$gruppi = ['kit' => ['Da mostrare e lasciare', 'Volantino, brochure e vetrofania: mostrali sul tablet o inviali al cliente su WhatsApp.'],
  'cliente' => ['Moduli per il cliente', 'Da compilare e firmare durante la visita.'], 'tuoi' => ['Per te', 'Script, promemoria e i tuoi documenti di incarico.']];
$demo = [
  ['lampara', 'Lampàra', 'Cocktail bar · Chiaia', 'Tema scuro ed elegante: locali, bar, ristoranti', 'scuro'],
  ['sorella-luna', 'Sorella Luna', 'Pasticceria · San Lorenzo', 'Tema chiaro e caldo: botteghe, pasticcerie, negozi', 'chiaro'],
];
// zona assegnata dal pannello (testo libero): se corrisponde a una zona, a un comune o a un quartiere, la rubrica parte già filtrata
$area = [];
foreach (array_map('trim', explode(',', (string)($P['zona'] ?? ''))) as $t) {
  $k = slugify($t); if (!$k) continue;
  if ($k === 'napoli' || $k === 'napoli-citta') { $area = ['z' => 'napoli']; break; }
  foreach (ZONE as $zk => $Z) if ($k === $zk || $k === slugify($Z[0])) { $area = ['z' => $zk]; break 2; }
  if (is_luogo($k)) { $area = ['q' => $k]; break; }
}
$APP = ['csrf' => $_SESSION['csrf'], 'nome' => $nome1, 'wa' => $wa, 'kit' => array_column(KIT, 0), 'area' => $area ?: null];
?>
<body class="pa">
<div class="pa-shell">
  <nav class="rail" aria-label="Sezioni">
    <a class="rail-brand" href="#home" data-v="home" aria-label="Home"><?= logo_svg(36) ?></a>
    <a href="#home" data-v="home"><svg viewBox="0 0 24 24"><path d="M12 3 2 11h3v9h6v-6h2v6h6v-9h3z"/></svg><span>Home</span></a>
    <a href="#kit" data-v="kit"><svg viewBox="0 0 24 24"><path d="M20 6h-8l-2-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2z"/></svg><span>Merchandising</span></a>
    <a href="#rubrica" data-v="rubrica"><svg viewBox="0 0 24 24"><path d="M19 2H6a2 2 0 0 0-2 2v2H2v2h2v3H2v2h2v3H2v2h2v2a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2zm-6.5 4a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM17 17H8v-.8c0-1.9 3-2.7 4.5-2.7s4.5.8 4.5 2.7v.8z"/></svg><span>Rubrica</span></a>
    <a href="#vetrine" data-v="vetrine"><svg viewBox="0 0 24 24"><path d="M20 4H4v2h16V4zm1 10v-2l-1-5H4l-1 5v2h1v6h10v-6h4v6h2v-6h1zm-9 4H6v-4h6v4z"/></svg><span>Vetrine demo</span></a>
    <a href="#banner" data-v="banner"><svg viewBox="0 0 24 24"><path d="M21 3H3a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h18a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2zm0 16H3V5h18v14zM5 7h14v4H5z"/></svg><span>Pubblicità</span></a>
    <a href="#supporto" data-v="supporto"><svg viewBox="0 0 24 24"><path d="M20 2H4a2 2 0 0 0-2 2v18l4-4h14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2zM6 9h12v2H6V9zm8 5H6v-2h8v2zm4-6H6V6h12v2z"/></svg><span>Supporto</span><b class="badge" data-badge hidden></b></a>
    <a href="#profilo" data-v="profilo" class="rail-end"><svg viewBox="0 0 24 24"><path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10zm0 2c-3.3 0-10 1.7-10 5v3h20v-3c0-3.3-6.7-5-10-5z"/></svg><span>Profilo</span></a>
  </nav>

  <main class="views">
    <!-- HOME -->
    <section class="view" id="v-home">
      <header class="hello">
        <div><p class="eyebrow" data-oggi></p><h1>Ciao <?= h($nome1) ?>, buon giro!</h1><p class="muted">Tutto quello che serve per la visita, anche senza connessione.</p></div>
        <span class="net" data-net><i></i><span>Online</span></span>
      </header>
      <form class="find" data-find role="search">
        <svg viewBox="0 0 24 24"><path d="M15.5 14h-.8l-.3-.3A6.5 6.5 0 1 0 14 15.5l.3.3v.8l5 5 1.5-1.5-5-5zm-6 0a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9z"/></svg>
        <input type="search" name="q" placeholder="Trova l'attività che stai visitando (nome, via, quartiere)…" autocomplete="off" aria-label="Cerca un'attività su NapoliUp">
      </form>
      <div class="find-r" data-find-r></div>
      <div class="tiles">
        <a class="tile t-kit" href="#kit"><span class="t-ico"><svg viewBox="0 0 24 24"><path d="M20 6h-8l-2-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2z"/></svg></span><b>Merchandising</b><span>Promo in corso, volantino, brochure, vetrofania e moduli</span></a>
        <a class="tile t-rub" href="#rubrica"><span class="t-ico"><svg viewBox="0 0 24 24"><path d="M19 2H6a2 2 0 0 0-2 2v2H2v2h2v3H2v2h2v3H2v2h2v2a2 2 0 0 0 2 2h13a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2zm-6.5 4a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM17 17H8v-.8c0-1.9 3-2.7 4.5-2.7s4.5.8 4.5 2.7v.8z"/></svg></span><b>Rubrica attività</b><span>Tutte le attività di Napoli e provincia, da chiamare con un tocco</span></a>
        <a class="tile t-sup" href="#supporto"><span class="t-ico"><svg viewBox="0 0 24 24"><path d="M20 2H4a2 2 0 0 0-2 2v18l4-4h14a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2z"/></svg></span><b>Supporto</b><span>Scrivi a NapoliUp o chiedi altri materiali</span><b class="badge" data-badge hidden></b></a>
        <a class="tile t-vet" href="#vetrine"><span class="t-ico"><svg viewBox="0 0 24 24"><path d="M20 4H4v2h16V4zm1 10v-2l-1-5H4l-1 5v2h1v6h10v-6h4v6h2v-6h1zm-9 4H6v-4h6v4z"/></svg></span><b>Vetrine demo</b><span>Mostra al cliente come sarà la sua pagina In Vetrina</span></a>
        <a class="tile t-ban" href="#banner"><span class="t-ico"><svg viewBox="0 0 24 24"><path d="M21 3H3a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h18a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2zM5 7h14v4H5z"/></svg></span><b>Pubblicità e listino</b><span>Spazi «in evidenza» sul comune del cliente, disponibilità e prezzi</span></a>
      </div>
      <div class="tip"><b>Ricorda</b> Si entra mostrando la scheda gratuita che l'attività ha già: cercala qui sopra. Poi la demo In Vetrina, il prezzo detto una volta (<?= h(cfg('prezzo_vetrina', '99 € / anno')) ?>) e il Modulo d'ordine.</div>
    </section>

    <!-- KIT -->
    <section class="view" id="v-kit" hidden>
      <header class="vh"><h1>Merchandising</h1><p class="muted">Promo in corso e materiali. Tocca per aprire. Con <b>Invia</b> mandi il file al cliente (WhatsApp, email…). I file restano sul tablet anche offline.</p></header>
      <h2 class="gh">Promo in corso <small>Da proporre ai clienti durante la visita.</small></h2>
      <?php $PROMO = promo_attive(); if (!$PROMO) echo '<p class="muted">Nessuna promo attiva in questo momento.</p>'; ?>
      <div class="promo">
        <?php foreach ($PROMO as $pr): ?>
        <article class="pc"><span class="pc-k">Promo</span><h3><?= h($pr['titolo']) ?></h3><?php if ($pr['testo']) echo '<p>' . nl2br(h($pr['testo'])) . '</p>'; ?>
          <div class="pc-f"><?= !empty($pr['codice']) ? '<b class="pc-c">' . h($pr['codice']) . '</b>' : '' ?><?= !empty($pr['al']) ? '<small>Valida fino al ' . date('d/m/Y', strtotime($pr['al'])) . '</small>' : '' ?></div></article>
        <?php endforeach; ?>
      </div>
      <?php foreach ($gruppi as $g => [$tit, $sub]): ?>
      <h2 class="gh"><?= h($tit) ?> <small><?= h($sub) ?></small></h2>
      <div class="kit">
        <?php foreach (KIT as [$f, $t, $d, $gr]) if ($gr === $g): ?>
        <article class="doc">
          <a class="doc-img" href="api.php?a=kit&amp;f=<?= h($f) ?>.pdf" target="_blank" rel="noopener"><img src="api.php?a=kit&amp;f=<?= h($f) ?>.jpg" alt="" loading="lazy"></a>
          <div class="doc-t"><b><?= h($t) ?></b><span><?= h($d) ?></span></div>
          <div class="doc-b"><a class="mini" href="api.php?a=kit&amp;f=<?= h($f) ?>.pdf" target="_blank" rel="noopener">Apri</a><?php if ($gr !== 'tuoi'): ?><button class="mini mini-p" type="button" data-share="<?= h($f) ?>" data-title="<?= h($t) ?>">Invia</button><?php endif; ?></div>
        </article>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      <p class="muted small">Ti serve un materiale stampato o un file che non c'è? <a href="#supporto" data-goto-rich>Richiedilo a NapoliUp</a>.</p>
    </section>

    <!-- RUBRICA -->
    <section class="view" id="v-rubrica" hidden>
      <header class="vh vh-row"><div><h1>Rubrica attività</h1><p class="muted" data-rub-info>Caricamento della rubrica…</p></div></header>
      <form class="rub-f" data-rub-f onsubmit="return false">
        <input type="search" name="s" placeholder="Nome, via o tipo di attività…" autocomplete="off" aria-label="Cerca nella rubrica">
        <select name="z" aria-label="Zona"><option value="">Napoli e provincia</option></select>
        <select name="q" aria-label="Quartiere o comune"><option value="">Tutti i quartieri e comuni</option></select>
        <select name="c" aria-label="Categoria"><option value="">Tutte le categorie</option></select>
        <select name="st" aria-label="Stato"><option value="">Tutte</option><option value="0">Da rivendicare</option><option value="1">Rivendicate</option><option value="2">In Vetrina</option></select>
        <label class="chk"><input type="checkbox" name="tel" value="1" checked> Solo con telefono</label>
      </form>
      <p class="muted small" data-rub-n></p>
      <div class="rub" data-rub></div>
      <button class="btn-ghost rub-more" type="button" data-rub-more hidden>Mostra altre</button>
    </section>

    <!-- VETRINE DEMO -->
    <section class="view" id="v-vetrine" hidden>
      <header class="vh"><h1>Vetrine demo</h1><p class="muted">Pagine di esempio del piano <b>In Vetrina</b>, con attività inventate. Aprile a schermo intero e fai scorrere il cliente.</p></header>
      <div class="demos">
        <?php foreach ($demo as [$k, $n, $sub, $desc, $tema]): ?>
        <button class="demo d-<?= $tema ?>" type="button" data-open="demo.php?a=<?= $k ?>" data-title="<?= h($n) ?> · demo In Vetrina">
          <span class="demo-k">Demo In Vetrina</span><b><?= h($n) ?></b><span><?= h($sub) ?></span><small><?= h($desc) ?></small><span class="demo-go">Mostra a schermo intero →</span>
        </button>
        <?php endforeach; ?>
      </div>
      <div class="cmp">
        <h2 class="gh">Gratis o In Vetrina?</h2>
        <div class="cmp-g">
          <div><h3>Scheda gratuita</h3><ul><li>Nome, indirizzo, orari e contatti</li><li>Presente nella mappa e nel quartiere</li><li>Il titolare la rivendica e la aggiorna</li></ul></div>
          <div class="cmp-v"><h3>In Vetrina · <?= h(cfg('prezzo_vetrina', '99 € / anno')) ?></h3><ul><li>Pagina premium come queste demo</li><li>In cima al proprio quartiere e categoria</li><li>Foto, storia, piatti o prodotti, eventi</li><li>Pulsanti WhatsApp, chiamata e indicazioni</li></ul></div>
        </div>
        <p class="muted small">Per mostrare la scheda gratuita dell'attività che stai visitando usa la ricerca nella Home.</p>
      </div>
    </section>

    <!-- PUBBLICITÀ: spazi in evidenza, disponibilità, listino riservato e demo con banner -->
    <section class="view" id="v-banner" hidden>
      <header class="vh"><h1>Pubblicità</h1><p class="muted">Lo spazio <b>«in evidenza»</b> è il banner in cima alla pagina del comune, del quartiere, della zona o della categoria: il primo nome che vede chi cerca. Lo creiamo noi dalla scheda del cliente. Ogni banner porta la dicitura <b>«Sponsorizzato»</b> (D.Lgs. 145/2007).</p></header>

      <div class="ev">
        <h2 class="gh">Anteprima e disponibilità <small>Scegli la pagina che interessa al cliente.</small></h2>
        <form class="ev-f" data-ev-f onsubmit="return false">
          <select name="dove" aria-label="Dove"><option value="">Tutta Napoli e provincia</option>
            <optgroup label="Zone"><?php foreach (zone_banner() as $k => $Z) echo '<option value="z:' . h($k) . '">' . h($Z[0]) . '</option>'; ?></optgroup>
            <?= preg_replace('/value="([a-z0-9-]+)"/', 'value="q:$1"', luoghi_options($area['q'] ?? '')) ?></select>
          <select name="cat" aria-label="Categoria"><option value="">Tutte le categorie</option><?php foreach (CATEGORIE as $k => $c) echo '<option value="' . h($k) . '">' . h($c[0]) . '</option>'; ?></select>
          <button class="btn" type="button" data-ev-disp>Verifica disponibilità</button>
          <button class="btn-ghost" type="button" data-ev-demo>Mostra anteprima</button>
        </form>
        <div class="ev-r" data-ev-r><p class="muted small">Per mettere in evidenza <b>proprio l'attività che stai visitando</b>, cercala nella Home e tocca «⭐ In evidenza»: il cliente vede la sua attività in cima alla pagina del suo comune.</p></div>
      </div>

      <?php $LI = listino_banner(); ?>
      <h2 class="gh">Listino <small>Riservato: non è pubblicato sul sito. Dillo al cliente, non mandarlo in giro.</small></h2>
      <div class="lst-w"><table class="lst">
        <thead><tr><th>Spazio</th><th>1 mese</th><th>3 mesi</th><th>12 mesi</th></tr></thead>
        <tbody><?php foreach ($LI['righe'] as $r): $eu = fn($v) => $v === '' ? '–' : h($v) . (is_numeric(str_replace(',', '.', $v)) ? ' €' : ''); ?>
          <tr><td><b><?= h($r['nome']) ?></b><?php if ($r['desc']) echo '<small>' . h($r['desc']) . '</small>'; ?></td><td><?= $eu($r['m1']) ?></td><td><?= $eu($r['m3']) ?></td><td><?= $eu($r['m12']) ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
      <?php if (trim($LI['note'])): ?><ul class="lst-n"><?php foreach (array_filter(array_map('trim', explode("\n", $LI['note']))) as $n) echo '<li>' . h($n) . '</li>'; ?></ul><?php endif; ?>
      <p class="muted small">Per chiudere: segna lo spazio e il periodo sul Modulo d'ordine e mandalo a NapoliUp dal <a href="#supporto">Supporto</a>, che attiva il banner.</p>

      <h2 class="gh">Demo con banner <small>Gli altri spazi: home e pagine In Vetrina.</small></h2>
      <button class="demo d-home d-ban" type="button" data-open="demo-home.php#ban-home" data-title="Home di NapoliUp · demo con banner">
        <span class="demo-k">Pagina principale</span><b>Home di NapoliUp</b><span>napoliup.it</span><small>La home del sito con un banner ipotetico sotto la ricerca e uno sopra il footer: è lo spazio più visto</small><span class="demo-go">Mostra a schermo intero →</span>
      </button>
      <div class="demos">
        <?php foreach ($demo as [$k, $n, $sub, $desc, $tema]): ?>
        <button class="demo d-<?= $tema ?> d-ban" type="button" data-open="demo.php?a=<?= $k ?>&amp;ban=1" data-title="<?= h($n) ?> · demo con banner">
          <span class="demo-k">Demo con banner</span><b><?= h($n) ?></b><span><?= h($sub) ?></span><small>Vetrina con banner sponsorizzati di esempio in testata, tra le sezioni e in fondo</small><span class="demo-go">Mostra a schermo intero →</span>
        </button>
        <?php endforeach; ?>
      </div>
      <h2 class="gh">Dove si possono mettere i banner</h2>
      <div class="fmt">
        <?php foreach (POS_BANNER as $k => [$t, $mis]): ?>
        <div class="fmt-c f-<?= h($k) ?>">
          <div class="fmt-mock"><i></i><i></i><span class="fmt-b">Sponsorizzato</span><i></i><i></i></div>
          <b><?= h($t) ?></b><span><?= h($mis) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <p class="muted small">I banner si possono limitare a un comune, un quartiere, una zona o una categoria (es. solo pizzerie ad Acerra) e a un periodo con data di inizio e fine.</p>
    </section>

    <!-- SUPPORTO -->
    <section class="view" id="v-supporto" hidden>
      <header class="vh vh-row"><div><h1>Supporto</h1><p class="muted">Scrivi a NapoliUp: ti rispondiamo qui. Puoi mandare anche una foto.</p></div>
        <div class="vh-act"><button class="btn" type="button" data-rich-open>Richiedi materiali</button><?php if ($wa): ?><a class="btn btn-wa" href="https://wa.me/<?= h($wa) ?>?text=<?= rawurlencode('Ciao, sono ' . $P['nome'] . ' (promoter NapoliUp)') ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?></div></header>
      <div class="sup">
        <div class="chat">
          <div class="chat-l" data-chat aria-live="polite"><p class="chat-vuota">Nessun messaggio ancora. Scrivi qui per qualsiasi dubbio durante la visita: prezzi, obiezioni, moduli, materiali.</p></div>
          <form class="chat-f" data-chat-f>
            <label class="clip" title="Allega foto o PDF"><input type="file" name="file" accept="image/*,application/pdf" hidden><svg viewBox="0 0 24 24"><path d="M16.5 6v11.5a4 4 0 0 1-8 0V5a2.5 2.5 0 0 1 5 0v10.5a1 1 0 0 1-2 0V6H10v9.5a2.5 2.5 0 0 0 5 0V5a4 4 0 0 0-8 0v12.5a5.5 5.5 0 0 0 11 0V6h-1.5z"/></svg></label>
            <textarea name="t" rows="1" placeholder="Scrivi un messaggio…" maxlength="2000"></textarea>
            <button class="send" aria-label="Invia"><svg viewBox="0 0 24 24"><path d="M2 21 23 12 2 3v7l15 2-15 2z"/></svg></button>
          </form>
          <p class="chat-file" data-chat-file hidden></p>
        </div>
        <aside class="ric">
          <h2>Le tue richieste</h2>
          <div data-rich-l><p class="muted small">Nessuna richiesta di materiali.</p></div>
        </aside>
      </div>
    </section>

    <!-- PROFILO -->
    <section class="view" id="v-profilo" hidden>
      <header class="vh"><h1>Profilo</h1></header>
      <div class="prof">
        <div class="box">
          <h2><?= h($P['nome']) ?></h2>
          <p class="muted"><?= h($P['email']) ?><?= !empty($P['tel']) ? ' · ' . h($P['tel']) : '' ?><?= !empty($P['zona']) ? '<br>Zona: ' . h($P['zona']) : '' ?><?= !empty($P['tesserino']) ? '<br>Tesserino n. ' . h($P['tesserino']) : '' ?></p>
          <a class="btn-ghost" href="?esci=1" data-esci>Esci da questo tablet</a>
        </div>
        <form class="box form" data-pw>
          <h2>Cambia password</h2>
          <label>Password attuale<input type="password" name="att" required autocomplete="current-password"></label>
          <label>Nuova password (min. 8 caratteri)<input type="password" name="pw1" minlength="8" required autocomplete="new-password"></label>
          <label>Ripeti<input type="password" name="pw2" minlength="8" required autocomplete="new-password"></label>
          <button class="btn">Salva</button><p class="small" data-pw-msg></p>
        </form>
        <div class="box">
          <h2>Installa l'app sul tablet</h2>
          <p class="muted"><b>iPad:</b> in Safari tocca <i>Condividi</i> → <i>Aggiungi alla schermata Home</i>.<br><b>Android:</b> in Chrome tocca il menu ⋮ → <i>Installa app</i> (o <i>Aggiungi a schermata Home</i>).</p>
          <button class="btn" type="button" data-install hidden>Installa ora</button>
          <p class="muted small" data-offline>Kit vendita disponibile offline: verifica in corso…</p>
        </div>
      </div>
    </section>
  </main>
</div>

<!-- visore a schermo intero per le demo -->
<div class="viewer" data-viewer hidden>
  <div class="viewer-bar"><button type="button" data-close>← Torna all'app</button><b data-viewer-t></b><a data-viewer-ext target="_blank" rel="noopener">Apri nel browser ↗</a></div>
  <iframe title="Anteprima" data-viewer-f></iframe>
</div>

<!-- richiesta materiali -->
<dialog class="dlg" data-rich>
  <form class="form" data-rich-f method="dialog">
    <h2>Richiedi materiali</h2>
    <p class="muted small">Indica le quantità. Ti aggiorniamo qui quando sono pronti.</p>
    <div class="mat">
      <?php foreach (MATERIALI as $k => $n): ?><label><span><?= h($n) ?></span><input type="number" name="q_<?= $k ?>" min="0" max="5000" inputmode="numeric" placeholder="0"></label><?php endforeach; ?>
      <label class="mat-altro"><input name="altro" placeholder="Altro (es. roll-up, file personalizzato…)" maxlength="200"><input type="number" name="q_altro" min="0" max="5000" inputmode="numeric" placeholder="0"></label>
    </div>
    <div class="row">
      <label>Consegna<select name="consegna"><option value="ritiro">Ritiro in sede / dal Team Leader</option><option value="spedizione">Spedizione a casa</option></select></label>
      <label class="chk"><input type="checkbox" name="urgente" value="1"> Urgente (mi serve entro 48 ore)</label>
    </div>
    <label>Note<textarea name="note" rows="2" maxlength="600" placeholder="Es. biglietti con il mio numero WhatsApp, vetrofanie per 3 attività già chiuse…"></textarea></label>
    <p class="msg err" data-rich-err hidden></p>
    <div class="dlg-b"><button class="btn-ghost" value="no" formnovalidate>Annulla</button><button class="btn" value="ok">Invia richiesta</button></div>
  </form>
</dialog>
<div class="toast" data-toast hidden></div>

<script>window.PRO = <?= json_encode($APP, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<script src="app.js?v=<?= VER ?>.2" defer></script>
</body>
</html>
