import { isIP } from "node:net";

/** Trust only Vercel's overwritten header, and only inside the Vercel runtime. */
export function trustedClientIP(headers: Pick<Headers, "get">, onVercel: boolean): string {
  if (!onVercel) return "local-shared";
  const ip = headers.get("x-vercel-forwarded-for")?.trim() ?? "";
  return isIP(ip) ? ip : "unknown-shared";
}
