<?php
// /provincia/ – Napoli e provincia: le zone e i 91 comuni della Città metropolitana
require_once __DIR__ . '/lib.php';
$d = cargar();
$perQ = conteggi($d, 'q');
$perZ = []; foreach ($perQ as $q => $n) if (is_comune($q)) $perZ[COMUNI[$q][1]] = ($perZ[COMUNI[$q][1]] ?? 0) + $n;
$totP = array_sum($perZ);
$cr = ['Napoli e provincia' => null];
cabecera('Napoli e provincia: attività dei 91 comuni, zona per zona | NapoliUp',
  'Ristoranti, pizzerie, negozi e servizi in tutti i comuni della provincia di Napoli: area flegrea, vesuviana, nolana, giuglianese, penisola sorrentina, isole e area nord.',
  '/provincia/', jsonld_briciole(['Napoli e provincia' => '/provincia/']), ['body' => 'page-elenco']);
?>
<section class="page-h">
  <div class="page-h-in">
    <?= briciole($cr) ?>
    <h1>Napoli e provincia</h1>
    <p class="lead">Oltre ai 31 quartieri di Napoli, NapoliUp racconta le attività dei 91 comuni della provincia: dai Campi Flegrei alla Penisola Sorrentina, dal Vesuvio all'agro nolano, fino alle isole del golfo. Scegli la zona o il comune.</p>
    <p class="count"><b><?= num($totP) ?></b> attività in provincia · <?= count(ZONE) ?> zone · <?= count(COMUNI) ?> comuni · <a href="/#quartieri">Napoli città</a></p>
    <form class="hero-search hs-inline" action="/cerca/" method="get" role="search">
      <label class="hs-f hs-q"><span>Cosa cerchi</span><input name="s" type="search" placeholder="Pizzeria, barbiere, farmacia…"></label>
      <label class="hs-f"><span>Dove</span><select name="q"><option value="">Napoli e provincia</option><?= luoghi_options() ?></select></label>
      <button class="btn btn-lg"><?= icona('search', 20) ?> Cerca</button>
    </form>
  </div>
</section>
<div class="wrap">
  <section class="sec">
    <div class="q-grid">
    <?php foreach (ZONE as $z => $Z): $lc = comuni_di_zona($z); uksort($lc, fn($a, $b) => ($perQ[$b] ?? 0) <=> ($perQ[$a] ?? 0) ?: strcmp(COMUNI[$a][0], COMUNI[$b][0])); ?>
      <div class="q-mun"><h3><a class="z-link" href="<?= url_zona($z) ?>"><?= h($Z[0]) ?> →</a></h3><p class="z-desc"><?= h($Z[1]) ?></p>
        <?php foreach ($lc as $k => $c): ?><a href="<?= url_q($k) ?>"><b><?= h($c[0]) ?></b><small><?= ($perQ[$k] ?? 0) ? num($perQ[$k]) : 'presto' ?></small></a><?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    </div>
  </section>
  <div class="note">ℹ️ Stiamo caricando le attività comune per comune, partendo da Giugliano, Torre del Greco, Pozzuoli, Casoria, Afragola e Acerra. Hai un'attività in provincia? <a href="/registra/">Inseriscila gratis</a>.</div>
</div>
<?php pie();
