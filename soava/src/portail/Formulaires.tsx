"use client";

import { useState } from "react";
import {
  DESTINATIONS,
  ORDRE,
  POINTS_COLLECTE,
  STATUTS,
  TRANSPORTEURS,
  appliquerMaj,
  formatDate,
  nomTransporteur,
  tx,
  type Colis,
  type Compte,
  type Statut,
} from "@/portail/colis";
import { paginer } from "@/lib/pagination";
import { Pagination } from "./Pagination";
import { ajouterColis, modifierColis, useComptesPagines, useLang } from "./store";
import { useT } from "./textes";
import { Modale, bouton, boutonSecondaire, champ } from "./ui";

const etiquette = "block text-sm font-semibold text-navy";

type Props = { onClose: () => void; onFait: (message: string) => void };

function Actions({ onClose, libelle, desactive }: { onClose: () => void; libelle: string; desactive?: boolean }) {
  const t = useT();
  return (
    <div className="flex justify-end gap-2 pt-2">
      <button type="button" onClick={onClose} className={boutonSecondaire}>
        {t.form.annuler}
      </button>
      <button type="submit" disabled={desactive} className={bouton}>
        {libelle}
      </button>
    </div>
  );
}

export function MiseAJour({ colis, onClose, onFait }: Props & { colis: Colis }) {
  const t = useT();
  const lang = useLang();
  const [statut, setStatut] = useState<Statut>(colis.statut);
  const [transporteur, setTransporteur] = useState(colis.transporteur);
  const [commentaire, setCommentaire] = useState("");
  const [interne, setInterne] = useState(false);
  const [page, setPage] = useState(1);
  const historique = paginer([...colis.evenements].reverse(), { page });

  const inchange = statut === colis.statut && transporteur === colis.transporteur && !commentaire.trim();
  // À partir de l'expédition, le transporteur est obligatoire.
  const transporteurRequis = ORDRE.indexOf(statut) >= ORDRE.indexOf("EN_TRANSIT");

  return (
    <Modale titre={`${t.form.titreMaj} ${colis.code}`} onClose={onClose}>
      <form
        className="space-y-4"
        onSubmit={(e) => {
          e.preventDefault();
          modifierColis(appliquerMaj(colis, { statut, transporteur, commentaire, interne }, new Date().toISOString()));
          onFait(`${colis.code} ${t.form.misAJour} ${STATUTS[statut].label[lang]}.`);
        }}
      >
        <label className={etiquette}>
          {t.form.statut}
          <select value={statut} onChange={(e) => setStatut(e.target.value as Statut)} className={`${champ} mt-1 font-normal`}>
            {ORDRE.map((s) => (
              <option key={s} value={s}>
                {STATUTS[s].label[lang]}
              </option>
            ))}
          </select>
        </label>
        <label className={etiquette}>
          {t.form.transporteur} {transporteurRequis && <span className="font-normal text-body">{t.form.obligatoire}</span>}
          <select required={transporteurRequis} value={transporteur} onChange={(e) => setTransporteur(e.target.value)} className={`${champ} mt-1 font-normal`}>
            <option value="">{t.suivi.pasTransporteur}</option>
            {TRANSPORTEURS.map((nom) => (
              <option key={nom} value={nom}>
                {nomTransporteur(nom, lang)}
              </option>
            ))}
          </select>
        </label>
        <label className={etiquette}>
          {t.form.commentaire}
          <textarea
            rows={3}
            value={commentaire}
            onChange={(e) => setCommentaire(e.target.value)}
            placeholder={t.form.exempleCommentaire}
            className={`${champ} mt-1 font-normal`}
          />
        </label>
        <label className="flex items-center gap-2 text-sm text-navy">
          <input type="checkbox" checked={interne} onChange={(e) => setInterne(e.target.checked)} className="h-4 w-4" />
          {t.form.interne}
        </label>
        {/* Une note interne seule ne doit pas masquer au client un changement de statut. */}
        {interne && statut !== colis.statut && (
          <p className="text-sm text-orange-800">{t.form.avisInterne}</p>
        )}

        <Actions onClose={onClose} libelle={t.form.enregistrer} desactive={inchange} />
      </form>

      <details className="mt-5 border-t border-line pt-4 text-sm">
        <summary className="cursor-pointer font-semibold">{t.form.historiqueComplet} ({colis.evenements.length})</summary>
        <ul className="mt-3 space-y-3">
          {historique.elements.map((e, i) => (
            <li key={`${e.date}-${i}`}>
              <p className="font-semibold">
                {STATUTS[e.statut].label[lang]}
                {e.interne && <span className="ml-2 rounded bg-orange-100 px-1.5 py-0.5 text-xs text-orange-800">{t.form.badgeInterne}</span>}
              </p>
              <p className="text-xs text-body">{formatDate(e.date, lang)}</p>
              {e.note && <p className="text-body">{tx(e.note, lang)}</p>}
            </li>
          ))}
        </ul>
        <Pagination {...historique} onPage={setPage} />
      </details>
    </Modale>
  );
}

