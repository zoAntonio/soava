"use client";

import { useState } from "react";
import Link from "next/link";
import { STATUTS, formatDate, tx } from "@/portail/colis";
import { Pagination } from "./Pagination";
import { useActivite, useLang } from "./store";

/** Activité de plusieurs colis, page par page. */
export function Activite({ client, avecInternes }: { client?: string; avecInternes?: boolean }) {
  const lang = useLang();
  const [page, setPage] = useState(1);
  const resultat = useActivite({ client, avecInternes, page });

  return (
    <>
      <ol className="divide-y divide-line">
        {resultat.elements.map((e, i) => (
          <li key={`${e.code}-${e.date}-${i}`} className="py-3 first:pt-0 last:pb-0">
            <p className="text-sm text-navy">
              <Link href={`/suivi/${e.code}`} className="font-mono font-semibold underline-offset-4 hover:underline">
                {e.code}
              </Link>{" "}
              · {STATUTS[e.statut].label[lang]}
            </p>
            <time dateTime={e.date} className="text-xs text-body">
              {formatDate(e.date, lang)}
            </time>
            {e.note && <p className="mt-1 text-sm text-body">{tx(e.note, lang)}</p>}
          </li>
        ))}
      </ol>
      <Pagination {...resultat} onPage={setPage} />
    </>
  );
}
