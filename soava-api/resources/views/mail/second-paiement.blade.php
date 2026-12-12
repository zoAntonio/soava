<p style="font:15px/1.5 Arial,Helvetica,sans-serif;color:#0a192f">Un paiement à rembourser a été reçu.</p>
@include('mail.lignes', ['lignes' => [
  'Commande' => $devis->reference,
  'Motif' => 'Déjà payée, annulée ou montant différent du prix actuel',
  'Paiement Stripe' => $paiementStripe,
  'À faire' => 'Rembourser dans le tableau de bord Stripe',
]])
