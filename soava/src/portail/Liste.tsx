"use client";

import Link from "next/link";
import { ChevronDown } from "lucide-react";
import { STATUTS, nomTransporteur, tx, type Colis } from "@/portail/colis";
import type { DemandePage } from "@/lib/pagination";
import { useColisPagines, useCompte, useLang, type Criteres } from "./store";
import { Progression } from "./Suivi";
import { useT } from "./textes";
import { Badge, boutonSecondaire, carte } from "./ui";

/** Une page des colis du client connecté. */
export function useMesColis(demande: Omit<Criteres, "client"> & DemandePage = {}) {
  // La garde `Portail` garantit un compte ; "—" évite qu'un nom vide retire le filtre.
  const client = useCompte()?.nom ?? "—";
  return useColisPagines({ ...demande, client });
}

/** Carte qui s'agrandit sur place pour montrer la progression, sans changer d'écran. */
export function CarteColis({ colis: c }: { colis: Colis }) {
  const lang = useLang();
  const t = useT();
  return (
    <details className={`deploiement group ${carte} !p-4 open:border-navy`}>
        <summary className="flex cursor-pointer list-none items-center justify-between gap-3 [&::-webkit-details-marker]:hidden">
        <span>
          <span className="block font-mono font-semibold text-navy">{c.code}</span>
          <span className="block text-sm text-body">
            {tx(c.contenu, lang)} · {nomTransporteur(c.transporteur, lang) || c.collecte} → {c.destination}
          </span>
          <span className="mt-2 block">
            <Badge statut={c.statut} />
          </span>
        </span>
      <ChevronDown className="h-5 w-5 shrink-0 text-navy transition-transform duration-300 group-open:rotate-180" aria-hidden />
      </summary>
      <div className="mt-4 space-y-4 border-t border-line pt-4">
        <Progression etape={STATUTS[c.statut].etape} />
        <Link href={`/suivi/${c.code}`} className={boutonSecondaire}>
          {t.suivi.detail}
        </Link>
      </div>
    </details>
  );
}
