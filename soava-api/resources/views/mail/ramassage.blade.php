@php
  $fr = $devis->langue !== 'en';
  $date = $devis->date_ramassage->locale($fr ? 'fr_CA' : 'en_CA')->isoFormat('dddd D MMMM YYYY');
@endphp
<div style="font:16px/1.5 Arial,Helvetica,sans-serif;color:#0a192f;max-width:560px">
  <p>{{ $fr ? 'Bonjour' : 'Hello' }} {{ $devis->client_nom }},</p>
  {{-- Seule la date est donnée : le transporteur n'est jamais nommé au client. --}}
  <p>{{ $fr ? 'Nous avons bien reçu vos photos. Le ramassage de votre colis' : 'We received your photos. Your parcel' }} <strong>{{ $devis->reference }}</strong> {{ $fr ? 'est prévu le' : 'will be picked up on' }} <strong>{{ $date }}</strong>.</p>
  <p>{{ $fr ? 'Soyez à l’adresse indiquée avec le colis fermé et prêt à partir.' : 'Please be at the pickup address with the parcel sealed and ready.' }}</p>
  <p><a href="{{ config('app.site_url').($fr ? '' : '/en') }}/colis">{{ $fr ? 'Suivre mon colis' : 'Track my parcel' }}</a></p>
</div>
