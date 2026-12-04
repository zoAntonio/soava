"use client";

import { Activite } from "@/components/portail/Activite";
import { Portail } from "@/components/portail/Coquille";
import { useMesColis } from "@/components/portail/Liste";
import { useCompte } from "@/components/portail/store";
import { useT } from "@/components/portail/textes";
import { carte, titrePage } from "@/components/portail/ui";

function Historique() {
  const t = useT();
  const compte = useCompte();
  const { total } = useMesColis({ taille: 1 });
  return (
    <div className="space-y-6">
      <div>
        <h1 className={titrePage}>{t.historique.titre}</h1>
        <p className="mt-2 text-body">{t.historique.texte}</p>
      </div>
      <section className={carte}>
        {total && compte ? <Activite client={compte.nom} /> : <p className="text-body">{t.mesColis.aucun}</p>}
      </section>
    </div>
  );
}

export default function Page() {
  return (
    <Portail pour="client">
      <Historique />
    </Portail>
  );
}
