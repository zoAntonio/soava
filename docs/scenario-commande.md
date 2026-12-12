# Soava — le scénario complet d'une commande

Ce document décrit, étape par étape, ce que fait le **client**, ce que fait **le système** (automatique) et ce que fait **l'équipe Soava** (le frère, dans l'administration). État au 12 décembre 2026.

## Vue d'ensemble

| # | Étape | État de la commande | Qui agit |
|---|-------|---------------------|----------|
| 1 | Estimation du prix | (aucune commande) | Client |
| 2 | Commande | `en_attente_paiement` | Client |
| 3 | Paiement | `paye` | Client + Stripe |
| 4 | Photos avec le bordereau | `photos_recues` | Client |
| 5 | Planification du ramassage | `ramassage_planifie` | Équipe |
| 6 | Ramassage, transit, arrivée | `ramasse` → `en_transit` → `arrive` | Équipe |
| — | Annulation | `annule` | Équipe |

---

## 1. Estimation du prix

**Le client**
- Va sur la page Devis, saisit le poids et les dimensions (longueur, largeur, hauteur) de son colis.
- Il n'y a **aucun bouton « Calculer »** : le prix s'affiche tout seul environ 0,35 s après la dernière frappe. Un petit indicateur tourne pendant le calcul.

**Le système**
- Le prix est calculé **sur le serveur** (jamais dans le navigateur : les tarifs sont un secret commercial).
- Règle : poids facturé = le plus grand entre le poids réel et L × l × h ÷ 5000, arrondi au 0,5 kg supérieur. Prix = max(80 $, 62 $ × poids facturé), arrondi au dollar supérieur. En dollars canadiens.

**L'équipe** : rien à faire.

---

## 2. Commande (le client donne toutes les informations)

**Le client remplit 3 étapes courtes :**
1. **Expéditeur (Canada)** : nom, courriel, téléphone, adresse de ramassage, **numéro d'appartement**, et un champ libre pour le **code d'accès, la sonnette ou toute note utile au ramassage**.
2. **Destinataire (Madagascar)** : nom, téléphone, adresse.
3. **Colis** : contenu, liste des articles avec leur valeur (la **valeur du colis** est la somme), et le **packing slip** (fichier PDF, JPEG ou PNG, 1 Mo maximum). Récapitulatif, puis bouton « Vérifier ».

Le client est prévenu que tout dépassement du poids ou des dimensions déclarés est à sa charge.
**Aucune photo à ce stade.**

