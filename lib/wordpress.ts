import "server-only";
import { cache } from "react";
import { headers } from "next/headers";
import { trustedClientIP } from "./client-ip";
import type { Catalog } from "./types";

export class BackendError extends Error {
  constructor(message: string, public status: number) { super(message); }
}

export async function wordpress<T>(path: string, options: { method?: string; body?: unknown; session?: string } = {}): Promise<T> {
  const base = process.env.WORDPRESS_API_URL;
  const key = process.env.WORDPRESS_BRIDGE_KEY;
  if (!base || !key) throw new BackendError("Collegamento a WordPress non configurato.", 503);
  const clientIP = trustedClientIP(await headers(), process.env.VERCEL === "1");
  let response: Response;
  try {
    response = await fetch(`${base.replace(/\/$/, "")}/${path}`, {
      method: options.method ?? "GET", cache: "no-store", signal: AbortSignal.timeout(10000),
      headers: { "Content-Type": "application/json", "X-PP-Bridge": key, "X-PP-Client-IP": clientIP, ...(options.session ? { "X-PP-Session": options.session } : {}) },
      body: options.body === undefined ? undefined : JSON.stringify(options.body),
    });
  } catch { throw new BackendError("Servizio temporaneamente non raggiungibile. Riprova tra poco.", 503); }
  const data = await response.json().catch(() => null);
  if (!response.ok) throw new BackendError(data?.message ?? "Servizio temporaneamente non disponibile.", response.status);
  if (!data) throw new BackendError("Risposta di WordPress non valida.", 502);
  return data as T;
}

export const loadCatalog = cache(() => wordpress<Catalog>("catalog"));
