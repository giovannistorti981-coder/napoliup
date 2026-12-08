<?php
// NapoliUp – funzioni comuni (stessa architettura di Sabores de mi Tierra, in chiave Napoli)
const SITE = 'https://napoliup.it';
const NOME = 'NapoliUp';
const PRIV = __DIR__ . '/privado';
const DATA_FILE = PRIV . '/attivita.json';
const TIT_FILE = PRIV . '/titolari.json';
const BAN_FILE = PRIV . '/banner.json';
const STAT_FILE = PRIV . '/statistiche.json';
const PER_PAGINA = 24;
const VER = '4';

set_exception_handler(function ($e) {
  error_log('NapoliUp: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
  if (!headers_sent()) http_response_code(503);
  echo '<!DOCTYPE html><meta charset="utf-8"><title>NapoliUp</title><p style="font-family:sans-serif;padding:2rem">Stiamo facendo manutenzione: riprova tra qualche minuto.</p>';
});

function cfg(?string $k = null, $def = null) {
  static $c = null;
  if ($c === null) {
    $c = @include PRIV . '/config.php'; if (!is_array($c)) $c = [];
    // impostazioni modificabili dal pannello admin (social, prezzi, contatti)
    $c = array_merge($c, array_filter(json_leggi(PRIV . '/impostazioni.json'), fn($v) => $v !== ''));
  }
  if ($k === null) return $c;
  return $c[$k] ?? $def;
}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function slugify($s) {
  $s = str_replace(["'", '’'], ' ', (string)$s);
  $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
  if ($t === false) $t = $s;
  return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($t)), '-');
}
function limpiar($s, $max = 300) { return trim(mb_substr(strip_tags((string)$s), 0, $max)); }
function corta(string $t, int $max = 155): string {
  if (mb_strlen($t) <= $max) return $t;
  $t = mb_substr($t, 0, $max - 1);
  return rtrim(mb_substr($t, 0, mb_strrpos($t, ' ')), ' ,.;:') . '…';
}
function num($n) { return number_format((int)$n, 0, ',', '.'); }

// ---------------------------------------------------------------- Categorie
// slug => [nome, icona, frase breve, testo SEO]
const CATEGORIE = [
  'ristoranti' => ['Ristoranti e trattorie', '🍝', 'Dalla genovese della domenica al pesce del golfo',
    'Trattorie di quartiere, osterie con il ragù che pippia dalla mattina, ristoranti di pesce affacciati sul golfo e cucine d\'autore: a Napoli si mangia bene ovunque, basta sapere dove andare.'],
  'pizzerie' => ['Pizzerie', '🍕', 'La pizza napoletana, patrimonio UNESCO',
    'L\'arte del pizzaiuolo napoletano è patrimonio immateriale dell\'umanità: qui trovi le pizzerie storiche, le nuove insegne dei maestri pizzaioli, la pizza fritta e la pizza a portafoglio.'],
  'bar-caffe' => ['Bar e caffetterie', '☕', 'Il rito del caffè, dalla tazzulella al sospeso',
    'Il caffè a Napoli è un rito sociale: bar storici, caffetterie di quartiere e banconi dove si lascia ancora il caffè sospeso. Qui trovi dove fermarti per una tazzulella fatta come si deve.'],
  'pasticcerie-gelaterie' => ['Pasticcerie e gelaterie', '🥐', 'Sfogliatelle, babà, pastiera e gelato',
    'Sfogliatella riccia o frolla, babà al rum, pastiera tutto l\'anno, graffe e gelato artigianale: le pasticcerie e le gelaterie di Napoli sono una tappa obbligata.'],
  'street-food' => ['Street food e friggitorie', '🍟', 'Cuoppo, frittatine e cibo da passeggio',
    'Cuoppi di frittura, frittatine di pasta, panini con la salsiccia e friarielli, tarallo sugna e pepe: il meglio dello street food napoletano, da mangiare camminando.'],
  'pub-locali' => ['Pub, cocktail bar e locali', '🍸', 'Aperitivi, cocktail e notti napoletane',
    'Baretti di Chiaia, cocktail bar del centro storico, pub, wine bar e locali con musica dal vivo: dove passare la serata a Napoli.'],
  'alimentari' => ['Alimentari, forni e mercati', '🧺', 'Botteghe, salumerie, pescherie e forni',
    'Salumerie, latticini, forni, pescherie, ortofrutta ed enoteche: le botteghe di quartiere e i mercati dove fare la spesa come i napoletani.'],
  'shopping' => ['Moda e shopping', '🛍️', 'Boutique, sartorie, artigiani e negozi',
    'Dalla sartoria napoletana alle boutique di via dei Mille, dai negozi di via Toledo alle botteghe artigiane di San Gregorio Armeno.'],
  'bellezza' => ['Bellezza e benessere', '💇', 'Parrucchieri, estetiste, spa e barbieri',
    'Parrucchieri, barbieri, centri estetici, spa, profumerie e tatuatori: chi si prende cura di te, quartiere per quartiere.'],
  'salute' => ['Salute', '🩺', 'Farmacie, studi medici, dentisti e veterinari',
    'Farmacie, studi medici e dentistici, centri diagnostici, ottici e veterinari: i servizi per la salute vicino a te.'],
  'hotel' => ['Hotel e B&B', '🛏️', 'Dove dormire a Napoli',
    'Hotel sul lungomare, B&B nei palazzi storici, ostelli e case vacanza: dove dormire a Napoli, scegliendo il quartiere giusto.'],
  'cultura' => ['Cultura e tempo libero', '🎭', 'Musei, teatri, cinema e gallerie',
    'Musei, teatri, cinema, gallerie d\'arte, librerie e spazi culturali: la Napoli da vivere oltre la tavola.'],
  'sport' => ['Sport e fitness', '🏋️', 'Palestre, piscine e centri sportivi',
    'Palestre, piscine, campi da padel e da calcetto, scuole di danza e negozi di articoli sportivi.'],
  'servizi' => ['Casa e servizi', '🛠️', 'Professionisti, artigiani e servizi',
    'Fiorai, ferramenta, elettronica, librerie, agenzie, lavanderie, officine e professionisti: tutti i servizi utili della città.'],
];

