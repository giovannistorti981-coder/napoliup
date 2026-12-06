<?php
// Area riservata dei titolari: ogni attività gestisce la propria vetrina
require_once __DIR__ . '/lib.php';
sesion();
header('X-Robots-Tag: noindex, nofollow');
$t = cargar_tit();
$yo = $_SESSION['tit'] ?? null;
if ($yo && !isset($t[$yo])) { unset($_SESSION['tit']); $yo = null; }
$cs = h($_SESSION['csrf']);

if (isset($_GET['esci'])) { unset($_SESSION['tit']); session_regenerate_id(true); header('Location: /area/'); exit; }

function pagina(string $titolo, callable $corpo) {
  cabecera($titolo . ' | NapoliUp', 'Area riservata alle attività presenti su NapoliUp.', '/area/', '', ['noindex' => true, 'body' => 'page-area']);
  $corpo();
  pie();
}

// ---------------- password dimenticata: link via email valido 1 ora
if (!$yo && isset($_GET['recupera'])) {
  $inviato = false; $err = '';
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$bloq, $marcar] = freno('reset', 5, 3600);
    if ($bloq) $err = 'Troppe richieste. Riprova tra un\'ora.';
    elseif (!csrf_ok()) $err = 'Sessione scaduta, riprova.';
    else {
      $marcar();
      $email = strtolower(limpiar($_POST['email'] ?? '', 120));
      foreach ($t as $k => $x) if ($x['email'] === $email) {
        $tok = bin2hex(random_bytes(24));
        modifica_tit(function (&$tt) use ($k, $tok) { $tt[$k]['reset'] = ['h' => hash('sha256', $tok), 'exp' => time() + 3600]; });
        enviar_mail($email, 'Reimposta la password – NapoliUp', "Ciao {$x['contatto']},\n\nabbiamo ricevuto una richiesta per cambiare la password dell'Area attività di NapoliUp.\n\nApri questo link per sceglierne una nuova (valido 1 ora):\n" . SITE . "/area/?reset=$k.$tok\n\nSe non sei stato tu, ignora questo messaggio: la password resta invariata.\n\nNapoliUp · napoliup.it");
      }
      $inviato = true; // stesso messaggio in ogni caso: non riveliamo chi è registrato
    }
  }
  pagina('Recupera la password', function () use ($inviato, $err, $cs) { ?>
    <section class="auth"><div class="card-f">
      <h1>Password dimenticata?</h1>
      <?php if ($inviato): ?><div class="msg ok">Se l'email è registrata, ti abbiamo inviato un link per scegliere una nuova password. Controlla anche lo spam: il link vale 1 ora.</div>
      <?php else: ?><p class="muted">Scrivi l'email con cui ti sei registrato: ti mandiamo un link per sceglierne una nuova.</p>
        <?php if ($err) echo '<div class="msg err">' . h($err) . '</div>'; ?>
        <form class="form" method="post"><input type="hidden" name="csrf" value="<?= $cs ?>"><label>Email<input type="email" name="email" required autocomplete="username"></label><button class="btn btn-block">Invia il link</button></form>
      <?php endif; ?><p class="muted"><a href="/area/">← Torna all'accesso</a></p>
    </div></section>
  <?php });
  exit;
}
if (!$yo && isset($_GET['reset'])) {
  [$k, $tok] = array_pad(explode('.', (string)$_GET['reset'], 2), 2, '');
  $r = $t[$k]['reset'] ?? null;
  $valido = $r && $r['exp'] > time() && hash_equals($r['h'], hash('sha256', $tok));
  $err = '';
  if ($valido && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $n1 = (string)($_POST['pw1'] ?? '');
    if (!csrf_ok()) $err = 'Sessione scaduta, riprova.';
    elseif (strlen($n1) < 8 || $n1 !== ($_POST['pw2'] ?? '')) $err = 'La password deve avere almeno 8 caratteri e coincidere.';
    else {
      modifica_tit(function (&$tt) use ($k, $n1) { $tt[$k]['hash'] = password_hash($n1, PASSWORD_DEFAULT); unset($tt[$k]['reset']); $tt[$k]['ultimo'] = date('c'); });
      session_regenerate_id(true); $_SESSION['tit'] = $k; $_SESSION['amsg'] = 'Password cambiata ✔';
      header('Location: /area/'); exit;
    }
  }
  pagina('Nuova password', function () use ($valido, $err, $cs) { ?>
    <section class="auth"><div class="card-f"><h1>Scegli una nuova password</h1>
    <?php if (!$valido): ?><div class="msg err">Il link non è valido o è scaduto.</div><p><a href="/area/?recupera=1">Richiedine uno nuovo</a></p>
    <?php else: if ($err) echo '<div class="msg err">' . h($err) . '</div>'; ?>
      <form class="form" method="post"><input type="hidden" name="csrf" value="<?= $cs ?>">
        <label>Nuova password (min. 8 caratteri)<input type="password" name="pw1" minlength="8" required autocomplete="new-password"></label>
        <label>Ripeti la password<input type="password" name="pw2" minlength="8" required autocomplete="new-password"></label>
        <button class="btn btn-block">Salva ed entra</button></form>
    <?php endif; ?></div></section>
  <?php });
  exit;
}

