<?php

// Tarifs (secret commercial : ne sort jamais du backend). Montants en dollars canadiens (CAD).
// Prix fixe au kilo facturé (Canada → Madagascar), avec un minimum par colis.
return [
    'prix_kg' => 62,
    'minimum' => 80,
    // Poids facturé arrondi à la tranche supérieure, comme DHL.
    'arrondi_kg' => 0.5,
    // Diviseur volumétrique DHL : L × l × h (cm) / 5000 = kg.
    'diviseur_volume' => 5000,
];
