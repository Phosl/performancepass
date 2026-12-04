"use client";
import { useEffect, useRef, useState } from "react";
import { useRouter } from "next/navigation";
import { passRequest } from "@/lib/pass-client";
import { useMember } from "@/context/MemberContext";
import { ButtonLink } from "@/components/ui/ButtonLink";
import styles from "./member.module.scss";
export function VerifyEmailView() {
  const started = useRef(false);
  const [error, setError] = useState("");
  const { refresh } = useMember();
  const router = useRouter();
  useEffect(() => {
    if (started.current) return;
    started.current = true;
    const token = new URLSearchParams(window.location.hash.slice(1)).get("token");
    window.history.replaceState(null, "", window.location.pathname);
    if (!token) { setError("Link mancante o già aperto. Richiedi un nuovo link di accesso."); return; }
    void passRequest("auth/verify", "POST", { token })
      .then(async () => { await refresh(); router.replace("/il-mio-pass"); })
      .catch((e: unknown) => setError(e instanceof Error ? e.message : "Verifica non riuscita."));
  }, [refresh, router]);
  return <div className={`shell ${styles.loading}`}><h1>{error ? "Verifica non completata" : "Conferma dell’email…"}</h1>{error ? <><p role="alert">{error}</p><ButtonLink href="/accedi">Richiedi un nuovo link</ButtonLink></> : <p role="status">Stiamo preparando il tuo Pass.</p>}</div>;
}
