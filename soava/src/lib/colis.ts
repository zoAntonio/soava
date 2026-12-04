// Prototype : données fictives et règles métier du suivi de colis. Aucun serveur.

export type Lang = "fr" | "en";
/** Texte saisi (une seule langue) ou texte de démonstration traduit. */
export type Texte = string | Record<Lang, string>;
export const tx = (texte: Texte, lang: Lang) => (typeof texte === "string" ? texte : texte[lang]);
const t = (fr: string, en: string): Texte => ({ fr, en });

export const STATUTS = {
  EN_ATTENTE_COLLECTE: { label: { fr: "En attente de collecte", en: "Awaiting drop-off" }, etape: 0, ton: "bg-slate-100 text-slate-700 ring-slate-300" },
  RECU_CANADA: { label: { fr: "Reçu au Canada", en: "Received in Canada" }, etape: 0, ton: "bg-amber-50 text-amber-800 ring-amber-300" },
  EN_VERIFICATION: { label: { fr: "En cours de vérification", en: "Being checked" }, etape: 1, ton: "bg-orange-100 text-orange-800 ring-orange-300" },
  PRET_EXPEDITION: { label: { fr: "Prêt pour expédition", en: "Ready to ship" }, etape: 1, ton: "bg-violet-50 text-violet-800 ring-violet-300" },
  EN_TRANSIT: { label: { fr: "En transit vers Madagascar", en: "In transit to Madagascar" }, etape: 2, ton: "bg-blue-100 text-blue-800 ring-blue-300" },
  ARRIVE_MADAGASCAR: { label: { fr: "Arrivé à Madagascar (douane)", en: "Arrived in Madagascar (customs)" }, etape: 3, ton: "bg-indigo-50 text-indigo-800 ring-indigo-300" },
  PRET_LIVRAISON: { label: { fr: "Prêt pour retrait ou livraison", en: "Ready for pickup or delivery" }, etape: 3, ton: "bg-teal-50 text-teal-800 ring-teal-300" },
  LIVRE: { label: { fr: "Livré", en: "Delivered" }, etape: 4, ton: "bg-green-100 text-green-800 ring-green-300" },
} as const;

export type Statut = keyof typeof STATUTS;
export const ORDRE = Object.keys(STATUTS) as Statut[];
export const ETAPES: Record<Lang, string[]> = {
  fr: ["Collecte au Canada", "Vérification", "Transport", "Madagascar", "Livré"],
  en: ["Collection in Canada", "Check", "Transport", "Madagascar", "Delivered"],
};

export const TRANSPORTEURS = ["DHL", "FedEx", "UPS", "Fret aérien", "Fret maritime"];
export const POINTS_COLLECTE = ["Ottawa", "Montréal", "Québec"];
export const DESTINATIONS = ["Antananarivo", "Toamasina", "Mahajanga", "Antsirabe", "Toliara"];
// La valeur enregistrée reste en français ; seul l'affichage change.
export const nomTransporteur = (nom: string, lang: Lang) =>
  lang === "en" ? ({ "Fret aérien": "Air freight", "Fret maritime": "Sea freight" }[nom] ?? nom) : nom;

// Comptes fictifs du prototype (aucune vraie authentification). Le compte détermine l'interface affichée.
export type Role = "client" | "admin";
export type Compte = { courriel: string; motDePasse: string; nom: string; role: Role };
export const COMPTES: Compte[] = [
  { courriel: "client@demo.soava", motDePasse: "demo1234", nom: "Client exemple A", role: "client" },
  { courriel: "client2@demo.soava", motDePasse: "demo1234", nom: "Client exemple B", role: "client" },
  { courriel: "admin@demo.soava", motDePasse: "demo1234", nom: "Équipe SOAVA", role: "admin" },
];
export const CLIENTS = COMPTES.filter((c) => c.role === "client");
export const trouverCompte = (courriel: string, motDePasse: string) =>
  COMPTES.find((c) => c.courriel === courriel.trim().toLowerCase() && c.motDePasse === motDePasse);

export type Evenement = { date: string; statut: Statut; note: Texte; interne: boolean };

export type Colis = {
  code: string;
  client: string;
  contenu: Texte;
  collecte: string;
  destination: string;
  transporteur: string;
  statut: Statut;
  noteVerification: Texte;
  evenements: Evenement[]; // du plus ancien au plus récent
};

const ev = (date: string, statut: Statut, note: Texte = "", interne = false): Evenement => ({ date, statut, note, interne });

