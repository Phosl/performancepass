export class PassError extends Error {
  constructor(message: string, public status: number) { super(message); }
}
export async function passRequest<T>(path: string, method = "GET", body?: unknown): Promise<T> {
  let response: Response;
  try {
    response = await fetch(`/api/pass/${path}`, { method, credentials: "same-origin", cache: "no-store", signal: AbortSignal.timeout(15000), headers: { "Content-Type": "application/json" }, body: body === undefined ? undefined : JSON.stringify(body) });
  } catch { throw new PassError("Connessione non disponibile. Riprova tra un momento.", 503); }
  const data = await response.json().catch(() => null);
  if (!response.ok) throw new PassError(data?.message ?? "Richiesta non riuscita.", response.status);
  return data as T;
}
