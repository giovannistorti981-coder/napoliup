<?php
// Elenchi: /categoria/<cat>/ · /quartiere/<q>/ · /quartiere/<q>/<cat>/ · /comune/<c>/ · /comune/<c>/<cat>/ · /zona/<z>/ · /zona/<z>/<cat>/ · /cerca/?s=
require_once __DIR__ . '/lib.php';
$cat = $_GET['cat'] ?? ''; $q = $_GET['q'] ?? ''; $z = $_GET['z'] ?? ''; $s = limpiar($_GET['s'] ?? '', 80);
$sub = preg_replace('/[^a-z0-9-]/', '', $_GET['sub'] ?? ''); $soloV = !empty($_GET['v']);
$cerca = !empty($_GET['cerca']);
if (($cat && !isset(CATEGORIE[$cat])) || ($q && !is_luogo($q)) || ($z && !isset(ZONE[$z]))) { http_response_code(404); require __DIR__ . '/404.php'; exit; }
$pag = max(1, (int)($_GET['p'] ?? 1));

$d = cargar();
if ($q) $z = ''; // il luogo preciso vince sulla zona
$base = filtra($d, ['cat' => $cat, 'q' => $q, 'z' => $z, 's' => $s]);
$lista = ordenar(filtra($base, ['sub' => $sub, 'v' => $soloV]));
$tot = count($lista);
$pagine = max(1, (int)ceil($tot / PER_PAGINA));
if ($pag > $pagine) $pag = $pagine;
$vis = array_slice($lista, ($pag - 1) * PER_PAGINA, PER_PAGINA);
$subs = []; foreach ($base as $x) if (!empty($x['sub'])) $subs[slugify($x['sub'])] = [$x['sub'], ($subs[slugify($x['sub'])][1] ?? 0) + 1];
uasort($subs, fn($a, $b) => $b[1] <=> $a[1]);

$C = $cat ? CATEGORIE[$cat] : null; $L = $q ? luogo($q) : null; $Z = $z ? ZONE[$z] : null;
$com = $L && $L['tipo'] === 'c'; // comune della provincia
$ZL = $com ? ZONE[$L['zona']] : null;
$dove = $L ? ($com ? prep_a($L['nome']) : prep_a($L['nome']) . ' (Napoli)') : ($Z ? prep_zona($Z[0]) : 'a Napoli');
if ($cerca) {
  $canon = '/cerca/';
  $titolo = $s !== '' ? '«' . $s . '»' . ($L ? ' ' . prep_a($L['nome']) : ' a Napoli') : 'Cerca su NapoliUp';
  $h1 = $s !== '' ? 'Risultati per «' . $s . '»' : ($C ? $C[0] : 'Tutte le attività') . ($L ? ' ' . prep_a($L['nome']) : ($Z ? ' ' . prep_zona($Z[0]) : ' a Napoli e provincia'));
  $desc = 'Cerca tra ' . num(count($d)) . ' attività di Napoli e provincia per nome, categoria, indirizzo, quartiere o comune.';
  $intro = '';
} elseif ($C && $L) {
  $canon = url_q($q, $cat);
  $h1 = $C[0] . ' ' . prep_a($L['nome']);
  $titolo = $h1 . ($com ? ' (NA)' : ' (Napoli)') . ' – ' . num($tot) . ' indirizzi | NapoliUp';
  $desc = corta($C[0] . ($com ? ' ' . prep_a($L['nome']) . ', ' . $ZL[0] : ' nel quartiere ' . $L['nome'] . ' a Napoli') . ': ' . num($tot) . ' indirizzi con mappa, orari, telefono e social. ' . $C[2] . '.');
  $intro = $L['desc'] . ' ' . ($com ? '' : $C[3]);
} elseif ($C && $Z) {
  $canon = url_zona($z, $cat);
  $h1 = $C[0] . ' ' . prep_zona($Z[0]);
  $titolo = $h1 . ' (' . $Z[1] . ') | NapoliUp';
  $desc = corta($C[0] . ' ' . prep_zona($Z[0]) . ': ' . num($tot) . ' indirizzi comune per comune, con mappa, orari, telefono e social.');
  $intro = $Z[2];
} elseif ($C) {
  $canon = url_cat($cat);
  $h1 = $C[0] . ' a Napoli';
  $titolo = $h1 . ' e provincia – ' . num($tot) . ' indirizzi quartiere per quartiere | NapoliUp';
  $desc = corta($C[3]);
  $intro = $C[3];
} elseif ($Z) {
  $canon = url_zona($z);
  $h1 = $Z[0];
  $titolo = $Z[0] . ': attività, ristoranti e negozi di ' . $Z[1] . ' | NapoliUp';
  $desc = corta($Z[2] . ' ' . num($tot) . ' attività con mappa e contatti.');
  $intro = $Z[2];
} elseif ($com) {
  $canon = url_q($q);
  $h1 = 'Attività ' . prep_a($L['nome']);
  $titolo = $L['nome'] . ' (NA): ristoranti, pizzerie, negozi e servizi | NapoliUp';
  $desc = corta($L['desc'] . ' ' . num($tot) . ' attività con mappa e contatti.');
  $intro = $L['desc'];
} else {
  $canon = url_q($q);
  $h1 = 'Attività ' . prep_a($L['nome']);
  $titolo = $L['nome'] . ', Napoli: ristoranti, negozi e servizi del quartiere | NapoliUp';
  $desc = corta($L['desc'] . ' ' . num($tot) . ' attività con mappa e contatti.');
  $intro = $L['desc'];
}
$cr = [];
if ($cerca) $cr['Cerca'] = null;
else {
  if ($com) $cr[$ZL[0]] = url_zona($L['zona']);
  if ($Z) $cr[$Z[0]] = $C ? url_zona($z) : null;
  if ($L) $cr[$L['nome']] = $C ? url_q($q) : null;
  if ($C) $cr[$C[0]] = null;
}

