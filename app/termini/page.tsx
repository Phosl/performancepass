import { LegalPage } from "@/components/legal/LegalPage";
export const metadata = { title: "Condizioni della versione dimostrativa", robots: { index: false, follow: false } };
const sections = [
  { title: "Versione dimostrativa", content: "Questa versione dimostrativa permette di utilizzare registrazione, verifica email, card, preferiti e accesso ai contenuti. Gli account sono conservati in WordPress. Non vengono attivati pagamenti o abbonamenti a pagamento." },
  { title: "Catalogo editoriale", content: "I titoli iniziali sono importati dalla demo e restano illustrativi. I filmati completi non sono ancora caricati. La redazione può gestire testi, copertine, lezioni e visibilità pubblica o riservata da WordPress." },
  { title: "Vantaggi e partner", content: "La pubblicazione dei partner e l’attivazione dei vantaggi sono gestite dalla redazione. Ogni vantaggio mostra le proprie condizioni. Codici e link riservati sono disponibili solo con un Pass attivo; una scadenza o sospensione ne impedisce l’accesso." },
  { title: "Formazione e richiesta Azzurro", content: "I contenuti hanno finalità formative e non promettono allenamenti personalizzati. La richiesta Azzurro è separata dalla membership e richiede una verifica della redazione." },
  { title: "Eventuali servizi a pagamento", content: "Questa versione non offre abbonamenti a pagamento. Le eventuali condizioni commerciali saranno comunicate prima dell’attivazione del servizio a pagamento." },
];
export default function TermsPage() { return <LegalPage eyebrow="VERSIONE DIMOSTRATIVA" title="Condizioni di questa versione." introduction="Funzionalità disponibili e limiti di questa versione." sections={sections} />; }
