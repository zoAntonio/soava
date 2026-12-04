"use client";

import { useState } from "react";
import Link from "next/link";
import { Portail } from "@/components/portail/Coquille";
import { Pagination } from "@/components/portail/Pagination";
import { useColisPagines, useCompteur } from "@/components/portail/store";
import { useT } from "@/components/portail/textes";
import { carte, titrePage } from "@/components/portail/ui";
import { CLIENTS, ORDRE, type Compte } from "@/lib/colis";
import { paginer } from "@/lib/pagination";

const EN_COURS = ORDRE.filter((s) => s !== "LIVRE");

function Fiche({ client }: { client: Compte }) {
  const t = useT();
  const compter = useCompteur();
  const [page, setPage] = useState(1);
  const resultat = useColisPagines({ client: client.nom, page });

  return (
    <li className={`${carte} !p-4`}>
      <p className="font-semibold text-navy">{client.nom}</p>
      <p className="text-sm text-body">
        {client.courriel} · {resultat.total} {t.admin.nbColis} · {compter({ client: client.nom, statuts: EN_COURS })} {t.admin.nbEnCours}
      </p>
      <ul className="mt-3 flex flex-wrap gap-2">
        {resultat.elements.map((c) => (
          <li key={c.code}>
            <Link href={`/admin/colis?code=${c.code}`} className="rounded-full bg-tint px-3 py-1 font-mono text-xs font-semibold text-navy hover:underline">
              {c.code}
            </Link>
          </li>
        ))}
      </ul>
      <Pagination {...resultat} onPage={setPage} />
    </li>
  );
}

function Clients() {
  const t = useT();
  const [page, setPage] = useState(1);
  const resultat = paginer(CLIENTS, { page });

  return (
    <div className="space-y-6">
      <h1 className={titrePage}>{t.admin.clients}</h1>
      <ul className="space-y-3">
        {resultat.elements.map((client) => (
          <Fiche key={client.courriel} client={client} />
        ))}
      </ul>
      <Pagination {...resultat} onPage={setPage} />
    </div>
  );
}

export default function Page() {
  return (
    <Portail pour="admin">
      <Clients />
    </Portail>
  );
}
