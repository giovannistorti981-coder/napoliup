<?php
// Elenchi: /categoria/<cat>/ · /quartiere/<q>/ · /quartiere/<q>/<cat>/ · /cerca/?s=
require_once __DIR__ . '/lib.php';
$cat = $_GET['cat'] ?? ''; $q = $_GET['q'] ?? ''; $s = limpiar($_GET['s'] ?? '', 80);
$sub = preg_replace('/[^a-z0-9-]/', '', $_GET['sub'] ?? ''); $soloV = !empty($_GET['v']);
$cerca = !empty($_GET['cerca']);
if (($cat && !isset(CATEGORIE[$cat])) || ($q && !isset(QUARTIERI[$q]))) { http_response_code(404); require __DIR__ . '/404.php'; exit; }
$pag = max(1, (int)($_GET['p'] ?? 1));

$d = cargar();
$base = filtra($d, ['cat' => $cat, 'q' => $q, 's' => $s]);
$lista = ordenar(filtra($base, ['sub' => $sub, 'v' => $soloV]));
$tot = count($lista);
$pagine = max(1, (int)ceil($tot / PER_PAGINA));
if ($pag > $pagine) $pag = $pagine;
$vis = array_slice($lista, ($pag - 1) * PER_PAGINA, PER_PAGINA);
$subs = []; foreach ($base as $x) if (!empty($x['sub'])) $subs[slugify($x['sub'])] = [$x['sub'], ($subs[slugify($x['sub'])][1] ?? 0) + 1];
uasort($subs, fn($a, $b) => $b[1] <=> $a[1]);

$C = $cat ? CATEGORIE[$cat] : null; $Q = $q ? QUARTIERI[$q] : null;
if ($cerca) {
  $canon = '/cerca/';
  $titolo = $s !== '' ? '«' . $s . '»' . ($Q ? ' a ' . $Q[0] : ' a Napoli') : 'Cerca su NapoliUp';
  $h1 = $s !== '' ? 'Risultati per «' . $s . '»' : ($C ? $C[0] : 'Tutte le attività') . ($Q ? ' a ' . $Q[0] : ' a Napoli');
  $desc = 'Cerca tra ' . num(count($d)) . ' attività di Napoli per nome, categoria, indirizzo o quartiere.';
  $intro = '';
} elseif ($C && $Q) {
  $canon = url_q($q, $cat);
  $h1 = $C[0] . ' a ' . $Q[0];
  $titolo = $h1 . ' (Napoli) – ' . num($tot) . ' indirizzi | NapoliUp';
  $desc = corta($C[0] . ' nel quartiere ' . $Q[0] . ' a Napoli: ' . num($tot) . ' indirizzi con mappa, orari, telefono e social. ' . $C[2] . '.');
  $intro = $Q[4] . ' ' . $C[3];
} elseif ($C) {
  $canon = url_cat($cat);
  $h1 = $C[0] . ' a Napoli';
  $titolo = $h1 . ' – ' . num($tot) . ' indirizzi quartiere per quartiere | NapoliUp';
  $desc = corta($C[3]);
  $intro = $C[3];
} else {
  $canon = url_q($q);
  $h1 = 'Attività a ' . $Q[0];
  $titolo = $Q[0] . ', Napoli: ristoranti, negozi e servizi del quartiere | NapoliUp';
  $desc = corta($Q[4] . ' ' . num($tot) . ' attività con mappa e contatti.');
  $intro = $Q[4];
}
$cr = [];
if ($cerca) $cr['Cerca'] = null;
else { if ($Q) $cr[$Q[0]] = $C ? url_q($q) : null; if ($C) $cr[$C[0]] = null; }

$qs = array_filter(['s' => $cerca ? $s : null, 'cat' => $cerca ? $cat : null, 'q' => $cerca ? $q : null, 'sub' => $sub ?: null, 'v' => $soloV ? 1 : null]);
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
    <p class="count"><b><?= num($tot) ?></b> <?= $tot === 1 ? 'attività' : 'attività' ?><?= $Q && !$cerca ? ' · Municipalità ' . $Q[1] : '' ?></p>
    <?php if ($cerca): ?>
    <form class="hero-search hs-inline" action="/cerca/" method="get" role="search">
      <label class="hs-f hs-q"><span>Cosa cerchi</span><input name="s" type="search" value="<?= h($s) ?>" placeholder="Nome, categoria, via…"></label>
      <label class="hs-f"><span>Categoria</span><select name="cat"><option value="">Tutte</option><?php foreach (CATEGORIE as $k => $c) echo '<option value="' . $k . '"' . ($k === $cat ? ' selected' : '') . '>' . h($c[0]) . '</option>'; ?></select></label>
      <label class="hs-f"><span>Quartiere</span><select name="q"><option value="">Tutta Napoli</option><?php $qq = QUARTIERI; uasort($qq, fn($a, $b) => strcmp($a[0], $b[0])); foreach ($qq as $k => $x) echo '<option value="' . $k . '"' . ($k === $q ? ' selected' : '') . '>' . h($x[0]) . '</option>'; ?></select></label>
      <button class="btn btn-lg"><?= icona('search', 20) ?> Cerca</button>
    </form>
    <?php endif; ?>
  </div>
