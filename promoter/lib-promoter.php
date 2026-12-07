<?php
// App Promoter NapoliUp – funzioni comuni (account incaricati, chat di supporto, richieste materiali, file)
require_once dirname(__DIR__) . '/lib.php';

const PRO_FILE = PRIV . '/promoter.json';        // account delle promoter
const CHAT_FILE = PRIV . '/promoter_chat.json';  // conversazioni di supporto
const PFILE_DIR = PRIV . '/promoter_file';       // allegati (fuori dal sito pubblico)
const KIT_DIR = __DIR__ . '/kit';
const PROMO_FILE = PRIV . '/promoter_promo.json'; // promo da proporre ai clienti, gestite dal pannello
function promo_attive(): array { $oggi = date('Y-m-d'); return array_values(array_filter(json_leggi(PROMO_FILE), fn($x) => empty($x['al']) || $x['al'] >= $oggi)); }

// Materiale dell'app: [file, titolo, descrizione, gruppo]. Gruppi: kit (da mostrare/lasciare), cliente (moduli da firmare), tuoi (uso personale)
const KIT = [
  ['01-script-porta-a-porta', 'Script porta a porta', 'Le 9 fasi della visita, obiezioni e chiusura', 'tuoi'],
  ['15-promemoria-tascabile-a6', 'Promemoria tascabile', 'I 7 passi e le obiezioni in una riga', 'tuoi'],
  ['10-volantino-a5', 'Volantino A5', 'Fronte/retro con i due piani e il QR', 'kit'],
  ['11-brochure-3-ante', 'Brochure 3 ante', 'Da lasciare al cliente dopo la visita', 'kit'],
  ['12-vetrofania', 'Vetrofania', '«Ci trovi su NapoliUp» e «In Vetrina»', 'kit'],
  ['13-biglietto-promoter', 'Biglietto da visita', 'Modello del biglietto incaricato', 'kit'],
  ['14-cartellina', 'Cartellina', 'Lato esterno della cartellina', 'kit'],
  ['doc-02-modulo-ordine-copia-commissioni', 'Modulo d\'ordine', 'Copia commissioni da firmare con il cliente', 'cliente'],
  ['doc-01-condizioni-generali-di-contratto', 'Condizioni generali', 'Con il modulo di recesso per i consumatori', 'cliente'],
  ['doc-03-scheda-intervista-liberatoria-privacy', 'Scheda intervista e privacy', 'Intervista, liberatoria e informativa', 'cliente'],
  ['doc-04-lettera-incarico-vendite-domicilio', 'Lettera di incarico', 'Il tuo incarico, con allegati e tesserino', 'tuoi'],
  ['doc-05-piano-marketing-compensi', 'Piano compensi', 'Provvigioni e livelli della rete', 'tuoi'],
  ['doc-06-tabellone-10x10', 'Tabellone 10×10', 'Per segnare visite e contratti', 'tuoi'],
];

// Materiali che si possono richiedere dall'app
const MATERIALI = [
  'volantini' => 'Volantini A5', 'brochure' => 'Brochure 3 ante', 'vetro_b' => 'Vetrofanie «Ci trovi su NapoliUp»', 'vetro_v' => 'Vetrofanie «In Vetrina»',
  'biglietti' => 'Biglietti da visita', 'cartelline' => 'Cartelline', 'moduli' => 'Moduli d\'ordine stampati', 'tesserino' => 'Tesserino di riconoscimento',
];
const STATI_RICH = ['nuova' => 'Ricevuta', 'lavoro' => 'In preparazione', 'pronta' => 'Pronta da ritirare', 'spedita' => 'Spedita', 'consegnata' => 'Consegnata', 'annullata' => 'Annullata'];

function pro_tutti() { return json_leggi(PRO_FILE); }
function pro_modifica(callable $fn) { return con_blocco(PRO_FILE, $fn); }
function chat_leggi() { $c = json_leggi(CHAT_FILE); $c['seq'] = $c['seq'] ?? 0; $c['conv'] = $c['conv'] ?? []; return $c; }
function chat_modifica(callable $fn) {
  return con_blocco(CHAT_FILE, function (&$c) use ($fn) { $c['seq'] = $c['seq'] ?? 0; $c['conv'] = $c['conv'] ?? []; return $fn($c); });
}
/** Aggiunge un messaggio alla conversazione di una promoter. $da = 'p' (promoter) o 'a' (NapoliUp). */
function chat_aggiungi(array &$c, string $pid, string $da, array $m): array {
  $c['seq']++;
  $m = array_merge(['id' => $c['seq'], 'da' => $da, 'q' => date('c'), 'tipo' => 'msg', 't' => ''], $m);
  $c['conv'][$pid]['m'][] = $m;
  if ($da === 'p') $c['conv'][$pid]['lp'] = $c['seq']; else $c['conv'][$pid]['la'] = $c['seq'];
  return $m;
}
/** Messaggi non letti: per la promoter (scritti da NapoliUp) o per l'admin (scritti dalla promoter). */
function chat_non_letti(array $conv, string $per): int {
  $letto = $conv[$per === 'p' ? 'lp' : 'la'] ?? 0; $da = $per === 'p' ? 'a' : 'p'; $n = 0;
  foreach ($conv['m'] ?? [] as $m) if ($m['da'] === $da && $m['id'] > $letto) $n++;
  return $n;
}
function chat_non_letti_admin(): int { $n = 0; foreach (chat_leggi()['conv'] as $cv) $n += chat_non_letti($cv, 'a'); return $n; }
function richieste_aperte(): int {
  $n = 0; foreach (chat_leggi()['conv'] as $cv) foreach ($cv['m'] ?? [] as $m) if ($m['tipo'] === 'rich' && in_array($m['stato'] ?? 'nuova', ['nuova', 'lavoro'], true)) $n++;
  return $n;
}

