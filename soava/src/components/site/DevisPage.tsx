import Shell from "@/components/ui/Shell";
import Calculateur from "@/components/site/Calculateur";
import { Eyebrow, Heading } from "@/components/ui/Sections";
import { dict, type Lang } from "@/lib/i18n";

export default function DevisPage({ lang }: { lang: Lang }) {
  const t = dict[lang];
  return (
    <Shell lang={lang} route="devis">
      <section className="mx-auto max-w-6xl px-5 pb-10 pt-10 sm:px-6 sm:pt-16">
        <Eyebrow>Soava Express</Eyebrow>
        <Heading as="h1" className="!text-[2.6rem] sm:!text-6xl">{t.devis.title}</Heading>
        <p data-reveal className="mt-5 max-w-xl leading-relaxed text-body">{t.devis.text}</p>
      </section>

      <section className="mx-auto max-w-6xl px-5 pb-14 sm:px-6 sm:pb-24">
        <Calculateur lang={lang} t={t.devis} />
      </section>
    </Shell>
  );
}
