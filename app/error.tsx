"use client";
export default function PageError({ reset }: { reset: () => void }) {
  return <div className="shell pageTop"><h1>Non riusciamo a caricare questa pagina.</h1><p>Controlla il collegamento a WordPress e riprova.</p><button onClick={reset}>Riprova</button></div>;
}
