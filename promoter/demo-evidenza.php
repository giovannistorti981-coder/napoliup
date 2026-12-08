<?php
// Anteprima per l'App Promoter: la pagina del comune (o quartiere, zona, categoria) con l'attività del cliente «in evidenza» in cima.
// ?id=<attività>[&c=1 pagina della sua categoria nel suo luogo][&t=frase]  oppure  ?q=|z=|cat= con un banner di esempio. Solo dopo l'accesso.
require __DIR__ . '/lib-promoter.php';
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: private, no-store');
if (!pro_utente()) { header('Location: ./'); exit; }
$x = null;
if (!empty($_GET['id'])) { $d = cargar(); $i = trova($d, (string)$_GET['id']); if ($i !== null) $x = $d[$i]; }
if ($x) {
  $_GET = ['q' => is_luogo($x['q'] ?? '') ? $x['q'] : '', 'cat' => !empty($_GET['c']) || !is_luogo($x['q'] ?? '') ? ($x['cat'] ?? '') : '', 't' => $_GET['t'] ?? ''];
} else $_GET = array_intersect_key($_GET, ['q' => 1, 'z' => 1, 'cat' => 1]);
if (empty($_GET['q']) && empty($_GET['z']) && empty($_GET['cat'])) $_GET['cat'] = 'pizzerie';
define('DEMO_EVID', ['x' => $x, 'testo' => limpiar($_GET['t'] ?? '', 110)]);
require dirname(__DIR__) . '/elenco.php';
