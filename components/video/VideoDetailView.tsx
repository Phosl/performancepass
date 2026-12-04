"use client";

import Image from "next/image";
import { useEffect, useState } from "react";
import { passRequest } from "@/lib/pass-client";
import { ArrowLeft, CheckCircle, Clock, Eye, Info, LockSimple } from "@phosphor-icons/react";
import type { TrainingVideo } from "@/lib/types";
import { useMember } from "@/context/MemberContext";
import { canAccessContent } from "@/lib/content-access";
import { Badge } from "@/components/ui/Badge";
import { ButtonLink } from "@/components/ui/ButtonLink";
import { FavoriteButton } from "@/components/ui/FavoriteButton";
import { TransitionLink } from "@/components/transitions/TransitionLink";
import styles from "./videoDetail.module.scss";

export function VideoDetailView({ video }: { video: TrainingVideo }) {
  const { profile } = useMember();
  const accessible = canAccessContent(video.access, profile.status);
  const memberContent = video.access === "member";
  const [content, setContent] = useState<{ text: string } | null>(null);
  const [error, setError] = useState("");
  useEffect(() => {
    let cancelled = false;
    setContent(null); setError("");
    if (accessible) void passRequest<{ text: string }>(`content/${video.slug}`).then((data) => {
      if (!cancelled) setContent(data);
    }).catch((e: unknown) => { if (!cancelled) setError(e instanceof Error ? e.message : "Contenuto non disponibile."); });
    return () => { cancelled = true; };
  }, [accessible, video.slug, profile.email]);

  return (
    <div className={`shell ${styles.page}`}>
      <TransitionLink href="/video" className={styles.back}><ArrowLeft size={17} weight="bold" /> Tutti i video</TransitionLink>
      <article className={styles.player}>
        <Image unoptimized src={video.image} alt={video.imageAlt} fill priority sizes="(max-width: 800px) 94vw, 1180px" />
        <div className={styles.playerTop}><Badge tone={video.access}>{memberContent ? "Membri" : "Anteprima"}</Badge><FavoriteButton videoId={video.id} /></div>
        <div className={styles.availabilityPanel}>
          <span className={styles.availabilityIcon} aria-hidden="true">
            {!accessible ? <LockSimple size={25} weight="fill" /> : memberContent ? <CheckCircle size={25} weight="fill" /> : <Eye size={25} weight="fill" />}
          </span>
          <strong>{!accessible ? "Contenuto riservato ai membri" : memberContent ? "Dettagli per membri disponibili" : "Anteprima disponibile"}</strong>
          <p>{accessible ? "Il video completo non è ancora stato pubblicato." : "Accedi con un Pass attivo per consultare la lezione."}</p>
          {!accessible && <ButtonLink href="/iscriviti" variant="secondary">Entra nel club</ButtonLink>}
        </div>
      </article>
      <div className={styles.details}>
        <div>
          <p>{video.eyebrow}</p><h1>{video.title}</h1><div className={styles.meta}><span><Clock size={16} />{video.duration} minuti</span><span>{video.level}</span><span>{video.disciplines.join(" · ")}</span></div>
          <p className={styles.description}>{video.description}</p>
          {accessible && (error ? <p role="alert">{error}</p> : content ? <div className={styles.lessonText}><h2>La lezione</h2><p>{content.text || "Il testo della lezione non è ancora stato pubblicato."}</p></div> : <p role="status">Caricamento della lezione…</p>)}
          <div className={styles.tags}>{video.tags.map((tag) => <span key={tag}>#{tag}</span>)}</div>
        </div>
        <aside>
          <Info size={20} /><div><strong>Contenuti formativi</strong><span>Approfondimenti per la community. Non costituiscono programmi di allenamento personalizzati.</span></div>
        </aside>
      </div>
    </div>
  );
}
