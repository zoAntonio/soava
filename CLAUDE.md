# Contexte du Projet — Soava : devis et expédition de colis (Canada -> Madagascar)

## Vision & Objectif
Site web permettant à un client d'estimer le prix d'un envoi du Canada vers Madagascar, de demander un devis, de le payer en ligne, puis de suivre son colis. Soava ne suit pas lui-même le colis : l'expédition passe par le compte DHL du frère, et le suivi se fait sur le site du transporteur (plus tard, peut-être directement sur notre site via l'API).

## Feuille de route métier (processus complet)
1. **Le client fait sa demande** : il indique ce qu'il envoie (un colis, poids, dimensions, pays de destination). Le site affiche une **estimation du prix** calculée d'après la grille tarifaire (marge incluse). Il remplit ses coordonnées (sans adresse de ramassage) et envoie une **demande de devis**.
2. **Le frère reçoit et valide** : il reçoit une notification, vérifie le contenu, le poids réel, les articles interdits ou restreints et la douane du pays de destination, puis confirme le prix final (ou l'ajuste si l'estimation diffère de la réalité).
3. **Le client accepte et paie** : il reçoit le devis final par courriel, accepte et **paie via Stripe**. Le paiement engage la commande.
4. **Le frère organise l'expédition** : il commande chez DHL (ou un autre transporteur) avec son propre compte client, obtient l'étiquette et le numéro de suivi ; le client a déposé son colis à un bureau (pas de ramassage).
5. **Suivi** : le numéro de suivi est transmis au client, qui suit son colis via le lien vers la page de suivi du transporteur. À l'arrivée, le frère clôture la commande. En cas de problème (retard, perte, dommage, frais de douane imprévus), il fait le lien entre le client et le transporteur.

Résumé : Estimation → demande de devis → validation par le frère → paiement → expédition chez DHL → suivi → livraison.

## Rôles
- **Client** : estime, demande un devis, accepte et paie, suit son colis chez le transporteur.
- **Le frère (équipe Soava)** : valide ou ajuste le devis, organise l'expédition avec son compte DHL, transmet le numéro de suivi, clôture la commande et gère les litiges.

## Prototype du portail de suivi (hors périmètre actuel)
Le dossier `soava/src/portail/` (pages `suivi`, `admin`, `connexion` sous `app/(portail)`) est un prototype antérieur : suivi interne d'un colis par code, statuts `EN_ATTENTE_COLLECTE` → `RECU_CANADA` → `EN_VERIFICATION` → `PRET_EXPEDITION` → `EN_TRANSIT` → `ARRIVE_MADAGASCAR` → `PRET_LIVRAISON` → `LIVRE`, données fictives dans le `localStorage`. Ce n'est **pas** le produit visé : ne pas le développer davantage sans décision explicite. Tant qu'il existe, chaque changement de statut y crée une entrée horodatée (`evenements`).

## Architecture & Déploiement
- **Hébergement applicatif** : Vercel (architecture stateless/serverless — ne pas dépendre d'un système de fichiers local persistant).
- **Domaine** : Géré via Hostinger (DNS pointant vers Vercel).
- **Code applicatif** : dossier `soava/` (Next.js) — voir aussi `soava/AGENTS.md`.
- **Organisation de `soava/src/`** : `app/` (routes, fichiers `page.tsx` minces ; `app/en/` double les pages en anglais), `components/site/` (corps de page : accueil, à propos, contact, devis, confidentialité, formulaire `Calculateur`), `components/ui/` (briques partagées : `Shell`, `Sections`, `QrCard`, `LangSync`, `RevealInit`, `Interactions`), `lib/` (code commun au site : `i18n`, `company`, `brand`, `photos`, `pays`, `backend`, `confidentialite`, `pagination`), `portail/` (prototype ci-dessus, avec ses données `colis.ts`).

## Règles de Développement
- Toujours garder les libellés compréhensibles pour des utilisateurs non techniques.
- Privilégier des interfaces simples, responsives et rapides à valider avec le client.
- **Confort d'utilisation (UX)** : respecter la loi de Fitts (toute cible cliquable ≥ 44 px, action principale grande et proche), la loi de Hick (peu de choix à la fois : étapes courtes, un seul bouton principal par écran) et le seuil de Doherty (retour visuel < 400 ms, état de chargement immédiat). Mouvements dans `soava/src/app/globals.css` (pulse au clic, ressort, masque d'image, flou derrière les fenêtres) ; respecter `prefers-reduced-motion`.
- **Pagination obligatoire** : toute récupération de liste (actuelle ou future, base de données et API comprises) renvoie une page (`Pagine<T>`, voir `soava/src/lib/pagination.ts`), jamais la liste complète. Aucune fonction « tout récupérer » ne doit être exportée ; les compteurs se calculent à part. Toute nouvelle liste à l'écran utilise le composant `Pagination`.
- **Skill UX/UI** : `.claude/skills/ux-ui/SKILL.md` détaille les règles et les classes à utiliser ; le consulter avant tout écran, formulaire, liste, image ou fenêtre.
- **Calcul des prix = secret commercial** : tarifs, surcharge et marge ne doivent pas arriver dans le navigateur (voir « À faire »).

