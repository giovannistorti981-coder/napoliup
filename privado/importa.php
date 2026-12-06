<?php
// Importazione automatica da OpenStreetMap, lanciata dal cron di Hostinger (solo da riga di comando).
// Ogni esecuzione importa un quartiere; finito il giro, ricomincia dopo 7 giorni per aggiornare i dati.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../lib.php';
require __DIR__ . '/../osm.php';
@set_time_limit(600);
$sf = PRIV . '/osm_cron.json';
$st = json_leggi($sf) + ['step' => 0, 'fine' => null, 'zeri' => [1]];
if ($st['fine'] && time() - strtotime($st['fine']) < 7 * 86400) { echo "Giro completato il {$st['fine']}, prossimo aggiornamento tra 7 giorni\n"; exit; }
try {
  if ($st['step'] === 0 || !is_file(OSM_QFILE)) { $l = osm_quartieri(); $st = ['step' => 0, 'fine' => null, 'zeri' => []]; }
  else $l = json_leggi(OSM_QFILE);
  if (!isset($l[$st['step']])) {
    // a fine giro ritenta le zone che avevano restituito 0 elementi (risposta incompleta del server)
    $z = array_shift($st['zeri']);
    if ($z === null || !isset($l[$z])) { $st = ['step' => 0, 'fine' => date('c'), 'zeri' => []]; json_scrivi($sf, $st); echo "Fine giro\n"; exit; }
    $Q = $l[$z]; [$n, $a, $e] = osm_importa_quartiere($Q);
    json_scrivi($sf, $st);
    echo date('c') . " Riprova {$Q['nome']}: $n nuove, $a aggiornate, $e elementi. Totale " . count(json_leggi(DATA_FILE)) . "\n"; exit;
  }
  $Q = $l[$st['step']];
  [$n, $a, $e] = osm_importa_quartiere($Q);
  if (!$e) $st['zeri'][] = $st['step'];
  $st['step']++;
  json_scrivi($sf, $st);
  json_scrivi(PRIV . '/osm_ultimo.json', ['data' => date('c'), 'step' => $st['step'], 'tot' => count($l)]);
  echo date('c') . " {$Q['nome']} ({$st['step']}/" . count($l) . "): $n nuove, $a aggiornate, $e elementi. Totale " . count(json_leggi(DATA_FILE)) . "\n";
} catch (Throwable $ex) { echo date('c') . ' Errore: ' . $ex->getMessage() . "\n"; }
