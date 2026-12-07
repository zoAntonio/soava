import { appelerBackend } from "@/lib/backend";

// Le prix est calculé par le backend ; ici on ne fait que transmettre.
export async function POST(request: Request) {
  const d = await request.json().catch(() => null);
  if (!d || typeof d !== "object") return Response.json({ erreur: "requete" }, { status: 400 });
  return appelerBackend("estimation", { pays: d.pays, poids: d.poids, longueur: d.longueur, largeur: d.largeur, hauteur: d.hauteur }, request);
}
