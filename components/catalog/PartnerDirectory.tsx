"use client";
import Image from "next/image";
import { Storefront } from "@phosphor-icons/react";
import { useCatalog } from "@/context/CatalogContext";
import { SectionHeading } from "@/components/ui/SectionHeading";
import { Reveal } from "@/components/ui/Reveal";
import styles from "./catalog.module.scss";
export function PartnerDirectory() {
  const { partners } = useCatalog();
  return <Reveal><section id="partner-directory" className={styles.partnerSection} aria-labelledby="partner-directory-title"><div className="shell">
    <SectionHeading eyebrow="La community" title="I partner di Performance Pass." description="Realtà selezionate, con riferimenti e condizioni consultabili." />
    {partners.length ? <div className={styles.opportunityGrid}>{partners.map((p) => <article key={p.id} className={styles.opportunityCard}>{p.logo && <Image unoptimized src={p.logo} width={120} height={70} alt={`Logo ${p.name}`} style={{ objectFit: "contain" }} />}<h3>{p.name}</h3><p>{p.description}</p>{p.url && <a href={p.url} target="_blank" rel="noopener noreferrer">Visita il sito del partner</a>}</article>)}</div> : <div className={styles.partnerEmpty} role="status"><Storefront size={30} aria-hidden="true" /><h3 id="partner-directory-title">Nessun partner pubblicato al momento</h3><p>I partner compariranno qui dopo l’approvazione della redazione.</p></div>}
  </div></section></Reveal>;
}
