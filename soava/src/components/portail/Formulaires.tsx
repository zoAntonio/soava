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
  prochainCode,
  type Colis,
  type Statut,
} from "@/lib/colis";
import { enregistrerColis, useColis } from "./store";
import { Modale, bouton, boutonSecondaire, champ } from "./ui";

const etiquette = "block text-sm font-semibold text-navy";

type Props = { onClose: () => void; onFait: (message: string) => void };

function Actions({ onClose, libelle, desactive }: { onClose: () => void; libelle: string; desactive?: boolean }) {
  return (
    <div className="flex justify-end gap-2 pt-2">
      <button type="button" onClick={onClose} className={boutonSecondaire}>
        Annuler
      </button>
      <button type="submit" disabled={desactive} className={bouton}>
        {libelle}
      </button>
    </div>
  );
}

export function MiseAJour({ colis, onClose, onFait }: Props & { colis: Colis }) {
  const liste = useColis();
  const [statut, setStatut] = useState<Statut>(colis.statut);
  const [transporteur, setTransporteur] = useState(colis.transporteur);
  const [commentaire, setCommentaire] = useState("");
  const [interne, setInterne] = useState(false);

  const inchange = statut === colis.statut && transporteur === colis.transporteur && !commentaire.trim();
  // À partir de l'expédition, le transporteur est obligatoire.
  const transporteurRequis = ORDRE.indexOf(statut) >= ORDRE.indexOf("EN_TRANSIT");

  return (
    <Modale titre={`Mettre à jour ${colis.code}`} onClose={onClose}>
      <form
        className="space-y-4"
        onSubmit={(e) => {
          e.preventDefault();
          const maj = appliquerMaj(colis, { statut, transporteur, commentaire, interne }, new Date().toISOString());
          enregistrerColis(liste.map((c) => (c.code === colis.code ? maj : c)));
          onFait(`${colis.code} mis à jour : ${STATUTS[statut].label}.`);
        }}
      >
        <label className={etiquette}>
          Statut
          <select value={statut} onChange={(e) => setStatut(e.target.value as Statut)} className={`${champ} mt-1 font-normal`}>
            {ORDRE.map((s) => (
              <option key={s} value={s}>
                {STATUTS[s].label}
              </option>
            ))}
          </select>
        </label>
        <label className={etiquette}>
          Transporteur {transporteurRequis && <span className="font-normal text-body">(obligatoire)</span>}
          <select required={transporteurRequis} value={transporteur} onChange={(e) => setTransporteur(e.target.value)} className={`${champ} mt-1 font-normal`}>
            <option value="">Pas encore attribué</option>
            {TRANSPORTEURS.map((t) => (
              <option key={t}>{t}</option>
            ))}
          </select>
        </label>
        <label className={etiquette}>
          Commentaire de vérification ou de suivi
          <textarea
            rows={3}
            value={commentaire}
            onChange={(e) => setCommentaire(e.target.value)}
            placeholder="Ex. Emballage intact, contenu conforme."
            className={`${champ} mt-1 font-normal`}
          />
        </label>
        <label className="flex items-center gap-2 text-sm text-navy">
          <input type="checkbox" checked={interne} onChange={(e) => setInterne(e.target.checked)} className="h-4 w-4" />
          Note interne (le client ne la voit pas)
        </label>
        {/* Une note interne seule ne doit pas masquer au client un changement de statut. */}
        {interne && statut !== colis.statut && (
          <p className="text-sm text-orange-800">Le client verra le nouveau statut, mais pas ce commentaire.</p>
        )}

        <Actions onClose={onClose} libelle="Enregistrer" desactive={inchange} />
      </form>

      <details className="mt-5 border-t border-line pt-4 text-sm">
        <summary className="cursor-pointer font-semibold">Historique complet ({colis.evenements.length})</summary>
        <ul className="mt-3 space-y-3">
          {[...colis.evenements].reverse().map((e, i) => (
            <li key={`${e.date}-${i}`}>
              <p className="font-semibold">
                {STATUTS[e.statut].label}
                {e.interne && <span className="ml-2 rounded bg-orange-100 px-1.5 py-0.5 text-xs text-orange-800">Interne</span>}
              </p>
              <p className="text-xs text-body">{formatDate(e.date)}</p>
              {e.note && <p className="text-body">{e.note}</p>}
            </li>
          ))}
        </ul>
      </details>
    </Modale>
  );
}

export function NouveauColis({ onClose, onFait }: Props) {
  const liste = useColis();

  return (
    <Modale titre="Nouveau colis" onClose={onClose}>
      <form
        className="space-y-4"
        onSubmit={(e) => {
          e.preventDefault();
          const f = new FormData(e.currentTarget);
          const valeur = (cle: string) => String(f.get(cle) ?? "").trim();
          const code = prochainCode(liste);
          const statut: Statut = "EN_ATTENTE_COLLECTE";
          enregistrerColis([
            {
              code,
              client: valeur("client"),
              contenu: valeur("contenu"),
              collecte: valeur("collecte"),
              destination: valeur("destination"),
              transporteur: "",
              statut,
              noteVerification: "",
              evenements: [{ date: new Date().toISOString(), statut, note: "Colis enregistré.", interne: false }],
            },
            ...liste,
          ]);
          onFait(`Colis ${code} enregistré.`);
        }}
      >
        <label className={etiquette}>
          Nom du client
          <input name="client" required pattern=".*\S.*" className={`${champ} mt-1 font-normal`} />
        </label>
        <label className={etiquette}>
          Contenu du colis
          <input name="contenu" required pattern=".*\S.*" className={`${champ} mt-1 font-normal`} />
        </label>
        <div className="grid gap-4 sm:grid-cols-2">
          <label className={etiquette}>
            Point de collecte
            <select name="collecte" className={`${champ} mt-1 font-normal`}>
              {POINTS_COLLECTE.map((v) => (
                <option key={v}>{v}</option>
              ))}
            </select>
          </label>
          <label className={etiquette}>
            Destination
            <select name="destination" className={`${champ} mt-1 font-normal`}>
              {DESTINATIONS.map((v) => (
                <option key={v}>{v}</option>
              ))}
            </select>
          </label>
        </div>
        <Actions onClose={onClose} libelle="Enregistrer le colis" />
      </form>
    </Modale>
  );
}
