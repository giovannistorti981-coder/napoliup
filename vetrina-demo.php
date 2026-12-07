<?php
// Pagina dimostrativa del layout premium "In Vetrina": due attività INVENTATE, nessun dato reale.
// Le foto (licenza Unsplash, uso libero) vengono scaricate dal server la prima volta e salvate in uploads/demo/.
require __DIR__ . '/lib.php';

$DEMO = [
  'lampara' => [
    'n' => 'Lampàra', 'sotto' => 'Cocktail Club', 'cat' => 'pub-locali', 'tipo' => 'Cocktail bar', 'q' => 'chiaia', 'tema' => 'scuro',
    'acc' => '#c9a45c', 'acc2' => '#e7d3a1', 'accc' => '#e7d3a1', 'font' => "'Cormorant Garamond', Georgia, serif", 'mono' => 'L',
    'claim' => 'Il golfo, in un bicchiere.',
    'storia' => "Lampàra prende il nome dalle lampare dei pescatori che di notte punteggiano il golfo. Dietro il bancone di marmo nero nascono drink che parlano napoletano: limoni della Costiera, finocchietto, caffè tostato a legna e un vermouth fatto in casa con le erbe del Vesuvio.\nSi viene per un aperitivo e si resta fino a tardi, tra vinili, luci basse e una terrazza che guarda il mare.",
    'd' => 'Via del Golfo 12 (indirizzo di esempio)', 'tel' => '081 000 0000', 'ig' => 'lampara.demo', 'lat' => 40.8352, 'lon' => 14.2386,
    'orari' => [['Lun', 'Chiuso'], ['Mar – Gio', '18:30 – 01:00'], ['Ven – Sab', '18:30 – 02:30'], ['Dom', '18:00 – 00:30']],
    'oh' => [null, [1830, 2500], [1830, 2500], [1830, 2500], [1830, 2630], [1830, 2630], [1800, 2430]],
    'cta' => 'Prenota un tavolo',
    'firma' => [
      ['Spritz di Posillipo', 'Aperol, prosecco, soda al limone di Sorrento', '10 €', '1750124933194-e021f47b5f8b'],
      ['Espresso Partenope', 'Vodka, caffè tostato a legna, liquore alle noci', '12 €', '1549746434-6331eadece3c'],
      ['Vesuvio Negroni', 'Gin, vermouth alle erbe vulcaniche, bitter', '12 €', '1638884890569-b9af6dd7bbd8'],
    ],
    'cover' => '1760982192590-de2b005bb4d5',
    'galleria' => ['1514361659284-59851c90d011', '1657593091045-3927d4967afe', '1690335008679-1e319b9fa3d8', '1723691805053-5f4747f5021d'],
    'eventi' => [['ven', 'Venerdì', '22:00', 'Vinile & Negroni', 'DJ set solo vinili, selezione soul e italo-disco.'], ['dom', 'Domenica', '18:00', 'Aperitivo al tramonto', 'Tagliere di salumi campani e due drink in terrazza.']],
  ],
  'sorella-luna' => [
    'n' => 'Sorella Luna', 'sotto' => 'Pasticceria dal 1958', 'cat' => 'pasticcerie-gelaterie', 'tipo' => 'Pasticceria', 'q' => 'san-lorenzo', 'tema' => 'chiaro',
    'acc' => '#b4475c', 'acc2' => '#7c9a5a', 'accc' => '#f6dbe0', 'font' => "'DM Serif Display', Georgia, serif", 'mono' => 'SL',
    'claim' => 'Sfogliatelle calde, dalle sei del mattino.',
    'storia' => "Tre generazioni di pasticcieri nello stesso vicolo del centro storico. Ogni mattina, prima che apra Spaccanapoli, il laboratorio sforna sfogliatelle ricce e frolle, babà al rum e pastiere che seguono la ricetta scritta a mano dalla nonna.\nIn vetrina trovi anche i dolci della tradizione meno conosciuta: il migliaccio, i roccocò a Natale, le zeppole di San Giuseppe a marzo.",
    'd' => 'Vico dei Pasticcieri 3 (indirizzo di esempio)', 'tel' => '081 000 0001', 'ig' => 'sorellaluna.demo', 'lat' => 40.8508, 'lon' => 14.2565,
    'orari' => [['Lun – Sab', '06:00 – 20:30'], ['Dom', '06:30 – 14:00']],
    'oh' => [[600, 2030], [600, 2030], [600, 2030], [600, 2030], [600, 2030], [600, 2030], [630, 1400]],
    'cta' => 'Ordina su WhatsApp',
    'firma' => [
      ['Sfogliatella riccia', 'Ripieno di semola, ricotta e canditi', '1,80 €', '1720091382934-fc9fdff94857'],
      ['Babà al rum', 'Lievitazione naturale, 48 ore', '2,50 €', '1591538519435-4578c3ba26d6'],
      ['Pastiera', 'Grano, ricotta e fiori d’arancio. Su prenotazione', '24 € / kg', '1710077717714-976db5604dd7'],
    ],
    'cover' => '1738036968926-fbcd5ee11e9c',
    'galleria' => ['1762829105165-4e736bc13cbf', '1569358170153-a1b1afa32dbf', '1768607844521-663f256da925'],
    'eventi' => [['sab', 'Sabato', '10:00', 'Laboratorio di sfogliatelle', 'Due ore con il nostro pasticciere, per bambini e adulti.'], ['dom', 'Ogni domenica', '07:00', 'Pastiera della domenica', 'Prenotala entro il venerdì, la ritiri ancora tiepida.']],
  ],
];
$k = $_GET['a'] ?? 'lampara';
if (!isset($DEMO[$k])) $k = 'lampara';
$A = $DEMO[$k];
$BAN = !empty($_GET['ban']); // variante con banner sponsorizzati di esempio (per l'App Promoter)
// Banner di ESEMPIO, inserzionisti inventati. La dicitura «Sponsorizzato» è obbligatoria (D.Lgs. 145/2007).
function ban_demo(string $tipo): string {
  $B = [
    'top' => ['Vesuvio Mobility', 'Scooter elettrici a noleggio in tutta Napoli', '−20% sul primo noleggio', 'Prenota in app', 'b1'],
    'mid' => ['Enoteca Partenope', 'Vini campani a casa tua in 24 ore', 'Falanghina, Aglianico, Lacryma Christi', 'Scopri la selezione', 'b2'],
    'side' => ['Palestra Molo 9', 'Prima settimana gratis', 'Corsi, sala pesi e piscina a due passi dal mare', 'Prova gratis', 'b3'],
  ][$tipo];
  return '<aside class="vt-ban vt-ban-' . $tipo . ' ' . $B[4] . '" aria-label="Spazio pubblicitario"><span class="vt-ban-lab">Sponsorizzato</span><span class="vt-ban-es">Banner di esempio</span>'
    . '<div class="vt-ban-in"><b>' . h($B[0]) . '</b><strong>' . h($B[1]) . '</strong><span>' . h($B[2]) . '</span></div><span class="vt-ban-cta">' . h($B[3]) . ' →</span></aside>';
}
$Q = QUARTIERI[$A['q']] ?? ['Napoli', '', 0, 0, ''];
$CAT = CATEGORIE[$A['cat']];

