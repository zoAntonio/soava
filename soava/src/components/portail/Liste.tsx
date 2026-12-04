"use client";

import Link from "next/link";
import { ArrowRight } from "lucide-react";
import { nomTransporteur, tx, type Colis } from "@/lib/colis";
import type { DemandePage } from "@/lib/pagination";
import { useColisPagines, useCompte, useLang, type Criteres } from "./store";
import { Badge, carte } from "./ui";

/** Une page des colis du client connecté. */
export function useMesColis(demande: Omit<Criteres, "client"> & DemandePage = {}) {
  // La garde `Portail` garantit un compte ; "—" évite qu'un nom vide retire le filtre.
  const client = useCompte()?.nom ?? "—";
  return useColisPagines({ ...demande, client });
}

export function CarteColis({ colis: c }: { colis: Colis }) {
  const lang = useLang();
  return (
    <Link href={`/suivi/${c.code}`} className={`${carte} flex items-center justify-between gap-3 !p-4 hover:border-navy`}>
      <span>
        <span className="block font-mono font-semibold text-navy">{c.code}</span>
        <span className="block text-sm text-body">
          {tx(c.contenu, lang)} · {nomTransporteur(c.transporteur, lang) || c.collecte} → {c.destination}
        </span>
        <span className="mt-2 block">
          <Badge statut={c.statut} />
        </span>
      </span>
      <ArrowRight className="h-5 w-5 shrink-0 text-navy" aria-hidden />
    </Link>
  );
}
