@php
  $fr = $devis->langue !== 'en';
  $date = $devis->date_ramassage->locale($fr ? 'fr_CA' : 'en_CA')->isoFormat('dddd D MMMM YYYY');
@endphp
@extends('mail.cadre')
@section('corps')
  <p>{{ $fr ? 'Bonjour' : 'Hello' }} {{ $devis->client_nom }},</p>
  {{-- Seule la date est donnée : le transporteur n'est jamais nommé au client. --}}
  <p>{{ $fr ? 'Nous avons bien reçu vos photos. Le ramassage de votre colis' : 'We received your photos. Your parcel' }} <strong>{{ $devis->reference }}</strong> {{ $fr ? 'est prévu le' : 'will be picked up on' }} <strong>{{ $date }}</strong>.</p>
  <p>{{ $fr ? 'Soyez à l’adresse indiquée avec le colis fermé et prêt à partir.' : 'Please be at the pickup address with the parcel sealed and ready.' }}</p>
  <p><a class="bouton" href="{{ config('app.site_url').($fr ? '' : '/en') }}/colis" style="display:inline-block;background:#0c7b5a;color:#ffffff;padding:14px 28px;border-radius:999px;text-decoration:none;font-weight:700">{{ $fr ? 'Suivre mon colis' : 'Track my parcel' }}</a></p>
@endsection
