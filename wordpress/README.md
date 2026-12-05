# Performance Pass — WordPress e frontend

Il frontend usa WordPress come unica fonte di contenuti e membri. Non usa più il profilo LocalStorage per autorizzare accessi. Backend Aruba e frontend Vercel pubblicati il 4 dicembre 2026. La consegna delle email esterne è ancora in collaudo; non è equiparata all’esito positivo di wp_mail.

- Frontend pubblico: https://performancepass.vercel.app
- WordPress pubblico: https://www.surfexplore.it/perfomancepassadmin/wp-admin/
- Cartella remota: `/www.surfexplore.it/perfomancepassadmin/` (ortografia preesistente).
- Database remoto: `Sql1077890_1`.
- Frontend locale: http://localhost:3017
- WordPress: http://localhost/performancepassadmin/wp-admin/
- Email locali: WordPress → Strumenti → Email di prova Pass.
- Plugin installato: `/Users/filippodegennaro/siti/performancepassadmin/wp-content/plugins/performance-pass/`.
- Sorgente versionato: questa cartella `wordpress/performance-pass/`.

## Gestione editoriale

In **Performance Pass → Home**, i testi sono suddivisi per sezione. La scheda **Card demo** consente di scegliere l’immagine dalla Libreria media. Usare **Salva home** per rendere le modifiche disponibili al prossimo caricamento del sito. La grafica identificativa della card personale e i dati del membro rimangono separati dalla fotografia dimostrativa.

In **Video**, scegliere **Lezione** per pubblicare nella sezione Video-lezioni, anche senza collegarla a un corso. In **Webinar**, inserire titolo, riassunto e, se disponibili, data, relatore e pagina informativa pubblica. **Vantaggi** richiede un’offerta pubblicata e attiva, un partner pubblicato e una scadenza valida. Le bozze non compaiono sul sito.

Aprire **Performance Pass → Panoramica** per accedere ai quattro cataloghi, ai membri e alle richieste Azzurro. La panoramica mostra pubblicati e bozze; gli elenchi video permettono di combinare tipo (video/lezione) e accesso (pubblico/membri). Nei vantaggi sono visibili partner, disponibilità e scadenza. La gestione utenti distingue Pass attivi, sospesi, scaduti ed email da verificare, con filtro separato sulle richieste Azzurro.

Le istruzioni e la disposizione dei campi ACF sono adattate al momento del rendering: chiavi, valori e gruppi salvati rimangono modificabili dal pannello ACF. Nei corsi la selezione delle lezioni indica tipo e accesso accanto al titolo.

| Menu | Dati gestiti |
| --- | --- |
| Video | Video o lezione, titolo, descrizione pubblica, durata, livello, accesso pubblico/membro, copertina, alt, discipline, obiettivi, tag, accento, testo della lezione |
| Corsi | Titolo, sottotitolo, categoria, livello, copertina, lezioni collegate ordinabili |
| Partner | Nome, logo, descrizione, sito |
| Vantaggi | Partner, descrizione, condizioni, scadenza, attivazione, codice e link riservati |
| Utenti → Membro Performance Pass | Nome/email WordPress, numero automatico, stato attivo/sospeso, scadenza facoltativa, email verificata, richiesta Azzurro |

I gruppi ACF sono importati nel database e modificabili nell’editor ACF. Non rinominare i campi `pp_*` senza aggiornare il contratto API. Il plugin importa gli schemi una sola volta per preservare le successive modifiche editoriali. Le modifiche ai gruppi fatte nel pannello salvano il JSON nella copia installata del plugin: riportarlo nel sorgente prima di una futura distribuzione.

Sono stati importati i 12 video illustrativi e i 3 corsi della demo, con 12 lezioni collegate. Le lezioni non duplicano le 12 schede nel catalogo generale. La procedura di importazione usa un identificatore stabile e non sovrascrive i contenuti già presenti. Partner e vantaggi restano vuoti; nessuna convenzione è stata inventata.

I filmati completi non erano disponibili nella demo e non sono stati aggiunti. Il testo della lezione viene gestito e protetto dal server; il prossimo passo per i filmati premium è scegliere un servizio di playback privato con URL firmati. Non caricare filmati riservati nella libreria media pubblica di WordPress confidando nella sola protezione della pagina.

## Iscrizione e accesso

Online il messaggio viene inviato tramite il trasporto email di WordPress. In sviluppo resta attiva la casella locale. L’account amministratore è separato dagli utenti membri; per provare la membership con la stessa casella usare un alias email distinto.

### Collaudo locale

1. Aprire `/iscriviti`, inserire nome ed email di prova.
2. In WordPress aprire **Strumenti → Email di prova Pass**.
3. Aprire il link nello stesso browser dell’iscrizione. La verifica crea l’utente, attiva il Pass e apre `/il-mio-pass` automaticamente.
4. Per tornare dopo l’uscita, usare `/accedi`: arriva un nuovo link monouso. Non serve una password.

