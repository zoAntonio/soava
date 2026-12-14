"use client";

import { Loader2 } from "lucide-react";
import { useEffect, useState } from "react";
import { Heading } from "@/components/ui/Sections";
import type { Dict } from "@/lib/i18n";

const PAUSE = 3000;
const ESSAIS = 15; // environ 45 s

/** Page de retour de Stripe : ne dit « payé » que si le backend a réellement reçu le paiement. */
export function PaiementEtat({ t, numero, sessionId }: { t: Dict["paiement"]; numero: string; sessionId?: string }) {
  const [etat, setEtat] = useState<"verif" | "paye" | "attente">(numero ? "verif" : "attente");

  useEffect(() => {
    if (!numero) return;
    let stop = false;
    (async () => {
      for (let i = 0; i < ESSAIS && !stop; i++) {
        const r = await fetch("/api/paiement", { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ reference: numero, session_id: sessionId }) })
          .then((x) => (x.ok ? x.json() : null))
          .catch(() => null);
        if (r?.paye) return setEtat("paye");
        await new Promise((ok) => setTimeout(ok, PAUSE));
      }
      if (!stop) setEtat("attente");
    })();
    return () => {
      stop = true;
    };
  }, [numero, sessionId]);

  const titre = { verif: t.verifTitre, paye: t.merciTitre, attente: t.attenteTitre }[etat];
  const texte = { verif: t.verifTexte, paye: t.merciTexte, attente: t.attenteTexte }[etat].replace("{numero}", numero).replace("  ", " ");
  return (
    <>
      <Heading as="h1" className="!text-[2.6rem] sm:!text-6xl" aria-live="polite">{titre}</Heading>
      <p className="mt-5 flex max-w-xl items-start gap-3 text-lg text-navy" role="status">
        {etat === "verif" && <Loader2 className="mt-1 h-5 w-5 shrink-0 animate-spin" aria-hidden />}
        {texte}
      </p>
    </>
  );
}
