<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\StripeController;
use App\Http\Controllers\UtilisateursController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->away(config('app.site_url')));

Route::get('/paiement/{devis:reference}', [StripeController::class, 'payer'])->middleware(['signed', 'throttle:20,1'])->name('paiement');

Route::prefix('admin')->middleware('admin.entetes')->group(function () {
    Route::get('/connexion', [AdminController::class, 'connexion'])->name('login');
    Route::post('/connexion', [AdminController::class, 'connecter'])->middleware('throttle:5,1');

    Route::middleware(['auth', 'admin.seul'])->group(function () {
        Route::middleware('admin.seul:admin')->prefix('equipe')->group(function () {
            Route::get('/', [UtilisateursController::class, 'liste']);
            Route::post('/', [UtilisateursController::class, 'creer']);
            Route::post('/{user}/actif', [UtilisateursController::class, 'basculer']);
            Route::post('/{user}/mot-de-passe', [UtilisateursController::class, 'motDePasse']);
        });
        Route::get('/', [AdminController::class, 'liste']);
        Route::get('/commandes/{devis:reference}', [AdminController::class, 'fiche']);
        Route::get('/commandes/{devis:reference}/photos/{n}', [AdminController::class, 'photo'])->whereNumber('n');
        Route::get('/commandes/{devis:reference}/packing-slip', [AdminController::class, 'packingSlip']);
        Route::post('/commandes/{devis:reference}/planifier', [AdminController::class, 'planifier']);
        Route::post('/commandes/{devis:reference}/lien-paiement', [AdminController::class, 'renvoyerLienPaiement']);
        Route::post('/commandes/{devis:reference}/bordereau', [AdminController::class, 'renvoyerBordereau']);
        Route::post('/commandes/{devis:reference}', [AdminController::class, 'modifier']);
        Route::get('/commandes/{devis:reference}/details', [AdminController::class, 'details']);
        Route::post('/commandes/{devis:reference}/details', [AdminController::class, 'enregistrerDetails']);
        Route::post('/deconnexion', [AdminController::class, 'deconnecter']);
    });
});
