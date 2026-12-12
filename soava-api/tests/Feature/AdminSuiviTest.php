<?php

namespace Tests\Feature;

use App\Models\Statut;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSuiviTest extends TestCase
{
    use CreeUneCommande, RefreshDatabase;

    public function test_sans_connexion_rien_n_est_visible(): void
    {
        $d = $this->commande();

        foreach (['/admin', "/admin/commandes/{$d->reference}", "/admin/commandes/{$d->reference}/photos/0"] as $url) {
            $this->get($url)->assertRedirect('/admin/connexion');
        }
        $this->post("/admin/commandes/{$d->reference}", ['statut_id' => Statut::idDe('arrive')])->assertRedirect('/admin/connexion');
        $this->post("/admin/commandes/{$d->reference}/details", [])->assertRedirect('/admin/connexion');
        $this->assertSame('en_attente_paiement', $d->fresh()->statut);
    }

    public function test_la_connexion(): void
    {
        User::factory()->create(['email' => 'frere@example.com', 'password' => 'un-bon-mot-de-passe']);

        $this->get('/admin/connexion')->assertOk();
        $this->post('/admin/connexion', ['email' => 'frere@example.com', 'password' => 'faux'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/admin/connexion', ['email' => 'frere@example.com', 'password' => 'un-bon-mot-de-passe'])->assertRedirect('/admin');
        $this->assertAuthenticated();
    }

    public function test_la_liste_se_met_a_jour_toute_seule(): void
    {
        $d = $this->commande();
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk()->assertSee('id="direct-liste"', false)->assertSee('data-ref="'.$d->reference.'"', false)->assertSee('/admin-direct.js');
        $this->assertFileExists(public_path('admin-direct.js'));
    }

    public function test_la_liste_est_paginee(): void
    {
        $commandes = collect(range(1, 21))->map(fn () => $this->commande());
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk()->assertSee($commandes->last()->reference)->assertDontSee($commandes->first()->reference);
        $this->get('/admin?page=2')->assertSee($commandes->first()->reference)->assertSee('Page 2 sur 2');
    }

    public function test_la_fiche_montre_les_photos_et_met_a_jour_l_etat(): void
    {
        $d = $this->commande();
        $this->actingAs(User::factory()->create());

        $this->get("/admin/commandes/{$d->reference}")->assertOk()->assertSee('10 rue Rideau')->assertSee('photos/1');
        $this->get("/admin/commandes/{$d->reference}/photos/0")->assertOk();
        $this->get("/admin/commandes/{$d->reference}/photos/9")->assertNotFound();

        $maj = ['statut_id' => Statut::idDe('ramasse'), 'numero_dhl' => '1234567890'];
        $this->post("/admin/commandes/{$d->reference}", $maj)->assertRedirect();
        $this->post("/admin/commandes/{$d->reference}", $maj)->assertRedirect();
        $this->post("/admin/commandes/{$d->reference}", ['statut_id' => 999])->assertSessionHasErrors('statut_id');

        $this->assertSame(['ramasse', '1234567890'], [$d->fresh()->statut, $d->fresh()->numero_dhl]);
        $this->assertSame(2, $d->evenements()->count()); // pas de doublon au second envoi
    }

    private function correction(array $sur = []): array
    {
        return [
            'nom' => 'Jean Client', 'courriel' => 'jean@example.com', 'telephone' => '514 555 0000',
            'expRue' => '10 rue Rideau', 'expVille' => 'Ottawa', 'expProvince' => 'ON', 'expCodePostal' => 'K1N 5W8',
            'destNom' => 'Rivo', 'destTelephone' => '034 00 000 00', 'destRue' => '1 rue X', 'destVille' => 'Tana', 'destCode' => '101',
            'poids' => 10, 'longueur' => 10, 'largeur' => 10, 'hauteur' => 10, 'motif' => 'cadeau',
            'articles' => [['description' => 'Livres', 'quantite' => 2], ['description' => '', 'quantite' => '']],
            'valeurTotale' => 25,
            ...$sur,
        ];
    }

    public function test_une_correction_est_tracee_et_recalcule_le_prix_non_paye(): void
    {
        $d = $this->commande();
        $this->actingAs(User::factory()->create());
        $url = "/admin/commandes/{$d->reference}/details";

        $this->get($url)->assertOk()->assertSee('10 rue Rideau');
        $this->post($url, $this->correction())->assertRedirect();
        $this->assertSame(0, $d->modifications()->count()); // rien de changé, rien de tracé

        $this->post($url, $this->correction(['poids' => 20, 'expRue' => '99 rue Bank']))->assertRedirect();

        $this->assertSame([1240, '99 rue Bank'], [$d->colis()->first()->total, $d->ramassage()->first()->rue]);
        $this->assertEqualsCanonicalizing(['Adresse de ramassage', 'Poids et dimensions', 'Prix'], $d->modifications()->pluck('champ')->all());
        $this->get("/admin/commandes/{$d->reference}")->assertSee('99 rue Bank')->assertSee('10 rue Rideau');

        $this->post($url, $this->correction(['articles' => []]))->assertSessionHasErrors('articles');
    }

    public function test_une_commande_payee_garde_son_montant_et_montre_l_ecart(): void
    {
        $d = $this->commande();
        $d->paiement()->create(['stripe_session_id' => 'cs_x', 'montant' => 62000, 'devise' => 'cad', 'paye_le' => now()]);
        $this->actingAs(User::factory()->create());

        $this->post("/admin/commandes/{$d->reference}/details", $this->correction(['poids' => 20]))->assertRedirect();

        $this->assertSame(620, $d->colis()->first()->total);
        $this->get("/admin/commandes/{$d->reference}")->assertSee('620,00 CAD');
    }

    public function test_la_liste_se_filtre_et_se_cherche(): void
    {
        $a = $this->commande(['reference' => 'SV-AAAAAAAA']);
        $b = $this->commande(['reference' => 'SV-BBBBBBBB']);
        $b->changerStatut('paye');
        $this->actingAs(User::factory()->create());

        $this->get('/admin?etat=paye')->assertSee('SV-BBBBBBBB')->assertDontSee('SV-AAAAAAAA');
        $b->paiement()->create(['stripe_session_id' => 'cs_y', 'montant' => 62000, 'devise' => 'cad', 'paye_le' => now()]);
        $r = $this->get('/admin?etat=payees')->assertSee('SV-BBBBBBBB')->assertDontSee('SV-AAAAAAAA');
        $this->assertSame([2, 1, 1, 1, 0, 0, 0, 0, 0], array_values(array_map(fn ($t) => $t[1], $r->viewData('tuiles'))));
        $this->assertEquals(620, $r->viewData('encaisse'));
        $b->changerStatut('photos_recues');
        $this->get('/admin?etat=photos_recues')->assertSee('SV-BBBBBBBB')->assertDontSee('SV-AAAAAAAA');
        $this->get('/admin?etat=en_cours')->assertDontSee('SV-BBBBBBBB');
        $this->get('/admin?q=aaaa')->assertSee('SV-AAAAAAAA')->assertDontSee('SV-BBBBBBBB');
        $this->get('/admin?q=%25')->assertDontSee($a->reference);
    }

    public function test_le_suivi_ne_montre_que_l_etat_et_les_dates(): void
    {
        $d = $this->commande(['reference' => 'SV-ABCD2345', 'numero_dhl' => '1234567890']);
        $d->changerStatut('paye');
        $avec = $this->withHeader('X-Api-Key', 'cle-de-test');

        $r = $avec->postJson('/api/suivi', ['reference' => ' sv-abcd2345 ', 'courriel' => 'JEAN@example.com '])->assertOk()
            ->assertJsonPath('reference', 'SV-ABCD2345')->assertJsonPath('statut', 'paye')->assertJsonCount(2, 'historique');
        $this->assertSame(['reference', 'statut', 'date_ramassage', 'historique'], array_keys($r->json()));
        $this->assertStringNotContainsString('1234567890', $r->getContent());

        $avec->postJson('/api/suivi', ['reference' => 'SV-INCONNUE', 'courriel' => 'jean@example.com'])->assertNotFound();
        $avec->postJson('/api/suivi', ['reference' => 'SV-ABCD2345', 'courriel' => 'autre@example.com'])->assertNotFound();
        $avec->postJson('/api/suivi', ['reference' => 'SV-ABCD2345'])->assertUnprocessable();
        $this->withHeader('X-Api-Key', 'faux')->postJson('/api/suivi', ['reference' => 'SV-ABCD2345'])->assertUnauthorized();
    }

    private function photosCommande(): array
    {
        $png = fn () => \Illuminate\Http\UploadedFile::fake()->createWithContent('p.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        return ['reference' => 'SV-PHOTOS01', 'courriel' => 'jean@example.com', 'photos' => [$png(), $png(), $png()]];
    }

    public function test_les_photos_apres_paiement_font_passer_a_photos_recues(): void
    {
        Storage::fake('local');
        $d = $this->commande(['reference' => 'SV-PHOTOS01']);
        $d->photos()->delete();
        $entetes = ['X-Api-Key' => 'cle-de-test', 'Accept' => 'application/json'];

        // Avant le paiement : refusé.
        $this->withHeaders($entetes)->post('/api/photos', $this->photosCommande())->assertStatus(409);
        // Mauvais courriel : introuvable.
        $this->withHeaders($entetes)->post('/api/photos', [...$this->photosCommande(), 'courriel' => 'autre@example.com'])->assertNotFound();

        $d->changerStatut('paye');
        $this->withHeaders($entetes)->post('/api/photos', $this->photosCommande())->assertOk();
        $this->assertSame('photos_recues', $d->fresh()->statut);
        $this->assertCount(3, $d->photos);
        // Pas de second dépôt.
        $this->withHeaders($entetes)->post('/api/photos', $this->photosCommande())->assertStatus(409);
    }

    public function test_planifier_enregistre_la_date_et_ecrit_au_client_sans_nommer_le_transporteur(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $d = $this->commande();
        $this->actingAs(User::factory()->create());
        $date = now()->addDays(3)->toDateString();

        // Trop tôt : les photos ne sont pas reçues.
        $this->post("/admin/commandes/{$d->reference}/planifier", ['numero_dhl' => '123', 'date_ramassage' => $date])->assertStatus(409);

        $d->changerStatut('photos_recues');
        $this->post("/admin/commandes/{$d->reference}/planifier", ['numero_dhl' => '', 'date_ramassage' => $date])->assertSessionHasErrors('numero_dhl');
        $this->post("/admin/commandes/{$d->reference}/planifier", ['numero_dhl' => '123', 'date_ramassage' => $date])->assertRedirect();

        $d->refresh();
        $this->assertSame(['ramassage_planifie', '123', $date], [$d->statut, $d->numero_dhl, $d->date_ramassage->toDateString()]);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RamassagePlanifie::class, fn ($m) => $m->hasTo('jean@example.com'));
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RamassagePlanifie::class, function ($m) use ($d) {
            // Sans les images : le logo intégré (base64) peut contenir « dhl » par hasard.
            $texte = strtolower(preg_replace('/src="[^"]*"/', '', $m->render()));

            return ! str_contains($texte, 'dhl') && str_contains($texte, strtolower($d->reference));
        });
    }
}
