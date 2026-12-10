@php
  $d = $devis; $fr = $d->langue !== 'en';
  $nombre = fn ($n) => number_format($n, 2, ',', ' ');
  $lignes = [
    ($fr ? 'Numéro de colis' : 'Parcel number') => $d->reference,
    ($fr ? 'Date du paiement' : 'Payment date') => $d->paiement?->paye_le->format('Y-m-d'),
    ($fr ? 'Expéditeur' : 'Sender') => "{$d->client->nom}, {$d->ramassage->rue}, {$d->ramassage->ville} ({$d->ramassage->province}) {$d->ramassage->code_postal}",
    ($fr ? 'Destinataire' : 'Recipient') => "{$d->destinataire->nom}, {$d->destinataire->rue}, {$d->destinataire->ville}, {$d->destinataire->code}, Madagascar",
    ($fr ? 'Contenu' : 'Contents') => collect($d->articles)->map(fn ($a) => "{$a['quantite']} × {$a['description']}")->join(', '),
    ($fr ? 'Poids déclaré' : 'Declared weight') => $nombre($d->colis->poids).' kg',
    ($fr ? 'Dimensions déclarées' : 'Declared size') => "{$d->colis->longueur} × {$d->colis->largeur} × {$d->colis->hauteur} cm",
    ($fr ? 'Montant payé' : 'Amount paid') => $nombre($d->colis->total).' CAD',
  ];
@endphp
<div style="font:15px/1.5 Arial,Helvetica,sans-serif;color:#0a192f;max-width:560px">
  <h1 style="font-size:20px">{{ $fr ? 'Paiement reçu' : 'Payment received' }}</h1>
  <p>{{ $fr ? "Votre colis {$d->reference} sera ramassé dans les prochains jours." : "Your parcel {$d->reference} will be picked up in the next few days." }}</p>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    @foreach ($lignes as $titre => $valeur)
      <tr>
        <td style="padding:8px 12px 8px 0;border-bottom:1px solid #e2e8f0;color:#475569;vertical-align:top">{{ $titre }}</td>
        <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;font-weight:700">{{ $valeur }}</td>
      </tr>
    @endforeach
  </table>
  <p>{{ $fr ? 'Si le poids ou les dimensions dépassent ce que vous avez déclaré, la différence est à votre charge.' : 'If the weight or size exceeds what you declared, you pay the difference.' }}</p>
  <p><a href="{{ config('app.site_url').($fr ? '' : '/en') }}/mon-colis">{{ $fr ? 'Suivre mon colis' : 'Track my parcel' }}</a></p>
</div>
