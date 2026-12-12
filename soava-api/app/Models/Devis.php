<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Devis extends Model
{
    protected $table = 'devis';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['alerte_envoyee_le' => 'datetime', 'date_ramassage' => 'date'];
    }

    /** Code de l'état (`paye`, `ramasse`…) à partir de `statut_id`. */
    public function getStatutAttribute(): ?string
    {
        return Statut::codeDe($this->statut_id);
    }

    /** Chaque changement d'état laisse une trace datée ; répéter le même état ne fait rien. */
    public function changerStatut(string $code): void
    {
        if ($code === $this->statut) {
            return;
        }
        $id = Statut::idDe($code);
        $this->update(['statut_id' => $id]);
        $this->evenements()->create(['statut_id' => $id, 'user_id' => auth()->id()]);
    }

    /** Détails modifiables, en texte : sert à comparer avant et après une correction. */
    public function details(): array
    {
        $r = $this->ramassage;
        $d = $this->destinataire;
        $c = $this->colis;

        return [
            'Client' => "{$this->client_nom} · {$this->client_courriel} · {$this->client_telephone}",
            'Adresse de ramassage' => "{$r->rue}, {$r->ville} ({$r->province}) {$r->code_postal}",
            'Appartement' => (string) $r->appartement,
            'Code, sonnette ou notes' => (string) $r->acces,
            'Destinataire' => "{$d->nom} · {$d->telephone}",
            'Adresse du destinataire' => "{$d->rue}, {$d->ville}, {$d->code}",
            'Poids et dimensions' => ($c->poids + 0)." kg · {$c->longueur} × {$c->largeur} × {$c->hauteur} cm",
            'Prix' => "{$c->total} CAD",
            'Contenu' => $this->articles->map(fn ($a) => "{$a->quantite} × {$a->description}")->join(', '),
            'Valeur totale' => ($this->valeur_declaree + 0).' CAD',
            'Motif' => (string) $this->motif,
            'Remarque' => (string) $this->remarque,
        ];
    }

    // withDefault : les anciennes demandes n'ont pas d'adresse de ramassage.
    public function ramassage(): HasOne
    {
        return $this->hasOne(Ramassage::class)->withDefault();
    }

    public function destinataire(): HasOne
    {
        return $this->hasOne(Destinataire::class)->withDefault();
    }

    public function colis(): HasOne
    {
        return $this->hasOne(Colis::class)->withDefault();
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class)->orderBy('id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->select('id', 'devis_id', 'mime')->orderBy('id'); // sans le contenu : lourd
    }

    public function evenements(): HasMany
    {
        return $this->hasMany(Evenement::class);
    }

    public function modifications(): HasMany
    {
        return $this->hasMany(Modification::class);
    }

    public function paiement(): HasOne
    {
        return $this->hasOne(Paiement::class);
    }
}
