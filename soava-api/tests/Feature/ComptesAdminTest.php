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
}
