<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Paiement extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['paye_le' => 'datetime', 'montant' => 'integer', 'commission' => 'integer', 'net' => 'integer'];
    }
}
