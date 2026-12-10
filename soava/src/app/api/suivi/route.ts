import { appelerBackend } from "@/lib/backend";

// État d'un colis à partir de son numéro et du courriel de la commande ; le backend ne renvoie aucune donnée personnelle.
export async function POST(request: Request) {
  const d = await request.json().catch(() => null);
  if (!d || typeof d !== "object") return Response.json({ erreur: "requete" }, { status: 400 });
  return appelerBackend("suivi", { reference: d.reference, courriel: d.courriel }, request);
}
