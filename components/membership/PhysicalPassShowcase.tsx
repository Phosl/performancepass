"use client";

import Image from "next/image";
import { useRef, type PointerEvent } from "react";
import { ArrowRight, Heart, IdentificationCard, ShieldCheck } from "@phosphor-icons/react";
import gsap from "gsap";
import type { HomeSettings } from "@/lib/types";
import { EditorialTitle } from "@/components/home/EditorialTitle";
import { useMember } from "@/context/MemberContext";
import { BrandLockup } from "@/components/brand/BrandLockup";
import { ButtonLink } from "@/components/ui/ButtonLink";
import { TransitionLink } from "@/components/transitions/TransitionLink";
import styles from "./physicalPassShowcase.module.scss";

export function PhysicalPassShowcase({ copy }: { copy: HomeSettings["copy"] }) {
  const { profile, isMember } = useMember();
  const cardRef = useRef<HTMLDivElement>(null);
  const displayedNumber = profile.memberNumber ?? "PP-••••••";

  const moveCard = (event: PointerEvent<HTMLElement>) => {
    if (!cardRef.current || window.matchMedia("(prefers-reduced-motion: reduce), (pointer: coarse)").matches) return;
    const bounds = cardRef.current.getBoundingClientRect();
    const x = (event.clientX - bounds.left) / bounds.width - .5;
    const y = (event.clientY - bounds.top) / bounds.height - .5;
    gsap.to(cardRef.current, { rotateY: x * 8, rotateX: y * -8, duration: .35, ease: "power2.out" });
  };

  const resetCard = () => {
    if (!cardRef.current || window.matchMedia("(prefers-reduced-motion: reduce), (pointer: coarse)").matches) return;
    gsap.to(cardRef.current, { rotateY: 0, rotateX: 0, duration: .55, ease: "power3.out" });
  };

  return (
    <section id="pass-preview" className={styles.section} aria-labelledby="pass-preview-title">
      <div className={`shell ${styles.layout}`}>
        <div className={styles.copy}>
          <span className={styles.eyebrow}><IdentificationCard size={16} weight="fill" aria-hidden="true" /> {copy.pass_kicker}</span>
          <h2 id="pass-preview-title"><EditorialTitle text={copy.pass_title} accent /></h2>
          <p>{copy.pass_body}</p>
          <ul>
            <li><ShieldCheck size={18} aria-hidden="true" /><span><strong>{copy.pass_number}</strong> {copy.pass_number_detail}</span></li>
            <li><Heart size={18} aria-hidden="true" /><span><strong>{copy.pass_favorites}</strong> {copy.pass_favorites_detail}</span></li>
          </ul>
          <div className={styles.actions}>
            <ButtonLink href={isMember ? "/il-mio-pass" : "/iscriviti"} variant="secondary" arrow>{isMember ? copy.pass_open : copy.pass_activate}</ButtonLink>
            <TransitionLink href="/contenuti">{copy.pass_contents} <ArrowRight size={17} weight="bold" aria-hidden="true" /></TransitionLink>
          </div>
        </div>

        <div className={styles.cardStage}>
          <div
            ref={cardRef}
            className={styles.card}
            onPointerMove={moveCard}
            onPointerLeave={resetCard}
            role="img"
            aria-label={`Performance Pass by Atletica TV — ${isMember ? "Membro" : profile.email ? "Pass non attivo" : "Anteprima"}, intestato a ${profile.name || "Atleta"}, numero ${displayedNumber}`}
          >
            <Image className={styles.trackArtwork} src="/brand/performance-pass-demo.jpg" alt="" fill sizes="(max-width: 900px) 94vw, 620px" />
            <BrandLockup layout="card" />
            <div className={styles.cardDetails} aria-hidden="true">
              <span className={styles.cardNumber}>{displayedNumber}</span>
              <strong className={styles.cardName}>{profile.name || "Atleta"}</strong>
              <span className={styles.cardStatus}>{isMember ? "MEMBRO" : profile.email ? "NON ATTIVO" : "ANTEPRIMA"}</span>
            </div>
          </div>
          <span className={styles.cardCaption}>{copy.pass_caption}</span>
        </div>
      </div>
    </section>
  );
}
