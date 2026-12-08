<?php
require_once __DIR__ . '/lib.php';
$d = cargar();
$tot = count($d);
$perCat = conteggi($d, 'cat');
$perQ = conteggi($d, 'q');
$vetrina = array_values(array_filter($d, fn($x) => !empty($x['dest'])));
shuffle($vetrina);
if (count($vetrina) < 12) { // completa con le schede più ricche (foto, verificate)
  $altri = array_filter($d, fn($x) => empty($x['dest']) && (!empty($x['fotos']) || !empty($x['v'])));
  $altri = ordenar($altri);
  $vetrina = array_merge($vetrina, array_slice($altri, 0, 12 - count($vetrina)));
}
$vetrina = array_slice($vetrina, 0, 12);
$P = piani();

$FAQ = [
    ['Cos\'è NapoliUp?', 'NapoliUp è la guida a tutte le attività di Napoli e provincia: ristoranti, pizzerie, bar, negozi, professionisti, hotel e servizi, organizzati per quartiere, comune e categoria, con mappa, contatti e social.'],
    ['Quanto costa inserire la mia attività?', 'La scheda base è gratuita: nome, indirizzo, telefono, una foto e i link social. Con il piano In Vetrina hai fino a 12 foto, menu o listino, eventi e offerte, statistiche e la posizione in cima al tuo quartiere e alla tua categoria.'],
    ['La mia attività è già su NapoliUp: come la gestisco?', 'Apri la tua scheda e premi «È la tua attività? Rivendicala»: crei il tuo accesso all\'Area attività e, dopo una breve verifica, gestisci da solo foto, orari, descrizione e contatti.'],
    ['Da dove vengono i dati delle schede?', 'Le schede non ancora verificate provengono da fonti pubbliche come OpenStreetMap. Le schede con il segno di spunta sono state verificate o sono gestite direttamente dal titolare.'],
  ];
cabecera('NapoliUp – Tutte le attività di Napoli, quartiere per quartiere',
  'Ristoranti, pizzerie, bar, negozi, B&B e servizi di Napoli e provincia in un\'unica guida: cerca per quartiere, comune e categoria, guarda la mappa e contatta le attività in un clic.',
  '/', jsonld(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $FAQ)]),
  ['body' => 'home']);
?>
<section class="hero">
  <svg class="skyline" viewBox="0 0 1440 300" preserveAspectRatio="xMidYMax slice" aria-hidden="true">
    <circle class="sk-sun" cx="1265" cy="92" r="26" fill="#f2b33d"/>
    <path class="sk-fill" d="M720 236C840 204 920 120 985 104c26-6 36 20 58 20 24 0 42-48 80-48 52 0 120 108 317 160z" fill="rgba(255,255,255,.06)"/>
    <path class="sk-line" d="M720 236C840 204 920 120 985 104c26-6 36 20 58 20 24 0 42-48 80-48 52 0 120 108 317 160"/>
    <path class="sk-line" d="M120 236v-20h44v-14h26v-12h28v12h66v10h40v9h36v15"/>
    <path class="sk-line" d="M560 236c3-24 1-44-8-64M552 172c-34 2-62-6-66-16 10-14 44-20 74-18 30-2 62 6 66 18-6 12-40 18-74 16z"/>
    <path class="sk-line sk-h" d="M0 236h1440"/>
    <path class="sk-line sk-w" d="M60 258q30-10 60 0t60 0 60 0 60 0M820 272q30-10 60 0t60 0 60 0M1180 256q30-10 60 0t60 0"/>
  </svg>
  <div class="hero-in">
    <p class="eyebrow">La guida alle attività di Napoli e provincia</p>
    <h1>Tutta Napoli,<br><span class="rot" aria-live="polite" data-rot='["quartiere dopo quartiere","pizzeria dopo pizzeria","caffè dopo caffè","bottega dopo bottega","vicolo dopo vicolo"]'>quartiere dopo quartiere</span></h1>
    <p class="lead">Ristoranti, pizzerie, bar, negozi, professionisti e posti dove dormire, con mappa, orari, social e contatti diretti.</p>
    <form class="hero-search" action="/cerca/" method="get" role="search">
      <label class="hs-f hs-q"><span>Cosa cerchi</span><input name="s" type="search" placeholder="Pizza fritta, barbiere, sfogliatella…" autocomplete="off"></label>
      <label class="hs-f"><span>Categoria</span><select name="cat"><option value="">Tutte</option><?php foreach (CATEGORIE as $k => $c) echo '<option value="' . $k . '">' . h($c[0]) . '</option>'; ?></select></label>
      <label class="hs-f"><span>Dove</span><select name="q"><option value="">Napoli e provincia</option><?= luoghi_options() ?></select></label>
      <button class="btn btn-lg" type="submit"><?= icona('search', 20) ?> Cerca</button>
    </form>
    <div class="hero-quick">
      <a href="<?= url_cat('pizzerie') ?>">🍕 Pizzerie</a><a href="<?= url_cat('pasticcerie-gelaterie') ?>">🥐 Sfogliatelle e babà</a><a href="<?= url_q('chiaia', 'pub-locali') ?>">🍸 Aperitivo a Chiaia</a><a href="<?= url_cat('hotel') ?>">🛏️ Dove dormire</a>
      <button type="button" class="chip-near" data-vicino><?= icona('pin', 15) ?> Vicino a me</button>
    </div>
    <div class="hero-stats"><div><b data-count="<?= $tot ?>"><?= num($tot) ?></b><span>attività</span></div><div><b data-count="31">31</b><span>quartieri</span></div><div><b data-count="91">91</b><span>comuni</span></div><div><b data-count="14">14</b><span>categorie</span></div></div>
  </div>
