import { appelerBackend } from "@/lib/backend";

// Photos du colis après paiement : le backend retrouve la commande par numéro et courriel, puis valide les fichiers.
export async function POST(request: Request) {
  const f = await request.formData().catch(() => null);
  if (!f) return Response.json({ erreur: "requete" }, { status: 400 });
  return appelerBackend("photos", f, request);
}
