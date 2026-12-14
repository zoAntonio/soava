# Lot courriels, lien de paiement, reçus Stripe, connexion admin : plan d'implémentation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Courriels en liste lisibles sur téléphone, lien de paiement expiré géré et renvoyable, reçu Stripe stocké et visible dans l'admin, connexion admin mieux protégée, résumé du poids volumétrique.

**Architecture:** Tout dans `soava-api/` (Laravel, Blade). On réutilise `FinaliserPaiement` (lien signé 3 jours), `PaiementStripe::frais`, la table `paiements`, `AdminController::tracer`. Aucun changement côté Next.js.

**Tech Stack:** Laravel, Blade, PHPUnit (SQLite en mémoire), Stripe PHP SDK (simulé dans les tests).

**Spec:** `docs/superpowers/specs/2026-12-14-lot-courriel-paiement-admin-design.md`

## Global Constraints

- Courriels FR/EN (`$devis->langue`), jamais de mention de DHL ni de tarifs au client.
- Cibles cliquables ≥ 44 px (CLAUDE.md, skill `ux-ui`) ; `prefers-reduced-motion` respecté.
- Test : `vendor/bin/phpunit` dans `soava-api/` ; après le code, `graphify update .`.
- Pas de liste complète exportée (pagination) : rien de nouveau ici ne liste.
- Écart au spec (appel du réalisateur) : la trace du renvoi de lien va dans `modifications` via `tracer`, pas dans `evenements` (qui ne sert qu'aux changements d'état).

## Review Focus

- Valeur très longue (courriel, adresse) dans un courriel à 320 px : doit se couper, pas déborder.
- Lien expiré ouvert pour une commande déjà payée : doit rediriger vers « merci », pas montrer l'avertissement.
- Renvoi de lien sur une commande payée ou annulée : refusé (409).
- Compte bloqué puis bon mot de passe pendant le blocage : refusé quand même.
- Paiement sans `receipt_url` (Stripe n'a pas encore la charge) ou ancien paiement : la fiche n'affiche pas de lien cassé.

---

### Task 1: Courriels en liste, lisibles sur téléphone

**Files:**
- Modify: `soava-api/resources/views/mail/lignes.blade.php`, `mail/finaliser.blade.php`, `mail/cadre.blade.php`
- Test: `soava-api/tests/Feature/CourrielsTest.php`

**Interfaces:**
- Consumes: `@include('mail.lignes', ['lignes' => array titre => valeur])` (inchangé, lignes vides ignorées).
- Produces: même include, rendu en `<ul>`.

- [ ] **Step 1: Test `CourrielsTest`** (Mail::fake non requis : `(new Bordereau($devis))->render()`, créer la commande comme `PaiementTest::commande()` + paiement) :
  - `test_le_bordereau_est_une_liste_a_puces` : le rendu contient `<ul`, `<li`, `Numéro de colis`, et ne contient plus `<td ` dans la zone des infos.
  - `test_les_valeurs_longues_se_coupent` : avec un courriel de 80 caractères sans espace, le rendu contient `overflow-wrap:anywhere`.
  - `test_le_courriel_de_finalisation_utilise_la_liste` : `FinaliserPaiement` contient `<li` et le montant.
- [ ] **Step 2:** Lancer `vendor/bin/phpunit --filter CourrielsTest`, attendu : FAIL.
- [ ] **Step 3:** Réécrire `lignes.blade.php` en `<ul style="margin:0 0 20px;padding-left:20px">` avec un `<li style="margin:0 0 10px;overflow-wrap:anywhere">` par ligne : `<strong>{{ $titre }}</strong> : {{ $valeur }}`. `finaliser.blade.php` remplace son tableau par `@include('mail.lignes', …)` (numéro, montant). `cadre.blade.php` : police de base 16 px, `-webkit-text-size-adjust:100%`, `.bouton` pleine largeur et `min-height:44px` sous 600 px.
- [ ] **Step 4:** Relancer le test, attendu : PASS. Puis `vendor/bin/phpunit` complet (les tests existants qui cherchent du texte dans les courriels doivent rester verts).
- [ ] **Step 5:** Vérifier à l'œil à 320 px (ouvrir le rendu HTML d'un bordereau dans Chrome, largeur 320). Commit : `git commit -m "courriels en liste lisible sur téléphone"`.