// Tipo OSM => [categoria, etichetta]. L'ordine conta: vince la prima regola che corrisponde.
const TIPI_OSM = [
  'cuisine=pizza' => ['pizzerie', 'Pizzeria'],
  'amenity=restaurant' => ['ristoranti', 'Ristorante'],
  'amenity=cafe' => ['bar-caffe', 'Caffetteria'],
  'amenity=bar' => ['bar-caffe', 'Bar'],
  'amenity=ice_cream' => ['pasticcerie-gelaterie', 'Gelateria'],
  'shop=pastry' => ['pasticcerie-gelaterie', 'Pasticceria'],
  'shop=confectionery' => ['pasticcerie-gelaterie', 'Dolciumi'],
  'shop=chocolate' => ['pasticcerie-gelaterie', 'Cioccolateria'],
  'amenity=fast_food' => ['street-food', 'Street food'],
  'amenity=food_court' => ['street-food', 'Food court'],
  'amenity=pub' => ['pub-locali', 'Pub'],
  'amenity=nightclub' => ['pub-locali', 'Discoteca'],
  'amenity=biergarten' => ['pub-locali', 'Birreria'],
  'shop=bakery' => ['alimentari', 'Forno e panificio'],
  'shop=butcher' => ['alimentari', 'Macelleria'],
  'shop=seafood' => ['alimentari', 'Pescheria'],
  'shop=greengrocer' => ['alimentari', 'Ortofrutta'],
  'shop=deli' => ['alimentari', 'Salumeria'],
  'shop=cheese' => ['alimentari', 'Latticini'],
  'shop=dairy' => ['alimentari', 'Latticini'],
  'shop=wine' => ['alimentari', 'Enoteca'],
  'shop=alcohol' => ['alimentari', 'Enoteca'],
  'shop=beverages' => ['alimentari', 'Bevande'],
  'shop=coffee' => ['alimentari', 'Torrefazione'],
  'shop=supermarket' => ['alimentari', 'Supermercato'],
  'shop=convenience' => ['alimentari', 'Alimentari'],
  'shop=frozen_food' => ['alimentari', 'Surgelati'],
  'shop=health_food' => ['alimentari', 'Alimenti naturali'],
  'amenity=marketplace' => ['alimentari', 'Mercato'],
  'shop=clothes' => ['shopping', 'Abbigliamento'],
  'shop=shoes' => ['shopping', 'Calzature'],
  'shop=jewelry' => ['shopping', 'Gioielleria'],
  'shop=bag' => ['shopping', 'Pelletteria'],
  'shop=leather' => ['shopping', 'Pelletteria'],
  'shop=boutique' => ['shopping', 'Boutique'],
  'shop=fashion_accessories' => ['shopping', 'Accessori'],
  'shop=watches' => ['shopping', 'Orologeria'],
  'shop=tailor' => ['shopping', 'Sartoria'],
  'craft=tailor' => ['shopping', 'Sartoria'],
  'shop=gift' => ['shopping', 'Regali e souvenir'],
  'shop=art' => ['shopping', 'Arte e presepi'],
  'shop=craft' => ['shopping', 'Artigianato'],
  'shop=department_store' => ['shopping', 'Grande magazzino'],
  'shop=mall' => ['shopping', 'Centro commerciale'],
  'shop=toys' => ['shopping', 'Giocattoli'],
  'shop=perfumery' => ['bellezza', 'Profumeria'],
  'shop=cosmetics' => ['bellezza', 'Cosmetici'],
  'shop=hairdresser' => ['bellezza', 'Parrucchiere'],
  'shop=barber' => ['bellezza', 'Barbiere'],
  'shop=beauty' => ['bellezza', 'Centro estetico'],
  'shop=massage' => ['bellezza', 'Massaggi'],
  'shop=tattoo' => ['bellezza', 'Tatuaggi'],
  'leisure=spa' => ['bellezza', 'Spa'],
  'amenity=pharmacy' => ['salute', 'Farmacia'],
  'shop=chemist' => ['salute', 'Parafarmacia'],
  'amenity=doctors' => ['salute', 'Studio medico'],
  'amenity=dentist' => ['salute', 'Dentista'],
  'amenity=clinic' => ['salute', 'Clinica'],
  'amenity=hospital' => ['salute', 'Ospedale'],
  'amenity=veterinary' => ['salute', 'Veterinario'],
  'shop=optician' => ['salute', 'Ottico'],
  'shop=medical_supply' => ['salute', 'Sanitaria'],
  'healthcare=*' => ['salute', 'Sanità'],
  'tourism=hotel' => ['hotel', 'Hotel'],
  'tourism=guest_house' => ['hotel', 'B&B'],
  'tourism=hostel' => ['hotel', 'Ostello'],
  'tourism=apartment' => ['hotel', 'Casa vacanze'],
  'tourism=motel' => ['hotel', 'Motel'],
  'tourism=museum' => ['cultura', 'Museo'],
  'tourism=gallery' => ['cultura', 'Galleria d\'arte'],
  'amenity=theatre' => ['cultura', 'Teatro'],
  'amenity=cinema' => ['cultura', 'Cinema'],
  'amenity=arts_centre' => ['cultura', 'Spazio culturale'],
  'amenity=library' => ['cultura', 'Biblioteca'],
  'shop=books' => ['cultura', 'Libreria'],
  'shop=music' => ['cultura', 'Dischi e musica'],
  'leisure=fitness_centre' => ['sport', 'Palestra'],
  'leisure=sports_centre' => ['sport', 'Centro sportivo'],
  'leisure=swimming_pool' => ['sport', 'Piscina'],
  'leisure=dance' => ['sport', 'Scuola di danza'],
  'shop=sports' => ['sport', 'Articoli sportivi'],
  'shop=bicycle' => ['sport', 'Biciclette'],
  'shop=florist' => ['servizi', 'Fioraio'],
  'shop=hardware' => ['servizi', 'Ferramenta'],
  'shop=doityourself' => ['servizi', 'Fai da te'],
  'shop=furniture' => ['servizi', 'Arredamento'],
  'shop=electronics' => ['servizi', 'Elettronica'],
  'shop=mobile_phone' => ['servizi', 'Telefonia'],
  'shop=computer' => ['servizi', 'Informatica'],
  'shop=stationery' => ['servizi', 'Cartoleria'],
  'shop=pet' => ['servizi', 'Animali'],
  'shop=dry_cleaning' => ['servizi', 'Lavanderia'],
  'shop=laundry' => ['servizi', 'Lavanderia'],
  'shop=copyshop' => ['servizi', 'Copisteria'],
  'shop=travel_agency' => ['servizi', 'Agenzia viaggi'],
  'shop=car_repair' => ['servizi', 'Officina'],
  'shop=car' => ['servizi', 'Concessionaria'],
  'shop=tobacco' => ['servizi', 'Tabaccheria'],
  'shop=newsagent' => ['servizi', 'Edicola'],
  'shop=kiosk' => ['servizi', 'Edicola'],
  'shop=interior_decoration' => ['servizi', 'Arredo casa'],
  'shop=houseware' => ['servizi', 'Casalinghi'],
  'shop=photo' => ['servizi', 'Fotografo'],
  'office=estate_agent' => ['servizi', 'Agenzia immobiliare'],
  'office=lawyer' => ['servizi', 'Studio legale'],
  'office=accountant' => ['servizi', 'Commercialista'],
  'office=insurance' => ['servizi', 'Assicurazioni'],
  'office=architect' => ['servizi', 'Architetto'],
  'amenity=car_wash' => ['servizi', 'Autolavaggio'],
  'amenity=driving_school' => ['servizi', 'Autoscuola'],
  'craft=*' => ['servizi', 'Artigiano'],
  'shop=*' => ['servizi', 'Negozio'],
];

// ---------------------------------------------------------------- Quartieri (30 quartieri, 10 municipalità)
// slug => [nome, municipalità, lat, lon, presentazione]
const QUARTIERI = [
  'chiaia' => ['Chiaia', 1, 40.8355, 14.2390, 'Il salotto elegante di Napoli: la Riviera, la Villa Comunale, le boutique di via dei Mille e via Calabritto e, la sera, i baretti di vico Belledonne.'],
  'posillipo' => ['Posillipo', 1, 40.8150, 14.2050, 'Ville sul mare, Marechiaro, il Parco Virgiliano e i tramonti più fotografati del golfo, tra ristoranti di pesce e chalet di Mergellina.'],
  'san-ferdinando' => ['San Ferdinando', 1, 40.8360, 14.2490, 'Piazza del Plebiscito, il Teatro di San Carlo, la Galleria Umberto e il lungomare di Santa Lucia con il Castel dell\'Ovo.'],
  'avvocata' => ['Avvocata', 2, 40.8500, 14.2470, 'Tra piazza Dante, via Pessina e il Museo Archeologico: librerie, botteghe e locali a due passi dal centro antico.'],
  'montecalvario' => ['Montecalvario', 2, 40.8430, 14.2450, 'Il cuore dei Quartieri Spagnoli e di via Toledo: murales, trattorie, vicoli e lo shopping della strada più famosa di Napoli.'],
  'mercato' => ['Mercato', 2, 40.8480, 14.2660, 'Piazza Mercato, la basilica del Carmine e le botteghe storiche a ridosso del porto e di corso Garibaldi.'],
  'pendino' => ['Pendino', 2, 40.8470, 14.2600, 'Il Rettifilo, i Banchi Nuovi e il Borgo Orefici, il quartiere dei maestri orafi napoletani.'],
  'porto' => ['Porto', 2, 40.8420, 14.2550, 'Via Medina, il Maschio Angioino e il Molo Beverello, da cui partono gli aliscafi per Capri, Ischia e Procida.'],
  'san-giuseppe' => ['San Giuseppe', 2, 40.8450, 14.2510, 'Monteoliveto, il Gesù Nuovo e le sedi universitarie: il centro tra studio, uffici e passeggio.'],
  'stella' => ['Stella', 3, 40.8580, 14.2500, 'Il rione Sanità con le sue catacombe, i palazzi del Sanfelice e una nuova generazione di pizzerie e locali.'],
  'san-carlo-all-arena' => ['San Carlo all\'Arena', 3, 40.8650, 14.2600, 'Dall\'Orto Botanico al Real Albergo dei Poveri, fino alle porte di Capodimonte e del suo bosco.'],
  'san-lorenzo' => ['San Lorenzo', 4, 40.8520, 14.2600, 'Spaccanapoli, San Gregorio Armeno, via dei Tribunali: il centro storico patrimonio UNESCO e le pizzerie più celebri.'],
  'vicaria' => ['Vicaria', 4, 40.8570, 14.2700, 'Porta Capuana, Castel Capuano e il mercato di Sant\'Antonio Abate, tra commercio storico e vita di quartiere.'],
  'poggioreale' => ['Poggioreale', 4, 40.8650, 14.2900, 'Il Centro Direzionale, gli uffici e i grandi assi commerciali a est della stazione centrale.'],
  'zona-industriale' => ['Zona Industriale', 4, 40.8530, 14.2900, 'L\'area tra il porto e Gianturco, oggi in trasformazione tra logistica, nuove attività e spazi creativi.'],
  'vomero' => ['Vomero', 5, 40.8460, 14.2300, 'Via Scarlatti, piazza Vanvitelli, Castel Sant\'Elmo e la Floridiana: shopping, caffè e panorami sulla collina.'],
  'arenella' => ['Arenella', 5, 40.8560, 14.2250, 'Quartiere residenziale e vivace, tra l\'Antignano, piazza Medaglie d\'Oro e l\'area ospedaliera.'],
  'fuorigrotta' => ['Fuorigrotta', 10, 40.8270, 14.1950, 'Lo stadio Diego Armando Maradona, la Mostra d\'Oltremare, l\'Edenlandia e la cittadella universitaria.'],
  'bagnoli' => ['Bagnoli', 10, 40.8090, 14.1700, 'Il mare di Coroglio, Città della Scienza, i lidi e la vista su Nisida: la Napoli che guarda ai Campi Flegrei.'],
  'pianura' => ['Pianura', 9, 40.8600, 14.1750, 'Quartiere popoloso dell\'area occidentale, ricco di attività di vicinato, artigiani e servizi.'],
  'soccavo' => ['Soccavo', 9, 40.8440, 14.1950, 'Tra il Rione Traiano e viale Adriano, un quartiere di negozi, scuole e servizi per le famiglie.'],
  'chiaiano' => ['Chiaiano', 8, 40.8850, 14.2050, 'Verde, collina e masserie: la zona nord-ovest di Napoli, con le sue tradizioni agricole.'],
  'piscinola' => ['Piscinola', 8, 40.8930, 14.2280, 'Antico casale a nord della città, oggi collegato dalla metropolitana e ricco di attività di quartiere.'],
  'marianella' => ['Marianella', 8, 40.8960, 14.2200, 'Il borgo di Sant\'Alfonso Maria de\' Liguori, con il suo centro raccolto e le botteghe di vicinato.'],
  'scampia' => ['Scampia', 8, 40.8960, 14.2380, 'Comunità, associazioni, sport e nuove energie: il quartiere che sta cambiando volto a nord di Napoli.'],
  'miano' => ['Miano', 7, 40.8850, 14.2500, 'Quartiere residenziale ai margini del Bosco di Capodimonte, con commercio e servizi di prossimità.'],
  'secondigliano' => ['Secondigliano', 7, 40.8950, 14.2650, 'Il lungo corso principale, i mercati e il commercio di quartiere che anima l\'area nord.'],
  'san-pietro-a-patierno' => ['San Pietro a Patierno', 7, 40.8880, 14.2900, 'A ridosso dell\'aeroporto di Capodichino, tra attività di servizio, ristorazione e ospitalità.'],
  'ponticelli' => ['Ponticelli', 6, 40.8530, 14.3400, 'Il quartiere più esteso dell\'area orientale, con il Parco De Filippo e un tessuto di negozi e servizi.'],
  'barra' => ['Barra', 6, 40.8450, 14.3200, 'Le ville vesuviane del Miglio d\'Oro e la Festa dei Gigli, tra tradizione e commercio di quartiere.'],
  'san-giovanni-a-teduccio' => ['San Giovanni a Teduccio', 6, 40.8370, 14.3070, 'Il polo universitario e tecnologico di San Giovanni e il lungomare della Napoli orientale.'],
];

