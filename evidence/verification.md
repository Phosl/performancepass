# Verifica locale — 4 dicembre 2026

Implementazione in questa copia del frontend, collegata al WordPress MAMP in `/Users/filippodegennaro/siti/performancepassadmin/`. Nessun caricamento su Aruba o Vercel.

- Plugin Performance Pass attivato; quattro CPT e cinque gruppi ACF presenti nel pannello.
- 12 schede video, 12 lezioni e 3 corsi importati; partner e vantaggi non popolati con offerte inventate.
- 23 controlli reali di integrazione superati con Next e WordPress. Fixture automatiche eliminate al termine.
- 11 test esistenti superati; lint e typecheck superati.
- PHP del plugin e degli strumenti validato con PHP 7.4.33, coerente con Apache MAMP.
- Build Next.js completata; sitemap dinamica, senza dipendenza da WordPress durante la compilazione.
- Versione compilata: HTTP 200 per home, iscrizione, accesso, corsi, vantaggi, dettaglio video e sitemap; HTTP 404 per video inesistente.
- Chiave di collegamento assente dal bundle browser; `.env.local` ignorato da Git.
- Browser Brave: iscrizione di collaudo, email nella casella locale, apertura link e ingresso automatico riusciti. Card PP-000004 per l’utente di prova `collaudo-browser@example.test`, ancora disponibile per il collaudo manuale.
- Interfaccia verificata a 360, 768 e 1440 px; a 360 px il modulo resta nel contenitore (bordo destro 333 px su area disponibile 345 px).
- Anteprima compilata aperta nel browser integrato. Una vecchia scheda rimasta sulla pagina di errore durante il riavvio è risultata non controllabile; una nuova scheda funzionante è stata aperta.
- Audit scale-first: nessun errore; un avviso sulla ripetizione del messaggio generico di servizio, mantenuto per evitare un’astrazione dedicata a due occorrenze.

Il modello locale `qwen4-35b-a3b`, già presente in LM Studio, ha prodotto gli schemi ACF: 4.875 token locali complessivi, risposta completa. I nomi e i valori dei campi sono stati convalidati e corretti prima dell’importazione. Due tentativi locali di revisione (6.583 e 4.781 token) hanno esaurito il limite di output senza un responso utilizzabile: non sono conteggiati come controlli superati. Il modello è stato scaricato dalla RAM e il server LM Studio avviato per il task è stato fermato.

Nessun servizio a consumo, acquisto o deployment aggiuntivo avviato. Il costo del modello ospitante non è osservabile; non viene dichiarata una spesa totale pari a zero.

Restano fuori dal collaudo locale: consegna email a indirizzi reali, hosting del video premium con playback protetto, aggiornamento dello stack di produzione, contenuti e condizioni commerciali definitivi, pubblicazione su Aruba/Vercel. Consultare `wordpress/README.md` per configurazione e passaggi operativi.
