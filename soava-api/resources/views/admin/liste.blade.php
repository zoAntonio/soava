@extends('admin.gabarit')
@section('titre', 'Commandes')
@section('contenu')
  <h1>Commandes</h1>
  @forelse ($commandes as $c)
    <a class="carte" href="/admin/commandes/{{ $c->reference }}">
      <strong>{{ $c->reference }}</strong> · {{ App\Models\Devis::STATUTS[$c->statut] ?? 'Ancienne demande' }}<br>
      <span class="discret">{{ $c->client->nom }} · {{ $c->total }} CAD · {{ $c->created_at->format('Y-m-d H:i') }}</span>
    </a>
  @empty
    <p>Aucune commande pour le moment.</p>
  @endforelse
  @if ($commandes->previousPageUrl())<a class="bouton" href="{{ $commandes->previousPageUrl() }}">Plus récentes</a>@endif
  @if ($commandes->nextPageUrl())<a class="bouton" href="{{ $commandes->nextPageUrl() }}">Plus anciennes</a>@endif
  <form method="post" action="/admin/deconnexion">@csrf<button>Se déconnecter</button></form>
@endsection