$qs = array_filter(['s' => $cerca ? $s : null, 'cat' => $cerca ? $cat : null, 'q' => $cerca ? $q : null, 'z' => $cerca ? $z : null, 'sub' => $sub ?: null, 'v' => $soloV ? 1 : null]);
$baseUrl = $canon . ($qs ? '?' . http_build_query($qs) : '');
$noindex = $cerca || $sub || $soloV || $pag > 1 || $tot === 0;
cabecera($titolo . ($pag > 1 ? ' – pagina ' . $pag : ''), $desc, $canon . ($pag > 1 && !$noindex ? '?p=' . $pag : ''),
  ($cerca ? '' : jsonld_briciole(array_map(fn($u) => $u ?? $canon, $cr))) . ($vis ? jsonld_lista($vis, $h1) : ''),
  ['noindex' => $noindex, 'mappa' => true, 'body' => 'page-elenco']);
?>
<section class="page-h<?= $C ? ' ph-' . h($cat) : '' ?>">
  <div class="page-h-in">
    <?= briciole($cr) ?>
    <h1><?= $C && !$cerca ? '<span class="h-ico">' . $C[1] . '</span> ' : '' ?><?= h($h1) ?></h1>
    <?php if ($intro): ?><p class="lead"><?= h($intro) ?></p><?php endif; ?>
    <p class="count"><b><?= num($tot) ?></b> attività<?= $L && !$cerca ? ($com ? ' · <a href="' . url_zona($L['zona']) . '">' . h($ZL[0]) . '</a>' : ' · Napoli, Municipalità ' . $L['mun']) : '' ?><?= $Z && !$cerca ? ' · ' . count(comuni_di_zona($z)) . ' comuni' : '' ?></p>
    <?php if ($cerca): ?>
    <form class="hero-search hs-inline" action="/cerca/" method="get" role="search">
      <label class="hs-f hs-q"><span>Cosa cerchi</span><input name="s" type="search" value="<?= h($s) ?>" placeholder="Nome, categoria, via…"></label>
      <label class="hs-f"><span>Categoria</span><select name="cat"><option value="">Tutte</option><?php foreach (CATEGORIE as $k => $c) echo '<option value="' . $k . '"' . ($k === $cat ? ' selected' : '') . '>' . h($c[0]) . '</option>'; ?></select></label>
      <label class="hs-f"><span>Dove</span><select name="q"><option value="">Napoli e provincia</option><?= luoghi_options($q) ?></select></label>
      <button class="btn btn-lg"><?= icona('search', 20) ?> Cerca</button>
    </form>
    <?php endif; ?>
  </div>
