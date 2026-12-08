<?php
// Pannello di gestione NapoliUp
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/osm.php';
require_once __DIR__ . '/promoter/lib-promoter.php';
session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Strict']);
session_name('nupadm');
session_start();
header('X-Robots-Tag: noindex, nofollow');
$hash = cfg('admin_hash', '');

if (isset($_GET['esci'])) { session_destroy(); header('Location: admin.php'); exit; }
function adm_testa($titolo) { ?><!DOCTYPE html><html lang="it"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><?= h($titolo) ?> – NapoliUp admin</title><link rel="icon" href="/assets/img/icon.svg"><link rel="stylesheet" href="/assets/css/napoliup.css?v=<?= VER ?>"><link rel="stylesheet" href="/assets/css/admin.css?v=<?= VER ?>"></head><body class="adm-body"><?php }

// ---- accesso (con freno ai tentativi)
if (empty($_SESSION['ok'])) {
  $err = '';
  $setup = !$hash;
  if ($setup && $_SERVER['REQUEST_METHOD'] === 'POST') { // primo avvio: si sceglie la password con il codice ricevuto
    [$bloq, $marcar] = freno('setup', 5, 3600);
    $imp = @include PRIV . '/setup.php';
    $n1 = (string)($_POST['pw1'] ?? '');
    if ($bloq) $err = 'Troppi tentativi. Riprova tra un\'ora.';
    elseif (!is_string($imp) || !hash_equals($imp, hash('sha256', strtoupper(trim($_POST['codice'] ?? ''))))) { $marcar(); $err = 'Codice di attivazione non valido.'; }
    elseif (strlen($n1) < 10 || $n1 !== ($_POST['pw2'] ?? '')) $err = 'La password deve avere almeno 10 caratteri e coincidere.';
    else {
      file_put_contents(PRIV . '/config.php', "<?php\nreturn " . var_export(['admin_hash' => password_hash($n1, PASSWORD_DEFAULT)], true) . ";\n", LOCK_EX);
      session_regenerate_id(true); $_SESSION['ok'] = 1; $_SESSION['csrf'] = bin2hex(random_bytes(16)); $_SESSION['msg'] = 'Pannello attivato ✔ Completa le Impostazioni (email, WhatsApp, social) e avvia l\'importazione delle attività.';
      header('Location: admin.php?tab=imp'); exit;
    }
  }
  if ($setup) {
    adm_testa('Attivazione'); ?>
  <section class="auth"><div class="card-f"><a class="brand" href="/"><?= logo_svg(40) ?><span class="brand-w">napoli<b>up</b></span></a><h1>Attiva il pannello</h1>
  <p class="muted">Primo accesso: inserisci il codice di attivazione che hai ricevuto e scegli la password del pannello.</p>
  <?php if ($err) echo '<div class="msg err">' . h($err) . '</div>'; ?>
  <form class="form" method="post"><label>Codice di attivazione<input name="codice" required autocomplete="off"></label><label>Nuova password (min. 10 caratteri)<input type="password" name="pw1" minlength="10" required autocomplete="new-password"></label><label>Ripeti la password<input type="password" name="pw2" minlength="10" required autocomplete="new-password"></label><button class="btn btn-block">Attiva</button></form></div></section></body></html><?php
    exit;
  }
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$bloq, $marcar] = freno('admin', 8, 900);
    if ($bloq) $err = 'Troppi tentativi. Riprova tra 15 minuti.';
    elseif (password_verify($_POST['pw'] ?? '', $hash)) { session_regenerate_id(true); $_SESSION['ok'] = 1; $_SESSION['csrf'] = bin2hex(random_bytes(16)); header('Location: admin.php'); exit; }
    else { $marcar(); $err = 'Password errata.'; }
  }
  adm_testa('Accesso'); ?>
  <section class="auth"><div class="card-f"><a class="brand" href="/"><?= logo_svg(40) ?><span class="brand-w">napoli<b>up</b></span></a><h1>Pannello di gestione</h1>
  <?php if ($err) echo '<div class="msg err">' . h($err) . '</div>'; ?>
  <form class="form" method="post"><label>Password<input type="password" name="pw" autofocus required autocomplete="current-password"></label><button class="btn btn-block">Entra</button></form></div></section></body></html><?php
  exit;
}
$csrf = $_SESSION['csrf'];
$C = h($csrf);
function adm_ok() { return hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? ''); }

// ---- App Promoter: allegati e controllo nuovi messaggi
if (isset($_GET['pfile'])) pro_invia_file((string)$_GET['pfile'], (string)($_GET['n'] ?? ''), !empty($_GET['dl']));
if (isset($_GET['pnuovi'])) { header('Content-Type: application/json'); $c = chat_leggi(); echo json_encode(['seq' => $c['seq'], 'nl' => chat_non_letti_admin()]); exit; }

// ---- importazione OpenStreetMap (chiamate AJAX, un quartiere per volta)
if (($_POST['a'] ?? '') === 'osm') {
  header('Content-Type: application/json; charset=utf-8');
  if (!adm_ok()) { echo json_encode(['err' => 'Sessione scaduta']); exit; }
  @set_time_limit(300); ignore_user_abort(true);
  try {
    $step = (int)($_POST['step'] ?? 0);
    if ($step === 0) { $l = osm_quartieri(); echo json_encode(['tot' => count($l), 'nomi' => array_column($l, 'nome')]); exit; }
    $l = json_leggi(OSM_QFILE);
    if (!isset($l[$step - 1])) { echo json_encode(['fine' => true]); exit; }
    [$n, $a, $e] = osm_importa_quartiere($l[$step - 1]);
    json_scrivi(PRIV . '/osm_ultimo.json', ['data' => date('c'), 'step' => $step, 'tot' => count($l)]);
    echo json_encode(['nome' => $l[$step - 1]['nome'], 'nuove' => $n, 'agg' => $a, 'el' => $e, 'totale' => count(cargar_fresco())]);
  } catch (Throwable $ex) { echo json_encode(['err' => $ex->getMessage()]); }
  exit;
}
function cargar_fresco() { return json_leggi(DATA_FILE); }

// ---- esportazione CSV dei titolari
if (isset($_GET['csv'])) {
  $tit = cargar_tit(); $d = cargar(); $porId = array_column($d, null, 'id');
  header('Content-Type: text/csv; charset=UTF-8');
  header('Content-Disposition: attachment; filename="titolari-napoliup-' . date('Y-m-d') . '.csv"');
  $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
  fputcsv($o, ['Nome', 'Email', 'Telefono', 'Attività', 'Quartiere', 'Stato', 'Piano', 'Scadenza', 'Interesse', 'Registrato', 'Ultimo accesso'], ';');
  foreach ($tit as $u) {
    $L = $porId[$u['scheda'] ?? ''] ?? ($u['bozza'] ?? []);
    fputcsv($o, [$u['contatto'], $u['email'], $u['tel'] ?? '', $L['n'] ?? '', quartiere_nome($L['q'] ?? ''), $u['stato'], piani()[piano_di($u)]['nome'], $u['scade'] ?? '', $u['interesse'] ?? '', substr($u['creato'], 0, 10), substr($u['ultimo'] ?? '', 0, 10)], ';');
  }
  exit;
}

