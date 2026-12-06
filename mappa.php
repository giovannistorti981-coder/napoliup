<?php
require_once __DIR__ . '/lib.php';
cabecera('Mappa delle attività di Napoli | NapoliUp', 'La mappa interattiva di tutte le attività di Napoli: ristoranti, pizzerie, bar, negozi e servizi. Filtra per categoria e trova cosa c\'è vicino a te.', '/mappa/', '', ['mappa' => true, 'body' => 'page-mappa']);
?>
<section class="map-page">
  <div class="map-tools">
    <h1>Mappa di Napoli</h1>
    <div class="chips" id="mapCats"><button type="button" class="chip on" data-cat="">Tutte</button><?php foreach (CATEGORIE as $k => $c) echo '<button type="button" class="chip" data-cat="' . $k . '">' . $c[1] . ' ' . h($c[0]) . '</button>'; ?></div>
    <button type="button" class="btn btn-sm" data-vicino-map><?= icona('pin', 15) ?> Vicino a me</button>
  </div>
  <div id="mapFull" class="map-full" data-src="/punti.json"></div>
</section>
<?php pie(['mappa' => true]);
