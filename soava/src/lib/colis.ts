// Prototype : données fictives et règles métier du suivi de colis. Aucun serveur.

export const STATUTS = {
  EN_ATTENTE_COLLECTE: { label: "En attente de collecte", etape: 0, ton: "bg-slate-100 text-slate-700 ring-slate-300" },
  RECU_CANADA: { label: "Reçu au Canada", etape: 0, ton: "bg-amber-50 text-amber-800 ring-amber-300" },
  EN_VERIFICATION: { label: "En cours de vérification", etape: 1, ton: "bg-orange-100 text-orange-800 ring-orange-300" },
  PRET_EXPEDITION: { label: "Prêt pour expédition", etape: 1, ton: "bg-violet-50 text-violet-800 ring-violet-300" },
  EN_TRANSIT: { label: "En transit vers Madagascar", etape: 2, ton: "bg-blue-100 text-blue-800 ring-blue-300" },
  ARRIVE_MADAGASCAR: { label: "Arrivé à Madagascar (douane)", etape: 3, ton: "bg-indigo-50 text-indigo-800 ring-indigo-300" },
  PRET_LIVRAISON: { label: "Prêt pour retrait ou livraison", etape: 3, ton: "bg-teal-50 text-teal-800 ring-teal-300" },
  LIVRE: { label: "Livré", etape: 4, ton: "bg-green-100 text-green-800 ring-green-300" },
} as const;

export type Statut = keyof typeof STATUTS;
export const ORDRE = Object.keys(STATUTS) as Statut[];
export const ETAPES = ["Collecte au Canada", "Vérification", "Transport", "Madagascar", "Livré"];

export const TRANSPORTEURS = ["DHL", "FedEx", "UPS", "Fret aérien", "Fret maritime"];
export const POINTS_COLLECTE = ["Ottawa", "Montréal", "Québec"];
export const DESTINATIONS = ["Antananarivo", "Toamasina", "Mahajanga", "Antsirabe", "Toliara"];

export type Evenement = { date: string; statut: Statut; note: string; interne: boolean };

export type Colis = {
  code: string;
  client: string;
  contenu: string;
  collecte: string;
  destination: string;
  transporteur: string;
  statut: Statut;
  noteVerification: string;
  evenements: Evenement[]; // du plus ancien au plus récent
};

const ev = (date: string, statut: Statut, note = "", interne = false): Evenement => ({ date, statut, note, interne });

function colis(
  code: string,
  client: string,
  contenu: string,
  collecte: string,
  destination: string,
  transporteur: string,
  noteVerification: string,
  evenements: Evenement[],
): Colis {
  return { code, client, contenu, collecte, destination, transporteur, noteVerification, evenements, statut: evenements[evenements.length - 1].statut };
}

export const COLIS_EXEMPLES: Colis[] = [
  colis("MDG-CA-001", "Client exemple A", "Ordinateur portable et accessoires", "Montréal", "Antananarivo", "DHL", "Emballage intact, contenu conforme à la déclaration.", [
    ev("2026-11-18T14:10:00Z", "EN_ATTENTE_COLLECTE", "Colis annoncé."),
    ev("2026-11-20T15:30:00Z", "RECU_CANADA", "Déposé au point de collecte de Montréal."),
    ev("2026-11-21T13:00:00Z", "EN_VERIFICATION"),
    ev("2026-11-23T16:45:00Z", "PRET_EXPEDITION", "Emballage intact, contenu conforme à la déclaration."),
    ev("2026-11-23T17:00:00Z", "PRET_EXPEDITION", "Valeur déclarée à confirmer pour l'assurance.", true),
    ev("2026-11-27T19:20:00Z", "EN_TRANSIT", "Remis à DHL."),
  ]),
  colis("MDG-CA-002", "Client exemple B", "Vêtements et chaussures (2 cartons)", "Ottawa", "Toamasina", "", "Contrôle du contenu en cours.", [
    ev("2026-11-29T15:00:00Z", "EN_ATTENTE_COLLECTE", "Colis annoncé."),
    ev("2026-12-01T16:15:00Z", "RECU_CANADA", "Reçu au point de collecte d'Ottawa."),
    ev("2026-12-02T14:40:00Z", "EN_VERIFICATION", "Contrôle du contenu en cours."),
  ]),
  colis("MDG-CA-003", "Client exemple C", "Pièces automobiles", "Québec", "Antananarivo", "FedEx", "Conforme. Carton renforcé avant expédition.", [
    ev("2026-10-26T14:00:00Z", "EN_ATTENTE_COLLECTE", "Colis annoncé."),
    ev("2026-10-28T15:00:00Z", "RECU_CANADA"),
    ev("2026-10-29T15:00:00Z", "EN_VERIFICATION"),
    ev("2026-10-30T18:00:00Z", "PRET_EXPEDITION", "Conforme. Carton renforcé avant expédition."),
    ev("2026-11-02T17:00:00Z", "EN_TRANSIT", "Remis à FedEx."),
    ev("2026-11-12T08:00:00Z", "ARRIVE_MADAGASCAR", "Dédouanement en cours."),
    ev("2026-11-16T07:30:00Z", "PRET_LIVRAISON"),
    ev("2026-11-17T11:00:00Z", "LIVRE", "Remis en main propre à Antananarivo."),
  ]),
  colis("MDG-CA-004", "Client exemple D", "Livres scolaires", "Montréal", "Antsirabe", "", "", [
    ev("2026-12-02T18:00:00Z", "EN_ATTENTE_COLLECTE", "Colis annoncé."),
  ]),
  colis("MDG-CA-005", "Client exemple E", "Petit électroménager", "Ottawa", "Mahajanga", "Fret aérien", "Conforme.", [
    ev("2026-11-10T15:00:00Z", "RECU_CANADA"),
    ev("2026-11-13T15:00:00Z", "PRET_EXPEDITION", "Conforme."),
    ev("2026-11-17T15:00:00Z", "EN_TRANSIT"),
    ev("2026-11-30T06:00:00Z", "ARRIVE_MADAGASCAR", "En attente du dédouanement."),
  ]),
];

export type Maj = { statut: Statut; transporteur: string; commentaire: string; interne: boolean };

const NOTE_VERIF: Statut[] = ["RECU_CANADA", "EN_VERIFICATION", "PRET_EXPEDITION"];

/** Applique une mise à jour admin : tout changement ajoute un événement horodaté. */
export function appliquerMaj(c: Colis, maj: Maj, date: string): Colis {
  const note = maj.commentaire.trim();
  const noteVisible = note && !maj.interne && NOTE_VERIF.includes(maj.statut);
  return {
    ...c,
    statut: maj.statut,
    transporteur: maj.transporteur,
    noteVerification: noteVisible ? note : c.noteVerification,
    evenements: [...c.evenements, { date, statut: maj.statut, note, interne: maj.interne && !!note }],
  };
}

export function prochainCode(liste: Colis[]) {
  const max = Math.max(0, ...liste.map((c) => Number(c.code.split("-").pop()) || 0));
  return `MDG-CA-${String(max + 1).padStart(3, "0")}`;
}

export const formatDate = (iso: string) =>
  new Intl.DateTimeFormat("fr-CA", { dateStyle: "medium", timeStyle: "short" }).format(new Date(iso));
