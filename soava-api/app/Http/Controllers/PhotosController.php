<?php

namespace App\Http\Controllers;

use App\Models\Devis;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PhotosController extends Controller
{
    /** Photos du colis avec le bordereau, après le paiement. Retrouvé par numéro et courriel, comme le suivi. */
    public function __invoke(Request $request): JsonResponse
    {
        $d = $request->validate([
            'reference' => 'required|string|max:40',
            'courriel' => 'required|string|max:200',
            // Longueur, hauteur et largeur au mètre, puis le colis sur la balance.
            'photos' => 'required|array|size:4',
            'photos.*' => 'required|file|mimes:jpg,jpeg,png|max:1024',
        ]);
        $devis = Devis::where('reference', strtoupper(preg_replace('/\s+/', '', $d['reference'])))
            ->whereRaw('lower(client_courriel) = ?', [mb_strtolower(trim($d['courriel']))])
            ->firstOrFail();

        $dossier = "colis/{$devis->reference}";
        DB::transaction(function () use ($devis, $request, $dossier) {
            $commande = Devis::lockForUpdate()->find($devis->id);
            // Seul l'état « payé » attend les photos : pas de second dépôt, pas de dépôt avant paiement.
            abort_unless($commande->statut === 'paye', 409);

            $commande->photos()->createMany(array_map(
                fn ($f) => ['chemin' => $f->store($dossier, 'local') ?: throw new RuntimeException('photo non enregistrée')],
                array_values($request->file('photos')),
            ));
            $commande->changerStatut('photos_recues');
        });

        return response()->json(['statut' => 'photos_recues']);
    }
}
