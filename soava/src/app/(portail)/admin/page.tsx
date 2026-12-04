"use client";

import { useState } from "react";
import Link from "next/link";
import { CircleCheck, Package, Plane, ShieldCheck } from "lucide-react";
import { Activite } from "@/components/portail/Activite";
import { Portail } from "@/components/portail/Coquille";
import { Pagination } from "@/components/portail/Pagination";
import { useColisPagines, useCompteur, useLang } from "@/components/portail/store";
import { useT } from "@/components/portail/textes";
import { Badge, carte, titrePage } from "@/components/portail/ui";
import { tx, type Statut } from "@/lib/colis";

const KPIS = [
  { filtre: "TOUS", cle: "tous", icone: Package, ton: "text-navy" },
  { filtre: "EN_VERIFICATION", cle: "verification", icone: ShieldCheck, ton: "text-orange-600" },
  { filtre: "EN_TRANSIT", cle: "transit", icone: Plane, ton: "text-blue-600" },
  { filtre: "LIVRE", cle: "livres", icone: CircleCheck, ton: "text-green-600" },
] as const;

const A_TRAITER: Statut[] = ["RECU_CANADA", "EN_VERIFICATION", "PRET_EXPEDITION"];

function ATraiter() {
  const t = useT();
  const lang = useLang();
  const [page, setPage] = useState(1);
  const resultat = useColisPagines({ statuts: A_TRAITER, page });

  return (
    <section className={carte}>
      <h2 className="font-bold text-navy">{t.admin.aTraiter}</h2>
      {resultat.total === 0 && <p className="mt-3 text-sm text-body">{t.admin.rienATraiter}</p>}
      <ul className="mt-3 divide-y divide-line">
        {resultat.elements.map((c) => (
          <li key={c.code} className="flex flex-wrap items-center justify-between gap-2 py-3">
            <Link href={`/admin/colis?code=${c.code}`} className="underline-offset-4 hover:underline">
              <span className="block font-mono font-semibold text-navy">{c.code}</span>
              <span className="block text-sm text-body">
                {c.client} · {tx(c.contenu, lang)}
              </span>
            </Link>
            <Badge statut={c.statut} />
          </li>
        ))}
      </ul>
      <Pagination {...resultat} onPage={setPage} />
    </section>
  );
}

function Tableau() {
  const t = useT();
  const compter = useCompteur();

  return (
    <div className="space-y-6">
      <h1 className={titrePage}>{t.admin.tableau}</h1>

      <div className="grid grid-cols-2 gap-3 xl:grid-cols-4">
        {KPIS.map(({ filtre, cle, icone: Icone, ton }) => (
          <Link key={filtre} href={`/admin/colis?statut=${filtre}`} className={`${carte} !p-4 hover:border-navy`}>
            <Icone className={`h-6 w-6 ${ton}`} aria-hidden />
            <span className="mt-2 block text-3xl font-bold text-navy">{compter(filtre === "TOUS" ? {} : { statuts: [filtre] })}</span>
            <span className="text-sm text-body">{t.admin[cle]}</span>
          </Link>
        ))}
      </div>

      <div className="grid gap-6 xl:grid-cols-2 xl:items-start">
        <ATraiter />
        <section className={carte}>
          <h2 className="mb-3 font-bold text-navy">{t.admin.activite}</h2>
          <Activite avecInternes />
        </section>
      </div>
    </div>
  );
}

export default function Page() {
  return (
    <Portail pour="admin">
      <Tableau />
    </Portail>
  );
}
