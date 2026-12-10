@extends('admin.gabarit')
@section('titre', $d->reference)
@section('contenu')
  <p><a class="bouton" href="/admin">Toutes les commandes</a></p>
  <h1>{{ $d->reference }}</h1>

  <form method="post" action="/admin/commandes/{{ $d->reference }}" class="carte">
    @csrf
    <label for="statut_id">État du colis</label>
    <select id="statut_id" name="statut_id" required>
      @if ($d->statut === 'demande')<option value="">Ancienne demande</option>@endif
      @foreach (App\Models\Statut::liste()->where('ordre', '>', 0) as $st)
        <option value="{{ $st->id }}" @selected($d->statut_id === $st->id)>{{ $st->nom }}</option>
      @endforeach
    </select>
    <label for="numero_dhl">Numéro DHL (jamais montré au client)</label>
    <input id="numero_dhl" name="numero_dhl" maxlength="40" value="{{ $d->numero_dhl }}">
    <button>Enregistrer</button>
  </form>

  <div class="carte">
    <a class="bouton secondaire" href="/admin/commandes/{{ $d->reference }}/details">Modifier les détails</a>
    <dl>
      <dt>Paiement</dt><dd>{{ $d->paiement ? number_format($d->paiement->montant / 100, 2, ',', ' ').' CAD, '.$d->paiement->paye_le->format('Y-m-d H:i') : 'Non payé' }}</dd>
      <dt>Prix de la commande</dt><dd>{{ $d->colis->total }} {{ $d->colis->prix_kg ? 'CAD' : 'Ar' }}</dd>
      @if ($d->paiement)
        @php
          $ecart = (int) ceil(max(config('tarifs.minimum'), $d->colis->poids_facture * $d->colis->prix_kg)) - $d->paiement->montant / 100;
        @endphp
        @if ($d->colis->prix_kg && $ecart > 0)<dt>Écart à réclamer (hors du site)</dt><dd class="erreur">{{ number_format($ecart, 2, ',', ' ') }} CAD</dd>@endif
      @endif
      <dt>Client</dt><dd>{{ $d->client_nom }} · <a href="tel:{{ $d->client_telephone }}">{{ $d->client_telephone }}</a> · {{ $d->client_courriel }}</dd>
      <dt>Ramassage</dt><dd>{{ $d->ramassage->rue }}, {{ $d->ramassage->ville }} ({{ $d->ramassage->province }}) {{ $d->ramassage->code_postal }}</dd>
      <dt>Destinataire</dt><dd>{{ $d->destinataire->nom }} · {{ $d->destinataire->telephone }}<br>{{ $d->destinataire->rue }}, {{ $d->destinataire->ville }}, {{ $d->destinataire->code }}</dd>
      <dt>Colis déclaré</dt><dd>{{ $d->colis->poids }} kg · {{ $d->colis->longueur }} × {{ $d->colis->largeur }} × {{ $d->colis->hauteur }} cm</dd>
      <dt>Contenu</dt>
      @foreach ($d->articles as $a)<dd>{{ $a['quantite'] }} × {{ $a['description'] }} ({{ $a['valeur'] }} CAD)</dd>@endforeach
      @if ($d->remarque)<dt>Remarque</dt><dd>{{ $d->remarque }}</dd>@endif
    </dl>
  </div>

  <div class="carte">
    <h2>Preuves</h2>
    @forelse ($d->photos as $n => $photo)
      <img src="/admin/commandes/{{ $d->reference }}/photos/{{ $n }}" alt="Preuve {{ $n + 1 }} du colis {{ $d->reference }}" loading="lazy">
    @empty
      <p>Aucune photo.</p>
    @endforelse
  </div>

  <div class="carte">
    <h2>Historique des états</h2>
    <dl>
      @foreach ($evenements as $e)
        <dt>{{ $e->created_at->format('Y-m-d H:i') }} · {{ $e->auteur->name ?? 'automatique' }}</dt>
        <dd>{{ App\Models\Statut::liste()->find($e->statut_id)?->nom }}</dd>
      @endforeach
    </dl>
  </div>

  <div class="carte">
    <h2>Modifications des détails</h2>
    <dl>
      @forelse ($modifications as $m)
        <dt>{{ $m->created_at->format('Y-m-d H:i') }} · {{ $m->auteur->name ?? '?' }} · {{ $m->champ }}</dt>
        <dd><del class="discret">{{ $m->ancienne ?: 'vide' }}</del><br>{{ $m->nouvelle ?: 'vide' }}</dd>
      @empty
        <p>Aucune modification.</p>
      @endforelse
    </dl>
    @if ($modifications->previousPageUrl())<a class="bouton secondaire" href="{{ $modifications->previousPageUrl() }}">Plus récentes</a>@endif
    @if ($modifications->nextPageUrl())<a class="bouton secondaire" href="{{ $modifications->nextPageUrl() }}">Plus anciennes</a>@endif
  </div>
@endsection