/** Salva un allegato (PDF o immagine, max 10 MB) fuori dalla cartella pubblica. */
function pro_salva_file(array $f): ?array {
  if (($f['error'] ?? 1) !== UPLOAD_ERR_OK || $f['size'] > 10 * 1024 * 1024) return null;
  $tipi = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
  $mime = function_exists('mime_content_type') ? mime_content_type($f['tmp_name']) : '';
  if (!$mime && ($i = @getimagesize($f['tmp_name']))) $mime = $i['mime'];
  if (!$mime && file_get_contents($f['tmp_name'], false, null, 0, 5) === '%PDF-') $mime = 'application/pdf';
  if (!isset($tipi[$mime])) return null;
  if (!is_dir(PFILE_DIR)) mkdir(PFILE_DIR, 0755, true);
  $id = bin2hex(random_bytes(8)) . '.' . $tipi[$mime];
  if (!move_uploaded_file($f['tmp_name'], PFILE_DIR . '/' . $id) && !rename($f['tmp_name'], PFILE_DIR . '/' . $id)) return null;
  $nome = preg_replace('/[^\w .()\-àèéìòù]/u', '', (string)($f['name'] ?? '')) ?: $id;
  return ['f' => $id, 'nome' => mb_substr($nome, 0, 80), 'kb' => (int)ceil($f['size'] / 1024), 'mime' => $mime];
}
function pro_invia_file(string $id, string $nome = '', bool $scarica = false) {
  $id = basename($id);
  $p = PFILE_DIR . '/' . $id;
  if (!preg_match('/^[a-f0-9]{16}\.(pdf|jpg|png|webp)$/', $id) || !is_file($p)) { http_response_code(404); exit('File non trovato'); }
  $mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($id, PATHINFO_EXTENSION)];
  header('Content-Type: ' . $mime); header('Content-Length: ' . filesize($p));
  header('Content-Disposition: ' . ($scarica ? 'attachment' : 'inline') . '; filename="' . str_replace('"', '', $nome ?: $id) . '"');
  header('Cache-Control: private, max-age=86400'); header('X-Content-Type-Options: nosniff');
  readfile($p); exit;
}

// ---------------------------------------------------------------- Accesso delle promoter (sessione + "ricordami" sul tablet)
function pro_sessione() {
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax', 'path' => '/promoter/']);
    session_name('nuppro');
    session_start();
  }
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
/** Restituisce la promoter collegata (o null). Ripristina l'accesso dal cookie "ricordami" se la sessione è scaduta. */
function pro_utente(): ?array {
  pro_sessione();
  $P = pro_tutti();
  $pid = $_SESSION['pid'] ?? '';
  if (!$pid && preg_match('/^([a-f0-9]{10})\.([a-f0-9]{40})$/', $_COOKIE['nupro'] ?? '', $m) && isset($P[$m[1]])) {
    foreach ($P[$m[1]]['tok'] ?? [] as $h => $scad) if ($scad > time() && hash_equals($h, hash('sha256', $m[2]))) { session_regenerate_id(true); $_SESSION['pid'] = $pid = $m[1]; break; }
  }
  if (!$pid || !isset($P[$pid]) || ($P[$pid]['stato'] ?? '') !== 'attiva') { unset($_SESSION['pid']); return null; }
  if (substr($P[$pid]['ultimo'] ?? '', 0, 13) !== date('Y-m-d\TH')) pro_modifica(function (&$P) use ($pid) { if (isset($P[$pid])) $P[$pid]['ultimo'] = date('c'); });
  return $P[$pid];
}
function pro_ricordami(string $pid) {
  $tok = bin2hex(random_bytes(20));
  pro_modifica(function (&$P) use ($pid, $tok) {
    $t = array_filter($P[$pid]['tok'] ?? [], fn($s) => $s > time());
    $t[hash('sha256', $tok)] = time() + 90 * 86400;
    arsort($t); $P[$pid]['tok'] = array_slice($t, 0, 5, true); // al massimo 5 dispositivi
  });
  setcookie('nupro', $pid . '.' . $tok, ['expires' => time() + 90 * 86400, 'path' => '/promoter/', 'httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax']);
}
function pro_esci() {
  pro_sessione();
  if (preg_match('/^([a-f0-9]{10})\.([a-f0-9]{40})$/', $_COOKIE['nupro'] ?? '', $m))
    pro_modifica(function (&$P) use ($m) { unset($P[$m[1]]['tok'][hash('sha256', $m[2])]); });
  setcookie('nupro', '', ['expires' => 1, 'path' => '/promoter/']);
  $_SESSION = []; session_destroy();
}
function pro_password(): string { return substr(str_replace(['+', '/', '=', 'l', 'I', '0', 'O'], '', base64_encode(random_bytes(12))), 0, 10); }

/** Email a NapoliUp quando una promoter scrive (al massimo una ogni 10 minuti per promoter). */
function pro_avvisa_admin(array $p, string $testo) {
  $to = cfg('email_notifiche') ?: cfg('email_contatto');
  if (!$to) return;
  $f = PRIV . '/promoter_avvisi.json'; $ok = false;
  con_blocco($f, function (&$a) use ($p, &$ok) { if (($a[$p['id']] ?? 0) < time() - 600) { $a[$p['id']] = time(); $ok = true; } });
  if ($ok) enviar_mail($to, 'App promoter: ' . $p['nome'] . ' ti ha scritto', $p['nome'] . " ha scritto nell'app promoter:\n\n" . mb_substr($testo, 0, 800) . "\n\nRispondi dal pannello:\n" . SITE . '/admin.php?tab=promoter&p=' . $p['id'] . "\n\nNapoliUp");
}
