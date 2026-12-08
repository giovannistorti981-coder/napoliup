<?php
// Scheda di un'attività: /attivita/<id>/
require_once __DIR__ . '/lib.php';
$id = preg_replace('/[^a-z0-9-]/', '', $_GET['id'] ?? '');
$d = cargar();
$i = trova($d, $id);
if ($i === null) { http_response_code(404); require __DIR__ . '/404.php'; exit; }
$x = $d[$i];
$C = CATEGORIE[$x['cat']] ?? CATEGORIE['servizi'];
$L = luogo($x['q'] ?? ''); $com = $L && $L['tipo'] === 'c'; $citta = comune_di($x['q'] ?? '');
$fotos = $x['fotos'] ?? (!empty($x['img']) ? [$x['img']] : []);
conta($x['id'], 'v');

$dove = $L ? ($com ? $L['nome'] : $L['nome'] . ', Napoli') : 'Napoli';
$sub = $x['sub'] ?? $C[0];
$desc = !empty($x['desc']) ? corta($x['desc']) : corta($x['n'] . ': ' . mb_strtolower($sub) . ' ' . prep_a($dove) . (!empty($x['d']) ? ', ' . $x['d'] : '') . '. Indirizzo, mappa, orari, telefono e social su NapoliUp.');
$url = SITE . url_att($x);
$tel = !empty($x['tel']) ? preg_replace('/[^\d+]/', '', $x['tel']) : '';
$wa = numero_wa($x['wa'] ?? '');
$maps = !empty($x['lat']) ? 'https://www.google.com/maps/dir/?api=1&destination=' . $x['lat'] . ',' . $x['lon']
  : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($x['n'] . ' ' . ($x['d'] ?? '') . ' ' . $citta);
$hor = array_filter($x['hor'] ?? []);
$ev = array_values(array_filter($x['ev'] ?? [], fn($e) => $e['f'] >= date('Y-m-d')));
$menu = $x['menu'] ?? [];
$ld = schema_attivita($x) + ['@context' => 'https://schema.org'];
if (!empty($x['desc'])) $ld['description'] = $x['desc'];
if ($ev) $ld['event'] = array_map(fn($e) => ['@type' => 'Event', 'name' => $e['ti'], 'startDate' => $e['f'] . (preg_match('/^\d{1,2}:\d{2}$/', $e['h'] ?? '') ? 'T' . str_pad($e['h'], 5, '0', STR_PAD_LEFT) : ''), 'location' => ['@type' => 'Place', 'name' => $x['n'], 'address' => ($x['d'] ?? '') . ', ' . $citta]], $ev);
$cr = []; if ($com) $cr[ZONE[$L['zona']][0]] = url_zona($L['zona']); if ($L) { $cr[$L['nome']] = url_q($x['q']); $cr[$C[0]] = url_q($x['q'], $x['cat']); } else $cr[$C[0]] = url_cat($x['cat']); $cr[$x['n']] = null;

// altre attività simili nello stesso quartiere
$simili = array_filter($d, fn($y) => $y['id'] !== $x['id'] && $y['cat'] === $x['cat'] && ($y['q'] ?? '') === ($x['q'] ?? ''));
$simili = array_slice(ordenar($simili), 0, 4);

cabecera($x['n'] . ' – ' . $sub . ' ' . prep_a($dove) . ' | NapoliUp', $desc, url_att($x),
  jsonld($ld) . jsonld_briciole(array_map(fn($u) => $u ?? url_att($x), $cr)),
  ['og' => $fotos[0] ?? null, 'og_type' => 'business.business', 'mappa' => !empty($x['lat']), 'body' => 'page-scheda']);
