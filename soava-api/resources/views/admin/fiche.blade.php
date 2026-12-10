@extends('admin.gabarit')
@section('titre', $d->reference)
@section('contenu')
  <p><a class="bouton" href="/admin">Toutes les commandes</a></p>
  <h1>{{ $d->reference }}</h1>

  <form method="post" action="/admin/commandes/{{ $d->reference }}" class="carte">
    @csrf
    <label for="statut">État du colis</label>
    <select id="statut" name="statut" required>
      @unless (isset(App\Models\Devis::STATUTS[$d->statut]))<option value="">Ancienne demande</option>@endunless
      @foreach (App\Models\Devis::STATUTS as $code => $nom)
        <option value="{{ $code }}" @selected($d->statut === $code)>{{ $nom }}</option>
      @endforeach
    </select>
    <label for="numero_dhl">Numéro DHL (jamais montré au client)</label>
    <input id="numero_dhl" name="numero_dhl" maxlength="40" value="{{ $d->numero_dhl }}">
    <button>Enregistrer</button>
  </form>

  <div class="carte">
    <dl>
      <dt>Paiement</dt><dd>{{ $d->paiement ? number_format($d->paiement->montant / 100, 2, ',', ' ').' CAD, '.$d->paiement->paye_le->format('Y-m-d H:i') : 'Non payé' }}</dd>
      <dt>Client</dt><dd>{{ $d->client->nom }} · <a href="tel:{{ $d->client->telephone }}">{{ $d->client->telephone }}</a> · {{ $d->client->courriel }}</dd>
      <dt>Ramassage</dt><dd>{{ $d->exp_rue }}, {{ $d->exp_ville }} ({{ $d->exp_province }}) {{ $d->exp_code_postal }}</dd>
      <dt>Destinataire</dt><dd>{{ $d->dest_nom }} · {{ $d->dest_telephone }}<br>{{ $d->dest_rue }}, {{ $d->dest_ville }}, {{ $d->dest_code }}</dd>
      <dt>Colis déclaré</dt><dd>{{ $d->poids }} kg · {{ $d->longueur }} × {{ $d->largeur }} × {{ $d->hauteur }} cm</dd>
      <dt>Contenu</dt>
      @foreach ($d->articles as $a)<dd>{{ $a['quantite'] }} × {{ $a['description'] }} ({{ $a['valeur'] }} CAD)</dd>@endforeach
      @if ($d->remarque)<dt>Remarque</dt><dd>{{ $d->remarque }}</dd>@endif
    </dl>
  </div>

  <div class="carte">
    <h2>Preuves</h2>
    @forelse ($d->photos ?? [] as $n => $chemin)
      <img src="/admin/commandes/{{ $d->reference }}/photos/{{ $n }}" alt="Preuve {{ $n + 1 }} du colis {{ $d->reference }}" loading="lazy">
    @empty
      <p>Aucune photo.</p>
    @endforelse
  </div>
@endsection
