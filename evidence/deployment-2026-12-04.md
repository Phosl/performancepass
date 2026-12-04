# Pubblicazione Aruba e Vercel — 4 dicembre 2026

## Risultato osservato

- Backend: https://www.surfexplore.it/perfomancepassadmin/wp-admin/
- Frontend: https://performancepass.vercel.app/
- Database Aruba: `Sql1077890_1`, verificato vuoto prima dell’installazione.
- WordPress aggiornato alla 7.1.5, PHP remoto 8.3.37.
- ACF Pro 6.7.0.2 fornito dall’utente mantenuto e attivato. La licenza non è ancora attivata in questa nuova installazione: il pannello richiede l’attivazione per aggiornamenti/supporto/funzioni Pro.
- Plugin Performance Pass attivo; quattro CPT, cinque gruppi ACF modificabili; utenti membri nativi WordPress.
- 12 video illustrativi, 12 lezioni e 3 corsi. Nessun partner o vantaggio inventato. Nessun utente, token, sessione o messaggio di prova locale migrato.
- Accesso amministratore al pannello verificato nel browser; screenshot `wordpress-aruba-acf.png`.
- Configurazione produzione HTTPS, chiave privata dedicata e distinta dalla locale, mailbox locale disabilitata.
- Script di installazione, seed e archivi temporanei rimossi; cartella remota controllata dopo la pubblicazione.
- La radice pubblica WordPress rimanda al frontend; pannello e API restano raggiungibili.

## Distribuzione Vercel

- Team: `team_5s7tez94oeXRZRS9R5N7vsPq`.
- Progetto esistente: `prj_3FDJ4njsJgpFOTSGBoe2bdd5cJGs` / `performancepass`.
- Deploy CLI: `dpl_7NmtVk8BpcvktmqTvdYrqWaNtcuz`.
- URL: https://performancepass-1jmidz7lz-filippo-de-gennaros-projects.vercel.app
- Stato READY verificato, poi promozione senza rebuild; alias `performancepass.vercel.app` completato.
- Quattro variabili di produzione configurate; bridge key sensitive e non presente nel client.
- Frontend distribuito dal working tree della copia isolata; i metadati del primo deploy riportano il commit base c0e2f9f, non un commit contenente l’integrazione. Non confondere commit base e sorgente effettivamente caricato.

## Verifiche

- 12 test unitari, lint e typecheck superati; build locale e remota completate.
- Le 23 prove di integrazione locale sono documentate separatamente in `verification.md`; non sono state eseguite distruttivamente sul database pubblico.
- Backend reale: catalogo senza bridge key 403; catalogo con chiave 200 e conteggi corretti; contenuto riservato anonimo 403; anteprima anonima 200.
- Dominio pubblico: home, iscrizione, accesso, corsi, vantaggi, partner, sitemap e immagine card HTTP 200; `/api/pass/me` anonimo 401; pagina inesistente 404.
- Browser pubblico: il modulo invia la richiesta e mostra “Controlla l’email”, senza messaggio di mailbox locale.
- Email di collaudo inviata a una variante +performancepass della casella indicata dall’utente, separata dall’email amministratore. Il trasporto WordPress ha accettato il messaggio, ma nella casella non è stato osservato l’arrivo: la consegna e l’intero accesso online NON sono ancora provati. Richiesta casella SMTP mittente all’utente.

## Limiti aperti

Configurazione/consegna SMTP; attivazione della licenza ACF Pro per gli aggiornamenti; caricamento filmati reali con playback protetto, convenzioni reali e informativa completa. Nessun pagamento o nuovo abbonamento attivato.

Il sorgente dell’integrazione viene salvato in Git e allineato al branch principale collegato a Vercel, per evitare che una pubblicazione successiva ripristini la vecchia demo. Il primo deploy CLI già verificato rimane disponibile per rollback; la build Git usa le medesime variabili di produzione.
