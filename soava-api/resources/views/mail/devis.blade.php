@php
  $d = $devis;
  $kg = fn ($n) => number_format($n, 2, ',', ' ').' kg';
  $cad = fn ($n) => number_format($n, 2, ',', ' ').' CAD';
  $motifs = ['cadeau' => 'Cadeau', 'personnel' => 'Effets personnels', 'vente' => 'Marchandise vendue'];
@endphp
Commande payée {{ $d->reference }} : ramassage à organiser

CLIENT
Nom : {{ $d->client_nom }}
Courriel : {{ $d->client_courriel }}
Téléphone : {{ $d->client_telephone }}
Adresse de ramassage : {{ $d->ramassage->rue }}, {{ $d->ramassage->ville }} ({{ $d->ramassage->province }}) {{ $d->ramassage->code_postal }}

DESTINATAIRE
Nom : {{ $d->destinataire->nom }}
Téléphone : {{ $d->destinataire->telephone }}
Adresse : {{ $d->destinataire->rue }}
Ville : {{ $d->destinataire->ville }}
Quartier / code postal : {{ $d->destinataire->code }}
Pays : Madagascar

CONTENU
@foreach ($d->articles as $i => $a)
{{ $i + 1 }}. {{ $a['description'] }} : {{ $a['quantite'] }} × {{ $cad($a['valeur']) }}
@endforeach
Valeur totale déclarée : {{ $cad($d->valeur_declaree) }}
Motif de l'envoi : {{ $motifs[$d->motif] }}
@if ($d->remarque)
Remarque du client : {{ $d->remarque }}
@endif

COLIS
Poids réel : {{ $kg($d->colis->poids) }}
Dimensions : {{ $d->colis->longueur }} × {{ $d->colis->largeur }} × {{ $d->colis->hauteur }} cm
Poids volumétrique : {{ $kg($d->colis->poids_volumetrique) }}
Poids facturé : {{ $kg($d->colis->poids_facture) }}

Montant payé : {{ $cad($d->colis->total) }}
Photos et état : {{ url('/admin/commandes/'.$d->reference) }}
