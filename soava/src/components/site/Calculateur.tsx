"use client";

import { Fragment, useEffect, useRef, useState } from "react";
import { Check, Loader2, Plus, X } from "lucide-react";
import { routeHref, type Dict, type Lang } from "@/lib/i18n";
import { reduireImage } from "@/lib/reduireImage";
import Turnstile from "@/components/ui/Turnstile";
import DessinPhoto from "@/components/site/DessinPhoto";

const champ = "mt-1.5 w-full rounded-lg border border-line bg-white px-3.5 py-2.5 text-navy placeholder:text-body/60";
const etiquette = "block text-sm font-semibold text-navy";
const bouton =
  "inline-flex w-full items-center justify-center rounded-full bg-cta px-6 py-3 text-sm font-semibold text-white hover:bg-cta/90 disabled:cursor-not-allowed disabled:opacity-40";
const boutonSecondaire =
  "inline-flex items-center justify-center rounded-full border border-navy/25 bg-white px-6 py-3 text-sm font-semibold text-navy hover:border-navy";
const carte = "rounded-2xl border border-line bg-white p-5 sm:p-8";

const VIDE = { poids: "", longueur: "", largeur: "", hauteur: "" };
const ARTICLE_VIDE = { description: "", quantite: "1", valeur: "" };
const MAX_ARTICLES = 10;
const ETAPES = 4;
const PROVINCES = ["AB", "BC", "MB", "NB", "NL", "NS", "NT", "NU", "ON", "PE", "QC", "SK", "YT"];
// « Longueur (cm) » devient « Longueur » sous les photos.
const sansUnite = (libelle: string) => libelle.replace(" (cm)", "");
type ClePhoto = "longueur" | "hauteur" | "largeur" | "balance";
type Photo = { blob: Blob; url: string };
const SANS_PHOTOS: Record<ClePhoto, Photo | null> = { longueur: null, hauteur: null, largeur: null, balance: null };
// « valide » : courte pause sur l'icône de validation avant le message de remerciement.
type Etat = "saisie" | "envoi" | "valide" | "envoye" | "erreur";

/** Empile des contenus au même endroit : celui de l'état courant apparaît en fondu, les autres s'effacent. */
function Fondu({ actif, children }: { actif: boolean; children: React.ReactNode }) {
  return (
    <span aria-hidden={!actif} className={`col-start-1 row-start-1 inline-flex items-center justify-center gap-2 transition-opacity duration-200 ${actif ? "opacity-100" : "opacity-0"}`}>
      {children}
    </span>
  );
}

