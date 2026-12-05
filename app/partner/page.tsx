import { PartnerDirectory } from "@/components/catalog/PartnerDirectory";
import { loadCatalog } from "@/lib/wordpress";
import { createPageMetadata } from "@/lib/seo";

export const metadata = createPageMetadata({
  title: "Partner Performance Pass",
  description: "L’area dedicata ai partner approvati della membership Performance Pass by Atletica TV.",
  path: "/partner",
  keywords: ["partner Performance Pass", "vantaggi membri", "negozi atletica", "Atletica TV"],
});

export default async function PartnerPage() {
  const { partners } = await loadCatalog();
  return (
    <>
      <header className="shell pageTop">
        <h1>I partner di<br />Performance Pass.</h1>
        <p>Le realtà che partecipano alla community di Atletica TV.</p>
      </header>
      <PartnerDirectory partners={partners} />
    </>
  );
}
