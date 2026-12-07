<?php

use App\Http\Controllers\DevisController;
use Illuminate\Support\Facades\Route;

Route::middleware('cle.api')->group(function () {
    Route::post('/estimation', [DevisController::class, 'estimation']);
    Route::post('/devis', [DevisController::class, 'store']);
});
