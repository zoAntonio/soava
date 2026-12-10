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
