"use client";

import { useSyncExternalStore } from "react";
import { COLIS_EXEMPLES, type Colis } from "@/lib/colis";

// Prototype : tout vit dans le localStorage du navigateur (aucune vraie authentification).
export type Role = "client" | "admin";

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

const CLE_COLIS = "soava-demo-colis-v1";
const CLE_ROLE = "soava-demo-role";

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

export const useColis = () => useSyncExternalStore(abonner, lireColis, () => COLIS_EXEMPLES);
export const enregistrerColis = (liste: Colis[]) => ecrire(CLE_COLIS, JSON.stringify(liste));
export const reinitialiserColis = () => ecrire(CLE_COLIS, null);

/** undefined : pas encore connu (rendu serveur) ; null : déconnecté. */
export const useRole = () =>
  useSyncExternalStore<Role | null | undefined>(abonner, () => lire(CLE_ROLE) as Role | null, () => undefined);
export const setRole = (role: Role | null) => ecrire(CLE_ROLE, role);
