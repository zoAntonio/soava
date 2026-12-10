<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Devis;

trait CreeUneCommande
{
    private function commande(array $sur = []): Devis
    {
        $client = Client::firstOrCreate(['courriel' => 'jean@example.com'], ['nom' => 'Jean Client', 'telephone' => '514 555 0000']);

        $devis = $client->devis()->create([
            'reference' => 'SV-'.strtoupper(fake()->unique()->lexify('????????')), 'cle_idempotence' => fake()->uuid(),
            'statut' => 'en_attente_paiement', 'langue' => 'fr', 'pays' => 'MG',
            'exp_rue' => '10 rue Rideau', 'exp_ville' => 'Ottawa', 'exp_province' => 'ON', 'exp_code_postal' => 'K1N 5W8',
            'dest_nom' => 'Rivo', 'dest_telephone' => '034 00 000 00', 'dest_rue' => '1 rue X', 'dest_ville' => 'Tana', 'dest_code' => '101',
            'poids' => 10, 'longueur' => 10, 'largeur' => 10, 'hauteur' => 10, 'poids_volumetrique' => 0.2, 'poids_facture' => 10,
            'prix_kg' => 62, 'total' => 620, 'motif' => 'cadeau', 'articles' => [['description' => 'Livres', 'quantite' => 2, 'valeur' => 12.5]],
            'valeur_declaree' => 25, 'photos' => ['colis/x/a.png', 'colis/x/b.png'], ...$sur,
        ]);
        $devis->evenements()->create(['statut' => $devis->statut]);

        return $devis;
    }
}
