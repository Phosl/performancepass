"use client";
import { useState, type FormEvent } from "react";
import { Heart, IdentificationCard, Info, ShieldCheck, SignOut } from "@phosphor-icons/react";
import { useMember } from "@/context/MemberContext";
import type { TrainingVideo, HomeSettings } from "@/lib/types";
import { PhysicalPassShowcase } from "@/components/membership/PhysicalPassShowcase";
import { ButtonLink } from "@/components/ui/ButtonLink";
import { TransitionLink } from "@/components/transitions/TransitionLink";
import styles from "./member.module.scss";
export function MemberPassView({ videos, copy }: { videos: TrainingVideo[]; copy: HomeSettings["copy"] }) {
  const { profile, hydrated, isMember, authenticated, error: sessionError, refresh, requestAzzurroVerification, updateName, logout } = useMember();
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const [saved, setSaved] = useState(false);
  const favorites = videos.filter((v) => profile.favorites.includes(v.id));
  const azzurroLabel = { "not-requested": "Nessuna richiesta", pending: "In attesa di verifica", approved: "Verifica approvata", rejected: "Richiesta non approvata" }[profile.azzurroRequestStatus];
  async function perform(action: () => Promise<void>) {
    setBusy(true); setError(""); setSaved(false);
    try { await action(); } catch (e) { setError(e instanceof Error ? e.message : "Operazione non riuscita."); }
    finally { setBusy(false); }
  }
  function saveName(e: FormEvent<HTMLFormElement>) {
    e.preventDefault(); const name = String(new FormData(e.currentTarget).get("name") ?? "");
    void perform(async () => { await updateName(name); setSaved(true); });
  }
  if (!hydrated) return <div className={`shell ${styles.loading}`} role="status">Caricamento del Pass…</div>;
  return <>
    <header className={`shell pageTop ${styles.passHeader}`}><p className={styles.eyebrow}>AREA MEMBRI</p><h1>Il mio Pass.</h1><p>La tua card, i contenuti salvati e la richiesta Azzurro.</p></header>
    {(sessionError || error) && <div className="shell"><p role="alert" className={styles.error}>{sessionError || error}</p>{sessionError && <button onClick={() => void refresh()}>Riprova il collegamento</button>}</div>}
    {!authenticated && <div className={`shell ${styles.visitorBanner}`}><IdentificationCard size={28} aria-hidden="true" /><div><strong>Accedi al tuo Pass</strong><p>Conferma l’email per ritrovare card e preferiti.</p></div><ButtonLink href="/accedi" variant="secondary">Accedi</ButtonLink><ButtonLink href="/iscriviti" variant="ghost">Iscriviti</ButtonLink></div>}
    {authenticated && !isMember && <div className={`shell ${styles.visitorBanner}`} role="status">Il tuo Pass è {profile.membershipState === "suspended" ? "sospeso" : "scaduto"}. I contenuti riservati non sono disponibili: contatta la redazione.</div>}
    <PhysicalPassShowcase copy={copy} />
    {authenticated && <section className={styles.memberPanels} aria-label="Dettagli del Pass">
      <div className={`shell ${styles.panelGrid}`}>
        <article className={styles.statusPanel}><span className={styles.panelIcon}><ShieldCheck size={23} aria-hidden="true" /></span><p className={styles.panelEyebrow}>STATO MEMBERSHIP</p><h2>{isMember ? "Pass attivo" : "Pass non attivo"}</h2>
          <dl><div><dt>Nome</dt><dd>{profile.name}</dd></div><div><dt>Numero</dt><dd>{profile.memberNumber}</dd></div><div><dt>Email verificata</dt><dd>{profile.email}</dd></div></dl>
          <form onSubmit={saveName}><label className={styles.field}><span>Modifica il nome sulla card</span><input key={profile.name} name="name" defaultValue={profile.name} maxLength={64} required autoComplete="name" /></label><button className={styles.submitButton} disabled={busy}>Salva nome</button>{saved && <p role="status">Nome aggiornato.</p>}</form>
        </article>
        <article className={styles.azzurroPanel}><span className={styles.panelIcon}><Info size={23} aria-hidden="true" /></span><p className={styles.panelEyebrow}>RICHIESTA AZZURRO</p><h2>{azzurroLabel}</h2><p>La verifica è gestita dalla redazione e resta separata dalla membership.</p>{profile.azzurroRequestStatus === "not-requested" && <button disabled={busy} onClick={() => void perform(requestAzzurroVerification)}>Richiedi la verifica</button>}</article>
      </div>
      <div className={`shell ${styles.favoritesPanel}`}><div className={styles.favoritesHeading}><div><p className={styles.panelEyebrow}>PREFERITI</p><h2>Contenuti salvati</h2></div><Heart size={24} aria-hidden="true" /></div>{favorites.length ? <ul>{favorites.map((v) => <li key={v.id}><div><small>{v.eyebrow}</small><strong>{v.title}</strong></div><TransitionLink href={`/video/${v.slug}`}>Apri</TransitionLink></li>)}</ul> : <div className={styles.emptyFavorites}><p>Non hai ancora salvato contenuti.</p><ButtonLink href="/contenuti" variant="ghost">Esplora il catalogo</ButtonLink></div>}</div>
      <div className={`shell ${styles.resetRow}`}><p>I preferiti resteranno nel tuo account anche dopo l’uscita.</p><button disabled={busy} onClick={() => void perform(logout)}><SignOut size={16} aria-hidden="true" />Esci dal Pass</button></div>
    </section>}
  </>;
}
