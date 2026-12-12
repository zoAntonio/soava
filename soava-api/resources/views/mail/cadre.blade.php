@php $fr = $devis->langue !== 'en'; @endphp
<!DOCTYPE html>
<html lang="{{ $fr ? 'fr' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<style>
  @media (max-width:600px) {
    .carte { padding:24px 18px !important }
    .bouton { display:block !important; text-align:center !important }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#f1f1f1">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f1f1">
  <tr><td align="center" style="padding:12px">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px">
      <tr><td class="carte" style="background:#ffffff;padding:32px 28px;font:15px/1.55 Arial,Helvetica,sans-serif;color:#0a192f">
        <img src="{{ config('app.site_url') }}/brand/logo-soava-couleur.png" alt="Soava" height="36" style="display:block;height:36px;width:auto;border:0;margin:0 0 24px">
        @yield('corps')
      </td></tr>
      <tr><td align="center" style="padding:24px 16px;font:12px/1.5 Arial,Helvetica,sans-serif;color:#6b7280">
        © {{ now()->year }} Soava<br>
        {{ $fr ? 'Ce courriel automatique concerne votre commande. Merci de ne pas y répondre.' : 'This automatic email is about your order. Please do not reply.' }}
      </td></tr>
    </table>
  </td></tr>
</table>
</body>
</html>
