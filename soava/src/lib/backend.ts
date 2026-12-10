// Appel du backend Laravel, uniquement depuis le serveur du site : l'adresse et la clé ne vont jamais au navigateur.
// Variables : BACKEND_URL, BACKEND_KEY (= SITE_API_KEY de soava-api/.env).
export async function appelerBackend(chemin: string, corps: unknown, requete: Request): Promise<Response> {
  const url = process.env.BACKEND_URL;
  const cle = process.env.BACKEND_KEY;
  if (!url || !cle) {
    console.error("Backend : BACKEND_URL ou BACKEND_KEY manquant");
    return Response.json({ erreur: "config" }, { status: 500 });
  }
  // IP du visiteur, pour que le backend limite chaque personne séparément (Vercel renseigne x-forwarded-for).
  const ip = requete.headers.get("x-forwarded-for")?.split(",")[0].trim() ?? "";
  const fichiers = corps instanceof FormData; // fetch pose lui-même le Content-Type multipart
  const r = await fetch(`${url}/api/${chemin}`, {
    method: "POST",
    headers: { ...(fichiers ? {} : { "Content-Type": "application/json" }), Accept: "application/json", "X-Api-Key": cle, "X-Client-Ip": ip },
    body: fichiers ? corps : JSON.stringify(corps),
    signal: AbortSignal.timeout(fichiers ? 45000 : 15000),
  }).catch(() => null);
  if (!r) return Response.json({ erreur: "envoi" }, { status: 502 });
  if (r.status === 429) return Response.json({ erreur: "limite" }, { status: 429 });
  if (r.status === 404) return Response.json({ erreur: "introuvable" }, { status: 404 });
  if (r.status === 403) return Response.json({ erreur: "robot" }, { status: 403 }); // jeton anti-robot refusé
  if (r.status === 422) return Response.json({ erreur: "champs" }, { status: 400 });
  if (!r.ok) {
    console.error(`Backend /${chemin} : statut`, r.status);
    return Response.json({ erreur: "envoi" }, { status: 502 });
  }
  return Response.json(await r.json());
}
