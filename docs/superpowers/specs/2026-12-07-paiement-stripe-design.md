# Paiement Stripe des devis — design

Date : 7 décembre 2026 · Branche : `feat/stripe`

## Intention
Le client paie en ligne, en CAD, le prix final validé par le frère. On ne construit rien de ce que Stripe fait déjà (page de paiement, cartes, 3D Secure) : on ajoute seulement le lien entre le backend Laravel et Stripe.
Tout se développe et se teste **gratuitement en mode test Stripe** ; le passage en réel = changer `STRIPE_SECRET` et `STRIPE_WEBHOOK_SECRET` dans `soava-api/.env`, sans toucher au code.

## Objectifs
- Le frère valide (ou ajuste) le prix d'un devis et le fixe **en CAD**.
- Le client reçoit un courriel avec un lien de paiement, paie sur Stripe Checkout.
- Le paiement est confirmé **uniquement** par le webhook signé de Stripe ; le devis passe à `paye`.
- On enregistre ce qu'on reçoit vraiment : montant, commission Stripe, net.

## Non-objectifs (pour plus tard)
- Refus d'un devis par le frère, remboursements, espace d'administration, multi-colis.
- Facture PDF (Stripe envoie déjà un reçu au client).
- Statuts `expedie` / `clos`.

## Anti-objectifs (échec même si ça « marche »)
- Un montant venant du navigateur, ou un devis marqué payé sans webhook signé.
- Un devis payé deux fois, ou un paiement non relié à son devis.
- Une donnée de carte stockée chez nous.

## Approches considérées
- **A. Stripe Checkout piloté par le backend — retenue.** Montant lu en base, paiement relié au devis, confirmation par webhook signé, commission et net enregistrés.
- B. Facture Stripe (Invoicing) créée à la main par le frère : peu de code, mais montant saisi à la main et frais supplémentaires.
- C. Lien de paiement manuel : le plus simple, mais aucun lien fiable avec le devis.

## Fonctionnement

```
Demande (existe déjà) → courriel d'alerte au frère, avec lien « Valider ce devis »
Frère : page de validation (lien signé) → saisit le prix final en CAD
        → devis : statut valide, prix_cad, valide_le → courriel au client avec lien « Payer »
Client : lien signé (valable 14 jours) → backend crée la session Checkout → redirection Stripe
Stripe : paiement → webhook checkout.session.completed (signature vérifiée)
        → ligne paiements + devis statut paye → (courriel de confirmation à l'équipe)
Client : retour sur soavagroup.com/paiement/merci (ou /paiement/annule)
```

### Backend (`soava-api/`)
- **Dépendance** : `stripe/stripe-php`.
- **Config** : `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `SITE_URL` (pour les pages merci/annulé).
- **Migration `devis`** : ajouter `prix_cad` (entier, en cents, nullable) et `valide_le` (timestamp nullable).
- **Table `paiements`** : `devis_id` (unique), `stripe_session_id` (unique), `stripe_payment_intent`, `montant` (cents), `commission` (cents, nullable), `net` (cents, nullable), `devise`, `paye_le`. Créée seulement après paiement réussi.
- **Validation (frère)** : routes web signées (`URL::signedRoute`) `GET/POST /devis/{reference}/valider` ; petite page Blade avec un seul champ « Prix final (CAD) » et un bouton. Accepté seulement si le statut est `demande` ou `valide` (le frère peut corriger avant paiement) ; refusé si `paye`.
- **Paiement (client)** : route web signée temporaire (14 jours) `GET /paiement/{reference}` ; refuse si le statut n'est pas `valide` ; crée la session Checkout (`mode=payment`, `currency=cad`, montant = `prix_cad`, `client_reference_id` = référence, `metadata.devis` = référence, courriel du client pré-rempli) et redirige (303) vers Stripe. Session créée au clic, donc le lien ne dépend pas de l'expiration de 24 h des sessions.
- **Webhook** : `POST /api/stripe/webhook`, hors `cle.api` et hors CSRF ; vérifie la signature (`Stripe\Webhook::constructEvent`), refuse sinon (400). Sur `checkout.session.completed` avec `payment_status=paid` : vérifie que le montant reçu = `prix_cad` du devis, crée `paiements` + passe le devis à `paye` dans une transaction ; un webhook reçu deux fois ne crée rien de plus (identifiant unique). Commission et net lus via la transaction de solde du paiement ; nulls s'ils ne sont pas encore disponibles.
- **Courriels** : `DemandeDevisRecue` gagne le lien « Valider » ; nouveau courriel au client `DevisValide` (FR + EN dans le même message, pas de langue stockée), avec prix CAD, délai et lien « Payer ».

### Site (`soava/`)
- Pages `/paiement/merci` et `/paiement/annule` (+ `/en/…`), textes dans `i18n.ts`, un seul bouton (retour à l'accueil / suivi DHL plus tard). Aucune logique de paiement côté site.

### Tests (`vendor/bin/phpunit`, sans réseau)
- Validation : lien non signé refusé ; prix enregistré, statut `valide`, courriel client envoyé (`Mail::fake`) ; refus si déjà `paye`.
- Paiement : lien non signé ou expiré refusé ; statut non `valide` refusé ; session créée avec le bon montant CAD (client Stripe simulé).
- Webhook : signature absente/fausse → 400 et rien en base ; bon événement → `paiements` + `paye` ; même événement deux fois → une seule ligne ; montant différent → rien et erreur journalisée.

## Contraintes
- Le montant ne vient jamais du navigateur ; les tarifs restent secrets (inchangé).
- Hébergement stateless (Vercel pour le site) : rien sur disque.
- Libellés simples, cibles ≥ 44 px (skill UX/UI) pour les pages Blade et Next.

## Choix laissés au constructeur
- Comment simuler le client Stripe dans les tests (client HTTP simulé de `stripe-php` ou petite injection).
- Mise en page exacte des courriels et de la page de validation.

## Mes choix (à vérifier)
- Le frère saisit directement le prix en CAD (pas de taux de change dans le code).
- Liens signés Laravel au lieu d'un espace admin avec mot de passe.
- Lien de paiement valable 14 jours ; le frère peut en renvoyer un en revalidant.
- Courriel client bilingue, puisque la langue du client n'est pas enregistrée.
