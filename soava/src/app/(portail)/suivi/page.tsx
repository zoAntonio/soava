"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import { Search } from "lucide-react";
import { Portail } from "@/components/portail/Coquille";
import { CarteColis, useMesColis } from "@/components/portail/Liste";
import { useT } from "@/components/portail/textes";
import { bouton, champ, titrePage } from "@/components/portail/ui";

function Recherche() {
  const t = useT();
  const router = useRouter();
  const { elements: rapides } = useMesColis({ taille: 3 });
  const [code, setCode] = useState("");

  return (
    <div className="mx-auto max-w-2xl">
      <h1 className={titrePage}>{t.recherche.titre}</h1>
      <p className="mt-2 text-body">{t.recherche.texte}</p>

      <form
        className="mt-6 flex flex-col gap-3 sm:flex-row"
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
          aria-label={t.recherche.champ}
          placeholder={t.recherche.exemple}
          className={`${champ} py-3 font-mono uppercase`}
        />
        <button type="submit" className={`${bouton} px-7 py-3`}>
          <Search className="h-4 w-4" aria-hidden />
          {t.recherche.suivre}
        </button>
      </form>

      {rapides.length > 0 && (
        <>
          <h2 className="mt-10 text-sm font-semibold uppercase tracking-wider text-body">{t.recherche.rapides}</h2>
          <ul className="mt-3 space-y-3">
            {rapides.map((c, i) => (
              <li key={c.code} className="elastique" style={{ animationDelay: `${i * 80}ms` }}>
                <CarteColis colis={c} />
              </li>
            ))}
          </ul>
        </>
      )}
    </div>
  );
}

export default function Page() {
  return (
    <Portail pour="client">
      <Recherche />
    </Portail>
  );
}
