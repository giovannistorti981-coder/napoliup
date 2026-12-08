# NapoliUp

Guida a tutte le attività di Napoli e provincia (napoliup.it), costruita sulla stessa architettura di Sabores de mi Tierra: PHP senza framework, dati in JSON nella cartella `privado/` (protetta), nessun database da configurare.

- `index.php` home · `elenco.php` categorie, quartieri, comuni (`/comune/<nome>/`), zone (`/zona/<zona>/`) e ricerca · `provincia.php` elenco di zone e comuni · `attivita.php` scheda · `mappa.php` mappa con «vai a» e «vicino a me»
- `territorio.php` le 10 zone e i 91 comuni della provincia (Napoli città resta divisa in quartieri, in `lib.php`). Il campo `q` di una scheda contiene il quartiere oppure il comune.
- `registra.php` registrazione / rivendicazione · `area.php` area riservata dei titolari (piani Base e In Vetrina)
- `admin.php` pannello: titolari e abbonamenti, banner ospitati, attività, importazione da OpenStreetMap e scelta dei comuni da importare, impostazioni
- `promoter/` App Promoter per tablet (PWA, `/promoter/`): kit vendita e moduli, vetrine demo (anche con banner «Sponsorizzato» di esempio), chat di supporto e richieste materiali. Account e risposte dal pannello, scheda «Promoter». I PDF del kit sono in `promoter/kit/` (accesso solo dopo login).
- `lib.php` funzioni comuni, categorie, quartieri, piani · `osm.php` importatore OpenStreetMap (quartieri di Napoli e comuni attivi; `privado/importa.php` lo lancia dal cron)
- Primo accesso al pannello: `/admin.php` con il codice di attivazione fornito a parte.

I file in `privado/` e `uploads/` sono creati dal sito e non vanno nel repository.
