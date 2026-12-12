@php $fr = $devis->langue !== 'en'; $prix = number_format($devis->colis->total, 2, ',', ' ').' CAD'; @endphp
@extends('mail.cadre')
@section('corps')
  <p style="margin:0 0 16px">{{ $fr ? 'Bonjour' : 'Hello' }} {{ $devis->client_nom }},</p>
  <p style="margin:0 0 16px">{{ $fr ? 'Votre commande est enregistrée. Il reste à la payer pour que nous puissions préparer le ramassage.' : 'Your order is registered. It just needs to be paid so we can prepare the pickup.' }}</p>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;border:1px solid #e2e8f0;border-radius:8px">
    <tr><td style="padding:14px 16px;border-bottom:1px solid #e2e8f0;color:#475569">{{ $fr ? 'Numéro de colis' : 'Parcel number' }}</td>
        <td align="right" style="padding:14px 16px;border-bottom:1px solid #e2e8f0;font-size:18px;font-weight:700">{{ $devis->reference }}</td></tr>
    <tr><td style="padding:14px 16px;color:#475569">{{ $fr ? 'Montant à payer' : 'Amount to pay' }}</td>
        <td align="right" style="padding:14px 16px;font-size:18px;font-weight:700;color:#0c7b5a">{{ $prix }}</td></tr>
  </table>
  <p style="margin:0 0 20px"><a class="bouton" href="{{ $lien }}" style="display:inline-block;background:#0c7b5a;color:#ffffff;padding:14px 28px;border-radius:999px;text-decoration:none;font-weight:700">{{ $fr ? 'Payer ma commande' : 'Pay my order' }}</a></p>
  <p style="margin:0;color:#475569;font-size:14px">{{ $fr ? 'Ce lien reste valable 3 jours. Si vous avez déjà payé, ignorez ce courriel.' : 'This link stays valid for 3 days. If you have already paid, ignore this email.' }}</p>
@endsection
