<?php
// Registrazione di un'attività (o rivendicazione di una scheda esistente): crea l'account del titolare
require_once __DIR__ . '/lib.php';
sesion();
$d = cargar();
$riv = preg_replace('/[^a-z0-9-]/', '', $_REQUEST['rivendica'] ?? '');
$R = null;
if ($riv && ($i = trova($d, $riv)) !== null && empty($d[$i]['own'])) $R = $d[$i];
$piano = in_array($_GET['piano'] ?? '', ['gratis', 'vetrina', 'banner'], true) ? $_GET['piano'] : 'gratis';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!empty($_POST['sito2'])) { header('Location: /registra/?ok=1'); exit; } // anti-spam
  $c = fn($k, $m = 200) => limpiar($_POST[$k] ?? '', $m);
  $email = strtolower($c('email', 120)); $pw = (string)($_POST['pw'] ?? '');
  $s = ['n' => $c('nome', 120), 'cat' => $c('cat', 30), 'q' => $c('q', 40), 'd' => $c('indirizzo', 160), 'tel' => $c('telefono', 40), 'wa' => $c('whatsapp', 40),
    'web' => $c('web'), 'fb' => $c('facebook'), 'ig' => $c('instagram'), 'tt' => $c('tiktok'), 'contatto' => $c('contatto', 80), 'interesse' => $c('interesse', 10), 'note' => $c('note', 1000)];
  if (!csrf_ok()) $err = 'La sessione è scaduta: ricarica la pagina e riprova.';
  elseif (!$s['n'] || !isset(CATEGORIE[$s['cat']]) || !isset(QUARTIERI[$s['q']]) || !$s['d'] || !$s['contatto'] || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($_POST['privacy'])) $err = 'Compila tutti i campi obbligatori e accetta l\'informativa privacy.';
  elseif (strlen($pw) < 8 || $pw !== ($_POST['pw2'] ?? '')) $err = 'La password deve avere almeno 8 caratteri e le due password devono coincidere.';
  else {
    [$bloq, $marcar] = freno('registro', 5, 3600);
    $t = cargar_tit();
    foreach ($t as $x) if ($x['email'] === $email) { header('Location: /area/?esiste=1&email=' . rawurlencode($email)); exit; }
    if ($bloq) $err = 'Troppe registrazioni da questa connessione. Riprova tra un\'ora.';
    else {
      $marcar();
      if ($s['web'] && !preg_match('~^https?://~i', $s['web'])) $s['web'] = 'https://' . $s['web'];
      $id = bin2hex(random_bytes(8));
      $nuovo = [
        'id' => $id, 'email' => $email, 'hash' => password_hash($pw, PASSWORD_DEFAULT), 'contatto' => $s['contatto'], 'tel' => $s['tel'],
        'creato' => date('c'), 'ultimo' => date('c'), 'stato' => 'attesa', 'piano' => 'gratis',
        'interesse' => in_array($s['interesse'], ['gratis', 'vetrina', 'banner'], true) ? $s['interesse'] : 'gratis',
        'scheda' => null, 'rivendica' => $R['id'] ?? null, 'note' => $s['note'], 'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        'bozza' => ['n' => $s['n'], 'cat' => $s['cat'], 'q' => $s['q'], 'd' => $s['d'], 'tel' => $s['tel'], 'wa' => $s['wa'], 'web' => $s['web'],
          'fb' => social_limpio('fb', $s['fb']), 'ig' => social_limpio('ig', $s['ig']), 'tt' => social_limpio('tt', $s['tt'])],
      ];
      modifica_tit(function (&$t) use ($id, $nuovo) { $t[$id] = $nuovo; });
      $to = cfg('email_notifiche', '');
      if ($to) enviar_mail($to, 'Nuova attività su NapoliUp: ' . $s['n'],
        "Nuova registrazione su NapoliUp\n\nAttività: {$s['n']} (" . CATEGORIE[$s['cat']][0] . ', ' . QUARTIERI[$s['q']][0] . ")\nIndirizzo: {$s['d']}\nReferente: {$s['contatto']}\nEmail: $email\nTelefono: {$s['tel']}\nInteresse: {$s['interesse']}\n"
        . ($R ? "Rivendica la scheda: {$R['n']} ({$R['id']})\n" : '') . ($s['note'] ? "Note: {$s['note']}\n" : '') . "\nApprova da " . SITE . '/admin.php', $email);
      session_regenerate_id(true); $_SESSION['tit'] = $id;
      header('Location: /area/?nuovo=1'); exit;
    }
  }
}
$v = fn($k, $def = '') => h($_POST[$k] ?? $def);
cabecera(($R ? 'Rivendica ' . $R['n'] : 'Aggiungi la tua attività') . ' | NapoliUp', 'Inserisci gratis la tua attività su NapoliUp, la guida a tutte le attività di Napoli. Gestisci foto, orari, social e contatti dalla tua area riservata.', '/registra/', '', ['noindex' => (bool)$R, 'body' => 'page-form']);
?>
<section class="form-page">
  <div class="form-side">
    <p class="eyebrow"><?= $R ? 'Rivendica la scheda' : 'Per le attività' ?></p>
    <h1><?= $R ? 'Gestisci ' . h($R['n']) : 'Porta la tua attività su NapoliUp' ?></h1>
    <p class="lead">In due minuti crei il tuo accesso all'<b>Area attività</b>. Verifichiamo i dati e pubblichiamo la scheda, di solito entro 48 ore.</p>
    <ul class="ticks">
      <li><?= icona('check') ?> Scheda gratuita con mappa, contatti e social</li>
      <li><?= icona('check') ?> Aggiorni da solo foto, orari e descrizione</li>
      <li><?= icona('check') ?> Con <b>In Vetrina</b>: in cima al quartiere, menu, eventi e statistiche</li>
    </ul>
    <p class="muted">Hai già un account? <a href="/area/">Entra nell'Area attività</a></p>
  </div>
  <form class="form card-f" method="post" action="/registra/" novalidate>
    <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
    <?php if ($R): ?><input type="hidden" name="rivendica" value="<?= h($R['id']) ?>"><?php endif; ?>
    <div class="hp" aria-hidden="true"><label>Sito<input name="sito2" tabindex="-1" autocomplete="off"></label></div>
    <?php if ($err) echo '<div class="msg err">' . h($err) . '</div>'; ?>
    <fieldset><legend>L'attività</legend>
      <label>Nome dell'attività *<input name="nome" required maxlength="120" value="<?= $v('nome', $R['n'] ?? '') ?>"></label>
      <div class="row">
        <label>Categoria *<select name="cat" required><option value="">Scegli…</option><?php $sc = $_POST['cat'] ?? ($R['cat'] ?? ''); foreach (CATEGORIE as $k => $c) echo '<option value="' . $k . '"' . ($k === $sc ? ' selected' : '') . '>' . h($c[0]) . '</option>'; ?></select></label>
        <label>Quartiere *<select name="q" required><option value="">Scegli…</option><?php $sq = $_POST['q'] ?? ($R['q'] ?? ''); $qq = QUARTIERI; uasort($qq, fn($a, $b) => strcmp($a[0], $b[0])); foreach ($qq as $k => $x) echo '<option value="' . $k . '"' . ($k === $sq ? ' selected' : '') . '>' . h($x[0]) . '</option>'; ?></select></label>
      </div>
      <label>Indirizzo *<input name="indirizzo" required maxlength="160" placeholder="Via Toledo, 120" value="<?= $v('indirizzo', $R['d'] ?? '') ?>"></label>
      <div class="row">
        <label>Telefono<input name="telefono" maxlength="40" inputmode="tel" value="<?= $v('telefono', $R['tel'] ?? '') ?>"></label>
        <label>WhatsApp per i clienti<input name="whatsapp" maxlength="40" inputmode="tel" placeholder="+39 3…" value="<?= $v('whatsapp') ?>"></label>
      </div>
      <label>Sito web<input name="web" maxlength="200" placeholder="https://" value="<?= $v('web', $R['web'] ?? '') ?>"></label>
      <div class="row row3">
        <label>Instagram<input name="instagram" maxlength="200" placeholder="@tuaattivita" value="<?= $v('instagram') ?>"></label>
        <label>Facebook<input name="facebook" maxlength="200" placeholder="facebook.com/…" value="<?= $v('facebook') ?>"></label>
        <label>TikTok<input name="tiktok" maxlength="200" placeholder="@tuaattivita" value="<?= $v('tiktok') ?>"></label>
      </div>
    </fieldset>
    <fieldset><legend>Il tuo accesso</legend>
      <div class="row">
        <label>Nome e cognome *<input name="contatto" required maxlength="80" autocomplete="name" value="<?= $v('contatto') ?>"></label>
        <label>Email *<input name="email" type="email" required maxlength="120" autocomplete="email" value="<?= $v('email') ?>"></label>
      </div>
      <div class="row">
        <label>Password (min. 8 caratteri) *<input name="pw" type="password" required minlength="8" autocomplete="new-password"></label>
        <label>Ripeti la password *<input name="pw2" type="password" required minlength="8" autocomplete="new-password"></label>
      </div>
      <div class="radio-cards">
        <?php $si = $_POST['interesse'] ?? $piano; foreach (['gratis' => ['Scheda base', 'Gratis'], 'vetrina' => ['In Vetrina', piani()['vetrina']['prezzo']], 'banner' => ['Banner pubblicitario', 'Su misura']] as $k => [$a, $b]): ?>
        <label class="rc"><input type="radio" name="interesse" value="<?= $k ?>"<?= $k === $si ? ' checked' : '' ?>><span><b><?= h($a) ?></b><small><?= h($b) ?></small></span></label>
        <?php endforeach; ?>
      </div>
      <label>Note (facoltative)<textarea name="note" rows="3" maxlength="1000" placeholder="Qualcosa che dobbiamo sapere?"><?= $v('note') ?></textarea></label>
      <label class="check"><input type="checkbox" name="privacy" value="1" required<?= !empty($_POST['privacy']) ? ' checked' : '' ?>> <span>Ho letto l'<a href="/privacy/" target="_blank">informativa privacy</a> e acconsento al trattamento dei dati per la gestione della scheda. *</span></label>
    </fieldset>
    <button class="btn btn-lg btn-block">Crea il mio accesso</button>
  </form>
</section>
<?php pie();