// ---- azioni
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!adm_ok()) { http_response_code(400); exit('Sessione scaduta: torna indietro e ricarica.'); }
  $a = $_POST['a'] ?? ''; $msg = '';
  $u = $_POST['u'] ?? '';
  // -- titolari
  if (str_starts_with($a, 't_')) {
    $msg = modifica_tit(function (&$tit) use ($a, $u) {
      if (!isset($tit[$u])) return 'Titolare non trovato.';
      $T = &$tit[$u];
      if ($a === 't_approva') {
        return modifica_attivita(function (&$d) use (&$T, $u) {
          $b = $T['bozza'] ?? []; $li = null;
          $dest = $T['rivendica'] ?? ($T['scheda'] ?? null);
          if ($dest && ($i = trova($d, $dest)) !== null && (empty($d[$i]['own']) || $d[$i]['own'] === $u)) $li = $i;
          if ($li !== null) { // rivendica una scheda esistente: si uniscono i dati
            $prima = $d[$li]['d'] ?? '';
            $d[$li] = array_merge($d[$li], array_filter($b, fn($v) => $v !== '' && $v !== []));
            if (($d[$li]['d'] ?? '') !== $prima) $d[$li]['_geo'] = 1;
          } else {
            $b['id'] = nuevo_id($d, $b['n'] . '-' . quartiere_nome($b['q'] ?? '')); $b['_geo'] = 1;
            $d[] = $b; $li = count($d) - 1;
          }
          $d[$li]['own'] = $u; $d[$li]['v'] = true; $d[$li]['man'] = 1; $d[$li]['dest'] = piano_di($T) === 'vetrina'; $d[$li]['act'] = date('c');
          if (!empty($d[$li]['_geo']) && ($g = geocodifica($d[$li]))) { $d[$li]['lat'] = $g[0]; $d[$li]['lon'] = $g[1]; unset($d[$li]['_geo']); }
          $T['scheda'] = $d[$li]['id']; $T['stato'] = 'attiva'; $T['rivendica'] = null; unset($T['bozza']);
          enviar_mail($T['email'], 'La tua scheda su NapoliUp è online', "Ciao {$T['contatto']},\n\nla scheda di {$d[$li]['n']} è ora pubblicata su NapoliUp:\n" . SITE . url_att($d[$li]) . "\n\nPuoi aggiornare foto, orari e contatti quando vuoi dall'Area attività:\n" . SITE . "/area/\n\nNapoliUp · napoliup.it");
          return 'Pubblicata: ' . $d[$li]['n'];
        });
      }
      if ($a === 't_rifiuta') { $T['stato'] = 'rifiutata'; return 'Segnata come non pubblicata.'; }
      if ($a === 't_piano') {
        $T['piano'] = $_POST['piano'] === 'vetrina' ? 'vetrina' : 'gratis';
        $T['scade'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['scade'] ?? '') ? $_POST['scade'] : null;
        $vet = piano_di($T) === 'vetrina'; $sid = $T['scheda'] ?? '';
        if ($sid) modifica_attivita(function (&$d) use ($sid, $vet) { if (($i = trova($d, $sid)) !== null) $d[$i]['dest'] = $vet; });
        return 'Piano di ' . $T['email'] . ': ' . piani()[piano_di($T)]['nome'] . ($T['scade'] ? ' fino al ' . date('d/m/Y', strtotime($T['scade'])) : '');
      }
      if ($a === 't_pw') {
        $nuova = substr(str_replace(['+', '/', '='], '', base64_encode(random_bytes(9))), 0, 10);
        $T['hash'] = password_hash($nuova, PASSWORD_DEFAULT);
        return 'Nuova password per ' . $T['email'] . ': ' . $nuova . '  (comunicala al titolare: la vedi solo ora)';
      }
      if ($a === 't_elimina') {
        modifica_attivita(function (&$d) use ($u) { foreach ($d as $i => $x) if (($x['own'] ?? '') === $u) unset($d[$i]['own']); });
        $e = $T['email']; unset($T); unset($tit[$u]); return 'Account eliminato: ' . $e;
      }
      return '';
    });
  }
  // -- attività
  elseif (in_array($a, ['v', 'dest', 'elimina', 'modifica', 'nuova', 'geo'], true)) {
    $id = $_POST['id'] ?? '';
    $msg = modifica_attivita(function (&$d) use ($a, $id) {
      if ($a === 'nuova') {
        $n = ['n' => limpiar($_POST['n'] ?? '', 120), 'cat' => isset(CATEGORIE[$_POST['cat'] ?? '']) ? $_POST['cat'] : 'servizi', 'q' => is_luogo($_POST['q'] ?? '') ? $_POST['q'] : 'san-lorenzo',
          'sub' => limpiar($_POST['sub'] ?? '', 60), 'd' => limpiar($_POST['d'] ?? '', 160), 'tel' => limpiar($_POST['tel'] ?? '', 40), 'web' => limpiar($_POST['web'] ?? '', 200), 'v' => !empty($_POST['v']), 'dest' => false, 'man' => 1, 'act' => date('c')];
        if (!$n['n']) return 'Inserisci almeno il nome.';
        if (!$n['sub']) $n['sub'] = CATEGORIE[$n['cat']][0];
        $n['id'] = nuevo_id($d, $n['n'] . '-' . quartiere_nome($n['q']));
        if ($g = geocodifica($n)) { $n['lat'] = $g[0]; $n['lon'] = $g[1]; }
        $d[] = $n; return 'Aggiunta: ' . $n['n'] . (!empty($n['lat']) ? '' : ' (posizione sulla mappa non trovata)');
      }
      if ($a === 'geo') {
        $fatti = 0; $t0 = time();
        foreach ($d as $i => $x) {
          if (empty($x['_geo']) && !empty($x['lat'])) continue;
          if (time() - $t0 > 20) break;
          if ($g = geocodifica($x)) { $d[$i]['lat'] = $g[0]; $d[$i]['lon'] = $g[1]; $fatti++; }
          unset($d[$i]['_geo']);
        }
        return "Posizionate sulla mappa $fatti attività.";
      }
      if (($i = trova($d, $id)) === null) return 'Attività non trovata.';
      if ($a === 'v' || $a === 'dest') { $d[$i][$a] = empty($d[$i][$a]); $d[$i]['man'] = 1; return 'Aggiornata: ' . $d[$i]['n']; }
      if ($a === 'elimina') { $n = $d[$i]['n']; foreach ($d[$i]['fotos'] ?? [] as $f) borrar_archivo($f); array_splice($d, $i, 1); return 'Eliminata: ' . $n; }
      if ($a === 'modifica') {
        foreach (['n' => 120, 'sub' => 60, 'd' => 160, 'cap' => 10, 'tel' => 40, 'wa' => 40, 'web' => 200, 'email' => 120, 'desc' => 2000, 'tag' => 200] as $k => $m) $d[$i][$k] = limpiar($_POST[$k] ?? '', $m);
        foreach (['fb', 'ig', 'tt'] as $k) $d[$i][$k] = social_limpio($k, $_POST[$k] ?? '');
        if ($d[$i]['web'] && !preg_match('~^https?://~i', $d[$i]['web'])) $d[$i]['web'] = 'https://' . $d[$i]['web'];
        if (isset(CATEGORIE[$_POST['cat'] ?? ''])) $d[$i]['cat'] = $_POST['cat'];
        if (is_luogo($_POST['q'] ?? '')) $d[$i]['q'] = $_POST['q'];
        if (!empty($_FILES['foto']['tmp_name']) && ($r = subir_imagen($_FILES['foto'], $d[$i]['id']))) { $d[$i]['fotos'] = $d[$i]['fotos'] ?? []; array_unshift($d[$i]['fotos'], $r); }
        if (!empty($_POST['regeo']) && ($g = geocodifica($d[$i]))) { $d[$i]['lat'] = $g[0]; $d[$i]['lon'] = $g[1]; }
        $d[$i]['man'] = 1; $d[$i]['act'] = date('c');
        return 'Salvata: ' . $d[$i]['n'];
      }
      return '';
    });
  }
  // -- banner
  elseif (in_array($a, ['b_salva', 'b_elimina', 'b_onoff'], true)) {
    $msg = con_blocco(BAN_FILE, function (&$B) use ($a) {
      $id = preg_replace('/[^a-z0-9]/', '', $_POST['bid'] ?? '');
      $k = null; foreach ($B as $i => $b) if ($b['id'] === $id) $k = $i;
      if ($a === 'b_elimina' && $k !== null) { borrar_archivo($B[$k]['img']); borrar_archivo($B[$k]['img_m'] ?? ''); $t = $B[$k]['titolo']; array_splice($B, $k, 1); return 'Banner eliminato: ' . $t; }
      if ($a === 'b_onoff' && $k !== null) { $B[$k]['on'] = empty($B[$k]['on']); return 'Banner ' . ($B[$k]['on'] ? 'attivato' : 'sospeso') . ': ' . $B[$k]['titolo']; }
      if ($a === 'b_salva') {
        $b = $k !== null ? $B[$k] : ['id' => bin2hex(random_bytes(5)), 'creato' => date('c'), 'on' => true, 'img' => ''];
        $b['titolo'] = limpiar($_POST['titolo'] ?? '', 100) ?: 'Banner';
        $b['cliente'] = limpiar($_POST['cliente'] ?? '', 100);
        $b['url'] = limpiar($_POST['url'] ?? '', 300);
        if ($b['url'] && !preg_match('~^https?://~i', $b['url'])) $b['url'] = 'https://' . $b['url'];
        $b['alt'] = limpiar($_POST['alt'] ?? '', 150);
        $b['pos'] = isset(POS_BANNER[$_POST['pos'] ?? '']) ? $_POST['pos'] : 'home';
        $b['dal'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['dal'] ?? '') ? $_POST['dal'] : '';
        $b['al'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['al'] ?? '') ? $_POST['al'] : '';
        $b['cat'] = array_values(array_intersect((array)($_POST['bcat'] ?? []), array_keys(CATEGORIE)));
        $b['q'] = array_values(array_intersect((array)($_POST['bq'] ?? []), array_keys(luoghi_menu())));
        $b['z'] = array_values(array_intersect((array)($_POST['bz'] ?? []), array_keys(zone_banner())));
        $b['escl'] = !empty($_POST['escl']);
        $b['testo'] = limpiar($_POST['testo'] ?? '', 110);
        // attività collegata: id o link della scheda (es. https://napoliup.it/attivita/pizzeria-x/)
        $att = trim((string)($_POST['att'] ?? ''));
        if (preg_match('~/attivita/([a-z0-9-]+)~', $att, $mm)) $att = $mm[1];
        $att = preg_replace('/[^a-z0-9-]/', '', $att);
        if ($att && trova(cargar(), $att) === null) return 'Scheda non trovata: «' . $att . '». Incolla il link della scheda o il suo codice.';
        $b['att'] = $att;
        $b['prezzo'] = limpiar($_POST['prezzo'] ?? '', 40);
        foreach (['img' => 'img', 'img_m' => 'img_m'] as $campo => $f) if (!empty($_FILES[$f]['tmp_name'])) {
          if ($r = subir_imagen($_FILES[$f], 'banner', 2400)) { borrar_archivo($b[$campo] ?? ''); $b[$campo] = $r; } else return 'Immagine non valida: usa JPG, PNG o WEBP fino a 8 MB.';
        }
        if (!empty($_POST['img_via']) && $b['att']) { borrar_archivo($b['img']); borrar_archivo($b['img_m'] ?? ''); $b['img'] = $b['img_m'] = ''; }
        if (!$b['img'] && !$b['att']) return 'Carica l\'immagine del banner, oppure collega la scheda dell\'attività per crearlo in automatico.';
        if ($k !== null) $B[$k] = $b; else $B[] = $b;
        $avv = '';
        if ($b['pos'] === 'evidenza' && $b['on']) { // stessa pagina già piena?
          $alt = array_filter($B, fn($o) => $o['id'] !== $b['id'] && !empty($o['on']) && ($o['pos'] ?? '') === 'evidenza' && (empty($o['al']) || $o['al'] >= date('Y-m-d'))
            && (array)($o['cat'] ?? []) == $b['cat'] && (array)($o['q'] ?? []) == $b['q'] && (array)($o['z'] ?? []) == $b['z']);
          if (count($alt) >= EVID_MAX) $avv = ' · Attenzione: su questa pagina ci sono già ' . count($alt) . ' banner in rotazione (massimo consigliato ' . EVID_MAX . ').';
          elseif ($alt && ($b['escl'] || array_filter($alt, fn($o) => !empty($o['escl'])))) $avv = ' · Attenzione: c\'è un banner in esclusiva sulla stessa pagina, si vedrà solo quello.';
        }
        return 'Banner salvato: ' . $b['titolo'] . $avv;
      }
      return '';
    });
  }
  // -- listino pubblicità (riservato)
  elseif ($a === 'l_salva') {
    $righe = [];
    foreach ((array)($_POST['ln'] ?? []) as $i => $n) {
      $n = limpiar($n, 80); if ($n === '') continue;
      $pr = fn($k) => limpiar($_POST[$k][$i] ?? '', 12);
      $righe[] = ['nome' => $n, 'desc' => limpiar($_POST['ld'][$i] ?? '', 200), 'm1' => $pr('l1'), 'm3' => $pr('l3'), 'm12' => $pr('l12')];
    }
    json_scrivi(LISTINO_FILE, ['righe' => $righe ?: LISTINO_BASE['righe'], 'note' => limpiar($_POST['lnote'] ?? '', 2000), 'agg' => date('c')]);
    $msg = 'Listino salvato: le promoter lo vedono subito nell\'app.';
  }
  elseif ($a === 'l_base') { @unlink(LISTINO_FILE); $msg = 'Listino riportato ai prezzi proposti.'; }
  // -- App Promoter
  elseif (str_starts_with($a, 'p_')) {
    $pid = preg_replace('/[^a-f0-9]/', '', $_POST['pid'] ?? '');
    if ($a === 'p_nuova') {
      $email = mb_strtolower(limpiar($_POST['email'] ?? '', 120));
      $nuova = pro_password();
      $msg = pro_modifica(function (&$X) use ($email, $nuova) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return 'Email non valida.';
        foreach ($X as $p) if (mb_strtolower($p['email']) === $email) return 'Esiste già una promoter con questa email.';
        $id = bin2hex(random_bytes(5));
        $X[$id] = ['id' => $id, 'nome' => limpiar($_POST['nome'] ?? '', 80) ?: $email, 'email' => $email, 'tel' => limpiar($_POST['tel'] ?? '', 40), 'zona' => limpiar($_POST['zona'] ?? '', 80),
          'tesserino' => limpiar($_POST['tesserino'] ?? '', 30), 'ruolo' => limpiar($_POST['ruolo'] ?? 'Promoter', 30), 'stato' => 'attiva', 'hash' => password_hash($nuova, PASSWORD_DEFAULT), 'creato' => date('c')];
        $_POST['ret_pr'] = $id;
        return 'Accesso creato per ' . $X[$id]['nome'] . '. Email: ' . $email . ' · Password: ' . $nuova . '  (la vedi solo ora: comunicala alla promoter con il link ' . SITE . '/promoter/)';
      });
    } elseif ($a === 'p_promo' || $a === 'p_promo_del') {
      $msg = con_blocco(PROMO_FILE, function (&$L) use ($a) {
        if ($a === 'p_promo_del') { $id = $_POST['prid'] ?? ''; $L = array_values(array_filter($L, fn($x) => $x['id'] !== $id)); return 'Promo eliminata.'; }
        $t = limpiar($_POST['titolo'] ?? '', 100); if (!$t) return 'Scrivi il titolo della promo.';
        $L[] = ['id' => bin2hex(random_bytes(4)), 'titolo' => $t, 'testo' => limpiar($_POST['testo'] ?? '', 600), 'codice' => strtoupper(limpiar($_POST['codice'] ?? '', 30)),
          'al' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['al'] ?? '') ? $_POST['al'] : '', 'creato' => date('c')];
        return 'Promo pubblicata nell\'app: ' . $t;
      });
    } elseif ($a === 'p_msg' || $a === 'p_rstato') {
      $file = !empty($_FILES['file']['tmp_name']) ? pro_salva_file($_FILES['file']) : null;
      if (!empty($_FILES['file']['tmp_name']) && !$file) $msg = 'Allegato non valido: PDF, JPG o PNG fino a 10 MB.';
      else $msg = chat_modifica(function (&$c) use ($a, $pid, $file) {
        if (!isset(pro_tutti()[$pid])) return 'Promoter non trovata.';
        if ($a === 'p_rstato') {
          $mid = (int)($_POST['mid'] ?? 0); $st = $_POST['stato'] ?? '';
          if (!isset(STATI_RICH[$st])) return '';
          foreach ($c['conv'][$pid]['m'] ?? [] as $i => $m) if ($m['id'] === $mid && $m['tipo'] === 'rich') {
            if (($m['stato'] ?? '') === $st) return '';
            $c['conv'][$pid]['m'][$i]['stato'] = $st;
            $voci = implode(', ', array_map(fn($v) => $v[1] . ' × ' . $v[0], $m['voci']));
            chat_aggiungi($c, $pid, 'a', ['tipo' => 'stato', 't' => 'Richiesta del ' . date('d/m', strtotime($m['q'])) . ' (' . mb_strimwidth($voci, 0, 80, '…') . '): ' . STATI_RICH[$st]]);
            return 'Stato aggiornato: ' . STATI_RICH[$st];
          }
          return 'Richiesta non trovata.';
        }
        $t = trim(mb_substr(strip_tags((string)($_POST['t'] ?? '')), 0, 4000));
        if ($t === '' && !$file) return 'Scrivi un messaggio o allega un file.';
        chat_aggiungi($c, $pid, 'a', ['t' => $t] + ($file ? ['file' => $file] : []));
        return 'Messaggio inviato ✔';
      });
    } else {
      $msg = pro_modifica(function (&$X) use ($a, $pid) {
        if (!isset($X[$pid])) return 'Promoter non trovata.';
        if ($a === 'p_pw') { $n = pro_password(); $X[$pid]['hash'] = password_hash($n, PASSWORD_DEFAULT); $X[$pid]['tok'] = []; return 'Nuova password per ' . $X[$pid]['nome'] . ': ' . $n . '  (la vedi solo ora; gli altri tablet sono stati scollegati)'; }
        if ($a === 'p_stato') { $X[$pid]['stato'] = $X[$pid]['stato'] === 'attiva' ? 'sospesa' : 'attiva'; if ($X[$pid]['stato'] === 'sospesa') $X[$pid]['tok'] = []; return $X[$pid]['nome'] . ': accesso ' . ($X[$pid]['stato'] === 'attiva' ? 'riattivato' : 'sospeso'); }
        if ($a === 'p_modifica') { foreach (['nome' => 80, 'tel' => 40, 'zona' => 80, 'tesserino' => 30, 'ruolo' => 30] as $k => $m) $X[$pid][$k] = limpiar($_POST[$k] ?? '', $m); return 'Dati salvati: ' . $X[$pid]['nome']; }
        if ($a === 'p_elimina') { $n = $X[$pid]['nome']; unset($X[$pid]); $_POST['ret_pr'] = ''; return 'Account eliminato: ' . $n . ' (la conversazione resta in archivio)'; }
        return '';
      });
    }
  }
  // -- comuni della provincia da importare
  elseif ($a === 'comuni') {
    $sel = array_values(array_filter((array)($_POST['com'] ?? []), 'is_comune'));
    json_scrivi(PRIV . '/comuni_attivi.json', $sel);
    $msg = count($sel) . ' comuni attivi ✔ L\'importazione automatica carica quelli nuovi, uno ogni 5 minuti.';
  }
  elseif ($a === 'comune_ora') {
    $c = $_POST['c'] ?? '';
    if (is_comune($c)) {
      @set_time_limit(300); ignore_user_abort(true);
      try { $nn = $aa = $ee = 0; do { [$n1, $a1, $e1, $fine] = osm_importa_comune($c); $nn += $n1; $aa += $a1; $ee += $e1; } while (!$fine); $msg = COMUNI[$c][0] . ": $nn nuove, $aa aggiornate ($ee elementi da OpenStreetMap)."; }
      catch (Throwable $ex) { $msg = COMUNI[$c][0] . ': ' . $ex->getMessage(); }
    }
  }
  // -- impostazioni
  elseif ($a === 'imp') {
    $imp = [];
    foreach (['prezzo_vetrina' => 40, 'email_contatto' => 120, 'email_notifiche' => 120, 'whatsapp_vendite' => 40, 'social_ig' => 200, 'social_fb' => 200, 'social_tt' => 200, 'ga_id' => 30] as $k => $m) $imp[$k] = limpiar($_POST[$k] ?? '', $m);
    $imp['evidenza_libero'] = empty($_POST['evidenza_libero']) ? '0' : '1';
    json_scrivi(PRIV . '/impostazioni.json', $imp);
    $n1 = (string)($_POST['pw1'] ?? '');
    if ($n1 !== '') {
      if (strlen($n1) < 10 || $n1 !== ($_POST['pw2'] ?? '')) $msg = 'Impostazioni salvate, ma la nuova password non è valida (min. 10 caratteri, ripetuta uguale).';
      else { $cf = @include PRIV . '/config.php'; $cf = is_array($cf) ? $cf : []; $cf['admin_hash'] = password_hash($n1, PASSWORD_DEFAULT);
        file_put_contents(PRIV . '/config.php', "<?php\nreturn " . var_export($cf, true) . ";\n", LOCK_EX); $msg = 'Impostazioni e password salvate ✔'; }
    } else $msg = 'Impostazioni salvate ✔';
  }
  $_SESSION['msg'] = $msg;
  header('Location: admin.php?' . http_build_query(array_filter(['tab' => $_POST['tab'] ?? '', 's' => $_POST['ret_s'] ?? '', 'p' => $_POST['ret_p'] ?? '', 'pr' => $_POST['ret_pr'] ?? ''])) . (isset($_POST['ancla']) ? '#' . $_POST['ancla'] : '')); exit;
}