## Fonctionnement du devis (état au 6 décembre 2026)
Flux : le client estime son prix sur `/devis` → remplit un formulaire en 3 étapes (client, destinataire, contenu) → fenêtre de confirmation avec récapitulatif → envoi par courriel à l'équipe (Resend) → le frère valide ou ajuste → paiement Stripe (à venir) → expédition DHL avec son propre compte → suivi sur le site de DHL.
- **Backend Laravel** (`soava-api/`, MariaDB) : seul à calculer les prix, enregistrer et envoyer le courriel. Le site (Next) ne fait que transmettre via `src/app/api/{estimation,devis}/route.ts` et `src/lib/backend.ts` (variables `BACKEND_URL`, `BACKEND_KEY` = `SITE_API_KEY` du backend). Tables : `clients` (une fiche par courriel), `devis` (référence `SV-XXXXXXXX`, clé d'idempotence unique, photo du calcul, statut `demande`). Un double envoi ne crée ni second devis ni second courriel ; une demande invalide ne stocke rien. Stripe : prévoir une table `paiements` (identifiant Stripe unique, créée seulement après paiement réussi).
- **Calcul** : `soava-api/app/Services/Estimateur.php` + `soava-api/config/tarifs.php` (zone du pays × poids facturé = max(réel, volumétrique L×l×h/5000) ; surcharge carburant 48 % ; marge 105 000 + 16 000 × kg ; total arrondi aux 100 Ar supérieurs). Tests : `vendor/bin/phpunit` dans `soava-api/` (SQLite en mémoire).
- **Envoi** : `DevisController@store` valide, recalcule le prix, enregistre puis envoie le courriel (SMTP de la boîte Hostinger, testé et validé ; vue `resources/views/mail/devis.blade.php`). Si le courriel échoue, la demande reste gardée (`alerte_envoyee_le` vide). Variables dans `soava-api/.env` : `MAIL_*` (`MAIL_USERNAME` et `MAIL_FROM_ADDRESS` = la même boîte Hostinger, `MAIL_SCHEME=smtps`, `MAIL_HOST=smtp.hostinger.com`, port 465 ; le mot de passe n'est jamais versionné), `DEVIS_DESTINATAIRE` (qui reçoit l'alerte), `SITE_API_KEY`, `TURNSTILE_SECRET`. L'expéditeur est fixé côté serveur ; l'adresse du client sert seulement de `replyTo`.
- **Protection contre les abus** : (1) clé API `X-Api-Key` (middleware `cle.api`) ; (2) limitation de requêtes (`AppServiceProvider`) : devis 5/heure par visiteur + 100/heure au total, estimation 30/minute par visiteur ; le site Next transmet l'IP du visiteur dans `X-Client-Ip` (`src/lib/backend.ts`), sans quoi tous les visiteurs partageraient l'IP du serveur Next ; (3) anti-robot Cloudflare Turnstile sur `/devis` : widget dans la fenêtre de confirmation (`components/ui/Turnstile.tsx`), jeton à usage unique vérifié par le backend (middleware `turnstile`, refus en cas de jeton absent, faux ou Cloudflare injoignable) ; (4) champ piège `site` dans `api/devis/route.ts`. Messages précis côté client : `erreurLimite` (429), `erreurRobot` (403).
- **Formulaire** : `soava/src/components/site/Calculateur.tsx`. Colis unique, pas de ramassage (le client apporte le colis à un bureau, donc pas d'adresse client), pas de « type d'envoi ». Contenu détaillé (description, quantité, valeur en CAD) et motif exigés pour la douane. Délai affiché : 8 à 9 jours ouvrables.
- **Suivi** : pages « mes colis » et « historique » supprimées ; lien vers le suivi DHL (`dhlSuivi()` dans `i18n.ts`).
- **Images** : photos importées via `soava/src/lib/photos.ts` (flou de chargement), qualité 75, tailles limitées à 1920 px ; logos avec `sizes`. Le masque d'image s'applique à l'image, jamais au cadre observé (sinon elle reste invisible).
- **Confidentialité** : `soava/src/lib/confidentialite.ts`, calquée sur l'avis de DHL Express Canada (expéditeur/destinataire, contrôle des sanctions, durée, droits). Un lien vers cette politique figure dans la fenêtre de confirmation.

## À faire / points ouverts
- **Turnstile en production** : créer les clés (widget « Soavagroup - devis », domaines `soavagroup.com`, `www` si utilisé, `localhost`), puis `NEXT_PUBLIC_TURNSTILE_SITE_KEY` dans Vercel et `TURNSTILE_SECRET` chez l'hébergeur du backend. Le widget n'a pas été vu dans un navigateur (mobile compris). Surveiller les plafonds de limitation (5/heure, 100/heure) à l'usage réel ; le plafond tient dans le cache Laravel (cache partagé si plusieurs serveurs).
- **Réputation du domaine** : vérifier SPF, DKIM et DMARC de `soavagroup.com` dans hPanel (DNS chez Hostinger). Sous-domaine d'envoi jugé inutile tant que seules les alertes internes partent.
- **Base de données** (décision prise : stocker les demandes, le courriel reste une alerte) : choisir un hébergeur Postgres (région canadienne si possible), numéro de référence par demande, accès admin protégé, suppression/export sur demande. Aucune donnée de carte (Stripe).
- **Politique de confidentialité** : fixer la durée de conservation des devis sans suite (« [À DÉFINIR] mois » dans le texte), confirmer le responsable (info@soavagroup.com), faire relire par un juriste avant la mise en ligne.
- **Questions à confirmer avec le frère** : la grille Excel « Zone Nopat Madagascar » est-elle bien dans le sens Canada → Madagascar ? Le poids facturé n'est pas arrondi aux 0,5 kg comme chez DHL. Point de départ des 8–9 jours ouvrables. Valeurs déclarées en CAD. Liste des articles interdits (texte minimal).
- **Courriel réel** : l'envoi via la boîte Hostinger est validé en test ; reste à mettre les variables `MAIL_*` sur l'hébergeur du backend et à fixer le vrai `DEVIS_DESTINATAIRE` (l'adresse du frère).
- **Revue visuelle** : les effets UX et la fenêtre de confirmation n'ont pas été vus dans un navigateur ; les valider à l'écran.
- **Stripe** (paiement après validation du devis) : non commencé.
- **Suivi sur notre site** (plus tard) : afficher l'état du colis directement via l'API du transporteur, au lieu du simple lien vers DHL.

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

Rules:
- When graphify-out/graph.json exists, run `graphify query "<question>"` before your first grep, search or source-file read for a codebase question, and put this rule in every subagent prompt that explores code. Read raw files only for lines the graph or an earlier read already located. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. When the answer is under a Markdown heading, `graphify section "<heading>"` prints that section's text, so the .md need not be opened. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
- A committed graphify-out/graph.json is rewritten whole on every build, so a large diff to it in a pull request is expected. Do not flag it as churn or suggest skipping the graph rebuild or its hooks.
