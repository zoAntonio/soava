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
        // Le numéro seul ne suffit pas : il faut aussi le courriel de la commande.
        $d = $request->validate(['reference' => 'required|string|max:40', 'courriel' => 'required|string|max:200']);
        // Même réponse 404 pour un numéro inconnu ou un mauvais courriel : rien à deviner.
        $devis = Devis::where('reference', strtoupper(preg_replace('/\s+/', '', $d['reference'])))
            ->whereRaw('lower(client_courriel) = ?', [mb_strtolower(trim($d['courriel']))])
            ->firstOrFail();

        return response()->json([
            'reference' => $devis->reference,
            'statut' => $devis->statut,
            // La date du ramassage seulement, jamais le transporteur.
            'date_ramassage' => $devis->date_ramassage?->toDateString(),
            'historique' => $devis->evenements()->orderBy('id')->limit(30)->get()
                ->map(fn ($e) => ['statut' => $e->statut, 'date' => $e->created_at->toIso8601String()]),
        ]);
    }
}
