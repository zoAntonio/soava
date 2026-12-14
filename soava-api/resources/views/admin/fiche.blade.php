@extends('admin.gabarit')
@section('titre', $d->reference)
@section('largeur', 'large')
@section('contenu')
  @php
    $statuts = App\Models\Statut::liste();
    $st = $statuts->find($d->statut_id);
    $etapes = $statuts->whereBetween('ordre', [1, 7]);
    $suivant = $st && $st->ordre >= 3 && $st->ordre <= 6 ? $etapes->firstWhere('ordre', $st->ordre + 1) : null;
    $url = '/admin/commandes/'.$d->reference;
  @endphp
  <header class="entete-fiche">
    <a class="retour" href="/admin">← Toutes les commandes</a>
    <h1>{{ $d->reference }} <span class="badge {{ $st?->code }}">{{ $st?->nom ?? 'Ancienne demande' }}</span></h1>
    <div class="sous-titre">
      @if ($d->numero_dhl)<span class="dhl">DHL {{ $d->numero_dhl }}</span>@endif
      @if ($st && $st->ordre >= 1 && $st->ordre <= 7)
        <span class="barre" role="img" aria-label="Étape {{ $st->ordre }} sur {{ $etapes->count() }}">
          @foreach ($etapes as $e)<i @class(['fait' => $e->ordre <= $st->ordre])></i>@endforeach
        </span>
      @endif
    </div>
  </header>

  <div class="fiche">
    {{-- Colonne principale : quoi faire, puis le colis --}}
    <div class="fiche-principal">
      <section class="carte action" aria-labelledby="t-action">
        <h2 id="t-action">Prochaine action</h2>
        @switch($d->statut)
          @case('en_attente_paiement')
            <p>Le client n'a pas encore payé. Rien à faire.</p>
            @break
          @case('paye')
            <p>En attente des 3 photos du client. @if ($d->paiement) Payé le {{ $d->paiement->paye_le->format('Y-m-d H:i') }}. @endif</p>
            @break
          @case('photos_recues')
          @case('ramassage_planifie')
            <p>{{ $d->statut === 'photos_recues' ? 'Photos reçues. Créez l\'envoi dans DHL, puis saisissez le numéro et la date : le client reçoit un courriel avec la date seulement.' : 'Ramassage prévu le '.$d->date_ramassage?->format('Y-m-d').'. Vous pouvez changer la date (le client est prévenu).' }}</p>
            <form method="post" action="{{ $url }}/planifier" class="en-ligne">
              @csrf
              <div><label for="plan_dhl">Numéro DHL (jamais montré au client)</label>
              <input id="plan_dhl" name="numero_dhl" maxlength="40" required value="{{ old('numero_dhl', $d->numero_dhl) }}"></div>
              <div><label for="plan_date">Date de ramassage</label>
              <input id="plan_date" name="date_ramassage" type="date" required min="{{ now()->toDateString() }}" value="{{ old('date_ramassage', $d->date_ramassage?->toDateString()) }}"></div>
              <button>{{ $d->statut === 'photos_recues' ? 'Planifier et prévenir le client' : 'Changer la date et prévenir' }}</button>
            </form>
            @break
          @case('annule')
            <p>Commande annulée. Un remboursement éventuel se fait dans Stripe.</p>
            @break
          @case('arrive')
            <p>Colis arrivé. Rien à faire.</p>
            @break
          @default
            <p>Suivez le colis et faites avancer l'état quand il change.</p>
        @endswitch
        @if ($suivant && $d->statut !== 'photos_recues')
          <form method="post" action="{{ $url }}">
            @csrf
            <input type="hidden" name="statut_id" value="{{ $suivant->id }}">
            <input type="hidden" name="numero_dhl" value="{{ $d->numero_dhl }}">
            <button class="secondaire">Marquer : {{ $suivant->nom }}</button>
          </form>
        @endif
      </section>

      @if (! $d->numero_dhl && $st && $d->statut !== 'photos_recues' && $d->statut !== 'ramassage_planifie')
        <section class="carte" aria-labelledby="t-dhl">
          <h2 id="t-dhl">Numéro DHL</h2>
          <p class="discret">Pas encore attribué. Jamais montré au client.</p>
          <form method="post" action="{{ $url }}" class="en-ligne">
            @csrf
            <input type="hidden" name="statut_id" value="{{ $d->statut_id }}">
            <div><label for="numero_dhl">Numéro</label>
            <input id="numero_dhl" name="numero_dhl" maxlength="40" required></div>
            <button>Attribuer</button>
          </form>
        </section>
      @endif

      <section class="carte" aria-labelledby="t-colis">
        <h2 id="t-colis">Détails du colis</h2>
        <div class="actions-carte">
          <a class="bouton secondaire" href="{{ $url }}/details">Modifier les détails</a>
          @if ($d->statut === 'en_attente_paiement')<form method="post" action="{{ $url }}/lien-paiement">@csrf<button class="secondaire">Renvoyer un lien de paiement</button></form>@endif
          @if ($d->paiement)<form method="post" action="{{ $url }}/bordereau">@csrf<button class="secondaire">Renvoyer le bordereau</button></form>@endif
        </div>
        <dl class="details">
          <div><dt>Client</dt><dd>{{ $d->client_nom }}<br><a href="tel:{{ $d->client_telephone }}">{{ $d->client_telephone }}</a><br>{{ $d->client_courriel }}</dd></div>
          <div><dt>Destinataire</dt><dd>{{ $d->destinataire->nom }} · {{ $d->destinataire->telephone }}<br>{{ $d->destinataire->rue }}, {{ $d->destinataire->ville }}, {{ $d->destinataire->code }}</dd></div>
          <div><dt>Ramassage</dt><dd>{{ $d->ramassage->rue }}, {{ $d->ramassage->ville }} ({{ $d->ramassage->province }}) {{ $d->ramassage->code_postal }}@if ($d->ramassage->appartement)<br>App. {{ $d->ramassage->appartement }}@endif @if ($d->ramassage->acces)<br>{{ $d->ramassage->acces }}@endif</dd></div>
          <div><dt>Colis déclaré</dt><dd>{{ $d->colis->poids }} kg · {{ $d->colis->longueur }} × {{ $d->colis->largeur }} × {{ $d->colis->hauteur }} cm</dd></div>
          <div><dt>Contenu</dt>@foreach ($d->articles as $a)<dd>{{ $a['quantite'] }} × {{ $a['description'] }}</dd>@endforeach</div>
          <div><dt>Valeur déclarée</dt><dd>{{ $d->valeur_declaree + 0 }} CAD</dd></div>
          <div><dt>Prix</dt><dd>{{ $d->colis->total }} {{ $d->colis->prix_kg ? 'CAD' : 'Ar' }}</dd></div>
          <div><dt>Paiement</dt><dd>{{ $d->paiement ? number_format($d->paiement->montant / 100, 2, ',', ' ').' CAD, '.$d->paiement->paye_le->format('Y-m-d H:i') : 'Non payé' }}@if ($d->paiement?->receipt_url)<br><a href="{{ $d->paiement->receipt_url }}" target="_blank" rel="noopener">Voir le reçu Stripe</a>@endif</dd></div>
          @if ($d->paiement)
            @php $ecart = (int) ceil(max(config('tarifs.minimum'), $d->colis->poids_facture * $d->colis->prix_kg)) - $d->paiement->montant / 100; @endphp
            @if ($d->colis->prix_kg && $ecart > 0)<div><dt>Écart à réclamer (hors du site)</dt><dd class="erreur">{{ number_format($ecart, 2, ',', ' ') }} CAD</dd></div>@endif
          @endif
          @if ($d->numero_dhl)<div><dt>Numéro DHL</dt><dd>{{ $d->numero_dhl }}</dd></div>@endif
          @if ($d->date_ramassage)<div><dt>Date de ramassage</dt><dd>{{ $d->date_ramassage->format('Y-m-d') }}</dd></div>@endif
          @if ($d->packing_slip)<div><dt>Packing slip</dt><dd><a href="{{ $url }}/packing-slip" target="_blank" rel="noopener">Ouvrir le fichier</a></dd></div>@endif
          @if ($d->remarque)<div><dt>Remarque</dt><dd>{{ $d->remarque }}</dd></div>@endif
        </dl>
      </section>
    </div>

    {{-- Colonne latérale : historique, état, preuves --}}
    <aside class="fiche-cote">
      <section class="carte" aria-labelledby="t-hist">
        <h2 id="t-hist">Historique du colis</h2>
        <ol class="historique">
          @foreach ($evenements as $e)
            <li><b>{{ $statuts->find($e->statut_id)?->nom }}</b><span class="discret">{{ $e->created_at->format('Y-m-d H:i') }} · {{ $e->auteur->name ?? 'automatique' }}</span></li>
          @endforeach
        </ol>
      </section>

      <section class="carte" aria-labelledby="t-etat">
        <h2 id="t-etat">Corriger l'état</h2>
        <form method="post" action="{{ $url }}">
          @csrf
          <input type="hidden" name="numero_dhl" value="{{ $d->numero_dhl }}">
          <label for="statut_id" class="sr-only">État du colis</label>
          <select id="statut_id" name="statut_id" required>
            @if ($d->statut === 'demande')<option value="">Ancienne demande</option>@endif
            @foreach ($statuts->where('ordre', '>', 0) as $s)
              <option value="{{ $s->id }}" @selected($d->statut_id === $s->id)>{{ $s->nom }}</option>
            @endforeach
          </select>
          <button class="secondaire">Enregistrer</button>
        </form>
      </section>

      <section class="carte" aria-labelledby="t-preuves">
        <h2 id="t-preuves">Preuves</h2>
        <div class="preuves">
          @forelse ($d->photos as $n => $photo)
            <a href="{{ $url }}/photos/{{ $n }}" target="_blank" rel="noopener"><img src="{{ $url }}/photos/{{ $n }}" alt="Preuve {{ $n + 1 }} du colis {{ $d->reference }}" loading="lazy"></a>
          @empty
            <p>{{ $d->statut === 'paye' ? 'En attente des photos du client.' : 'Aucune photo.' }}</p>
          @endforelse
        </div>
      </section>

      <details class="carte" @if (request()->has('historique')) open @endif>
        <summary>Modifications des détails ({{ $modifications->total() }})</summary>
        <dl>
          @forelse ($modifications as $m)
            <dt>{{ $m->created_at->format('Y-m-d H:i') }} · {{ $m->auteur->name ?? '?' }} · {{ $m->champ }}</dt>
            <dd>@if ($m->ancienne)<del class="discret">{{ $m->ancienne }}</del><br>@endif{{ $m->nouvelle ?: 'supprimé' }}</dd>
          @empty
            <p>Aucune modification.</p>
          @endforelse
        </dl>
        @if ($modifications->previousPageUrl())<a class="bouton secondaire" href="{{ $modifications->previousPageUrl() }}">Plus récentes</a>@endif
        @if ($modifications->nextPageUrl())<a class="bouton secondaire" href="{{ $modifications->nextPageUrl() }}">Plus anciennes</a>@endif
      </details>
    </aside>
  </div>
@endsection
