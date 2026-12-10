import { appelerBackend } from "@/lib/backend";

// Commande avec ses photos : le backend valide, recalcule le prix, enregistre et renvoie la page de paiement.
export async function POST(request: Request) {
  const f = await request.formData().catch(() => null);
  if (!f) return Response.json({ erreur: "requete" }, { status: 400 });
  // Champ piège invisible : seuls les robots le remplissent.
  if (f.get("site")) return Response.json({ ok: true });
  return appelerBackend("devis", f, request);
}
