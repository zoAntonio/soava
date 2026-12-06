import { estimer, PAYS, zoneDe } from "@/lib/tarifs";

// Demande de devis : recalcule le prix côté serveur puis l'envoie par courriel
// à l'équipe via l'API Resend (https://resend.com). Variables d'environnement :
// RESEND_API_KEY, DEVIS_DESTINATAIRE, et DEVIS_EXPEDITEUR une fois le domaine vérifié.

const texte = (v: unknown, max: number) => (typeof v === "string" ? v.replace(/\s+/g, " ").trim().slice(0, max) : "");
const nombre = (v: unknown, max: number) => {
  const n = Number(v);
  return n > 0 && n <= max ? n : NaN;
};
const MOTIFS: Record<string, string> = { cadeau: "Cadeau", personnel: "Effets personnels", vente: "Marchandise vendue" };

export async function POST(request: Request) {
  const d = await request.json().catch(() => null);
  if (!d || typeof d !== "object") return Response.json({ erreur: "requete" }, { status: 400 });
  // Champ piège invisible : seuls les robots le remplissent.
  if (d.site) return Response.json({ ok: true });

  const f = {
    pays: texte(d.pays, 2),
    poids: nombre(d.poids, 1000),
    longueur: nombre(d.longueur, 400),
    largeur: nombre(d.largeur, 400),
    hauteur: nombre(d.hauteur, 400),
    nom: texte(d.nom, 120),
    courriel: texte(d.courriel, 200),
    telephone: texte(d.telephone, 40),
    destNom: texte(d.destNom, 120),
    destTelephone: texte(d.destTelephone, 40),
    destRue: texte(d.destRue, 200),
    destVille: texte(d.destVille, 100),
    destCode: texte(d.destCode, 40),
    motif: MOTIFS[texte(d.motif, 20)],
    remarque: texte(d.remarque, 500),
  };
  const brut: Record<string, unknown>[] = Array.isArray(d.articles) ? d.articles.slice(0, 10) : [];
  const articles = brut.map((a) => ({
    description: texte(a?.description, 200),
    quantite: nombre(a?.quantite, 1000),
    valeur: nombre(a?.valeur, 100000),
  }));
  const zone = zoneDe(f.pays);
  const valide =
    zone &&
    [f.poids, f.longueur, f.largeur, f.hauteur].every(Number.isFinite) &&
    f.nom && f.telephone && f.destNom && f.destTelephone && f.destRue && f.destVille && f.destCode && f.motif &&
    articles.length > 0 &&
    articles.every((a) => a.description && Number.isInteger(a.quantite) && Number.isFinite(a.valeur)) &&
    d.interdit &&
    /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.courriel);
  if (!valide) return Response.json({ erreur: "champs" }, { status: 400 });

  const cle = process.env.RESEND_API_KEY;
  const destinataire = process.env.DEVIS_DESTINATAIRE;
  if (!cle || !destinataire) {
    console.error("Devis : RESEND_API_KEY ou DEVIS_DESTINATAIRE manquant");
    return Response.json({ erreur: "config" }, { status: 500 });
  }

  const e = estimer({ zone, poids: f.poids, longueur: f.longueur, largeur: f.largeur, hauteur: f.hauteur });
  const ar = (n: number) => `${Math.round(n).toLocaleString("fr-FR")} Ar`;
  const kg = (n: number) => `${n.toFixed(2)} kg`;
  const cad = (n: number) => `${n.toLocaleString("fr-CA", { minimumFractionDigits: 2, maximumFractionDigits: 2 })} CAD`;
  const nomPays = PAYS.find((p) => p[0] === f.pays)?.[1];
  const valeurTotale = articles.reduce((somme, a) => somme + a.quantite * a.valeur, 0);

  const corps = [
    "Nouvelle demande de devis",
    "",
    "CLIENT (le client apporte le colis à l'un de nos bureaux)",
    `Nom : ${f.nom}`,
    `Courriel : ${f.courriel}`,
    `Téléphone : ${f.telephone}`,
    "",
    "DESTINATAIRE",
    `Nom : ${f.destNom}`,
    `Téléphone : ${f.destTelephone}`,
    `Adresse : ${f.destRue}`,
    `Ville : ${f.destVille}`,
    `Quartier / code postal : ${f.destCode}`,
    `Pays : ${nomPays} (${f.pays}), zone ${zone}`,
    "",
    "CONTENU (facture douanière, origine : Canada)",
    ...articles.map((a, i) => `${i + 1}. ${a.description} : ${a.quantite} × ${cad(a.valeur)}`),
    `Valeur totale déclarée : ${cad(valeurTotale)}`,
    `Motif de l'envoi : ${f.motif}`,
    "Le client confirme l'absence d'articles interdits.",
    ...(f.remarque ? [`Remarque du client : ${f.remarque}`] : []),
    "",
    "COLIS",
    `Poids réel : ${kg(f.poids)}`,
    `Dimensions : ${f.longueur} × ${f.largeur} × ${f.hauteur} cm`,
    `Poids volumétrique : ${kg(e.volumetrique)}`,
    `Poids facturé : ${kg(e.facture)}`,
    "",
    "ESTIMATION (interne, ne pas transférer telle quelle)",
    `Transport : ${ar(e.transport)}`,
    `Surcharge carburant : ${ar(e.carburant)}`,
    `Marge : ${ar(e.marge)}`,
    `Total affiché au client : ${ar(e.total)}`,
    "",
    "Répondre à ce courriel écrit directement au client.",
  ].join("\n");

  const r = await fetch("https://api.resend.com/emails", {
    method: "POST",
    headers: { Authorization: `Bearer ${cle}`, "Content-Type": "application/json" },
    body: JSON.stringify({
      from: process.env.DEVIS_EXPEDITEUR || "Soava Devis <onboarding@resend.dev>",
      to: [destinataire],
      reply_to: f.courriel,
      subject: `Demande de devis : ${f.nom} → ${nomPays} (${ar(e.total)})`,
      text: corps,
    }),
  });
  if (!r.ok) {
    console.error("Devis : échec Resend", r.status, await r.text());
    return Response.json({ erreur: "envoi" }, { status: 502 });
  }
  return Response.json({ ok: true });
}