// ---------------- accesso
if (!$yo) {
  $err = '';
  $email = strtolower(limpiar($_POST['email'] ?? ($_GET['email'] ?? ''), 120));
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$bloq, $marcar] = freno('area', 8, 900);
    if ($bloq) $err = 'Troppi tentativi. Attendi 15 minuti.';
    elseif (!csrf_ok()) $err = 'Sessione scaduta, riprova.';
    else {
      $ok = null;
      foreach ($t as $x) if ($x['email'] === $email && password_verify($_POST['pw'] ?? '', $x['hash'])) $ok = $x['id'];
      if ($ok) {
        session_regenerate_id(true); $_SESSION['tit'] = $ok;
        modifica_tit(function (&$tt) use ($ok) { $tt[$ok]['ultimo'] = date('c'); });
        header('Location: /area/'); exit;
      }
      $marcar(); $err = 'Email o password non corretti.';
    }
  }
  pagina('Area attività', function () use ($err, $email, $cs) { ?>
    <section class="auth"><div class="card-f">
      <p class="eyebrow">Area attività</p><h1>Accedi alla tua scheda</h1>
      <p class="muted">Gestisci foto, orari, menu, eventi e social della tua attività.</p>
      <?php if (isset($_GET['esiste'])) echo '<div class="msg ok">Hai già un account con questa email: accedi con la tua password.</div>'; ?>
      <?php if (isset($_GET['eliminato'])) echo '<div class="msg ok">Il tuo account è stato eliminato.</div>'; ?>
      <?php if ($err) echo '<div class="msg err">' . h($err) . '</div>'; ?>
      <form class="form" method="post"><input type="hidden" name="csrf" value="<?= $cs ?>">
        <label>Email<input type="email" name="email" value="<?= h($email) ?>" required autocomplete="username"></label>
        <label>Password<input type="password" name="pw" required autocomplete="current-password"></label>
        <button class="btn btn-block">Entra</button></form>
      <p class="muted">Non hai ancora un account? <a href="/registra/">Registra la tua attività gratis</a><br><a href="/area/?recupera=1">Password dimenticata?</a></p>
    </div></section>
  <?php });
  exit;
}

