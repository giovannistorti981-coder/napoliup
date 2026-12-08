<?php
// App Promoter – API JSON (chat di supporto, richieste materiali, file, ricerca attività)
require __DIR__ . '/lib-promoter.php';
header('X-Robots-Tag: noindex, nofollow');
$a = $_REQUEST['a'] ?? '';
$P = pro_utente();

// File del kit: PDF e anteprime, solo per chi ha fatto l'accesso
if ($a === 'kit') {
  if (!$P) { http_response_code(401); exit; }
  $f = basename((string)($_GET['f'] ?? ''));
  $nomi = array_column(KIT, 0);
  if (!preg_match('/^([a-z0-9-]+)\.(pdf|jpg)$/', $f, $m) || !in_array($m[1], $nomi, true) || !is_file(KIT_DIR . '/' . $f)) { http_response_code(404); exit; }
  header('Content-Type: ' . ($m[2] === 'pdf' ? 'application/pdf' : 'image/jpeg'));
  header('Content-Length: ' . filesize(KIT_DIR . '/' . $f));
  header('Content-Disposition: inline; filename="NapoliUp-' . $f . '"');
  header('Cache-Control: private, max-age=604800');
  readfile(KIT_DIR . '/' . $f); exit;
}
// Allegati della conversazione
if ($a === 'file') {
  if (!$P) { http_response_code(401); exit; }
  $id = (string)($_GET['f'] ?? '');
  foreach (chat_leggi()['conv'][$P['id']]['m'] ?? [] as $m) if (($m['file']['f'] ?? '') === $id) pro_invia_file($id, $m['file']['nome'], !empty($_GET['dl']));
  http_response_code(404); exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function esci_json($d, $code = 200) { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
if (!$P) esci_json(['err' => 'Sessione scaduta: accedi di nuovo.', 'login' => true], 401);
$pid = $P['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF'] ?? ($_POST['csrf'] ?? ''))) esci_json(['err' => 'Sessione scaduta: ricarica l\'app.'], 400);

/** Messaggio pronto per l'app (niente campi interni). */
function msg_out(array $m): array {
  $o = ['id' => $m['id'], 'da' => $m['da'], 'q' => $m['q'], 'tipo' => $m['tipo'], 't' => $m['t']];
  if (!empty($m['file'])) $o['file'] = ['url' => 'api.php?a=file&f=' . rawurlencode($m['file']['f']), 'nome' => $m['file']['nome'], 'kb' => $m['file']['kb'], 'img' => str_starts_with($m['file']['mime'], 'image/')];
  if ($m['tipo'] === 'rich') { $o['voci'] = $m['voci'] ?? []; $o['stato'] = $m['stato'] ?? 'nuova'; $o['stato_t'] = STATI_RICH[$o['stato']] ?? ''; $o['consegna'] = $m['consegna'] ?? ''; $o['urgente'] = !empty($m['urgente']); }
  return $o;
}
function stato_conv(string $pid, int $dopo): array {
  $cv = chat_leggi()['conv'][$pid] ?? [];
  $m = array_values(array_filter($cv['m'] ?? [], fn($x) => $x['id'] > $dopo));
  $rich = array_values(array_map('msg_out', array_filter($cv['m'] ?? [], fn($x) => $x['tipo'] === 'rich')));
  return ['msgs' => array_map('msg_out', $m), 'nonletti' => chat_non_letti($cv, 'p'), 'rich' => array_reverse($rich), 'ora' => date('c')];
}

