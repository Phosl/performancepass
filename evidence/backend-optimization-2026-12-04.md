# Backend WordPress: ottimizzazione del 4 dicembre 2026

Pubblicato su https://www.surfexplore.it/perfomancepassadmin/wp-admin/admin.php?page=performance-pass.

## Modifiche

- Performance Pass 0.2.0: panoramica con conteggi e collegamenti ai quattro cataloghi, ai membri e alle richieste Azzurro.
- CPT riuniti sotto il menu Performance Pass; navigazione mantenuta anche nella vista membri.
- Elenco video con tipo, accesso e durata, filtri combinabili per video/lezione e pubblico/membri.
- Elenco corsi con numero di lezioni; selettore ACF con tipo e accesso accanto al titolo.
- Partner e vantaggi con sito, partner associato, disponibilità e scadenza. Bozze e partner non pubblicati non indicati come disponibili.
- Membri come utenti WordPress: numero Pass, stato, scadenza e richiesta Azzurro. Filtri composti senza modifica dei privilegi.
- Campi ACF disposti in colonne, istruzioni editoriali contestuali e indicazioni sui dati riservati. Modifiche solo al rendering: valori, chiavi e gruppi salvati non migrati.
- ACF Pro aggiornato da 6.7.0.2 a 6.8.12 dopo la verifica della licenza attivata dall’utente; Classic Editor da 1.6.7 a 1.7.0. Nessuna nuova licenza acquistata.

## Prove

- 21 controlli admin locali superati, con fixture rimosse: filtri, permessi, scadenze ACF/ISO, confine del giorno di scadenza, disponibilità dei vantaggi e rendering tramite `acf_prepare_field` reale.
- 23 controlli di integrazione locali superati: iscrizione, verifica monouso, sessione, isolamento, sospensioni, scadenze, revoca e limiti di richiesta.
- Verifica browser online: panoramica con 24 video/lezioni e 3 corsi, filtro lezioni pubbliche con 6 risultati, membri con filtri e colonne, editor corso con istruzioni e colonne effettive.
- Catalogo REST online identico al backup precedente, incluse relazioni dei corsi. Chiamata diretta senza chiave respinta con 403.
- Frontend `/`, `/corsi`, `/video`, `/vantaggi`, `/accedi`, `/iscriviti`: HTTP 200.
- Screenshot: `wordpress-admin-overview.png`, `wordpress-video-filters.png`, `wordpress-course-editor.png`.

## Distribuzione e ripristino

Backup completo di schema/dati conservato privatamente fuori dal repository, con permessi 600. Contiene dati sensibili e non deve essere pubblicato. Il sorgente precedente è nel commit `c4f8a76228cb1081dd3bddd5092b77d95aa305da`.

Trasferiti esclusivamente `admin.php`, `admin.css`, `content.php`, `membership.php`, `performance-pass.php`. Configurazione, database e JSON ACF esistenti preservati. Il codice amministrativo è caricato soltanto nelle richieste admin; il frontend non richiede una nuova build.

Ogni file è caricato su un nome temporaneo, riletto e confrontato prima della rinomina. Due tentativi curl hanno restituito file temporanei vuoti: intercettati prima della sostituzione. Trasferimento finale completato con FTPS Python, certificato verificato, sessione TLS riutilizzata e rilettura nella stessa connessione. Rimossi i due temporanei vuoti. Le versioni online finali coincidono con quelle locali.

Non effettuata una nuova build Vercel per queste modifiche PHP. Sorgente e prove conservati nel repository locale; nessun nuovo push al branch di produzione in questa fase.

## Limite della verifica

Il test locale usa la casella di prova e non dimostra l’arrivo di email esterne. Rimane da configurare/collaudare il mittente SMTP scelto dall’utente; la richiesta è già stata presentata. Nessun pagamento o SMTP inventato, nessun nuovo membro reale creato per il collaudo. Non dichiarare completato il percorso email pubblico finché non è stata ricevuta e usata una mail reale.
