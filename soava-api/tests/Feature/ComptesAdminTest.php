<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComptesAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->role = 'admin';
        $u->save();

        return $u;
    }

    public function test_l_equipe_ne_voit_pas_la_gestion_des_comptes(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk()->assertDontSee('/admin/equipe');
        $this->get('/admin/equipe')->assertForbidden();
        $this->post('/admin/equipe', ['name' => 'x', 'email' => 'x@example.com', 'password' => 'un-bon-mot-de-passe', 'role' => 'admin'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_l_admin_cree_un_compte_qui_peut_se_connecter(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/equipe')->assertOk();
        $this->post('/admin/equipe', ['name' => 'Aina', 'email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe', 'role' => 'equipe'])->assertSessionHas('message');
        $this->post('/admin/equipe', ['name' => 'Court', 'email' => 'c@example.com', 'password' => 'court', 'role' => 'equipe'])->assertSessionHasErrors('password');
        $this->post('/admin/equipe', ['name' => 'Doublon', 'email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe', 'role' => 'equipe'])->assertSessionHasErrors('email');

        auth()->logout();
        $this->post('/admin/connexion', ['email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe'])->assertRedirect('/admin');
        $this->assertSame('equipe', User::firstWhere('email', 'aina@example.com')->role);
    }

    public function test_un_compte_desactive_est_refuse_et_deconnecte(): void
    {
        $admin = $this->admin();
        $aina = User::factory()->create(['email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe']);

        $this->actingAs($admin)->post("/admin/equipe/{$aina->id}/actif")->assertSessionHas('message');
        $this->post("/admin/equipe/{$admin->id}/actif")->assertStatus(422); // pas soi-même
        $this->assertFalse($aina->fresh()->actif);

        auth()->logout();
        $this->post('/admin/connexion', ['email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe'])->assertSessionHasErrors('email');

        // Session ouverte avant la désactivation : coupée à la prochaine action.
        $this->actingAs($aina->fresh())->get('/admin')->assertRedirect('/admin/connexion');
    }

    public function test_les_pages_admin_ont_des_en_tetes_de_protection(): void
    {
        $this->get('/admin/connexion')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    private function echecs(string $email, int $n, string $mdp = 'faux'): void
    {
        for ($i = 1; $i <= $n; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])->post('/admin/connexion', ['email' => $email, 'password' => $mdp]);
        }
    }

    public function test_cinq_echecs_bloquent_le_compte_meme_avec_le_bon_mot_de_passe(): void
    {
        User::factory()->create(['email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe']);
        $this->echecs('aina@example.com', 5);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])->post('/admin/connexion', ['email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(16)->minutes();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.98'])->post('/admin/connexion', ['email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe'])->assertRedirect('/admin');
    }

    public function test_un_courriel_inconnu_donne_le_meme_message_qu_un_mauvais_mot_de_passe(): void
    {
        User::factory()->create(['email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe']);

        $a = $this->post('/admin/connexion', ['email' => 'aina@example.com', 'password' => 'faux'])->assertSessionHasErrors('email');
        $b = $this->post('/admin/connexion', ['email' => 'inconnu@example.com', 'password' => 'faux'])->assertSessionHasErrors('email');

        $this->assertSame(session('errors')->first('email'), 'Courriel ou mot de passe incorrect.');
    }

    public function test_la_reussite_remet_le_compteur_a_zero(): void
    {
        User::factory()->create(['email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe']);
        $this->echecs('aina@example.com', 4);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.50'])->post('/admin/connexion', ['email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe'])->assertRedirect('/admin');
        auth()->logout();

        $this->echecs('aina@example.com', 4);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.51'])->post('/admin/connexion', ['email' => 'aina@example.com', 'password' => 'un-bon-mot-de-passe'])->assertRedirect('/admin');
    }

    public function test_une_injection_sql_dans_le_courriel_est_refusee(): void
    {
        $this->post('/admin/connexion', ['email' => "' OR '1'='1' --", 'password' => "' OR '1'='1"])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }
}