function colis(
  code: string,
  client: string,
  contenu: Texte,
  collecte: string,
  destination: string,
  transporteur: string,
  noteVerification: Texte,
  evenements: Evenement[],
): Colis {
  return { code, client, contenu, collecte, destination, transporteur, noteVerification, evenements, statut: evenements[evenements.length - 1].statut };
}

export const COLIS_EXEMPLES: Colis[] = [
  colis("MDG-CA-001", "Client exemple A", t("Ordinateur portable et accessoires", "Laptop and accessories"), "Montréal", "Antananarivo", "DHL", t("Emballage intact, contenu conforme à la déclaration.", "Packaging intact, contents match the declaration."), [
    ev("2026-11-18T14:10:00Z", "EN_ATTENTE_COLLECTE", t("Colis annoncé.", "Parcel announced.")),
    ev("2026-11-20T15:30:00Z", "RECU_CANADA", t("Déposé au point de collecte de Montréal.", "Dropped off at the Montreal collection point.")),
    ev("2026-11-21T13:00:00Z", "EN_VERIFICATION"),
    ev("2026-11-23T16:45:00Z", "PRET_EXPEDITION", t("Emballage intact, contenu conforme à la déclaration.", "Packaging intact, contents match the declaration.")),
    ev("2026-11-23T17:00:00Z", "PRET_EXPEDITION", t("Valeur déclarée à confirmer pour l'assurance.", "Declared value to be confirmed for insurance."), true),
    ev("2026-11-27T19:20:00Z", "EN_TRANSIT", t("Remis à DHL.", "Handed to DHL.")),
  ]),
  colis("MDG-CA-002", "Client exemple A", t("Vêtements et chaussures (2 cartons)", "Clothes and shoes (2 boxes)"), "Ottawa", "Toamasina", "", t("Contrôle du contenu en cours.", "Contents check in progress."), [
    ev("2026-11-29T15:00:00Z", "EN_ATTENTE_COLLECTE", t("Colis annoncé.", "Parcel announced.")),
    ev("2026-12-01T16:15:00Z", "RECU_CANADA", t("Reçu au point de collecte d'Ottawa.", "Received at the Ottawa collection point.")),
    ev("2026-12-02T14:40:00Z", "EN_VERIFICATION", t("Contrôle du contenu en cours.", "Contents check in progress.")),
  ]),
  colis("MDG-CA-003", "Client exemple A", t("Pièces automobiles", "Car parts"), "Québec", "Antananarivo", "FedEx", t("Conforme. Carton renforcé avant expédition.", "Compliant. Box reinforced before shipping."), [
    ev("2026-10-26T14:00:00Z", "EN_ATTENTE_COLLECTE", t("Colis annoncé.", "Parcel announced.")),
    ev("2026-10-28T15:00:00Z", "RECU_CANADA"),
    ev("2026-10-29T15:00:00Z", "EN_VERIFICATION"),
    ev("2026-10-30T18:00:00Z", "PRET_EXPEDITION", t("Conforme. Carton renforcé avant expédition.", "Compliant. Box reinforced before shipping.")),
    ev("2026-11-02T17:00:00Z", "EN_TRANSIT", t("Remis à FedEx.", "Handed to FedEx.")),
    ev("2026-11-12T08:00:00Z", "ARRIVE_MADAGASCAR", t("Dédouanement en cours.", "Customs clearance in progress.")),
    ev("2026-11-16T07:30:00Z", "PRET_LIVRAISON"),
    ev("2026-11-17T11:00:00Z", "LIVRE", t("Remis en main propre à Antananarivo.", "Delivered by hand in Antananarivo.")),
  ]),
  colis("MDG-CA-004", "Client exemple B", t("Livres scolaires", "School books"), "Montréal", "Antsirabe", "", "", [
    ev("2026-12-02T18:00:00Z", "EN_ATTENTE_COLLECTE", t("Colis annoncé.", "Parcel announced.")),
  ]),
  colis("MDG-CA-005", "Client exemple B", t("Petit électroménager", "Small appliances"), "Ottawa", "Mahajanga", "Fret aérien", t("Conforme.", "Compliant."), [
    ev("2026-11-10T15:00:00Z", "RECU_CANADA"),
    ev("2026-11-13T15:00:00Z", "PRET_EXPEDITION", t("Conforme.", "Compliant.")),
    ev("2026-11-17T15:00:00Z", "EN_TRANSIT"),
    ev("2026-11-30T06:00:00Z", "ARRIVE_MADAGASCAR", t("En attente du dédouanement.", "Awaiting customs clearance.")),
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

export const formatDate = (iso: string, lang: Lang) =>
  new Intl.DateTimeFormat(lang === "fr" ? "fr-CA" : "en-CA", { dateStyle: "medium", timeStyle: "short" }).format(new Date(iso));
