<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NettoyerTest extends TestCase
{
    use CreeUneCommande, RefreshDatabase;

    public function test_vide_les_commandes_et_garde_les_comptes_admin(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('colis/x/a.png', 'x');
        User::factory()->create();
        $this->commande();

        $this->artisan('db:nettoyer', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseEmpty('devis');
        $this->assertDatabaseEmpty('evenements');
        $this->assertDatabaseEmpty('clients');
        $this->assertDatabaseCount('users', 1);
        Storage::disk('local')->assertMissing('colis/x/a.png');
    }

    public function test_refuse_en_production(): void
    {
        $this->commande();
        $this->app['env'] = 'production';

        $this->artisan('db:nettoyer', ['--force' => true])->assertFailed();

        $this->assertDatabaseCount('devis', 1);
    }
}
