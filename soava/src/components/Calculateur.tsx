"use client";

import { useMemo, useState } from "react";
import { addressLine, company } from "@/lib/company";
import type { Dict, Lang } from "@/lib/i18n";
import { estimer, PAYS, zoneDe } from "@/lib/tarifs";

const champ = "mt-1.5 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-navy placeholder:text-body/60";
const etiquette = "block text-sm font-semibold text-navy";
const bouton =
  "inline-flex w-full items-center justify-center rounded-full bg-cta px-6 py-3 text-sm font-semibold text-white hover:bg-cta/90 disabled:cursor-not-allowed disabled:opacity-40";
const carte = "rounded-2xl border border-line bg-white p-5 sm:p-8";

const VIDE = { pays: "", poids: "", longueur: "", largeur: "", hauteur: "" };
const ARTICLE_VIDE = { description: "", quantite: "1", valeur: "" };
const MAX_ARTICLES = 10;
type Etat = "saisie" | "envoi" | "envoye" | "erreur";

export default function Calculateur({ lang, t }: { lang: Lang; t: Dict["devis"] }) {
  const [mesures, setMesures] = useState(VIDE);
  const [resultat, setResultat] = useState<ReturnType<typeof estimer> | null>(null);
  const [demande, setDemande] = useState(false);
  const [etat, setEtat] = useState<Etat>("saisie");
  const [articles, setArticles] = useState([ARTICLE_VIDE]);

  // Noms français du fichier de zones ; en anglais, ceux du navigateur quand il les connaît.
  const pays = useMemo(() => {
    if (lang === "fr") return PAYS;
    const noms = new Intl.DisplayNames(["en"], { type: "region" });
    return PAYS.map(([code, nom, zone]) => {
      const n = noms.of(code);
      return [code, n && n !== code ? n : nom, zone] as const;
    }).sort((a, b) => a[1].localeCompare(b[1], "en"));
  }, [lang]);

  const nombre = new Intl.NumberFormat(lang === "fr" ? "fr-CA" : "en-CA", { maximumFractionDigits: 2 });
  const kg = (n?: number) => (n === undefined ? "—" : `${nombre.format(n)} kg`);

  const changerArticle = (i: number, cle: keyof typeof ARTICLE_VIDE, valeur: string) =>
    setArticles(articles.map((a, j) => (j === i ? { ...a, [cle]: valeur } : a)));

  const changer = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    setMesures({ ...mesures, [e.target.name]: e.target.value });
    // Une estimation ne vaut que pour les mesures qui l'ont produite.
    setResultat(null);
    setDemande(false);
    setEtat("saisie");
  };

  const calculer = (e: React.FormEvent) => {
    e.preventDefault();
    const zone = zoneDe(mesures.pays);
    if (!zone) return;
    setResultat(estimer({ zone, poids: +mesures.poids, longueur: +mesures.longueur, largeur: +mesures.largeur, hauteur: +mesures.hauteur }));
  };

  const envoyer = async (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    setEtat("envoi");
    const r = await fetch("/api/devis", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ ...mesures, ...Object.fromEntries(new FormData(e.currentTarget)), articles }),
    }).catch(() => null);
    setEtat(r?.ok ? "envoye" : "erreur");
  };

  const mesure = (name: "poids" | "longueur" | "largeur" | "hauteur", label: string, max: number) => (
    <label className={etiquette}>
      {label}
      <input
        type="number"
        name={name}
        required
        min={name === "poids" ? 0.1 : 1}
        max={max}
        step={name === "poids" ? 0.1 : 1}
        inputMode="decimal"
        value={mesures[name]}
        onChange={changer}
        className={champ}
      />
    </label>
  );

  return (
    <div className="grid gap-6 lg:grid-cols-2">
      <form onSubmit={calculer} className={`${carte} space-y-5`}>
        <label className={etiquette}>
          {t.pays}
          <select name="pays" required value={mesures.pays} onChange={changer} className={champ}>
            <option value="">{t.choisirPays}</option>
            {pays.map(([code, nom]) => (
              <option key={code} value={code}>{nom}</option>
            ))}
          </select>
        </label>

        {mesure("poids", t.poids, 1000)}
        <div className="grid gap-4 sm:grid-cols-3">
          {mesure("longueur", t.longueur, 400)}
          {mesure("largeur", t.largeur, 400)}
          {mesure("hauteur", t.hauteur, 400)}
        </div>

        <button type="submit" className={bouton}>{t.calculer}</button>
      </form>

      <div className={`${carte} flex flex-col bg-tint`} aria-live="polite">
        <h2 className="text-xl font-medium text-navy">{t.resultat}</h2>
        <dl className="mt-5 space-y-3 text-sm">
          {[
            [t.poidsReel, kg(resultat ? +mesures.poids : undefined)],
            [t.poidsVolumetrique, kg(resultat?.volumetrique)],
            [t.poidsFacture, kg(resultat?.facture)],
          ].map(([dt, dd]) => (
            <div key={dt} className="flex justify-between gap-4 border-b border-line pb-3">
              <dt className="text-body">{dt}</dt>
              <dd className="font-semibold text-navy">{dd}</dd>
            </div>
          ))}
        </dl>
        <p className="mt-6 text-sm font-semibold uppercase tracking-wider text-body">{t.total}</p>
        <p className="mt-1 text-4xl font-light text-navy">{resultat ? `${nombre.format(resultat.total)} Ar` : "—"}</p>
        <p className="mt-4 text-sm font-semibold text-navy">{t.delai}</p>
        <p className="mt-2 text-sm text-body">{t.note}</p>
        <button type="button" disabled={!resultat || demande} onClick={() => setDemande(true)} className={`${bouton} mt-auto`}>
          {t.demander}
        </button>
      </div>

      {demande && resultat && (
        <div className={`${carte} lg:col-span-2`}>
          {etat === "envoye" ? (
            <div role="status">
              <p className="text-lg font-medium text-green-ink">{t.merci}</p>
              <p className="mt-2 text-body">{t.delai}</p>
              <p className="mt-4 font-semibold text-navy">{t.bureaux}</p>
              <ul className="mt-2 space-y-1 text-body">
                {company.offices.map((o) => (
                  <li key={o.label}>
                    <span className="font-semibold text-navy">{o.label}</span> : {addressLine(o)}
                  </li>
                ))}
              </ul>
            </div>
          ) : (
            <form onSubmit={envoyer} className="space-y-8">
              {/* Champ piège pour les robots, invisible pour les personnes. */}
              <input type="text" name="site" tabIndex={-1} autoComplete="off" aria-hidden className="hidden" />

              <fieldset className="space-y-4">
                <legend className="text-xl font-medium text-navy">{t.coordonnees}</legend>
                <div className="grid gap-4 sm:grid-cols-3">
                  <label className={etiquette}>
                    {t.nom}
                    <input name="nom" required maxLength={120} autoComplete="name" className={champ} />
                  </label>
                  <label className={etiquette}>
                    {t.courriel}
                    <input name="courriel" type="email" required maxLength={200} autoComplete="email" className={champ} />
                  </label>
                  <label className={etiquette}>
                    {t.telephone}
                    <input name="telephone" type="tel" required maxLength={40} autoComplete="tel" className={champ} />
                  </label>
                </div>
              </fieldset>

              <fieldset className="space-y-4">
                <legend className="text-xl font-medium text-navy">{t.destinataire}</legend>
                <div className="grid gap-4 sm:grid-cols-2">
                  <label className={etiquette}>
                    {t.destNom}
                    <input name="destNom" required maxLength={120} className={champ} />
                  </label>
                  <label className={etiquette}>
                    {t.destTelephone}
                    <input name="destTelephone" type="tel" required maxLength={40} className={champ} />
                  </label>
                </div>
                <label className={etiquette}>
                  {t.destRue}
                  <input name="destRue" required maxLength={200} className={champ} />
                </label>
                <div className="grid gap-4 sm:grid-cols-2">
                  <label className={etiquette}>
                    {t.destVille}
                    <input name="destVille" required maxLength={100} className={champ} />
                  </label>
                  <label className={etiquette}>
                    {t.destCode}
                    <input name="destCode" required maxLength={40} className={champ} />
                  </label>
                </div>
              </fieldset>

              <fieldset className="space-y-4">
                <legend className="text-xl font-medium text-navy">{t.articles}</legend>
                <p className="text-sm text-body">{t.articleAide}</p>
                {articles.map((a, i) => (
                  <div key={i} className="grid gap-3 rounded-xl border border-line p-4 sm:grid-cols-[1fr_6rem_9rem_auto] sm:items-end">
                    <label className={etiquette}>
                      {t.articleDesc}
                      <input required maxLength={200} value={a.description} onChange={(e) => changerArticle(i, "description", e.target.value)} className={champ} />
                    </label>
                    <label className={etiquette}>
                      {t.articleQte}
                      <input type="number" required min={1} max={1000} step={1} value={a.quantite} onChange={(e) => changerArticle(i, "quantite", e.target.value)} className={champ} />
                    </label>
                    <label className={etiquette}>
                      {t.articleValeur}
                      <input type="number" required min={0.01} max={100000} step={0.01} value={a.valeur} onChange={(e) => changerArticle(i, "valeur", e.target.value)} className={champ} />
                    </label>
                    {articles.length > 1 && (
                      <button type="button" onClick={() => setArticles(articles.filter((_, j) => j !== i))} className="pb-2.5 text-sm font-semibold text-brand-red hover:underline">
                        {t.articleRetirer}
                      </button>
                    )}
                  </div>
                ))}
                {articles.length < MAX_ARTICLES && (
                  <button type="button" onClick={() => setArticles([...articles, ARTICLE_VIDE])} className="text-sm font-semibold text-navy hover:underline">
                    + {t.articleAjouter}
                  </button>
                )}
                <label className={etiquette}>
                  {t.motif}
                  <select name="motif" required defaultValue="" className={champ}>
                    <option value="">{t.motifChoisir}</option>
                    <option value="cadeau">{t.motifCadeau}</option>
                    <option value="personnel">{t.motifPersonnel}</option>
                    <option value="vente">{t.motifVente}</option>
                  </select>
                </label>
              </fieldset>

              <label className={etiquette}>
                {t.remarque}
                <textarea name="remarque" maxLength={500} rows={2} className={champ} />
              </label>
              <label className="flex items-start gap-3 text-sm text-navy">
                <input type="checkbox" name="interdit" required className="mt-1 h-4 w-4" />
                {t.interdit}
              </label>

              {etat === "erreur" && <p role="alert" className="text-sm font-semibold text-brand-red">{t.erreur}</p>}
              <button type="submit" disabled={etat === "envoi"} className={`${bouton} sm:w-auto`}>
                {etat === "envoi" ? t.envoi : t.envoyer}
              </button>
            </form>
          )}
        </div>
      )}
    </div>
  );
}
