<?php

namespace App\Services;

/** Calcul du prix d'un envoi. Seule source de vérité : le frontend ne calcule jamais. */
class Estimateur
{
    public static function zone(string $pays): ?int
    {
        return config('tarifs.zones')[$pays] ?? null;
    }

    // shortcut: le poids facturé n'est pas arrondi au 0,5 kg comme chez DHL ; à revoir avec la vraie grille.
    public static function estimer(int $zone, float $poids, float $longueur, float $largeur, float $hauteur): array
    {
        $c = config('tarifs');
        $volumetrique = ($longueur * $largeur * $hauteur) / $c['diviseur_volume'];
        $facture = max($poids, $volumetrique);
        $transport = $c['tarif_kg'][$zone] * $facture;
        $carburant = $transport * $c['surcharge_carburant'];
        $marge = $c['marge_fixe'] + $facture * $c['marge_kg'];

        return [
            'volumetrique' => $volumetrique,
            'facture' => $facture,
            'transport' => $transport,
            'carburant' => $carburant,
            'marge' => $marge,
            // Arrondi à la centaine d'ariary supérieure.
            'total' => (int) (ceil(($transport + $carburant + $marge) / 100) * 100),
        ];
    }
}
