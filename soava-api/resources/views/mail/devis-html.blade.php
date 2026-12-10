@php
  // Couleurs du site (globals.css) : bleu nuit, gris ardoise, gris perle, vert du logo.
  $d = $devis;
  $kg = fn ($n) => number_format($n, 2, ',', ' ').' kg';
  $cad = fn ($n) => number_format($n, 2, ',', ' ').' CAD';
  $tel = fn ($n) => 'tel:'.preg_replace('/[^\d+]/', '', $n);
  $motifs = ['cadeau' => 'Cadeau', 'personnel' => 'Effets personnels', 'vente' => 'Marchandise vendue'];
  $police = "'Public Sans',Arial,Helvetica,sans-serif";
  $titre = "font:700 13px $police;letter-spacing:.1em;text-transform:uppercase;color:#0c7b5a;padding:26px 0 8px;border-bottom:2px solid #e2e8f0";
  $etiquette = "font:13px $police;color:#475569;padding:12px 0 2px";
  $valeur = "font:600 16px/1.4 $police;color:#0a192f;padding:0 0 4px;word-break:break-word";
  $lien = 'color:#0a192f;text-decoration:underline';
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Commande payée {{ $d->reference }}</title>
</head>
<body style="margin:0;padding:0;background:#f6f8fa">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f8fa"><tr><td align="center" style="padding:12px 8px">
<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden">

  {{-- L'essentiel, d'un coup d'œil --}}
  <tr><td style="background:#0a192f;padding:22px 20px;border-bottom:4px solid #1eb88a">
    <div style="font:13px {{ $police }};color:#cbd5e1">Commande payée : ramassage à organiser</div>
    <div style="font:700 24px {{ $police }};color:#ffffff;margin:4px 0 12px;word-break:break-all">{{ $d->reference }}</div>
    <div style="font:16px/1.4 {{ $police }};color:#ffffff">{{ $d->client_nom }} &rarr; Madagascar</div>
    <div style="font:700 28px {{ $police }};color:#1eb88a;margin-top:10px">{{ $cad($d->colis->total) }}</div>
  </td></tr>

  <tr><td style="padding:0 20px 24px">

    @if ($d->remarque)
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px"><tr>
        <td style="background:#f6f8fa;border-left:4px solid #0c7b5a;padding:12px 14px;font:15px/1.5 {{ $police }};color:#0a192f">
          <strong>Remarque du client</strong><br>{{ $d->remarque }}
        </td>
      </tr></table>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
      <tr><td style="{{ $titre }}">Client</td></tr>
      <tr><td style="{{ $etiquette }}">Nom</td></tr>
      <tr><td style="{{ $valeur }}">{{ $d->client_nom }}</td></tr>
      <tr><td style="{{ $etiquette }}">Courriel</td></tr>
      <tr><td style="{{ $valeur }}"><a href="mailto:{{ $d->client_courriel }}" style="{{ $lien }}">{{ $d->client_courriel }}</a></td></tr>
      <tr><td style="{{ $etiquette }}">Téléphone</td></tr>
      <tr><td style="{{ $valeur }}"><a href="{{ $tel($d->client_telephone) }}" style="{{ $lien }}">{{ $d->client_telephone }}</a></td></tr>

      <tr><td style="{{ $etiquette }}">Adresse de ramassage</td></tr>
      <tr><td style="{{ $valeur }}">{{ $d->ramassage->rue }}<br>{{ $d->ramassage->ville }} ({{ $d->ramassage->province }}) {{ $d->ramassage->code_postal }}</td></tr>

      <tr><td style="{{ $titre }}">Destinataire</td></tr>
      <tr><td style="{{ $etiquette }}">Nom</td></tr>
      <tr><td style="{{ $valeur }}">{{ $d->destinataire->nom }}</td></tr>
      <tr><td style="{{ $etiquette }}">Téléphone</td></tr>
      <tr><td style="{{ $valeur }}"><a href="{{ $tel($d->destinataire->telephone) }}" style="{{ $lien }}">{{ $d->destinataire->telephone }}</a></td></tr>
      <tr><td style="{{ $etiquette }}">Adresse</td></tr>
      <tr><td style="{{ $valeur }}">{{ $d->destinataire->rue }}<br>{{ $d->destinataire->ville }}, {{ $d->destinataire->code }}<br>Madagascar</td></tr>

      <tr><td style="{{ $titre }}">Contenu</td></tr>
      @foreach ($d->articles as $a)
        <tr><td style="padding:12px 0 0;border-bottom:1px solid #e2e8f0">
          <div style="{{ $valeur }}">{{ $a['description'] }}</div>
          <div style="font:14px {{ $police }};color:#475569;padding:0 0 12px">{{ $a['quantite'] }} × {{ $cad($a['valeur']) }}</div>
        </td></tr>
      @endforeach
      <tr><td style="{{ $etiquette }}">Valeur totale déclarée</td></tr>
      <tr><td style="font:700 18px {{ $police }};color:#0a192f;padding:0 0 4px">{{ $cad($d->valeur_declaree) }}</td></tr>
      <tr><td style="{{ $etiquette }}">Motif de l'envoi</td></tr>
      <tr><td style="{{ $valeur }}">{{ $motifs[$d->motif] }}</td></tr>

      <tr><td style="{{ $titre }}">Colis</td></tr>
      <tr><td style="{{ $etiquette }}">Poids réel</td></tr>
      <tr><td style="{{ $valeur }}">{{ $kg($d->colis->poids) }}</td></tr>
      <tr><td style="{{ $etiquette }}">Dimensions</td></tr>
      <tr><td style="{{ $valeur }}">{{ $d->colis->longueur }} × {{ $d->colis->largeur }} × {{ $d->colis->hauteur }} cm</td></tr>
      <tr><td style="{{ $etiquette }}">Poids volumétrique</td></tr>
      <tr><td style="{{ $valeur }}">{{ $kg($d->colis->poids_volumetrique) }}</td></tr>
      <tr><td style="{{ $etiquette }}">Poids facturé</td></tr>
      <tr><td style="font:700 18px {{ $police }};color:#0c7b5a;padding:0 0 4px">{{ $kg($d->colis->poids_facture) }}</td></tr>
    </table>
    <p style="font:14px/1.5 {{ $police }};color:#475569">Photos du colis : <a href="{{ url('/admin/commandes/'.$d->reference) }}" style="{{ $lien }}">ouvrir la commande</a>.</p>

  </td></tr>
</table>
</td></tr></table>
</body>
</html>
