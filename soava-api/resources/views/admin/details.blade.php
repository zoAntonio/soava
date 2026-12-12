@extends('admin.gabarit')
@section('titre', 'Modifier '.$d->reference)
@section('contenu')
  @php
    $r = $d->ramassage; $de = $d->destinataire; $co = $d->colis;
    $articles = old('articles', $d->articles->toArray());
    $lignes = min(10, count($articles) + 2);
    $champs = [
      'Client' => [['nom', 'Nom', $d->client_nom, 'text'], ['courriel', 'Courriel', $d->client_courriel, 'email'], ['telephone', 'Téléphone', $d->client_telephone, 'tel']],
      'Adresse de ramassage au Canada' => [
        ['expRue', 'Rue', $r->rue, 'text'], ['expVille', 'Ville', $r->ville, 'text'],
        ['expProvince', 'Province (ex. QC)', $r->province, 'text'], ['expCodePostal', 'Code postal', $r->code_postal, 'text'],
        ['expAppartement', 'Appartement', $r->appartement, 'text'], ['expAcces', 'Code, sonnette ou notes', $r->acces, 'text'],
      ],
      'Destinataire à Madagascar' => [
        ['destNom', 'Nom', $de->nom, 'text'], ['destTelephone', 'Téléphone', $de->telephone, 'tel'],
        ['destRue', 'Adresse', $de->rue, 'text'], ['destVille', 'Ville', $de->ville, 'text'], ['destCode', 'Quartier / code postal', $de->code, 'text'],
      ],
      'Colis' => [
        ['poids', 'Poids (kg)', $co->poids, 'number'], ['longueur', 'Longueur (cm)', $co->longueur, 'number'],
        ['largeur', 'Largeur (cm)', $co->largeur, 'number'], ['hauteur', 'Hauteur (cm)', $co->hauteur, 'number'],
      ],
    ];
  @endphp
  <p><a class="bouton secondaire" href="/admin/commandes/{{ $d->reference }}">Annuler</a></p>
  <h1>Modifier {{ $d->reference }}</h1>
  <p class="discret">{{ $d->paiement ? 'Commande payée : le montant ne change pas. Un écart éventuel sera affiché.' : 'Commande non payée : le prix est recalculé si le poids ou les dimensions changent.' }}</p>

  <form method="post" action="/admin/commandes/{{ $d->reference }}/details">
    @csrf
    @foreach ($champs as $titre => $groupe)
      <div class="carte">
        <h2>{{ $titre }}</h2>
        @foreach ($groupe as [$nom, $etiquette, $valeur, $type])
          <label for="{{ $nom }}">{{ $etiquette }}</label>
          <input id="{{ $nom }}" name="{{ $nom }}" type="{{ $type }}" @if ($type === 'number') step="{{ $nom === 'poids' ? '0.01' : '1' }}" @endif value="{{ old($nom, $valeur) }}" @required(! in_array($nom, ['expAppartement', 'expAcces']))>
        @endforeach
      </div>
    @endforeach

    <div class="carte">
      <h2>Contenu</h2>
      <p class="discret">Videz les deux cases d'une ligne pour retirer l'article.</p>
      @for ($i = 0; $i < $lignes; $i++)
        <label for="a{{ $i }}">Article {{ $i + 1 }}</label>
        <input id="a{{ $i }}" name="articles[{{ $i }}][description]" maxlength="200" placeholder="Description" value="{{ $articles[$i]['description'] ?? '' }}">
        <input name="articles[{{ $i }}][quantite]" type="number" min="1" placeholder="Quantité" aria-label="Quantité de l'article {{ $i + 1 }}" value="{{ $articles[$i]['quantite'] ?? '' }}">
      @endfor
      <label for="valeurTotale">Valeur totale du colis (CAD)</label>
      <input id="valeurTotale" name="valeurTotale" type="number" step="0.01" min="0.01" required value="{{ old('valeurTotale', $d->valeur_declaree + 0) }}">
      <label for="motif">Motif de l'envoi</label>
      <select id="motif" name="motif" required>
        @foreach (['cadeau' => 'Cadeau', 'personnel' => 'Effets personnels', 'vente' => 'Marchandise vendue'] as $code => $nom)
          <option value="{{ $code }}" @selected(old('motif', $d->motif) === $code)>{{ $nom }}</option>
        @endforeach
      </select>
      <label for="remarque">Remarque</label>
      <textarea id="remarque" name="remarque" maxlength="500" rows="3">{{ old('remarque', $d->remarque) }}</textarea>
    </div>
    <button>Enregistrer les modifications</button>
  </form>
@endsection
