"use client";
export default function GlobalError({ reset }: { reset: () => void }) {
  return <html lang="it"><body style={{ background: "#090c12", color: "white", padding: "8vw", fontFamily: "Avenir, sans-serif" }}><h1>Collegamento momentaneamente non disponibile.</h1><p>Controlla che MAMP e WordPress siano avviati, poi riprova.</p><button onClick={reset}>Riprova</button></body></html>;
}
