"use client";

import { useSyncExternalStore } from "react";
import { COLIS_EXEMPLES, COMPTES, prochainCode, type Colis, type Compte, type Role, type Statut } from "@/portail/colis";
import type { Lang } from "@/lib/i18n";
import { paginer, type DemandePage, type Pagine } from "@/lib/pagination";

// Prototype : tout vit dans le localStorage du navigateur (aucune vraie authentification).

const abonnes = new Set<() => void>();
const memoire = new Map<string, string>(); // secours si le localStorage est bloqué

function lire(cle: string): string | null {
  try {
    return localStorage.getItem(cle) ?? memoire.get(cle) ?? null;
  } catch {
    return memoire.get(cle) ?? null;
  }
}

function ecrire(cle: string, valeur: string | null) {
  if (valeur === null) memoire.delete(cle);
  else memoire.set(cle, valeur);
  try {
    if (valeur === null) localStorage.removeItem(cle);
    else localStorage.setItem(cle, valeur);
  } catch {}
  abonnes.forEach((f) => f());
}

function abonner(f: () => void) {
  abonnes.add(f);
  window.addEventListener("storage", f); // synchronise deux onglets ouverts
  return () => {
    abonnes.delete(f);
    window.removeEventListener("storage", f);
  };
}

const CLE_COLIS = "soava-demo-colis-v2";
const CLE_SESSION = "soava-demo-session";
const CLE_LANGUE = "soava-demo-langue";

let brutLu: string | null = null;
let listeLue: Colis[] = COLIS_EXEMPLES;

function lireColis(): Colis[] {
  const brut = lire(CLE_COLIS);
  if (brut !== brutLu) {
    brutLu = brut;
    try {
      listeLue = brut ? (JSON.parse(brut) as Colis[]) : COLIS_EXEMPLES;
    } catch {
      listeLue = COLIS_EXEMPLES;
    }
  }
  return listeLue;
}

// Lecture : uniquement par page, par code ou en compteurs. `useListe` reste privé.
const useListe = () => useSyncExternalStore(abonner, lireColis, () => COLIS_EXEMPLES);

export type Criteres = { client?: string; statuts?: readonly Statut[]; recherche?: string };

function filtrer(liste: Colis[], { client, statuts, recherche = "" }: Criteres) {
  const q = recherche.trim().toLowerCase();
  return liste.filter(
    (c) =>
      (!client || c.client === client) &&
      (!statuts || statuts.includes(c.statut)) &&
      (!q || [c.code, c.client, c.destination, ...Object.values(typeof c.contenu === "string" ? [c.contenu] : c.contenu)].some((v) => v.toLowerCase().includes(q))),
  );
}

export function useColisPagines({ page, taille, ...criteres }: Criteres & DemandePage = {}): Pagine<Colis> {
  return paginer(filtrer(useListe(), criteres), { page, taille });
}

/** Événements de tous les colis retenus, du plus récent au plus ancien. */
export function useActivite({ client, avecInternes = false, page, taille }: DemandePage & { client?: string; avecInternes?: boolean }) {
  const evenements = filtrer(useListe(), { client })
    .flatMap((c) => c.evenements.map((e) => ({ ...e, code: c.code })))
    .filter((e) => avecInternes || !e.interne)
    .sort((a, b) => b.date.localeCompare(a.date));
  return paginer(evenements, { page, taille });
}

export const useColisParCode = (code: string | null) => useListe().find((c) => c.code === code);

/** Renvoie une fonction qui compte les colis sans les exposer. */
export function useCompteur() {
  const liste = useListe();
  return (criteres: Criteres = {}) => filtrer(liste, criteres).length;
}

export function useComptesPagines({ role, recherche = "", page, taille }: DemandePage & { role?: Role; recherche?: string } = {}): Pagine<Compte> {
  const q = recherche.trim().toLowerCase();
  const retenus = COMPTES.filter((c) => (!role || c.role === role) && (!q || c.nom.toLowerCase().includes(q) || c.courriel.includes(q)));
  return paginer(retenus, { page, taille });
}

// Écriture : une opération par colis.
const enregistrer = (liste: Colis[]) => ecrire(CLE_COLIS, JSON.stringify(liste));

export const modifierColis = (maj: Colis) => enregistrer(lireColis().map((c) => (c.code === maj.code ? maj : c)));

/** Ajoute un colis en tête de liste et renvoie son numéro de suivi. */
export function ajouterColis(sansCode: Omit<Colis, "code">) {
  const liste = lireColis();
  const code = prochainCode(liste);
  enregistrer([{ code, ...sansCode }, ...liste]);
  return code;
}

export const reinitialiserColis = () => ecrire(CLE_COLIS, null);

/** undefined : pas encore connu (rendu serveur) ; null : déconnecté. */
export function useCompte(): Compte | null | undefined {
  const courriel = useSyncExternalStore<string | null | undefined>(abonner, () => lire(CLE_SESSION), () => undefined);
  if (courriel === undefined) return undefined;
  return COMPTES.find((c) => c.courriel === courriel) ?? null;
}
export const setSession = (courriel: string | null) => ecrire(CLE_SESSION, courriel);

export const useLang = () =>
  useSyncExternalStore<Lang>(abonner, () => (lire(CLE_LANGUE) === "en" ? "en" : "fr"), () => "fr");
export const setLang = (lang: Lang) => ecrire(CLE_LANGUE, lang);
