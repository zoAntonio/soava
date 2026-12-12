<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NettoyerTest extends TestCase
{
    use CreeUneCommande, RefreshDatabase;

    public function test_vide_les_commandes_et_garde_les_comptes_admin(): void
    {
        User::factory()->create();
        $this->commande();

        $this->artisan('db:nettoyer', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseEmpty('devis');
        $this->assertDatabaseEmpty('evenements');
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseEmpty('photos');
    }

    public function test_refuse_en_production(): void
    {
        $this->commande();
        $this->app['env'] = 'production';

        $this->artisan('db:nettoyer', ['--force' => true])->assertFailed();

        $this->assertDatabaseCount('devis', 1);
    }
}