// ---- dati per il pannello
$msg = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']);
$tab = $_GET['tab'] ?? 'titolari';
$d = cargar(); $tit = cargar_tit(); $B = json_leggi(BAN_FILE); $BS = json_leggi(PRIV . '/banner_stat.json');
$porId = array_column($d, null, 'id');
$nAttesa = count(array_filter($tit, fn($u) => $u['stato'] === 'attesa'));
$osmU = json_leggi(PRIV . '/osm_ultimo.json');
$nPro = chat_non_letti_admin(); $nRich = richieste_aperte();
$hid = fn($a, $extra = '') => '<input type="hidden" name="csrf" value="' . $GLOBALS['C'] . '"><input type="hidden" name="a" value="' . $a . '"><input type="hidden" name="tab" value="' . h($GLOBALS['tab']) . '">' . $extra;
function opts($arr, $sel, $multi = false) { $o = ''; foreach ($arr as $k => $v) $o .= '<option value="' . h($k) . '"' . (($multi ? in_array($k, (array)$sel, true) : $k === $sel) ? ' selected' : '') . '>' . h($v[0]) . '</option>'; return $o; }

adm_testa('Pannello');
?>
<header class="adm-top"><a class="brand" href="/" target="_blank"><?= logo_svg(32) ?><span class="brand-w">napoli<b>up</b></span></a><span class="adm-tag">Pannello di gestione</span><nav><a href="/" target="_blank">Vedi il sito ↗</a><a href="?esci=1">Esci</a></nav></header>
<div class="adm">
<?php if ($msg) echo '<div class="msg ok">' . h($msg) . '</div>'; ?>
<div class="kpi">
  <div><b><?= num(count($d)) ?></b>attività</div>
  <div><b><?= num(count(array_filter($d, fn($x) => !empty($x['v'])))) ?></b>verificate</div>
  <div><b><?= num(count(array_filter($d, fn($x) => !empty($x['dest'])))) ?></b>in vetrina</div>
  <div><b><?= count($tit) ?></b>titolari<?= $nAttesa ? ' <em>' . $nAttesa . ' da approvare</em>' : '' ?></div>
  <div><b><?= count(array_filter($B, fn($b) => !empty($b['on']))) ?></b>banner attivi</div>
  <div><b><?= count(pro_tutti()) ?></b>promoter<?= $nPro ? ' <em>' . $nPro . ' messaggi nuovi</em>' : '' ?><?= $nRich ? ' <em>' . $nRich . ' richieste aperte</em>' : '' ?></div>
