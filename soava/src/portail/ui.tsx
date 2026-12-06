"use client";

import { useEffect, useRef, useState } from "react";
import Image from "next/image";
import { Lock, X } from "lucide-react";
import LangSync from "@/components/ui/LangSync";
import { LOGO_COULEUR } from "@/lib/brand";
import { STATUTS, trouverCompte, type Compte, type Statut } from "@/portail/colis";
import { Pagination } from "./Pagination";
import { setLang, setSession, useComptesPagines, useLang } from "./store";
import { useT } from "./textes";

export const champ = "w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-navy placeholder:text-body/60";
export const bouton =
  "inline-flex items-center justify-center gap-2 rounded-full bg-cta px-5 py-2.5 text-sm font-semibold text-white hover:bg-cta/90 disabled:cursor-not-allowed disabled:opacity-40";
export const boutonSecondaire =
  "inline-flex items-center justify-center gap-2 rounded-full border border-navy/25 bg-white px-4 py-2 text-sm font-semibold text-navy hover:border-navy";
export const carte = "rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6";
export const titrePage = "text-2xl font-bold text-navy sm:text-3xl";

export function Badge({ statut }: { statut: Statut }) {
  const lang = useLang();
  const s = STATUTS[statut];
  return <span className={`inline-block rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset ${s.ton}`}>{s.label[lang]}</span>;
}

export function ChoixLangue() {
  const lang = useLang();
  const t = useT();
  return (
    <div role="group" aria-label={t.langue} className="inline-flex gap-1 rounded-full border border-line bg-white p-1">
      {(["fr", "en"] as const).map((l) => (
        <button
          key={l}
          type="button"
          lang={l}
          aria-pressed={lang === l}
          onClick={() => setLang(l)}
          className={`rounded-full px-3 py-1 text-xs font-bold ${lang === l ? "bg-navy text-white" : "text-navy"}`}
        >
          {l.toUpperCase()}
        </button>
      ))}
    </div>
  );
}

export function Modale({ titre, onClose, children }: { titre: string; onClose: () => void; children: React.ReactNode }) {
  const t = useT();
  const ref = useRef<HTMLDialogElement>(null);
  useEffect(() => {
    const d = ref.current;
    d?.showModal();
    return () => d?.close();
  }, []);
  return (
    <dialog
      ref={ref}
      onCancel={(e) => {
        e.preventDefault();
        onClose();
      }}
      aria-label={titre}
      className="m-auto max-h-[90dvh] w-[min(32rem,calc(100%-1.5rem))] overflow-y-auto rounded-2xl bg-white p-5 text-navy shadow-xl backdrop:bg-navy/60 sm:p-6"
    >
      <div className="mb-5 flex items-start justify-between gap-4">
        <h2 className="text-lg font-bold">{titre}</h2>
        <button type="button" onClick={onClose} aria-label={t.form.fermer} className="rounded-full p-1 hover:bg-tint">
          <X className="h-5 w-5" aria-hidden />
        </button>
      </div>
      {children}
    </dialog>
  );
}

export function Connexion({ onConnecte }: { onConnecte?: (c: Compte) => void }) {
  const t = useT();
  const lang = useLang();
  const [courriel, setCourriel] = useState("");
  const [motDePasse, setMotDePasse] = useState("");
  const [erreur, setErreur] = useState(false);
  const [page, setPage] = useState(1);
  const demo = useComptesPagines({ page });

  return (
    <main className="grid min-h-screen flex-1 place-items-center bg-tint px-4 py-10">
      <LangSync lang={lang} />
      <div className={`${carte} w-full max-w-md`}>
        <div className="flex justify-end">
          <ChoixLangue />
        </div>
        <Image {...LOGO_COULEUR} alt="SOAVA Global Logistics Inc." sizes="180px" className="mx-auto mt-3 h-12 w-auto" />
        <h1 className="mt-6 text-center text-2xl font-bold text-navy">{t.connexion.titre}</h1>
        <p className="mt-1 text-center text-sm text-body">{t.connexion.sousTitre}</p>

        <form
          className="mt-6 space-y-4"
          onSubmit={(e) => {
            e.preventDefault();
            const compte = trouverCompte(courriel, motDePasse);
            if (!compte) return setErreur(true);
            // La page peut rester en mémoire après navigation : on vide le formulaire.
            setCourriel("");
            setMotDePasse("");
            setErreur(false);
            setSession(compte.courriel);
            onConnecte?.(compte);
          }}
        >
          <label className="block text-sm font-semibold text-navy">
            {t.connexion.courriel}
            <input type="email" required autoComplete="username" value={courriel} onChange={(e) => setCourriel(e.target.value)} className={`${champ} mt-1 font-normal`} />
          </label>
          <label className="block text-sm font-semibold text-navy">
            {t.connexion.motDePasse}
            <input type="password" required autoComplete="current-password" value={motDePasse} onChange={(e) => setMotDePasse(e.target.value)} className={`${champ} mt-1 font-normal`} />
          </label>
          {erreur && (
            <p role="alert" className="rounded-lg bg-red-50 px-3 py-2 text-sm font-semibold text-red-700">
              {t.connexion.erreur}
            </p>
          )}
          <button type="submit" className={`${bouton} w-full py-3`}>
            <Lock className="h-4 w-4" aria-hidden />
            {t.connexion.valider}
          </button>
        </form>

        <div className="mt-6 border-t border-line pt-4">
          <p className="text-xs font-semibold text-body">{t.connexion.demo}</p>
          <ul className="mt-2 space-y-1">
            {demo.elements.map((c) => (
              <li key={c.courriel}>
                <button
                  type="button"
                  onClick={() => {
                    setCourriel(c.courriel);
                    setMotDePasse(c.motDePasse);
                    setErreur(false);
                  }}
                  className="flex w-full justify-between gap-3 rounded-lg px-2 py-1.5 text-left text-sm text-navy hover:bg-tint"
                >
                  <span>{c.courriel}</span>
                  <span className="text-body">{c.role === "admin" ? t.connexion.admin : t.connexion.client}</span>
                </button>
              </li>
            ))}
          </ul>
          <Pagination {...demo} onPage={setPage} />
          <p className="mt-3 text-center text-xs text-body">{t.connexion.avertissement}</p>
        </div>
      </div>
    </main>
  );
}
