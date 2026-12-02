"use client";

import { useState } from "react";
import Link from "next/link";
import { CircleCheck, Eye, Package, Pencil, Plane, Plus, RotateCcw, ShieldCheck } from "lucide-react";
import { ORDRE, STATUTS, formatDate, type Colis, type Statut } from "@/lib/colis";
import { MiseAJour, NouveauColis } from "@/components/portail/Formulaires";
import { reinitialiserColis, useColis } from "@/components/portail/store";
import { Badge, Portail, bouton, boutonSecondaire, carte, champ } from "@/components/portail/ui";

type Filtre = Statut | "TOUS";

const KPIS = [
  { filtre: "TOUS", titre: "Tous les colis", icone: Package, ton: "text-navy" },
  { filtre: "EN_VERIFICATION", titre: "En vérification", icone: ShieldCheck, ton: "text-orange-600" },
  { filtre: "EN_TRANSIT", titre: "En transit", icone: Plane, ton: "text-blue-600" },
  { filtre: "LIVRE", titre: "Livrés", icone: CircleCheck, ton: "text-green-600" },
] as const;

function Tableau() {
  const liste = useColis();
  const [recherche, setRecherche] = useState("");
  const [filtre, setFiltre] = useState<Filtre>("TOUS");
  const [edition, setEdition] = useState<string | null>(null);
  const [creation, setCreation] = useState(false);
  const [message, setMessage] = useState("");

  const q = recherche.trim().toLowerCase();
  const visibles = liste.filter(
    (c) => (filtre === "TOUS" || c.statut === filtre) && [c.code, c.client, c.contenu, c.destination].some((v) => v.toLowerCase().includes(q)),
  );
  const enEdition = liste.find((c) => c.code === edition);
  const dernier = (c: Colis) => formatDate(c.evenements[c.evenements.length - 1].date);

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <h1 className="text-2xl font-bold text-navy sm:text-3xl">Gestion des colis</h1>
        <button type="button" className={bouton} onClick={() => setCreation(true)}>
          <Plus className="h-4 w-4" aria-hidden />
          Nouveau colis
        </button>
      </div>

      <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
        {KPIS.map(({ filtre: f, titre, icone: Icone, ton }) => (
          <button
            key={f}
            type="button"
            aria-pressed={filtre === f}
            onClick={() => setFiltre(f)}
            className={`${carte} !p-4 text-left hover:border-navy ${filtre === f ? "!border-navy ring-2 ring-navy/20" : ""}`}
          >
            <Icone className={`h-6 w-6 ${ton}`} aria-hidden />
            <span className="mt-2 block text-3xl font-bold text-navy">{f === "TOUS" ? liste.length : liste.filter((c) => c.statut === f).length}</span>
            <span className="text-sm text-body">{titre}</span>
          </button>
        ))}
      </div>

      <div className="flex flex-col gap-3 sm:flex-row">
        <input
          type="search"
          value={recherche}
          onChange={(e) => setRecherche(e.target.value)}
          aria-label="Rechercher un colis"
          placeholder="Rechercher : code, client, contenu, ville…"
          className={champ}
        />
        <select value={filtre} onChange={(e) => setFiltre(e.target.value as Filtre)} aria-label="Filtrer par statut" className={`${champ} sm:w-72`}>
          <option value="TOUS">Tous les statuts</option>
          {ORDRE.map((s) => (
            <option key={s} value={s}>
              {STATUTS[s].label}
            </option>
          ))}
        </select>
      </div>

      <p role="status" className={message ? "rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800" : "sr-only"}>
        {message}
      </p>

      <ul className="space-y-3">
        {visibles.map((c) => (
          <li key={c.code} className={`${carte} !p-4 md:grid md:grid-cols-[1.4fr_1fr_1fr_auto] md:items-center md:gap-4`}>
            <div>
              <p className="font-mono font-semibold text-navy">{c.code}</p>
              <p className="text-sm text-body">
                {c.client} · {c.contenu}
              </p>
            </div>
            <div className="mt-2 text-sm text-body md:mt-0">
              <p>
                {c.collecte} → {c.destination}
              </p>
              <p>{c.transporteur || "Sans transporteur"}</p>
            </div>
            <div className="mt-2 md:mt-0">
              <Badge statut={c.statut} />
              <p className="mt-1 text-xs text-body">{dernier(c)}</p>
            </div>
            <div className="mt-3 flex gap-2 md:mt-0">
              <button type="button" className={boutonSecondaire} onClick={() => setEdition(c.code)}>
                <Pencil className="h-4 w-4" aria-hidden />
                Mettre à jour
              </button>
              <Link href={`/suivi/${c.code}`} className={boutonSecondaire} aria-label={`Voir le suivi client de ${c.code}`}>
                <Eye className="h-4 w-4" aria-hidden />
              </Link>
            </div>
          </li>
        ))}
        {visibles.length === 0 && <li className={`${carte} text-center text-body`}>Aucun colis ne correspond à cette recherche.</li>}
      </ul>

      <button
        type="button"
        className="inline-flex items-center gap-2 text-sm text-body underline underline-offset-4"
        onClick={() => {
          reinitialiserColis();
          setMessage("Données de démonstration réinitialisées.");
        }}
      >
        <RotateCcw className="h-4 w-4" aria-hidden />
        Réinitialiser les données de démonstration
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
            setMessage(m);
          }}
        />
      )}
    </div>
  );
}

export default function Page() {
  return (
    <Portail admin>
      <Tableau />
    </Portail>
  );
}
