<?php
require_once __DIR__ . '/lib.php';
if (!headers_sent()) http_response_code(404);
cabecera('Pagina non trovata | NapoliUp', 'La pagina che cerchi non esiste o è stata spostata.', '/', '', ['noindex' => true]);
?>
<section class="empty empty-404"><p class="big">🧭</p><h1>Ci siamo persi nei vicoli</h1><p>La pagina che cerchi non esiste più o è stata spostata. Prova a cercare l'attività o riparti dalla home.</p>
<form class="top-search big-s" action="/cerca/" method="get"><?= icona('search', 18) ?><input name="s" type="search" placeholder="Cerca un'attività…" aria-label="Cerca"></form>
<p><a class="btn" href="/">Torna alla home</a></p></section>
<?php pie();
