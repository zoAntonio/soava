"use client";

import { useState } from "react";
import Link from "next/link";
import { ArrowLeft, Check, ClipboardCheck, MapPin, PackageSearch, Truck, Warehouse } from "lucide-react";
import { ETAPES, STATUTS, formatDate, nomTransporteur, tx } from "@/portail/colis";
import { paginer } from "@/lib/pagination";
import { Portail } from "./Coquille";
import { Pagination } from "./Pagination";
import { useColisParCode, useCompte, useLang } from "./store";
import { useT } from "./textes";
import { Badge, boutonSecondaire, carte } from "./ui";

export function Progression({ etape }: { etape: number }) {
  const t = useT();
  const etapes = ETAPES[useLang()];
  const livre = etape === etapes.length - 1;
  return (
    <ol className="flex flex-col gap-4 sm:flex-row sm:gap-0">
      {etapes.map((nom, i) => {
        const fait = i < etape || livre;
        const actif = i === etape && !livre;
        return (
          <li key={nom} aria-current={i === etape ? "step" : undefined} className="relative flex items-center gap-3 sm:flex-1 sm:flex-col sm:gap-2 sm:text-center">
            {i > 0 && <span aria-hidden className={`absolute right-1/2 top-4 hidden h-1 w-full sm:block ${i <= etape ? "bg-brand-green" : "bg-line"}`} />}
            <span
              className={`relative z-10 grid h-9 w-9 shrink-0 place-items-center rounded-full text-sm font-bold ${
                fait ? "bg-cta text-white" : actif ? "bg-navy text-white ring-4 ring-navy/20" : "border-2 border-line bg-white text-body"
              }`}
            >
              {fait ? <Check className="h-5 w-5" aria-label={t.suivi.termine} /> : i + 1}
            </span>
            <span className={`text-sm ${i <= etape ? "font-semibold text-navy" : "text-body"}`}>{nom}</span>
          </li>
        );
      })}
    </ol>
  );
}

function Detail({ code }: { code: string }) {
  const t = useT();
  const lang = useLang();
  const compte = useCompte();
  const admin = compte?.role === "admin";
  const [page, setPage] = useState(1);
  // Un client ne voit que ses propres colis ; l'équipe admin voit tout.
  const trouve = useColisParCode(code);
  const c = trouve && (admin || trouve.client === compte?.nom) ? trouve : undefined;
  const retour = (
    <Link href={admin ? "/admin/colis" : "/suivi"} className={boutonSecondaire}>
      <ArrowLeft className="h-4 w-4" aria-hidden />
      {admin ? t.nav.colis : t.suivi.retour}
    </Link>
  );

  if (!c)
    return (
      <div className={`${carte} mx-auto max-w-md text-center`}>
        <PackageSearch className="mx-auto h-10 w-10 text-body" aria-hidden />
        <h1 className="mt-3 text-xl font-bold text-navy">{t.suivi.introuvable}</h1>
        <p className="mt-2 text-sm text-body">
          {t.suivi.aucunNumero} <strong className="font-mono">{code}</strong>. {t.suivi.verifiez}
        </p>
        <div className="mt-5">{retour}</div>
      </div>
    );

  const infos = [
    { icone: Warehouse, titre: t.suivi.collecte, valeur: `${c.collecte}, Canada` },
    { icone: MapPin, titre: t.suivi.destination, valeur: `${c.destination}, Madagascar` },
    { icone: Truck, titre: t.suivi.transporteur, valeur: nomTransporteur(c.transporteur, lang) || t.suivi.pasTransporteur },
    { icone: ClipboardCheck, titre: t.suivi.note, valeur: tx(c.noteVerification, lang) || t.suivi.pasVerifie },
  ];
  // Les notes internes ne sont jamais montrées au client.
  const historique = paginer(c.evenements.filter((e) => !e.interne).reverse(), { page });

  return (
    <div className="space-y-6">
      {retour}
      <section className={carte}>
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h1 className="font-mono text-2xl font-bold text-navy">{c.code}</h1>
            <p className="text-sm text-body">{tx(c.contenu, lang)}</p>
          </div>
          <Badge statut={c.statut} />
        </div>
        <div className="mt-8">
          <Progression etape={STATUTS[c.statut].etape} />
        </div>
      </section>

      <div className="grid gap-6 lg:grid-cols-[1fr_1.4fr] lg:items-start">
        <section className={carte}>
          <h2 className="font-bold text-navy">{t.suivi.informations}</h2>
          <dl className="mt-4 space-y-4">
            {infos.map(({ icone: Icone, titre, valeur }) => (
              <div key={titre} className="flex gap-3">
                <Icone className="mt-0.5 h-5 w-5 shrink-0 text-green-ink" aria-hidden />
                <div>
                  <dt className="text-xs font-semibold uppercase tracking-wider text-body">{titre}</dt>
                  <dd className="text-navy">{valeur}</dd>
                </div>
              </div>
            ))}
          </dl>
        </section>

        <section className={carte}>
          <h2 className="font-bold text-navy">{t.suivi.historique}</h2>
          <ol className="mt-4 border-l-2 border-line">
            {historique.elements.map((e, i) => (
              <li key={`${e.date}-${i}`} className="relative pb-6 pl-6 last:pb-0">
                <span aria-hidden className={`absolute -left-[7px] top-1.5 h-3 w-3 rounded-full ${historique.page === 1 && i === 0 ? "bg-cta ring-4 ring-cta/20" : "bg-mist"}`} />
                <p className="font-semibold text-navy">{STATUTS[e.statut].label[lang]}</p>
                <time dateTime={e.date} className="text-xs text-body">
                  {formatDate(e.date, lang)}
                </time>
                {e.note && <p className="mt-1 text-sm text-body">{tx(e.note, lang)}</p>}
              </li>
            ))}
          </ol>
          <Pagination {...historique} onPage={setPage} />
        </section>
      </div>
    </div>
  );
}

export default function Suivi({ code }: { code: string }) {
  return (
    <Portail>
      <Detail key={code} code={code} />
    </Portail>
  );
}
