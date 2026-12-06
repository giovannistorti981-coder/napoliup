<?php
// Tutti i punti per la mappa, in cache finché i dati non cambiano
require_once __DIR__ . '/lib.php';
$f = PRIV . '/cache_punti.json';
if (!is_file($f) || filemtime($f) < @filemtime(DATA_FILE)) {
  file_put_contents($f, json_encode(['c' => array_map(fn($c) => [$c[0], $c[1]], CATEGORIE), 'p' => punti(cargar())], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=600');
readfile($f);
