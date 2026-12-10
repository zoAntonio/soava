@php
  $d = $devis; $c = $d->client;
  $kg = fn ($n) => number_format($n, 2, ',', ' ').' kg';
  $cad = fn ($n) => number_format($n, 2, ',', ' ').' CAD';
  $motifs = ['cadeau' => 'Cadeau', 'personnel' => 'Effets personnels', 'vente' => 'Marchandise vendue'];
@endphp
Commande payée {{ $d->reference }} : ramassage à organiser

CLIENT
Nom : {{ $c->nom }}
Courriel : {{ $c->courriel }}
Téléphone : {{ $c->telephone }}
Adresse de ramassage : {{ $d->exp_rue }}, {{ $d->exp_ville }} ({{ $d->exp_province }}) {{ $d->exp_code_postal }}

DESTINATAIRE
Nom : {{ $d->dest_nom }}
Téléphone : {{ $d->dest_telephone }}
Adresse : {{ $d->dest_rue }}
Ville : {{ $d->dest_ville }}
Quartier / code postal : {{ $d->dest_code }}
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
Poids réel : {{ $kg($d->poids) }}
Dimensions : {{ $d->longueur }} × {{ $d->largeur }} × {{ $d->hauteur }} cm
Poids volumétrique : {{ $kg($d->poids_volumetrique) }}
Poids facturé : {{ $kg($d->poids_facture) }}

Montant payé : {{ $cad($d->total) }}
Photos et état : {{ url('/admin/commandes/'.$d->reference) }}
