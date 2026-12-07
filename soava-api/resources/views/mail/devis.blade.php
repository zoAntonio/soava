@php
  $d = $devis; $c = $d->client;
  $ar = fn ($n) => number_format($n, 0, ',', ' ').' Ar';
  $kg = fn ($n) => number_format($n, 2, ',', ' ').' kg';
  $cad = fn ($n) => number_format($n, 2, ',', ' ').' CAD';
  $motifs = ['cadeau' => 'Cadeau', 'personnel' => 'Effets personnels', 'vente' => 'Marchandise vendue'];
@endphp
Nouvelle demande de devis {{ $d->reference }}

CLIENT (le client apporte le colis à l'un de nos bureaux)
Nom : {{ $c->nom }}
Courriel : {{ $c->courriel }}
Téléphone : {{ $c->telephone }}

DESTINATAIRE
Nom : {{ $d->dest_nom }}
Téléphone : {{ $d->dest_telephone }}
Adresse : {{ $d->dest_rue }}
Ville : {{ $d->dest_ville }}
Quartier / code postal : {{ $d->dest_code }}
Pays : {{ $d->pays }}, zone {{ $d->zone }}

CONTENU (facture douanière, origine : Canada)
@foreach ($d->articles as $i => $a)
{{ $i + 1 }}. {{ $a['description'] }} : {{ $a['quantite'] }} × {{ $cad($a['valeur']) }}
@endforeach
Valeur totale déclarée : {{ $cad($d->valeur_declaree) }}
Motif de l'envoi : {{ $motifs[$d->motif] }}
Le client confirme l'absence d'articles interdits.
@if ($d->remarque)
Remarque du client : {{ $d->remarque }}
@endif

COLIS
Poids réel : {{ $kg($d->poids) }}
Dimensions : {{ $d->longueur }} × {{ $d->largeur }} × {{ $d->hauteur }} cm
Poids volumétrique : {{ $kg($d->poids_volumetrique) }}
Poids facturé : {{ $kg($d->poids_facture) }}

ESTIMATION (interne, ne pas transférer telle quelle)
Transport : {{ $ar($d->transport) }}
Surcharge carburant : {{ $ar($d->carburant) }}
Marge : {{ $ar($d->marge) }}
Total affiché au client : {{ $ar($d->total) }}

Répondre à ce courriel écrit directement au client.
