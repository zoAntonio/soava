@php $fr = $devis->langue !== 'en'; $prix = number_format($devis->colis->total, 2, ',', ' ').' CAD'; @endphp
<div style="font:16px/1.5 Arial,Helvetica,sans-serif;color:#0a192f;max-width:560px">
  <p>{{ $fr ? 'Bonjour' : 'Hello' }} {{ $devis->client->nom }},</p>
  <p>{{ $fr ? 'Votre commande est enregistrée sous le numéro' : 'Your order is registered under number' }} <strong>{{ $devis->reference }}</strong>. {{ $fr ? 'Montant à payer' : 'Amount to pay' }} : <strong>{{ $prix }}</strong>.</p>
  <p>{{ $fr ? "Si vous n'avez pas terminé le paiement, ce lien reste valable 14 jours :" : 'If you have not completed the payment, this link stays valid for 14 days:' }}</p>
  <p><a href="{{ $lien }}" style="display:inline-block;background:#0c7b5a;color:#ffffff;padding:14px 28px;border-radius:999px;text-decoration:none;font-weight:700">{{ $fr ? 'Payer ma commande' : 'Pay my order' }}</a></p>
  <p style="color:#475569;font-size:14px">{{ $fr ? 'Si vous avez déjà payé, ignorez ce courriel.' : 'If you have already paid, ignore this email.' }}</p>
</div>
