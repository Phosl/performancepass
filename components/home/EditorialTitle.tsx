import { Fragment } from "react";

export function EditorialTitle({ text, accent = false }: { text: string; accent?: boolean }) {
  const lines = text.split(/\r?\n/);
  return lines.map((line, index) => (
    <Fragment key={index}>
      {index > 0 && <br />}
      {accent && index === lines.length - 1 ? <em>{line}</em> : line}
    </Fragment>
  ));
}
