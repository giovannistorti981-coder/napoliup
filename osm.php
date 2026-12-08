<?php
// Importazione delle attività di Napoli e provincia da OpenStreetMap (dati aperti ODbL): Napoli quartiere per quartiere, poi i comuni della provincia.
// Usato solo da admin.php: ogni chiamata importa un quartiere, così non si supera il tempo massimo del server.

const OSM_SERVER = ['https://overpass-api.de/api/interpreter', 'https://maps.mail.ru/osm/tools/overpass/api/interpreter', 'https://overpass.kumi.systems/api/interpreter', 'https://overpass.private.coffee/api/interpreter'];
const OSM_QFILE = PRIV . '/osm_quartieri.json';
const OSM_CFILE = PRIV . '/osm_comuni.json';        // id OpenStreetMap dei confini comunali
const OSM_CSTATO = PRIV . '/osm_comuni_stato.json'; // slug => [data ultima importazione, elementi]
const QUARTIERI_ALIAS = ['san-carlo-arena' => 'san-carlo-all-arena', 'piscinola-marianella' => 'piscinola', 'chiaiano-ed-uniti' => 'chiaiano',
  'san-giovanni' => 'san-giovanni-a-teduccio', 'zona-industriale-di-napoli' => 'zona-industriale'];

function overpass(string $q) {
  $err = '';
  foreach (OSM_SERVER as $u) {
    $ch = curl_init($u);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['data' => $q]), CURLOPT_RETURNTRANSFER => true,
      CURLOPT_TIMEOUT => 170, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_USERAGENT => 'NapoliUp/1.0 (+https://napoliup.it)', CURLOPT_ENCODING => '']);
    $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); $e = curl_error($ch); curl_close($ch);
    if ($code === 200 && $r) { $j = json_decode($r, true); if (isset($j['elements']) && !($j['elements'] === [] && !empty($j['remark']))) return $j['elements']; if (!empty($j['remark'])) $r = $j['remark']; }
    $err .= " | $u: HTTP $code $e " . mb_substr(preg_replace('~\s+~', ' ', strip_tags((string)$r)), 0, 160);
  }
  throw new RuntimeException('OpenStreetMap non risponde (' . trim($err, ' |') . '). Riprova tra qualche minuto.');
}

/** Passo 0: elenco dei quartieri (confini amministrativi) dentro il Comune di Napoli. */
function osm_quartieri(): array {
  $el = overpass('[out:json][timeout:90];area["boundary"="administrative"]["admin_level"="8"]["name"="Napoli"]->.c;rel(area.c)["boundary"="administrative"]["admin_level"~"^(9|10)$"];out tags;');
  $l10 = []; $l9 = [];
  foreach ($el as $e) {
    $n = $e['tags']['name'] ?? ''; if (!$n) continue;
    $r = ['id' => $e['id'], 'nome' => $n, 'slug' => slugify($n)];
    if (($e['tags']['admin_level'] ?? '') === '10') $l10[] = $r; else $l9[] = $r;
  }
  $lista = $l10 ?: $l9;
  if (!$lista) $lista = [['id' => 0, 'nome' => 'Napoli', 'slug' => 'napoli']];
  json_scrivi(OSM_QFILE, $lista);
  return $lista;
}

function osm_tipo(array $t) {
  if (in_array($t['shop'] ?? '', ['vacant', 'no', 'disused', 'yes'], true) && count(array_intersect_key($t, array_flip(['amenity', 'tourism', 'leisure', 'office', 'craft', 'healthcare']))) === 0) return null;
  foreach (TIPI_OSM as $k => $v) {
    [$tk, $tv] = explode('=', $k);
    if (!isset($t[$tk])) continue;
    if ($tv === '*' || $t[$tk] === $tv || ($tk === 'cuisine' && in_array('pizza', array_map('trim', explode(';', $t[$tk])), true) && in_array($t['amenity'] ?? '', ['restaurant', 'fast_food'], true))) {
      if ($tk === 'cuisine' && !in_array($t['amenity'] ?? '', ['restaurant', 'fast_food'], true)) continue;
      return $v;
    }
  }
  return null;
}

