import Shell from "@/components/ui/Shell";
import Calculateur from "@/components/site/Calculateur";
import { Eyebrow, Heading } from "@/components/ui/Sections";
import { dhlSuivi, dict, type Lang } from "@/lib/i18n";

export default function DevisPage({ lang }: { lang: Lang }) {
  const t = dict[lang];
  return (
    <Shell lang={lang} route="devis">
      <section className="mx-auto max-w-6xl px-5 pb-10 pt-10 sm:px-6 sm:pt-16">
        <Eyebrow>Soava Express</Eyebrow>
        <Heading as="h1" className="!text-[2.6rem] sm:!text-6xl">{t.devis.title}</Heading>
        <p data-reveal className="mt-5 max-w-xl leading-relaxed text-body">{t.devis.text}</p>
      </section>

      <section className="mx-auto max-w-6xl px-5 pb-14 sm:px-6">
        <Calculateur lang={lang} t={t.devis} />
      </section>

      <section className="mx-auto max-w-6xl px-5 pb-14 sm:px-6 sm:pb-24">
        <div className="rounded-2xl bg-tint p-6 sm:p-10">
          <h2 className="text-2xl font-medium text-navy">{t.devis.suiviTitre}</h2>
          <p className="mt-2 max-w-xl text-body">{t.devis.suiviTexte}</p>
          {/* Le formulaire ouvre directement la page de suivi DHL, sans passer par notre serveur. */}
          <form action={dhlSuivi(lang)} method="get" target="_blank" className="mt-5 flex max-w-xl flex-col gap-3 sm:flex-row">
            <input type="hidden" name="submit" value="1" />
            <label className="sr-only" htmlFor="tracking-id">{t.devis.suiviChamp}</label>
            <input
              id="tracking-id"
              name="tracking-id"
              required
              placeholder={t.devis.suiviChamp}
              className="w-full rounded-full border border-line bg-white px-5 py-3 font-mono text-navy placeholder:font-sans placeholder:text-body/60"
            />
            <button type="submit" className="shrink-0 rounded-full bg-navy px-6 py-3 text-sm font-semibold text-white hover:bg-navy/90">
              {t.devis.suiviBouton}
            </button>
          </form>
        </div>
      </section>
    </Shell>
  );
}
