import { CoursesCatalog } from "@/components/catalog/CoursesCatalog";
import { VideoCatalog } from "@/components/catalog/VideoCatalog";
import { SectionHeading } from "@/components/ui/SectionHeading";
import { loadCatalog } from "@/lib/wordpress";
import { TransitionLink } from "@/components/transitions/TransitionLink";
import { createPageMetadata } from "@/lib/seo";
import styles from "./content-page.module.scss";

export const metadata = createPageMetadata({
  title: "Contenuti e formazione",
  description: "Scopri contenuti video, corsi e video-lezioni della membership Performance Pass by Atletica TV.",
  path: "/contenuti",
  keywords: ["contenuti Atletica TV", "video atletica", "corsi atletica", "formazione sportiva", "Performance Pass"],
});

export default async function ContentPage() {
  const { videos, webinars } = await loadCatalog();
  const lessons = videos.filter((video) => video.kind === "lesson");
  return (
    <>
      <header className="shell pageTop">
        <h1>Contenuti per chi<br />vive l’atletica.</h1>
        <p>Video, approfondimenti e formazione selezionati da Atletica TV, raccolti in un unico Pass.</p>
      </header>

      <nav className={`shell ${styles.contentNav}`} aria-label="Tipi di contenuto">
        <a href="#video">Video</a>
        <a href="#corsi">Corsi</a>
        <a href="#video-lezioni">Video-lezioni</a>
        <a href="#webinar">Webinar</a>
      </nav>

      <section id="video" className="section" aria-label="Libreria video Performance Pass">
        <div className="shell">
          <SectionHeading
            eyebrow="Contenuti video"
            title="Guarda, salva, ritrova."
            description="Esplora le anteprime della libreria e salva i contenuti che vuoi ritrovare nel tuo Pass."
            href="/video"
            linkLabel="Tutti i video"
          />
        </div>
        <VideoCatalog videos={videos} />
      </section>

      <section id="corsi" className={`${styles.courseSection} section`} aria-label="Corsi Performance Pass">
        <div className={`shell ${styles.courseHeading}`}>
          <SectionHeading
            eyebrow="Formazione"
            title="Corsi da approfondire."
            description="Percorsi tematici pensati per approfondire tecnica, preparazione e cultura dell’atletica."
            href="/corsi"
            linkLabel="Tutti i corsi"
          />
        </div>
        <CoursesCatalog />
      </section>

      <section id="video-lezioni" className={`shell section ${styles.editorialSection}`} aria-labelledby="lessons-title">
        <h2 id="lessons-title">Video-lezioni</h2>
        {lessons.length ? (
          <ul className={styles.entries}>
            {lessons.map((lesson) => (
              <li key={lesson.id}>
                <TransitionLink href={`/video/${lesson.slug}`}>{lesson.title}</TransitionLink>
                <small>{lesson.duration} min · {lesson.access === "preview" ? "Anteprima pubblica" : "Riservata ai membri"}</small>
              </li>
            ))}
          </ul>
        ) : <p>Nessuna lezione pubblicata al momento.</p>}
      </section>
      <section id="webinar" className={`shell section ${styles.editorialSection}`} aria-labelledby="webinar-title">
        <h2 id="webinar-title">Webinar</h2>
        {webinars.length ? (
          <ul className={styles.entries}>
            {webinars.map((webinar) => (
              <li key={webinar.id}>
                <h3>{webinar.title}</h3>
                {webinar.startsAt && <time dateTime={webinar.startsAt}>{webinar.dateLabel}</time>}
                {webinar.speaker && <p>{webinar.speaker}</p>}
                {webinar.description && <p>{webinar.description}</p>}
                {webinar.url && <a href={webinar.url}>Informazioni e iscrizione</a>}
              </li>
            ))}
          </ul>
        ) : <p>Nessun webinar pubblicato al momento.</p>}
      </section>
    </>
  );
}
