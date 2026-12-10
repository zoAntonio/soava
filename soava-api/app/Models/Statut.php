<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/** États d'une commande. La base les référence par identifiant ; le code PHP et le site par `code`. */
class Statut extends Model
{
    public $timestamps = false;

    /** Quelques lignes fixes : lues une fois par requête. */
    public static function liste(): Collection
    {
        return once(fn () => self::orderBy('ordre')->get());
    }

    public static function idDe(string $code): int
    {
        return self::liste()->firstWhere('code', $code)->id;
    }

    public static function codeDe(?int $id): ?string
    {
        return self::liste()->find($id)?->code;
    }
}