require_once __DIR__ . '/territorio.php';

// ---------------------------------------------------------------- Luoghi: quartieri di Napoli + comuni della provincia (stesso campo 'q' nelle schede)
function is_luogo($s): bool { return is_string($s) && $s !== '' && (isset(QUARTIERI[$s]) || isset(COMUNI[$s])); }
function is_comune($s): bool { return is_string($s) && isset(COMUNI[$s]); }
function quartiere_nome($s) { return QUARTIERI[$s][0] ?? (COMUNI[$s][0] ?? ''); }
/** Dati normalizzati di un quartiere o di un comune. */
function luogo($s): ?array {
  if (isset(QUARTIERI[$s])) { $q = QUARTIERI[$s]; return ['slug' => $s, 'nome' => $q[0], 'tipo' => 'q', 'mun' => $q[1], 'zona' => 'napoli', 'lat' => $q[2], 'lon' => $q[3], 'desc' => $q[4], 'comune' => 'Napoli']; }
  if (isset(COMUNI[$s])) { $c = COMUNI[$s]; return ['slug' => $s, 'nome' => $c[0], 'tipo' => 'c', 'mun' => 0, 'zona' => $c[1], 'lat' => $c[2], 'lon' => $c[3], 'desc' => $c[4], 'comune' => $c[0]]; }
  return null;
}
function zona_di($s): string { return COMUNI[$s][1] ?? (isset(QUARTIERI[$s]) ? 'napoli' : ''); }
function comune_di($s): string { return COMUNI[$s][0] ?? 'Napoli'; }
/** «a Pozzuoli», «ad Acerra», «a Chiaia». */
function prep_a(string $nome): string { return (preg_match('/^A/u', $nome) ? 'ad ' : 'a ') . $nome; }
/** «nell'Area Flegrea», «nelle Isole del golfo», «nella Penisola Sorrentina» (e con 'dell' per «di»). */
function prep_zona(string $nome, string $p = 'in'): string {
  $b = $p === 'di' ? 'de' : 'ne';
  if (preg_match('/^Isole/u', $nome)) return $b . 'lle ' . $nome;
  if (preg_match('/^[AEIOU]/u', $nome)) return $b . 'll\'' . $nome;
  return $b . 'lla ' . $nome;
}
function url_zona($z, $c = null) { return '/zona/' . $z . '/' . ($c ? $c . '/' : ''); }
function comuni_di_zona(string $z): array { return array_filter(COMUNI, fn($c) => $c[1] === $z); }
/** Comuni su cui è attiva l'importazione automatica (scelti dal pannello; all'inizio i primi sei). */
function comuni_attivi(): array {
  $f = PRIV . '/comuni_attivi.json';
  $l = is_file($f) ? json_leggi($f) : COMUNI_PRIMI;
  return array_values(array_filter($l, 'is_comune'));
}
/** Elenco piatto per i menu a tendina del pannello: slug => [etichetta]. */
function luoghi_menu(): array {
  $o = []; $q = QUARTIERI; uasort($q, fn($a, $b) => strcmp($a[0], $b[0]));
  foreach ($q as $k => $x) $o[$k] = [$x[0] . ' (Napoli)'];
  $c = COMUNI; uasort($c, fn($a, $b) => strcmp($a[0], $b[0]));
  foreach ($c as $k => $x) $o[$k] = [$x[0] . ' (' . ZONE[$x[1]][0] . ')'];
  return $o;
}
/** <option> raggruppate: quartieri di Napoli, poi i comuni zona per zona. */
function luoghi_options(string $sel = ''): string {
  $o = '<optgroup label="Napoli, quartieri">'; $q = QUARTIERI; uasort($q, fn($a, $b) => strcmp($a[0], $b[0]));
  foreach ($q as $k => $x) $o .= '<option value="' . $k . '"' . ($k === $sel ? ' selected' : '') . '>' . h($x[0]) . '</option>';
  $o .= '</optgroup>';
  foreach (ZONE as $z => $Z) {
    $o .= '<optgroup label="' . h($Z[0]) . '">'; $c = comuni_di_zona($z); uasort($c, fn($a, $b) => strcmp($a[0], $b[0]));
    foreach ($c as $k => $x) $o .= '<option value="' . $k . '"' . ($k === $sel ? ' selected' : '') . '>' . h($x[0]) . '</option>';
    $o .= '</optgroup>';
  }
  return $o;
}
function quartiere_vicino(float $lat, float $lon): string {
  $best = 'san-lorenzo'; $bd = 1e9;
  foreach (QUARTIERI as $k => $q) { $d = ($q[2] - $lat) ** 2 + (($q[3] - $lon) * 0.76) ** 2; if ($d < $bd) { $bd = $d; $best = $k; } }
  return $best;
}
function url_cat($c) { return '/categoria/' . $c . '/'; }
function url_q($q, $c = null) { return (isset(COMUNI[$q]) ? '/comune/' : '/quartiere/') . $q . '/' . ($c ? $c . '/' : ''); }
function url_att($x) { return '/attivita/' . $x['id'] . '/'; }

