import { MemberPassView } from "@/components/member/MemberPassView";
import { createPageMetadata } from "@/lib/seo";

export const metadata = createPageMetadata({
  title: "Il mio Pass",
  description: "Visualizza la membership, il numero membro, la richiesta Azzurro e i contenuti preferiti.",
  path: "/il-mio-pass",
  index: false,
});

export default function MyPassPage() {
  return <MemberPassView />;
}
