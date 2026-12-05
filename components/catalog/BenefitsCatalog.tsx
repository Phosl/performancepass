"use client";
import { useState } from "react";
import { Info } from "@phosphor-icons/react";
import { useMember } from "@/context/MemberContext";
import type { Partner } from "@/lib/types";
import { passRequest } from "@/lib/pass-client";
import type { Benefit } from "@/lib/types";
import { ButtonLink } from "@/components/ui/ButtonLink";
import { PartnerDirectory } from "./PartnerDirectory";
import styles from "./catalog.module.scss";
function BenefitCard({ benefit }: { benefit: Benefit }) {
  const { isMember, profile } = useMember();
  const [result, setResult] = useState<{ code: string; url: string; owner: string } | null>(null);
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  async function redeem() {
    setBusy(true); setError("");
    try { const data = await passRequest<{ code: string; url: string }>(`benefits/${benefit.id}/redeem`); setResult({ ...data, owner: profile.email }); }
    catch (e) { setResult(null); setError(e instanceof Error ? e.message : "Vantaggio non disponibile."); }
    finally { setBusy(false); }
  }
  return <article id={`vantaggio-${benefit.id}`} className={styles.opportunityCard}><span className={styles.statusChip}>{benefit.partnerName}</span><h3>{benefit.title}</h3><p>{benefit.description}</p><p>{benefit.conditions}</p>{benefit.validUntil && <small>Valido fino al {benefit.validUntil.replace(/^(\d{4})-?(\d{2})-?(\d{2})$/, "$3/$2/$1")}</small>}
    {isMember ? result && result.owner === profile.email ? <div role="status">{result.code && <p>Il tuo codice: <strong>{result.code}</strong></p>}{result.url && <a href={result.url} target="_blank" rel="noopener noreferrer">Vai al vantaggio</a>}{!result.code && !result.url && <p>Consulta le condizioni per utilizzare il vantaggio.</p>}</div> : <button className={styles.redeemButton} disabled={busy} onClick={() => void redeem()}>{busy ? "Caricamento…" : "Mostra il vantaggio"}</button> : <ButtonLink href="/accedi" variant="ghost">Accedi per utilizzare il vantaggio</ButtonLink>}
    {error && <p role="alert">{error}</p>}
  </article>;
}
export function BenefitsCatalog({ benefits, partners }: { benefits: Benefit[]; partners: Partner[] }) {
  const { profile, isMember } = useMember();
  return <><div className="shell" id="vantaggi-membri"><div className={styles.memberBanner}><Info size={22} aria-hidden="true" /><div><small>STATO DEL PASS</small><strong>{isMember ? `Membro · ${profile.memberNumber}` : "Accedi con il tuo Pass"}</strong><p>Scopri le opportunità. Codici e accessi sono riservati ai membri attivi.</p></div><ButtonLink href={isMember ? "/il-mio-pass" : "/accedi"} variant="secondary">{isMember ? "Il mio Pass" : "Accedi"}</ButtonLink></div>
    {benefits.length ? <div className={styles.opportunityGrid}>{benefits.map((b) => <BenefitCard key={b.id} benefit={b} />)}</div> : <div className={styles.opportunityIntro}><p>Vantaggi in preparazione</p><h2>Le prossime opportunità, qui.</h2><span>Non ci sono ancora offerte attive. Pubblicheremo vantaggi e sconti quando partner e condizioni saranno confermati.</span></div>}
  </div><PartnerDirectory partners={partners} /></>;
}
