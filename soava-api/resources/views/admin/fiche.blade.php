@extends('admin.gabarit')
@section('titre', $d->reference)
@section('contenu')
  <p><a class="bouton" href="/admin">Toutes les commandes</a></p>
  <h1>{{ $d->reference }}</h1>

  @if (in_array($d->statut, ['paye', 'photos_recues', 'ramassage_planifie']))
    <div class="carte">
      <h2>Prochaine action</h2>
      @if ($d->statut === 'paye')
        <p>En attente des photos du client. @if ($d->paiement) Payé le {{ $d->paiement->paye_le->format('Y-m-d H:i') }}. @endif</p>
      @else
        <p>Photos reçues. Créez l'envoi dans DHL, puis saisissez le numéro et la date de ramassage : le client reçoit un courriel avec la date seulement.</p>
        <form method="post" action="/admin/commandes/{{ $d->reference }}/planifier">
          @csrf
          <label for="plan_dhl">Numéro DHL (jamais montré au client)</label>
          <input id="plan_dhl" name="numero_dhl" maxlength="40" required value="{{ old('numero_dhl', $d->numero_dhl) }}">
          <label for="plan_date">Date de ramassage</label>
          <input id="plan_date" name="date_ramassage" type="date" required min="{{ now()->toDateString() }}" value="{{ old('date_ramassage', $d->date_ramassage?->toDateString()) }}">
          <button>{{ $d->statut === 'photos_recues' ? 'Planifier et prévenir le client' : 'Changer la date et prévenir le client' }}</button>
        </form>
      @endif
    </div>
  @endif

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
    @if ($d->paiement)<form method="post" action="/admin/commandes/{{ $d->reference }}/bordereau" style="display:inline">@csrf<button class="secondaire">Renvoyer le bordereau</button></form>@endif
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
      @if ($d->ramassage->appartement)<dt>Appartement</dt><dd>{{ $d->ramassage->appartement }}</dd>@endif
      @if ($d->ramassage->acces)<dt>Code, sonnette ou notes</dt><dd>{{ $d->ramassage->acces }}</dd>@endif
      @if ($d->date_ramassage)<dt>Date de ramassage</dt><dd>{{ $d->date_ramassage->format('Y-m-d') }}</dd>@endif
      @if ($d->packing_slip)<dt>Packing slip</dt><dd><a href="/admin/commandes/{{ $d->reference }}/packing-slip" target="_blank" rel="noopener">Ouvrir le fichier</a></dd>@endif
      <dt>Valeur déclarée</dt><dd>{{ $d->valeur_declaree + 0 }} CAD</dd>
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
      <p>{{ $d->statut === 'paye' ? 'En attente des photos du client.' : 'Aucune photo.' }}</p>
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
