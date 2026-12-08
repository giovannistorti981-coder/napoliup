<?php
// Clic su un banner: conta e reindirizza al sito dell'inserzionista (o alla sua scheda, per i banner creati dalla scheda)
require_once __DIR__ . '/lib.php';
$id = preg_replace('/[^a-z0-9]/', '', $_GET['id'] ?? '');
foreach (json_leggi(BAN_FILE) as $b) if ($b['id'] === $id) {
  $dest = $b['url'] ?? '';
  if (!$dest && ($x = banner_att($b))) $dest = url_att($x);
  if (!$dest) break;
  if (!preg_match('/bot|crawl|spider/i', $_SERVER['HTTP_USER_AGENT'] ?? ''))
    con_blocco(PRIV . '/banner_stat.json', function (&$s) use ($id) { $s[$id]['c'] = ($s[$id]['c'] ?? 0) + 1; });
  header('X-Robots-Tag: noindex'); header('Location: ' . $dest, true, 302); exit;
}
header('Location: /', true, 302);
