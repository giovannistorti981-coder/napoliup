<?php
require_once __DIR__ . '/lib.php';
header('Content-Type: application/xml; charset=utf-8');
$d = cargar();
$u = ['/', '/mappa/', '/pubblicita/', '/registra/'];
foreach (CATEGORIE as $k => $c) $u[] = url_cat($k);
$cq = [];
foreach ($d as $x) if (!empty($x['q'])) $cq[$x['q']][$x['cat']] = true;
foreach (QUARTIERI as $q => $x) { $u[] = url_q($q); foreach (array_keys($cq[$q] ?? []) as $c) $u[] = url_q($q, $c); }
$u[] = '/provincia/';
$cz = []; foreach ($cq as $q => $cats) if (is_comune($q)) foreach ($cats as $c => $_) $cz[COMUNI[$q][1]][$c] = true;
foreach (ZONE as $z => $x) { $u[] = url_zona($z); foreach (array_keys($cz[$z] ?? []) as $c) $u[] = url_zona($z, $c); }
// i comuni entrano nella sitemap solo quando hanno attività (le pagine vuote sono noindex)
foreach (COMUNI as $q => $x) if (!empty($cq[$q])) { $u[] = url_q($q); foreach (array_keys($cq[$q]) as $c) $u[] = url_q($q, $c); }
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($u as $l) echo '<url><loc>' . SITE . $l . "</loc></url>\n";
foreach ($d as $x) echo '<url><loc>' . SITE . h(url_att($x)) . '</loc>' . (!empty($x['act']) ? '<lastmod>' . substr($x['act'], 0, 10) . '</lastmod>' : '') . "</url>\n";
echo '</urlset>';