// ---------------- dati del titolare e della sua scheda
$me = $t[$yo];
$pk = piano_di($me); $plan = piani()[$pk];
$d = cargar();
$idx = !empty($me['scheda']) ? trova($d, $me['scheda']) : null;
$pubblicata = $idx !== null;
if (!$pubblicata && empty($me['bozza'])) { // scheda eliminata dall'admin: si ricomincia
  modifica_tit(function (&$tt) use ($yo) { $tt[$yo]['bozza'] = ['n' => 'La mia attività', 'cat' => 'servizi', 'q' => 'san-lorenzo', 'd' => '']; $tt[$yo]['stato'] = 'attesa'; $tt[$yo]['scheda'] = null; });
  header('Location: /area/'); exit;
}
$F = $pubblicata ? $d[$idx] : $me['bozza'];
$cartella = $pubblicata ? $F['id'] : 'p-' . $yo;
$msg = $_SESSION['amsg'] ?? ''; unset($_SESSION['amsg']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) { http_response_code(400); exit('Sessione scaduta. Torna indietro e ricarica la pagina.'); }
  $a = $_POST['a'] ?? '';
  if ($a === 'elimina') {
    if (!password_verify($_POST['pw0'] ?? '', $me['hash'])) { $_SESSION['amsg'] = 'Password non corretta: account non eliminato.'; header('Location: /area/#account'); exit; }
    if ($pubblicata) modifica_attivita(function (&$dd) use ($F) { if (($i = trova($dd, $F['id'])) !== null) unset($dd[$i]['own']); });
    modifica_tit(function (&$tt) use ($yo) { unset($tt[$yo]); });
    unset($_SESSION['tit']); header('Location: /area/?eliminato=1'); exit;
  }
  $esito = 'Modifiche salvate ✔';
  // applica le modifiche alla scheda ($S) e all'account ($U)
  $applica = function (array &$S, array &$U) use ($a, $plan, $cartella, $pubblicata, &$esito) {
    if ($a === 'dati') {
      foreach (['d' => 160, 'cap' => 10, 'tel' => 40, 'wa' => 40, 'web' => 200, 'email' => 120, 'fb' => 200, 'ig' => 200, 'tt' => 200, 'desc' => 2000] as $k => $m) $S[$k] = limpiar($_POST[$k] ?? '', $m);
      if ($S['web'] && !preg_match('~^https?://~i', $S['web'])) $S['web'] = 'https://' . $S['web'];
      if ($S['email'] && !filter_var($S['email'], FILTER_VALIDATE_EMAIL)) $S['email'] = '';
      foreach (['fb', 'ig', 'tt'] as $k) $S[$k] = social_limpio($k, $S[$k]);
      if (!$pubblicata) {
        $S['n'] = limpiar($_POST['n'] ?? $S['n'], 120) ?: $S['n'];
        if (isset(CATEGORIE[$_POST['cat'] ?? ''])) $S['cat'] = $_POST['cat'];
        if (isset(QUARTIERI[$_POST['q'] ?? ''])) $S['q'] = $_POST['q'];
      }
    } elseif ($a === 'orari') {
      $S['hor'] = [];
      foreach (GIORNI as $i => $g) $S['hor'][$i] = limpiar($_POST['hor'][$i] ?? '', 60);
      $S['hor_nota'] = limpiar($_POST['hor_nota'] ?? '', 160);
    } elseif ($a === 'foto') {
      $S['fotos'] = $S['fotos'] ?? []; $n = 0;
      foreach (files_array('fotos') as $f) {
        if (count($S['fotos']) >= $plan['fotos']) { $esito = 'Hai raggiunto il massimo di foto del tuo piano (' . $plan['fotos'] . ').'; break; }
        if ($r = subir_imagen($f, $cartella)) { $S['fotos'][] = $r; $n++; }
      }
      if (!$n && $esito === 'Modifiche salvate ✔') $esito = 'Non è stato possibile caricare la foto: usa JPG, PNG o WEBP fino a 8 MB.';
    } elseif ($a === 'foto_elimina' || $a === 'foto_copertina') {
      $i = (int)($_POST['i'] ?? -1);
      if (isset($S['fotos'][$i])) {
        $f = $S['fotos'][$i]; array_splice($S['fotos'], $i, 1);
        if ($a === 'foto_elimina') borrar_archivo($f); else array_unshift($S['fotos'], $f);
      }
    } elseif ($a === 'menu' && $plan['menu']) {
      $S['menu'] = $S['menu'] ?? ['txt' => '', 'arch' => []];
      $S['menu']['txt'] = limpiar($_POST['menu_txt'] ?? '', 5000);
      if (!empty($_FILES['menu_img']['tmp_name']) && count($S['menu']['arch'] ?? []) < 4) {
        if ($r = subir_imagen($_FILES['menu_img'], $cartella, 2000)) $S['menu']['arch'][] = $r; else $esito = 'Il menu deve essere un\'immagine (JPG, PNG o WEBP).';
      }
    } elseif ($a === 'menu_elimina' && $plan['menu']) {
      $i = (int)($_POST['i'] ?? -1);
      if (isset($S['menu']['arch'][$i])) { borrar_archivo($S['menu']['arch'][$i]); array_splice($S['menu']['arch'], $i, 1); }
    } elseif ($a === 'evento' && $plan['eventi']) {
      $S['ev'] = $S['ev'] ?? [];
      $fe = $_POST['f'] ?? ''; $ti = limpiar($_POST['ti'] ?? '', 100);
      if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $fe) && $ti && count($S['ev']) < 20) {
        $S['ev'][] = ['f' => $fe, 'h' => limpiar($_POST['h'] ?? '', 20), 'ti' => $ti, 'tx' => limpiar($_POST['tx'] ?? '', 500)];
        usort($S['ev'], fn($x, $y) => strcmp($x['f'], $y['f']));
      } else $esito = 'Indica almeno la data e il titolo dell\'evento.';
    } elseif ($a === 'evento_elimina' && $plan['eventi']) {
      $i = (int)($_POST['i'] ?? -1);
      if (isset($S['ev'][$i])) array_splice($S['ev'], $i, 1);
    } elseif ($a === 'account') {
      $U['contatto'] = limpiar($_POST['contatto'] ?? '', 80) ?: $U['contatto'];
      $U['tel'] = limpiar($_POST['tel_c'] ?? '', 40);
      $n1 = (string)($_POST['pw1'] ?? '');
      if ($n1 !== '') {
        if (!password_verify($_POST['pw0'] ?? '', $U['hash'])) $esito = 'La password attuale non è corretta.';
        elseif (strlen($n1) < 8 || $n1 !== ($_POST['pw2'] ?? '')) $esito = 'La nuova password deve avere almeno 8 caratteri e coincidere.';
        else { $U['hash'] = password_hash($n1, PASSWORD_DEFAULT); $esito = 'Password cambiata ✔'; }
      }
    }
    if (isset($S['ev'])) $S['ev'] = array_values(array_filter($S['ev'], fn($e) => $e['f'] >= date('Y-m-d', strtotime('-1 day'))));
  };
  modifica_tit(function (&$tt) use ($yo, $pubblicata, $F, $applica) {
    $U = &$tt[$yo];
    if ($pubblicata) {
      modifica_attivita(function (&$dd) use ($F, &$U, $applica) {
        if (($i = trova($dd, $F['id'])) === null) return;
        $applica($dd[$i], $U); $dd[$i]['act'] = date('c');
        if (!empty($dd[$i]['own']) && !empty($dd[$i]['d']) && ($dd[$i]['_d'] ?? '') !== $dd[$i]['d']) { $dd[$i]['_d'] = $dd[$i]['d']; $dd[$i]['_geo'] = 1; } // l'admin ricalcola la posizione
      });
    } else $applica($U['bozza'], $U);
    $U['ultimo'] = date('c');
  });
  $_SESSION['amsg'] = $esito;
  header('Location: /area/#' . preg_replace('/_.*/', '', $a)); exit;
}

