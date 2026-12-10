<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Devis;
use App\Models\Statut;

trait CreeUneCommande
{
    private function commande(array $sur = []): Devis
    {
        $client = Client::firstOrCreate(['courriel' => 'jean@example.com'], ['nom' => 'Jean Client', 'telephone' => '514 555 0000']);

        $devis = $client->devis()->create([
            'reference' => 'SV-'.strtoupper(fake()->unique()->lexify('????????')), 'cle_idempotence' => fake()->uuid(),
            'statut_id' => Statut::idDe('en_attente_paiement'), 'langue' => 'fr',
            'motif' => 'cadeau', 'valeur_declaree' => 25, ...$sur,
        ]);
        $devis->ramassage()->create(['rue' => '10 rue Rideau', 'ville' => 'Ottawa', 'province' => 'ON', 'code_postal' => 'K1N 5W8']);
        $devis->destinataire()->create(['nom' => 'Rivo', 'telephone' => '034 00 000 00', 'rue' => '1 rue X', 'ville' => 'Tana', 'code' => '101', 'pays' => 'MG']);
        $devis->colis()->create(['poids' => 10, 'longueur' => 10, 'largeur' => 10, 'hauteur' => 10, 'poids_volumetrique' => 0.2, 'poids_facture' => 10, 'prix_kg' => 62, 'total' => 620]);
        $devis->articles()->create(['description' => 'Livres', 'quantite' => 2, 'valeur' => 12.5]);
        $devis->photos()->createMany([['chemin' => 'colis/x/a.png'], ['chemin' => 'colis/x/b.png']]);
        $devis->evenements()->create(['statut_id' => $devis->statut_id]);

        return $devis;
    }
}
