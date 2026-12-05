import { MemberPassView } from "@/components/member/MemberPassView";
import { loadCatalog } from "@/lib/wordpress";
import { createPageMetadata } from "@/lib/seo";

export const metadata = createPageMetadata({
  title: "Il mio Pass",
  description: "Visualizza la membership, il numero membro, la richiesta Azzurro e i contenuti preferiti.",
  path: "/il-mio-pass",
  index: false,
});

export default async function MyPassPage() {
  const { videos, home } = await loadCatalog();
  return <MemberPassView videos={videos} copy={home.copy} />;
}
