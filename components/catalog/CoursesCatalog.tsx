import { loadCatalog } from "@/lib/wordpress";
import { CourseCard } from "@/components/cards/CourseCard";
import styles from "./catalog.module.scss";

export async function CoursesCatalog() {
  const { courses } = await loadCatalog();
  return <div className={`shell ${styles.courseGrid}`}>{courses.map((course) => <CourseCard key={course.id} course={course} />)}</div>;
}
