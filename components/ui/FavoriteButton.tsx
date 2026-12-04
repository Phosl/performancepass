"use client";
import { useState } from "react";
import { useRouter } from "next/navigation";
import { Heart } from "@phosphor-icons/react";
import { useMember } from "@/context/MemberContext";
import styles from "./ui.module.scss";
export function FavoriteButton({ videoId }: { videoId: string }) {
  const { isFavorite, toggleFavorite, authenticated, hydrated } = useMember();
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const router = useRouter();
  const active = isFavorite(videoId);
  return <>
    <button type="button" className={`${styles.favorite} ${active ? styles.favoriteActive : ""}`} disabled={busy || !hydrated} onClick={async (event) => {
      event.preventDefault();
      if (!authenticated) { router.push("/accedi"); return; }
      setBusy(true); setError("");
      try { await toggleFavorite(videoId); } catch (e) { setError(e instanceof Error ? e.message : "Salvataggio non riuscito."); } finally { setBusy(false); }
    }} aria-label={active ? "Rimuovi dai preferiti" : "Aggiungi ai preferiti"} aria-pressed={active}><Heart size={19} weight={active ? "fill" : "regular"} aria-hidden="true" /></button>
    {error && <span className={styles.favoriteError} role="alert">{error}</span>}
  </>;
}