// ---------------------------------------------------------------- Piani a pagamento
function piani() {
  return [
    'gratis' => ['nome' => 'Scheda base', 'fotos' => 1, 'menu' => false, 'eventi' => false, 'stat' => false, 'social' => true, 'prezzo' => 'Gratis'],
    'vetrina' => ['nome' => 'In Vetrina', 'fotos' => 12, 'menu' => true, 'eventi' => true, 'stat' => true, 'social' => true, 'prezzo' => cfg('prezzo_vetrina', '99 € / anno')],
  ];
}
function piano_di(array $t) {
  $p = $t['piano'] ?? 'gratis';
  if ($p === 'vetrina' && !empty($t['scade']) && $t['scade'] < date('Y-m-d')) $p = 'gratis';
  return isset(piani()[$p]) ? $p : 'gratis';
}

// ---------------------------------------------------------------- Archivio JSON con blocco (niente database da configurare)
function json_leggi(string $f) { $d = json_decode((string)@file_get_contents($f), true); return is_array($d) ? $d : []; }
function json_scrivi(string $f, $dati) {
  if (!is_dir(dirname($f))) @mkdir(dirname($f), 0750, true);
  $tmp = $f . '.' . bin2hex(random_bytes(3)) . '.tmp';
  if (@file_put_contents($tmp, json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) throw new RuntimeException('Impossibile salvare ' . basename($f));
  @rename($tmp, $f);
}
/** Legge-modifica-salva sotto blocco esclusivo: evita che due salvataggi si sovrascrivano. */
function con_blocco(string $f, callable $fn) {
  $lk = fopen($f . '.lock', 'c');
  flock($lk, LOCK_EX);
  try { $d = json_leggi($f); $r = $fn($d); json_scrivi($f, $d); return $r; }
  finally { flock($lk, LOCK_UN); fclose($lk); }
}
function cargar() {
  static $cache = null;
  if ($cache === null) $cache = json_leggi(DATA_FILE);
  return $cache;
}
function modifica_attivita(callable $fn) {
  $r = con_blocco(DATA_FILE, $fn);
  @unlink(PRIV . '/cache_punti.json');
  return $r;
}
function cargar_tit() { return json_leggi(TIT_FILE); }
function modifica_tit(callable $fn) { return con_blocco(TIT_FILE, $fn); }
function trova(array $d, $id) { foreach ($d as $i => $x) if ($x['id'] === $id) return $i; return null; }

function ordenar(array $d) {
  usort($d, fn($a, $b) => [!empty($b['dest']), !empty($b['v']), !empty($b['fotos'])] <=> [!empty($a['dest']), !empty($a['v']), !empty($a['fotos'])]
    ?: strcasecmp($a['n'], $b['n']));
  return $d;
}
function nuevo_id(array $d, $base) {
  $b = slugify($base) ?: 'attivita'; $id = $b; $k = 2;
  $ids = array_flip(array_column($d, 'id'));
  while (isset($ids[$id])) $id = $b . '-' . $k++;
  return $id;
}

// ---------------------------------------------------------------- Sessione, sicurezza
function sesion() {
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']), 'samesite' => 'Lax']);
    session_name('nup');
    session_start();
  }
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
function csrf_ok() { return hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? ''); }
function freno($clave, $max = 8, $ventana = 900) { // limita i tentativi per IP
  $f = PRIV . '/tentativi_' . $clave . '.json';
  $int = json_leggi($f);
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  $int = array_filter($int, fn($t) => $t > time() - $ventana);
  $mios = count(array_filter(array_keys($int), fn($k) => strpos($k, $ip . '|') === 0));
  return [$mios >= $max, function () use ($f, $int, $ip) { $int[$ip . '|' . microtime(true)] = time(); json_scrivi($f, $int); }];
}

// ---------------------------------------------------------------- Immagini caricate: ricodificate in JPG, mai eseguibili
function subir_imagen(array $f, $carpeta, $max = 1600) {
  if (($f['error'] ?? 1) !== UPLOAD_ERR_OK || $f['size'] > 8 * 1024 * 1024) return null;
  $info = @getimagesize($f['tmp_name']);
  if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) return null;
  $carpeta = preg_replace('/[^a-z0-9-]/', '', strtolower($carpeta)) ?: 'varie';
  $dir = __DIR__ . '/uploads/' . $carpeta;
  if (!is_dir($dir)) mkdir($dir, 0755, true);
  $nombre = bin2hex(random_bytes(6)) . '.jpg';
  if (function_exists('imagecreatefromstring')) {
    $src = @imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$src) return null;
    [$w, $hh] = [imagesx($src), imagesy($src)];
    $k = min(1, $max / max($w, $hh));
    $dst = imagecreatetruecolor((int)round($w * $k), (int)round($hh * $k));
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $hh);
    imageinterlace($dst, true);
    imagejpeg($dst, $dir . '/' . $nombre, 84);
    imagedestroy($src); imagedestroy($dst);
  } else {
    if ($info[2] !== IMAGETYPE_JPEG) return null;
    move_uploaded_file($f['tmp_name'], $dir . '/' . $nombre);
  }
  return '/uploads/' . $carpeta . '/' . $nombre;
}
function borrar_archivo($ruta) {
  if (strpos((string)$ruta, '/uploads/') === 0 && strpos($ruta, '..') === false && is_file(__DIR__ . $ruta)) @unlink(__DIR__ . $ruta);
}
function files_array($k) { // normalizza $_FILES[...][] in un elenco
  $o = [];
  foreach ((array)($_FILES[$k]['tmp_name'] ?? []) as $i => $tmp)
    $o[] = ['tmp_name' => $tmp, 'error' => $_FILES[$k]['error'][$i], 'size' => $_FILES[$k]['size'][$i]];
  return $o;
}

// ---------------------------------------------------------------- Email
function enviar_mail($para, $asunto, $texto, $replyTo = null) {
  $de = cfg('email_mittente', 'no-reply@napoliup.it');
  $rt = $replyTo ?: cfg('email_contatto', 'info@napoliup.it');
  $cab = "From: NapoliUp <$de>\r\nReply-To: $rt\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
  return @mail($para, '=?UTF-8?B?' . base64_encode($asunto) . '?=', $texto, $cab, '-f' . $de);
}

