<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Trace d'une correction faite dans l'admin : qui, quand, avant, après. */
class Modification extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