</div>
<nav class="tabs">
  <?php foreach (['titolari' => 'Titolari' . ($nAttesa ? " ($nAttesa)" : ''), 'promoter' => 'Promoter' . ($nPro ? " ($nPro)" : ''), 'banner' => 'Banner', 'attivita' => 'Attività', 'import' => 'Importa e comuni', 'imp' => 'Impostazioni'] as $k => $l) echo '<a href="?tab=' . $k . '"' . ($tab === $k ? ' class="on"' : '') . '>' . h($l) . '</a>'; ?>
</nav>

<?php if ($tab === 'titolari'):
  $ord = $tit; uasort($ord, fn($a, $b) => [$a['stato'] === 'attesa' ? 0 : 1, $b['creato']] <=> [$b['stato'] === 'attesa' ? 0 : 1, $a['creato']]); ?>
<section><div class="sec-row"><h2>Titolari e abbonamenti</h2><a class="btn-ghost btn-sm" href="?csv=1">⬇ Esporta contatti (CSV)</a></div>
<?php if (!$ord) echo '<p class="muted">Nessun titolare registrato per ora. Le attività si registrano da <a href="/registra/" target="_blank">/registra/</a>.</p>'; else { ?>
<div class="tbl"><table><tr><th>Titolare</th><th>Attività</th><th>Stato e piano</th><th>Azioni</th></tr>
<?php foreach ($ord as $u):
  $L = !empty($u['scheda']) && isset($porId[$u['scheda']]) ? $porId[$u['scheda']] : ($u['bozza'] ?? []);
  $riv = !empty($u['rivendica']) && isset($porId[$u['rivendica']]) ? $porId[$u['rivendica']] : null; $pk = piano_di($u); ?>
<tr id="t-<?= h($u['id']) ?>"><td><b><?= h($u['contatto']) ?></b><br><a href="mailto:<?= h($u['email']) ?>"><?= h($u['email']) ?></a><?= !empty($u['tel']) ? '<br><a href="https://wa.me/' . h(numero_wa($u['tel'])) . '" target="_blank">' . h($u['tel']) . '</a>' : '' ?><br><small>reg. <?= h(substr($u['creato'], 0, 10)) ?> · ultimo accesso <?= h(substr($u['ultimo'] ?? '', 0, 10)) ?></small></td>
<td><b><?= h($L['n'] ?? '?') ?></b><br><?= h(($L['d'] ?? '') . ' · ' . quartiere_nome($L['q'] ?? '')) ?><br><small><?= h(CATEGORIE[$L['cat'] ?? '']['0'] ?? '') ?> · <?= count($L['fotos'] ?? []) ?> foto · <?= array_filter($L['hor'] ?? []) ? 'orari ✔' : 'senza orari' ?></small>
<?= $riv ? '<br><span class="pill">Rivendica: ' . h($riv['n']) . '</span>' : '' ?><?= !empty($u['note']) ? '<br><small>📝 ' . h($u['note']) . '</small>' : '' ?><?= !empty($u['scheda']) ? '<br><a href="' . h(url_att($L)) . '" target="_blank">vedi scheda ↗</a>' : '' ?></td>
<td><?= ['attesa' => '⏳ da approvare', 'attiva' => '✅ pubblicata', 'rifiutata' => '✖ non pubblicata'][$u['stato']] ?? h($u['stato']) ?><br>Piano: <b><?= h(piani()[$pk]['nome']) ?></b><?= !empty($u['scade']) ? '<br><small>scade il ' . h(date('d/m/Y', strtotime($u['scade']))) . '</small>' : '' ?><br><small>interesse: <?= h($u['interesse'] ?? '') ?></small></td>
<td><form method="post" class="row2"><?= $hid('', '<input type="hidden" name="u" value="' . h($u['id']) . '"><input type="hidden" name="ancla" value="t-' . h($u['id']) . '">') ?>
<?php if ($u['stato'] !== 'attiva'): ?><button class="ok" name="a" value="t_approva"><?= $riv ? '✔ Approva e collega' : '✔ Pubblica' ?></button><?php if ($u['stato'] === 'attesa'): ?><button class="no" name="a" value="t_rifiuta">✖ Rifiuta</button><?php endif; endif; ?>
<button name="a" value="t_pw">🔑 Nuova password</button>
<button name="a" value="t_elimina" class="no" onclick="return confirm('Eliminare l\'account di <?= h(addslashes($u['email'])) ?>? La scheda resta online senza titolare.')">🗑</button></form>
<form method="post" class="row2 mt"><?= $hid('t_piano', '<input type="hidden" name="u" value="' . h($u['id']) . '"><input type="hidden" name="ancla" value="t-' . h($u['id']) . '">') ?>
<select name="piano"><option value="gratis"<?= ($u['piano'] ?? '') !== 'vetrina' ? ' selected' : '' ?>>Scheda base</option><option value="vetrina"<?= ($u['piano'] ?? '') === 'vetrina' ? ' selected' : '' ?>>In Vetrina</option></select>
<label class="inl">fino al <input type="date" name="scade" value="<?= h($u['scade'] ?? date('Y-m-d', strtotime('+1 year'))) ?>"></label><button class="ok">Salva piano</button></form></td></tr>
<?php endforeach; ?></table></div><?php } ?>
</section>

<?php elseif ($tab === 'banner'):
  $ed = null; if (!empty($_GET['b'])) foreach ($B as $b) if ($b['id'] === $_GET['b']) $ed = $b;
  $nuovaAtt = !$ed && !empty($_GET['att']) && ($i = trova($d, (string)$_GET['att'])) !== null ? $d[$i] : null; // da «⭐ Banner» nella scheda Attività
  if ($nuovaAtt) $ed0 = ['titolo' => $nuovaAtt['n'] . ' – in evidenza', 'cliente' => $nuovaAtt['n'], 'att' => $nuovaAtt['id'], 'pos' => 'evidenza', 'q' => [$nuovaAtt['q'] ?? ''], 'dal' => date('Y-m-d'), 'al' => date('Y-m-d', strtotime('+1 month -1 day'))];
  $f = $ed ?? ($ed0 ?? []); $LI = listino_banner(); ?>
