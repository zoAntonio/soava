// Liste des commandes en direct : redemande la page toutes les 10 s et remplace chiffres et tableau,
// sans toucher à la recherche en cours de frappe. Aucune dépendance.
(() => {
  const tuiles = document.getElementById('direct-tuiles');
  const liste = document.getElementById('direct-liste');
  const info = document.getElementById('direct-info');
  if (!tuiles || !liste) return;

  const refs = () => new Set([...liste.querySelectorAll('[data-ref]')].map((e) => e.dataset.ref));
  const titre = document.title;
  let vues = refs();
  let nouvelles = 0;

  async function maj() {
    if (document.hidden) return;
    try {
      const r = await fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store' });
      if (r.redirected && r.url.includes('/connexion')) return location.reload(); // session expirée
      if (!r.ok) throw new Error(r.status);
      const page = new DOMParser().parseFromString(await r.text(), 'text/html');
      const t = page.getElementById('direct-tuiles');
      const l = page.getElementById('direct-liste');
      if (!t || !l) return;
      tuiles.replaceChildren(...t.childNodes);
      liste.replaceChildren(...l.childNodes);

      const arrivees = [...refs()].filter((ref) => !vues.has(ref));
      vues = refs();
      for (const ref of arrivees) {
        liste.querySelector(`[data-ref="${ref}"]`)?.animate([{ background: '#fde68a' }, { background: 'transparent' }], { duration: 4000 });
      }
      if (arrivees.length) {
        nouvelles += arrivees.length;
        document.title = `(${nouvelles}) ${titre}`;
      }
      info.textContent = `${nouvelles ? `${nouvelles} nouvelle(s) commande(s). ` : ''}Mise à jour automatique · vérifié à ${new Date().toLocaleTimeString('fr-CA')}`;
    } catch {
      info.textContent = 'Connexion perdue : nouvelle tentative dans quelques secondes…';
    }
  }

  setInterval(maj, 10000);
  // Retour sur l'onglet : on rattrape tout de suite, et le compteur repart à zéro.
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) {
      nouvelles = 0;
      document.title = titre;
      maj();
    }
  });
})();
