# Contexte du Projet — Soava : devis et expédition de colis (Canada -> Madagascar)

## Vision & Objectif
Site web permettant à un client d'estimer le prix d'un envoi **du Canada vers Madagascar**, de passer commande, de payer en ligne, puis de suivre son colis sur le site avec son numéro Soava (`SV-XXXXXXXX`). Le transport passe par le compte DHL du frère. Le sens Madagascar → Canada n'est pas encore proposé.

## Feuille de route métier
1. **Estimation** : poids et dimensions → prix calculé par le serveur, automatiquement (sans bouton, requête annulée si on retape).
2. **Commande** : coordonnées, adresse de ramassage au Canada (appartement, code d'accès/sonnette/notes), valeur totale du colis (somme des articles), destinataire à Madagascar, contenu. Pas de photos à ce stade. Tout dépassement du poids ou des dimensions déclarés est à la charge du client (réclamé hors du site).
3. **Paiement** : Stripe. Le client reçoit le **bordereau** (récapitulatif de la commande avec le paiement) par courriel ; le frère est alerté. Pas de validation avant paiement : un colis refusé est remboursé à la main dans Stripe.
4. **Photos** : le client retrouve sa commande sur `/colis` (numéro + courriel) et dépose 3 photos prises avec le bordereau et le mètre (longueur, hauteur, largeur). État `photos_recues`.
5. **Planification** : le frère crée l'envoi dans DHL, puis saisit dans l'admin le numéro DHL (jamais montré au client) et la date de ramassage en une action. Le client reçoit un courriel avec la date seulement (DHL n'est jamais nommé).
6. **Suivi** : le client entre son numéro **et le courriel de la commande** sur `/colis`. Aucun lien vers DHL.

## Rôles
- **Client** : estime, commande, paie, suit son colis sur notre site.
- **Le frère (équipe Soava)** : organise le ramassage et l'expédition, tient l'état à jour, rembourse et gère les litiges.

## Architecture & Déploiement
- **Hébergement applicatif** : Vercel (architecture stateless/serverless — ne pas dépendre d'un système de fichiers local persistant).
- **Domaine** : Géré via Hostinger (DNS pointant vers Vercel).
- **Code applicatif** : dossier `soava/` (Next.js) — voir aussi `soava/AGENTS.md`.
- **Organisation de `soava/src/`** : `app/` (routes, fichiers `page.tsx` minces ; `app/en/` double les pages en anglais), `components/site/` (corps de page : accueil, à propos, contact, devis, confidentialité, formulaire `Calculateur`), `components/ui/` (briques partagées : `Shell`, `Sections`, `QrCard`, `LangSync`, `RevealInit`, `Interactions`), `lib/` (code commun au site : `i18n`, `company`, `brand`, `photos`, `backend`, `confidentialite`, `pagination`).

## Règles de Développement
- Toujours garder les libellés compréhensibles pour des utilisateurs non techniques.
- Privilégier des interfaces simples, responsives et rapides à valider avec le client.
- **Confort d'utilisation (UX)** : respecter la loi de Fitts (toute cible cliquable ≥ 44 px, action principale grande et proche), la loi de Hick (peu de choix à la fois : étapes courtes, un seul bouton principal par écran) et le seuil de Doherty (retour visuel < 400 ms, état de chargement immédiat). Mouvements dans `soava/src/app/globals.css` (pulse au clic, ressort, masque d'image, flou derrière les fenêtres) ; respecter `prefers-reduced-motion`.
- **Pagination obligatoire** : toute récupération de liste (actuelle ou future, base de données et API comprises) renvoie une page (`Pagine<T>`, voir `soava/src/lib/pagination.ts`), jamais la liste complète. Aucune fonction « tout récupérer » ne doit être exportée ; les compteurs se calculent à part. Toute nouvelle liste à l'écran affiche sa pagination.
- **Skill UX/UI** : `.claude/skills/ux-ui/SKILL.md` détaille les règles et les classes à utiliser ; le consulter avant tout écran, formulaire, liste, image ou fenêtre.
- **Calcul des prix = secret commercial** : tarifs, surcharge et marge ne doivent pas arriver dans le navigateur (voir « À faire »).

## Fonctionnement de la commande (état au 12 décembre 2026)
Spec : `docs/superpowers/specs/2026-12-10-commande-colis-design.md`. Les routes gardent le nom `devis` ; une ligne `devis` est une commande, ses détails sont dans `ramassages`, `destinataires`, `colis`, `articles`, `photos` ; les états dans `statuts` (`statut_id`).
- **Backend Laravel** (`soava-api/`, MariaDB) : prix, commandes, photos (disque privé `storage/app/private/colis/`), paiement, courriels, admin. Le site ne fait que transmettre (`src/app/api/{estimation,devis,suivi}`, `src/lib/backend.ts`, variables `BACKEND_URL`, `BACKEND_KEY`).
- **Calcul** (CAD) : `Estimateur.php` + `config/tarifs.php` : poids facturé = max(réel, L×l×h/5000) arrondi au 0,5 kg supérieur ; prix = max(80 $, 62 $ × poids facturé), au dollar supérieur.
- **Commande** : `POST /api/devis` en multipart (`donnees` JSON, `jeton`). **Photos** : `POST /api/photos` (`reference`, `courriel`, 3 `photos[]` JPEG/PNG de 1 Mo au plus, réduites dans le navigateur par `lib/reduireImage.ts`), seulement à l'état `paye`.
- **États** : `en_attente_paiement`, `paye`, `photos_recues`, `ramassage_planifie`, `ramasse`, `en_transit`, `arrive` (dernière étape), `annule` (`Devis::changerStatut`, une ligne `evenements` par changement, avec son auteur).
- **Paiement** : `PaiementStripe` (Checkout). Seuls le webhook signé `POST /api/stripe/webhook` (événement `checkout.session.completed`) et la page « merci » (qui relit la session chez Stripe avec `session_id`, via `ConfirmationPaiement`, mêmes contrôles de montant) marquent `paye` et crée la ligne `paiements`. Lien de reprise signé 3 jours (session Stripe valable 30 min, lien inactif une fois payé) : `/paiement/{reference}`. Lien expiré : page d'avertissement (courriel + `CONTACT_TELEPHONE`) ; l'admin renvoie un nouveau lien (fiche, état en attente de paiement). Le reçu Stripe (`paiements.receipt_url`) est gardé par le webhook et lié sur la fiche ; `php artisan paiements:recus` récupère les anciens.
- **Admin** : `/admin` sur le backend (tuiles « Photos à recevoir », « À relancer » (payé sans photos depuis 48 h), « En attente de date de ramassage » ; fiche avec action Planifier (numéro DHL + date → courriel `RamassagePlanifie`), renvoi du bordereau ; liste par état, recherche, correction des détails tracée dans `modifications`) ; compte créé avec `php artisan admin:creer courriel` ; connexion bloquée 15 min après 5 échecs par courriel.
- **Abus** : clé `X-Api-Key`, limites (commande 5/h par visiteur et 100/h au total, estimation 30/min, suivi 20/min), Turnstile, champ piège `site`.
- **Tests** : `vendor/bin/phpunit` dans `soava-api/` (SQLite en mémoire, Stripe simulé).

## À faire / points ouverts
- **Stripe** : jamais essayé avec de vraies clés de test. Mettre `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `APP_URL`, `SITE_URL` ; en local : `stripe listen --forward-to localhost:8000/api/stripe/webhook`.
- **Mise en production** : backend en HTTPS avec disque persistant ; `php artisan migrate` ; `SESSION_SECURE_COOKIE=true` ; derrière un proxy, déclarer les proxys de confiance (sinon les liens signés sont refusés) ; variables `MAIL_*`, `DEVIS_DESTINATAIRE` ; clés Turnstile (`NEXT_PUBLIC_TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET`).
- **Revue visuelle** : le formulaire en 4 étapes, les photos sur téléphone et les nouvelles pages n'ont pas été vus dans un navigateur.
- **Confidentialité** : la page ne donne pas de durée chiffrée pour les commandes non payées et les photos (suppression à la main, rien d'automatique) ; relecture par un juriste.
- **Avec le frère** : 62 $/kg (minimum 80 $) couvre-t-il DHL **avec ramassage à domicile** ? Ramassage possible partout au Canada ? Liste des articles interdits ? Point de départ des 5 jours ouvrables ?
- **SPF, DKIM, DMARC** de `soavagroup.com` à vérifier chez Hostinger.
- **Plus tard** : Madagascar → Canada (dépôt à une adresse locale), supplément payable en ligne, courriel à chaque changement d'état.

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

Rules:
- When graphify-out/graph.json exists, run `graphify query "<question>"` before your first grep, search or source-file read for a codebase question, and put this rule in every subagent prompt that explores code. Read raw files only for lines the graph or an earlier read already located. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. When the answer is under a Markdown heading, `graphify section "<heading>"` prints that section's text, so the .md need not be opened. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
- A committed graphify-out/graph.json is rewritten whole on every build, so a large diff to it in a pull request is expected. Do not flag it as churn or suggest skipping the graph rebuild or its hooks.
