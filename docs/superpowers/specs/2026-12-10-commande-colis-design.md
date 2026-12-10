# Commande, paiement et suivi d'un colis — design

Date : 10 décembre 2026 · Branche : `feat/stripe`
Remplace `2026-12-07-paiement-stripe-design.md` (validation du prix par le frère avant paiement : abandonnée).

## Intention
Le client commande et paie en une seule visite, puis suit son colis sur notre site avec un seul numéro. Le frère fait ramasser le colis par DHL avec son propre compte et tient l'état à jour.

## Parcours
1. Estimation : poids et dimensions → prix → bouton **« Passer ma commande »** (remplace « Demander un devis »).
2. Coordonnées de l'expéditeur avec **adresse précise au Canada** (ramassage DHL), destinataire à Madagascar, contenu (comme aujourd'hui).
3. Preuves : 4 photos exigées (longueur, hauteur et largeur au mètre, puis le colis sur la balance), avec aperçu et retrait, avec l'avertissement « Si le poids ou les dimensions dépassent ce que vous avez déclaré, la différence est à votre charge. »
4. Récapitulatif et confirmation → la commande est enregistrée et reçoit son **numéro de colis** (`SV-XXXXXXXX`, la référence actuelle).
5. Paiement sur Stripe Checkout.
6. Paiement confirmé : courriel **bordereau** au client, alerte au frère.
7. Le frère ramasse via DHL, saisit le numéro DHL et change l'état. Le client suit sur `/mon-colis`.

## Objectifs
- Seul le sens **Canada → Madagascar** est proposé.
- Le client paie le prix estimé, recalculé par le serveur, en CAD.
- Un seul numéro relie la commande, les photos, le paiement Stripe et le numéro DHL.
- Le client voit l'état et son historique daté, sans lien vers DHL.

## Non-objectifs
Madagascar → Canada ; paiement en ligne d'un supplément ; remboursement depuis le site (fait dans le tableau de bord Stripe) ; réservation DHL ou suivi par API ; courriel à chaque changement d'état ; facture PDF ; multi-colis.

