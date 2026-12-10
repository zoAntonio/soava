@extends('admin.gabarit')
@section('titre', 'Tableau de bord')
@section('largeur', 'large')
@section('contenu')
  @php
    $statuts = App\Models\Statut::liste();
    $etapes = $statuts->whereBetween('ordre', [1, 5]);
    $argent = fn ($n) => number_format($n, 2, ',', ' ').' CAD';
  @endphp
  <h1>Tableau de bord</h1>

  <nav class="tuiles" aria-label="Chiffres clés et filtres">
    @foreach ($tuiles as $cle => [$nom, $nombre])
      <a class="carte" href="/admin{{ $cle ? '?etat='.$cle : '' }}" @if ($filtre === (string) $cle) aria-current="true" @endif>
        <span class="discret">{{ $nom }}</span><b>{{ $nombre }}</b>
      </a>
    @endforeach
    <div class="carte"><span class="discret">Encaissé (CAD)</span><b>{{ number_format($encaisse, 2, ',', ' ') }}</b></div>
  </nav>

  <form method="post" action="/admin/dhl" class="carte recherche">
    @csrf
    <div>
      <label for="reference">Numéro Soava (SV-…)</label>
      <input id="reference" name="reference" maxlength="40" required value="{{ old('reference') }}">
    </div>
    <div>
      <label for="numero_dhl">Numéro DHL</label>
      <input id="numero_dhl" name="numero_dhl" maxlength="40" required value="{{ old('numero_dhl') }}">
    </div>
    <button>Enregistrer le numéro DHL</button>
  </form>

  <div class="carte">
    <form method="get" action="/admin" role="search" class="recherche">
      <div>
        <label for="q">Numéro, nom, courriel ou téléphone</label>
        <input id="q" type="search" name="q" value="{{ $q }}">
      </div>
      <div>
        <label for="etat">État</label>
        <select id="etat" name="etat">
          <option value="">Tous les états</option>
          @if ($filtre === 'payees')<option value="payees" selected>Payées</option>@endif
          @if ($filtre === 'en_cours')<option value="en_cours" selected>À acheminer</option>@endif
          @foreach ($statuts->where('ordre', '>', 0) as $st)
            <option value="{{ $st->code }}" @selected($filtre === $st->code)>{{ $st->nom }}</option>
          @endforeach
        </select>
      </div>
      <button class="secondaire">Chercher</button>
    </form>

    @if ($commandes->isEmpty())
      <p>Aucune commande ne correspond.</p>
    @else
      <table>
        <thead><tr><th>Commande</th><th>Date</th><th>Client</th><th>Trajet</th><th>Montant</th><th>Paiement</th><th>État</th></tr></thead>
        <tbody>
          @foreach ($commandes as $c)
            @php $st = $statuts->find($c->statut_id); @endphp
            <tr>
              <td data-titre="Commande"><a href="/admin/commandes/{{ $c->reference }}">{{ $c->reference }}</a>@if ($c->numero_dhl) <span class="discret">DHL {{ $c->numero_dhl }}</span>@endif</td>
              <td data-titre="Date">{{ $c->created_at->format('Y-m-d') }}</td>
              <td data-titre="Client">{{ $c->client_nom }}</td>
              <td data-titre="Trajet">{{ $c->ramassage->ville ?? '?' }} → {{ $c->destinataire->ville }}</td>
              {{-- Sans prix au kilo : demande d'avant le passage au CAD. --}}
              <td data-titre="Montant">{{ $c->colis->prix_kg ? $argent($c->colis->total) : number_format($c->colis->total, 0, ',', ' ').' Ar' }}</td>
              <td data-titre="Paiement">{{ $c->paiement ? 'Reçu' : 'Non reçu' }}</td>
              <td data-titre="État">
                <div>
                  <span class="badge {{ $st?->code }}">{{ $st?->nom }}</span>
                  @if ($st && $st->ordre >= 1 && $st->ordre <= 5)
                    <span class="barre" role="img" aria-label="Étape {{ $st->ordre }} sur {{ $etapes->count() }}">
                      @foreach ($etapes as $e)<i @class(['fait' => $e->ordre <= $st->ordre])></i>@endforeach
                    </span>
                  @endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
    <p class="discret">Page {{ $commandes->currentPage() }} sur {{ $commandes->lastPage() }} · {{ $commandes->total() }} commande(s), 20 par page</p>
    @if ($commandes->previousPageUrl())<a class="bouton secondaire" href="{{ $commandes->previousPageUrl() }}">Plus récentes</a>@endif
    @if ($commandes->nextPageUrl())<a class="bouton secondaire" href="{{ $commandes->nextPageUrl() }}">Plus anciennes</a>@endif
  </div>

  <form method="post" action="/admin/deconnexion">@csrf<button class="secondaire">Se déconnecter</button></form>
@endsection