/** Restituisce l'URL locale della foto Unsplash, scaricandola la prima volta (solo sul server). */
function foto_demo(string $id, int $w = 1600): ?string {
  $dir = __DIR__ . '/uploads/demo'; $f = "$dir/$id-$w.jpg"; $u = "/uploads/demo/$id-$w.jpg";
  if (is_file($f)) return $u;
  static $fail = null, $t0 = null; $t0 = $t0 ?? microtime(true);
  if (!is_dir($dir)) @mkdir($dir, 0755, true);
  $fail = $fail ?? json_leggi("$dir/fail.json");
  if (isset($fail["$id-$w"]) && time() - $fail["$id-$w"] < 86400) return null;
  if (microtime(true) - $t0 > 20) return null; // non bloccare troppo la prima visita
  $ch = curl_init("https://images.unsplash.com/photo-$id?w=$w&q=78&fm=jpg&fit=crop");
  curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_USERAGENT => 'NapoliUp/1.0']);
  $b = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
  if ($code === 200 && $b && strlen($b) > 15000 && @getimagesizefromstring($b)) { file_put_contents($f, $b); return $u; }
  $fail["$id-$w"] = time(); json_scrivi("$dir/fail.json", $fail);
  return null;
}
function img_demo(string $id, int $w, string $alt = '', string $cls = ''): string {
  $u = foto_demo($id, $w);
  return $u ? '<img src="' . h($u) . '" alt="' . h($alt) . '" loading="lazy"' . ($cls ? ' class="' . $cls . '"' : '') . '>' : '<span class="vt-noimg' . ($cls ? " $cls" : '') . '"></span>';
}