## Anti-objectifs (échec même si ça « marche »)
- Un montant venant du navigateur, ou une commande marquée payée sans webhook signé.
- Une commande payée deux fois, ou un paiement non relié à sa commande.
- Des photos ou des données personnelles visibles sans connexion (le suivi ne montre que le numéro, l'état et les dates).
- Le numéro DHL ou les tarifs visibles par le client.
- Une donnée de carte stockée chez nous.

## Approches considérées (gestion par le frère)
- **A. Page admin protégée par mot de passe — retenue.** Il voit toutes les commandes et les photos ; plus de code.
- B. Lien signé dans le courriel de chaque commande : plus rapide à construire, mais il faut retrouver le bon courriel à chaque mise à jour.

## Fonctionnement

### Commande
- Pays fixé à `MG` côté serveur. Supprimer le choix du pays, `soava/src/lib/pays.ts`, `zones` et `Estimateur::zone` ; supprimer la colonne `zone`.
- Nouveaux champs sur `devis` : adresse de l'expéditeur (rue, ville, province, code postal canadien validé), `langue`, `numero_dhl` (nullable).
- États : `en_attente_paiement` → `paye` → `ramasse` → `en_transit` → `arrive` ; `annule` possible. Chaque changement crée une ligne horodatée (table `evenements`). Les anciennes lignes `demande` restent telles quelles.
- Libellés client : « En attente de paiement », « Payé, ramassage à venir », « Ramassé », « En transit », « Arrivé à Madagascar », « Livré », « Annulé ».
- La clé d'idempotence, Turnstile, la limitation de requêtes et le champ piège restent.

### Photos
- 4 obligatoires : longueur, hauteur et largeur au mètre, puis la balance ; JPEG ou PNG ; chacune peut être retirée et reprise.
- Réduites dans le navigateur avant l'envoi (au plus 1 Mo chacune) : la route Next sur Vercel refuse plus de 4,5 Mo par requête.
- Revalidées par le backend (type réel, taille, nombre) et gardées sur son disque privé ; lisibles seulement depuis l'admin.
- Envoyées avec la commande, en une seule requête : pas de commande sans preuves.

### Paiement
- `stripe/stripe-php`. Après l'enregistrement, le client passe à Checkout (CAD, montant lu en base, `client_reference_id` et `metadata` = numéro de colis).
- Un courriel « finalisez votre paiement » avec un lien signé (14 jours) permet de reprendre un paiement abandonné.
- Webhook `POST /api/stripe/webhook` (sans clé API ni CSRF) : signature vérifiée, montant comparé, puis table `paiements` (`devis_id` et `stripe_session_id` uniques, montant, commission, net, date) et état `paye` dans une transaction. Reçu deux fois, il ne crée rien de plus.
- Pas de session Checkout pour une commande déjà payée. Si un second paiement passe quand même (deux onglets), le frère reçoit une alerte pour le rembourser.
- Bordereau (courriel HTML) : numéro, date, expéditeur, destinataire, contenu, poids et dimensions, montant payé, rappel de l'avertissement.
- L'alerte au frère part au paiement, plus à la demande.
- Pages `/paiement/merci` et `/paiement/annule` (+ `/en/…`).
- Variables : `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `SITE_URL`. Tout se teste en mode test Stripe.

### Admin (dans `soava-api`, pages Blade)
- Connexion avec un compte de la table `users` (créé par commande, jamais de mot de passe versionné), essais limités.
- Liste paginée des commandes, la plus récente d'abord ; fiche avec photos, champ numéro DHL et changement d'état.

### Suivi (dans `soava`)
- `/mon-colis` (+ `/en/…`) : un champ pour le numéro, un bouton, puis l'état et l'historique. Requêtes limitées par visiteur ; numéro inconnu = message simple.
- Le menu « Suivre un colis » y mène ; `dhlSuivi()` et les textes DHL sont retirés.
- Le prototype `portail` (`/suivi`, `/admin`) n'est ni modifié ni supprimé.

### À mettre à jour aussi
Politique de confidentialité (adresse, photos, Stripe), `CLAUDE.md` (parcours), textes FR et EN dans `i18n.ts`, tests `phpunit`.

## Livraison en trois temps
1. Commande : pays unique, adresse, photos, numéro.
2. Paiement : Stripe, bordereau, alerte.
3. Admin et suivi.

Rien n'est mis en ligne avant la fin du troisième temps.

## Contraintes
- Le backend doit être en HTTPS public, avec un **disque persistant** (photos). Vercel ne convient pas pour lui.
- Listes toujours paginées ; skill UX/UI (cibles ≥ 44 px, un bouton principal par écran).
- Dépend du tarif en CAD (62 $/kg, minimum 80 $), présent dans le dépôt mais pas encore validé dans Git.

## Tests (`vendor/bin/phpunit`, sans réseau)
Commande sans photos, avec un faux fichier image ou une adresse incomplète refusée ; montant recalculé ; webhook sans signature, en double ou au mauvais montant ; admin inaccessible sans connexion ; suivi sans donnée personnelle ; chaque changement d'état crée un événement.

## Laissé au constructeur
Découpage des écrans et des composants, simulation de Stripe dans les tests, mise en page des courriels et de l'admin.

## Mes choix (à vérifier)
- « Bordereau » = courriel récapitulatif de paiement, pas l'étiquette DHL.
- Le numéro de colis réutilise la référence `SV-…`.
- Admin hébergé dans Laravel, là où sont les données et les photos.
- Suivi sur `/mon-colis` pour ne pas toucher au prototype.
- Courriels dans la langue utilisée à la commande.

## Points ouverts
- Durée de conservation des photos et des commandes non payées.
- Hébergeur du backend (disque persistant).
- Avec le frère : tarif suffisant avec le ramassage à domicile ? Ramassage possible partout au Canada ?

## Ajout du 10 décembre 2026 : base découpée et admin

- Tables : `devis` (commande), `statuts` (référencée par `statut_id`), `ramassages`, `destinataires`, `colis`, `articles`, `photos`, `evenements`, `modifications`, `paiements`.
- Admin : liste filtrée par état avec compteurs, recherche et avancement ; correction des détails tracée (qui, quand, avant, après).
- Prix : recalculé si le poids ou les dimensions changent sur une commande non payée ; inchangé si payée, l'écart est affiché.
- Pas de table `clients` : nom, courriel et téléphone sont sur la commande (aucun compte client), et modifiables dans l'admin.
