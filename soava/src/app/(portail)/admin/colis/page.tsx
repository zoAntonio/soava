"use client";

import { Suspense, useState } from "react";
import Link from "next/link";
import { Eye, Pencil, Plus, RotateCcw } from "lucide-react";
import { ORDRE, STATUTS, formatDate, nomTransporteur, tx, type Colis, type Statut } from "@/lib/colis";
import { MiseAJour, NouveauColis } from "@/components/portail/Formulaires";
import { reinitialiserColis, useColisPagines, useColisParCode, useLang } from "@/components/portail/store";
import { Pagination } from "@/components/portail/Pagination";
import { Portail } from "@/components/portail/Coquille";
import { useT } from "@/components/portail/textes";
import { Badge, bouton, boutonSecondaire, carte, champ, titrePage } from "@/components/portail/ui";

type Filtre = Statut | "TOUS";

function Tableau({ filtreInitial, rechercheInitiale }: { filtreInitial: Filtre; rechercheInitiale: string }) {
  const t = useT();
  const lang = useLang();
  const [recherche, setRecherche] = useState(rechercheInitiale);
  const [filtre, setFiltre] = useState<Filtre>(filtreInitial);
  const [edition, setEdition] = useState<string | null>(null);
  const [creation, setCreation] = useState(false);
  const [message, setMessage] = useState("");
  const [page, setPage] = useState(1);

  const resultat = useColisPagines({ statuts: filtre === "TOUS" ? undefined : [filtre], recherche, page });
  const enEdition = useColisParCode(edition);
  const dernier = (c: Colis) => formatDate(c.evenements[c.evenements.length - 1].date, lang);

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className={titrePage}>{t.admin.gestion}</h1>
        <button type="button" className={bouton} onClick={() => setCreation(true)}>
          <Plus className="h-4 w-4" aria-hidden />
          {t.admin.nouveau}
        </button>
      </div>

      <div className="flex flex-col gap-3 sm:flex-row">
        <input
          type="search"
          value={recherche}
          onChange={(e) => {
            setRecherche(e.target.value);
            setPage(1);
          }}
          aria-label={t.admin.rechercheAria}
          placeholder={t.admin.recherche}
          className={champ}
        />
        <select value={filtre} onChange={(e) => {
          setFiltre(e.target.value as Filtre);
          setPage(1);
        }} aria-label={t.admin.filtreAria} className={`${champ} sm:w-72`}>
          <option value="TOUS">{t.admin.tousStatuts}</option>
          {ORDRE.map((s) => (
            <option key={s} value={s}>
              {STATUTS[s].label[lang]}
            </option>
          ))}
        </select>
      </div>

      <p role="status" className={message ? "rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800" : "sr-only"}>
        {message}
      </p>

      <ul className="space-y-3">
        {resultat.elements.map((c) => (
          <li key={c.code} className={`${carte} !p-4 md:grid md:grid-cols-[1.4fr_1fr_1fr_auto] md:items-center md:gap-4`}>
            <div>
              <p className="font-mono font-semibold text-navy">{c.code}</p>
              <p className="text-sm text-body">
                {c.client} · {tx(c.contenu, lang)}
              </p>
            </div>
            <div className="mt-2 text-sm text-body md:mt-0">
              <p>
                {c.collecte} → {c.destination}
              </p>
              <p>{nomTransporteur(c.transporteur, lang) || t.admin.sansTransporteur}</p>
            </div>
            <div className="mt-2 md:mt-0">
              <Badge statut={c.statut} />
              <p className="mt-1 text-xs text-body">{dernier(c)}</p>
            </div>
            <div className="mt-3 flex gap-2 md:mt-0">
              <button type="button" className={boutonSecondaire} onClick={() => setEdition(c.code)}>
                <Pencil className="h-4 w-4" aria-hidden />
                {t.admin.maj}
              </button>
              <Link href={`/suivi/${c.code}`} className={boutonSecondaire} aria-label={`${t.admin.voir} ${c.code}`}>
                <Eye className="h-4 w-4" aria-hidden />
              </Link>
            </div>
          </li>
        ))}
        {resultat.total === 0 && <li className={`${carte} text-center text-body`}>{t.admin.aucun}</li>}
      </ul>

      <Pagination {...resultat} onPage={setPage} />

      <button
        type="button"
        className="inline-flex items-center gap-2 text-sm text-body underline underline-offset-4"
        onClick={() => {
          reinitialiserColis();
          setMessage(t.admin.reinitialise);
        }}
      >
        <RotateCcw className="h-4 w-4" aria-hidden />
        {t.admin.reinitialiser}
      </button>

      {enEdition && (
        <MiseAJour
          colis={enEdition}
          onClose={() => setEdition(null)}
          onFait={(m) => {
            setEdition(null);
            setMessage(m);
          }}
        />
      )}
      {creation && (
        <NouveauColis
          onClose={() => setCreation(false)}
          onFait={(m) => {
            setCreation(false);
            setFiltre("TOUS");
            setRecherche("");
            setPage(1);
            setMessage(m);
          }}
        />
      )}
    </div>
  );
}

export default function Page({ searchParams }: PageProps<"/admin/colis">) {
  return (
    <Portail pour="admin">
      <Suspense fallback={null}>
        {searchParams.then(({ statut, code }) => {
          const filtre = ORDRE.find((s) => s === statut) ?? "TOUS";
          const recherche = typeof code === "string" ? code : "";
          // La clé réinitialise les filtres quand on arrive par un autre lien.
          return <Tableau key={`${filtre}-${recherche}`} filtreInitial={filtre} rechercheInitiale={recherche} />;
        })}
      </Suspense>
    </Portail>
  );
}