### Task 2: Lien de paiement expiré et renvoi depuis l'admin

**Files:**
- Modify: `soava-api/bootstrap/app.php` (rendu de `InvalidSignatureException` pour la route `paiement`), `config/app.php` (`contact_telephone` = `env('CONTACT_TELEPHONE')`), `.env.example`, `routes/web.php`, `AdminController.php`, `resources/views/admin/fiche.blade.php`
- Create: `resources/views/paiement-expire.blade.php`
- Test: `tests/Feature/PaiementTest.php`

**Interfaces:**
- Produces: route `POST /admin/commandes/{devis:reference}/lien-paiement` → `AdminController::renvoyerLienPaiement(Devis $devis): RedirectResponse`.
- Consumes: `new FinaliserPaiement($devis)` ; `AdminController::tracer($devis, array $avant, array $apres)`.

- [ ] **Step 1: Tests** dans `PaiementTest` :
  - `test_un_lien_expire_affiche_l_avertissement_avec_les_contacts` : après `travel(4)->days()`, `GET` du lien → 403 avec corps contenant `config('mail.devis_destinataire')` et `config('app.contact_telephone')`.
  - `test_un_lien_invalide_pour_une_commande_payee_redirige_vers_merci` (commande payée, lien expiré → redirection vers `/paiement/merci?numero=…`).
  - `test_l_admin_renvoie_un_lien_de_paiement` : `Mail::fake()`, connecté, commande `en_attente_paiement` → `Mail::assertSent(FinaliserPaiement::class)` et une ligne dans `modifications`.
  - `test_pas_de_renvoi_si_payee_ou_annulee` : 409 et rien d'envoyé.
- [ ] **Step 2:** Lancer `--filter PaiementTest`, attendu : FAIL sur les nouveaux tests.
- [ ] **Step 3:** Implémenter `renvoyerLienPaiement` (`abort_unless($devis->statut === 'en_attente_paiement', 409)`, envoi, `tracer(['Lien de paiement' => ''], ['Lien de paiement' => 'renvoyé le '.now()->format('Y-m-d H:i')])`, redirection avec `message`). Dans `bootstrap/app.php`, `renderable` sur `InvalidSignatureException` : si la route est `paiement` et que la commande n'est plus `en_attente_paiement` et n'est pas `annule`, rediriger vers la page « merci » (même logique que `StripeController::payer`), sinon `response()->view('paiement-expire', [...], 403)` (texte FR/EN selon `langue` de la commande si trouvée, sinon FR). Bouton « Renvoyer un lien de paiement » sur la fiche, sous la condition de statut, classe `secondaire` comme « Renvoyer le bordereau ».
- [ ] **Step 4:** Relancer, attendu : PASS ; suite complète verte.
- [ ] **Step 5:** Commit : `git commit -m "avertissement de lien expiré et renvoi du lien de paiement"`.

### Task 3: Reçu Stripe stocké et affiché

**Files:**
- Create: `database/migrations/2026_12_15_000000_recu_stripe_sur_paiement.php`, `app/Console/Commands/RecupererRecus.php` (`paiements:recus`)
- Modify: `app/Services/PaiementStripe.php`, `app/Http/Controllers/StripeController.php` (rien si `frais()` est déjà étalé dans `Paiement::create`), `resources/views/admin/fiche.blade.php`
- Test: `tests/Feature/PaiementTest.php`

**Interfaces:**
- Produces: colonne `paiements.receipt_url` (string 500, nullable) ; `PaiementStripe::frais(?string): array` renvoie en plus `'receipt_url' => ?string` (null si erreur) ; commande `php artisan paiements:recus` remplit `receipt_url` des paiements où il est null (lecture par lots de 100, `chunkById`).
- Consumes: `latest_charge.receipt_url`, déjà chargé par l'expand existant.

