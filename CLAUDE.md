# Contexte du Projet — Suivi de Colis (Canada -> Madagascar)

## Vision & Objectif
Application web de suivi logistique permettant aux clients de suivre l'acheminement de leurs colis achetés au Canada jusqu'à leur livraison à Madagascar.

## Flux Métier
1. **Achat & Collecte (Canada)** : Le client achète au Canada ; l'équipe admin réceptionne le colis dans un point de collecte.
2. **Vérification (Admin)** : Une équipe vérifie l'état et la conformité du colis.
3. **Expédition (Fournisseur/Transporteur)** : Remise du colis à un prestataire externe (ex. DHL, FedEx, fret) pour l'envoi vers Madagascar.
4. **Réception & Livraison (Madagascar)** : Arrivée, dédouanement et remise au client final.

## Rôles Utilisateurs
- **Client** : Recherche un colis par code de suivi (et/ou via son espace), consulte le statut actuel, le transporteur et l'historique chronologique des étapes.
- **Administrateur / Équipe** : Enregistre les colis, met à jour les statuts, renseigne les résultats de vérification, associe le transporteur/fournisseur et ajoute des notes de suivi visibles ou internes.

## Cycle de Vie des Colis (Statuts MVP)
1. `EN_ATTENTE_COLLECTE` — En attente de dépôt / collecte au Canada
2. `RECU_CANADA` — Reçu au point de collecte (Canada)
3. `EN_VERIFICATION` — En cours de vérification (état / conformité)
4. `PRET_EXPEDITION` — Vérifié / Prêt pour expédition
5. `EN_TRANSIT` — Remis au transporteur / En transit vers Madagascar
6. `ARRIVE_MADAGASCAR` — Arrivé à Madagascar / Dédouanement
7. `PRET_LIVRAISON` — Prêt pour retrait / En cours de livraison
8. `LIVRE` — Livré au client

## Architecture & Déploiement
- **Hébergement applicatif** : Vercel (architecture stateless/serverless — ne pas dépendre d'un système de fichiers local persistant).
- **Domaine** : Géré via Hostinger (DNS pointant vers Vercel).
- **Priorité actuelle** : Construction des maquettes / prototypes d'écrans clés avant le développement complet du MVP (vertical slice).
- **Code applicatif** : dossier `soava/` (Next.js) — voir aussi `soava/AGENTS.md`.

## Règles de Développement
- Toujours garder les statuts et libellés compréhensibles pour des utilisateurs non techniques.
- Chaque changement de statut doit créer une entrée horodatée dans l'historique du colis (`evenements`).
- Privilégier des interfaces simples, responsives et rapides à valider avec le client.
- **Pagination obligatoire** : toute récupération de liste (actuelle ou future, base de données et API comprises) renvoie une page (`Pagine<T>`, voir `soava/src/lib/pagination.ts`), jamais la liste complète. Aucune fonction « tout récupérer » ne doit être exportée ; les compteurs se calculent à part. Toute nouvelle liste à l'écran utilise le composant `Pagination`.
