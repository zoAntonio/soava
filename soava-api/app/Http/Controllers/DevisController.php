<?php

namespace App\Http\Controllers;

use App\Mail\FinaliserPaiement;
use App\Models\Client;
use App\Models\Devis;
use App\Services\Estimateur;
use App\Services\PaiementStripe;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class DevisController extends Controller
{
    private const PROVINCES = ['AB', 'BC', 'MB', 'NB', 'NL', 'NS', 'NT', 'NU', 'ON', 'PE', 'QC', 'SK', 'YT'];

    /** Estimation affichée au client : jamais le prix au kilo ni le minimum. */
    public function estimation(Request $request): JsonResponse
    {
        $m = $request->validate($this->reglesMesures());
        $e = Estimateur::estimer($m['poids'], $m['longueur'], $m['largeur'], $m['hauteur']);

        return response()->json(['volumetrique' => $e['volumetrique'], 'facture' => $e['facture'], 'total' => $e['total']]);
    }

    /** Enregistre la commande avec ses preuves ; elle reste en attente jusqu'au webhook de Stripe. */
    public function store(Request $request): JsonResponse
    {
        // Envoi en multipart : les réponses du formulaire sont en JSON dans `donnees`, les photos à part.
        if (is_string($json = $request->input('donnees'))) {
            $request->merge(json_decode($json, true) ?: []);
        }

        $d = $request->validate([
            ...$this->reglesMesures(),
            'cle' => 'required|uuid',
            'langue' => ['nullable', Rule::in(['fr', 'en'])],
            'nom' => 'required|string|max:120',
            'courriel' => 'required|email|max:200',
            'telephone' => 'required|string|max:40',
            'expRue' => 'required|string|max:200',
            'expVille' => 'required|string|max:100',
            'expProvince' => ['required', Rule::in(self::PROVINCES)],
            'expCodePostal' => ['required', 'regex:/^[A-Za-z]\d[A-Za-z][ -]?\d[A-Za-z]\d$/'],
            'destNom' => 'required|string|max:120',
            'destTelephone' => 'required|string|max:40',
            'destRue' => 'required|string|max:200',
            'destVille' => 'required|string|max:100',
            'destCode' => 'required|string|max:40',
            'motif' => ['required', Rule::in(['cadeau', 'personnel', 'vente'])],
            'remarque' => 'nullable|string|max:500',
            'articles' => 'required|array|min:1|max:10',
            'articles.*.description' => 'required|string|max:200',
            'articles.*.quantite' => 'required|integer|min:1|max:1000',
            'articles.*.valeur' => 'required|numeric|gt:0|max:100000',
            // Preuves : colis avec le mètre et sur la balance.
            'photos' => 'required|array|min:2|max:4',
            'photos.*' => 'required|file|mimes:jpg,jpeg,png|max:1024',
        ]);

        // Double envoi (double clic, nouvel essai) : on renvoie la commande déjà enregistrée, sans second courriel.
        if ($existant = Devis::firstWhere('cle_idempotence', $d['cle'])) {
            return $this->reponse($existant);
        }

        $e = Estimateur::estimer($d['poids'], $d['longueur'], $d['largeur'], $d['hauteur']);
        $reference = 'SV-'.Str::upper(Str::random(8));
        $dossier = "colis/$reference";

        try {
            $devis = DB::transaction(function () use ($request, $d, $e, $reference, $dossier) {
                $client = Client::updateOrCreate(
                    ['courriel' => $d['courriel']],
                    ['nom' => $d['nom'], 'telephone' => $d['telephone']],
                );

                $devis = $client->devis()->create([
                    'reference' => $reference,
                    'cle_idempotence' => $d['cle'],
                    'statut' => 'en_attente_paiement',
                    'langue' => $d['langue'] ?? 'fr',
                    'exp_rue' => $d['expRue'],
                    'exp_ville' => $d['expVille'],
                    'exp_province' => $d['expProvince'],
                    'exp_code_postal' => Str::upper($d['expCodePostal']),
                    'dest_nom' => $d['destNom'],
                    'dest_telephone' => $d['destTelephone'],
                    'dest_rue' => $d['destRue'],
                    'dest_ville' => $d['destVille'],
                    'dest_code' => $d['destCode'],
                    'pays' => 'MG',
                    'poids' => $d['poids'],
                    'longueur' => $d['longueur'],
                    'largeur' => $d['largeur'],
                    'hauteur' => $d['hauteur'],
                    'poids_volumetrique' => $e['volumetrique'],
                    'poids_facture' => $e['facture'],
                    'prix_kg' => $e['prix_kg'],
                    'total' => $e['total'],
                    'motif' => $d['motif'],
                    'remarque' => $d['remarque'] ?? null,
                    'articles' => $d['articles'],
                    'valeur_declaree' => collect($d['articles'])->sum(fn ($a) => $a['quantite'] * $a['valeur']),
                    // Disque privé : les photos ne sont lisibles que depuis l'admin.
                    'photos' => array_map(
                        fn ($f) => $f->store($dossier, 'local') ?: throw new RuntimeException('photo non enregistrée'),
                        array_values($request->file('photos')),
                    ),
                ]);
                $devis->evenements()->create(['statut' => $devis->statut]);

                return $devis;
            });
        } catch (UniqueConstraintViolationException $ex) {
            Storage::disk('local')->deleteDirectory($dossier);

            // Deux requêtes identiques arrivées en même temps : l'autre a gagné.
            return $this->reponse(Devis::where('cle_idempotence', $d['cle'])->firstOr(fn () => throw $ex));
        } catch (Throwable $ex) {
            Storage::disk('local')->deleteDirectory($dossier);
            throw $ex;
        }

        // La commande est gardée : même sans redirection, ce courriel permet de payer.
        try {
            Mail::to($devis->client->courriel)->send(new FinaliserPaiement($devis));
        } catch (Throwable $ex) {
            report($ex);
        }

        return $this->reponse($devis, 201);
    }

    private function reponse(Devis $devis, int $statut = 200): JsonResponse
    {
        $url = null;
        if ($devis->statut === 'en_attente_paiement') {
            try {
                $url = app(PaiementStripe::class)->creerSession($devis);
            } catch (Throwable $ex) {
                report($ex);
            }
        }

        return response()->json(['reference' => $devis->reference, 'total' => $devis->total, 'url' => $url], $statut);
    }

    private function reglesMesures(): array
    {
        return [
            'poids' => 'required|numeric|gt:0|max:1000',
            'longueur' => 'required|integer|min:1|max:400',
            'largeur' => 'required|integer|min:1|max:400',
            'hauteur' => 'required|integer|min:1|max:400',
        ];
    }
}
