import test from "node:test";
import assert from "node:assert/strict";
import { trustedClientIP } from "../lib/client-ip";

test("rate limiting trusts only the Vercel runtime and its single validated IP", () => {
  const headers = new Headers({ "x-vercel-forwarded-for": "203.0.113.4", "x-forwarded-for": "198.51.100.1" });
  assert.equal(trustedClientIP(headers, false), "local-shared");
  assert.equal(trustedClientIP(headers, true), "203.0.113.4");
  headers.set("x-vercel-forwarded-for", "2001:db8::1");
  assert.equal(trustedClientIP(headers, true), "2001:db8::1");
  headers.set("x-vercel-forwarded-for", "203.0.113.4, 198.51.100.1");
  assert.equal(trustedClientIP(headers, true), "unknown-shared");
  headers.delete("x-vercel-forwarded-for");
  assert.equal(trustedClientIP(headers, true), "unknown-shared");
});