- [ ] **Step 1: Tests** : (a) `test_le_webhook_garde_l_url_du_recu` (réutiliser la façon dont `PaiementTest` simule Stripe, ajouter `receipt_url` à la charge simulée) → `paiements.receipt_url` rempli ; (b) `test_la_fiche_montre_le_lien_du_recu_seulement_s_il_existe` : avec URL, `assertSee('Voir le reçu Stripe')` ; sans, `assertDontSee`.
- [ ] **Step 2:** Lancer, attendu : FAIL.
- [ ] **Step 3:** Migration, `frais()` (3e clé), lien `target="_blank" rel="noopener"` dans la ligne « Paiement » de la fiche ; commande artisan avec une seule requête Stripe par paiement, en continuant si l'une échoue.
- [ ] **Step 4:** Relancer, attendu : PASS ; `php artisan migrate` sur la base locale.
- [ ] **Step 5:** Commit : `git commit -m "reçu Stripe stocké en base et lié dans l'admin"`.

### Task 4: Connexion admin protégée et refaite

**Files:**
- Modify: `app/Http/Controllers/AdminController.php` (`connecter`), `resources/views/admin/connexion.blade.php`, `resources/css/app.css`
- Test: `tests/Feature/ComptesAdminTest.php`

**Interfaces:**
- Produces: blocage par `RateLimiter::tooManyAttempts('admin-login:'.Str::lower($email), 5)`, 15 min (`hit(..., 900)`), effacé à la réussite ; message identique pour courriel inconnu ou mauvais mot de passe ; message de blocage « Trop d'essais. Réessayez dans N minutes. ».

- [ ] **Step 1: Tests** : `test_cinq_echecs_bloquent_le_compte_meme_avec_le_bon_mot_de_passe` (5 mauvais essais depuis des IP différentes via `withServerVariables`, puis le bon mot de passe → erreur, pas de session) ; `test_un_courriel_inconnu_donne_le_meme_message` ; `test_une_injection_sql_dans_le_courriel_est_refusee` (`"' OR '1'='1"` → erreur de validation `email`, aucune connexion, table `users` intacte) ; `test_la_reussite_remet_le_compteur_a_zero`.
- [ ] **Step 2:** Lancer, attendu : FAIL.
- [ ] **Step 3:** Implémenter dans `connecter` (avant `Auth::attempt`). Refaire la vue : carte centrée, logo, champs ≥ 44 px, un seul bouton principal, bouton « afficher le mot de passe » si simple ; `autocomplete` conservés.
- [ ] **Step 4:** Relancer, attendu : PASS ; suite complète verte. Revue visuelle de la page (mobile et bureau).
- [ ] **Step 5:** Commit : `git commit -m "connexion admin: blocage par compte et nouveau design"`.

### Task 5: Résumé du poids volumétrique

**Files:**
- Create: `docs/poids-volumetrique.md`

- [ ] **Step 1:** Relire `Estimateur.php`, `config/tarifs.php`, `tests/Unit/EstimateurTest.php` et le calculateur du site (`soava/src/components/site/Calculateur.tsx`) pour confirmer qu'aucun calcul n'est refait côté navigateur.
- [ ] **Step 2:** Écrire le `.md` : formule `L×l×h / 5000`, poids facturé = max(réel, volumétrique) arrondi au 0,5 kg supérieur, prix = max(80 $, 62 $ × facturé) arrondi au dollar supérieur ; 4 exemples chiffrés (volumétrique gagnant, réel gagnant, minimum 80 $, arrondi 4,0000001 → 4,0) ; points à confirmer avec le frère (diviseur DHL réel, arrondi DHL).
- [ ] **Step 3:** Si un exemple du `.md` ne correspond pas à `Estimateur::estimer`, le vérifier avec `php artisan tinker`. Commit : `git commit -m "doc: résumé du calcul du poids volumétrique"`.

### Task 6: Vérification finale

- [ ] **Step 1:** `vendor/bin/phpunit` complet, attendu : tout vert ; `graphify update .` ; mettre à jour `CLAUDE.md` (section « Fonctionnement de la commande » : lien expiré, reçu, blocage de connexion, variable `CONTACT_TELEPHONE`).
- [ ] **Step 2:** Commit : `git commit -m "docs: CLAUDE.md à jour"`.
