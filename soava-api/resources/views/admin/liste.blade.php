@extends('admin.gabarit')
@section('titre', 'Commandes')
@section('contenu')
  @php
    $statuts = App\Models\Statut::liste();
    $etapes = $statuts->whereBetween('ordre', [1, 5]);
    $lien = fn (?string $code) => '/admin?'.http_build_query(array_filter(['etat' => $code, 'q' => $q]));
  @endphp
  <h1>Commandes</h1>

  <form method="get" action="/admin" role="search">
    @if ($etat)<input type="hidden" name="etat" value="{{ $etat->code }}">@endif
    <label for="q">Chercher un numéro, un nom, un courriel ou un téléphone</label>
    <input id="q" type="search" name="q" value="{{ $q }}">
    <button>Chercher</button>
  </form>

  <nav class="filtres" aria-label="Filtrer par état" style="margin-top:16px">
    <a href="{{ $lien(null) }}" @if (! $etat) aria-current="true" @endif>Toutes ({{ $compteurs->sum() }})</a>
    @foreach ($statuts as $st)
      @if ($st->ordre > 0 || ($compteurs[$st->id] ?? 0))
        <a href="{{ $lien($st->code) }}" @if ($etat?->id === $st->id) aria-current="true" @endif>{{ $st->nom }} ({{ $compteurs[$st->id] ?? 0 }})</a>
      @endif
    @endforeach
  </nav>

  @forelse ($commandes as $c)
    @php $st = $statuts->find($c->statut_id); @endphp
    <a class="carte" href="/admin/commandes/{{ $c->reference }}">
      <strong>{{ $c->reference }}</strong> <span class="badge {{ $st?->code }}">{{ $st?->nom }}</span>
      @if ($st && $st->ordre >= 1 && $st->ordre <= 5)
        <span class="barre" role="img" aria-label="Étape {{ $st->ordre }} sur {{ $etapes->count() }}">
          @foreach ($etapes as $e)<i @class(['fait' => $e->ordre <= $st->ordre])></i>@endforeach
        </span>
      @else
        <br>
      @endif
      <span class="discret">{{ $c->client->nom }} · {{ $c->ramassage->ville ?? '?' }} → {{ $c->destinataire->ville }} · {{ $c->colis->total }} CAD · {{ $c->created_at->format('Y-m-d H:i') }}</span>
    </a>
  @empty
    <p>Aucune commande ne correspond.</p>
  @endforelse
  @if ($commandes->previousPageUrl())<a class="bouton secondaire" href="{{ $commandes->previousPageUrl() }}">Plus récentes</a>@endif
  @if ($commandes->nextPageUrl())<a class="bouton secondaire" href="{{ $commandes->nextPageUrl() }}">Plus anciennes</a>@endif
  <form method="post" action="/admin/deconnexion">@csrf<button class="secondaire">Se déconnecter</button></form>
@endsection