<section><h2>Banner ospitati</h2>
<p class="muted">Carica i banner dei clienti, scegli dove mostrarli e per quanto tempo. Se più banner condividono la stessa posizione, ruotano a ogni visita. Visualizzazioni e clic sono contati in automatico.<br>
<b>In evidenza</b> = in cima alla pagina di un comune, quartiere, zona o categoria (quello che vendono le promoter). Basta collegare la scheda dell'attività: il banner si crea da solo con foto, nome e frase. Per partire da un'attività usa «⭐ Banner» nella scheda <a href="?tab=attivita">Attività</a>.</p>
<div class="tbl"><table><tr><th>Banner</th><th>Posizione</th><th>Periodo</th><th>Risultati</th><th></th></tr>
<?php if (!$B) echo '<tr><td colspan="5" class="muted">Nessun banner caricato.</td></tr>';
foreach ($B as $b): $s = $BS[$b['id']] ?? []; $imp = $s['i'] ?? 0; $cl = $s['c'] ?? 0; $oggi = date('Y-m-d');
  $stato = empty($b['on']) ? 'sospeso' : ((!empty($b['al']) && $b['al'] < $oggi) ? 'scaduto' : ((!empty($b['dal']) && $b['dal'] > $oggi) ? 'programmato' : 'attivo')); ?>
<tr><td><?php $ba = banner_att($b); echo $b['img'] ? '<img class="b-thumb" src="' . h($b['img']) . '" alt="">' : ($ba && img_attivita($ba) ? '<img class="b-thumb" src="' . h(img_attivita($ba)) . '" alt="">' : ''); ?><b><?= h($b['titolo']) ?></b><?= $ba ? '<br><small>⭐ dalla scheda: <a href="' . h(url_att($ba)) . '" target="_blank">' . h($ba['n']) . '</a></small>' : '' ?><br><small><?= h($b['cliente']) ?><?= $b['prezzo'] ? ' · ' . h($b['prezzo']) : '' ?></small><br><small><?= h($b['url']) ?></small></td>
<td><?= h(POS_BANNER[$b['pos']][0]) ?><?= $b['cat'] ? '<br><small>Categorie: ' . h(implode(', ', array_map(fn($k) => CATEGORIE[$k][0], $b['cat']))) . '</small>' : '' ?><?= $b['q'] ? '<br><small>Quartieri e comuni: ' . h(implode(', ', array_map('quartiere_nome', $b['q']))) . '</small>' : '' ?><?= !empty($b['z']) ? '<br><small>Zone: ' . h(implode(', ', array_map(fn($k) => zone_banner()[$k][0], $b['z']))) . '</small>' : '' ?><?= !empty($b['escl']) ? '<br><span class="pill">esclusiva</span>' : '' ?></td>
<td><span class="pill <?= $stato === 'attivo' ? 'pill-ok' : '' ?>"><?= $stato ?></span><br><small><?= $b['dal'] ? date('d/m/Y', strtotime($b['dal'])) : 'da subito' ?> → <?= $b['al'] ? date('d/m/Y', strtotime($b['al'])) : 'senza scadenza' ?></small></td>
<td><?= num($imp) ?> visualizzazioni<br><?= num($cl) ?> clic · CTR <?= $imp ? number_format($cl / $imp * 100, 2, ',', '') : '0' ?>%</td>
<td><a class="b" href="?tab=banner&amp;b=<?= h($b['id']) ?>#form-b">Modifica</a>
<form method="post" class="row2 mt"><?= $hid('b_onoff', '<input type="hidden" name="bid" value="' . h($b['id']) . '">') ?><button><?= empty($b['on']) ? '▶ Attiva' : '⏸ Sospendi' ?></button></form>
<form method="post" class="row2 mt" onsubmit="return confirm('Eliminare il banner?')"><?= $hid('b_elimina', '<input type="hidden" name="bid" value="' . h($b['id']) . '">') ?><button class="no">🗑</button></form></td></tr>
<?php endforeach; ?></table></div>

