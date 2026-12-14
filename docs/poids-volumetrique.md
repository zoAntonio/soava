# Poids volumétrique : résumé de vérification (14 décembre 2026)

**Verdict : le calcul est correct et conforme à la règle DHL.** Aucun changement de code.

## La règle (une seule source : `soava-api/app/Services/Estimateur.php`, valeurs dans `config/tarifs.php`)

1. Poids volumétrique = longueur × largeur × hauteur (cm) ÷ **5000** → en kg.
2. Poids facturé = le **plus grand** du poids réel et du poids volumétrique, arrondi au **0,5 kg supérieur**.
3. Prix = le plus grand de **80 $** et (**62 $** × poids facturé), arrondi au **dollar supérieur** (CAD).

Le site (`Calculateur.tsx`) ne calcule rien : il affiche ce que renvoie le serveur (poids volumétrique, poids facturé, total). Les tarifs ne sont pas dans le navigateur ; seul le diviseur 5000 (public, standard DHL) est dans la config du serveur.

## Exemples vérifiés avec le vrai code

| Réel | L × l × h (cm) | Volumétrique | Facturé | Prix | Pourquoi |
|---|---|---|---|---|---|
| 2 kg | 30 × 20 × 10 | 1,2 kg | 2 kg | 124 $ | le poids réel gagne |
| 3 kg | 50 × 40 × 30 | 12 kg | 12 kg | 744 $ | colis léger mais encombrant : le volume gagne |
| 1 kg | 10 × 10 × 10 | 0,2 kg | 1 kg | 80 $ | 62 $ < minimum : on paie 80 $ |
| 1,2 kg | 25 × 20 × 15 | 1,5 kg | 1,5 kg | 93 $ | volume 1,5 exact, pas d'arrondi |

## Cas limites

- **Poussière de calcul** : 4,0000001 kg ne doit pas passer à 4,5 kg. Le code arrondit à 6 décimales avant le « 0,5 kg supérieur ».
- **Dépassement** : si le colis réel est plus lourd ou plus grand que déclaré, la différence est à la charge du client (réclamée hors du site, voir CLAUDE.md).
- **Tests** : `tests/Unit/EstimateurTest.php` couvre réel gagnant, volume gagnant, arrondi au demi-kilo et minimum.

## À confirmer avec le frère

- DHL applique-t-il bien ÷ 5000 pour ce service, et arrondit-il bien au 0,5 kg supérieur sur toute la plage de poids ?
- Un colis dont le côté dépasse une limite DHL doit-il être refusé ? Le site n'impose aucune longueur maximale aujourd'hui.
