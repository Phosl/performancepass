"use client";
import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState } from "react";
import { passRequest, PassError } from "@/lib/pass-client";
import type { MemberProfile } from "@/lib/types";

const anonymous = (): MemberProfile => ({ name: "Atleta", email: "", status: "visitor", membershipState: "anonymous", memberNumber: null, azzurroRequestStatus: "not-requested", favorites: [] });
interface MemberContextValue {
  profile: MemberProfile;
  hydrated: boolean;
  isMember: boolean;
  authenticated: boolean;
  error: string;
  refresh: () => Promise<void>;
  updateName: (name: string) => Promise<void>;
  requestAzzurroVerification: () => Promise<void>;
  toggleFavorite: (id: string) => Promise<void>;
  isFavorite: (id: string) => boolean;
  logout: () => Promise<void>;
}
const MemberContext = createContext<MemberContextValue | null>(null);
export function MemberProvider({ children }: { children: React.ReactNode }) {
  const [profile, setProfile] = useState<MemberProfile>(anonymous);
  const [hydrated, setHydrated] = useState(false);
  const [error, setError] = useState("");
  const revision = useRef(0);
  const mutations = useRef(0);
  const refresh = useCallback(async () => {
    if (mutations.current) return;
    const requestRevision = ++revision.current;
    try {
      const data = await passRequest<{ profile: MemberProfile }>("me");
      if (requestRevision !== revision.current) return;
      setProfile(data.profile); setError("");
    } catch (e) {
      if (requestRevision !== revision.current) return;
      setProfile(anonymous());
      setError(e instanceof PassError && e.status === 401 ? "" : e instanceof Error ? e.message : "Accesso non disponibile.");
    } finally { if (requestRevision === revision.current) setHydrated(true); }
  }, []);
  useEffect(() => {
    void refresh();
    const onFocus = () => { void refresh(); };
    window.addEventListener("focus", onFocus);
    return () => window.removeEventListener("focus", onFocus);
  }, [refresh]);
  const update = useCallback(async (body: object) => {
    const requestRevision = ++revision.current;
    mutations.current++;
    try {
      const data = await passRequest<{ profile: MemberProfile }>("me", "PATCH", body);
      if (requestRevision === revision.current) { setProfile(data.profile); setError(""); }
    } catch (e) {
      if (requestRevision === revision.current && e instanceof PassError && e.status === 401) setProfile(anonymous());
      throw e;
    } finally {
      mutations.current--;
      if (!mutations.current) void refresh();
    }
  }, [refresh]);
  const updateName = useCallback((name: string) => update({ name }), [update]);
  const requestAzzurroVerification = useCallback(() => update({ requestAzzurro: true }), [update]);
  const toggleFavorite = useCallback((id: string) => update({ favoriteId: id, favorite: !profile.favorites.includes(id) }), [update, profile.favorites]);
  const isFavorite = useCallback((id: string) => profile.favorites.includes(id), [profile.favorites]);
  const logout = useCallback(async () => {
    ++revision.current; mutations.current++;
    try { await passRequest("auth/logout", "POST", {}); setProfile(anonymous()); setError(""); }
    finally { mutations.current--; if (!mutations.current) void refresh(); }
  }, [refresh]);
  const value = useMemo(() => ({ profile, hydrated, error, isMember: profile.status === "member", authenticated: !!profile.email, refresh, updateName, requestAzzurroVerification, toggleFavorite, isFavorite, logout }), [profile, hydrated, error, refresh, updateName, requestAzzurroVerification, toggleFavorite, isFavorite, logout]);
  return <MemberContext.Provider value={value}>{children}</MemberContext.Provider>;
}
export function useMember() {
  const value = useContext(MemberContext);
  if (!value) throw new Error("MemberProvider mancante");
  return value;
}