</section>

<?php $bctx = banner_ctx($cat, $q, $z); if (!$cerca) echo banner_slot('evidenza', $bctx + ['libero' => $pag === 1 && !$sub && !$soloV ? ($C ? mb_strtolower($C[0]) . ' ' : '') . ($L ? prep_a($L['nome']) : ($Z ? prep_zona($Z[0]) : 'a Napoli e provincia')) : '']); ?>
<div class="wrap elenco">
  <div class="filters">
    <?php if ($subs && count($subs) > 1): ?>
    <div class="chips" role="list">
      <a role="listitem" class="chip<?= $sub ? '' : ' on' ?>" href="<?= h($canon . ($cerca ? '?' . http_build_query(array_filter(['s' => $s, 'cat' => $cat, 'q' => $q])) : '')) ?>">Tutti</a>
      <?php foreach (array_slice($subs, 0, 14, true) as $k => [$nome, $n]):
        $u = $canon . '?' . http_build_query(array_filter(['s' => $cerca ? $s : null, 'cat' => $cerca ? $cat : null, 'q' => $cerca ? $q : null, 'z' => $cerca ? $z : null, 'sub' => $k])); ?>
        <a role="listitem" class="chip<?= $sub === $k ? ' on' : '' ?>" href="<?= h($u) ?>"><?= h($nome) ?> <small><?= $n ?></small></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="f-right">
      <a class="chip<?= $soloV ? ' on' : '' ?>" href="<?= h($canon . '?' . http_build_query(array_filter(['s' => $cerca ? $s : null, 'cat' => $cerca ? $cat : null, 'q' => $cerca ? $q : null, 'z' => $cerca ? $z : null, 'sub' => $sub ?: null, 'v' => $soloV ? null : 1]))) ?>"><?= icona('check', 14) ?> Solo verificate</a>
      <button type="button" class="chip" data-toggle-map><?= icona('map', 14) ?> Mappa</button>
      <?php if ($L || $Z): ?><a class="chip" href="/mappa/?l=<?= h($L ? $q : $z) ?>"><?= icona('pin', 14) ?> Mappa grande</a><?php endif; ?>
    </div>
  </div>

  <div class="mapbox" id="mapElenco" hidden></div>

  <?php if (!$vis): ?>
    <?php if (($com || $Z) && !$C && !$cerca): $nmz = $com ? $L['nome'] : $Z[0]; ?>
    <div class="empty"><p class="big">📍</p><h2>Stiamo arrivando <?= h($com ? prep_a($nmz) : prep_zona($nmz)) ?></h2><p>Stiamo caricando le attività <?= h($com ? 'di ' . $nmz : 'dei comuni ' . prep_zona($nmz, 'di')) ?>: torna a trovarci tra qualche giorno. Hai un'attività qui? <a href="/registra/">Inseriscila gratis</a> e sarai tra le prime a comparire.</p></div>
    <?php else: ?>
    <div class="empty"><p class="big">🔎</p><h2>Nessuna attività trovata</h2><p>Prova a togliere qualche filtro o a cercare in tutta Napoli e provincia. Conosci un'attività che manca? <a href="/registra/">Aggiungila gratis</a>.</p></div>
    <?php endif; ?>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($vis as $i => $x) { echo tarjeta($x, !$L); if ($i === 7) echo banner_slot('elenco', $bctx); } ?>
    </div>
    <?= paginazione($tot, $pag, $baseUrl) ?>
  <?php endif; ?>

  <?php if (!$cerca && ($L || $Z) && !$C): $cq = conteggi($base, 'cat'); arsort($cq); if ($cq): ?>
  <section class="related"><h2>Cosa trovi <?= h($L ? prep_a($L['nome']) : prep_zona($Z[0])) ?></h2>
    <div class="rel-links"><?php foreach ($cq as $k => $n) echo '<a href="' . ($L ? url_q($q, $k) : url_zona($z, $k)) . '">' . CATEGORIE[$k][1] . ' ' . h(CATEGORIE[$k][0]) . ' <small>' . $n . '</small></a>'; ?></div></section>
  <?php endif; endif; ?>
  <?php if (!$cerca && ($Z || $com)): $zz = $Z ? $z : $L['zona']; $cz = conteggi(filtra($d, ['z' => $zz, 'cat' => $cat]), 'q'); $lc = comuni_di_zona($zz); uksort($lc, fn($a, $b) => ($cz[$b] ?? 0) <=> ($cz[$a] ?? 0) ?: strcmp(COMUNI[$a][0], COMUNI[$b][0])); ?>
  <section class="related"><h2><?= $C ? h($C[0]) . ' comune per comune' : ($Z ? 'I comuni ' . h(prep_zona($Z[0], 'di')) : 'Altri comuni ' . h(prep_zona($ZL[0], 'di'))) ?></h2>
    <div class="rel-links"><?php foreach ($lc as $k => $c) if ($k !== $q) echo '<a href="' . url_q($k, $C ? $cat : null) . '">' . h($c[0]) . (($cz[$k] ?? 0) ? ' <small>' . num($cz[$k]) . '</small>' : '') . '</a>'; ?></div></section>
  <?php endif; ?>
  <?php if (!$cerca && $C && !$L && !$Z): $cq = conteggi($base, 'q'); arsort($cq); $cqN = array_filter($cq, fn($k) => isset(QUARTIERI[$k]), ARRAY_FILTER_USE_KEY); $cqP = array_filter($cq, 'is_comune', ARRAY_FILTER_USE_KEY); ?>
  <?php if ($cqN): ?><section class="related"><h2><?= h($C[0]) ?> per quartiere di Napoli</h2>
    <div class="rel-links"><?php foreach ($cqN as $k => $n) echo '<a href="' . url_q($k, $cat) . '">' . h(QUARTIERI[$k][0]) . ' <small>' . $n . '</small></a>'; ?></div></section><?php endif; ?>
  <?php if ($cqP): ?><section class="related"><h2><?= h($C[0]) ?> in provincia</h2>
    <div class="rel-links"><?php foreach ($cqP as $k => $n) echo '<a href="' . url_q($k, $cat) . '">' . h(COMUNI[$k][0]) . ' <small>' . $n . '</small></a>'; ?></div></section><?php endif; ?>
  <?php endif; ?>
  <?php if (!$cerca && $C && ($L || $Z)): ?>
  <section class="related"><h2>Continua a esplorare</h2>
    <div class="rel-links"><a href="<?= url_cat($cat) ?>"><?= $C[1] ?> <?= h($C[0]) ?> in tutta Napoli e provincia</a><?php if ($L): ?><a href="<?= url_q($q) ?>">📍 Tutte le attività <?= h(prep_a($L['nome'])) ?></a><?php endif; ?><?php if ($com): ?><a href="<?= url_zona($L['zona'], $cat) ?>"><?= $C[1] ?> <?= h($C[0]) ?> <?= h(prep_zona($ZL[0])) ?></a><?php endif; ?></div></section>
  <?php endif; ?>
  <div class="note">ℹ️ Le schede senza il segno di spunta provengono da fonti pubbliche e potrebbero non essere aggiornate. È la tua attività? <a href="/registra/">Rivendicala gratis</a> e la verifichiamo.</div>
</div>
<script>window.PUNTI=<?= json_encode(punti(array_slice($lista, 0, 1500)), JSON_UNESCAPED_UNICODE) ?>;</script>
<?php pie(['mappa' => true]);
