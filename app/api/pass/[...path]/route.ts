import { randomBytes, createHash } from "node:crypto";
import { cookies } from "next/headers";
import { NextRequest, NextResponse } from "next/server";
import { BackendError, wordpress } from "@/lib/wordpress";
import type { MemberProfile } from "@/lib/types";

export const runtime = "nodejs";
const secure = process.env.APP_ORIGIN?.startsWith("https://") ?? false;
const sessionName = secure ? "__Host-pp_session" : "pp_session";
const challengeName = secure ? "__Host-pp_challenge" : "pp_challenge";
const cookieOptions = { httpOnly: true, secure, sameSite: "lax" as const, path: "/" };
const headers = { "Cache-Control": "private, no-store", "Referrer-Policy": "no-referrer" };
const digest = (value: string) => createHash("sha256").update(value).digest("hex");

async function jsonBody(request: NextRequest): Promise<Record<string, unknown>> {
  if (!request.headers.get("content-type")?.startsWith("application/json")) throw new BackendError("Formato non valido.", 415);
  const reader = request.body?.getReader();
  if (!reader) throw new BackendError("Dati mancanti.", 400);
  let size = 0;
  const chunks: Uint8Array[] = [];
  while (true) {
    const chunk = await reader.read();
    if (chunk.done) break;
    size += chunk.value.byteLength;
    if (size > 8192) { await reader.cancel(); throw new BackendError("Richiesta troppo grande.", 413); }
    chunks.push(chunk.value);
  }
  try {
    const value = JSON.parse(Buffer.concat(chunks).toString());
    if (!value || Array.isArray(value) || typeof value !== "object") throw new Error();
    return value;
  } catch { throw new BackendError("Dati non validi.", 400); }
}

async function handle(request: NextRequest, context: { params: Promise<{ path: string[] }> }) {
  try {
    const path = (await context.params).path.join("/");
    const method = request.method;
    const allowed = method === "GET" ? /^(me|content\/[a-z0-9-]+|benefits\/[0-9]+\/redeem)$/ : method === "PATCH" ? /^me$/ : /^auth\/(request|verify|logout)$/;
    if (!allowed.test(path)) throw new BackendError("Percorso non trovato.", 404);
    if (method !== "GET" && request.headers.get("origin") !== process.env.APP_ORIGIN) throw new BackendError("Origine della richiesta non consentita.", 403);
    const jar = await cookies();
    const session = jar.get(sessionName)?.value;
    let body = method === "GET" ? undefined : await jsonBody(request);
    if (path === "auth/request") {
      const challenge = randomBytes(32).toString("hex");
      const data = await wordpress(path, { method, body: { ...body, challenge: digest(challenge) } });
      const response = NextResponse.json(data, { headers });
      response.cookies.set(challengeName, challenge, { ...cookieOptions, maxAge: 1200 });
      return response;
    }
    if (path === "auth/verify") {
      const challenge = jar.get(challengeName)?.value;
      if (!challenge) throw new BackendError("Apri il link nello stesso browser dell’iscrizione oppure richiedine uno nuovo.", 400);
      body = { token: body?.token, challenge: digest(challenge) };
      const data = await wordpress<{ profile: MemberProfile; session: string; expires: number }>(path, { method, body });
      const response = NextResponse.json({ profile: data.profile }, { headers });
      response.cookies.set(sessionName, data.session, { ...cookieOptions, expires: new Date(data.expires * 1000) });
      response.cookies.set(challengeName, "", { ...cookieOptions, maxAge: 0 });
      return response;
    }
    const data = await wordpress(path, { method, body, session });
    const response = NextResponse.json(data, { headers });
    if (path === "auth/logout") response.cookies.set(sessionName, "", { ...cookieOptions, maxAge: 0 });
    return response;
  } catch (error) {
    const known = error instanceof BackendError;
    return NextResponse.json({ message: known ? error.message : "Servizio temporaneamente non disponibile." }, { status: known ? error.status : 503, headers });
  }
}
export { handle as GET, handle as POST, handle as PATCH };
