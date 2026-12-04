import { LegalPage } from "@/components/legal/LegalPage";
export const metadata = { title: "Dati e accesso al Pass", robots: { index: false, follow: false } };
const sections = [
  { title: "Dati dell’account", content: "Nome, email, numero membro, stato del Pass, preferiti ed eventuale richiesta Azzurro vengono salvati nel backend WordPress su Aruba. L’account viene creato dopo la verifica dell’email. L’amministratore può gestirlo dalla sezione Utenti." },
  { title: "Accesso e cookie tecnici", content: "Un cookie tecnico HttpOnly conserva la sessione per un massimo di 7 giorni. Un secondo cookie collega il link email al browser che lo ha richiesto e scade dopo 20 minuti. Il link è monouso. L’uscita revoca la sessione." },
  { title: "Email di accesso", content: "L’indirizzo inserito viene utilizzato per inviarti il link di verifica e accesso. Il link è personale, monouso e valido 20 minuti. Non viene attivata automaticamente un’iscrizione a una newsletter." },
  { title: "Servizi utilizzati", content: "Il frontend è ospitato su Vercel. Il backend WordPress su Aruba conserva i dati dell’account e gestisce gli accessi. Questa pagina descrive il funzionamento della versione dimostrativa; l’informativa completa del servizio è in preparazione." },
];
export default function PrivacyPage() { return <LegalPage eyebrow="DATI E ACCESSO" title="I dati del tuo Pass." introduction="Informazioni sul funzionamento di account, email di accesso e cookie tecnici nella versione dimostrativa." sections={sections} />; }
