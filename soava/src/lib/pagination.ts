// Toute lecture de liste passe par ici : une page à la fois, jamais la liste entière.
// Le jour où une base de données arrive, `page` et `taille` deviennent OFFSET / LIMIT.

export const TAILLE_PAGE = 5;
export const TAILLE_MAX = 50;

export type Pagine<T> = { elements: T[]; page: number; pages: number; total: number };
export type DemandePage = { page?: number; taille?: number };

export function paginer<T>(liste: readonly T[], { page = 1, taille = TAILLE_PAGE }: DemandePage = {}): Pagine<T> {
  // Les valeurs aberrantes (0, NaN, 10 000…) sont ramenées dans les bornes.
  const t = Math.min(Math.max(1, Math.trunc(taille) || TAILLE_PAGE), TAILLE_MAX);
  const pages = Math.max(1, Math.ceil(liste.length / t));
  const p = Math.min(Math.max(1, Math.trunc(page) || 1), pages);
  return { elements: liste.slice((p - 1) * t, p * t), page: p, pages, total: liste.length };
}