// Gruppi di tipi: per i comuni grandi si scaricano uno alla volta, così il server OpenStreetMap risponde in tempo.
const OSM_PARTI = [
  'nwr(area.a)["name"]["amenity"~"^(restaurant|cafe|bar|pub|fast_food|ice_cream|food_court|nightclub|biergarten|pharmacy|doctors|dentist|clinic|hospital|veterinary|theatre|cinema|arts_centre|library|marketplace|car_wash|driving_school)$"];',
  'nwr(area.a)["name"]["shop"]["shop"!~"^(vacant|no|disused)$"];',
  'nwr(area.a)["name"]["tourism"~"^(hotel|guest_house|hostel|apartment|motel|museum|gallery)$"];nwr(area.a)["name"]["leisure"~"^(fitness_centre|sports_centre|swimming_pool|dance|spa)$"];nwr(area.a)["name"]["office"~"^(estate_agent|lawyer|accountant|insurance|architect)$"];nwr(area.a)["name"]["craft"];nwr(area.a)["name"]["healthcare"];',
];
function osm_query(string $area, ?int $parte = null): string {
  return '[out:json][timeout:160];' . $area . '(' . ($parte === null ? implode('', OSM_PARTI) : OSM_PARTI[$parte]) . ');out center tags;';
}
/** Passo N: importa le attività di un quartiere. Restituisce [nuove, aggiornate]. */
function osm_importa_quartiere(array $Q): array {
  $area = $Q['id'] ? 'area(id:' . (3600000000 + (int)$Q['id']) . ')->.a;' : 'area["boundary"="administrative"]["admin_level"="8"]["name"="Napoli"]->.a;';
  $el = overpass(osm_query($area));
  return osm_unisci($el, QUARTIERI_ALIAS[$Q['slug']] ?? $Q['slug']);
}

// ---------------------------------------------------------------- Provincia: un comune per volta
/** Confini dei comuni della Città metropolitana di Napoli (id OpenStreetMap), salvati in OSM_CFILE. */
function osm_comuni(bool $forza = false): array {
  if (!$forza && is_file(OSM_CFILE) && filemtime(OSM_CFILE) > time() - 30 * 86400) return json_leggi(OSM_CFILE);
  $el = overpass('[out:json][timeout:90];area["boundary"="administrative"]["admin_level"="6"]["name"~"Napoli"]->.p;rel(area.p)["boundary"="administrative"]["admin_level"="8"];out tags center;');
  $l = [];
  foreach ($el as $e) {
    $k = slugify($e['tags']['name'] ?? '');
    if (isset(COMUNI[$k])) $l[$k] = ['id' => $e['id'], 'nome' => $e['tags']['name'], 'lat' => $e['center']['lat'] ?? null, 'lon' => $e['center']['lon'] ?? null];
  }
  if ($l) json_scrivi(OSM_CFILE, $l);
  return $l;
}
/** Importa UNA parte (gruppo di tipi) di un comune della provincia e salva subito ciò che arriva.
 *  Restituisce [nuove, aggiornate, elementi, finito]. Dopo l'ultima parte il comune risulta importato. */
function osm_importa_comune(string $slug): array {
  if (!isset(COMUNI[$slug])) throw new RuntimeException('Comune sconosciuto: ' . $slug);
  $ids = osm_comuni(); if (!isset($ids[$slug])) $ids = osm_comuni(true);
  $area = isset($ids[$slug]) ? 'area(id:' . (3600000000 + (int)$ids[$slug]['id']) . ')->.a;'
    : 'area["boundary"="administrative"]["admin_level"="6"]["name"~"Napoli"]->.p;rel(area.p)["boundary"="administrative"]["admin_level"="8"]["name"="' . addslashes(COMUNI[$slug][0]) . '"];map_to_area->.a;';
  $st = json_leggi(OSM_CSTATO)[$slug] ?? [];
  $parte = (int)($st['p'] ?? 0); if ($parte >= count(OSM_PARTI)) $parte = 0;
  con_blocco(OSM_CSTATO, function (&$s) use ($slug) { $s[$slug]['prova'] = time(); });
  $el = overpass(osm_query($area, $parte));
  $r = osm_unisci($el, $slug);
  $fine = $parte + 1 >= count(OSM_PARTI);
  con_blocco(OSM_CSTATO, function (&$s) use ($slug, $r, $parte, $fine) {
    $x = $s[$slug] ?? [];
    $acc = $parte === 0 ? [0, 0] : ($x['acc'] ?? [0, 0]);
    $acc = [$acc[0] + $r[0], $acc[1] + $r[2]];
    $x['ok'] = time();
    if ($fine) { $x['data'] = date('c'); $x['nuove'] = $acc[0]; $x['el'] = $acc[1]; unset($x['p'], $x['acc']); }
    else { $x['p'] = $parte + 1; $x['acc'] = $acc; }
    $s[$slug] = $x;
  });
  return [$r[0], $r[1], $r[2], $fine];
}
/** Il prossimo comune da importare: prima quelli a metà o mai importati, poi (se $aggiorna) quello aggiornato da più tempo, oltre 7 giorni.
 *  Un comune la cui ultima richiesta è fallita viene ripreso dopo 20 minuti. */
