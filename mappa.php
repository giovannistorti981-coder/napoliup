<?php
require_once __DIR__ . '/lib.php';
// punti di partenza per il menu «Vai a»: quartieri di Napoli, zone e comuni della provincia
$centri = [];
foreach (QUARTIERI as $k => $q) $centri[$k] = [$q[2], $q[3], 15];
foreach (COMUNI as $k => $c) $centri[$k] = [$c[2], $c[3], 14];
foreach (ZONE as $z => $Z) { $lc = comuni_di_zona($z); $centri[$z] = [round(array_sum(array_column($lc, 2)) / count($lc), 4), round(array_sum(array_column($lc, 3)) / count($lc), 4), 12]; }
cabecera('Mappa delle attività di Napoli e provincia | NapoliUp', 'La mappa interattiva delle attività di Napoli e provincia: ristoranti, pizzerie, bar, negozi e servizi. Filtra per categoria e trova cosa c\'è vicino a te.', '/mappa/', '', ['mappa' => true, 'body' => 'page-mappa']);
?>
<section class="map-page">
  <div class="map-tools">
    <h1>Mappa di Napoli e provincia</h1>
    <label class="map-go"><span class="sr">Vai a</span><select id="mapGo" aria-label="Vai a un quartiere o a un comune"><option value="">Vai a…</option><optgroup label="Zone della provincia"><?php foreach (ZONE as $z => $Z) echo '<option value="' . $z . '">' . h($Z[0]) . '</option>'; ?></optgroup><?= luoghi_options() ?></select></label>
    <button type="button" class="btn btn-sm" data-vicino-map><?= icona('pin', 15) ?> Vicino a me</button>
    <div class="chips" id="mapCats"><button type="button" class="chip on" data-cat="">Tutte</button><?php foreach (CATEGORIE as $k => $c) echo '<button type="button" class="chip" data-cat="' . $k . '">' . $c[1] . ' ' . h($c[0]) . '</button>'; ?></div>
  </div>
  <div class="map-body">
    <div id="mapFull" class="map-full" data-src="/punti.json"></div>
    <aside class="near" id="nearBox" hidden aria-live="polite">
      <div class="near-h"><b>Vicino a te</b><button type="button" class="near-x" aria-label="Chiudi">×</button></div>
      <div class="chips near-r" role="group" aria-label="Distanza massima"><button type="button" class="chip" data-r="500">500 m</button><button type="button" class="chip on" data-r="1000">1 km</button><button type="button" class="chip" data-r="3000">3 km</button><button type="button" class="chip" data-r="10000">10 km</button></div>
      <p class="near-n muted"></p>
      <ol class="near-l"></ol>
    </aside>
  </div>
</section>
<script>window.CENTRI=<?= json_encode($centri) ?>;</script>
<?php pie(['mappa' => true]);
