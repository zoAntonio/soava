@php
  $fr = $devis->langue !== 'en';
  $date = $devis->date_ramassage->locale($fr ? 'fr_CA' : 'en_CA')->isoFormat('dddd D MMMM YYYY');
  $r = $devis->ramassage;
@endphp
@extends('mail.cadre')
@section('corps')
  <p style="margin:0 0 16px">{{ $fr ? 'Bonjour' : 'Hello' }} {{ $devis->client_nom }},</p>
  <p style="margin:0 0 16px">{{ $fr ? 'Nous avons bien reçu vos photos. Voici votre ramassage :' : 'We received your photos. Here is your pickup:' }}</p>
  {{-- Seule la date est donnée : le transporteur n'est jamais nommé au client. --}}
  @include('mail.lignes', ['lignes' => [
    ($fr ? 'Numéro de colis' : 'Parcel number') => $devis->reference,
    ($fr ? 'Date de ramassage' : 'Pickup date') => ucfirst($date),
    ($fr ? 'Adresse' : 'Address') => $r ? "{$r->rue}".($r->appartement ? ", app. {$r->appartement}" : '').", {$r->ville}" : null,
    ($fr ? 'À prévoir' : 'To prepare') => $fr ? 'Colis fermé et prêt à partir' : 'Parcel sealed and ready',
  ]])
  <p style="margin:0 0 20px"><a class="bouton" href="{{ config('app.site_url').($fr ? '' : '/en') }}/colis" style="display:inline-block;background:#0c7b5a;color:#ffffff;padding:14px 28px;border-radius:999px;text-decoration:none;font-weight:700">{{ $fr ? 'Suivre mon colis' : 'Track my parcel' }}</a></p>
@endsection