$extra = '<link rel="stylesheet" href="/assets/css/vetrina.css?v=' . VER . '"><link rel="stylesheet" href="/assets/vendor/leaflet/leaflet.css">';
cabecera($A['n'] . ' – ' . $A['tipo'] . ' a ' . $Q[0] . ' (demo) | NapoliUp', 'Pagina dimostrativa del profilo In Vetrina di NapoliUp.', '/vetrina-demo.php?a=' . $k, $extra, ['noindex' => true, 'body' => 'vt vt-' . $A['tema']]);
$wa = 'https://wa.me/?text=' . rawurlencode('Ciao ' . $A['n'] . ', vi ho trovato su NapoliUp');
$maps = 'https://www.google.com/maps/dir/?api=1&destination=' . $A['lat'] . ',' . $A['lon'];
?>
<div class="vt-wrap" style="--acc:<?= $A['acc'] ?>;--acc2:<?= $A['acc2'] ?>;--accc:<?= $A['accc'] ?>;--fd:<?= h($A['font']) ?>">
  <div class="vt-demo">
    <span><b>Anteprima del layout In Vetrina</b> · attività inventata, dati di esempio<?= $BAN ? ' · <b>con banner sponsorizzati di esempio</b>' : '' ?></span>
    <nav><?php foreach ($DEMO as $dk => $d) echo '<a href="?a=' . $dk . ($BAN ? '&amp;ban=1' : '') . '"' . ($dk === $k ? ' aria-current="page"' : '') . '>' . h($d['n']) . ' <small>' . h($d['tipo']) . '</small></a>'; ?></nav>
  </div>

  <header class="vt-cover">
    <div class="vt-cover-img"><?= img_demo($A['cover'], 2000, '') ?></div>
    <div class="vt-seal" aria-label="Attività In Vetrina su NapoliUp">
      <svg viewBox="0 0 120 120"><defs><path id="sc" d="M60 60m-44 0a44 44 0 1 1 88 0a44 44 0 1 1-88 0"/></defs>
        <circle cx="60" cy="60" r="58" fill="none" stroke="currentColor" stroke-width="1"/><circle cx="60" cy="60" r="31" fill="none" stroke="currentColor" stroke-width="1"/>
        <text font-size="10.5" letter-spacing="3.1" fill="currentColor"><textPath href="#sc">IN VETRINA · NAPOLIUP · SCELTA DEL MESE · </textPath></text>
        <path d="M60 44l4.6 9.6 10.4 1.4-7.6 7.2 1.9 10.3L60 67.5l-9.3 5 1.9-10.3-7.6-7.2 10.4-1.4z" fill="currentColor"/></svg>
    </div>
    <div class="vt-cover-in">
      <div class="vt-logo"><span><?= h($A['mono']) ?></span></div>
      <p class="vt-kick"><?= h($A['tipo']) ?> · <?= h($Q[0]) ?></p>
      <h1><?= h($A['n']) ?> <em><?= h($A['sotto']) ?></em></h1>
      <p class="vt-claim"><?= h($A['claim']) ?></p>
      <div class="vt-cta">
        <a class="vt-btn vt-btn-p" href="<?= h($wa) ?>" rel="nofollow"><?= icona('wa', 18) ?> <?= h($A['cta']) ?></a>
        <a class="vt-btn" href="tel:<?= h(str_replace(' ', '', $A['tel'])) ?>"><?= icona('tel', 18) ?> Chiama</a>
        <a class="vt-btn" href="<?= h($maps) ?>" rel="nofollow"><?= icona('map', 18) ?> Indicazioni</a>
      </div>
    </div>
    <a class="vt-scroll" href="#storia" aria-label="Scopri di più"><span></span></a>
  </header>
  <div class="vt-maiolica" aria-hidden="true"></div>
  <?php if ($BAN) echo '<div class="vt-sec vt-ban-w">' . ban_demo('top') . '</div>'; ?>

  <section class="vt-sec vt-intro" id="storia">
    <div class="vt-story">
      <p class="vt-label">La nostra storia</p>
      <?php $par = explode("\n", $A['storia']); ?>
      <p class="vt-lead" data-vt><?= h($par[0]) ?></p>
      <?php foreach (array_slice($par, 1) as $p) echo '<p data-vt>' . h($p) . '</p>'; ?>
      <div class="vt-soc" data-vt>
        <a href="https://instagram.com/<?= h($A['ig']) ?>" rel="nofollow"><?= icona('ig', 18) ?> @<?= h($A['ig']) ?></a>
        <a href="#"><?= icona('fb', 18) ?> Facebook</a><a href="#"><?= icona('tt', 18) ?> TikTok</a>
      </div>
    </div>
    <aside class="vt-info" data-vt>
      <div class="vt-open" data-oh='<?= h(json_encode($A['oh'])) ?>'><i></i><span>Orari</span></div>
      <ul class="vt-orari"><?php foreach ($A['orari'] as $o) echo '<li><span>' . h($o[0]) . '</span><b>' . h($o[1]) . '</b></li>'; ?></ul>
      <hr>
      <p><?= icona('pin', 16) ?> <?= h($A['d']) ?>, <?= h($Q[0]) ?></p>
      <p><?= icona('tel', 16) ?> <a href="tel:<?= h(str_replace(' ', '', $A['tel'])) ?>"><?= h($A['tel']) ?></a></p>
      <a class="vt-btn vt-btn-p vt-wide" href="<?= h($wa) ?>" rel="nofollow"><?= icona('wa', 18) ?> <?= h($A['cta']) ?></a>
      <?php if ($BAN) echo ban_demo('side'); ?>
    </aside>
  </section>

  <section class="vt-sec vt-firma">
    <div class="vt-head"><p class="vt-label">Da provare</p><h2>I nostri classici</h2></div>
    <div class="vt-firma-g">
      <?php foreach ($A['firma'] as $i => $f): ?>
      <article class="vt-item" data-vt>
        <div class="vt-item-img"><?= img_demo($f[3], 900, $f[0]) ?></div>
        <div class="vt-item-t"><h3><?= h($f[0]) ?></h3><b><?= h($f[2]) ?></b></div>
        <p><?= h($f[1]) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($BAN) echo '<div class="vt-sec vt-ban-w">' . ban_demo('mid') . '</div>'; ?>
  <section class="vt-sec vt-gal">
    <div class="vt-head"><p class="vt-label">Galleria</p><h2>Dentro <?= h($A['n']) ?></h2></div>
    <div class="vt-mosaic" data-n="<?= count($A['galleria']) ?>">
      <?php foreach ($A['galleria'] as $i => $g) echo '<figure class="m' . $i . '" data-vt>' . img_demo($g, 1200, 'Foto ' . ($i + 1), 'px') . '</figure>'; ?>
    </div>
  </section>
  <div class="vt-maiolica" aria-hidden="true"></div>

  <section class="vt-sec vt-ev">
    <div class="vt-head"><p class="vt-label">In programma</p><h2>Eventi e novità</h2></div>
    <div class="vt-ev-g">
      <?php foreach ($A['eventi'] as $e): ?>
      <article class="vt-evento" data-vt><div class="vt-ev-d"><b><?= h(strtoupper($e[0])) ?></b><span><?= h($e[2]) ?></span></div>
        <div><h3><?= h($e[3]) ?></h3><p><?= h($e[1]) ?> · <?= h($e[4]) ?></p></div></article>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="vt-sec vt-dove">
    <div class="vt-dove-t" data-vt>
      <p class="vt-label">Dove siamo</p>
      <h2><?= h($Q[0]) ?></h2>
      <p><?= h($Q[4]) ?></p>
      <a class="vt-btn vt-btn-p" href="<?= h($maps) ?>" rel="nofollow"><?= icona('map', 18) ?> Portami qui</a>
      <p class="vt-more"><a href="<?= url_q($A['q'], $A['cat']) ?>">Altri posti come questo a <?= h($Q[0]) ?> →</a></p>
    </div>
    <div class="vt-map" id="vt-map" data-lat="<?= $A['lat'] ?>" data-lon="<?= $A['lon'] ?>" data-n="<?= h($A['n']) ?>"></div>
  </section>

  <p class="vt-credit">Foto dimostrative: Unsplash (licenza libera). Nome, indirizzo e contatti sono inventati.</p>

  <div class="vt-bar">
    <a href="tel:<?= h(str_replace(' ', '', $A['tel'])) ?>"><?= icona('tel', 20) ?><span>Chiama</span></a>
    <a href="<?= h($wa) ?>" class="vt-bar-p" rel="nofollow"><?= icona('wa', 20) ?><span><?= h($A['cta']) ?></span></a>
    <a href="<?= h($maps) ?>" rel="nofollow"><?= icona('map', 20) ?><span>Mappa</span></a>
  </div>
</div>
<script src="/assets/vendor/leaflet/leaflet.js" defer></script>
<script src="/assets/js/vetrina.js?v=<?= VER ?>" defer></script>
<?php pie(); ?>
