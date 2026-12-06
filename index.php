<?php
require_once __DIR__ . '/lib.php';
$d = cargar();
$tot = count($d);
$perCat = conteggi($d, 'cat');
$perQ = conteggi($d, 'q');
$vetrina = array_values(array_filter($d, fn($x) => !empty($x['dest'])));
shuffle($vetrina);
if (count($vetrina) < 8) { // completa con le schede più ricche (foto, verificate)
  $altri = array_filter($d, fn($x) => empty($x['dest']) && (!empty($x['fotos']) || !empty($x['v'])));
  $altri = ordenar($altri);
  $vetrina = array_merge($vetrina, array_slice($altri, 0, 8 - count($vetrina)));
}
$vetrina = array_slice($vetrina, 0, 8);
$P = piani();

$FAQ = [
    ['Cos\'è NapoliUp?', 'NapoliUp è la guida a tutte le attività di Napoli: ristoranti, pizzerie, bar, negozi, professionisti, hotel e servizi, organizzati per quartiere e categoria, con mappa, contatti e social.'],
    ['Quanto costa inserire la mia attività?', 'La scheda base è gratuita: nome, indirizzo, telefono, una foto e i link social. Con il piano In Vetrina hai fino a 12 foto, menu o listino, eventi e offerte, statistiche e la posizione in cima al tuo quartiere e alla tua categoria.'],
    ['La mia attività è già su NapoliUp: come la gestisco?', 'Apri la tua scheda e premi «È la tua attività? Rivendicala»: crei il tuo accesso all\'Area attività e, dopo una breve verifica, gestisci da solo foto, orari, descrizione e contatti.'],
    ['Da dove vengono i dati delle schede?', 'Le schede non ancora verificate provengono da fonti pubbliche come OpenStreetMap. Le schede con il segno di spunta sono state verificate o sono gestite direttamente dal titolare.'],
  ];
cabecera('NapoliUp – Tutte le attività di Napoli, quartiere per quartiere',
  'Ristoranti, pizzerie, bar, negozi, B&B e servizi di Napoli in un\'unica guida: cerca per quartiere e categoria, guarda la mappa e contatta le attività in un clic.',
  '/', jsonld(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $FAQ)]),
  ['body' => 'home']);
?>
<section class="hero">
  <div class="hero-bg" aria-hidden="true">
    <svg viewBox="0 0 1440 420" preserveAspectRatio="xMidYMax slice"><path d="M0 420V300c120-10 210-40 320-40 90 0 150 22 230 22 70 0 130-120 210-205 22-24 40-32 58-32s34 8 52 26l38 40c18 18 34 26 56 26 40 0 70-28 106-28 60 0 110 120 180 180 50 40 110 50 190 50v81z" fill="rgba(255,255,255,.06)"/><path d="M0 420v-70c160 0 260-30 420-30s240 40 420 40 300-50 600-50v110z" fill="rgba(44,143,214,.18)"/></svg>
  </div>
  <div class="hero-in">
    <p class="eyebrow">La guida alle attività di Napoli</p>
    <h1>Tutta Napoli,<br><em>a portata di mano.</em></h1>
    <p class="lead">Ristoranti, pizzerie, bar, negozi, professionisti e posti dove dormire: <?= $tot ? '<b>' . num($tot) . ' attività</b>' : 'tutte le attività' ?> nei 31 quartieri della città, con mappa, orari e contatti.</p>
    <form class="hero-search" action="/cerca/" method="get" role="search">
      <label class="hs-f hs-q"><span>Cosa cerchi</span><input name="s" type="search" placeholder="Pizza fritta, barbiere, sfogliatella…" autocomplete="off"></label>
      <label class="hs-f"><span>Categoria</span><select name="cat"><option value="">Tutte</option><?php foreach (CATEGORIE as $k => $c) echo '<option value="' . $k . '">' . h($c[0]) . '</option>'; ?></select></label>
      <label class="hs-f"><span>Quartiere</span><select name="q"><option value="">Tutta Napoli</option><?php $qs = QUARTIERI; uasort($qs, fn($a, $b) => strcmp($a[0], $b[0])); foreach ($qs as $k => $q) echo '<option value="' . $k . '">' . h($q[0]) . '</option>'; ?></select></label>
      <button class="btn btn-lg" type="submit"><?= icona('search', 20) ?> Cerca</button>
    </form>
    <div class="hero-quick"><span>Più cercati:</span>
      <a href="<?= url_cat('pizzerie') ?>">🍕 Pizzerie</a><a href="<?= url_cat('pasticcerie-gelaterie') ?>">🥐 Sfogliatelle e babà</a><a href="<?= url_q('chiaia', 'pub-locali') ?>">🍸 Aperitivo a Chiaia</a><a href="<?= url_cat('hotel') ?>">🛏️ Dove dormire</a>
      <button type="button" class="chip-near" data-vicino><?= icona('pin', 15) ?> Vicino a me</button>
    </div>
  </div>
</section>

<?= banner_slot('home') ?>

