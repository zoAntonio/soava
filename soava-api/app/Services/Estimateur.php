<?php

namespace App\Services;

/** Calcul du prix d'un envoi, en CAD. Seule source de vérité : le frontend ne calcule jamais. */
class Estimateur
{
    public static function estimer(float $poids, float $longueur, float $largeur, float $hauteur): array
    {
        $c = config('tarifs');
        $volumetrique = ($longueur * $largeur * $hauteur) / $c['diviseur_volume'];
        // round() avant ceil() : évite qu'une poussière de calcul (4,0000001) ajoute une tranche.
        $facture = ceil(round(max($poids, $volumetrique) / $c['arrondi_kg'], 6)) * $c['arrondi_kg'];

        return [
            'volumetrique' => $volumetrique,
            'facture' => $facture,
            'prix_kg' => $c['prix_kg'],
            // Arrondi au dollar supérieur.
            'total' => (int) ceil(max($c['minimum'], $facture * $c['prix_kg'])),
        ];
    }
}
