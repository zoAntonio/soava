<?php

namespace App\Http\Controllers;

use App\Mail\DemandeDevisRecue;
use App\Models\Client;
use App\Models\Devis;
use App\Services\Estimateur;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class DevisController extends Controller
{
    /** Estimation affichée au client : jamais le détail transport / carburant / marge. */
    public function estimation(Request $request): JsonResponse
    {
        $m = $this->mesures($request);
        $e = Estimateur::estimer(Estimateur::zone($m['pays']), $m['poids'], $m['longueur'], $m['largeur'], $m['hauteur']);

        return response()->json(['volumetrique' => $e['volumetrique'], 'facture' => $e['facture'], 'total' => $e['total']]);
    }

    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            ...$this->reglesMesures(),
            'cle' => 'required|uuid',
            'nom' => 'required|string|max:120',
            'courriel' => 'required|email|max:200',
            'telephone' => 'required|string|max:40',
            'destNom' => 'required|string|max:120',
            'destTelephone' => 'required|string|max:40',
            'destRue' => 'required|string|max:200',
            'destVille' => 'required|string|max:100',
            'destCode' => 'required|string|max:40',
            'motif' => ['required', Rule::in(['cadeau', 'personnel', 'vente'])],
            'remarque' => 'nullable|string|max:500',
            'interdit' => 'accepted',
            'articles' => 'required|array|min:1|max:10',
            'articles.*.description' => 'required|string|max:200',
            'articles.*.quantite' => 'required|integer|min:1|max:1000',
            'articles.*.valeur' => 'required|numeric|gt:0|max:100000',
        ]);

        // Double envoi (double clic, nouvel essai) : on renvoie la demande déjà enregistrée, sans second courriel.
        if ($existant = Devis::firstWhere('cle_idempotence', $d['cle'])) {
            return $this->reponse($existant);
        }

        $zone = Estimateur::zone($d['pays']);
        $e = Estimateur::estimer($zone, $d['poids'], $d['longueur'], $d['largeur'], $d['hauteur']);

        try {
            $devis = DB::transaction(function () use ($d, $zone, $e) {
                $client = Client::updateOrCreate(
                    ['courriel' => $d['courriel']],
                    ['nom' => $d['nom'], 'telephone' => $d['telephone']],
                );

                return $client->devis()->create([
                    'reference' => 'SV-'.Str::upper(Str::random(8)),
                    'cle_idempotence' => $d['cle'],
                    'dest_nom' => $d['destNom'],
                    'dest_telephone' => $d['destTelephone'],
                    'dest_rue' => $d['destRue'],
                    'dest_ville' => $d['destVille'],
                    'dest_code' => $d['destCode'],
                    'pays' => $d['pays'],
                    'zone' => $zone,
                    'poids' => $d['poids'],
                    'longueur' => $d['longueur'],
                    'largeur' => $d['largeur'],
                    'hauteur' => $d['hauteur'],
                    'poids_volumetrique' => $e['volumetrique'],
                    'poids_facture' => $e['facture'],
                    'transport' => $e['transport'],
                    'carburant' => $e['carburant'],
                    'marge' => $e['marge'],
                    'total' => $e['total'],
                    'motif' => $d['motif'],
                    'remarque' => $d['remarque'] ?? null,
                    'articles' => $d['articles'],
                    'valeur_declaree' => collect($d['articles'])->sum(fn ($a) => $a['quantite'] * $a['valeur']),
                ]);
            });
        } catch (UniqueConstraintViolationException $ex) {
            // Deux requêtes identiques arrivées en même temps : l'autre a gagné.
            return $this->reponse(Devis::where('cle_idempotence', $d['cle'])->firstOr(fn () => throw $ex));
        }

        // La demande est déjà gardée : un courriel perdu ne la fait pas disparaître (alerte_envoyee_le reste vide).
        try {
            Mail::to(config('mail.devis_destinataire'))->send(new DemandeDevisRecue($devis));
            $devis->update(['alerte_envoyee_le' => now()]);
        } catch (Throwable $ex) {
            report($ex);
        }

        return $this->reponse($devis, 201);
    }

    private function reponse(Devis $devis, int $statut = 200): JsonResponse
    {
        return response()->json(['reference' => $devis->reference, 'total' => $devis->total], $statut);
    }

    private function reglesMesures(): array
    {
        return [
            'pays' => ['required', 'string', Rule::in(array_keys(config('tarifs.zones')))],
            'poids' => 'required|numeric|gt:0|max:1000',
            'longueur' => 'required|integer|min:1|max:400',
            'largeur' => 'required|integer|min:1|max:400',
            'hauteur' => 'required|integer|min:1|max:400',
        ];
    }

    private function mesures(Request $request): array
    {
        return $request->validate($this->reglesMesures());
    }
}
