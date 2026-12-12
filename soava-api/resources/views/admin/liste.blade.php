@extends('admin.gabarit')
@section('titre', 'Tableau de bord')
@section('largeur', 'large')
@section('contenu')
  @php
    $statuts = App\Models\Statut::liste();
    $etapes = $statuts->whereBetween('ordre', [1, 7]);
    $argent = fn ($n) => number_format($n, 2, ',', ' ').' CAD';
  @endphp
  <header class="entete">
    <h1>Tableau de bord</h1>
    <p class="discret" id="direct-info" role="status" aria-live="polite">Mise à jour automatique toutes les 10 secondes</p>
  </header>

  <nav class="tuiles" aria-label="Filtres rapides" id="direct-tuiles">
    @foreach (['', 'paye', 'relance', 'photos_recues', 'en_cours', 'arrive'] as $cle)
      @php [$nom, $nombre] = $tuiles[$cle]; @endphp
      <a @class(['carte', 'agir' => in_array($cle, ['photos_recues', 'relance']) && $nombre > 0]) href="/admin{{ $cle ? '?etat='.$cle : '' }}" @if ($filtre === (string) $cle) aria-current="true" @endif>
        <span class="discret">{{ $nom }}</span><b>{{ $nombre }}</b>
      </a>
    @endforeach
  </nav>

  <div class="carte">
    <form method="get" action="/admin" role="search" class="recherche">
      <div>
        <label for="q">Numéro, nom, courriel ou téléphone</label>
        <input id="q" type="search" name="q" value="{{ $q }}">
      </div>
      <div>
        <label for="etat">Filtre</label>
        <select id="etat" name="etat">
          <option value="">Toutes les commandes</option>
          @if ($filtre === 'payees')<option value="payees" selected>Payées</option>@endif
          @if ($filtre === 'en_cours')<option value="en_cours" selected>En route</option>@endif
          @if ($filtre === 'relance')<option value="relance" selected>À relancer</option>@endif
          @foreach ($statuts->where('ordre', '>', 0) as $st)
            <option value="{{ $st->code }}" @selected($filtre === $st->code)>{{ $st->nom }}</option>
          @endforeach
        </select>
      </div>
      <button>Chercher</button>
    </form>

    <div id="direct-liste">
    @if ($commandes->isEmpty())
      <p>Aucune commande ne correspond.</p>
    @else
      <table>
        <thead><tr><th>Commande</th><th>Client</th><th>Trajet</th><th>Montant</th><th>État</th></tr></thead>
        <tbody>
          @foreach ($commandes as $c)
            @php $st = $statuts->find($c->statut_id); @endphp
            <tr data-ref="{{ $c->reference }}">
              <td data-titre="Commande" class="ref">
                <a href="/admin/commandes/{{ $c->reference }}">{{ $c->reference }}</a>
                <span class="discret">{{ $c->created_at->format('d/m H:i') }}@if ($c->numero_dhl) · DHL {{ $c->numero_dhl }}@endif</span>
              </td>
              <td data-titre="Client">{{ $c->client_nom }}</td>
              <td data-titre="Trajet">{{ $c->ramassage->ville ?? '?' }} → {{ $c->destinataire->ville }}</td>
              {{-- Sans prix au kilo : demande d'avant le passage au CAD. --}}
              <td data-titre="Montant">{{ $c->colis->prix_kg ? $argent($c->colis->total) : number_format($c->colis->total, 0, ',', ' ').' Ar' }}{{ $c->paiement ? '' : ' (non payé)' }}</td>
              <td data-titre="État">
                <div>
                  <span class="badge {{ $st?->code }}">{{ $st?->nom }}</span>
                  @if ($st && $st->ordre >= 1 && $st->ordre <= 7)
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
    <div class="pagination">
      <p class="discret">Page {{ $commandes->currentPage() }} sur {{ $commandes->lastPage() }} · {{ $commandes->total() }} commande(s), {{ $commandes->perPage() }} par page</p>
      <div>
        @if ($commandes->previousPageUrl())<a class="bouton secondaire" href="{{ $commandes->previousPageUrl() }}">Plus récentes</a>@endif
        @if ($commandes->nextPageUrl())<a class="bouton secondaire" href="{{ $commandes->nextPageUrl() }}">Plus anciennes</a>@endif
      </div>
    </div>
    </div>
  </div>
  <script src="/admin-direct.js" defer></script>
@endsection
