"use client";

import { ChevronLeft, ChevronRight } from "lucide-react";
import type { Pagine } from "@/lib/pagination";
import { useT } from "./textes";
import { boutonSecondaire } from "./ui";

/** Commandes de page. Rien à afficher quand tout tient sur une seule. */
export function Pagination({ page, pages, total, onPage }: Omit<Pagine<unknown>, "elements"> & { onPage: (page: number) => void }) {
  const t = useT();
  if (pages <= 1) return null;
  const classe = `${boutonSecondaire} disabled:cursor-not-allowed disabled:opacity-40`;
  return (
    <nav aria-label={t.pagination.titre} className="mt-4 flex items-center justify-between gap-3">
      <button type="button" className={classe} disabled={page <= 1} onClick={() => onPage(page - 1)} aria-label={t.pagination.precedent}>
        <ChevronLeft className="h-4 w-4" aria-hidden />
        <span className="hidden sm:inline">{t.pagination.precedent}</span>
      </button>
      <p role="status" className="text-sm text-body">
        {t.pagination.page} {page} / {pages} · {total}
      </p>
      <button type="button" className={classe} disabled={page >= pages} onClick={() => onPage(page + 1)} aria-label={t.pagination.suivant}>
        <span className="hidden sm:inline">{t.pagination.suivant}</span>
        <ChevronRight className="h-4 w-4" aria-hidden />
      </button>
    </nav>
  );
}
