"use client";

import { useState } from "react";
import { Portail } from "@/components/portail/Coquille";
import { CarteColis, useMesColis } from "@/components/portail/Liste";
import { Pagination } from "@/components/portail/Pagination";
import { useT } from "@/components/portail/textes";
import { carte, titrePage } from "@/components/portail/ui";
import { ORDRE, type Statut } from "@/lib/colis";

const EN_COURS = ORDRE.filter((s) => s !== "LIVRE");
const LIVRES: Statut[] = ["LIVRE"];

function Groupe({ titre, statuts }: { titre: string; statuts: Statut[] }) {
  const [page, setPage] = useState(1);
  const resultat = useMesColis({ statuts, page });
  if (resultat.total === 0) return null;
  return (
    <section>
      <h2 className="text-sm font-semibold uppercase tracking-wider text-body">
        {titre} ({resultat.total})
      </h2>
      <ul className="mt-3 grid gap-3 xl:grid-cols-2">
        {resultat.elements.map((c) => (
          <li key={c.code}>
            <CarteColis colis={c} />
          </li>
        ))}
      </ul>
      <Pagination {...resultat} onPage={setPage} />
    </section>
  );
}

function MesColis() {
  const t = useT();
  const { total } = useMesColis({ taille: 1 });
  return (
    <div className="space-y-8">
      <h1 className={titrePage}>{t.mesColis.titre}</h1>
      {total === 0 && <p className={`${carte} text-body`}>{t.mesColis.aucun}</p>}
      <Groupe titre={t.mesColis.enCours} statuts={EN_COURS} />
      <Groupe titre={t.mesColis.livres} statuts={LIVRES} />
    </div>
  );
}

export default function Page() {
  return (
    <Portail pour="client">
      <MesColis />
    </Portail>
  );
}
