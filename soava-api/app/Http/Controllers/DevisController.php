<?php

namespace App\Http\Controllers;

use App\Mail\FinaliserPaiement;
use App\Models\Devis;
use App\Models\Statut;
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
        $m = $request->validate(self::reglesMesures());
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
            ...self::reglesDetails(),
            'cle' => 'required|uuid',
            'langue' => ['nullable', Rule::in(['fr', 'en'])],
            // Preuves : longueur, hauteur et largeur au mètre, puis le colis sur la balance.
            'photos' => 'required|array|size:4',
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
                $devis = Devis::create([
                    ...self::client($d),
                    'reference' => $reference,
                    'cle_idempotence' => $d['cle'],
                    'statut_id' => Statut::idDe('en_attente_paiement'),
                    'langue' => $d['langue'] ?? 'fr',
                    'motif' => $d['motif'],
                    'remarque' => $d['remarque'] ?? null,
                    'valeur_declaree' => self::valeurDeclaree($d['articles']),
                ]);
                $devis->ramassage()->create(self::ramassage($d));
                $devis->destinataire()->create(self::destinataire($d) + ['pays' => 'MG']);
                $devis->colis()->create(self::mesures($d) + [
                    'poids_volumetrique' => $e['volumetrique'],
                    'poids_facture' => $e['facture'],
                    'prix_kg' => $e['prix_kg'],
                    'total' => $e['total'],
                ]);
                $devis->articles()->createMany($d['articles']);
                // Disque privé : les photos ne sont lisibles que depuis l'admin.
                $devis->photos()->createMany(array_map(
                    fn ($f) => ['chemin' => $f->store($dossier, 'local') ?: throw new RuntimeException('photo non enregistrée')],
                    array_values($request->file('photos')),
                ));
                $devis->evenements()->create(['statut_id' => $devis->statut_id]);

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
            Mail::to($devis->client_courriel)->send(new FinaliserPaiement($devis));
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

        return response()->json(['reference' => $devis->reference, 'total' => $devis->colis->total, 'url' => $url], $statut);
    }

    private static function reglesMesures(): array
    {
        return [
            'poids' => 'required|numeric|gt:0|max:1000',
            'longueur' => 'required|integer|min:1|max:400',
            'largeur' => 'required|integer|min:1|max:400',
            'hauteur' => 'required|integer|min:1|max:400',
        ];
    }

    /** Détails d'une commande : mêmes règles à la création et à la correction dans l'admin. */
    public static function reglesDetails(): array
    {
        return [
            ...self::reglesMesures(),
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
        ];
    }

    public static function client(array $d): array
    {
        return ['client_nom' => $d['nom'], 'client_courriel' => $d['courriel'], 'client_telephone' => $d['telephone']];
    }

    public static function ramassage(array $d): array
    {
        return ['rue' => $d['expRue'], 'ville' => $d['expVille'], 'province' => $d['expProvince'], 'code_postal' => Str::upper($d['expCodePostal'])];
    }

    public static function destinataire(array $d): array
    {
        return ['nom' => $d['destNom'], 'telephone' => $d['destTelephone'], 'rue' => $d['destRue'], 'ville' => $d['destVille'], 'code' => $d['destCode']];
    }

    public static function mesures(array $d): array
    {
        return array_intersect_key($d, self::reglesMesures());
    }

    public static function valeurDeclaree(array $articles): float
    {
        return collect($articles)->sum(fn ($a) => $a['quantite'] * $a['valeur']);
    }
}
