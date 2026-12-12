"use client";

import { useEffect, useRef, useState } from "react";
import { CalendarCheck, Camera, CreditCard, Loader2, MapPin, PackageCheck, Plane, Wallet } from "lucide-react";
import { dict, type Lang } from "@/lib/i18n";
import PhotosColis from "@/components/site/PhotosColis";

type Colis = { reference: string; statut: string; date_ramassage: string | null; historique: { statut: string; date: string }[] };

// Même ordre que Devis::STATUTS côté serveur ; « annule » est hors parcours.
const ETAPES = [
  ["en_attente_paiement", Wallet],
  ["paye", CreditCard],
  ["photos_recues", Camera],
  ["ramassage_planifie", CalendarCheck],
  ["ramasse", PackageCheck],
  ["en_transit", Plane],
  ["arrive", MapPin],
] as const;

export default function Suivi({ lang }: { lang: Lang }) {
  const t = dict[lang].suivi;
  const [colis, setColis] = useState<Colis | null>(null);
  const [message, setMessage] = useState("");
  const [recherche, setRecherche] = useState(false);
  const champNumero = useRef<HTMLInputElement>(null);
  const champCourriel = useRef<HTMLInputElement>(null);

  // Le lien du bordereau (courriel) apporte le numéro : lu ici, dans le navigateur, pour que la page reste statique.
  useEffect(() => {
    const numero = new URLSearchParams(window.location.search).get("numero");
    if (numero && champNumero.current && /^SV-[A-Z0-9]{8}$/.test(numero)) {
      champNumero.current.value = numero;
      champCourriel.current?.focus();
    }
  }, []);
  // Gardés pour déposer les photos et rafraîchir l'état sans tout retaper.
  const [saisie, setSaisie] = useState<{ reference: string; courriel: string } | null>(null);

  const chercher = async (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    if (recherche) return;
    lancer(Object.fromEntries(new FormData(e.currentTarget)) as { reference: string; courriel: string });
  };

  const lancer = async (saisie: { reference: string; courriel: string }) => {
    setSaisie(saisie);
    setRecherche(true);
    setMessage("");
    setColis(null);
    const r = await fetch("/api/suivi", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(saisie),
    }).catch(() => null);
    setRecherche(false);
    if (!r?.ok) return setMessage(r?.status === 404 ? t.introuvable : t.erreur);
    setColis(await r.json());
  };

  const date = new Intl.DateTimeFormat(lang === "fr" ? "fr-CA" : "en-CA", { dateStyle: "long", timeStyle: "short" });
  // « 2026-12-20 » sans heure : lue en UTC pour ne pas reculer d'un jour selon le fuseau.
  const jour = (iso: string) => new Intl.DateTimeFormat(lang === "fr" ? "fr-CA" : "en-CA", { dateStyle: "full", timeZone: "UTC" }).format(new Date(iso));
  const nom = (statut: string) => t.statuts[statut] ?? t.statuts.recu;

  const actuelle = ETAPES.findIndex(([statut]) => statut === colis?.statut);
  const dateEtape = (statut: string) => {
    const evenement = colis?.historique.findLast((h) => h.statut === statut);
    return evenement && date.format(new Date(evenement.date));
  };

  return (
    <div className="max-w-xl">
      <form onSubmit={chercher} className="flex flex-col gap-3">
        <label className="sr-only" htmlFor="reference">{t.champ}</label>
        <input
          id="reference"
          name="reference"
          ref={champNumero}
          required
          maxLength={40}
          placeholder={t.champ}
          className="w-full rounded-full border border-line bg-white px-5 py-3 font-mono uppercase text-navy placeholder:font-sans placeholder:normal-case placeholder:text-body/60"
        />
        <label className="sr-only" htmlFor="courriel">{t.courriel}</label>
        <input
          id="courriel"
          name="courriel"
          ref={champCourriel}
          type="email"
          required
          maxLength={200}
          autoComplete="email"
          placeholder={t.courriel}
          className="w-full rounded-full border border-line bg-white px-5 py-3 text-navy placeholder:text-body/60"
        />
        <button type="submit" disabled={recherche} className="inline-flex shrink-0 items-center justify-center gap-2 rounded-full bg-cta px-6 py-3 text-sm font-semibold text-white hover:bg-cta/90">
          {recherche && <Loader2 aria-hidden className="h-4 w-4 animate-spin" />}
          {t.bouton}
        </button>
      </form>

      <div aria-live="polite">
        {message && <p className="mt-4 font-semibold text-brand-red">{message}</p>}
        {colis && (
          <div className="fondu-entrant mt-8 rounded-2xl border border-line bg-white p-5 sm:p-8">
            <p className="font-mono text-sm text-body">{colis.reference}</p>
            <p className="mt-1 text-2xl font-medium text-navy">{nom(colis.statut)}</p>
            {t.details[colis.statut] && <p className="mt-2 text-body">{t.details[colis.statut].replace("{date}", colis.date_ramassage ? jour(colis.date_ramassage) : "")}</p>}
            {colis.statut === "paye" && saisie && (
              <PhotosColis t={dict[lang].devis} reference={colis.reference} courriel={saisie.courriel} onEnvoyees={() => lancer(saisie)} />
            )}
            {actuelle >= 0 && (
              <>
                <h2 className="mt-6 text-sm font-semibold uppercase tracking-wider text-body">{t.etapes}</h2>
                <ol className="mt-4">
                  {ETAPES.map(([statut, Icone], i) => (
                    <li key={statut} aria-current={i === actuelle ? "step" : undefined} className="elastique flex gap-4" style={{ animationDelay: `${i * 50}ms` }}>
                      <div className="flex flex-col items-center">
                        <span className={`flex h-11 w-11 shrink-0 items-center justify-center rounded-full border ${i <= actuelle ? "border-cta bg-cta text-white" : "border-line bg-white text-body/50"} ${i === actuelle ? "ring-4 ring-cta/25" : ""}`}>
                          <Icone aria-hidden className="h-5 w-5" />
                        </span>
                        {i < ETAPES.length - 1 && <span aria-hidden className={`my-1 w-0.5 grow ${i < actuelle ? "bg-cta" : "bg-line"}`} />}
                      </div>
                      <div className="min-h-16 pb-3 pt-2.5">
                        <p className={i <= actuelle ? "font-semibold text-navy" : "text-body/60"}>{nom(statut)}</p>
                        {i <= actuelle && <p className="text-sm text-body">{dateEtape(statut)}</p>}
                      </div>
                    </li>
                  ))}
                </ol>
              </>
            )}
          </div>
        )}
      </div>
    </div>
  );
}