// ---------------- pannello
$hor = $F['hor'] ?? array_fill(0, 7, '');
$fotos = $F['fotos'] ?? [];
$menu = $F['menu'] ?? ['txt' => '', 'arch' => []];
$ev = $F['ev'] ?? [];
$st = $pubblicata ? (json_leggi(STAT_FILE)[$F['id']] ?? []) : [];
function nascosto($a, $cs) { return '<input type="hidden" name="csrf" value="' . $cs . '"><input type="hidden" name="a" value="' . h($a) . '">'; }
function opzioni($arr, $sel) { $o = ''; foreach ($arr as $k => $v) $o .= '<option value="' . h($k) . '"' . ($k === $sel ? ' selected' : '') . '>' . h($v[0]) . '</option>'; return $o; }
$waVend = numero_wa(cfg('whatsapp_vendite', ''));
$linkUp = $waVend ? 'https://wa.me/' . $waVend . '?text=' . rawurlencode('Ciao, vorrei attivare In Vetrina per ' . $F['n'] . ' su NapoliUp')
  : 'mailto:' . cfg('email_contatto', 'info@napoliup.it') . '?subject=' . rawurlencode('In Vetrina – ' . $F['n']);

pagina('La mia attività', function () use ($me, $F, $pubblicata, $plan, $pk, $cs, $hor, $fotos, $menu, $ev, $msg, $st, $linkUp) { ?>
<section class="area">
  <div class="a-top">
    <div><p class="eyebrow">Area attività</p><h1>Ciao, <?= h(explode(' ', $me['contatto'])[0]) ?></h1><p class="muted"><?= h($F['n']) ?> · <?= h(QUARTIERI[$F['q'] ?? '']['0'] ?? '') ?></p></div>
    <div class="a-acc"><?php if ($pubblicata): ?><a class="btn" href="<?= h(url_att($F)) ?>" target="_blank">Vedi la mia scheda ↗</a><?php endif; ?><a class="btn-ghost" href="/area/?esci=1">Esci</a></div>
  </div>
  <?php if ($msg) echo '<div class="msg ok">' . h($msg) . '</div>'; ?>
  <?php if (isset($_GET['nuovo'])) echo '<div class="msg ok">🎉 Account creato! Completa la scheda con foto, orari e descrizione: la controlliamo e la pubblichiamo al più presto.</div>'; ?>

  <div class="a-kpi">
    <div><span>Stato</span><b><?= $pubblicata ? '✔ Pubblicata' : (($me['stato'] ?? '') === 'rifiutata' ? 'Non pubblicata' : '⏳ In verifica') ?></b></div>
    <div><span>Piano</span><b><?= h($plan['nome']) ?></b><?= $pk === 'vetrina' && !empty($me['scade']) ? '<small>fino al ' . h(date('d/m/Y', strtotime($me['scade']))) . '</small>' : '' ?></div>
    <div><span>Foto</span><b><?= count($fotos) ?> / <?= $plan['fotos'] ?></b></div>
    <?php if ($pubblicata): ?><div><span>Visite alla scheda</span><b><?= $plan['stat'] ? num($st['v'] ?? 0) : '🔒' ?></b></div><?php endif; ?>
  </div>
  <?php if ($pk !== 'vetrina'): ?><div class="a-up"><div><b>⭐ Passa a In Vetrina</b> · in cima al tuo quartiere e alla tua categoria, badge in evidenza, fino a 12 foto, menu, eventi e statistiche. <span class="muted"><?= h(piani()['vetrina']['prezzo']) ?></span></div><a class="btn" href="<?= h($linkUp) ?>" target="_blank" rel="noopener">Attiva In Vetrina</a></div><?php endif; ?>

  <nav class="a-nav"><a href="#dati">Dati</a><a href="#orari">Orari</a><a href="#foto">Foto</a><a href="#menu">Menu</a><a href="#evento">Eventi</a><?php if ($pubblicata): ?><a href="#stat">Statistiche</a><?php endif; ?><a href="#account">Account</a></nav>

  <section class="a-box" id="dati"><h2>Dati dell'attività</h2>
    <form class="form" method="post"><?= nascosto('dati', $cs) ?>
      <?php if (!$pubblicata): ?>
      <label>Nome dell'attività<input name="n" value="<?= h($F['n']) ?>" maxlength="120" required></label>
      <div class="row"><label>Categoria<select name="cat"><?= opzioni(CATEGORIE, $F['cat'] ?? '') ?></select></label><label>Quartiere<select name="q"><?= opzioni(QUARTIERI, $F['q'] ?? '') ?></select></label></div>
      <?php else: ?><p class="muted">Per cambiare nome, categoria o quartiere scrivici: li aggiorniamo noi dopo una verifica.</p><?php endif; ?>
      <div class="row"><label>Indirizzo<input name="d" value="<?= h($F['d'] ?? '') ?>" maxlength="160"></label><label class="w-s">CAP<input name="cap" value="<?= h($F['cap'] ?? '') ?>" maxlength="10" inputmode="numeric"></label></div>
      <div class="row"><label>Telefono<input name="tel" value="<?= h($F['tel'] ?? '') ?>" maxlength="40" inputmode="tel"></label><label>WhatsApp (pulsante per i clienti)<input name="wa" value="<?= h($F['wa'] ?? '') ?>" maxlength="40" inputmode="tel" placeholder="+39 3…"></label></div>
      <div class="row"><label>Sito web<input name="web" value="<?= h($F['web'] ?? '') ?>" maxlength="200" placeholder="https://"></label><label>Email pubblica<input name="email" type="email" value="<?= h($F['email'] ?? '') ?>" maxlength="120"></label></div>
      <div class="row row3"><label>Instagram<input name="ig" value="<?= h($F['ig'] ?? '') ?>" maxlength="200" placeholder="@tuaattivita"></label><label>Facebook<input name="fb" value="<?= h($F['fb'] ?? '') ?>" maxlength="200" placeholder="facebook.com/…"></label><label>TikTok<input name="tt" value="<?= h($F['tt'] ?? '') ?>" maxlength="200" placeholder="@tuaattivita"></label></div>
      <label>Descrizione: cosa vi rende speciali, specialità, servizi<textarea name="desc" rows="6" maxlength="2000"><?= h($F['desc'] ?? '') ?></textarea></label>
      <button class="btn">Salva i dati</button>
    </form></section>

  <section class="a-box" id="orari"><h2>Orari</h2>
    <form class="form" method="post"><?= nascosto('orari', $cs) ?>
      <div class="a-hor"><?php foreach (GIORNI as $i => $g): ?><label><?= $g ?><input name="hor[<?= $i ?>]" value="<?= h($hor[$i] ?? '') ?>" placeholder="9:00–13:00 / 16:00–20:00 oppure Chiuso" maxlength="60"></label><?php endforeach; ?></div>
      <label>Nota (festivi, chiusura estiva…)<input name="hor_nota" value="<?= h($F['hor_nota'] ?? '') ?>" maxlength="160"></label>
      <button class="btn">Salva gli orari</button></form></section>

  <section class="a-box" id="foto"><h2>Foto <small>(<?= count($fotos) ?>/<?= $plan['fotos'] ?>)</small></h2>
    <div class="a-fotos"><?php foreach ($fotos as $i => $f): ?>
      <div class="a-foto"><img src="<?= h($f) ?>" alt=""><?= $i === 0 ? '<span class="pill pill-ok">Copertina</span>' : '' ?>
        <div><?php if ($i): ?><form method="post"><?= nascosto('foto_copertina', $cs) ?><input type="hidden" name="i" value="<?= $i ?>"><button>★ Copertina</button></form><?php endif; ?>
        <form method="post" onsubmit="return confirm('Eliminare questa foto?')"><?= nascosto('foto_elimina', $cs) ?><input type="hidden" name="i" value="<?= $i ?>"><button class="no">Elimina</button></form></div></div>
    <?php endforeach; if (!$fotos) echo '<p class="muted">Nessuna foto per ora. La prima sarà la copertina della scheda.</p>'; ?></div>
    <?php if (count($fotos) < $plan['fotos']): ?>
    <form class="form" method="post" enctype="multipart/form-data"><?= nascosto('foto', $cs) ?>
      <label>Carica foto (JPG, PNG o WEBP, max 8 MB)<input type="file" name="fotos[]" accept="image/*" <?= $plan['fotos'] > 1 ? 'multiple' : '' ?> required></label>
      <button class="btn">Carica</button></form>
    <?php else: ?><p class="muted"><?= $plan['fotos'] > 1 ? 'Hai raggiunto il numero massimo di foto.' : 'Con la scheda base hai 1 foto. Con In Vetrina fino a 12.' ?></p><?php endif; ?>
  </section>

  <section class="a-box<?= $plan['menu'] ? '' : ' lock' ?>" id="menu"><h2>Menu e listino <?= $plan['menu'] ? '' : '<small>⭐ In Vetrina</small>' ?></h2>
    <?php if ($plan['menu']): ?>
    <form class="form" method="post" enctype="multipart/form-data"><?= nascosto('menu', $cs) ?>
      <label>Una voce per riga, con il prezzo alla fine. Per un titolo di sezione inizia la riga con #<textarea name="menu_txt" rows="9" maxlength="5000" placeholder="# Pizze&#10;Margherita – 6 €&#10;Marinara – 5 €&#10;# Fritti&#10;Frittatina di pasta – 2,50 €"><?= h($menu['txt'] ?? '') ?></textarea></label>
      <label>Oppure carica la foto del menu (fino a 4)<input type="file" name="menu_img" accept="image/*"></label>
      <button class="btn">Salva il menu</button></form>
    <div class="a-fotos"><?php foreach ($menu['arch'] ?? [] as $i => $f): ?><div class="a-foto"><img src="<?= h($f) ?>" alt=""><form method="post" onsubmit="return confirm('Eliminare?')"><?= nascosto('menu_elimina', $cs) ?><input type="hidden" name="i" value="<?= $i ?>"><button class="no">Elimina</button></form></div><?php endforeach; ?></div>
    <?php else: ?><p class="muted">Pubblica menu, listino prezzi o servizi con le relative tariffe. Disponibile con In Vetrina.</p><?php endif; ?>
  </section>

  <section class="a-box<?= $plan['eventi'] ? '' : ' lock' ?>" id="evento"><h2>Eventi e offerte <?= $plan['eventi'] ? '' : '<small>⭐ In Vetrina</small>' ?></h2>
    <?php if ($plan['eventi']): ?>
    <?php foreach ($ev as $i => $e): ?><div class="a-ev"><div><b><?= h(date('d/m/Y', strtotime($e['f']))) ?> <?= h($e['h']) ?></b> · <?= h($e['ti']) ?><br><small><?= h($e['tx']) ?></small></div>
      <form method="post"><?= nascosto('evento_elimina', $cs) ?><input type="hidden" name="i" value="<?= $i ?>"><button class="no">Elimina</button></form></div><?php endforeach; ?>
    <form class="form" method="post"><?= nascosto('evento', $cs) ?>
      <div class="row"><label>Data<input type="date" name="f" required min="<?= date('Y-m-d') ?>"></label><label>Ora<input name="h" maxlength="20" placeholder="21:00"></label></div>
      <label>Titolo<input name="ti" maxlength="100" required placeholder="Serata jazz dal vivo · Menu del Natale · Sconto 20% sui tagli"></label>
      <label>Descrizione<textarea name="tx" rows="2" maxlength="500"></textarea></label>
      <button class="btn">Aggiungi</button></form>
    <?php else: ?><p class="muted">Serate, degustazioni, promozioni, saldi: i tuoi eventi e le tue offerte sulla scheda. Disponibile con In Vetrina.</p><?php endif; ?>
  </section>

  <?php if ($pubblicata): ?>
  <section class="a-box<?= $plan['stat'] ? '' : ' lock' ?>" id="stat"><h2>Statistiche <?= $plan['stat'] ? '' : '<small>⭐ In Vetrina</small>' ?></h2>
    <?php if ($plan['stat']): $mesi = $st['m'] ?? []; $max = max([1] + array_values($mesi)); ?>
      <div class="a-kpi a-kpi-s"><div><span>Visite totali</span><b><?= num($st['v'] ?? 0) ?></b></div><div><span>Chiamate</span><b><?= num($st['tel'] ?? 0) ?></b></div><div><span>WhatsApp</span><b><?= num($st['wa'] ?? 0) ?></b></div><div><span>Indicazioni</span><b><?= num($st['map'] ?? 0) ?></b></div><div><span>Sito e social</span><b><?= num(($st['web'] ?? 0) + ($st['soc'] ?? 0)) ?></b></div></div>
      <div class="bars" role="img" aria-label="Visite degli ultimi 6 mesi"><?php for ($k = 5; $k >= 0; $k--) { $m = date('Y-m', strtotime("first day of -$k month")); $n = $mesi[$m] ?? 0;
        echo '<div><i style="height:' . max(2, round($n / $max * 100)) . '%"></i><b>' . num($n) . '</b><span>' . ['gen', 'feb', 'mar', 'apr', 'mag', 'giu', 'lug', 'ago', 'set', 'ott', 'nov', 'dic'][(int)substr($m, 5) - 1] . '</span></div>'; } ?></div>
    <?php else: ?><p class="muted">Scopri quante persone visitano la tua scheda e quante ti chiamano, ti scrivono su WhatsApp o chiedono le indicazioni. Disponibile con In Vetrina.</p><?php endif; ?>
  </section>
  <?php endif; ?>

  <section class="a-box" id="account"><h2>Il mio account</h2>
    <form class="form" method="post"><?= nascosto('account', $cs) ?>
      <p class="muted">Email di accesso: <b><?= h($me['email']) ?></b></p>
      <div class="row"><label>Nome e cognome<input name="contatto" value="<?= h($me['contatto']) ?>" maxlength="80"></label><label>Il tuo telefono (non pubblico)<input name="tel_c" value="<?= h($me['tel'] ?? '') ?>" maxlength="40"></label></div>
      <div class="row row3"><label>Password attuale<input type="password" name="pw0" autocomplete="current-password"></label><label>Nuova password<input type="password" name="pw1" minlength="8" autocomplete="new-password"></label><label>Ripeti la nuova<input type="password" name="pw2" autocomplete="new-password"></label></div>
      <button class="btn">Salva</button></form>
    <details class="muted a-del"><summary>Elimina il mio account</summary>
      <form class="form" method="post" onsubmit="return confirm('Sei sicuro? Account e dati personali verranno eliminati.')"><input type="hidden" name="csrf" value="<?= $cs ?>"><input type="hidden" name="a" value="elimina">
        <label>Conferma con la password<input type="password" name="pw0" required></label><button class="btn-ghost">Elimina account</button></form></details>
  </section>
</section>
<?php });
