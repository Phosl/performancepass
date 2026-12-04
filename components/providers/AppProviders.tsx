"use client";
import { MemberProvider } from "@/context/MemberContext";
import { CatalogProvider } from "@/context/CatalogContext";
import type { Catalog } from "@/lib/types";
export function AppProviders({ children, catalog }: { children: React.ReactNode; catalog: Catalog }) {
  return <CatalogProvider catalog={catalog}><MemberProvider>{children}</MemberProvider></CatalogProvider>;
}