In locale non viene spedita email. La casella di prova è disponibile solo agli amministratori; conserva gli ultimi 20 messaggi e mostra solo i link non scaduti. Link validi 20 minuti; sessione fino a 7 giorni. I link sono legati al browser che li ha richiesti. Un link nuovo sostituisce il precedente per la stessa email.

Un membro inserito manualmente in WordPress riceve un numero ma nasce sospeso e senza email verificata: lo staff imposta lo stato desiderato e il membro conferma l’email tramite `/accedi`. Verificare l’email non annulla sospensioni o scadenze. Cambiare l’email dal pannello invalida la verifica precedente e revoca tutte le sessioni.

La richiesta Azzurro è indipendente dal Pass e resta soggetta alla verifica dello staff. I preferiti sono legati al singolo utente, persistono dopo il logout e non sono condivisi tra account.

## Configurazione e avvio

La chiave privata del collegamento è in `.env.local` e `wp-config.php`; non è nel repository né nel bundle browser. `.env.example` descrive solo i nomi delle variabili. Avviare MAMP prima del frontend e usare **localhost**, non 127.0.0.1, per mantenere coerenti cookie e origine.

Dalla radice del frontend:

```sh
npm run dev -- --hostname 127.0.0.1 --port 3017
```

Per la versione compilata, dopo `npm run build`:

```sh
npm run start -- --hostname 127.0.0.1 --port 3017
```

Copiare solo i file del plugin dal sorgente alla cartella installata quando si modifica PHP; il pannello ACF non viene sovrascritto. Il comando di seed è solo CLI e richiede un ambiente WordPress `local`.

## Verifiche ripetibili

```sh
npm run lint
npm run typecheck
node --import tsx --test tests/*.test.ts
node tests/wordpress.integration.mjs
/Applications/MAMP/bin/php/php8.2.0/bin/php wordpress/tools/test-admin.php /Users/filippodegennaro/siti/performancepassadmin
npm run build
```

Il test di integrazione richiede MAMP, `.env.local` e frontend su localhost:3017. Crea fixture con un prefisso univoco e le rimuove al termine; non invia email. Copre autorizzazione, CSRF, verifica email, browser errato, replay, scadenze, cookie falsi, isolamento utenti, favoriti, dati aggiornabili, logout, limiti email e stato dei membri.

Il test admin richiede WordPress locale e ACF attivi. Copre i filtri combinati, scadenze nei due formati ACF/ISO, permessi, rendering reale dei campi ACF e disponibilità dei vantaggi. Usa fixture locali temporanee e le rimuove al termine.

## Produzione e attività ancora aperte

- Pubblicati WordPress 7.1.5 su PHP 8.3.37 e plugin Performance Pass 0.2.0. Dopo l’attivazione della licenza da parte dell’utente, ACF Pro è stato aggiornato a 6.8.12 e Classic Editor a 1.7.0. Nessuna licenza acquistata.
- `PP_LOCAL_MAILBOX=false`, ambiente production, URL HTTPS, nuove chiavi e cookie `__Host-` Secure/HttpOnly. La chiave privata è nelle variabili server Vercel e nel solo `wp-config.php` remoto.
- I limiti per IP usano esclusivamente `x-vercel-forwarded-for` validato, nel runtime Vercel; gli header arbitrari fuori da Vercel non sono attendibili.
- Copiati solo catalogo e campi. Nessun utente, sessione, token o email locali migrati.
- Il database contiene l’amministratore reale indicato dall’utente. Le credenziali sono in un file locale privato fuori dal repository; non riportarle nella documentazione pubblica.
- Script temporanei e archivio di distribuzione rimossi. Configurazione originale conservata privatamente per ripristino.
- **Email:** richiesta e accettazione da WordPress funzionano; arrivo nella casella e accesso online completo non ancora verificati. Richiesta all’utente la casella SMTP mittente. Non presentare il collaudo locale come prova di consegna pubblica.
- Licenza ACF Pro verificata attiva nel pannello online.
- Restano da inserire filmati reali con playback privato, partner e vantaggi approvati. Nessuna offerta inventata. La versione pubblica conserva l’etichetta dimostrativa e non attiva pagamenti.
- Completare l’informativa del servizio con i dati del titolare e le condizioni definitive; la pagina attuale descrive il funzionamento della demo, senza inventare identità o contatti legali.

## Pubblicazione successiva

Il sorgente operativo è la copia di questo repository, non la cartella locale originale `siti/performancepass`. Usare lo stesso progetto Vercel `performancepass`. Gli aggiornamenti PHP vanno nella sola cartella remota `wp-content/plugins/performance-pass/`: preservare modifiche ACF fatte dal pannello, database e `wp-config.php` remoto. Gli strumenti di seed/test in `wordpress/tools` sono riservati allo sviluppo locale e non vanno esposti sul sito.

Su questo collegamento FTPS, la sovrascrittura diretta ha prodotto file vuoti nonostante una risposta 226: caricare su nome temporaneo, rileggere e confrontare i byte, poi rinominare sul nome finale. Il deploy eseguito usa questa procedura verificata.
