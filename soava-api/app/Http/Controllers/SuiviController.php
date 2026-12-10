<?php

namespace App\Http\Controllers;

use App\Models\Devis;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuiviController extends Controller
{
    /** Public : uniquement l'état et les dates, aucune donnée personnelle ni numéro DHL. */
    public function __invoke(Request $request): JsonResponse
    {
        $saisi = $request->validate(['reference' => 'required|string|max:40'])['reference'];
        $devis = Devis::where('reference', strtoupper(preg_replace('/\s+/', '', $saisi)))->firstOrFail();

        return response()->json([
            'reference' => $devis->reference,
            'statut' => $devis->statut,
            'historique' => $devis->evenements()->orderBy('id')->limit(30)->get()
                ->map(fn ($e) => ['statut' => $e->statut, 'date' => $e->created_at->toIso8601String()]),
        ]);
    }
}
