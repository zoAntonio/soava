const MAX_OCTETS = 1024 * 1024; // limite du serveur ; 3 photos tiennent sous les 4,5 Mo de Vercel

/** Réduit une photo en JPEG de moins de 1 Mo. Échoue si le navigateur ne sait pas la lire (ex. HEIC hors Safari). */
export async function reduireImage(fichier: File): Promise<Blob> {
  const image = await createImageBitmap(fichier);
  for (const [cote, qualite] of [[1600, 0.8], [1280, 0.7], [1024, 0.6]]) {
    const echelle = Math.min(1, cote / Math.max(image.width, image.height));
    const toile = document.createElement("canvas");
    toile.width = Math.round(image.width * echelle);
    toile.height = Math.round(image.height * echelle);
    toile.getContext("2d")!.drawImage(image, 0, 0, toile.width, toile.height);
    const blob = await new Promise<Blob | null>((ok) => toile.toBlob(ok, "image/jpeg", qualite));
    if (blob && blob.size <= MAX_OCTETS) return blob;
  }
  throw new Error("photo trop lourde");
}
