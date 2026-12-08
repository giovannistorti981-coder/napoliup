<?php
require_once __DIR__ . '/lib.php';
$P = piani();
$d = cargar();
$wa = numero_wa(cfg('whatsapp_vendite', ''));
$mail = cfg('email_contatto', 'info@napoliup.it');
$contatto = fn($testo) => $wa ? 'https://wa.me/' . $wa . '?text=' . rawurlencode($testo) : 'mailto:' . $mail . '?subject=' . rawurlencode($testo);
cabecera('Pubblicità e piani per le attività di Napoli | NapoliUp', 'Fai crescere la tua attività a Napoli: scheda gratuita, piano In Vetrina con foto, menu, eventi e statistiche, banner pubblicitari mirati per quartiere e categoria.', '/pubblicita/', '', ['body' => 'page-pub']);
?>
<section class="page-h ph-dark">
  <div class="page-h-in">
    <?= briciole(['Pubblicità' => null]) ?>
    <p class="eyebrow">Per le attività e le aziende</p>
    <h1>Fatti trovare da chi cerca a Napoli</h1>
    <p class="lead">NapoliUp raccoglie <?= num(count($d)) ?> attività in 31 quartieri. Chi arriva qui sta già cercando qualcosa: un posto dove mangiare stasera, un parrucchiere vicino casa, un B&amp;B per il weekend. Mettiti davanti a loro.</p>
  </div>
</section>

<div class="wrap">
  <section class="sec" id="piani">
    <div class="sec-h"><h2>Scegli come esserci</h2></div>
    <div class="plans">
      <div class="plan"><h3><?= h($P['gratis']['nome']) ?></h3><div class="price">Gratis</div><p class="muted">Per esserci, da subito.</p>
        <ul><li>Scheda con indirizzo, mappa e telefono</li><li>1 foto di copertina</li><li>Link a Instagram, Facebook, TikTok e sito</li><li>Orari e descrizione</li><li>Area riservata per aggiornare tutto da solo</li></ul>
        <a class="btn-ghost" href="/registra/">Registrati gratis</a></div>
      <div class="plan plan-hl"><span class="plan-badge">Il più scelto</span><h3><?= h($P['vetrina']['nome']) ?></h3><div class="price"><?= h($P['vetrina']['prezzo']) ?></div><p class="muted">Per farsi scegliere.</p>
        <ul><li><b>In cima</b> al tuo quartiere e alla tua categoria</li><li>Badge «In vetrina» e rotazione in home page</li><li>Fino a <b>12 foto</b> con galleria</li><li><b>Menu o listino</b> con prezzi</li><li><b>Eventi e offerte</b> con data e orario</li><li>Pulsante <b>WhatsApp</b> diretto</li><li><b>Statistiche</b>: visite, chiamate, WhatsApp, indicazioni</li></ul>
        <a class="btn" href="/registra/?piano=vetrina">Attiva In Vetrina</a></div>
      <div class="plan" id="banner"><h3>Banner pubblicitari</h3><div class="price">Su misura</div><p class="muted">Per brand, eventi e aziende.</p>
        <ul><li><b>In evidenza</b> in cima alla pagina del tuo comune, quartiere o categoria</li><li>Home page, elenchi, schede o tutto il sito</li><li>Mirati per <b>quartiere</b> o <b>categoria</b></li><li>Periodo a scelta, anche una sola settimana</li><li>Versione desktop e mobile</li><li>Report di visualizzazioni e clic</li></ul>
        <a class="btn-ghost" href="<?= h($contatto('Vorrei informazioni sui banner pubblicitari su NapoliUp')) ?>" target="_blank" rel="noopener">Richiedi una proposta</a></div>
    </div>
  </section>

  <section class="sec">
    <div class="sec-h"><h2>Formati banner</h2><p>Ci pensiamo noi a impaginarli: inviaci il logo e il messaggio, oppure il banner già pronto.</p></div>
    <div class="fmt-grid"><?php foreach (POS_BANNER as $k => [$a, $b]) echo '<div class="fmt fmt-' . $k . '"><i></i><h3>' . h($a) . '</h3><p class="muted">' . h($b) . '</p></div>'; ?></div>
  </section>

  <section class="sec">
    <div class="steps">
      <div><b>1</b><h3>Registrati o rivendica</h3><p>Crea l'accesso all'Area attività, o rivendica la scheda già presente con il pulsante sulla pagina della tua attività.</p></div>
      <div><b>2</b><h3>Completa la scheda</h3><p>Foto, orari, descrizione e social: più è completa, più clienti ti contattano.</p></div>
      <div><b>3</b><h3>Passa in Vetrina</h3><p>Ti attiviamo il piano e sei in cima al tuo quartiere da subito. Nessun vincolo di rinnovo automatico.</p></div>
    </div>
  </section>

  <section class="sec contact-band">
    <h2>Parliamone</h2><p>Ti rispondiamo in giornata con la proposta più adatta alla tua attività.</p>
    <p class="row2 center"><?php if ($wa): ?><a class="btn btn-wa btn-lg" href="<?= h($contatto('Ciao, vorrei informazioni su NapoliUp per la mia attività')) ?>" target="_blank" rel="noopener"><?= icona('wa') ?> Scrivici su WhatsApp</a><?php endif; ?>
    <a class="btn-ghost btn-lg" href="mailto:<?= h($mail) ?>?subject=<?= rawurlencode('Informazioni NapoliUp') ?>"><?= icona('mail') ?> <?= h($mail) ?></a></p>
  </section>
</div>
<?php pie();
