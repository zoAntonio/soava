<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Compte de l'équipe pour /admin : le mot de passe est saisi au clavier, jamais versionné.
Artisan::command('admin:creer {email}', function (string $email) {
    $mdp = (string) $this->secret('Mot de passe (12 caractères au moins)');
    if (strlen($mdp) < 12) {
        $this->error('Mot de passe trop court.');

        return 1;
    }
    App\Models\User::updateOrCreate(['email' => $email], ['name' => $email, 'password' => $mdp]);
    $this->info('Compte prêt.');
});

// Remet la base à vide pour les essais. Les comptes /admin (users) sont gardés.
Artisan::command('db:nettoyer {--force : ne pas demander de confirmation}', function () {
    if (app()->isProduction()) {
        $this->error('Interdit en production : ce sont les commandes des clients.');

        return 1;
    }
    $base = DB::connection()->getDatabaseName();
    if (! $this->option('force') && ! $this->confirm("Effacer clients, commandes, paiements et photos de « $base » ?")) {
        return 1;
    }
    // Ordre imposé par les clés étrangères ; supprimer un devis supprime ses événements.
    DB::transaction(function () {
        foreach (['paiements', 'devis', 'clients'] as $table) {
            DB::table($table)->delete();
        }
    });
    Storage::disk('local')->deleteDirectory('colis');
    $this->info('Base nettoyée.');
})->purpose('Vide les commandes, clients, paiements et photos (hors production)');