<h3 id="form-b"><?= $ed ? 'Modifica banner' : 'Nuovo banner' ?></h3>
<form class="form box" method="post" enctype="multipart/form-data"><?= $hid('b_salva', $ed ? '<input type="hidden" name="bid" value="' . h($ed['id']) . '">' : '') ?>
  <div class="row"><label>Titolo interno *<input name="titolo" required maxlength="100" value="<?= h($f['titolo'] ?? '') ?>" placeholder="Pizzeria Da Mario – dicembre"></label><label>Cliente<input name="cliente" maxlength="100" value="<?= h($f['cliente'] ?? '') ?>"></label><label>Prezzo pattuito (nota interna)<input name="prezzo" maxlength="40" value="<?= h($f['prezzo'] ?? '') ?>" placeholder="es. 75 € / 3 mesi"></label></div>
  <div class="row"><label>Posizione<select name="pos"><?php foreach (POS_BANNER as $k => $p) echo '<option value="' . $k . '"' . (($f['pos'] ?? '') === $k ? ' selected' : '') . '>' . h($p[0]) . ' – ' . h($p[1]) . '</option>'; ?></select></label>
    <label>Dal<input type="date" name="dal" value="<?= h($f['dal'] ?? '') ?>"></label><label>Al<input type="date" name="al" value="<?= h($f['al'] ?? '') ?>"></label></div>
  <div class="row"><label>Scheda dell'attività (link o codice): crea il banner in automatico<input name="att" maxlength="200" value="<?= h($f['att'] ?? '') ?>" placeholder="https://napoliup.it/attivita/…"></label><label>Frase del banner (facoltativa)<input name="testo" maxlength="110" value="<?= h($f['testo'] ?? '') ?>" placeholder="Pizza fritta e a portafoglio · aperti fino all'1"></label></div>
  <p class="muted small">Dove compare: lascia tutto vuoto per tutte le pagine. Comune o quartiere = la sua pagina e quelle per categoria; zona = la pagina della zona e di tutti i suoi comuni; categoria = solo le pagine di quella categoria. Si possono combinare (es. Pizzerie + Acerra). Ctrl per più scelte.</p>
  <div class="row"><label>Comuni o quartieri<select name="bq[]" multiple size="6"><?= opts(luoghi_menu(), $f['q'] ?? [], true) ?></select></label>
    <label>Zone<select name="bz[]" multiple size="6"><?= opts(zone_banner(), $f['z'] ?? [], true) ?></select></label>
    <label>Categorie<select name="bcat[]" multiple size="6"><?= opts(CATEGORIE, $f['cat'] ?? [], true) ?></select></label></div>
  <div class="row"><label class="inl"><input type="checkbox" name="escl" value="1"<?= !empty($f['escl']) ? ' checked' : '' ?>> Esclusiva: unico banner su queste pagine (niente rotazione)</label></div>
  <div class="row"><label>Link di destinazione (vuoto = la scheda dell'attività)<input name="url" maxlength="300" value="<?= h($f['url'] ?? '') ?>" placeholder="https://"></label><label>Testo alternativo (accessibilità)<input name="alt" maxlength="150" value="<?= h($f['alt'] ?? '') ?>"></label></div>
  <div class="row"><label>Immagine desktop <?= $ed && !empty($ed['img']) ? '(lascia vuoto per non cambiarla)' : '(non serve se colleghi la scheda)' ?><input type="file" name="img" accept="image/*"></label><label>Immagine mobile (facoltativa, verticale o quadrata)<input type="file" name="img_m" accept="image/*"></label></div>
  <?php if ($ed && !empty($ed['img']) && !empty($ed['att'])): ?><div class="row"><label class="inl"><input type="checkbox" name="img_via" value="1"> Togli l'immagine e usa il banner creato dalla scheda</label></div><?php endif; ?>
  <div class="row2"><button class="btn">Salva banner</button><?php if ($ed || $nuovaAtt): ?><a class="btn-ghost" href="?tab=banner">Annulla</a><?php endif; ?></div>
</form>

<h3 id="listino">Listino pubblicità <span class="pill">riservato</span></h3>
<p class="muted">Non compare sul sito: lo vedono solo le promoter nell'App, alla voce «Pubblicità». Prezzi in euro, lascia vuoto un periodo che non vendi.<?= !empty($LI['agg']) ? ' Ultima modifica: ' . h(date('d/m/Y H:i', strtotime($LI['agg']))) . '.' : ' Sono i prezzi proposti: cambiali come vuoi.' ?></p>
<form class="form box" method="post"><?= $hid('l_salva', '<input type="hidden" name="ancla" value="listino">') ?>
<div class="tbl"><table class="lst"><tr><th>Spazio</th><th>Descrizione</th><th>1 mese</th><th>3 mesi</th><th>12 mesi</th></tr>
<?php foreach (array_merge($LI['righe'], [[], []]) as $r): ?>
<tr><td><input name="ln[]" maxlength="80" value="<?= h($r['nome'] ?? '') ?>" placeholder="Nuova voce"></td><td><input name="ld[]" maxlength="200" value="<?= h($r['desc'] ?? '') ?>"></td>
<td><input name="l1[]" maxlength="12" size="5" value="<?= h($r['m1'] ?? '') ?>"></td><td><input name="l3[]" maxlength="12" size="5" value="<?= h($r['m3'] ?? '') ?>"></td><td><input name="l12[]" maxlength="12" size="5" value="<?= h($r['m12'] ?? '') ?>"></td></tr>
<?php endforeach; ?></table></div>
<label>Condizioni e note per le promoter (una per riga)<textarea name="lnote" rows="6"><?= h($LI['note'] ?? '') ?></textarea></label>
<label class="inl"><input type="checkbox" disabled<?= cfg('evidenza_libero', '1') ? ' checked' : '' ?>> Sul sito, gli spazi «in evidenza» liberi mostrano una riga discreta «Spazio in evidenza disponibile» (senza prezzi). Si cambia in <a href="?tab=imp">Impostazioni</a>.</label>
<div class="row2"><button class="btn">Salva listino</button></div></form>
<form method="post" class="row2 mt" onsubmit="return confirm('Riportare il listino ai prezzi proposti?')"><?= $hid('l_base', '<input type="hidden" name="ancla" value="listino">') ?><button class="btn-ghost btn-sm">Ripristina i prezzi proposti</button></form>
</section>

<?php elseif ($tab === 'attivita'):
  $s = limpiar($_GET['s'] ?? '', 80); $fc = $_GET['fc'] ?? ''; $fq = $_GET['fq'] ?? ''; $fs = $_GET['fs'] ?? '';
  $l = filtra($d, ['s' => $s, 'cat' => isset(CATEGORIE[$fc]) ? $fc : '', 'q' => is_luogo($fq) ? $fq : '']);
  if ($fs === 'v') $l = array_filter($l, fn($x) => !empty($x['v'])); elseif ($fs === 'dest') $l = array_filter($l, fn($x) => !empty($x['dest']));
  elseif ($fs === 'own') $l = array_filter($l, fn($x) => !empty($x['own'])); elseif ($fs === 'nogeo') $l = array_filter($l, fn($x) => empty($x['lat']));
  $l = ordenar($l); $pg = max(1, (int)($_GET['p'] ?? 1)); $tot = count($l); $vis = array_slice($l, ($pg - 1) * 50, 50);
  $senzaGeo = count(array_filter($d, fn($x) => empty($x['lat']) || !empty($x['_geo']))); ?>
<section><h2>Attività</h2>
<form class="row2 box" method="get"><input type="hidden" name="tab" value="attivita"><input name="s" value="<?= h($s) ?>" placeholder="Cerca nome, via, tipo…">
<select name="fc"><option value="">Tutte le categorie</option><?= opts(CATEGORIE, $fc) ?></select><select name="fq"><option value="">Tutti i quartieri e comuni</option><?= opts(luoghi_menu(), $fq) ?></select>
<select name="fs"><option value="">Tutte</option><?php foreach (['v' => 'Verificate', 'dest' => 'In vetrina', 'own' => 'Con titolare', 'nogeo' => 'Senza mappa'] as $k => $v) echo '<option value="' . $k . '"' . ($fs === $k ? ' selected' : '') . '>' . $v . '</option>'; ?></select><button class="ok">Filtra</button> <span class="muted"><?= num($tot) ?> risultati</span></form>
<?php if ($senzaGeo): ?><form method="post" class="row2 box"><?= $hid('geo') ?><span><?= $senzaGeo ?> attività non sono ancora sulla mappa.</span><button class="ok">📍 Posiziona sulla mappa (circa 15 per volta)</button></form><?php endif; ?>
<div class="tbl"><table><tr><th>Attività</th><th>Quartiere</th><th>Stato</th></tr>
<?php foreach ($vis as $x): $rid = 'r-' . $x['id']; ?>
<tr id="<?= h($rid) ?>"><td><b><?= h($x['n']) ?></b> <small class="muted"><?= h($x['sub'] ?? '') ?></small><br><small><?= h($x['d'] ?? '') ?><?= !empty($x['own']) ? ' · 👤 con titolare' : '' ?><?= !empty($x['osm']) ? ' · OSM' : '' ?></small> · <a href="<?= h(url_att($x)) ?>" target="_blank">apri ↗</a> · <a href="?tab=banner&amp;att=<?= h($x['id']) ?>#form-b" title="Crea un banner in evidenza per questa attività">⭐ Banner</a>
<details><summary>modifica</summary><form method="post" class="ed" enctype="multipart/form-data"><?= $hid('modifica', '<input type="hidden" name="id" value="' . h($x['id']) . '"><input type="hidden" name="ancla" value="' . h($rid) . '"><input type="hidden" name="ret_s" value="' . h($s) . '"><input type="hidden" name="ret_p" value="' . $pg . '">') ?>
<label>Nome<input name="n" value="<?= h($x['n']) ?>"></label><label>Categoria<select name="cat"><?= opts(CATEGORIE, $x['cat']) ?></select></label><label>Tipo<input name="sub" value="<?= h($x['sub'] ?? '') ?>"></label><label>Quartiere / comune<select name="q"><?= opts(luoghi_menu(), $x['q'] ?? '') ?></select></label>
<label>Indirizzo<input name="d" value="<?= h($x['d'] ?? '') ?>"></label><label>CAP<input name="cap" value="<?= h($x['cap'] ?? '') ?>"></label><label>Telefono<input name="tel" value="<?= h($x['tel'] ?? '') ?>"></label><label>WhatsApp<input name="wa" value="<?= h($x['wa'] ?? '') ?>"></label>
<label>Sito<input name="web" value="<?= h($x['web'] ?? '') ?>"></label><label>Email<input name="email" value="<?= h($x['email'] ?? '') ?>"></label><label>Instagram<input name="ig" value="<?= h($x['ig'] ?? '') ?>"></label><label>Facebook<input name="fb" value="<?= h($x['fb'] ?? '') ?>"></label><label>TikTok<input name="tt" value="<?= h($x['tt'] ?? '') ?>"></label>
<label>Parole chiave<input name="tag" value="<?= h($x['tag'] ?? '') ?>"></label><label class="full">Descrizione<textarea name="desc" rows="3"><?= h($x['desc'] ?? '') ?></textarea></label><label>Nuova foto di copertina<input type="file" name="foto" accept="image/*"></label>
<label class="inl"><input type="checkbox" name="regeo" value="1"> ricalcola posizione</label><button class="ok">Salva</button></form></details></td>
<td><?= h(quartiere_nome($x['q'] ?? '')) ?><br><small><?= !empty($x['lat']) ? '📍 sulla mappa' : '— senza mappa' ?></small></td>
<td><form method="post" class="row2"><?= $hid('', '<input type="hidden" name="id" value="' . h($x['id']) . '"><input type="hidden" name="ancla" value="' . h($rid) . '"><input type="hidden" name="ret_s" value="' . h($s) . '"><input type="hidden" name="ret_p" value="' . $pg . '">') ?>
<button name="a" value="v" class="<?= !empty($x['v']) ? 'ok' : '' ?>">✔ Verificata</button><button name="a" value="dest" class="<?= !empty($x['dest']) ? 'on' : '' ?>">★ Vetrina</button><button name="a" value="elimina" class="no" onclick="return confirm('Eliminare <?= h(addslashes($x['n'])) ?>?')">🗑</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php if ($tot > 50) { echo '<nav class="pag">'; for ($k = 1; $k <= ceil($tot / 50); $k++) echo $k === $pg ? '<b>' . $k . '</b>' : '<a href="?' . h(http_build_query(['tab' => 'attivita', 's' => $s, 'fc' => $fc, 'fq' => $fq, 'fs' => $fs, 'p' => $k])) . '">' . $k . '</a>'; echo '</nav>'; } ?>
<h3>Aggiungi un'attività a mano</h3>
<form method="post" class="form box"><?= $hid('nuova') ?>
<div class="row"><label>Nome *<input name="n" required></label><label>Categoria<select name="cat"><?= opts(CATEGORIE, 'ristoranti') ?></select></label><label>Tipo (es. Trattoria)<input name="sub"></label><label>Quartiere / comune<select name="q"><?= opts(luoghi_menu(), 'san-lorenzo') ?></select></label></div>
<div class="row"><label>Indirizzo<input name="d" placeholder="Via dei Tribunali, 32"></label><label>Telefono<input name="tel"></label><label>Sito o Instagram<input name="web"></label><label class="inl"><input type="checkbox" name="v" value="1" checked> verificata</label></div>
<button class="btn">Aggiungi</button></form>
</section>

<?php elseif ($tab === 'import'): ?>
<section><h2>Importa le attività di Napoli da OpenStreetMap</h2>
<p>Scarica ristoranti, pizzerie, bar, negozi, professionisti, hotel e servizi di <b>tutti i quartieri di Napoli</b> dalla mappa aperta OpenStreetMap (licenza ODbL, citata nel footer). Le schede importate risultano <b>«da verificare»</b> finché un titolare non le rivendica o non le verifichi tu.</p>
<ul class="muted"><li>Puoi ripetere l'importazione quando vuoi per aggiornare i dati: le schede con titolare o modificate a mano non vengono sovrascritte, si completano solo i campi vuoti.</li><li>Ci vogliono alcuni minuti: lascia la pagina aperta fino alla fine.</li></ul>
<?php if ($osmU) echo '<p class="muted">Ultima importazione: ' . h(date('d/m/Y H:i', strtotime($osmU['data']))) . (!empty($osmU['comune']) ? ' (' . h($osmU['comune']) . ')' : ' (' . (int)$osmU['step'] . ' di ' . (int)$osmU['tot'] . ' zone)') . '</p>'; ?>
<button class="btn btn-lg" id="osmGo" data-csrf="<?= $C ?>">Avvia l'importazione</button>
<div id="osmLog" class="osm-log" hidden></div>
</section>
<?php $CA = comuni_attivi(); $CS = json_leggi(PRIV . '/osm_comuni_stato.json'); $perCom = conteggi($d, 'q'); ?>
<section class="mt"><h2>Napoli e provincia: comuni da importare</h2>
<p>Spunta i comuni di cui vuoi caricare le attività. L'importazione automatica (cron ogni 5 minuti) carica <b>prima i comuni nuovi</b>, uno per volta, poi li aggiorna ogni 7 giorni. Tutti i 91 comuni hanno già la loro pagina (<code>/comune/nome/</code>): finché non ci sono attività mostra «Stiamo arrivando» e non viene indicizzata da Google.</p>
<p class="muted">Consiglio: allargare pochi comuni alla volta, quando i primi sono stati controllati e lavorati dalle promoter. Attivi ora: <b><?= count($CA) ?></b> su <?= count(COMUNI) ?>.</p>
<form method="post" class="form box"><?= $hid('comuni') ?>
<div class="com-grid">
<?php foreach (ZONE as $zk => $Z): ?>
  <fieldset><legend><?= h($Z[0]) ?> <a href="#" onclick="this.closest('fieldset').querySelectorAll('input').forEach(i=>i.checked=true);return false" class="small">tutti</a></legend>
  <?php foreach (comuni_di_zona($zk) as $ck => $c): $sx = $CS[$ck] ?? []; ?>
    <label class="chk"><input type="checkbox" name="com[]" value="<?= $ck ?>"<?= in_array($ck, $CA, true) ? ' checked' : '' ?>> <?= h($c[0]) ?>
      <small class="muted"><?= !empty($perCom[$ck]) ? num($perCom[$ck]) . ' attività' : '' ?><?= !empty($sx['data']) ? ' · ' . date('d/m', strtotime($sx['data'])) : (in_array($ck, $CA, true) ? ' · in coda' : '') ?></small></label>
  <?php endforeach; ?>
  </fieldset>
<?php endforeach; ?>
</div>
<button class="btn">Salva i comuni attivi</button>
</form>
<?php if ($CA): ?>
<form method="post" class="form box mt" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Importazione in corso, attendi…'"><?= $hid('comune_ora') ?>
  <div class="row"><label>Importa subito un comune (1-2 minuti)<select name="c"><?php foreach ($CA as $ck) echo '<option value="' . $ck . '">' . h(COMUNI[$ck][0]) . '</option>'; ?></select></label></div>
  <button class="btn-ghost">Importa ora</button>
</form>
<?php endif; ?>
</section>
<script>
document.getElementById('osmGo').addEventListener('click', async function () {
  const b = this, log = document.getElementById('osmLog'), csrf = b.dataset.csrf;
  b.disabled = true; log.hidden = false; log.innerHTML = '';
  const riga = t => { const p = document.createElement('p'); p.textContent = t; log.appendChild(p); log.scrollTop = log.scrollHeight; return p; };
  const chiama = async step => { const f = new FormData(); f.append('a', 'osm'); f.append('csrf', csrf); f.append('step', step); const r = await fetch('admin.php', { method: 'POST', body: f }); return r.json(); };
  try {
    riga('Leggo i quartieri di Napoli…');
    const z = await chiama(0); if (z.err) throw new Error(z.err);
    riga('Trovate ' + z.tot + ' zone. Inizio a importare.');
    for (let i = 1; i <= z.tot; i++) {
      const p = riga('(' + i + '/' + z.tot + ') ' + z.nomi[i - 1] + '…');
      let r, tent = 0;
      do { r = await chiama(i); tent++; if (r.err && tent < 3) { p.textContent += ' riprovo…'; await new Promise(s => setTimeout(s, 8000)); } } while (r.err && tent < 3);
      if (r.err) { p.textContent += ' ✖ ' + r.err; continue; }
      p.textContent = '(' + i + '/' + z.tot + ') ' + r.nome + ': ' + r.nuove + ' nuove, ' + r.agg + ' aggiornate · totale ' + r.totale;
      await new Promise(s => setTimeout(s, 1500));
    }
    riga('✔ Importazione completata.');
  } catch (e) { riga('✖ ' + e.message); }
  b.disabled = false; b.textContent = 'Ripeti l\'importazione';
});
</script>

<?php elseif ($tab === 'promoter'):
  echo '<datalist id="zone-napoliup"><option value="Napoli città">'; foreach (ZONE as $Z) echo '<option value="' . h($Z[0]) . '">'; foreach (COMUNI as $c) echo '<option value="' . h($c[0]) . '">'; foreach (QUARTIERI as $q) echo '<option value="' . h($q[0]) . '">'; echo '</datalist>';
  $PR = pro_tutti(); $CH = chat_leggi();
  $sel = preg_replace('/[^a-f0-9]/', '', $_GET['pr'] ?? '');
  if (!isset($PR[$sel]) && !isset($CH['conv'][$sel])) $sel = '';
  if ($sel && !empty($CH['conv'][$sel]['m'])) { // aprire la conversazione la segna come letta
    $maxId = max(array_column($CH['conv'][$sel]['m'], 'id'));
    if (($CH['conv'][$sel]['la'] ?? 0) < $maxId) { chat_modifica(function (&$c) use ($sel, $maxId) { $c['conv'][$sel]['la'] = $maxId; }); $CH['conv'][$sel]['la'] = $maxId; }
  }
  $ultId = function ($id) use ($CH) { $m = $CH['conv'][$id]['m'] ?? []; return $m ? $m[count($m) - 1]['id'] : 0; };
  uasort($PR, fn($x, $y) => $ultId($y['id']) <=> $ultId($x['id']) ?: strcmp($x['nome'], $y['nome']));
?>
<section class="pro-adm">
  <aside class="pro-l">
    <div class="sec-row"><h2>Promoter</h2><a class="b" href="/promoter/" target="_blank">Apri l'app ↗</a></div>
    <?php if (!$PR) echo '<p class="muted">Nessuna promoter ancora. Crea il primo accesso qui sotto.</p>'; ?>
    <?php foreach ($PR as $p): $cv = $CH['conv'][$p['id']] ?? ['m' => []]; $nl = chat_non_letti($cv, 'a'); $ult = $cv['m'] ? $cv['m'][count($cv['m']) - 1] : null; ?>
    <a class="pro-it<?= $sel === $p['id'] ? ' on' : '' ?><?= $p['stato'] !== 'attiva' ? ' off' : '' ?>" href="?tab=promoter&amp;pr=<?= h($p['id']) ?>">
      <b><?= h($p['nome']) ?><?= $nl ? ' <em>' . $nl . '</em>' : '' ?></b>
      <span><?= $ult ? h(mb_strimwidth($ult['tipo'] === 'rich' ? '📦 Richiesta materiali' : ($ult['t'] ?: '📎 ' . ($ult['file']['nome'] ?? 'allegato')), 0, 60, '…')) : h($p['zona'] ?: $p['email']) ?></span>
      <small><?= $p['stato'] !== 'attiva' ? 'Sospesa · ' : '' ?><?= !empty($p['ultimo']) ? 'Vista ' . date('d/m H:i', strtotime($p['ultimo'])) : 'Mai entrata' ?></small>
    </a>
    <?php endforeach; ?>
    <details class="box mt"><summary><b>Promo nell'app</b> (<?= count(promo_attive()) ?> attive)</summary>
      <?php foreach (json_leggi(PROMO_FILE) as $pr): ?>
      <form method="post" class="row2 mt"><?= $hid('p_promo_del', '<input type="hidden" name="prid" value="' . h($pr['id']) . '">') ?><span><b><?= h($pr['titolo']) ?></b><?= $pr['al'] ? ' · fino al ' . date('d/m/Y', strtotime($pr['al'])) . ($pr['al'] < date('Y-m-d') ? ' (scaduta)' : '') : '' ?></span><button class="no">Elimina</button></form>
      <?php endforeach; ?>
      <form class="form mt" method="post"><?= $hid('p_promo') ?>
        <label>Titolo<input name="titolo" required maxlength="100" placeholder="Es. In Vetrina: primi 3 mesi in regalo"></label>
        <label>Descrizione e condizioni<textarea name="testo" rows="3" maxlength="600"></textarea></label>
        <label>Codice (facoltativo)<input name="codice" maxlength="30"></label>
        <label>Valida fino al (facoltativo)<input type="date" name="al"></label>
        <button class="btn">Pubblica promo</button>
        <p class="muted small">Le promo compaiono in cima a «Merchandising» nell'app delle promoter.</p>
      </form>
    </details>
    <details class="box mt" <?= !$PR ? 'open' : '' ?>><summary><b>+ Nuova promoter</b></summary>
      <form class="form mt" method="post"><?= $hid('p_nuova') ?>
        <label>Nome e cognome<input name="nome" required maxlength="80"></label>
        <label>Email (per accedere)<input type="email" name="email" required maxlength="120"></label>
        <label>Cellulare<input name="tel" maxlength="40"></label>
        <label>Zona assegnata<input name="zona" maxlength="80" list="zone-napoliup" placeholder="Es. Area Flegrea, oppure Acerra, oppure Vomero"></label>
        <label>N. tesserino<input name="tesserino" maxlength="30"></label>
        <label>Ruolo<select name="ruolo"><option>Promoter</option><option>Team Leader</option><option>District Manager</option></select></label>
        <button class="btn">Crea accesso</button>
        <p class="muted small">La password viene generata e mostrata una sola volta. La promoter entra da <b>napoliup.it/promoter/</b> e può installare l'app sul tablet.</p>
      </form>
    </details>
  </aside>
  <div class="pro-c">
  <?php if (!$sel): ?>
    <div class="box"><h3>App Promoter</h3><p class="muted">Scegli una promoter a sinistra per leggere i messaggi, rispondere, inviare file e aggiornare le richieste di materiali. Quando una promoter scrive ricevi un'email all'indirizzo delle notifiche (Impostazioni), al massimo una ogni 10 minuti per promoter.</p>
    <?php if ($nRich): ?><p><b><?= $nRich ?></b> richieste di materiali da evadere.</p><?php endif; ?></div>
  <?php else: $p = $PR[$sel] ?? ['id' => $sel, 'nome' => 'Account eliminato', 'email' => '', 'stato' => 'eliminata']; $cv = $CH['conv'][$sel] ?? ['m' => []]; ?>
    <div class="sec-row pro-h"><div><h2><?= h($p['nome']) ?> <small class="muted"><?= h($p['ruolo'] ?? '') ?></small></h2><p class="muted"><?= h($p['email']) ?><?= !empty($p['tel']) ? ' · <a href="tel:' . h($p['tel']) . '">' . h($p['tel']) . '</a>' : '' ?><?= !empty($p['zona']) ? ' · ' . h($p['zona']) : '' ?><?= !empty($p['tesserino']) ? ' · tesserino ' . h($p['tesserino']) : '' ?></p></div>
    <?php if (isset($PR[$sel])): ?><div class="row2">
      <form method="post"><?= $hid('p_pw', '<input type="hidden" name="pid" value="' . h($sel) . '"><input type="hidden" name="ret_pr" value="' . h($sel) . '">') ?><button onclick="return confirm('Generare una nuova password? Gli altri tablet verranno scollegati.')">Nuova password</button></form>
      <form method="post"><?= $hid('p_stato', '<input type="hidden" name="pid" value="' . h($sel) . '"><input type="hidden" name="ret_pr" value="' . h($sel) . '">') ?><button class="<?= $p['stato'] === 'attiva' ? 'no' : 'ok' ?>"><?= $p['stato'] === 'attiva' ? 'Sospendi' : 'Riattiva' ?></button></form>
      <form method="post"><?= $hid('p_elimina', '<input type="hidden" name="pid" value="' . h($sel) . '">') ?><button class="no" onclick="return confirm('Eliminare l\'account? La conversazione resta in archivio.')">Elimina</button></form>
    </div><?php endif; ?></div>
    <?php if (isset($PR[$sel])): ?>
    <details class="box"><summary>Modifica dati</summary>
      <form class="ed" method="post"><?= $hid('p_modifica', '<input type="hidden" name="pid" value="' . h($sel) . '"><input type="hidden" name="ret_pr" value="' . h($sel) . '">') ?>
        <?php foreach (['nome' => 'Nome', 'tel' => 'Cellulare', 'zona' => 'Zona assegnata', 'tesserino' => 'Tesserino', 'ruolo' => 'Ruolo'] as $k => $l) echo '<label>' . $l . '<input name="' . $k . '" value="' . h($p[$k] ?? '') . '"' . ($k === 'zona' ? ' list="zone-napoliup"' : '') . '></label>'; ?>
        <button>Salva</button></form>
    </details>
    <?php endif; ?>
    <div class="pro-chat" id="pchat">
      <?php if (!$cv['m']) echo '<p class="muted">Nessun messaggio.</p>'; ?>
      <?php foreach ($cv['m'] as $m): $io = $m['da'] === 'a'; ?>
      <div class="pm <?= $m['tipo'] === 'stato' ? 'pm-sys' : ($io ? 'pm-io' : 'pm-lei') ?>">
        <?php if ($m['tipo'] === 'rich'): ?>
          <b>📦 Richiesta materiali<?= !empty($m['urgente']) ? ' · <span class="urg">URGENTE</span>' : '' ?></b>
          <ul><?php foreach ($m['voci'] as $v) echo '<li>' . (int)$v[1] . ' × ' . h($v[0]) . '</li>'; ?></ul>
          <?php if ($m['t']) echo '<p>' . nl2br(h($m['t'])) . '</p>'; ?>
          <p class="muted small">Consegna: <?= ($m['consegna'] ?? '') === 'spedizione' ? 'spedizione a casa' : 'ritiro' ?></p>
          <form method="post" class="row2"><?= $hid('p_rstato', '<input type="hidden" name="pid" value="' . h($sel) . '"><input type="hidden" name="ret_pr" value="' . h($sel) . '"><input type="hidden" name="mid" value="' . (int)$m['id'] . '">') ?>
            <select name="stato"><?php foreach (STATI_RICH as $k => $l) echo '<option value="' . $k . '"' . (($m['stato'] ?? 'nuova') === $k ? ' selected' : '') . '>' . h($l) . '</option>'; ?></select><button>Aggiorna stato</button></form>
        <?php else: ?>
          <?php if ($m['t']) echo '<p>' . nl2br(h($m['t'])) . '</p>'; ?>
          <?php if (!empty($m['file'])): $fu = '?pfile=' . rawurlencode($m['file']['f']) . '&amp;n=' . rawurlencode($m['file']['nome']); ?>
            <?= str_starts_with($m['file']['mime'], 'image/') ? '<a href="' . $fu . '" target="_blank"><img src="' . $fu . '" alt="" class="pm-img"></a>' : '<a class="b" href="' . $fu . '" target="_blank">📎 ' . h($m['file']['nome']) . ' (' . (int)$m['file']['kb'] . ' KB)</a>' ?>
          <?php endif; ?>
        <?php endif; ?>
        <time><?= date('d/m H:i', strtotime($m['q'])) ?><?= $io && $m['tipo'] !== 'stato' ? (($cv['lp'] ?? 0) >= $m['id'] ? ' · letto' : ' · inviato') : '' ?></time>
      </div>
      <?php endforeach; ?>
    </div>
    <?php if (isset($PR[$sel])): ?>
    <form class="pro-f box" method="post" enctype="multipart/form-data"><?= $hid('p_msg', '<input type="hidden" name="pid" value="' . h($sel) . '"><input type="hidden" name="ret_pr" value="' . h($sel) . '">') ?>
      <textarea name="t" rows="3" placeholder="Rispondi a <?= h(explode(' ', $p['nome'])[0]) ?>…" id="pt"></textarea>
      <div class="row2"><label class="inl">Allega (PDF, JPG, PNG · max 10 MB) <input type="file" name="file" accept="application/pdf,image/*"></label><button class="btn">Invia</button></div>
    </form>
    <?php endif; ?>
  <?php endif; ?>
  </div>
</section>
<script>
(function () { // aggiorna da sola quando arriva un messaggio nuovo (se non stai scrivendo)
  var seq = <?= (int)$CH['seq'] ?>, c = document.getElementById('pchat'); if (c) c.scrollTop = c.scrollHeight;
  setInterval(function () {
    fetch('admin.php?pnuovi=1', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
      var t = document.getElementById('pt');
      if (j.seq > seq && (!t || !t.value.trim()) && !document.querySelector('.pro-adm input[type=file]')?.value) location.reload();
    }).catch(function () {});
  }, 8000);
})();
</script>