</section>
<div class="marquee" aria-hidden="true"><div class="mq-track"><?php $mq = ['Pizza a portafoglio', 'Sfogliatella riccia', 'Caffè sospeso', 'Presepi di San Gregorio Armeno', 'Lungomare Caracciolo', 'Babà al rum', 'Cuoppo di frittura', 'Botteghe artigiane', 'Spaccanapoli', 'Tramonto a Posillipo', 'Pastiera', 'Sartoria napoletana'];
  $r = ''; foreach ($mq as $m) $r .= '<span>' . h($m) . '</span><i>✦</i>'; echo $r . $r; ?></div></div>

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
  <div class="swiper vetrina-sw"><div class="swiper-wrapper"><?php foreach ($vetrina as $x) echo '<div class="swiper-slide">' . tarjeta($x) . '</div>'; ?></div>
    <div class="sw-nav"><button type="button" class="sw-prev" aria-label="Precedenti">‹</button><div class="sw-pag"></div><button type="button" class="sw-next" aria-label="Successivi">›</button></div></div>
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

<section class="sec sec-tint" id="provincia">
  <div class="sec-h row"><div><p class="eyebrow">Napoli e provincia</p><h2>Oltre la città, comune per comune</h2><p>Dai Campi Flegrei alla Penisola Sorrentina, dal Vesuvio all'agro nolano fino alle isole: le attività dei 91 comuni della provincia, zona per zona.</p></div><a class="btn-ghost" href="/provincia/">Tutti i comuni →</a></div>
  <div class="q-grid">
  <?php foreach (ZONE as $z => $Z): $lc = comuni_di_zona($z); uksort($lc, fn($a, $b) => (in_array($b, COMUNI_PRIMI, true) <=> in_array($a, COMUNI_PRIMI, true)) ?: (($perQ[$b] ?? 0) <=> ($perQ[$a] ?? 0)) ?: strcmp(COMUNI[$a][0], COMUNI[$b][0])); ?>
    <div class="q-mun"><h3><a class="z-link" href="<?= url_zona($z) ?>"><?= h($Z[0]) ?></a></h3>
      <?php foreach (array_slice($lc, 0, 4, true) as $k => $c): ?><a href="<?= url_q($k) ?>"><b><?= h($c[0]) ?></b><small><?= ($perQ[$k] ?? 0) ? num($perQ[$k]) : 'presto' ?></small></a><?php endforeach; ?>
      <?php if (count($lc) > 4): ?><a href="<?= url_zona($z) ?>"><b class="muted">+ altri <?= count($lc) - 4 ?> comuni</b><small>→</small></a><?php endif; ?>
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
