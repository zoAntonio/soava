<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Devis extends Model
{
    protected $table = 'devis';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['articles' => 'array', 'alerte_envoyee_le' => 'datetime'];
    }

    /** Nom du pays en français pour les courriels (« Azerbaïdjan ») ; le code ISO si l'extension intl manque sur le serveur. */
    public function nomPays(): string
    {
        return (class_exists(\Locale::class) ? \Locale::getDisplayRegion('-'.$this->pays, 'fr') : '') ?: $this->pays;
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
