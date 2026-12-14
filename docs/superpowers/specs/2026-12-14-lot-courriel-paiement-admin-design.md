# Lot : courriels, lien de paiement, reçus Stripe, connexion admin (14 décembre 2026)

## Intention
L'équipe doit dépanner un client dont le lien de paiement a expiré sans passer par Stripe, retrouver le reçu de chaque paiement, et l'accès admin doit mieux résister aux essais répétés. Les courriels doivent rester lisibles sur téléphone.

## Liste de départ (reprise telle quelle)
1. Courriels : informations en liste à puces (« • **Libellé** : valeur »).
2. Avertissement quand le lien de paiement ne marche plus (courriel et téléphone de contact) + renvoi d'un nouveau lien par courriel depuis l'admin.
3. Vérifier le poids volumétrique et en donner le résumé dans un `.md`.
4. Voir le reçu Stripe du client dans l'admin (lien sur la fiche).
5. Récupérer les reçus des débits et les stocker en base.
6. Refaire le design de la connexion admin ; limiter les essais ; vérifier l'injection SQL.

## Objectifs / hors-objectifs
- Objectifs : les six points, plus lisibilité mobile de tous les courriels.
- Hors-objectifs : changer le calcul du prix ; rembourser depuis le site ; courriel à chaque changement d'état.
- Anti-objectif : montrer DHL ou les tarifs au client.

## Approches retenues (une seule voie raisonnable par point)
- **Courriels** : `mail/lignes.blade.php` devient une liste `<ul>` ; l'autre piste (garder le tableau) ne correspond pas à la demande. Lisibilité mobile : police de base 16 px, `word-break`/`overflow-wrap` sur les valeurs longues (adresses, courriels), largeur 100 %, bouton pleine largeur sous 600 px, liste sans largeur fixe en colonnes. Vérifié en largeur 320 px.
- **Lien expiré** : la route signée affiche une page d'avertissement (courriel + téléphone de `config`) au lieu d'une erreur. Bouton admin « Renvoyer un lien de paiement » sur la fiche, visible seulement à l'état `en_attente_paiement` ; nouveau lien signé de 3 jours envoyé par courriel (`FinaliserPaiement` existe déjà) ; ligne `evenements` pour la trace.
- **Reçu Stripe** : colonne `receipt_url` dans `paiements`, remplie par le webhook (charge déjà lue dans `PaiementStripe::frais`) ; lien « Voir le reçu Stripe » sur la fiche. Commande artisan pour récupérer les paiements déjà enregistrés (points 4 et 5 fusionnés : stocker le reçu en base *est* le récupérer).
- **Connexion** : blocage 15 min après 5 échecs par courriel (`RateLimiter`, clé courriel, en plus de la limite par IP), même message pour un courriel inconnu ; page refaite dans le style du site, cibles ≥ 44 px ; test d'injection SQL sur le champ courriel.
- **Poids volumétrique** : `docs/poids-volumetrique.md` (formule, exemples chiffrés, cas limites), sans changer le code.

## Contraintes
Backend Laravel stateless ; texte FR/EN pour les courriels ; pas de secret tarifaire côté navigateur ; tests `vendor/bin/phpunit`.

## Laissé au réalisateur
Libellés exacts, couleurs de la page de connexion (reprendre `admin/gabarit`), numéro de téléphone de contact (variable de config, à confirmer avec le client).