export default function Calculateur({ lang, t }: { lang: Lang; t: Dict["devis"] }) {
  const [mesures, setMesures] = useState(VIDE);
  // Calculé par le serveur : le navigateur ne connaît ni la grille ni la marge.
  const [resultat, setResultat] = useState<{ volumetrique: number; facture: number; total: number } | null>(null);
  const [calcul, setCalcul] = useState(false);
  // Même clé pour tous les essais d'un même envoi : le serveur n'enregistre la demande qu'une fois.
  const cleEnvoi = useRef<string | null>(null);
  const mesuresCourantes = useRef(mesures);
  useEffect(() => {
    mesuresCourantes.current = mesures;
  }, [mesures]);
  const [cause, setCause] = useState<"erreur" | "erreurLimite" | "erreurRobot">("erreur");
  const [demande, setDemande] = useState(false);
  const [etat, setEtat] = useState<Etat>("saisie");
  const [articles, setArticles] = useState([ARTICLE_VIDE]);
  const [etape, setEtape] = useState(0);
  const formulaire = useRef<HTMLFormElement>(null);
  const fenetre = useRef<HTMLDialogElement>(null);
  // Réponses figées au moment de « Vérifier » : ce que la personne confirme est exactement ce qui part.
  const [recap, setRecap] = useState<Record<string, string> | null>(null);

  const [photos, setPhotos] = useState(SANS_PHOTOS);
  const [enCours, setEnCours] = useState<ClePhoto[]>([]); // photos en cours de réduction
  const [erreurPhoto, setErreurPhoto] = useState(false);
  const [commande, setCommande] = useState<{ reference?: string; url?: string | null }>({});

  // La fenêtre de confirmation suit `recap` ; elle se ferme d'elle-même une fois la demande envoyée.
  // Jeton anti-robot (Turnstile) : requis pour envoyer, vérifié par le backend.
  const [jeton, setJeton] = useState<string | null>(null);
  const [essai, setEssai] = useState(0);
  const confirmation = !!recap && etat !== "envoye";
  useEffect(() => {
    const d = fenetre.current;
    if (!d) return;
    if (confirmation && !d.open) d.showModal();
    if (!confirmation && d.open) d.close();
  }, [confirmation]);

  // Un seul groupe de champs à la fois (loi de Hick) : le curseur suit l'étape affichée.
  useEffect(() => {
    if (demande) formulaire.current?.querySelector<HTMLElement>("fieldset:not([hidden]) input, fieldset:not([hidden]) select")?.focus();
  }, [etape, demande]);

  const nombre = new Intl.NumberFormat(lang === "fr" ? "fr-CA" : "en-CA", { maximumFractionDigits: 2 });
  const kg = (n?: number) => (n === undefined ? "—" : `${nombre.format(n)} kg`);

  const changerArticle = (i: number, cle: keyof typeof ARTICLE_VIDE, valeur: string) =>
    setArticles(articles.map((a, j) => (j === i ? { ...a, [cle]: valeur } : a)));

  const changer = (e: React.ChangeEvent<HTMLInputElement>) => {
    setMesures({ ...mesures, [e.target.name]: e.target.value });
    // Une estimation ne vaut que pour les mesures qui l'ont produite.
    setResultat(null);
    setDemande(false);
    setEtat("saisie");
    setEtape(0);
    setRecap(null);
  };

  const calculer = async (e: React.FormEvent) => {
    e.preventDefault();
    if (calcul) return;
    setCalcul(true); // Seuil de Doherty : le bouton réagit tout de suite.
    const envoye = mesures;
    const r = await fetch("/api/estimation", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(envoye),
    }).catch(() => null);
    setCalcul(false);
    // Si les mesures ont changé pendant l'attente, cette réponse ne vaut plus rien.
    if (!r?.ok || envoye !== mesuresCourantes.current) return;
    setResultat(await r.json());
  };

  const choisirPhoto = async (e: React.ChangeEvent<HTMLInputElement>, cle: ClePhoto) => {
    const entree = e.currentTarget;
    const fichier = entree.files?.[0];
    if (!fichier) return;
    setErreurPhoto(false);
    setEnCours((c) => [...c, cle]);
    try {
      const blob = await reduireImage(fichier);
      setPhotos((p) => ({ ...p, [cle]: { blob, url: URL.createObjectURL(blob) } }));
    } catch {
      entree.value = ""; // le champ redevient vide, donc « requis » bloque la suite
      setErreurPhoto(true);
    } finally {
      setEnCours((c) => c.filter((k) => k !== cle));
    }
  };

  const retirerPhoto = (cle: ClePhoto) => {
    URL.revokeObjectURL(photos[cle]?.url ?? "");
    setPhotos((p) => ({ ...p, [cle]: null }));
  };

  // « Continuer » ne passe à l'étape suivante que si les champs de l'étape courante sont valides.
  const continuer = (e: React.MouseEvent<HTMLButtonElement>) => {
    const champs = e.currentTarget.closest("fieldset")?.querySelectorAll<HTMLInputElement>("input, select, textarea") ?? [];
    for (const c of champs) if (!c.reportValidity()) return;
    setEtape(etape + 1);
  };

  // Étape finale du formulaire : on ne part pas tout de suite, on montre d'abord le récapitulatif.
  const verifier = (e: React.FormEvent<HTMLFormElement>) => {
    e.preventDefault();
    setEtat("saisie");
    cleEnvoi.current = null; // nouvelles réponses = nouvel envoi
    setRecap(Object.fromEntries(new FormData(e.currentTarget)) as Record<string, string>);
  };

  const envoyer = async () => {
    if (!recap || etat === "envoi" || etat === "valide") return;
    if (!jeton) return;
    cleEnvoi.current ??= crypto.randomUUID();
    setEtat("envoi"); // Seuil de Doherty : le retour visuel est immédiat, bien avant la réponse du serveur.
    setJeton(null); // à usage unique
    const corps = new FormData();
    corps.set("donnees", JSON.stringify({ ...mesures, ...recap, articles, langue: lang, cle: cleEnvoi.current }));
    corps.set("jeton", jeton);
    corps.set("site", recap.site ?? "");
    Object.values(photos).forEach((p, i) => p && corps.append("photos[]", p.blob, `photo-${i + 1}.jpg`));
    const r = await fetch("/api/devis", { method: "POST", body: corps }).catch(() => null);
    if (!r?.ok) {
      setEssai((n) => n + 1); // nouveau jeton pour réessayer
      setCause(r?.status === 429 ? "erreurLimite" : r?.status === 403 ? "erreurRobot" : "erreur");
      return setEtat("erreur");
    }
    const reponse: { reference?: string; url?: string | null } = await r.json();
    setCommande(reponse);
    setEtat("valide");
    // Le message reste derrière la redirection : utile si Stripe ne s'ouvre pas ou si la personne revient en arrière.
    setTimeout(() => {
      setEtat((s) => (s === "valide" ? "envoye" : s));
      if (reponse.url) window.location.assign(reponse.url);
    }, 900);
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


  const libelleMotif: Record<string, string> = { cadeau: t.motifCadeau, personnel: t.motifPersonnel, vente: t.motifVente };
  const valeurDeclaree = articles.reduce((somme, a) => somme + (+a.quantite || 0) * (+a.valeur || 0), 0);
  const ligne = (dt: string, dd?: string) =>
    dd ? (
      <div className="flex flex-col gap-0.5 py-2 sm:flex-row sm:justify-between sm:gap-6">
        <dt className="text-body">{dt}</dt>
        <dd className="font-semibold text-navy sm:text-right">{dd}</dd>
      </div>
    ) : null;

  const ouvert = demande && !!resultat;
  const titres = [t.coordonnees, t.destinataire, t.articles, t.preuves];

  // Case « + » tant qu'elle est vide, puis aperçu avec un bouton pour retirer la photo (floue, mauvaise).
  const casePhoto = (cle: ClePhoto, nom: string) => {
    const photo = photos[cle];
    return (
      <div className="flex flex-col gap-1.5 text-center text-sm font-semibold text-navy">
        {photo ? (
          <div className="relative aspect-square overflow-hidden rounded-xl border border-line bg-white">
            {/* eslint-disable-next-line @next/next/no-img-element -- aperçu local (blob:), rien à optimiser */}
            <img src={photo.url} alt={nom} className="h-full w-full object-contain" />
            <button type="button" onClick={() => retirerPhoto(cle)} aria-label={`${t.retirerPhoto} : ${nom}`} className="pulse absolute right-1 top-1 flex h-11 w-11 items-center justify-center rounded-full bg-navy text-white">
              <X aria-hidden className="h-5 w-5" />
            </button>
          </div>
        ) : (
          <label className="relative flex aspect-square cursor-pointer items-center justify-center rounded-xl border-2 border-dashed border-line bg-white text-body focus-within:border-navy">
            {enCours.includes(cle) ? <Loader2 aria-hidden className="h-8 w-8 animate-spin" /> : <Plus aria-hidden className="h-8 w-8" />}
            <input type="file" accept="image/*" required aria-label={nom} onChange={(e) => choisirPhoto(e, cle)} className="absolute inset-0 cursor-pointer opacity-0" />
          </label>
        )}
        {nom}
      </div>
    );
  };

  const groupePhotos = (sorte: "metre" | "balance", titre: string, aide: string, cases: [ClePhoto, string][]) => (
    <div role="group" aria-label={titre} className="space-y-3">
      <p className={etiquette}>{titre}</p>
      <div className="flex items-center gap-3">
        <DessinPhoto sorte={sorte} />
        <p className="text-sm text-body">{aide}</p>
      </div>
      <div className="grid max-w-md grid-cols-3 gap-3">
        {cases.map(([cle, nom]) => <Fragment key={cle}>{casePhoto(cle, nom)}</Fragment>)}
      </div>
    </div>
  );

  return (
    <div className="grid gap-6 lg:grid-cols-2">
      <form onSubmit={calculer} className={`${carte} space-y-5`}>
        {mesure("poids", t.poids, 1000)}
        <div className="grid gap-4 sm:grid-cols-3">
          {mesure("longueur", t.longueur, 400)}
          {mesure("largeur", t.largeur, 400)}
          {mesure("hauteur", t.hauteur, 400)}
        </div>

        <button type="submit" disabled={calcul} className={bouton}>
          {calcul ? <Loader2 aria-hidden className="mr-2 h-4 w-4 animate-spin" /> : null}
          {t.calculer}
        </button>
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
              <dd key={dd} className="fondu-entrant font-semibold text-navy">{dd}</dd>
            </div>
          ))}
        </dl>
        <p className="mt-6 text-sm font-semibold uppercase tracking-wider text-body">{t.total}</p>
        <p key={resultat?.total ?? "vide"} className="fondu-entrant mt-1 text-4xl font-light text-navy">
          {resultat ? `${nombre.format(resultat.total)} CAD` : "—"}
        </p>
        <p className="mt-4 text-sm font-semibold text-navy">{t.delai}</p>
        <p className="mt-2 text-sm text-body">{t.note}</p>
        <button type="button" disabled={!resultat || demande} onClick={() => setDemande(true)} className={`${bouton} mt-auto`}>
          {t.demander}
        </button>
      </div>

      {/* La carte s'agrandit sur place au lieu de changer d'écran. */}
      <div
        inert={!ouvert}
        className={`grid transition-[grid-template-rows,opacity,margin] duration-300 ease-out lg:col-span-2 ${ouvert ? "grid-rows-[1fr] opacity-100" : "-mt-6 grid-rows-[0fr] opacity-0"}`}
      >
        <div className="min-h-0 overflow-hidden">
          <div className={carte}>
            {etat === "envoye" ? (
              <div role="status" className="fondu-entrant">
                <p className="text-lg font-medium text-green-ink">{t.merci}</p>
                <p className="mt-2 font-mono text-2xl text-navy">{commande.reference}</p>
                <p className="mt-2 text-body">{t.delai}</p>
                {commande.url && (
                  <a href={commande.url} className={`${bouton} mt-5 sm:w-auto`}>{t.payer}</a>
                )}
              </div>
            ) : (
              <form ref={formulaire} onSubmit={verifier} className="space-y-6">
                {/* Champ piège pour les robots, invisible pour les personnes. */}
                <input type="text" name="site" tabIndex={-1} autoComplete="off" aria-hidden className="hidden" />

                <div>
                  <p className="text-sm font-semibold text-body">
                    {t.etape} {etape + 1} {t.sur} {ETAPES}
                  </p>
                  <div className="mt-2 flex gap-2" aria-hidden>
                    {titres.map((_, i) => (
                      <span key={i} className={`h-1.5 flex-1 rounded-full transition-colors duration-300 ${i <= etape ? "bg-cta" : "bg-line"}`} />
                    ))}
                  </div>
                </div>

                <fieldset hidden={etape !== 0} className="fondu-entrant space-y-4">
                  <legend className="text-xl font-medium text-navy">{titres[0]}</legend>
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
                  <p className="text-sm text-body">{t.adresseAide}</p>
                  <label className={etiquette}>
                    {t.expRue}
                    <input name="expRue" required maxLength={200} autoComplete="street-address" className={champ} />
                  </label>
                  <div className="grid gap-4 sm:grid-cols-3">
                    <label className={etiquette}>
                      {t.expVille}
                      <input name="expVille" required maxLength={100} autoComplete="address-level2" className={champ} />
                    </label>
                    <label className={etiquette}>
                      {t.expProvince}
                      <select name="expProvince" required defaultValue="ON" autoComplete="address-level1" className={champ}>
                        {PROVINCES.map((p) => <option key={p}>{p}</option>)}
                      </select>
                    </label>
                    <label className={etiquette}>
                      {t.expCodePostal}
                      <input name="expCodePostal" required maxLength={7} pattern="[A-Za-z][0-9][A-Za-z][ \-]?[0-9][A-Za-z][0-9]" placeholder="K1A 0B1" autoComplete="postal-code" className={champ} />
                    </label>
                  </div>
                  <button type="button" onClick={continuer} className={`${bouton} sm:w-auto`}>{t.continuer}</button>
                </fieldset>

                <fieldset hidden={etape !== 1} className="fondu-entrant space-y-4">
                  <legend className="text-xl font-medium text-navy">{titres[1]}</legend>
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
                  <div className="flex flex-col gap-3 sm:flex-row">
                    <button type="button" onClick={() => setEtape(0)} className={boutonSecondaire}>{t.retourEtape}</button>
                    <button type="button" onClick={continuer} className={`${bouton} sm:w-auto`}>{t.continuer}</button>
                  </div>
                </fieldset>

                <fieldset hidden={etape !== 2} className="fondu-entrant space-y-4">
                  <legend className="text-xl font-medium text-navy">{titres[2]}</legend>
                  <p className="text-sm text-body">{t.articleAide}</p>
                  {articles.map((a, i) => (
                    <div key={i} className="elastique grid gap-3 rounded-xl border border-line p-4 sm:grid-cols-[1fr_6rem_9rem_auto] sm:items-end">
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
                        <button type="button" onClick={() => setArticles(articles.filter((_, j) => j !== i))} className="px-3 text-sm font-semibold text-brand-red hover:underline">
                          {t.articleRetirer}
                        </button>
                      )}
                    </div>
                  ))}
                  {articles.length < MAX_ARTICLES && (
                    <button type="button" onClick={() => setArticles([...articles, ARTICLE_VIDE])} className="flex w-full items-center justify-center gap-2 rounded-full border-2 border-dashed border-cta px-5 py-3 text-sm font-semibold text-cta hover:bg-cta/5">
                      <Plus className="h-4 w-4" aria-hidden /> {t.articleAjouter}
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
                  <label className={etiquette}>
                    {t.remarque}
                    <textarea name="remarque" maxLength={500} rows={2} className={champ} />
                  </label>
                  <div className="flex flex-col gap-3 sm:flex-row">
                    <button type="button" onClick={() => setEtape(1)} className={boutonSecondaire}>{t.retourEtape}</button>
                    <button type="button" onClick={continuer} className={`${bouton} sm:w-auto`}>{t.continuer}</button>
                  </div>
                </fieldset>

                <fieldset hidden={etape !== 3} className="fondu-entrant space-y-4">
                  <legend className="text-xl font-medium text-navy">{titres[3]}</legend>
                  <p role="note" className="rounded-xl border-2 border-brand-red p-4 text-sm font-semibold text-navy">{t.avertissement}</p>
                  <p className="text-sm text-body">{t.preuvesAide}</p>
                  {groupePhotos("metre", t.photoMetre, t.aideMetre, [
                    ["longueur", sansUnite(t.longueur)],
                    ["hauteur", sansUnite(t.hauteur)],
                    ["largeur", sansUnite(t.largeur)],
                  ])}
                  {groupePhotos("balance", t.photoBalance, t.aideBalance, [["balance", t.poidsPhoto]])}
                  {erreurPhoto && <p role="alert" className="text-sm font-semibold text-brand-red">{t.photoErreur}</p>}
                  <div className="flex flex-col gap-3 sm:flex-row">
                    <button type="button" onClick={() => setEtape(2)} className={boutonSecondaire}>{t.retourEtape}</button>
                    <button type="submit" disabled={enCours.length > 0} className={`${bouton} sm:w-auto sm:min-w-56`}>
                      {enCours.length > 0 && <Loader2 aria-hidden className="mr-2 h-4 w-4 animate-spin" />}
                      {t.verifier}
                    </button>
                  </div>
                </fieldset>
              </form>
            )}
          </div>
        </div>
      </div>

      {/* Dernière vérification avant l'envoi. Le fond est flouté (voir globals.css). */}
      <dialog
        ref={fenetre}
        aria-labelledby="recap-titre"
        onCancel={(e) => etat === "envoi" && e.preventDefault()}
        onClose={() => etat !== "envoi" && etat !== "valide" && setRecap(null)}
        className="m-auto max-h-[90vh] w-[min(94vw,42rem)] overflow-y-auto rounded-2xl border border-line bg-white p-0 text-navy shadow-2xl"
      >
        {recap && (
          <div className="fondu-entrant p-5 sm:p-8">
            <h2 id="recap-titre" className="text-xl font-medium">{t.recapTitre}</h2>
            <p className="mt-1 text-sm text-body">{t.recapTexte}</p>

            <h3 className="mt-5 text-sm font-semibold uppercase tracking-wider text-body">{t.resultat}</h3>
            <dl className="divide-y divide-line text-sm">
              {ligne(t.poidsReel, kg(+mesures.poids))}
              {ligne(t.poidsVolumetrique, kg(resultat?.volumetrique))}
              {ligne(t.poidsFacture, kg(resultat?.facture))}
              {ligne(t.total, resultat ? `${nombre.format(resultat.total)} CAD` : undefined)}
            </dl>

            <h3 className="mt-5 text-sm font-semibold uppercase tracking-wider text-body">{t.coordonnees}</h3>
            <dl className="divide-y divide-line text-sm">
              {ligne(t.nom, recap.nom)}
              {ligne(t.courriel, recap.courriel)}
              {ligne(t.telephone, recap.telephone)}
              {ligne(t.expRue, recap.expRue)}
              {ligne(t.expVille, `${recap.expVille} (${recap.expProvince})`)}
              {ligne(t.expCodePostal, recap.expCodePostal)}
            </dl>

            <h3 className="mt-5 text-sm font-semibold uppercase tracking-wider text-body">{t.destinataire}</h3>
            <dl className="divide-y divide-line text-sm">
              {ligne(t.destNom, recap.destNom)}
              {ligne(t.destTelephone, recap.destTelephone)}
              {ligne(t.destRue, recap.destRue)}
              {ligne(t.destVille, recap.destVille)}
              {ligne(t.destCode, recap.destCode)}
            </dl>

            <h3 className="mt-5 text-sm font-semibold uppercase tracking-wider text-body">{t.articles}</h3>
            <ul className="divide-y divide-line text-sm">
              {articles.map((a, i) => (
                <li key={i} className="flex justify-between gap-4 py-2">
                  <span>{a.quantite} × {a.description}</span>
                  <span className="shrink-0 font-semibold">{nombre.format(+a.quantite * +a.valeur)} CAD</span>
                </li>
              ))}
            </ul>
            <dl className="divide-y divide-line text-sm">
              {ligne(t.valeurTotale, `${nombre.format(valeurDeclaree)} CAD`)}
              {ligne(t.motif, libelleMotif[recap.motif])}
              {ligne(t.remarque, recap.remarque)}
            </dl>

            <p className="mt-5 text-sm font-semibold text-brand-red">{t.avertissement}</p>

            <p className="mt-5 text-xs text-body">
              {t.confidentialiteTexte}
              <a href={routeHref(lang, "confidentialite")} target="_blank" rel="noopener noreferrer" className="font-semibold underline">{t.confidentialiteLien}</a>.
            </p>

            <Turnstile onJeton={setJeton} essai={essai} />
            {etat === "erreur" && <p role="alert" className="mt-4 text-sm font-semibold text-brand-red">{t[cause]}</p>}
            <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
              <button type="button" disabled={etat === "envoi" || etat === "valide"} onClick={() => setRecap(null)} className={`${boutonSecondaire} disabled:opacity-40`}>
                {t.modifier}
              </button>
              <button type="button" onClick={envoyer} disabled={!jeton && etat !== "envoi" && etat !== "valide"} aria-busy={etat === "envoi"} className={`${bouton} sm:w-auto sm:min-w-56`}>
                <span className="grid">
                  <Fondu actif={etat === "saisie" || etat === "erreur"}>{t.confirmer}</Fondu>
                  <Fondu actif={etat === "envoi"}>
                    <Loader2 className="h-4 w-4 animate-spin" aria-hidden />
                    {t.envoi}
                  </Fondu>
                  <Fondu actif={etat === "valide"}>
                    <Check className="h-5 w-5" aria-hidden />
                  </Fondu>
                </span>
              </button>
            </div>
          </div>
        )}
      </dialog>
    </div>
  );
}
