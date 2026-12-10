# Commande, paiement et suivi d'un colis — plan

> **For agentic workers:** exécution directe dans la session (superpowers:executing-plans), cases à cocher.

**Goal:** commander avec photos, payer par Stripe, suivre sur notre site.
**Architecture:** Laravel garde données, photos, paiement et admin ; Next transmet.
**Tech Stack:** Laravel 12 (PHP 8.2, PHPUnit, SQLite en test), stripe/stripe-php, Next 16.
**Spec:** `docs/superpowers/specs/2026-12-10-commande-colis-design.md`

## Global Constraints
- Pays fixé à `MG` côté serveur ; montant jamais lu du navigateur.
- Photos : 2 à 4, JPEG/PNG, ≤ 1 Mo chacune, disque privé.
- États : `en_attente_paiement`, `paye`, `ramasse`, `en_transit`, `arrive`, `livre`, `annule` ; un événement par changement.
- Listes paginées ; textes FR et EN ; cibles ≥ 44 px ; prototype `portail` intact.
- Aucun commit sans demande de l'utilisateur.

## Review Focus
- Photo prise au téléphone, très lourde ou en HEIC : réduite en JPEG dans le navigateur, sinon message clair.
- Courriel ou Stripe en panne à la commande : la commande reste, le lien de reprise permet de payer.
- Webhook reçu deux fois, ou second paiement d'une commande payée : une seule ligne, alerte au frère.
- Numéro saisi en minuscules ou avec des espaces au suivi : accepté.
- Changement d'état identique (double clic admin) : pas d'événement en double.

### Task 1 : Commande (adresse, photos, numéro)
**Files:** migration `database/migrations/2026_12_10_000000_commande.php`, `Models/Devis.php`, `DevisController.php`, `Estimateur.php`, `config/tarifs.php`, tests ; `api/{devis,estimation}/route.ts`, `lib/backend.ts`, `Calculateur.tsx`, `i18n.ts`, suppression de `lib/pays.ts`.
**Produces:** `POST /api/devis` en multipart (`donnees` JSON, `jeton`, `photos[]`) → `{reference,total,url}` ; `Devis::changerStatut(string): void` ; `Devis::STATUTS`.
- [x] Tests : sans photo, 1 photo, faux JPEG, > 1 Mo, code postal invalide → 422 sans rien en base ; commande valide → `MG`, `en_attente_paiement`, 2 fichiers, 1 événement.
- [x] Backend.
- [x] Site : bouton « Passer ma commande », 4 étapes (expéditeur avec adresse, destinataire, contenu, preuves), compression des photos.

### Task 2 : Paiement Stripe
**Files:** `Services/Stripe.php`, `StripeController.php`, migration `paiements`, `Models/Paiement.php`, courriels `FinaliserPaiement`, `Bordereau`, `SecondPaiement`, routes, `config/services.php`, `.env.example`, pages Next `paiement/{merci,annule}`.
**Produces:** `App\Services\Stripe::creerSession(Devis): string`, `::frais(string $paymentIntent): array` ; `GET /paiement/{reference}` signé 14 jours ; `POST /api/stripe/webhook`.
- [x] Tests : signature absente → 400 ; paiement → `paye`, 1 ligne, bordereau et alerte ; doublon → rien ; mauvais montant → rien ; second paiement → alerte ; lien non signé → 403 ; Stripe en panne → commande gardée, `url` null.
- [x] Code.

### Task 3 : Admin et suivi
**Files:** `AdminController.php`, vues `admin/*`, `routes/{web,api,console}.php`, `bootstrap/app.php` ; `api/suivi/route.ts`, `SuiviPage.tsx`, `mon-colis/page.tsx` (+ `en/`), `Shell.tsx`, `DevisPage.tsx`, `confidentialite.ts`, `sitemap.ts`, `CLAUDE.md`.
**Produces:** `POST /api/suivi {reference}` → `{reference,statut,historique:[{statut,date}]}` ou 404 ; commande `php artisan admin:creer {email}`.
- [x] Tests : admin sans connexion → redirection ; liste paginée ; mise à jour → état, n° DHL, 1 événement (pas 2 si identique) ; suivi sans donnée personnelle ni n° DHL ; `sv-xxxx ` accepté.
- [x] Code.
- [x] Vérification : `vendor/bin/phpunit`, `npm run lint`, `npm run build`.
