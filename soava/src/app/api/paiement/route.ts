import { appelerBackend } from "@/lib/backend";

// Le paiement est-il bien arrivé au backend (webhook Stripe) ? Réponse : { paye: boolean }.
export async function POST(request: Request) {
  const d = await request.json().catch(() => null);
  if (!d || typeof d !== "object") return Response.json({ erreur: "requete" }, { status: 400 });
  return appelerBackend("paiement/etat", { reference: d.reference, session_id: typeof d.session_id === "string" ? d.session_id : null }, request);
}
