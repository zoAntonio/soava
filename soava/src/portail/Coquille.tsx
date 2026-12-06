"use client";

import { useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { ExternalLink, LayoutDashboard, LogOut, Menu, Package, Search, Users } from "lucide-react";
import LangSync from "@/components/ui/LangSync";
import { LOGO_COULEUR } from "@/lib/brand";
import { dhlSuivi } from "@/lib/i18n";
import type { Compte, Role } from "@/portail/colis";
import { setSession, useCompte, useLang } from "./store";
import { useT } from "./textes";
import { ChoixLangue, Connexion, bouton, carte } from "./ui";

const MENUS = {
  client: [
    { href: "/suivi", cle: "rechercher", icone: Search },
  ],
  admin: [
    { href: "/admin", cle: "tableau", icone: LayoutDashboard },
    { href: "/admin/colis", cle: "colis", icone: Package },
    { href: "/admin/clients", cle: "clients", icone: Users },
  ],
} as const;

function Cadre({ compte, children }: { compte: Compte; children: React.ReactNode }) {
  const t = useT();
  const lang = useLang();
  const chemin = usePathname();
  const router = useRouter();
  const [ouvert, setOuvert] = useState(false);

  return (
    <div className="min-h-screen w-full flex-1 bg-tint lg:flex">
      <aside className="border-b border-line bg-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-64 lg:shrink-0 lg:flex-col lg:border-b-0 lg:border-r">
        <div className="flex items-center justify-between gap-3 px-4 py-4">
          <Image {...LOGO_COULEUR} alt="SOAVA Global Logistics Inc." sizes="160px" className="h-9 w-auto" />
          <button
            type="button"
            aria-expanded={ouvert}
            aria-controls="menu-portail"
            aria-label={t.nav.menu}
            onClick={() => setOuvert(!ouvert)}
            className="grid h-10 w-10 place-items-center rounded-full bg-navy text-white lg:hidden"
          >
            <Menu className="h-5 w-5" aria-hidden />
          </button>
        </div>
        <div id="menu-portail" className={`${ouvert ? "flex" : "hidden"} flex-col gap-4 px-3 pb-4 lg:flex lg:flex-1 lg:overflow-y-auto`}>
          <nav aria-label={t.nav.menu} className="space-y-1">
            {MENUS[compte.role].map(({ href, cle, icone: Icone }) => {
              // La fiche d'un colis (/suivi/CODE) se rattache à « Rechercher » côté client.
              const actif = chemin === href || (href === "/suivi" && chemin.startsWith("/suivi/"));
              return (
                <Link
                  key={href}
                  href={href}
                  onClick={() => setOuvert(false)}
                  aria-current={actif ? "page" : undefined}
                  className={`flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold ${actif ? "bg-navy text-white" : "text-navy hover:bg-tint"}`}
                >
                  <Icone className="h-5 w-5" aria-hidden />
                  {t.nav[cle]}
                </Link>
              );
            })}
            {compte.role === "client" && (
              <a
                href={dhlSuivi(lang)}
                target="_blank"
                rel="noopener noreferrer"
                className="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold text-navy hover:bg-tint"
              >
                <ExternalLink className="h-5 w-5" aria-hidden />
                {t.nav.suiviDhl}
              </a>
            )}
          </nav>
          <div className="space-y-3 border-t border-line pt-4 lg:mt-auto">
            <div className="px-3">
              <p className="text-sm font-semibold text-navy">{compte.nom}</p>
              <p className="truncate text-xs text-body">{compte.courriel}</p>
            </div>
            <div className="flex items-center justify-between gap-2 px-3">
              <ChoixLangue />
              <button
                type="button"
                onClick={() => {
                  router.push("/connexion");
                  setSession(null);
                }}
                className="inline-flex items-center gap-2 text-sm font-semibold text-navy hover:underline"
              >
                <LogOut className="h-4 w-4" aria-hidden />
                {t.nav.deconnexion}
              </button>
            </div>
          </div>
        </div>
      </aside>
      <main className="min-w-0 flex-1 px-4 py-8 lg:px-8">
        <div className="mx-auto max-w-5xl">{children}</div>
      </main>
    </div>
  );
}

/** Garde des écrans : sans session, affiche la connexion à la place de la page demandée. */
export function Portail({ pour, children }: { pour?: Role; children: React.ReactNode }) {
  const compte = useCompte();
  const lang = useLang();
  const t = useT();

  if (compte === undefined) return <p className="p-10 text-center text-body">…</p>;
  if (compte === null) return <Connexion />;

  // `pour` absent : page ouverte aux deux profils (fiche de suivi).
  const refus = pour && pour !== compte.role;

  return (
    <Cadre compte={compte}>
      <LangSync lang={lang} />
      {refus ? (
        <div className={`${carte} mx-auto max-w-md text-center`}>
          <h1 className="text-xl font-bold text-navy">{pour === "admin" ? t.reserve.titre : t.reserveClient.titre}</h1>
          <p className="mt-2 text-sm text-body">{pour === "admin" ? t.reserve.texte : t.reserveClient.texte}</p>
          {pour === "client" && (
            <Link href="/admin" className={`${bouton} mt-5`}>
              {t.reserveClient.retour}
            </Link>
          )}
        </div>
      ) : (
        children
      )}
    </Cadre>
  );
}
