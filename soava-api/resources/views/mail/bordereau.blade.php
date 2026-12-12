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
@extends('mail.cadre')
@section('corps')
  <h1 style="font-size:20px;margin:0 0 12px">{{ $fr ? 'Paiement reçu' : 'Payment received' }}</h1>
  <p style="margin:0 0 8px">{{ $fr ? 'Merci, votre paiement est reçu. Dernière étape avant le ramassage :' : 'Thank you, your payment is received. Last step before pickup:' }}</p>
  <ol style="margin:0 0 20px;padding-left:20px">
    <li>{{ $fr ? 'Prenez 3 photos de votre colis avec ce bordereau, chacune avec le mètre : longueur, largeur et hauteur.' : 'Take 3 photos of your parcel with this receipt, each with a tape measure: length, width and height.' }}</li>
    <li>{{ $fr ? 'Déposez-les sur la page de suivi avec votre numéro et ce courriel.' : 'Upload them on the tracking page with your number and this email.' }}</li>
  </ol>
  @include('mail.lignes', ['lignes' => $lignes])
  <p>{{ $fr ? 'Si le poids ou les dimensions dépassent ce que vous avez déclaré, la différence est à votre charge.' : 'If the weight or size exceeds what you declared, you pay the difference.' }}</p>
  <p><a class="bouton" href="{{ config('app.site_url').($fr ? '' : '/en') }}/colis?numero={{ $d->reference }}" style="display:inline-block;background:#0c7b5a;color:#ffffff;padding:14px 28px;border-radius:999px;text-decoration:none;font-weight:700">{{ $fr ? 'Envoyer les 3 photos de mon colis' : 'Send the 3 photos of my parcel' }}</a></p>
@endsection