<section class="sec" id="categorie">
  <div class="sec-h"><p class="eyebrow">Esplora</p><h2>Che cosa ti serve oggi?</h2><p>Quattordici categorie per trovare tutto quello che Napoli offre, dal caffè del mattino al dentista sotto casa.</p></div>
  <div class="cat-grid">
  <?php foreach (CATEGORIE as $k => $c): ?>
    <a class="cat-card ph-<?= $k ?>" href="<?= url_cat($k) ?>"><i><?= $c[1] ?></i><b><?= h($c[0]) ?></b><span><?= h($c[2]) ?></span><small><?= num($perCat[$k] ?? 0) ?> attività</small></a>
  <?php endforeach; ?>
  </div>
</section>

<?php if ($vetrina): ?>
<section class="sec sec-tint" id="vetrina">
  <div class="sec-h row"><div><p class="eyebrow">In vetrina</p><h2>Scelti per te questa settimana</h2></div><a class="btn-ghost" href="/pubblicita/">Vuoi esserci anche tu?</a></div>
  <div class="grid"><?php foreach ($vetrina as $x) echo tarjeta($x); ?></div>
</section>
<?php endif; ?>

<section class="sec" id="quartieri">
  <div class="sec-h"><p class="eyebrow">Quartiere per quartiere</p><h2>Napoli, un rione alla volta</h2><p>Dal centro storico UNESCO alle colline del Vomero, dal mare di Posillipo alla Napoli orientale: scegli il quartiere e scopri cosa c'è intorno a te.</p></div>
  <div class="q-grid">
  <?php $perMun = []; foreach (QUARTIERI as $k => $q) $perMun[$q[1]][$k] = $q; ksort($perMun);
  foreach ($perMun as $m => $lista): ?>
    <div class="q-mun"><h3><span>Municipalità <?= $m ?></span></h3>
      <?php foreach ($lista as $k => $q): ?><a href="<?= url_q($k) ?>"><b><?= h($q[0]) ?></b><small><?= num($perQ[$k] ?? 0) ?></small></a><?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  </div>
</section>

<section class="sec">
  <a class="map-teaser" href="/mappa/">
    <div><p class="eyebrow">Mappa interattiva</p><h2>Guarda Napoli dall'alto</h2><p>Tutte le attività sulla mappa, filtrabili per categoria. Attiva la posizione e scopri cosa c'è a due passi da te.</p><span class="btn">Apri la mappa</span></div>
    <svg viewBox="0 0 320 220" aria-hidden="true"><rect width="320" height="220" rx="18" fill="#e6eef6"/><path d="M0 160c40-10 70-30 110-30s60 20 100 20 70-25 110-25v95H0z" fill="#bcd6ee"/><g fill="#e9573f"><circle cx="92" cy="92" r="7"/><circle cx="150" cy="70" r="7"/><circle cx="196" cy="104" r="7"/><circle cx="240" cy="66" r="7"/></g><g fill="#0d2a4a"><circle cx="120" cy="118" r="5"/><circle cx="170" cy="120" r="5"/><circle cx="214" cy="84" r="5"/><circle cx="70" cy="70" r="5"/><circle cx="262" cy="98" r="5"/></g></svg>
  </a>
</section>

<section class="sec sec-dark" id="attivita">
  <div class="sec-h"><p class="eyebrow">Per le attività</p><h2>Fatti trovare da chi cerca a Napoli</h2><p>Ogni giorno napoletani e turisti cercano dove mangiare, comprare, dormire e a chi affidarsi. Metti la tua attività davanti a loro.</p></div>
  <div class="plans">
    <div class="plan"><h3><?= h($P['gratis']['nome']) ?></h3><div class="price">Gratis</div>
      <ul><li>Nome, indirizzo, telefono e mappa</li><li>1 foto e link a Instagram, Facebook e TikTok</li><li>Area riservata per aggiornare la scheda</li></ul>
      <a class="btn-ghost" href="/registra/">Inizia gratis</a></div>
    <div class="plan plan-hl"><span class="plan-badge">Il più scelto</span><h3><?= h($P['vetrina']['nome']) ?></h3><div class="price"><?= h($P['vetrina']['prezzo']) ?></div>
      <ul><li>In cima al tuo quartiere e alla tua categoria</li><li>Badge «In vetrina» e presenza in home</li><li>Fino a 12 foto, menu o listino prezzi</li><li>Eventi e offerte sulla tua scheda</li><li>Statistiche: visite, chiamate, WhatsApp</li><li>Pulsante WhatsApp diretto per prenotazioni</li></ul>
      <a class="btn" href="/registra/?piano=vetrina">Voglio la Vetrina</a></div>
    <div class="plan"><h3>Banner pubblicitari</h3><div class="price">Su misura</div>
      <ul><li>Il tuo banner in home, negli elenchi o nelle schede</li><li>Anche solo nel tuo quartiere o nella tua categoria</li><li>Report di visualizzazioni e clic</li></ul>
      <a class="btn-ghost" href="/pubblicita/#banner">Richiedi una proposta</a></div>
  </div>
</section>

<section class="sec faq-sec">
  <div class="sec-h"><p class="eyebrow">Domande frequenti</p><h2>Tutto quello che c'è da sapere</h2></div>
  <div class="faq"><?php foreach ($FAQ as [$q, $a]) echo '<details><summary>' . h($q) . '</summary><p>' . h($a) . '</p></details>'; ?></div>
</section>
<?php pie();
