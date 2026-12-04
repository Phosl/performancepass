import { SignupView } from "@/components/member/SignupView";
import { createPageMetadata } from "@/lib/seo";

export const metadata = createPageMetadata({
  title: "Attiva il Pass",
  description: "Iscriviti a Performance Pass e conferma l’email per accedere automaticamente.",
  path: "/iscriviti",
  index: false,
});

export default function SignupPage() {
  return <SignupView />;
}