// ---------------------------------------------------------------- Social
function social_limpio(string $k, string $v): string {
  $v = trim(strip_tags($v), " /\t\n\r");
  if ($v === '') return '';
  if (preg_match('~^https?://~i', $v)) return mb_substr($v, 0, 200);
  $v = preg_replace('~^(www\.)?(facebook|instagram|tiktok)\.com/@?~i', '', $v);
  return mb_substr(ltrim($v, '@'), 0, 100);
}
function url_social(string $k, string $v): string {
  if (preg_match('~^https?://~i', $v)) return $v;
  $v = ltrim($v, '@');
  return ['fb' => 'https://www.facebook.com/', 'ig' => 'https://www.instagram.com/', 'tt' => 'https://www.tiktok.com/@'][$k] . rawurlencode($v);
}
function icona(string $k, int $s = 18): string {
  $p = [
    'fb' => 'M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21h3.1z',
    'ig' => 'M12 7.3a4.7 4.7 0 1 0 0 9.4 4.7 4.7 0 0 0 0-9.4zm0 7.7a3 3 0 1 1 0-6 3 3 0 0 1 0 6zm6-7.9a1.1 1.1 0 1 1-2.2 0 1.1 1.1 0 0 1 2.2 0zM12 4.6c2.4 0 2.7 0 3.6.1 2.4.1 3.6 1.3 3.7 3.7.1.9.1 1.2.1 3.6s0 2.7-.1 3.6c-.1 2.4-1.3 3.6-3.7 3.7-.9.1-1.2.1-3.6.1s-2.7 0-3.6-.1c-2.4-.1-3.6-1.3-3.7-3.7-.1-.9-.1-1.2-.1-3.6s0-2.7.1-3.6C4.8 6 6 4.8 8.4 4.7c.9-.1 1.2-.1 3.6-.1zM12 3c-2.4 0-2.8 0-3.7.1C5 3.2 3.2 5 3.1 8.3 3 9.2 3 9.6 3 12s0 2.8.1 3.7c.1 3.3 1.9 5.1 5.2 5.2.9.1 1.3.1 3.7.1s2.8 0 3.7-.1c3.3-.1 5.1-1.9 5.2-5.2.1-.9.1-1.3.1-3.7s0-2.8-.1-3.7C20.8 5 19 3.2 15.7 3.1 14.8 3 14.4 3 12 3z',
    'tt' => 'M16.6 3c.3 2.3 1.6 3.7 3.9 3.9v2.6c-1.3.1-2.5-.3-3.9-1.1v5c0 6.3-6.9 8.3-9.6 3.8-1.8-2.9-.7-8 5-8.2v2.8c-.4.1-.9.2-1.3.3-1.3.4-2 1.2-1.8 2.6.4 2.7 5.3 3.5 4.9-1.8V3h2.8z',
    'wa' => 'M12 2.5a9.5 9.5 0 0 0-8.2 14.3L2.5 21.5l4.8-1.3A9.5 9.5 0 1 0 12 2.5zm0 17.3c-1.5 0-2.9-.4-4.2-1.2l-.3-.2-2.8.7.8-2.8-.2-.3A7.8 7.8 0 1 1 12 19.8zm4.3-5.8c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.5.1l-.7.9c-.1.2-.3.2-.5.1-.2-.1-1-.4-1.9-1.2-.7-.6-1.2-1.4-1.3-1.6-.1-.2 0-.4.1-.5l.4-.4.2-.4v-.4l-.7-1.7c-.2-.4-.4-.4-.5-.4h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 1.9s.8 2.2.9 2.4c.1.2 1.6 2.5 3.9 3.5 1.6.7 2.2.8 3 .6.5-.1 1.4-.6 1.6-1.1.2-.5.2-1 .1-1.1l-.6-.2z',
    'tel' => 'M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2z',
    'web' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm6.9 6h-3a15.7 15.7 0 0 0-1.4-3.6A8 8 0 0 1 18.9 8zM12 4c.8 1.2 1.5 2.5 1.9 4h-3.8c.4-1.5 1.1-2.8 1.9-4zM4.3 14a8.2 8.2 0 0 1 0-4h3.4a16.5 16.5 0 0 0 0 4H4.3zm.8 2h3a15.7 15.7 0 0 0 1.4 3.6A8 8 0 0 1 5.1 16zm3-8h-3a8 8 0 0 1 4.3-3.6C8.9 5.5 8.4 6.7 8.1 8zM12 20c-.8-1.2-1.5-2.5-1.9-4h3.8c-.4 1.5-1.1 2.8-1.9 4zm2.3-6H9.7a14.7 14.7 0 0 1 0-4h4.7a14.7 14.7 0 0 1 0 4zm.3 5.6c.6-1.1 1.1-2.3 1.4-3.6h3a8 8 0 0 1-4.4 3.6zM16.3 14a16.5 16.5 0 0 0 0-4h3.4a8.2 8.2 0 0 1 0 4h-3.4z',
    'map' => 'M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z',
    'share' => 'M18 16.1c-.8 0-1.5.3-2 .8l-7.1-4.1c.1-.3.1-.5.1-.8s0-.5-.1-.8L16 7.1c.5.5 1.2.8 2 .8a3 3 0 1 0-3-3c0 .3 0 .5.1.8L8 9.8a3 3 0 1 0 0 4.4l7.1 4.2c-.1.2-.1.5-.1.7a3 3 0 1 0 3-3z',
    'check' => 'M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z',
    'star' => 'M12 17.3 18.2 21l-1.6-7L22 9.2l-7.2-.6L12 2 9.2 8.6 2 9.2 7.5 14l-1.7 7z',
    'clock' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16zm.5-13H11v6l5.2 3.2.8-1.3-4.5-2.7V7z',
    'search' => 'M15.5 14h-.8l-.3-.3A6.5 6.5 0 1 0 14 15.5l.3.3v.8l5 5 1.5-1.5-5-5zm-6 0a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9z',
    'pin' => 'M12 2a7 7 0 0 0-7 7c0 5.2 7 13 7 13s7-7.8 7-13a7 7 0 0 0-7-7zm0 9.5a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5z',
    'mail' => 'M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z',
  ];
  return '<svg class="ico" viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" aria-hidden="true"><path fill="currentColor" d="' . ($p[$k] ?? '') . '"/></svg>';
}
function link_wa_condividi(string $testo, string $url) { return 'https://wa.me/?text=' . rawurlencode($testo . "\n" . $url); }
function numero_wa(string $tel) {
  $n = preg_replace('/\D+/', '', $tel);
  if ($n === '') return '';
  if (strpos($n, '00') === 0) $n = substr($n, 2);
  if (strlen($n) <= 10 && $n[0] === '3') $n = '39' . $n; // cellulare italiano senza prefisso
  return $n;
}

// ---------------------------------------------------------------- Orari
const GIORNI = ['Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato', 'Domenica'];
function orari_osm_it(string $s): string {
  $s = str_replace(['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su', 'PH', 'off', 'closed', '; ', ','], ['Lun', 'Mar', 'Mer', 'Gio', 'Ven', 'Sab', 'Dom', 'festivi', 'chiuso', 'chiuso', ' · ', ', '], $s);
  return $s === '24/7' ? 'Aperto 24 ore su 24' : $s;
}