<?php elseif ($tab === 'imp'): $I = cfg(); ?>
<section><h2>Impostazioni</h2>
<form class="form box" method="post"><?= $hid('imp') ?>
  <h3>Piani e contatti commerciali</h3>
  <div class="row"><label>Prezzo In Vetrina (come appare sul sito)<input name="prezzo_vetrina" value="<?= h($I['prezzo_vetrina'] ?? '99 € / anno') ?>"></label><label>WhatsApp per le richieste di Vetrina e banner<input name="whatsapp_vendite" value="<?= h($I['whatsapp_vendite'] ?? '') ?>" placeholder="+39 3…"></label></div>
  <div class="row"><label>Email pubblica di contatto<input name="email_contatto" value="<?= h($I['email_contatto'] ?? '') ?>"></label><label>Email dove ricevere le nuove registrazioni<input name="email_notifiche" value="<?= h($I['email_notifiche'] ?? '') ?>"></label></div>
  <label class="inl"><input type="checkbox" name="evidenza_libero" value="1"<?= cfg('evidenza_libero', '1') ? ' checked' : '' ?>> Mostra «Spazio in evidenza disponibile» in cima alle pagine di comuni, zone e categorie senza banner (riga discreta, senza prezzi)</label>
  <h3>Profili social di NapoliUp (appaiono nel footer)</h3>
  <div class="row row3"><label>Instagram<input name="social_ig" value="<?= h($I['social_ig'] ?? '') ?>" placeholder="https://instagram.com/napoliup"></label><label>Facebook<input name="social_fb" value="<?= h($I['social_fb'] ?? '') ?>" placeholder="https://facebook.com/napoliup"></label><label>TikTok<input name="social_tt" value="<?= h($I['social_tt'] ?? '') ?>" placeholder="https://tiktok.com/@napoliup"></label></div>
  <h3>Statistiche</h3>
  <label>ID Google Analytics 4 (facoltativo, si attiva solo dopo il consenso cookie)<input name="ga_id" value="<?= h($I['ga_id'] ?? '') ?>" placeholder="G-XXXXXXX"></label>
  <h3>Password del pannello</h3>
  <div class="row"><label>Nuova password (min. 10 caratteri)<input type="password" name="pw1" autocomplete="new-password"></label><label>Ripeti<input type="password" name="pw2" autocomplete="new-password"></label></div>
  <button class="btn">Salva impostazioni</button>
</form></section>
<?php endif; ?>
</div></body></html>
