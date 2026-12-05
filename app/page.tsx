import { HomeContent } from "@/components/home/HomeContent";
import { createPageMetadata } from "@/lib/seo";
import { loadCatalog } from "@/lib/wordpress";

export async function generateMetadata() {
  const { home: { copy, card } } = await loadCatalog();
  return createPageMetadata({
    title: "Performance Pass by Atletica TV | Membership per l’atletica",
    description: [copy.hero_title.replace(/\s+/g, " "), copy.hero_subtitle, copy.hero_lead].filter(Boolean).join(" · "),
    image: card.src,
    imageAlt: card.alt,
    imageWidth: card.width,
    imageHeight: card.height,
    path: "/",
    absoluteTitle: true,
    keywords: ["Performance Pass", "Atletica TV", "membership atletica", "contenuti atletica", "formazione atletica"],
  });
}

export default function HomePage() {
  return <HomeContent />;
}
