import Shell from "@/components/ui/Shell";
import { Eyebrow, Heading } from "@/components/ui/Sections";
import { confidentialite } from "@/lib/confidentialite";
import type { Lang } from "@/lib/i18n";

export default function ConfidentialitePage({ lang }: { lang: Lang }) {
  const c = confidentialite[lang];
  return (
    <Shell lang={lang} route="confidentialite">
      <section className="mx-auto max-w-3xl px-5 pb-14 pt-10 sm:px-6 sm:pb-24 sm:pt-16">
        <Eyebrow>{c.maj}</Eyebrow>
        <Heading as="h1" className="!text-[2.4rem] sm:!text-5xl">{c.titre}</Heading>
        <p className="mt-6 leading-relaxed text-body">{c.intro}</p>
        {c.sections.map((s) => (
          <div key={s.titre} className="mt-8">
            <h2 className="text-xl font-medium text-navy">{s.titre}</h2>
            {s.texte.map((p) => (
              <p key={p} className="mt-2 leading-relaxed text-body">{p}</p>
            ))}
          </div>
        ))}
      </section>
    </Shell>
  );
}