switch ($a) {
  case 'sync':
    esci_json(stato_conv($pid, (int)($_GET['dopo'] ?? 0)));

  case 'letto':
    chat_modifica(function (&$c) use ($pid) { $c['conv'][$pid]['lp'] = max($c['conv'][$pid]['lp'] ?? 0, min((int)($_POST['fino'] ?? 0), $c['seq'])); });
    esci_json(['ok' => 1]);

  case 'invia':
    [$bloq, $marcar] = freno('pro_msg_' . $pid, 60, 600);
    if ($bloq) esci_json(['err' => 'Troppi messaggi in poco tempo: riprova tra qualche minuto.'], 429);
    $t = trim(mb_substr(strip_tags((string)($_POST['t'] ?? '')), 0, 2000));
    $file = !empty($_FILES['file']['tmp_name']) ? pro_salva_file($_FILES['file']) : null;
    if (!empty($_FILES['file']['tmp_name']) && !$file) esci_json(['err' => 'Allegato non valido: invia una foto (JPG, PNG) o un PDF fino a 10 MB.'], 400);
    if ($t === '' && !$file) esci_json(['err' => 'Scrivi un messaggio.'], 400);
    $marcar();
    chat_modifica(function (&$c) use ($pid, $t, $file) { chat_aggiungi($c, $pid, 'p', array_filter(['t' => $t, 'file' => $file]) + ['t' => '']); });
    pro_avvisa_admin($P, $t ?: 'Ha inviato un allegato: ' . $file['nome']);
    esci_json(stato_conv($pid, (int)($_POST['dopo'] ?? 0)));

  case 'rich':
    [$bloq, $marcar] = freno('pro_rich_' . $pid, 10, 3600);
    if ($bloq) esci_json(['err' => 'Hai già inviato diverse richieste: attendi una risposta.'], 429);
    $voci = [];
    foreach (MATERIALI as $k => $nome) { $q = (int)($_POST['q_' . $k] ?? 0); if ($q > 0) $voci[] = [$nome, min($q, 5000)]; }
    $altro = limpiar($_POST['altro'] ?? '', 200);
    if ($altro !== '') $voci[] = [$altro, (int)($_POST['q_altro'] ?? 1) ?: 1];
    if (!$voci) esci_json(['err' => 'Indica almeno un materiale e la quantità.'], 400);
    $marcar();
    $consegna = ($_POST['consegna'] ?? '') === 'spedizione' ? 'spedizione' : 'ritiro';
    $note = limpiar($_POST['note'] ?? '', 600);
    chat_modifica(function (&$c) use ($pid, $voci, $consegna, $note) {
      chat_aggiungi($c, $pid, 'p', ['tipo' => 'rich', 'voci' => $voci, 'stato' => 'nuova', 'consegna' => $consegna, 'urgente' => !empty($_POST['urgente']), 't' => $note]);
    });
    pro_avvisa_admin($P, 'Richiesta materiali' . (!empty($_POST['urgente']) ? ' URGENTE' : '') . ":\n" . implode("\n", array_map(fn($v) => '- ' . $v[1] . ' × ' . $v[0], $voci)) . ($note ? "\nNote: $note" : '') . "\nConsegna: $consegna");
    esci_json(stato_conv($pid, (int)($_POST['dopo'] ?? 0)));

  case 'cerca': // trova la scheda gratuita già esistente dell'attività che si sta visitando
    $q = mb_strtolower(trim((string)($_GET['q'] ?? '')));
    if (mb_strlen($q) < 2) esci_json(['r' => []]);
    $r = []; $parole = preg_split('/\s+/', $q);
    foreach (cargar() as $x) {
      $testo = mb_strtolower(($x['n'] ?? '') . ' ' . ($x['sub'] ?? '') . ' ' . ($x['d'] ?? '') . ' ' . quartiere_nome($x['q'] ?? ''));
      foreach ($parole as $w) if (mb_strpos($testo, $w) === false) continue 2;
      $r[] = ['id' => $x['id'], 'n' => $x['n'], 'sub' => $x['sub'] ?? '', 'd' => $x['d'] ?? '', 'q' => quartiere_nome($x['q'] ?? ''), 'url' => url_att($x), 'img' => img_attivita($x),
        'v' => !empty($x['v']), 'dest' => !empty($x['dest']), 'tit' => !empty($x['own']), 'pos' => mb_stripos($x['n'], $q) === 0 ? 0 : 1];
      if (count($r) >= 200) break;
    }
    usort($r, fn($a, $b) => $a['pos'] <=> $b['pos'] ?: strcmp($a['n'], $b['n']));
    esci_json(['r' => array_slice($r, 0, 20)]);

  case 'spazi': // disponibilità degli spazi «in evidenza» di una pagina (senza nomi dei clienti)
    $q = (string)($_GET['q'] ?? ''); $z = (string)($_GET['z'] ?? ''); $cat = (string)($_GET['cat'] ?? '');
    if (!is_luogo($q)) $q = ''; if (!isset(zone_banner()[$z])) $z = ''; if (!isset(CATEGORIE[$cat])) $cat = '';
    if ($q) $z = '';
    $occ = evidenza_occupati(banner_ctx($cat, $q, $z)); $oggi = date('Y-m-d');
    $ora = array_values(array_filter($occ, fn($o) => !$o['dal'] || $o['dal'] <= $oggi));
    $escl = (bool)array_filter($ora, fn($o) => $o['escl']);
    $liberi = $escl ? 0 : max(0, EVID_MAX - count($ora));
    $fine = array_filter(array_column($ora, 'al'));
    $nome = ($cat ? CATEGORIE[$cat][0] : 'Tutte le attività') . ($q ? ' ' . prep_a(quartiere_nome($q)) : ($z ? ($z === 'napoli' ? ' a Napoli città' : ' ' . prep_zona(ZONE[$z][0])) : ($cat ? ' in tutta Napoli e provincia' : '')));
    $url = $z === 'napoli' ? '' : ($q ? url_q($q, $cat ?: null) : ($z ? url_zona($z, $cat ?: null) : ($cat ? url_cat($cat) : '')));
    esci_json(['nome' => $nome, 'url' => $url, 'max' => EVID_MAX, 'liberi' => $liberi, 'escl' => $escl,
      'occ' => array_map(fn($o) => ['dal' => $o['dal'], 'al' => $o['al'], 'escl' => $o['escl'], 'ora' => !$o['dal'] || $o['dal'] <= $oggi], $occ),
      'libero_dal' => !$liberi && $fine && count($fine) === count($ora) ? date('Y-m-d', strtotime(min($fine) . ' +1 day')) : '']);

  case 'rubrica': // tutte le attività con i contatti, in forma compatta (il tablet la salva per usarla offline)
    $o = [];
    foreach (cargar() as $x) $o[] = [$x['id'], $x['n'], $x['sub'] ?? '', $x['cat'] ?? '', $x['q'] ?? '', $x['d'] ?? '', $x['tel'] ?? '', $x['wa'] ?? '', !empty($x['dest']) ? 2 : (!empty($x['own']) ? 1 : 0)];
    usort($o, fn($a, $b) => strcasecmp($a[1], $b[1]));
    header('Cache-Control: private, no-cache');
    esci_json(['r' => $o, 'cat' => array_map(fn($c) => $c[0], CATEGORIE), 'q' => array_map(fn($n) => $n[0], luoghi_menu()), 'z' => array_map(fn($z) => $z[0], ZONE) + ['napoli' => 'Napoli città'], 'qz' => array_map('zona_di', array_combine(array_keys(luoghi_menu()), array_keys(luoghi_menu()))), 'agg' => date('c')]);

  case 'pw':
    $att = (string)($_POST['att'] ?? ''); $n1 = (string)($_POST['pw1'] ?? '');
    if (!password_verify($att, $P['hash'])) esci_json(['err' => 'La password attuale non è corretta.'], 400);
    if (strlen($n1) < 8 || $n1 !== ($_POST['pw2'] ?? '')) esci_json(['err' => 'La nuova password deve avere almeno 8 caratteri e coincidere.'], 400);
    pro_modifica(function (&$X) use ($pid, $n1) { $X[$pid]['hash'] = password_hash($n1, PASSWORD_DEFAULT); });
    esci_json(['ok' => 'Password cambiata ✔']);
}
esci_json(['err' => 'Azione sconosciuta'], 400);