</section>

<div class="wrap elenco">
  <div class="filters">
    <?php if ($subs && count($subs) > 1): ?>
    <div class="chips" role="list">
      <a role="listitem" class="chip<?= $sub ? '' : ' on' ?>" href="<?= h($canon . ($cerca ? '?' . http_build_query(array_filter(['s' => $s, 'cat' => $cat, 'q' => $q])) : '')) ?>">Tutti</a>
      <?php foreach (array_slice($subs, 0, 14, true) as $k => [$nome, $n]):
        $u = $canon . '?' . http_build_query(array_filter(['s' => $cerca ? $s : null, 'cat' => $cerca ? $cat : null, 'q' => $cerca ? $q : null, 'sub' => $k])); ?>
        <a role="listitem" class="chip<?= $sub === $k ? ' on' : '' ?>" href="<?= h($u) ?>"><?= h($nome) ?> <small><?= $n ?></small></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="f-right">
      <a class="chip<?= $soloV ? ' on' : '' ?>" href="<?= h($canon . '?' . http_build_query(array_filter(['s' => $cerca ? $s : null, 'cat' => $cerca ? $cat : null, 'q' => $cerca ? $q : null, 'sub' => $sub ?: null, 'v' => $soloV ? null : 1]))) ?>"><?= icona('check', 14) ?> Solo verificate</a>
      <button type="button" class="chip" data-toggle-map><?= icona('map', 14) ?> Mappa</button>
    </div>
  </div>

  <div class="mapbox" id="mapElenco" hidden></div>

  <?php if (!$vis): ?>
    <div class="empty"><p class="big">🔎</p><h2>Nessuna attività trovata</h2><p>Prova a togliere qualche filtro o a cercare in tutta Napoli. Conosci un'attività che manca? <a href="/registra/">Aggiungila gratis</a>.</p></div>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($vis as $i => $x) { echo tarjeta($x, !$Q); if ($i === 7) echo banner_slot('elenco', ['cat' => $cat, 'q' => $q]); } ?>
    </div>
    <?= paginazione($tot, $pag, $baseUrl) ?>
  <?php endif; ?>

  <?php if (!$cerca && $Q && !$C): $cq = conteggi($base, 'cat'); arsort($cq); ?>
  <section class="related"><h2>Cosa trovi a <?= h($Q[0]) ?></h2>
    <div class="rel-links"><?php foreach ($cq as $k => $n) echo '<a href="' . url_q($q, $k) . '">' . CATEGORIE[$k][1] . ' ' . h(CATEGORIE[$k][0]) . ' <small>' . $n . '</small></a>'; ?></div></section>
  <?php endif; ?>
  <?php if (!$cerca && $C && !$Q): $cq = conteggi($base, 'q'); arsort($cq); ?>
  <section class="related"><h2><?= h($C[0]) ?> per quartiere</h2>
    <div class="rel-links"><?php foreach ($cq as $k => $n) if (isset(QUARTIERI[$k])) echo '<a href="' . url_q($k, $cat) . '">' . h(QUARTIERI[$k][0]) . ' <small>' . $n . '</small></a>'; ?></div></section>
  <?php endif; ?>
  <?php if (!$cerca && $C && $Q): ?>
  <section class="related"><h2>Continua a esplorare</h2>
    <div class="rel-links"><a href="<?= url_cat($cat) ?>"><?= $C[1] ?> <?= h($C[0]) ?> in tutta Napoli</a><a href="<?= url_q($q) ?>">📍 Tutto il quartiere <?= h($Q[0]) ?></a></div></section>
  <?php endif; ?>
  <div class="note">ℹ️ Le schede senza il segno di spunta provengono da fonti pubbliche e potrebbero non essere aggiornate. È la tua attività? <a href="/registra/">Rivendicala gratis</a> e la verifichiamo.</div>
</div>
<script>window.PUNTI=<?= json_encode(punti(array_slice($lista, 0, 1500)), JSON_UNESCAPED_UNICODE) ?>;</script>
<?php pie(['mappa' => true]);
