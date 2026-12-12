<?php

use App\Http\Controllers\DevisController;
use App\Http\Controllers\PhotosController;
use App\Http\Controllers\StripeController;
use App\Http\Controllers\SuiviController;
use Illuminate\Support\Facades\Route;

Route::middleware('cle.api')->group(function () {
    Route::post('/estimation', [DevisController::class, 'estimation'])->middleware('throttle:estimation');
    Route::post('/devis', [DevisController::class, 'store'])->middleware(['throttle:devis', 'turnstile']);
    Route::post('/suivi', SuiviController::class)->middleware('throttle:suivi');
    Route::post('/paiement/etat', [StripeController::class, 'etat'])->middleware('throttle:suivi');
    Route::post('/photos', PhotosController::class)->middleware('throttle:suivi');
});

// Appelé par Stripe : pas de clé API, la signature fait foi.
Route::post('/stripe/webhook', [StripeController::class, 'webhook']);
