@php
  $d = $devis; $c = $d->client;
  $ar = fn ($n) => number_format($n, 0, ',', ' ').' Ar';
  $kg = fn ($n) => number_format($n, 2, ',', ' ').' kg';
  $cad = fn ($n) => number_format($n, 2, ',', ' ').' CAD';
  $motifs = ['cadeau' => 'Cadeau', 'personnel' => 'Effets personnels', 'vente' => 'Marchandise vendue'];
  $titre = 'font:700 12px Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#6b7280;padding:22px 0 6px;border-bottom:1px solid #e5e7eb';
  $cle = 'font:14px Arial,sans-serif;color:#6b7280;padding:5px 12px 5px 0;vertical-align:top;width:34%';
  $val = 'font:14px Arial,sans-serif;color:#111827;padding:5px 0;vertical-align:top';
@endphp
<!DOCTYPE html>
<html lang="fr">
<body style="margin:0;padding:16px;background:#f3f4f6">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px">

  {{-- L'essentiel, d'un coup d'œil --}}
  <tr><td style="background:#0f2a4a;color:#ffffff;padding:20px 24px;border-radius:8px 8px 0 0">
    <div style="font:12px Arial,sans-serif;opacity:.8">Nouvelle demande de devis</div>
    <div style="font:700 22px Arial,sans-serif;margin:2px 0 10px">{{ $d->reference }}</div>
    <div style="font:15px Arial,sans-serif">{{ $c->nom }} &rarr; {{ $d->pays }} (zone {{ $d->zone }})</div>
    <div style="font:700 20px Arial,sans-serif;margin-top:8px">{{ $ar($d->total) }}</div>
    <div style="font:13px Arial,sans-serif;opacity:.85;margin-top:2px">{{ $kg($d->poids_facture) }} facturés &middot; valeur déclarée {{ $cad($d->valeur_declaree) }}</div>
  </td></tr>

  <tr><td style="padding:0 24px 24px">

    @if ($d->remarque)
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:18px"><tr>
        <td style="background:#fffbeb;border-left:4px solid #f59e0b;padding:10px 14px;font:14px Arial,sans-serif;color:#78350f">
          <strong>Remarque du client :</strong> {{ $d->remarque }}
        </td>
      </tr></table>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
      <tr><td colspan="2" style="{{ $titre }}">Client <span style="text-transform:none;letter-spacing:0;font-weight:400">(apporte le colis à l'un de nos bureaux)</span></td></tr>
      <tr><td style="{{ $cle }}">Nom</td><td style="{{ $val }}">{{ $c->nom }}</td></tr>
      <tr><td style="{{ $cle }}">Courriel</td><td style="{{ $val }}"><a href="mailto:{{ $c->courriel }}" style="color:#1d4ed8">{{ $c->courriel }}</a></td></tr>
      <tr><td style="{{ $cle }}">Téléphone</td><td style="{{ $val }}">{{ $c->telephone }}</td></tr>

      <tr><td colspan="2" style="{{ $titre }}">Destinataire</td></tr>
      <tr><td style="{{ $cle }}">Nom</td><td style="{{ $val }}">{{ $d->dest_nom }}</td></tr>
      <tr><td style="{{ $cle }}">Téléphone</td><td style="{{ $val }}">{{ $d->dest_telephone }}</td></tr>
      <tr><td style="{{ $cle }}">Adresse</td><td style="{{ $val }}">{{ $d->dest_rue }}<br>{{ $d->dest_ville }}, {{ $d->dest_code }}<br>{{ $d->pays }}</td></tr>

      <tr><td colspan="2" style="{{ $titre }}">Colis</td></tr>
      <tr><td style="{{ $cle }}">Poids réel</td><td style="{{ $val }}">{{ $kg($d->poids) }}</td></tr>
      <tr><td style="{{ $cle }}">Dimensions</td><td style="{{ $val }}">{{ $d->longueur }} × {{ $d->largeur }} × {{ $d->hauteur }} cm</td></tr>
      <tr><td style="{{ $cle }}">Poids volumétrique</td><td style="{{ $val }}">{{ $kg($d->poids_volumetrique) }}</td></tr>
      <tr><td style="{{ $cle }}">Poids facturé</td><td style="{{ $val }}"><strong>{{ $kg($d->poids_facture) }}</strong></td></tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
      <tr><td colspan="3" style="{{ $titre }}">Contenu <span style="text-transform:none;letter-spacing:0;font-weight:400">(facture douanière, origine : Canada)</span></td></tr>
      @foreach ($d->articles as $a)
        <tr>
          <td style="{{ $val }}">{{ $a['description'] }}</td>
          <td style="{{ $val }};text-align:right;white-space:nowrap">{{ $a['quantite'] }} × {{ $cad($a['valeur']) }}</td>
        </tr>
      @endforeach
      <tr><td style="{{ $val }};border-top:1px solid #e5e7eb"><strong>Valeur totale déclarée</strong></td><td style="{{ $val }};text-align:right;border-top:1px solid #e5e7eb"><strong>{{ $cad($d->valeur_declaree) }}</strong></td></tr>
      <tr><td style="{{ $cle }}">Motif</td><td style="{{ $val }};text-align:right">{{ $motifs[$d->motif] }}</td></tr>
      <tr><td colspan="2" style="font:13px Arial,sans-serif;color:#6b7280;padding:2px 0">Le client confirme l'absence d'articles interdits.</td></tr>
    </table>

    {{-- Calcul interne, séparé de ce qui vient du client --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px;background:#f3f4f6;border-radius:6px">
      <tr><td colspan="2" style="padding:12px 14px 4px;font:700 12px Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#b91c1c">Interne, ne pas transférer</td></tr>
      <tr><td style="{{ $cle }};padding-left:14px">Transport</td><td style="{{ $val }};text-align:right;padding-right:14px">{{ $ar($d->transport) }}</td></tr>
      <tr><td style="{{ $cle }};padding-left:14px">Surcharge carburant</td><td style="{{ $val }};text-align:right;padding-right:14px">{{ $ar($d->carburant) }}</td></tr>
      <tr><td style="{{ $cle }};padding-left:14px">Marge</td><td style="{{ $val }};text-align:right;padding-right:14px">{{ $ar($d->marge) }}</td></tr>
      <tr><td style="{{ $cle }};padding-left:14px;padding-bottom:12px"><strong>Total affiché au client</strong></td><td style="{{ $val }};text-align:right;padding-right:14px;padding-bottom:12px"><strong>{{ $ar($d->total) }}</strong></td></tr>
    </table>

    <p style="font:13px Arial,sans-serif;color:#6b7280;margin:18px 0 0">Répondre à ce courriel écrit directement au client.</p>
  </td></tr>
</table>
</td></tr></table>
</body>
</html>
