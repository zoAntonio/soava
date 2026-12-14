import Link from "next/link";
import Shell from "@/components/ui/Shell";
import Suivi from "@/components/site/SuiviPage";
import { Eyebrow, Heading } from "@/components/ui/Sections";
import { PaiementEtat } from "@/components/site/PaiementEtat";
import { dict, routeHref, type Lang } from "@/lib/i18n";

const section = "mx-auto max-w-6xl px-5 pb-14 pt-10 sm:px-6 sm:pb-24 sm:pt-16";
const bouton = "mt-8 inline-block rounded-full bg-cta px-6 py-3 text-sm font-semibold text-white hover:bg-cta/90";

export function MonColisPage({ lang }: { lang: Lang }) {
  const t = dict[lang].suivi;
  return (
    <Shell lang={lang} route="suivi">
      <section className={section}>
        <Eyebrow>Soava Express</Eyebrow>
        <Heading as="h1" className="!text-[2.6rem] sm:!text-6xl">{t.title}</Heading>
        <p className="mb-8 mt-5 max-w-xl text-body">{t.text}</p>
        <Suivi lang={lang} />
      </section>
    </Shell>
  );
}

/** Retour de Stripe. La confirmation vient de Stripe (webhook, ou session relue par le backend) : cette page ne marque rien comme payé elle-même. */
export function PaiementPage({ lang, paye, numero, sessionId }: { lang: Lang; paye: boolean; numero?: string; sessionId?: string }) {
  const t = dict[lang].paiement;
  const valide = numero && /^SV-[A-Z0-9]{8}$/.test(numero) ? numero : "";
  return (
    <Shell lang={lang} route={paye ? "merci" : "annule"}>
      <section className={section}>
        <Eyebrow>Soava Express</Eyebrow>
        {paye ? (
          <PaiementEtat t={t} numero={valide} sessionId={/^cs_[A-Za-z0-9_]+$/.test(sessionId ?? "") ? sessionId : undefined} />
        ) : (
          <>
            <Heading as="h1" className="!text-[2.6rem] sm:!text-6xl">{t.annuleTitre}</Heading>
            <p className="mt-5 max-w-xl text-lg text-navy">{t.annuleTexte}</p>
          </>
        )}
        <Link href={routeHref(lang, paye ? "suivi" : "home")} className={bouton}>{paye ? t.suivre : t.accueil}</Link>
      </section>
    </Shell>
  );
}
