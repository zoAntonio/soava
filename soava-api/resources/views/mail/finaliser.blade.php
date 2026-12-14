@php $fr = $devis->langue !== 'en'; $prix = number_format($devis->colis->total, 2, ',', ' ').' CAD'; @endphp
@extends('mail.cadre')
@section('corps')
  <p style="margin:0 0 16px">{{ $fr ? 'Bonjour' : 'Hello' }} {{ $devis->client_nom }},</p>
  <p style="margin:0 0 16px">{{ $fr ? 'Votre commande est enregistrée. Il reste à la payer pour que nous puissions préparer le ramassage.' : 'Your order is registered. It just needs to be paid so we can prepare the pickup.' }}</p>
  @include('mail.lignes', ['lignes' => [($fr ? 'Numéro de colis' : 'Parcel number') => $devis->reference, ($fr ? 'Montant à payer' : 'Amount to pay') => $prix]])
  <p style="margin:0 0 20px"><a class="bouton" href="{{ $lien }}" style="display:inline-block;background:#0c7b5a;color:#ffffff;padding:14px 28px;border-radius:999px;text-decoration:none;font-weight:700">{{ $fr ? 'Payer ma commande' : 'Pay my order' }}</a></p>
  <p style="margin:0;color:#475569;font-size:14px">{{ $fr ? 'Ce lien reste valable 3 jours. Si vous avez déjà payé, ignorez ce courriel.' : 'This link stays valid for 3 days. If you have already paid, ignore this email.' }}</p>
@endsection
