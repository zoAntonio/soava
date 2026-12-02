"use client";

import { useEffect, useRef, useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { LayoutDashboard, Lock, LogOut, Search, X } from "lucide-react";
import { STATUTS, type Statut } from "@/lib/colis";
import { setRole, useRole, type Role } from "./store";

export const champ = "w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-navy placeholder:text-body/60";
export const bouton =
  "inline-flex items-center justify-center gap-2 rounded-full bg-cta px-5 py-2.5 text-sm font-semibold text-white hover:bg-cta/90 disabled:cursor-not-allowed disabled:opacity-40";
export const boutonSecondaire =
  "inline-flex items-center justify-center gap-2 rounded-full border border-navy/25 bg-white px-4 py-2 text-sm font-semibold text-navy hover:border-navy";
export const carte = "rounded-2xl border border-line bg-white p-5 shadow-sm sm:p-6";

export function Badge({ statut }: { statut: Statut }) {
  const s = STATUTS[statut];
  return <span className={`inline-block rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset ${s.ton}`}>{s.label}</span>;
}

export function Modale({ titre, onClose, children }: { titre: string; onClose: () => void; children: React.ReactNode }) {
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
        <button type="button" onClick={onClose} aria-label="Fermer" className="rounded-full p-1 hover:bg-tint">
          <X className="h-5 w-5" aria-hidden />
        </button>
      </div>
      {children}
    </dialog>
  );
}

const COMPTES: Record<Role, { titre: string; courriel: string }> = {
  client: { titre: "Espace client", courriel: "client@demo.soava" },
  admin: { titre: "Équipe admin", courriel: "admin@demo.soava" },
};

export function Connexion({ roleInitial = "client", onConnecte }: { roleInitial?: Role; onConnecte?: (r: Role) => void }) {
  const [role, choisir] = useState<Role>(roleInitial);
  return (
    <main className="grid min-h-screen place-items-center bg-tint px-4 py-10">
      <div className={`${carte} w-full max-w-md`}>
        <Image src="/logo-soava-couleur.png" alt="SOAVA Global Logistics Inc." width={1385} height={402} className="mx-auto h-12 w-auto" />
        <h1 className="mt-6 text-center text-2xl font-bold text-navy">Connexion</h1>
        <p className="mt-1 text-center text-sm text-body">Suivi de colis Canada → Madagascar</p>

        <div role="group" aria-label="Type de compte" className="mt-6 grid grid-cols-2 gap-1 rounded-full bg-tint p-1">
          {(["client", "admin"] as const).map((r) => (
            <button
              key={r}
              type="button"
              aria-pressed={role === r}
              onClick={() => choisir(r)}
              className={`rounded-full py-2 text-sm font-semibold ${role === r ? "bg-navy text-white" : "text-navy"}`}
            >
              {COMPTES[r].titre}
            </button>
          ))}
        </div>

        <form
          key={role}
          className="mt-5 space-y-4"
          onSubmit={(e) => {
            e.preventDefault();
            setRole(role);
            onConnecte?.(role);
          }}
        >
          <label className="block text-sm font-semibold text-navy">
            Adresse courriel
            <input type="email" required autoComplete="username" defaultValue={COMPTES[role].courriel} className={`${champ} mt-1 font-normal`} />
          </label>
          <label className="block text-sm font-semibold text-navy">
            Mot de passe
            <input type="password" required autoComplete="current-password" defaultValue="demo1234" className={`${champ} mt-1 font-normal`} />
          </label>
          <button type="submit" className={`${bouton} w-full py-3`}>
            <Lock className="h-4 w-4" aria-hidden />
            Se connecter
          </button>
        </form>
        <p className="mt-4 text-center text-xs text-body">
          Prototype de démonstration : les identifiants sont préremplis et ne sont pas vérifiés.
        </p>
      </div>
    </main>
  );
}

/** Garde des écrans : sans session, affiche la connexion à la place de la page demandée. */
export function Portail({ admin = false, children }: { admin?: boolean; children: React.ReactNode }) {
  const role = useRole();

  if (role === undefined) return <p className="p-10 text-center text-body">Chargement…</p>;
  if (role === null) return <Connexion roleInitial={admin ? "admin" : "client"} />;

  return (
    <div className="flex min-h-screen flex-col bg-tint">
      <header className="border-b border-line bg-white">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
          <Link href="/espace" aria-label="Accueil du suivi de colis">
            <Image src="/logo-soava-couleur.png" alt="SOAVA Global Logistics Inc." width={1385} height={402} className="h-9 w-auto" />
          </Link>
          <nav className="flex flex-wrap items-center gap-2">
            <Link href="/espace" className={boutonSecondaire}>
              <Search className="h-4 w-4" aria-hidden />
              Suivi
            </Link>
            {role === "admin" && (
              <Link href="/admin" className={boutonSecondaire}>
                <LayoutDashboard className="h-4 w-4" aria-hidden />
                Admin
              </Link>
            )}
            <button type="button" onClick={() => setRole(null)} className={boutonSecondaire}>
              <LogOut className="h-4 w-4" aria-hidden />
              <span className="sr-only sm:not-sr-only">Déconnexion</span>
            </button>
          </nav>
        </div>
      </header>
      <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
        {admin && role !== "admin" ? (
          <div className={`${carte} mx-auto max-w-md text-center`}>
            <h1 className="text-xl font-bold text-navy">Réservé à l&apos;équipe admin</h1>
            <p className="mt-2 text-sm text-body">Pour la démonstration, vous pouvez changer de profil.</p>
            <button type="button" onClick={() => setRole("admin")} className={`${bouton} mt-5`}>
              Passer en mode admin
            </button>
          </div>
        ) : (
          children
        )}
      </main>
    </div>
  );
}
