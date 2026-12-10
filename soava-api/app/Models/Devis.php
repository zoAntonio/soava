<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Devis extends Model
{
    /** Libellés pour l'équipe ; ceux du client sont dans soava/src/lib/i18n.ts. */
    public const STATUTS = [
        'en_attente_paiement' => 'En attente de paiement',
        'paye' => 'Payé, ramassage à venir',
        'ramasse' => 'Ramassé',
        'en_transit' => 'En transit',
        'arrive' => 'Arrivé à Madagascar',
        'annule' => 'Annulé',
    ];

    protected $table = 'devis';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['articles' => 'array', 'photos' => 'array', 'alerte_envoyee_le' => 'datetime'];
    }

    /** Chaque changement d'état laisse une trace datée ; répéter le même état ne fait rien. */
    public function changerStatut(string $statut): void
    {
        if ($statut === $this->statut) {
            return;
        }
        $this->update(['statut' => $statut]);
        $this->evenements()->create(['statut' => $statut]);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function evenements(): HasMany
    {
        return $this->hasMany(Evenement::class);
    }

    public function paiement(): HasOne
    {
        return $this->hasOne(Paiement::class);
    }
}