**Le système**
- Vérifie les données, le robot (Turnstile, champ piège) et les limites d'abus.
- Recalcule le prix côté serveur (celui du navigateur n'est jamais cru).
- Crée la commande avec un numéro **SV-XXXXXXXX**, à l'état « En attente de paiement ».
- Envoie un courriel **« Finalisez votre paiement »** avec un lien sécurisé.
- Alerte l'équipe d'une nouvelle commande.

**L'équipe** : voit la commande dans l'admin, tuile « En attente de paiement ». Rien à faire (pas de validation avant paiement).

---

## 3. Paiement

**Le client**
- Est envoyé sur la page de paiement Stripe (carte bancaire) juste après la commande.
- S'il abandonne, il peut reprendre avec le lien du courriel.

**Le système**
- **Le lien du courriel** est signé et valable **3 jours**. Une fois la commande payée, il ne mène plus au paiement (il renvoie vers la page « merci »). Une commande annulée renvoie vers la page de suivi.
- **La page Stripe** expire au bout de **30 minutes** (une page oubliée ouverte ne peut plus payer).
- **Seul le retour automatique de Stripe (webhook signé)** marque la commande « payée » : une redirection du navigateur ne suffit jamais. Il vérifie aussi le montant et la devise.
- Le système enregistre le paiement (montant, commission Stripe, net) et envoie au client le **bordereau** par courriel.
- Si le prix a changé pendant le paiement, ou si un second paiement arrive, l'équipe reçoit une alerte « à rembourser ».

**Le bordereau** = le récapitulatif de la commande **avec le paiement** : numéro, expéditeur (adresse, appartement, notes d'accès), destinataire, contenu, valeur déclarée, poids et dimensions, montant payé. Il contient un gros bouton vert **« Envoyer les 4 photos de mon colis »** qui ouvre la page de suivi avec le numéro déjà rempli.

**L'équipe** : la commande passe à « Payé, photos à recevoir ». Un colis refusé est remboursé à la main dans Stripe.

---

## 4. Photos avec le bordereau

**Le client**
- Imprime ou garde le bordereau à côté du colis, puis prend **4 photos** : longueur, hauteur et largeur mesurées au mètre (3 photos), et le colis sur la balance (1 photo).
- Ouvre le lien du bordereau (ou va sur `/colis`), entre son **numéro et le courriel de la commande**, et dépose les 4 photos.
- Les photos sont réduites dans le navigateur avant l'envoi (téléphone ou ordinateur).

**Le système**
- Retrouve la commande par numéro + courriel ; n'accepte les photos **que si la commande est payée** et **une seule fois**.
- Range les photos sur un disque privé (jamais publiques) et passe la commande à **« Photos reçues, à saisir dans DHL »**.

**L'équipe**
- La commande apparaît dans la tuile **« À saisir dans DHL »**.
- Les commandes payées **sans photos depuis plus de 48 h** apparaissent dans **« À relancer »**.

> Pas encore fait : un courriel d'alerte à l'équipe quand les photos arrivent. Aujourd'hui, il faut regarder le tableau de bord.

---

## 5. Planification du ramassage

**L'équipe** (dans l'admin, fiche de la commande, carte « Prochaine action »)
1. Regarde les 4 photos, le packing slip, l'adresse et les notes d'accès.
2. Crée l'envoi chez DHL avec son compte.
3. Revient dans l'admin et saisit **le numéro DHL** et **la date de ramassage**, puis valide : **une seule action**.

**Le système**
- Enregistre le numéro et la date (historique tracé avec l'auteur) et passe la commande à **« Ramassage planifié »**.
- Envoie au client un courriel de confirmation avec **la date de ramassage uniquement**.
- **DHL n'est jamais nommé** et le numéro DHL n'est jamais montré au client.

**Le client** : reçoit « Votre colis sera ramassé le … » et voit la date sur la page de suivi.

---

## 6. Ramassage, transit, arrivée, suivi

**L'équipe** met à jour l'état au fil de l'eau : « Ramassé » → « En transit » → « Arrivé » (dernière étape). Chaque changement est inscrit dans l'historique avec son auteur.

**Le client** suit son colis sur `/colis` avec son numéro **et** le courriel de la commande. Il voit une frise des étapes (Commande, Payé, Photos reçues, Ramassage planifié, Ramassé, En transit, Arrivé) avec un texte clair à chaque étape. Aucun lien vers DHL.

---

## Annulation et cas particuliers

| Situation | Ce qui se passe |
|-----------|-----------------|
| Le client n'a jamais payé | Commande reste « En attente de paiement ». Le lien expire après 3 jours. Rien d'automatique : suppression à la main. |
| Le client ne dépose pas ses photos | Apparaît dans « À relancer » après 48 h. L'équipe le relance. |
| Colis refusé ou trop différent de la déclaration | L'équipe annule et rembourse dans Stripe. Dépassement de poids/dimensions : réclamé hors du site. |
| Erreur de saisie du client | L'équipe corrige les détails dans l'admin (correction tracée). |
| Bordereau perdu | Bouton « Renvoyer le bordereau » sur la fiche. |
| Deuxième paiement ou prix changé | Alerte à l'équipe, remboursement à la main dans Stripe. |

## Ce que voit l'équipe dans l'admin (`/admin`)

- **Tuiles** (vue globale) : En attente de paiement · Payées · Photos à recevoir · À relancer · À saisir dans DHL · En cours · Arrivées · Annulées, plus le total encaissé.
- **Liste** paginée, filtrable par état, avec recherche, barre de progression par commande.
- **Fiche** : tout le dossier (client, adresse, notes d'accès, destinataire, articles, valeur, paiement et commission, photos, packing slip, historique) et la **prochaine action** à faire.

## Points ouverts (à décider)

- Alerte courriel à l'équipe à la réception des photos.
- Packing slip obligatoire ou facultatif ?
- Le tarif de 62 $/kg couvre-t-il DHL avec ramassage à domicile, partout au Canada ?
- Liste des articles interdits à afficher au client ?
- Le formulaire en 3 étapes et le dépôt de photos sur téléphone n'ont pas encore été vus dans un navigateur ; Stripe n'a pas encore été essayé avec de vraies clés de test.