function osm_comune_da_fare(bool $aggiorna): ?string {
  $st = json_leggi(OSM_CSTATO); $best = null; $bt = time() - 7 * 86400;
  foreach (comuni_attivi() as $c) {
    $x = $st[$c] ?? [];
    if (!empty($x['prova']) && $x['prova'] > ($x['ok'] ?? 0) && $x['prova'] > time() - 1200) continue;
    if (isset($x['p']) || empty($x['data']) || empty($x['el'])) return $c;
    $t = strtotime($x['data']); if ($aggiorna && $t < $bt) { $bt = $t; $best = $c; }
  }
  return $best;
}
/** Unisce gli elementi OpenStreetMap all'archivio. */
function osm_unisci(array $el, string $slugQ): array {
  $nuove = 0; $agg = 0;
  modifica_attivita(function (&$d) use ($el, $slugQ, &$nuove, &$agg) {
    $perOsm = []; $ids = [];
    foreach ($d as $i => $x) { if (!empty($x['osm'])) $perOsm[$x['osm']] = $i; $ids[$x['id']] = true; }
    foreach ($el as $e) {
      $t = $e['tags'] ?? [];
      if (isset($t['disused:shop']) || isset($t['abandoned']) || ($t['opening_hours'] ?? '') === 'closed') continue;
      $tipo = osm_tipo($t); if (!$tipo) continue;
      $lat = $e['lat'] ?? ($e['center']['lat'] ?? null); $lon = $e['lon'] ?? ($e['center']['lon'] ?? null);
      if (!$lat) continue;
      $qq = is_luogo($slugQ) ? $slugQ : quartiere_vicino($lat, $lon);
      $via = trim(($t['addr:street'] ?? '') . (isset($t['addr:housenumber']) ? ', ' . $t['addr:housenumber'] : ''), ', ');
      $n = [
        'n' => mb_substr(trim($t['name']), 0, 120), 'cat' => $tipo[0], 'sub' => $tipo[1], 'q' => $qq,
        'd' => $via, 'cap' => $t['addr:postcode'] ?? '', 'lat' => round((float)$lat, 6), 'lon' => round((float)$lon, 6),
        'tel' => $t['phone'] ?? ($t['contact:phone'] ?? ($t['contact:mobile'] ?? '')), 'web' => $t['website'] ?? ($t['contact:website'] ?? ($t['url'] ?? '')),
        'email' => $t['email'] ?? ($t['contact:email'] ?? ''), 'oh' => $t['opening_hours'] ?? '',
        'fb' => social_limpio('fb', $t['contact:facebook'] ?? ($t['facebook'] ?? '')), 'ig' => social_limpio('ig', $t['contact:instagram'] ?? ($t['instagram'] ?? '')),
        'wa' => $t['contact:whatsapp'] ?? '', 'tag' => trim(str_replace(['_', ';'], [' ', ' '], ($t['cuisine'] ?? '') . ' ' . ($t['brand'] ?? ''))),
      ];
      $n['tel'] = trim(explode(';', $n['tel'])[0]);
      if ($n['web'] && !preg_match('~^https?://~i', $n['web'])) $n['web'] = 'https://' . $n['web'];
      $n = array_filter($n, fn($v) => $v !== '' && $v !== null);
      $key = $e['type'][0] . $e['id'];
      if (isset($perOsm[$key])) {
        $i = $perOsm[$key];
        // le schede gestite dal titolare o modificate a mano non vengono sovrascritte: si riempiono solo i campi vuoti
        if (!empty($d[$i]['own']) || !empty($d[$i]['man'])) { foreach ($n as $k => $v) if (empty($d[$i][$k])) $d[$i][$k] = $v; }
        else $d[$i] = array_merge($d[$i], $n);
        $d[$i]['seen'] = date('Y-m-d'); $agg++;
      } else {
        $b = slugify($n['n'] . '-' . quartiere_nome($qq)) ?: 'attivita'; $id = $b; $k = 2;
        while (isset($ids[$id])) $id = $b . '-' . $k++;
        $ids[$id] = true;
        $d[] = ['id' => $id, 'osm' => $key, 'v' => false, 'dest' => false, 'seen' => date('Y-m-d')] + $n;
        $perOsm[$key] = count($d) - 1; $nuove++;
      }
    }
  });
  return [$nuove, $agg, count($el)];
}

/** Geocodifica un indirizzo a Napoli o in provincia (Nominatim, OpenStreetMap). */
function geocodifica(array $x) {
  $qs = []; $citta = comune_di($x['q'] ?? '');
  if (!empty($x['d'])) $qs[] = $x['d'] . ', ' . $citta;
  $qs[] = $x['n'] . ', ' . $citta;
  foreach ($qs as $q) {
    $u = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=it&viewbox=13.80,41.05,14.70,40.50&bounded=1&q=' . rawurlencode($q);
    $ch = curl_init($u);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_USERAGENT => 'NapoliUp/1.0 (+https://napoliup.it)']);
    $r = json_decode((string)curl_exec($ch), true); curl_close($ch);
    if (!empty($r[0]['lat'])) return [round((float)$r[0]['lat'], 6), round((float)$r[0]['lon'], 6)];
    usleep(1100000);
  }
  return null;
}
