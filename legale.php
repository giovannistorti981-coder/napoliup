<?php
require_once __DIR__ . '/lib.php';
$p = ($_GET['p'] ?? '') === 'cookie' ? 'cookie' : 'privacy';
$mail = cfg('email_contatto', 'info@napoliup.it');
$tit = 'PikaWeb ADV – Flat 3, 24 Queensborough Terrace, London W2 3SS (Regno Unito), VAT GB 482 9153 76 – editore di NapoliUp (napoliup.it)';
cabecera(($p === 'cookie' ? 'Cookie policy' : 'Informativa privacy') . ' | NapoliUp', 'Come NapoliUp tratta i dati personali e usa i cookie.', '/' . $p . '/', '', ['body' => 'page-legal']);
?>
<section class="wrap legal">
<?= briciole([$p === 'cookie' ? 'Cookie' : 'Privacy' => null]) ?>
<?php if ($p === 'privacy'): ?>
<h1>Informativa privacy</h1>
<p><b>Titolare del trattamento:</b> <?= h($tit) ?>. Contatti: <a href="mailto:<?= h($mail) ?>"><?= h($mail) ?></a>.</p>
<h2>Quali dati raccogliamo</h2>
<p>Solo quelli che ci invii con il modulo di registrazione (dati dell'attività, nome e cognome, email, telefono) e l'indirizzo IP a fini antispam. Se crei un account nell'<b>Area attività</b> conserviamo anche la password cifrata (mai in chiaro), la data dell'ultimo accesso e i contenuti che pubblichi (foto, orari, menu, eventi). Per le schede raccogliamo statistiche anonime e aggregate (numero di visite e di clic sui pulsanti di contatto), senza identificare i visitatori.</p>
<h2>Perché li trattiamo</h2>
<p>Per pubblicare e gestire la scheda della tua attività, per contattarti in merito alla scheda o ai servizi pubblicitari che ci richiedi e per la sicurezza del sito. Base giuridica: esecuzione della tua richiesta e consenso (art. 6.1 lett. a e b GDPR), legittimo interesse per la sicurezza (art. 6.1 lett. f).</p>
<h2>Per quanto tempo</h2>
<p>Finché la scheda è pubblicata o fino a una tua richiesta di cancellazione. Puoi eliminare il tuo account in qualsiasi momento dall'Area attività. I dati non vengono venduti né ceduti a terzi; sono ospitati su server di Hostinger nell'Unione Europea.</p>
<h2>I tuoi diritti</h2>
<p>Accesso, rettifica, cancellazione, limitazione, opposizione e portabilità, scrivendo a <a href="mailto:<?= h($mail) ?>"><?= h($mail) ?></a>. Puoi presentare reclamo al Garante per la protezione dei dati personali (garanteprivacy.it).</p>
<h2>Schede delle attività</h2>
<p>Le schede «da verificare» provengono da fonti pubbliche, in particolare da OpenStreetMap (© contributori OpenStreetMap, licenza ODbL). Se sei il titolare e vuoi correggere o rimuovere una scheda, rivendicala oppure scrivici: provvediamo subito.</p>
<?php else: ?>
<h1>Cookie policy</h1>
<h2>Cookie tecnici</h2>
<p>Usiamo un cookie di sessione per l'Area attività e il pannello di gestione e un cookie che ricorda la tua scelta sui cookie per 6 mesi. Sono necessari al funzionamento del sito e non richiedono consenso.</p>
<h2>Cookie statistici (solo con il tuo consenso)</h2>
<p>Solo se accetti nel banner, usiamo Google Analytics 4 (Google Ireland Ltd.) con indirizzo IP anonimizzato per contare le visite. Se rifiuti, lo script non viene nemmeno caricato. Puoi cambiare idea in qualsiasi momento: <a href="#" data-cookie-open>apri le preferenze cookie</a>.</p>
<h2>Servizi di terze parti</h2>
<p>Font e librerie sono ospitati sul nostro server: aprendo il sito non contattiamo terze parti, tranne le mappe, le cui immagini sono caricate da OpenStreetMap. I banner pubblicitari sono immagini ospitate da noi e non installano cookie; i link a Google Maps, WhatsApp e ai social delle attività aprono servizi esterni con le loro informative.</p>
<p>Non usiamo cookie di profilazione pubblicitaria.</p>
<?php endif; ?>
<p class="muted">Ultimo aggiornamento: <?= date('d/m/Y', filemtime(__FILE__)) ?></p>
</section>
<?php pie();
