<?php

namespace Tests\Feature;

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
        $this->post("/admin/commandes/{$d->reference}", ['statut' => 'arrive'])->assertRedirect('/admin/connexion');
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

    public function test_la_liste_est_paginee(): void
    {
        $commandes = collect(range(1, 21))->map(fn () => $this->commande());
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk()->assertSee($commandes->last()->reference)->assertDontSee($commandes->first()->reference);
        $this->get('/admin?page=2')->assertSee($commandes->first()->reference);
    }

    public function test_la_fiche_montre_les_photos_et_met_a_jour_l_etat(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('colis/x/a.png', 'image');
        $d = $this->commande();
        $this->actingAs(User::factory()->create());

        $this->get("/admin/commandes/{$d->reference}")->assertOk()->assertSee('10 rue Rideau')->assertSee('photos/1');
        $this->get("/admin/commandes/{$d->reference}/photos/0")->assertOk();
        $this->get("/admin/commandes/{$d->reference}/photos/9")->assertNotFound();

        $maj = ['statut' => 'ramasse', 'numero_dhl' => '1234567890'];
        $this->post("/admin/commandes/{$d->reference}", $maj)->assertRedirect();
        $this->post("/admin/commandes/{$d->reference}", $maj)->assertRedirect();
        $this->post("/admin/commandes/{$d->reference}", ['statut' => 'invente'])->assertSessionHasErrors('statut');

        $this->assertSame(['ramasse', '1234567890'], [$d->fresh()->statut, $d->fresh()->numero_dhl]);
        $this->assertSame(2, $d->evenements()->count()); // pas de doublon au second envoi
    }

    public function test_le_suivi_ne_montre_que_l_etat_et_les_dates(): void
    {
        $d = $this->commande(['reference' => 'SV-ABCD2345', 'numero_dhl' => '1234567890']);
        $d->changerStatut('paye');
        $avec = $this->withHeader('X-Api-Key', 'cle-de-test');

        $r = $avec->postJson('/api/suivi', ['reference' => ' sv-abcd2345 '])->assertOk()
            ->assertJsonPath('reference', 'SV-ABCD2345')->assertJsonPath('statut', 'paye')->assertJsonCount(2, 'historique');
        $this->assertSame(['reference', 'statut', 'historique'], array_keys($r->json()));
        $this->assertStringNotContainsString('1234567890', $r->getContent());

        $avec->postJson('/api/suivi', ['reference' => 'SV-INCONNUE'])->assertNotFound();
        $this->withHeader('X-Api-Key', 'faux')->postJson('/api/suivi', ['reference' => 'SV-ABCD2345'])->assertUnauthorized();
    }
}
