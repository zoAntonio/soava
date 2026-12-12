@php
  $d = $devis; $fr = $d->langue !== 'en';
  $nombre = fn ($n) => number_format($n, 2, ',', ' ');
  $lignes = [
    ($fr ? 'Numéro de colis' : 'Parcel number') => $d->reference,
    ($fr ? 'Date du paiement' : 'Payment date') => $d->paiement?->paye_le->format('Y-m-d H:i'),
    ($fr ? 'Expéditeur' : 'Sender') => "{$d->client_nom}, {$d->client_telephone}, {$d->ramassage->rue}".($d->ramassage->appartement ? ", app. {$d->ramassage->appartement}" : "").", {$d->ramassage->ville} ({$d->ramassage->province}) {$d->ramassage->code_postal}",
    ($fr ? "Code, sonnette ou notes" : "Door code, buzzer or notes") => $d->ramassage->acces,
    ($fr ? 'Destinataire' : 'Recipient') => "{$d->destinataire->nom}, {$d->destinataire->telephone}, {$d->destinataire->rue}, {$d->destinataire->ville}, {$d->destinataire->code}, Madagascar",
    ($fr ? 'Contenu' : 'Contents') => collect($d->articles)->map(fn ($a) => "{$a['quantite']} × {$a['description']}")->join(', '),
    ($fr ? "Valeur déclarée" : "Declared value") => $nombre($d->valeur_declaree).' CAD',
    ($fr ? 'Poids déclaré' : 'Declared weight') => $nombre($d->colis->poids).' kg',
    ($fr ? 'Dimensions déclarées' : 'Declared size') => "{$d->colis->longueur} × {$d->colis->largeur} × {$d->colis->hauteur} cm",
    ($fr ? "Montant payé" : "Amount paid") => $nombre($d->colis->total).' CAD',
  ];
@endphp
<div style="font:15px/1.5 Arial,Helvetica,sans-serif;color:#0a192f;max-width:560px">
  <h1 style="font-size:20px">{{ $fr ? 'Paiement reçu' : 'Payment received' }}</h1>
  <p>{{ $fr ? "Merci, votre paiement est reçu. Dernière étape avant le ramassage : prenez les photos de votre colis (3 avec le mètre, 1 sur la balance) avec ce bordereau, puis déposez-les sur la page de suivi avec votre numéro {$d->reference} et ce courriel." : "Thank you, your payment is received. Last step before pickup: take the photos of your parcel (3 with a tape measure, 1 on the scale) with this receipt, then upload them on the tracking page with your number {$d->reference} and this email." }}</p>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    @foreach ($lignes as $titre => $valeur)
      @continue(blank($valeur))
      <tr>
        <td style="padding:8px 12px 8px 0;border-bottom:1px solid #e2e8f0;color:#475569;vertical-align:top">{{ $titre }}</td>
        <td style="padding:8px 0;border-bottom:1px solid #e2e8f0;font-weight:700">{{ $valeur }}</td>
      </tr>
    @endforeach
  </table>
  <p>{{ $fr ? 'Si le poids ou les dimensions dépassent ce que vous avez déclaré, la différence est à votre charge.' : 'If the weight or size exceeds what you declared, you pay the difference.' }}</p>
  <p><a href="{{ config('app.site_url').($fr ? '' : '/en') }}/colis?numero={{ $d->reference }}" style="display:inline-block;background:#0c7b5a;color:#ffffff;padding:14px 28px;border-radius:999px;text-decoration:none;font-weight:700">{{ $fr ? 'Envoyer les 4 photos de mon colis' : 'Send the 4 photos of my parcel' }}</a></p>
</div>
