import { appelerBackend } from "@/lib/backend";

// Demande de devis : le backend valide, recalcule le prix, enregistre la demande et prévient l'équipe par courriel.
export async function POST(request: Request) {
  const d = await request.json().catch(() => null);
  if (!d || typeof d !== "object") return Response.json({ erreur: "requete" }, { status: 400 });
  // Champ piège invisible : seuls les robots le remplissent.
  if (d.site) return Response.json({ ok: true });
  return appelerBackend("devis", d, request);
}
