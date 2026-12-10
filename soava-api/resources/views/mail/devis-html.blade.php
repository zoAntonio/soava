@php
  // Même présentation simple que le courriel du client (bordereau) : un titre et un tableau.
  $d = $devis;
  $nombre = fn ($n) => number_format($n, 2, ',', ' ');
  $motifs = ['cadeau' => 'Cadeau', 'personnel' => 'Effets personnels', 'vente' => 'Marchandise vendue'];
  $lignes = array_filter([
    'Client' => $d->client_nom,
    'Courriel' => $d->client_courriel,
    'Téléphone' => $d->client_telephone,
    'Adresse de ramassage' => "{$d->ramassage->rue}, {$d->ramassage->ville} ({$d->ramassage->province}) {$d->ramassage->code_postal}",
    'Destinataire' => "{$d->destinataire->nom}, {$d->destinataire->telephone}",
    'Adresse à Madagascar' => "{$d->destinataire->rue}, {$d->destinataire->ville}, {$d->destinataire->code}",
    'Contenu' => collect($d->articles)->map(fn ($a) => "{$a['quantite']} × {$a['description']} ({$nombre($a['valeur'])} CAD)")->join(', '),
    'Valeur déclarée' => $nombre($d->valeur_declaree).' CAD',
    'Motif de l\'envoi' => $motifs[$d->motif],
    'Remarque du client' => $d->remarque,
    'Poids réel' => $nombre($d->colis->poids).' kg',
    'Dimensions' => "{$d->colis->longueur} × {$d->colis->largeur} × {$d->colis->hauteur} cm",
    'Poids volumétrique' => $nombre($d->colis->poids_volumetrique).' kg',
    'Poids facturé' => $nombre($d->colis->poids_facture).' kg',
    'Montant payé' => $nombre($d->colis->total).' CAD',
  ]);
@endphp
<div style="font:15px/1.5 Arial,Helvetica,sans-serif;color:#0a192f;max-width:560px">
  <h1 style="font-size:20px">Commande payée {{ $d->reference }}</h1>
  <p>Le ramassage est à organiser.</p>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    @foreach ($lignes as $titre => $valeur)
      <tr>
        <td style="padding:8px 12px 8px 0;border-bottom:1px solid #e2e8f0;color:#475569;vertical-align:top">{{ $titre }}</td>
        <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;font-weight:700;word-break:break-word">{{ $valeur }}</td>
      </tr>
    @endforeach
  </table>
  <p><a href="{{ url('/admin/commandes/'.$d->reference) }}">Voir la commande et les photos</a></p>
</div>
