<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    protected $fillable = ['nom', 'courriel', 'telephone'];

    public function devis(): HasMany
    {
        return $this->hasMany(Devis::class);
    }
}