/** Choix d'un client : recherche et pages, jamais la liste entière dans le menu. */
function ChoixClient() {
  const t = useT();
  const [recherche, setRecherche] = useState("");
  const [page, setPage] = useState(1);
  const [choisi, setChoisi] = useState<Compte | null>(null);
  const resultat = useComptesPagines({ role: "client", recherche, page });
  // Le client retenu reste proposé même s'il n'est pas sur la page affichée.
  const options = choisi && !resultat.elements.some((c) => c.courriel === choisi.courriel) ? [choisi, ...resultat.elements] : resultat.elements;

  return (
    <div className="space-y-2">
      <input
        type="search"
        value={recherche}
        onChange={(e) => {
          setRecherche(e.target.value);
          setPage(1);
        }}
        // Entrée sert à chercher, pas à enregistrer le colis.
        onKeyDown={(e) => e.key === "Enter" && e.preventDefault()}
        aria-label={t.form.chercherClient}
        placeholder={t.form.chercherClient}
        className={champ}
      />
      <label className={etiquette}>
        {t.form.client}
        <select
          name="client"
          required
          value={choisi?.nom ?? ""}
          onChange={(e) => setChoisi(options.find((c) => c.nom === e.target.value) ?? null)}
          className={`${champ} mt-1 font-normal`}
        >
          <option value="">{resultat.total ? t.form.choisirClient : t.form.aucunClient}</option>
          {options.map((c) => (
            <option key={c.courriel} value={c.nom}>
              {c.nom} ({c.courriel})
            </option>
          ))}
        </select>
      </label>
      <Pagination {...resultat} onPage={setPage} />
    </div>
  );
}

export function NouveauColis({ onClose, onFait }: Props) {
  const t = useT();

  return (
    <Modale titre={t.admin.nouveau} onClose={onClose}>
      <form
        className="space-y-4"
        onSubmit={(e) => {
          e.preventDefault();
          const f = new FormData(e.currentTarget);
          const valeur = (cle: string) => String(f.get(cle) ?? "").trim();
          const statut: Statut = "EN_ATTENTE_COLLECTE";
          const code = ajouterColis({
            client: valeur("client"),
            contenu: valeur("contenu"),
            collecte: valeur("collecte"),
            destination: valeur("destination"),
            transporteur: "",
            statut,
            noteVerification: "",
            evenements: [{ date: new Date().toISOString(), statut, note: { fr: "Colis enregistré.", en: "Parcel registered." }, interne: false }],
          });
          onFait(`${t.form.cree} ${code}`);
        }}
      >
        <ChoixClient />
        <label className={etiquette}>
          {t.form.contenu}
          <input name="contenu" required pattern=".*\S.*" className={`${champ} mt-1 font-normal`} />
        </label>
        <div className="grid gap-4 sm:grid-cols-2">
          <label className={etiquette}>
            {t.suivi.collecte}
            <select name="collecte" className={`${champ} mt-1 font-normal`}>
              {POINTS_COLLECTE.map((v) => (
                <option key={v}>{v}</option>
              ))}
            </select>
          </label>
          <label className={etiquette}>
            {t.suivi.destination}
            <select name="destination" className={`${champ} mt-1 font-normal`}>
              {DESTINATIONS.map((v) => (
                <option key={v}>{v}</option>
              ))}
            </select>
          </label>
        </div>
        <Actions onClose={onClose} libelle={t.form.enregistrerColis} />
      </form>
    </Modale>
  );
}
