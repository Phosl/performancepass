import Image from "next/image";
import { ArrowDown, ArrowRight, ArrowUpRight, Broadcast, CheckCircle, IdentificationCard, Play, Storefront } from "@phosphor-icons/react/dist/ssr";
import { loadCatalog } from "@/lib/wordpress";
import { EditorialTitle } from "@/components/home/EditorialTitle";
import { IntroScreen } from "./IntroScreen";
import { ButtonLink } from "@/components/ui/ButtonLink";
import { Reveal } from "@/components/ui/Reveal";
import { VideoCard } from "@/components/cards/VideoCard";
import { TransitionLink } from "@/components/transitions/TransitionLink";
import { PhysicalPassShowcase } from "@/components/membership/PhysicalPassShowcase";
import styles from "./home.module.scss";

export async function HomeContent() {
  const { home: { copy, card }, videos: catalogVideos, webinars, benefits, partners } = await loadCatalog();
  const lessons = catalogVideos.filter((video) => video.kind === "lesson");
  const videos = catalogVideos.filter((video) => video.kind !== "lesson");
  return (
    <div className={styles.home}>
      <IntroScreen taglineText={copy.intro} />
      <section className={styles.hero} aria-labelledby="home-title">
        <svg className={styles.track} viewBox="0 0 1440 880" fill="none" aria-hidden="true" preserveAspectRatio="xMidYMid slice">
          <defs><linearGradient id="track-blue" x1="1300" y1="0" x2="600" y2="880" gradientUnits="userSpaceOnUse"><stop stopColor="#043fbd" stopOpacity=".1"/><stop offset=".5" stopColor="#48b9ff"/><stop offset="1" stopColor="#1257ff" stopOpacity=".2"/></linearGradient></defs>
          <g stroke="#6082ad" strokeOpacity=".19" strokeWidth="1">
            <path d="M1550 -90C1350 200 730 90 890 400S1510 600 1000 1000"/><path d="M1480 -110C1280 180 660 90 820 400S1440 620 930 1000"/><path d="M1410 -130C1210 160 590 90 750 400S1370 640 860 1000"/><path d="M1270 -170C1070 120 450 90 610 400S1230 680 720 1000"/><path d="M1200 -190C1000 100 380 90 540 400S1160 700 650 1000"/>
          </g>
          <path className={styles.electricLane} d="M1340 -150C1140 140 520 90 680 400S1300 660 790 1000" stroke="url(#track-blue)" strokeWidth="2"/>
        </svg>
        <div className={`shell ${styles.heroGrid}`}>
          <div className={styles.heroCopy}>
            <p className={styles.eyebrow}><span /> {copy.hero_eyebrow}</p>
            <h1 id="home-title"><EditorialTitle text={copy.hero_title} accent /></h1>
            <p className={styles.heroSubtitle}>{copy.hero_subtitle}</p>
            <p className={styles.heroLead}>{copy.hero_lead}</p>
            <div className={styles.heroActions}>
              <ButtonLink href="/iscriviti" variant="secondary" arrow>{copy.hero_signup}</ButtonLink>
              <a href="#membership" className={styles.inlineLink}>{copy.hero_discover} <ArrowDown size={17} aria-hidden="true" /></a>
            </div>
            <p className={styles.demoNote}><CheckCircle size={14} aria-hidden="true" /> {copy.hero_note}</p>
          </div>
          <figure className={styles.heroVisual}>
            <div className={styles.visualKicker}><span>{copy.card_kicker}</span><span>{copy.card_edition}</span></div>
            <div className={styles.cardFrame}>
              <Image unoptimized src={card.src} alt={card.alt} width={card.width} height={card.height} priority sizes="(max-width: 820px) 92vw, 46vw" />
            </div>
            <figcaption><span className={styles.cardDot} /><span>{copy.card_label} <strong>{copy.card_holder}</strong></span><span className={styles.founding}>{copy.card_badge}</span></figcaption>
          </figure>
        </div>
        <div className={`shell ${styles.heroBottom}`}><span>{copy.hero_bottom}</span><a href="#membership">{copy.hero_explore} <ArrowDown size={14} aria-hidden="true" /></a></div>
      </section>

      <section id="membership" className={styles.doorsSection} aria-labelledby="doors-title">
        <div className="shell">
          <div className={styles.sectionHeading}><div><p className={styles.eyebrow}>{copy.doors_eyebrow}</p><h2 id="doors-title"><EditorialTitle text={copy.doors_title} /></h2></div><p><EditorialTitle text={copy.doors_lead} /></p></div>
          <div className={styles.doorsGrid}>
            <TransitionLink href="/contenuti" className={styles.doorCard}>
              <div className={styles.doorTop}><Broadcast size={28} aria-hidden="true" /><span>{copy.content_kicker}</span><ArrowUpRight size={24} aria-hidden="true" /></div>
              <h3><EditorialTitle text={copy.content_title} accent /></h3>
              <p>{copy.content_body}</p>
              <span className={styles.doorLink}>{copy.content_cta} <ArrowRight size={18} aria-hidden="true" /></span>
            </TransitionLink>
            <TransitionLink href="/vantaggi" className={styles.doorCard}>
              <div className={styles.doorTop}><Storefront size={28} aria-hidden="true" /><span>{copy.benefit_kicker}</span><ArrowUpRight size={24} aria-hidden="true" /></div>
              <h3><EditorialTitle text={copy.benefit_title} accent /></h3>
              <p>{copy.benefit_body}</p>
              <span className={styles.doorLink}>{copy.benefit_cta} <ArrowRight size={18} aria-hidden="true" /></span>
            </TransitionLink>
          </div>
          <p className={styles.availability}>{copy.doors_note}</p>
        </div>
      </section>

      <Reveal>
        <section className={styles.contentSection} aria-labelledby="content-preview-title">
          <div className="shell">
            <div className={styles.sectionHeading}><div><p className={styles.eyebrow}>{copy.catalog_eyebrow}</p><h2 id="content-preview-title"><EditorialTitle text={copy.catalog_title} /></h2></div><TransitionLink href="/contenuti" className={styles.inlineLink}>{copy.catalog_cta} <ArrowUpRight size={20} aria-hidden="true" /></TransitionLink></div>
            <div className={styles.videoGrid}>{videos.slice(0, 3).map((video) => <VideoCard key={video.id} video={video} />)}</div>
            <div className={styles.catalogLinks}>
              {lessons.length > 0 && <a href="/contenuti#video-lezioni">{copy.lessons_link} ({lessons.length})</a>}
              {webinars.length > 0 && <a href="/contenuti#webinar">{copy.webinars_link} ({webinars.length})</a>}
            </div>
            {videos.length > 0 && <p className={styles.availability}><Play size={13} aria-hidden="true" /> {copy.catalog_note}</p>}
          </div>
        </section>
      </Reveal>

      <Reveal><PhysicalPassShowcase copy={copy} /></Reveal>

      <Reveal>
        <section className={styles.azzurriSection} aria-labelledby="azzurri-title">
          <div className={`shell ${styles.azzurriGrid}`}><div><p className={styles.eyebrow}>{copy.azzurro_kicker}</p><h2 id="azzurri-title"><EditorialTitle text={copy.azzurro_title} /></h2></div><div><p>{copy.azzurro_body}</p><ButtonLink href="/iscriviti#azzurri" variant="primary" arrow>{copy.azzurro_cta}</ButtonLink></div></div>
        </section>
      </Reveal>

      <Reveal>
        <section className={styles.partnerPreview} aria-labelledby="partner-preview-title"><div className={`shell ${styles.partnerPreviewGrid}`}><Storefront size={32} aria-hidden="true" /><div><p className={styles.eyebrow}>{copy.partner_kicker}</p><h2 id="partner-preview-title">{copy.partner_title}</h2><p>{benefits.length ? copy.benefits_active : copy.partner_empty}</p>
              {benefits.length > 0 && <ul className={styles.offersList}>{benefits.slice(0, 3).map((benefit) => <li key={benefit.id}><a href={`/vantaggi#vantaggio-${benefit.id}`}>{benefit.title} · {benefit.partnerName}</a></li>)}</ul>}</div>{(benefits.length > 0 || partners.length > 0) && <ButtonLink href={benefits.length ? "/vantaggi" : "/partner"} variant="ghost" arrow>{benefits.length ? copy.offers_cta : copy.partner_cta}</ButtonLink>}</div></section>
      </Reveal>


      <Reveal>
        <section className={styles.howSection} aria-labelledby="how-title"><div className="shell"><div className={styles.sectionHeading}><div><p className={styles.eyebrow}>{copy.steps_kicker}</p><h2 id="how-title"><EditorialTitle text={copy.steps_title} /></h2></div><IdentificationCard size={40} aria-hidden="true" /></div><ol className={styles.steps}>{[1, 2, 3].map((number) => <li key={number}><span>0{number}</span><h3>{copy[`step_${number}_title`]}</h3><p>{copy[`step_${number}_body`]}</p></li>)}</ol><p className={styles.availability}>{copy.steps_note}</p></div></section>
      </Reveal>
    </div>
  );
}
