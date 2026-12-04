"use client";
import { useState, type FormEvent } from "react";
import { CheckCircle, IdentificationCard, ShieldCheck } from "@phosphor-icons/react";
import { useMember } from "@/context/MemberContext";
import { passRequest } from "@/lib/pass-client";
import { BrandLockup } from "@/components/brand/BrandLockup";
import { TransitionLink } from "@/components/transitions/TransitionLink";
import styles from "./member.module.scss";

export function SignupView({ login = false }: { login?: boolean }) {
  const { authenticated } = useMember();
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [requestAzzurro, setRequestAzzurro] = useState(false);
  const [busy, setBusy] = useState(false);
  const [delivery, setDelivery] = useState("");
  const [error, setError] = useState("");
  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault(); setBusy(true); setError("");
    try {
      const result = await passRequest<{ delivery: string }>("auth/request", "POST", { purpose: login ? "login" : "register", name: name.trim(), email: email.trim(), requestAzzurro });
      setDelivery(result.delivery);
    } catch (e) { setError(e instanceof Error ? e.message : "Riprova tra un momento."); }
    finally { setBusy(false); }
  }
  return <div className={`shell ${styles.signupPage}`}>
    <section className={styles.signupIntro} aria-labelledby="signup-title">
      <BrandLockup className={styles.introLockup} />
      <p className={styles.eyebrow}>LA COMMUNITY DI ATLETICA TV</p>
      <h1 id="signup-title">{login ? "Bentornato." : "Entra nel club."}<br /><span>Il Pass parte da te.</span></h1>
      <p>{login ? "Ti mandiamo un link per accedere. Non serve ricordare una password." : "Inserisci il tuo nome e conferma l’email: il Pass si attiva automaticamente, senza approvazione manuale."}</p>
      <ul>
        <li><IdentificationCard size={19} aria-hidden="true" /><span>La tua card e il tuo numero membro</span></li>
        <li><ShieldCheck size={19} aria-hidden="true" /><span>Accesso con link personale, valido 20 minuti</span></li>
        <li><CheckCircle size={19} aria-hidden="true" /><span>Contenuti riservati e preferiti nel tuo account</span></li>
      </ul>
    </section>
    <form className={styles.signupForm} onSubmit={submit}>
      <div className={styles.formHeading}><span>{login ? "ACCEDI" : "CREA IL TUO PASS"}</span><h2>{delivery ? "Controlla l’email" : login ? "La tua email" : "Come vuoi comparire?"}</h2></div>
      {delivery ? <div className={styles.sentState} role="status">
        <p>Se l’indirizzo è abilitato, riceverai un link per confermare l’email e accedere. Aprilo nello stesso browser: entrerai direttamente nel tuo Pass.</p>
        {delivery === "local" && <p className={styles.localNotice}>Ambiente locale: l’email di prova è in WordPress → Strumenti → Email di prova Pass, visibile all’amministratore. Non viene inviata all’esterno.</p>}
        <button type="button" className={styles.submitButton} onClick={() => setDelivery("")}>Correggi email o richiedi un nuovo link</button>
      </div> : <>
        {!login && <label className={styles.field}><span>Nome sul Pass</span><input name="name" autoComplete="name" maxLength={64} required value={name} onChange={(e) => setName(e.target.value)} placeholder="Il tuo nome" /></label>}
        <label className={styles.field}><span>Email</span><input type="email" name="email" autoComplete="email" maxLength={254} required value={email} onChange={(e) => setEmail(e.target.value)} placeholder="nome@esempio.it" /></label>
        {!login && <label id="azzurri" className={styles.checkField}><input type="checkbox" checked={requestAzzurro} onChange={(e) => setRequestAzzurro(e.target.checked)} /><span><strong>Richiedi la verifica Azzurro</strong><small>Facoltativa. La redazione valuterà la richiesta separatamente dall’attivazione del Pass.</small></span></label>}
        {error && <p className={styles.error} role="alert">{error}</p>}
        <button type="submit" disabled={busy} className={styles.submitButton}>{busy ? "Preparazione del link…" : login ? "Inviami il link di accesso" : "Conferma email e attiva il Pass"}</button>
        <p className={styles.disclaimer}>Nessun pagamento in questa fase. Leggi <TransitionLink href="/privacy">privacy</TransitionLink> e <TransitionLink href="/termini">condizioni</TransitionLink>.</p>
      </>}
      <p className={styles.authSwitch}><TransitionLink href={login ? "/iscriviti" : "/accedi"}>{login ? "Non hai un Pass? Iscriviti" : "Hai già un Pass? Accedi"}</TransitionLink></p>
      {authenticated && <p className={styles.authSwitch}><TransitionLink href="/il-mio-pass">Vai al tuo Pass</TransitionLink></p>}
    </form>
  </div>;
}
