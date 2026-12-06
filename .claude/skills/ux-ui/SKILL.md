---
name: ux-ui
description: Règles UX/UI du projet Soava (lois de Fitts, Hick, Doherty et mouvements). À utiliser avant de créer ou modifier tout écran, formulaire, bouton, liste, carte, image ou fenêtre du site ou du portail.
---

# Règles UX/UI Soava

Objectif : une expérience fluide et un site professionnel. Appliquer ces règles à toute nouvelle page ou tout nouveau composant. Les mouvements vivent dans `soava/src/app/globals.css` (CSS seulement, pas de librairie d'animation) et `soava/src/components/Interactions.tsx`.

## Les 3 lois

- **Fitts** : toute cible cliquable fait au moins 44 px (boutons, champs, cases à cocher, menu mobile). L'action principale est grande et proche de ce que la personne vient de remplir.
- **Hick** : peu de choix à la fois. Formulaire long = étapes courtes avec progression et validation par étape. Un seul bouton principal par écran (en-tête : « Obtenir un devis »).
- **Doherty** : retour visuel en moins de 400 ms. L'état de chargement s'affiche tout de suite, avant la réponse du serveur. Bloquer le double envoi.

## Les mouvements

1. **Pulse au clic** : boutons, liens en forme de bouton, `summary`. Classe `.pulse`, posée automatiquement par `Interactions.tsx` (rien à faire par composant).
2. **Agrandir sur place** : ouvrir une carte ou un détail dans la même page (`<details className="deploiement group">` ou panneau `grid-rows-[0fr]→[1fr]` avec `inert` quand fermé). Ne pas changer d'écran pour un simple détail.
3. **Fondu quand un bouton change d'état** : Envoyer → chargement → icône de validation, avec le composant `Fondu` de `Calculateur.tsx` ; valeurs qui changent avec `.fondu-entrant` (+ `key`).
4. **Effet élastique sur les listes** : classe `.elastique` sur chaque élément, avec `animationDelay` échelonné.
5. **Images avec masque** : attribut `data-mask` (via `Visual` dans `Sections.tsx`) ou classe `.masque-hero` pour l'image d'en-tête. Jamais d'apparition brute.
6. **Flou derrière les fenêtres et pop-ups** : `dialog::backdrop` est déjà flouté dans `globals.css`. Utiliser `<dialog>`.

## Garde-fous

- Respecter `prefers-reduced-motion` : tout mouvement est dans `@media (prefers-reduced-motion: no-preference)`.
- Durées des retours visuels < 400 ms.
- Textes pour utilisateurs non techniques, en français et en anglais (`src/lib/i18n.ts`).
- Les fonctions CSS récentes (`::details-content`, `interpolate-size`, `linear()`) doivent se dégrader sans casser : sans elles, l'élément s'ouvre simplement sans glisser.
- Vérifier visuellement dans le navigateur avant de dire que c'est fini ; si impossible, le dire.
