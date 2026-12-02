"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ArrowRight, LayoutDashboard, Search } from "lucide-react";
import { setRole, useColis } from "@/components/portail/store";
import { Badge, Portail, bouton, boutonSecondaire, carte, champ } from "@/components/portail/ui";

const EXEMPLES = ["MDG-CA-001", "MDG-CA-002", "MDG-CA-003"];

function Recherche() {
  const router = useRouter();
  const liste = useColis();
  const [code, setCode] = useState("");

  return (
    <div className="mx-auto max-w-2xl">
      <h1 className="text-center text-3xl font-bold text-navy sm:text-4xl">Où est votre colis ?</h1>
      <p className="mt-3 text-center text-body">Saisissez votre numéro de suivi pour voir son parcours du Canada à Madagascar.</p>

      <form
        className="mt-8 flex flex-col gap-3 sm:flex-row"
        onSubmit={(e) => {
          e.preventDefault();
          const c = code.trim().toUpperCase();
          if (c) router.push(`/suivi/${encodeURIComponent(c)}`);
        }}
      >
        <input
          required
          value={code}
          onChange={(e) => setCode(e.target.value)}
          aria-label="Numéro de suivi"
          placeholder="Ex. MDG-CA-001"
          className={`${champ} py-3 font-mono uppercase`}
        />
        <button type="submit" className={`${bouton} px-7 py-3`}>
          <Search className="h-4 w-4" aria-hidden />
          Suivre
        </button>
      </form>

      <h2 className="mt-10 text-sm font-semibold uppercase tracking-wider text-body">Exemples pour la démonstration</h2>
      <ul className="mt-3 space-y-3">
        {liste
          .filter((c) => EXEMPLES.includes(c.code))
          .map((c) => (
            <li key={c.code}>
              <Link href={`/suivi/${c.code}`} className={`${carte} flex items-center justify-between gap-3 !p-4 hover:border-navy`}>
                <span>
                  <span className="block font-mono font-semibold text-navy">{c.code}</span>
                  <span className="block text-sm text-body">
                    {c.contenu} · {c.transporteur || c.collecte} → {c.destination}
                  </span>
                  <span className="mt-2 block">
                    <Badge statut={c.statut} />
                  </span>
                </span>
                <ArrowRight className="h-5 w-5 shrink-0 text-navy" aria-hidden />
              </Link>
            </li>
          ))}
      </ul>

      <div className="mt-8 text-center">
        <button
          type="button"
          className={boutonSecondaire}
          onClick={() => {
            setRole("admin");
            router.push("/admin");
          }}
        >
          <LayoutDashboard className="h-4 w-4" aria-hidden />
          Démo : voir l&apos;interface admin
        </button>
      </div>
    </div>
  );
}

export default function Page() {
  return (
    <Portail>
      <Recherche />
    </Portail>
  );
}
