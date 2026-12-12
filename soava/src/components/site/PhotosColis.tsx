"use client";

import { Fragment, useState } from "react";
import { Loader2, Plus, X } from "lucide-react";
import type { Dict } from "@/lib/i18n";
import { reduireImage } from "@/lib/reduireImage";
import DessinPhoto from "@/components/site/DessinPhoto";

const etiquette = "block text-sm font-semibold text-navy";
const bouton =
  "inline-flex w-full items-center justify-center rounded-full bg-cta px-6 py-3 text-sm font-semibold text-white hover:bg-cta/90 disabled:cursor-not-allowed disabled:opacity-40";
// « Longueur (cm) » devient « Longueur » sous les photos.
const sansUnite = (libelle: string) => libelle.replace(" (cm)", "");
type ClePhoto = "longueur" | "hauteur" | "largeur" | "balance";
type Photo = { blob: Blob; url: string };
const SANS_PHOTOS: Record<ClePhoto, Photo | null> = { longueur: null, hauteur: null, largeur: null, balance: null };

/** Photos du colis avec le bordereau : déposées après le paiement, depuis la page de suivi. */
export default function PhotosColis({ t, reference, courriel, onEnvoyees }: { t: Dict["devis"]; reference: string; courriel: string; onEnvoyees: () => void }) {
  const [photos, setPhotos] = useState(SANS_PHOTOS);
  const [enCours, setEnCours] = useState<ClePhoto[]>([]); // photos en cours de réduction
  const [erreurPhoto, setErreurPhoto] = useState(false);
  const [envoi, setEnvoi] = useState(false);
  const [echec, setEchec] = useState(false);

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

  const envoyer = async (e: React.FormEvent) => {
    e.preventDefault();
    if (envoi) return;
    setEnvoi(true); // Seuil de Doherty : retour visuel immédiat.
    setEchec(false);
    const corps = new FormData();
    corps.set("reference", reference);
    corps.set("courriel", courriel);
    Object.values(photos).forEach((p, i) => p && corps.append("photos[]", p.blob, `photo-${i + 1}.jpg`));
    const r = await fetch("/api/photos", { method: "POST", body: corps }).catch(() => null);
    setEnvoi(false);
    if (!r?.ok) return setEchec(true);
    onEnvoyees();
  };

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

  const groupe = (sorte: "metre" | "balance", titre: string, aide: string, cases: [ClePhoto, string][]) => (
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
    <form onSubmit={envoyer} className="mt-6 space-y-4 border-t border-line pt-6">
      <h2 className="text-xl font-medium text-navy">{t.preuves}</h2>
      <p role="note" className="rounded-xl border-2 border-brand-red p-4 text-sm font-semibold text-navy">{t.avertissement}</p>
      <p className="text-sm text-body">{t.preuvesAide}</p>
      {groupe("metre", t.photoMetre, t.aideMetre, [
        ["longueur", sansUnite(t.longueur)],
        ["hauteur", sansUnite(t.hauteur)],
        ["largeur", sansUnite(t.largeur)],
      ])}
      {groupe("balance", t.photoBalance, t.aideBalance, [["balance", t.poidsPhoto]])}
      <div aria-live="polite">
        {erreurPhoto && <p role="alert" className="text-sm font-semibold text-brand-red">{t.photoErreur}</p>}
        {echec && <p role="alert" className="text-sm font-semibold text-brand-red">{t.photosEchec}</p>}
      </div>
      <button type="submit" disabled={enCours.length > 0 || envoi} aria-busy={envoi} className={`${bouton} sm:w-auto sm:min-w-56`}>
        {(enCours.length > 0 || envoi) && <Loader2 aria-hidden className="mr-2 h-4 w-4 animate-spin" />}
        {envoi ? t.photosEnvoi : t.photosEnvoyer}
      </button>
    </form>
  );
}