// ---------------------------------------------------------------- Statistiche (visite e contatti delle schede)
function conta(string $id, string $tipo = 'v') {
  if (!in_array($tipo, ['v', 'tel', 'wa', 'web', 'map', 'soc'], true)) return;
  if (preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview/i', $_SERVER['HTTP_USER_AGENT'] ?? '')) return;
  $m = date('Y-m');
  con_blocco(STAT_FILE, function (&$s) use ($id, $tipo, $m) {
    $s[$id][$tipo] = ($s[$id][$tipo] ?? 0) + 1;
    if ($tipo === 'v') $s[$id]['m'][$m] = ($s[$id]['m'][$m] ?? 0) + 1;
  });
}

// ---------------------------------------------------------------- Banner ospitati (pubblicità diretta)
const POS_BANNER = [
  'evidenza' => ['In evidenza – in cima alla pagina', 'Comune, quartiere, zona o categoria · 1200×250, oppure creato dalla scheda'],
  'home' => ['Home – sotto la ricerca', '1200×250 (desktop) · si adatta su mobile'],
  'elenco' => ['Elenchi (categorie, quartieri, ricerca)', '1200×200 · tra le schede'],
  'scheda' => ['Scheda attività – colonna', '600×500 · accanto ai contatti'],
  'footer' => ['Tutte le pagine – sopra il footer', '1200×150'],
];
const EVID_MAX = 3; // inserzionisti al massimo a rotazione sulla stessa pagina «in evidenza»
/** Zone selezionabili per i banner: le zone della provincia più Napoli città (tutti i quartieri). */
function zone_banner(): array { return ['napoli' => ['Napoli città (tutti i quartieri)']] + ZONE; }
/** Il banner va mostrato in questo contesto? $ctx: cat, q (quartiere o comune), z (zona del luogo o della pagina). */
function banner_tocca(array $b, array $ctx): bool {
  if (!empty($b['cat']) && !in_array($ctx['cat'] ?? '', (array)$b['cat'], true)) return false;
  if (!empty($b['q']) && !in_array($ctx['q'] ?? '', (array)$b['q'], true)) return false;
  if (!empty($b['z']) && !in_array($ctx['z'] ?? '', (array)$b['z'], true)) return false;
  return true;
}
function banner_attivi(string $pos, array $ctx = []) {
  $oggi = date('Y-m-d'); $o = [];
  foreach (json_leggi(BAN_FILE) as $b) {
    if (empty($b['on']) || ($b['pos'] ?? '') !== $pos || (empty($b['img']) && empty($b['att']))) continue;
    if (!empty($b['dal']) && $b['dal'] > $oggi) continue;
    if (!empty($b['al']) && $b['al'] < $oggi) continue;
    if (!banner_tocca($b, $ctx)) continue;
    $o[] = $b;
  }
  $esc = array_values(array_filter($o, fn($b) => !empty($b['escl'])));
  return $esc ?: $o; // un banner in esclusiva toglie la rotazione
}
/** Contesto banner di una pagina elenco: la zona si ricava dal luogo, così un banner di zona compare anche nei suoi comuni. */
function banner_ctx(string $cat, string $q, string $z): array { return ['cat' => $cat, 'q' => $q, 'z' => $z ?: ($q ? zona_di($q) : '')]; }
function banner_slot(string $pos, array $ctx = []): string {
  if (defined('DEMO_EVID') && $pos === 'evidenza') return !empty(DEMO_EVID['x']) ? banner_auto(DEMO_EVID, true) : banner_esempio('evidenza'); // anteprima per l'App Promoter (promoter/demo-evidenza.php)
  if (defined('DEMO_BAN')) return banner_esempio($pos); // anteprima per l'App Promoter (promoter/demo-home.php)
  $l = banner_attivi($pos, $ctx);
  if (!$l) return $pos === 'evidenza' && !empty($ctx['libero']) && cfg('evidenza_libero', '1') ? banner_libero($ctx['libero']) : '';
  $b = $l[array_rand($l)];
  con_blocco(PRIV . '/banner_stat.json', function (&$s) use ($b) { $s[$b['id']]['i'] = ($s[$b['id']]['i'] ?? 0) + 1; });
  if (empty($b['img'])) return banner_auto($b);
  $img = '<img src="' . h($b['img']) . '" alt="' . h($b['alt'] ?: $b['titolo']) . '" loading="' . ($pos === 'evidenza' ? 'eager' : 'lazy') . '">';
  if (!empty($b['img_m'])) $img = '<picture><source media="(max-width:640px)" srcset="' . h($b['img_m']) . '">' . $img . '</picture>';
  return '<aside class="ban ban-' . h($pos) . '" aria-label="Spazio pubblicitario"><span class="ban-lab">Sponsorizzato</span>'
    . (!empty($b['url']) || !empty($b['att']) ? '<a href="/b/' . h($b['id']) . '" target="_blank" rel="sponsored noopener">' . $img . '</a>' : $img) . '</aside>';
}
/** Attività collegata a un banner (per i banner creati dalla scheda). */
function banner_att(array $b): ?array {
  if (empty($b['att'])) return null;
  foreach (cargar() as $x) if ($x['id'] === $b['att']) return $x;
  return null;
}
/** Banner «in evidenza» creato in automatico dalla scheda dell'attività: foto, nome, frase e pulsante. */
function banner_auto(array $b, bool $demo = false): string {
  $x = $demo ? ($b['x'] ?? null) : banner_att($b);
  if (!$x) return '';
  $foto = img_attivita($x); $c = CATEGORIE[$x['cat'] ?? ''] ?? null;
  $info = trim(($x['sub'] ?? '') ?: ($c[0] ?? ''));
  $frase = $b['testo'] ?? '' ?: ($x['desc'] ?? '' ? corta($x['desc'], 110) : ($x['d'] ?? ''));
  $href = $demo ? url_att($x) : '/b/' . $b['id'];
  return '<aside class="ban ban-evidenza ban-auto" aria-label="Spazio pubblicitario"><span class="ban-lab">Sponsorizzato</span>'
    . '<a href="' . h($href) . '" rel="sponsored"' . ($demo ? ' target="_blank"' : '') . '>'
    . ($foto ? '<img src="' . h($foto) . '" alt="" loading="eager">' : '<span class="ba-ph">' . ($c[1] ?? '⭐') . '</span>')
    . '<span class="ba-t"><small>⭐ In evidenza' . ($info ? ' · ' . h($info) : '') . ' · ' . h(quartiere_nome($x['q'] ?? '')) . '</small><b>' . h($x['n']) . '</b>'
    . ($frase ? '<span>' . h($frase) . '</span>' : '') . '</span><em>Scopri →</em></a></aside>';
}
/** Spazio «in evidenza» libero: riga discreta, senza prezzi, che porta a /pubblicita/. */
function banner_libero(string $dove): string {
  return '<aside class="ban ban-evidenza ban-libero" aria-label="Spazio pubblicitario disponibile"><a href="/pubblicita/#banner"><span>⭐ Spazio in evidenza disponibile</span>'
    . '<b>Metti qui la tua attività: è la prima cosa che vede chi cerca ' . h($dove) . '</b><em>Scopri come →</em></a></aside>';
}

/** Banner di ESEMPIO (inserzionisti inventati) per mostrare ai clienti dove appare la pubblicità. Solo nell'App Promoter. */
function banner_esempio(string $pos): string {
  $B = ['home' => ['Vesuvio Mobility', 'Scooter elettrici a noleggio in tutta Napoli', '−20% sul primo noleggio', 'Prenota in app', '#0a7cc1,#12b3a8'],
    'evidenza' => ['La tua attività qui', 'Il primo nome che vede chi cerca in questa pagina', 'Foto, nome, una frase e il link alla tua scheda', 'Scopri', '#0b1f33,#0a7cc1'],
    'footer' => ['Enoteca Partenope', 'Vini campani a casa tua in 24 ore', 'Falanghina, Aglianico, Lacryma Christi', 'Scopri la selezione', '#5b1530,#8d2546']];
  if (!isset($B[$pos])) return '';
  [$n, $t, $s, $c, $g] = $B[$pos];
  return '<aside id="ban-' . $pos . '" class="ban ban-' . $pos . ' ban-es" aria-label="Spazio pubblicitario" style="--g:linear-gradient(120deg,' . $g . ')"><span class="ban-lab">Sponsorizzato</span>'
    . '<div class="ban-es-in"><div><b>' . h($n) . '</b><strong>' . h($t) . '</strong><span>' . h($s) . '</span></div><em>' . h($c) . ' →</em><small>Banner di esempio</small></div></aside>';
}

// ---------------------------------------------------------------- Listino pubblicità (RISERVATO: solo pannello e App Promoter, mai sul sito)
const LISTINO_FILE = PRIV . '/listino_banner.json';
const LISTINO_BASE = [
  'righe' => [
    ['nome' => 'In evidenza · quartiere o comune', 'desc' => 'In cima alla pagina di un quartiere di Napoli o di un comune (es. Acerra), anche nelle sue pagine per categoria', 'm1' => '29', 'm3' => '75', 'm12' => '240'],
    ['nome' => 'In evidenza · una categoria in un quartiere o comune', 'desc' => 'Solo chi cerca proprio quello: es. «Pizzerie ad Acerra», «Parrucchieri al Vomero»', 'm1' => '19', 'm3' => '49', 'm12' => '159'],
    ['nome' => 'In evidenza · zona intera', 'desc' => 'Pagina della zona e di tutti i suoi comuni: es. Area Nolana, Penisola Sorrentina', 'm1' => '59', 'm3' => '149', 'm12' => '490'],
    ['nome' => 'In evidenza · Napoli città', 'desc' => 'Tutti i 31 quartieri di Napoli', 'm1' => '79', 'm3' => '199', 'm12' => '690'],
    ['nome' => 'In evidenza · categoria in tutta Napoli e provincia', 'desc' => 'Es. tutte le pagine «Ristoranti», in città e in provincia', 'm1' => '79', 'm3' => '199', 'm12' => '690'],
    ['nome' => 'Home page', 'desc' => 'Sotto la ricerca: lo spazio più visto del sito', 'm1' => '99', 'm3' => '249', 'm12' => '890'],
    ['nome' => 'Colonna delle schede', 'desc' => 'Accanto ai contatti nelle schede di una categoria o di un luogo', 'm1' => '29', 'm3' => '75', 'm12' => '240'],
    ['nome' => 'Tutte le pagine, sopra il footer', 'desc' => 'Presenza su tutto il sito', 'm1' => '49', 'm3' => '129', 'm12' => '450'],
  ],
  'note' => "Al massimo 3 inserzionisti a rotazione sulla stessa pagina: chi arriva prima sceglie il posto.\nEsclusiva (unico banner sulla pagina, niente rotazione): +50%.\nChi ha già In Vetrina: −20% sul banner.\nIl banner lo creiamo noi dalla scheda (foto, nome e una frase), incluso nel prezzo. Grafica su misura: +30 € una tantum.\nOgni banner porta la dicitura «Sponsorizzato». Report di visualizzazioni e clic su richiesta.",
];
function listino_banner(): array { $l = json_leggi(LISTINO_FILE); return !empty($l['righe']) ? $l + ['note' => ''] : LISTINO_BASE; }
/** Occupazione degli spazi «in evidenza» di una pagina, oggi e nei prossimi mesi (per le promoter: niente nomi dei clienti). */
function evidenza_occupati(array $ctx): array {
  $oggi = date('Y-m-d'); $o = [];
  foreach (json_leggi(BAN_FILE) as $b) {
    if (empty($b['on']) || ($b['pos'] ?? '') !== 'evidenza' || (!empty($b['al']) && $b['al'] < $oggi)) continue;
    if (!banner_tocca($b, $ctx)) continue;
    $o[] = ['dal' => $b['dal'] ?? '', 'al' => $b['al'] ?? '', 'escl' => !empty($b['escl'])];
  }
  return $o;
}

// ---------------------------------------------------------------- Card attività
function img_attivita(array $x) { return $x['fotos'][0] ?? ($x['img'] ?? ''); }
function tarjeta(array $x, bool $conQ = true): string {
  $cat = CATEGORIE[$x['cat']] ?? CATEGORIE['servizi'];
  $img = img_attivita($x);
  $u = h(url_att($x));
  $o = '<article class="card ph-' . h($x['cat']) . (!empty($x['dest']) ? ' is-dest' : '') . '" data-id="' . h($x['id']) . '">';
  $o .= '<a class="card-media' . ($img ? '' : ' no-img') . '" href="' . $u . '" tabindex="-1" aria-hidden="true">';
  $o .= $img ? '<img src="' . h($img) . '" alt="" loading="lazy">' : '<span class="ph ph-' . h($x['cat']) . '"><i>' . $cat[1] . '</i></span>';
  if (!empty($x['dest'])) $o .= '<span class="pill pill-gold">' . icona('star', 13) . ' In vetrina</span>';
  $o .= '</a><div class="card-body">';
  $o .= '<p class="card-kicker">' . h($x['sub'] ?? $cat[0]) . ($conQ && !empty($x['q']) ? ' · ' . h(quartiere_nome($x['q'])) : '') . '</p>';
  $o .= '<h3><a href="' . $u . '">' . h($x['n']) . '</a>' . (!empty($x['v']) ? ' <span class="ok" title="Scheda verificata">' . icona('check', 15) . '</span>' : '') . '</h3>';
  if (!empty($x['d'])) $o .= '<p class="card-addr">' . h($x['d']) . '</p>';
  if (!empty($x['desc'])) $o .= '<p class="card-desc">' . h(corta($x['desc'], 110)) . '</p>';
  $o .= '<div class="card-act">';
  if (!empty($x['lat'])) $o .= '<a href="https://www.google.com/maps/dir/?api=1&amp;destination=' . $x['lat'] . ',' . $x['lon'] . '" target="_blank" rel="noopener" data-ev="map" aria-label="Indicazioni">' . icona('map', 16) . '<span>Indicazioni</span></a>';
  if (!empty($x['tel'])) $o .= '<a href="tel:' . h(preg_replace('/[^\d+]/', '', $x['tel'])) . '" data-ev="tel" aria-label="Chiama">' . icona('tel', 16) . '<span>Chiama</span></a>';
  foreach (['ig' => 'Instagram', 'fb' => 'Facebook', 'tt' => 'TikTok'] as $k => $nm) if (!empty($x[$k])) $o .= '<a class="soc" href="' . h(url_social($k, $x[$k])) . '" target="_blank" rel="noopener nofollow" data-ev="soc" aria-label="' . $nm . '">' . icona($k, 16) . '</a>';
  $o .= '</div></div></article>';
  return $o;
}

// ---------------------------------------------------------------- JSON-LD
function schema_tipo($cat) {
  return ['ristoranti' => 'Restaurant', 'pizzerie' => 'Restaurant', 'bar-caffe' => 'CafeOrCoffeeShop', 'pasticcerie-gelaterie' => 'Bakery', 'street-food' => 'FastFoodRestaurant',
    'pub-locali' => 'BarOrPub', 'alimentari' => 'GroceryStore', 'shopping' => 'Store', 'bellezza' => 'HealthAndBeautyBusiness', 'salute' => 'MedicalBusiness',
    'hotel' => 'LodgingBusiness', 'cultura' => 'EntertainmentBusiness', 'sport' => 'SportsActivityLocation', 'servizi' => 'LocalBusiness'][$cat] ?? 'LocalBusiness';
}
function schema_attivita(array $x): array {
  $r = ['@type' => schema_tipo($x['cat']), 'name' => $x['n'], 'url' => SITE . url_att($x),
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => $x['d'] ?? '', 'addressLocality' => comune_di($x['q'] ?? ''), 'postalCode' => $x['cap'] ?? '', 'addressRegion' => 'NA', 'addressCountry' => 'IT']];
  if (!empty($x['tel'])) $r['telephone'] = $x['tel'];
  if (!empty($x['lat'])) $r['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $x['lat'], 'longitude' => $x['lon']];
  if ($i = img_attivita($x)) $r['image'] = (strpos($i, 'http') === 0 ? '' : SITE) . $i;
  $same = [];
  foreach (['fb', 'ig', 'tt'] as $k) if (!empty($x[$k])) $same[] = url_social($k, $x[$k]);
  if (!empty($x['web'])) $same[] = $x['web'];
  if ($same) $r['sameAs'] = $same;
  return $r;
}
function jsonld($data) { return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>'; }
function jsonld_lista(array $lista, string $nome) {
  $items = [];
  foreach (array_values($lista) as $i => $x) $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => SITE . url_att($x), 'name' => $x['n']];
  return jsonld(['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $nome, 'itemListElement' => $items]);
}
function jsonld_briciole(array $b) {
  $it = []; $i = 1;
  foreach ($b as $nome => $url) $it[] = ['@type' => 'ListItem', 'position' => $i++, 'name' => $nome, 'item' => SITE . $url];
  return jsonld(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $it]);
}
function briciole(array $b) {
  $o = '<nav class="crumbs" aria-label="Percorso"><a href="/">Home</a>';
  foreach ($b as $nome => $url) $o .= '<span>/</span>' . ($url ? '<a href="' . h($url) . '">' . h($nome) . '</a>' : '<b>' . h($nome) . '</b>');
  return $o . '</nav>';
}

// ---------------------------------------------------------------- Layout
function logo_svg($s = 40) {
  static $n = 0; $n++; $g = 'lg' . $n; $c = 'lc' . $n;
  return '<svg class="logo-mark" width="' . $s . '" height="' . $s . '" viewBox="0 0 48 48" aria-hidden="true"><defs><linearGradient id="' . $g . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#1aa0e6"/><stop offset="1" stop-color="#0866a6"/></linearGradient><clipPath id="' . $c . '"><circle cx="24" cy="19.5" r="11"/></clipPath></defs>'
    . '<path d="M24 2.5c9.7 0 17.5 7.6 17.5 17 0 12.4-14.6 24.6-16.3 26a1.9 1.9 0 0 1-2.4 0C21.1 44.1 6.5 31.9 6.5 19.5c0-9.4 7.8-17 17.5-17z" fill="url(#' . $g . ')"/><circle cx="24" cy="19.5" r="11" fill="#fff"/>'
    . '<g clip-path="url(#' . $c . ')"><circle class="lm-sun" cx="28.6" cy="13.6" r="2.6" fill="#f2b33d"/><path d="M10 27.5c3.8-2 6.2-6.6 9-7.9 1.3-.6 2 1.2 3 1.2 1.2 0 2.3-3.6 4.3-3.6 2.7 0 5.7 6.5 11.7 10.3V32H10z" fill="#0b2b4a"/><path d="M12 27.8q2-1.2 4 0t4 0 4 0 4 0 4 0 4 0" fill="none" stroke="#fff" stroke-width="1.3" stroke-linecap="round"/></g></svg>';
}
function cabecera($title, $desc, $canon, $extra = '', array $opt = []) {
  $og = $opt['og'] ?? SITE . '/assets/img/og.jpg';
  if ($og && strpos($og, 'http') !== 0) $og = SITE . $og;
  $ga = cfg('ga_id', '');
  ?><!DOCTYPE html>
<html lang="it">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<link rel="canonical" href="<?= h(SITE . $canon) ?>">
<?php if (!empty($opt['noindex'])): ?><meta name="robots" content="noindex, follow">
<?php endif; ?>
<meta property="og:type" content="<?= h($opt['og_type'] ?? 'website') ?>">
<meta property="og:site_name" content="NapoliUp">
<meta property="og:locale" content="it_IT">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:url" content="<?= h(SITE . $canon) ?>">
<meta property="og:image" content="<?= h($og) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#0b1f33">
<link rel="icon" href="/assets/img/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/img/icon-180.png">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="preload" href="/assets/fonts/poppins-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/poppins-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/assets/vendor/swiper/swiper-bundle.min.css">
<?php if (!empty($opt['mappa'])): ?><link rel="stylesheet" href="/assets/vendor/leaflet/leaflet.css"><link rel="stylesheet" href="/assets/vendor/markercluster/MarkerCluster.css"><link rel="stylesheet" href="/assets/vendor/markercluster/MarkerCluster.Default.css">
<?php endif; ?>
<link rel="stylesheet" href="/assets/css/napoliup.css?v=<?= VER ?>">
<?= jsonld(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'NapoliUp', 'url' => SITE . '/',
  'potentialAction' => ['@type' => 'SearchAction', 'target' => SITE . '/cerca/?s={q}', 'query-input' => 'required name=q'],
  'publisher' => ['@type' => 'Organization', 'name' => 'PikaWeb ADV']]) ?>
<?php if ($ga): ?><script>window.GA_ID=<?= json_encode($ga) ?>;</script><?php endif; ?>
<?= $extra ?>
</head>
<body class="<?= h($opt['body'] ?? '') ?>">
<a class="skip" href="#main">Vai al contenuto</a>
<header class="top" id="top">
  <div class="top-in">
    <a href="/" class="brand" aria-label="NapoliUp, home"><?= logo_svg(38) ?><span class="brand-w">napoli<b>up</b></span></a>
    <form class="top-search" action="/cerca/" method="get" role="search"><?= icona('search', 18) ?><input name="s" type="search" placeholder="Cerca pizzerie, barbieri, B&amp;B…" aria-label="Cerca su NapoliUp" value="<?= h($_GET['s'] ?? '') ?>"></form>
    <nav class="top-nav" aria-label="Menu principale">
      <a href="/#categorie">Categorie</a>
      <a href="/#quartieri">Quartieri</a>
      <a href="/provincia/">Provincia</a>
      <a href="/mappa/">Mappa</a>
      <a href="/pubblicita/">Pubblicità</a>
      <a href="/area/" class="top-area">Area attività</a>
      <a href="/registra/" class="btn btn-sm">Aggiungi la tua attività</a>
    </nav>
    <button class="burger" type="button" aria-label="Apri il menu" aria-expanded="false" aria-controls="menuMob"><span></span><span></span><span></span></button>
  </div>
  <nav class="mob-nav" id="menuMob" hidden>
    <a href="/#categorie">Categorie</a><a href="/#quartieri">Quartieri di Napoli</a><a href="/provincia/">Comuni della provincia</a><a href="/mappa/">Mappa</a><a href="/pubblicita/">Pubblicità e piani</a><a href="/area/">Area attività</a><a href="/registra/" class="btn">Aggiungi la tua attività</a>
  </nav>
</header>
<main id="main">
<?php
}
function social_napoliup() {
  $o = '';
  foreach (['ig' => 'Instagram', 'fb' => 'Facebook', 'tt' => 'TikTok'] as $k => $n) if ($u = cfg('social_' . $k)) $o .= '<a href="' . h($u) . '" target="_blank" rel="noopener" aria-label="NapoliUp su ' . $n . '">' . icona($k, 20) . '</a>';
  return $o;
}
function pie(array $opt = []) {
  $tot = count(cargar());
  ?>
</main>
<?= banner_slot('footer') ?>
<section class="pre-foot">
  <div class="pre-in">
    <div><h2>Hai un'attività a Napoli?</h2><p>Rivendica la tua scheda gratis, aggiungi foto, orari e social. Con <b>In Vetrina</b> sei in cima al tuo quartiere.</p></div>
    <div class="pre-cta"><a class="btn btn-lg" href="/registra/">Aggiungi o rivendica la scheda</a><a class="btn-ghost" href="/pubblicita/">Scopri i piani</a></div>
  </div>
</section>
<footer class="foot">
  <div class="foot-in">
    <div class="foot-brand">
      <a href="/" class="brand"><?= logo_svg(36) ?><span class="brand-w">napoli<b>up</b></span></a>
      <p>La guida a tutte le attività di Napoli e provincia: <?= num($tot) ?> indirizzi tra ristoranti, pizzerie, negozi, servizi e luoghi da scoprire, quartiere per quartiere e comune per comune.</p>
      <div class="foot-soc"><?= social_napoliup() ?></div>
    </div>
    <div class="foot-cols">
      <div><h3>Categorie</h3><?php foreach (array_slice(CATEGORIE, 0, 7, true) as $k => $c) echo '<a href="' . url_cat($k) . '">' . h($c[0]) . '</a>'; ?></div>
      <div><h3>&nbsp;</h3><?php foreach (array_slice(CATEGORIE, 7, null, true) as $k => $c) echo '<a href="' . url_cat($k) . '">' . h($c[0]) . '</a>'; ?></div>
      <div><h3>Quartieri</h3><?php foreach (['chiaia', 'vomero', 'san-lorenzo', 'posillipo', 'montecalvario', 'fuorigrotta', 'stella'] as $q) echo '<a href="' . url_q($q) . '">' . h(quartiere_nome($q)) . '</a>'; ?><a href="/#quartieri">Tutti i 31 quartieri →</a></div>
      <div><h3>Provincia</h3><?php foreach (COMUNI_PRIMI as $q) echo '<a href="' . url_q($q) . '">' . h(quartiere_nome($q)) . '</a>'; ?><a href="/provincia/">Tutti i 91 comuni →</a></div>
      <div><h3>NapoliUp</h3><a href="/registra/">Aggiungi la tua attività</a><a href="/area/">Area attività</a><a href="/pubblicita/">Pubblicità e banner</a><a href="/mappa/">Mappa</a><a href="/privacy/">Privacy</a><a href="/cookie/">Cookie</a><a href="#" data-cookie-open>Preferenze cookie</a></div>
    </div>
  </div>
  <div class="foot-legal">
    <p>© <?= date('Y') ?> NapoliUp · napoliup.it · Dati delle schede non verificate © contributori <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> (ODbL). Orari e informazioni possono cambiare: verifica sempre con l'attività.</p>
    <p class="cred">Realizzato da <a href="https://www.pikawebadv.com" target="_blank" rel="noopener"><b>PikaWeb ADV</b></a></p>
  </div>
</footer>
<div class="cookie" id="cookie" hidden role="dialog" aria-labelledby="ckT">
  <div class="cookie-in"><p id="ckT"><b>Rispettiamo la tua privacy.</b> Usiamo cookie tecnici e, solo se accetti, cookie statistici per capire come migliorare il sito. <a href="/cookie/">Maggiori informazioni</a></p>
  <div class="cookie-b"><button type="button" class="btn-ghost" data-ck="0">Rifiuta</button><button type="button" class="btn" data-ck="1">Accetta</button></div></div>
</div>
<?php if (!empty($opt['mappa'])): ?><script src="/assets/vendor/leaflet/leaflet.js" defer></script><script src="/assets/vendor/markercluster/leaflet.markercluster.js" defer></script>
<?php endif; ?>
<script src="/assets/vendor/gsap/gsap.min.js" defer></script>
<script src="/assets/vendor/gsap/ScrollTrigger.min.js" defer></script>
<script src="/assets/vendor/swiper/swiper-bundle.min.js" defer></script>
<script src="/assets/js/app.js?v=<?= VER ?>" defer></script>
</body>
</html>
<?php
}

// ---------------------------------------------------------------- Filtri ed elenchi
function filtra(array $d, array $f) {
  $s = isset($f['s']) ? mb_strtolower(trim($f['s'])) : '';
  $parole = $s !== '' ? preg_split('/\s+/', $s) : [];
  return array_values(array_filter($d, function ($x) use ($f, $parole) {
    if (!empty($f['cat']) && $x['cat'] !== $f['cat']) return false;
    if (!empty($f['q']) && ($x['q'] ?? '') !== $f['q']) return false;
    if (!empty($f['z']) && zona_di($x['q'] ?? '') !== $f['z']) return false;
    if (!empty($f['sub']) && slugify($x['sub'] ?? '') !== $f['sub']) return false;
    if (!empty($f['v']) && empty($x['v'])) return false;
    if ($parole) {
      $t = mb_strtolower($x['n'] . ' ' . ($x['sub'] ?? '') . ' ' . ($x['d'] ?? '') . ' ' . quartiere_nome($x['q'] ?? '') . ' ' . (CATEGORIE[$x['cat']][0] ?? '') . ' ' . ($x['tag'] ?? ''));
      foreach ($parole as $p) if (mb_strpos($t, $p) === false) return false;
    }
    return true;
  }));
}
function conteggi(array $d, string $campo) { return array_count_values(array_filter(array_map(fn($x) => $x[$campo] ?? '', $d))); }
function paginazione(int $tot, int $pag, string $base) {
  $n = (int)ceil($tot / PER_PAGINA);
  if ($n <= 1) return '';
  $sep = strpos($base, '?') === false ? '?' : '&';
  $u = fn($p) => h($p === 1 ? $base : $base . $sep . 'p=' . $p);
  $o = '<nav class="pag" aria-label="Pagine">';
  if ($pag > 1) $o .= '<a href="' . $u($pag - 1) . '" rel="prev">← Precedente</a>';
  $vis = array_unique(array_filter([1, $pag - 2, $pag - 1, $pag, $pag + 1, $pag + 2, $n], fn($p) => $p >= 1 && $p <= $n));
  sort($vis); $prev = 0;
  foreach ($vis as $p) { if ($p - $prev > 1) $o .= '<span>…</span>'; $o .= $p === $pag ? '<b aria-current="page">' . $p . '</b>' : '<a href="' . $u($p) . '">' . $p . '</a>'; $prev = $p; }
  if ($pag < $n) $o .= '<a href="' . $u($pag + 1) . '" rel="next">Successiva →</a>';
  return $o . '</nav>';
}
function punti(array $lista) {
  $p = [];
  foreach ($lista as $x) if (!empty($x['lat'])) $p[] = [round((float)$x['lat'], 5), round((float)$x['lon'], 5), $x['n'], $x['id'], $x['cat'], !empty($x['dest']) ? 1 : 0];
  return $p;
}
