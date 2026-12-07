// Appel du backend Laravel, uniquement depuis le serveur du site : l'adresse et la clé ne vont jamais au navigateur.
// Variables : BACKEND_URL, BACKEND_KEY (= SITE_API_KEY de soava-api/.env).
export async function appelerBackend(chemin: string, corps: unknown): Promise<Response> {
  const url = process.env.BACKEND_URL;
  const cle = process.env.BACKEND_KEY;
  if (!url || !cle) {
    console.error("Backend : BACKEND_URL ou BACKEND_KEY manquant");
    return Response.json({ erreur: "config" }, { status: 500 });
  }
  const r = await fetch(`${url}/api/${chemin}`, {
    method: "POST",
    headers: { "Content-Type": "application/json", Accept: "application/json", "X-Api-Key": cle },
    body: JSON.stringify(corps),
    signal: AbortSignal.timeout(15000),
  }).catch(() => null);
  if (!r) return Response.json({ erreur: "envoi" }, { status: 502 });
  if (r.status === 422) return Response.json({ erreur: "champs" }, { status: 400 });
  if (!r.ok) {
    console.error(`Backend /${chemin} : statut`, r.status);
    return Response.json({ erreur: "envoi" }, { status: 502 });
  }
  return Response.json(await r.json());
}
