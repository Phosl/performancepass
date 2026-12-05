import { BenefitsCatalog } from "@/components/catalog/BenefitsCatalog";
import { loadCatalog } from "@/lib/wordpress";
import { createPageMetadata } from "@/lib/seo";

export const metadata = createPageMetadata({
  title: "Vantaggi della membership",
  description: "L’area Performance Pass dedicata ai vantaggi approvati per i membri di Atletica TV.",
  path: "/vantaggi",
  keywords: ["sconti atleti", "negozi atletica", "scarpe chiodate", "partner sportivi", "recovery atleti"],
});

export default async function BenefitsPage() {
  const { benefits, partners } = await loadCatalog();
  return (
    <>
      <header className="shell pageTop"><h1>I vantaggi<br />del tuo Pass.</h1><p>Scopri le convenzioni dei partner. Per ogni vantaggio trovi le condizioni e la scadenza.</p></header>
      <BenefitsCatalog benefits={benefits} partners={partners} />
    </>
  );
}