?>
<article class="scheda" data-scheda="<?= h($x['id']) ?>">
  <header class="s-head<?= $fotos ? ' has-foto' : ' ph-' . h($x['cat']) ?>">
    <?php if ($fotos): ?>
      <div class="s-gal<?= count($fotos) > 1 ? ' multi' : '' ?>">
        <?php foreach (array_slice($fotos, 0, 5) as $k => $f): ?><a href="<?= h($f) ?>" class="g<?= $k ?>" data-lb="<?= $k ?>"><img src="<?= h($f) ?>" alt="<?= h($x['n'] . ($k ? ' – foto ' . ($k + 1) : '')) ?>"<?= $k ? ' loading="lazy"' : '' ?>></a><?php endforeach; ?>
        <?php if (count($fotos) > 5): ?><button type="button" class="g-more" data-lb="5">+<?= count($fotos) - 5 ?> foto</button><?php endif; ?>
      </div>
    <?php else: ?>
      <div class="s-ph" aria-hidden="true"><i><?= $C[1] ?></i></div>
    <?php endif; ?>
  </header>

  <div class="wrap s-wrap">
    <?= briciole($cr) ?>
    <div class="s-title">
      <div>
        <p class="eyebrow"><?= h($sub) ?><?= $L ? ' · ' . h($L['nome']) : '' ?></p>
        <h1><?= h($x['n']) ?></h1>
        <p class="s-badges">
          <?php if (!empty($x['dest'])): ?><span class="pill pill-gold"><?= icona('star', 14) ?> In vetrina</span><?php endif; ?>
          <?= !empty($x['v']) ? '<span class="pill pill-ok">' . icona('check', 14) . ' Scheda verificata</span>' : '<span class="pill">Da verificare</span>' ?>
          <?php if (!empty($x['d'])): ?><span class="s-addr"><?= icona('pin', 15) ?> <?= h($x['d']) ?><?= !empty($x['cap']) ? ', ' . h($x['cap']) : '' ?> <?= h($citta) ?></span><?php endif; ?>
        </p>
      </div>
    </div>

    <div class="s-actions">
      <?php if ($tel): ?><a class="btn" href="tel:<?= h($tel) ?>" data-ev="tel"><?= icona('tel') ?> Chiama</a><?php endif; ?>
      <?php if ($wa): ?><a class="btn btn-wa" href="https://wa.me/<?= h($wa) ?>?text=<?= rawurlencode('Ciao, vi ho trovato su NapoliUp. ') ?>" target="_blank" rel="noopener" data-ev="wa"><?= icona('wa') ?> WhatsApp</a><?php endif; ?>
      <a class="btn-ghost" href="<?= h($maps) ?>" target="_blank" rel="noopener" data-ev="map"><?= icona('map') ?> Indicazioni</a>
      <?php if (!empty($x['web'])): ?><a class="btn-ghost" href="<?= h($x['web']) ?>" target="_blank" rel="noopener nofollow" data-ev="web"><?= icona('web') ?> Sito web</a><?php endif; ?>
      <button type="button" class="btn-ghost" data-share data-title="<?= h($x['n']) ?>" data-url="<?= h($url) ?>"><?= icona('share') ?> Condividi</button>
    </div>

    <div class="s-grid">
      <div class="s-main">
        <?php if (!empty($x['desc'])): ?><section class="s-box"><h2>Chi siamo</h2><div class="prose"><?= nl2br(h($x['desc'])) ?></div></section>
        <?php else: ?><section class="s-box"><h2>Informazioni</h2><p><?= h($x['n']) ?> è <?= h(preg_match('/^[aeiou]/i', $sub) ? "un'" : 'un ') ?><?= h(mb_strtolower($sub)) ?> <?= $com ? h(prep_a($L['nome'])) . ' (' . h(ZONE[$L['zona']][0]) . ')' : ($L ? 'nel quartiere ' . h($L['nome']) . ' (Napoli, Municipalità ' . $L['mun'] . ')' : 'a Napoli') ?><?= !empty($x['d']) ? ', in ' . h($x['d']) : '' ?>. <?= $L ? h($L['desc']) : '' ?></p></section><?php endif; ?>

        <?php if ($ev): ?><section class="s-box"><h2>Eventi e offerte</h2><div class="ev-list">
          <?php foreach ($ev as $e): $t = strtotime($e['f']); ?><div class="ev"><div class="ev-d"><b><?= date('d', $t) ?></b><span><?= ['gen', 'feb', 'mar', 'apr', 'mag', 'giu', 'lug', 'ago', 'set', 'ott', 'nov', 'dic'][date('n', $t) - 1] ?></span></div><div><h3><?= h($e['ti']) ?></h3><?= $e['h'] ? '<p class="muted">' . icona('clock', 14) . ' ' . h($e['h']) . '</p>' : '' ?><?= $e['tx'] ? '<p>' . h($e['tx']) . '</p>' : '' ?></div></div><?php endforeach; ?>
        </div></section><?php endif; ?>

        <?php if (!empty($menu['txt']) || !empty($menu['arch'])): ?><section class="s-box"><h2><?= in_array($x['cat'], ['ristoranti', 'pizzerie', 'bar-caffe', 'pasticcerie-gelaterie', 'street-food', 'pub-locali'], true) ? 'Menu' : 'Listino e servizi' ?></h2>
          <?php if (!empty($menu['txt'])): ?><ul class="menu-list"><?php foreach (array_filter(array_map('trim', explode("\n", $menu['txt']))) as $r) {
            if (preg_match('/^(.*?)[\s–—-]+(\d+(?:[.,]\d{1,2})?\s*€|€\s*\d+(?:[.,]\d{1,2})?)\s*$/u', $r, $m)) echo '<li><span>' . h($m[1]) . '</span><i></i><b>' . h($m[2]) . '</b></li>';
            elseif (preg_match('/^#\s*(.+)/', $r, $m)) echo '<li class="menu-sec">' . h($m[1]) . '</li>';
            else echo '<li><span>' . h($r) . '</span></li>'; } ?></ul><?php endif; ?>
          <?php if (!empty($menu['arch'])): ?><div class="thumbs"><?php foreach ($menu['arch'] as $f) echo '<a href="' . h($f) . '" target="_blank"><img src="' . h($f) . '" alt="Menu di ' . h($x['n']) . '" loading="lazy"></a>'; ?></div><?php endif; ?>
        </section><?php endif; ?>

        <?php if (!empty($x['lat'])): ?><section class="s-box"><h2>Dove si trova</h2><div class="mapbox mapbox-s" id="mapScheda" data-lat="<?= h($x['lat']) ?>" data-lon="<?= h($x['lon']) ?>" data-n="<?= h($x['n']) ?>"></div>
          <p class="muted"><?= !empty($x['d']) ? h($x['d']) . ', ' : '' ?><?= $L && !$com ? h($L['nome']) . ', ' : '' ?><?= h($citta) ?> · <a href="<?= h($maps) ?>" target="_blank" rel="noopener" data-ev="map">Apri in Google Maps →</a></p></section><?php endif; ?>
      </div>

      <aside class="s-side">
        <section class="s-box s-contact"><h2>Contatti</h2>
          <ul class="c-list">
            <?php if (!empty($x['d'])): ?><li><?= icona('pin') ?><span><?= h($x['d']) ?><br><small><?= $L && !$com ? h($L['nome']) . ' · ' : '' ?><?= h($citta) ?></small></span></li><?php endif; ?>
            <?php if ($tel): ?><li><?= icona('tel') ?><a href="tel:<?= h($tel) ?>" data-ev="tel"><?= h($x['tel']) ?></a></li><?php endif; ?>
            <?php if ($wa): ?><li><?= icona('wa') ?><a href="https://wa.me/<?= h($wa) ?>" target="_blank" rel="noopener" data-ev="wa">Scrivi su WhatsApp</a></li><?php endif; ?>
            <?php if (!empty($x['web'])): ?><li><?= icona('web') ?><a href="<?= h($x['web']) ?>" target="_blank" rel="noopener nofollow" data-ev="web"><?= h(preg_replace('~^https?://(www\.)?~', '', rtrim($x['web'], '/'))) ?></a></li><?php endif; ?>
            <?php if (!empty($x['email'])): ?><li><?= icona('mail') ?><a href="mailto:<?= h($x['email']) ?>"><?= h($x['email']) ?></a></li><?php endif; ?>
          </ul>
          <?php $soc = ''; foreach (['ig' => 'Instagram', 'fb' => 'Facebook', 'tt' => 'TikTok'] as $k => $nm) if (!empty($x[$k])) $soc .= '<a class="soc-b soc-' . $k . '" href="' . h(url_social($k, $x[$k])) . '" target="_blank" rel="noopener nofollow" data-ev="soc">' . icona($k, 18) . ' ' . $nm . '</a>';
          if ($soc) echo '<div class="soc-row">' . $soc . '</div>'; ?>
        </section>

        <?php if ($hor || !empty($x['oh'])): ?><section class="s-box"><h2><?= icona('clock') ?> Orari</h2>
          <?php if ($hor): $oggi = (int)date('N') - 1; ?><table class="orari"><?php foreach (GIORNI as $k => $g) echo '<tr' . ($k === $oggi ? ' class="oggi"' : '') . '><th>' . $g . '</th><td>' . h(($x['hor'][$k] ?? '') ?: '—') . '</td></tr>'; ?></table>
            <?= !empty($x['hor_nota']) ? '<p class="muted">' . h($x['hor_nota']) . '</p>' : '' ?>
          <?php else: ?><p><?= h(orari_osm_it($x['oh'])) ?></p><p class="muted">Orari da fonte pubblica: verifica con l'attività.</p><?php endif; ?>
        </section><?php endif; ?>

        <?= banner_slot('scheda', banner_ctx($x['cat'] ?? '', $x['q'] ?? '', '')) ?>

        <?php if (empty($x['own'])): ?><section class="s-box s-claim"><h2>È la tua attività?</h2><p>Rivendica la scheda gratis: aggiungi foto, orari, descrizione e social, e rispondi ai clienti su WhatsApp.</p>
          <a class="btn" href="/registra/?rivendica=<?= rawurlencode($x['id']) ?>">Rivendica la scheda</a></section>
        <?php elseif (empty($x['dest'])): ?><section class="s-box s-claim"><h2>Mettiti in vetrina</h2><p>Passa a In Vetrina: in cima al quartiere, più foto, menu ed eventi.</p><a class="btn-ghost" href="/pubblicita/">Scopri come</a></section><?php endif; ?>
        <p class="s-report"><a href="mailto:<?= h(cfg('email_contatto', 'info@napoliup.it')) ?>?subject=<?= rawurlencode('Segnalazione scheda: ' . $x['n'] . ' (' . $x['id'] . ')') ?>">Segnala un dato errato o un'attività chiusa</a></p>
      </aside>
    </div>

    <?php if ($simili): ?><section class="related"><h2>Altri <?= h(mb_strtolower($C[0])) ?> <?= h($L ? prep_a($L['nome']) : 'a Napoli') ?></h2>
      <div class="grid grid-4"><?php foreach ($simili as $y) echo tarjeta($y, false); ?></div>
      <p><a class="btn-ghost" href="<?= h($L ? url_q($x['q'], $x['cat']) : url_cat($x['cat'])) ?>">Vedi tutti →</a></p></section><?php endif; ?>
  </div>
</article>
<?php if ($fotos): ?><script>window.GALLERIA=<?= json_encode(array_values($fotos), JSON_UNESCAPED_SLASHES) ?>;</script><?php endif; ?>
<?php pie(['mappa' => !empty($x['lat'])]);
