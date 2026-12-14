<!DOCTYPE html>
<html lang="{{ $fr ? 'fr' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>{{ $fr ? 'Lien de paiement expiré' : 'Payment link expired' }}</title>
<style>
  body{margin:0;background:#f1f1f1;font:16px/1.55 Arial,Helvetica,sans-serif;color:#0a192f}
  main{max-width:480px;margin:10vh auto;background:#fff;padding:28px 22px;border-radius:12px}
  a{color:#0c7b5a;font-weight:700;display:inline-block;padding:10px 0;overflow-wrap:anywhere}
</style>
</head>
<body>
<main>
  <h1 style="font-size:22px;margin:0 0 12px">{{ $fr ? 'Ce lien de paiement ne fonctionne plus' : 'This payment link no longer works' }}</h1>
  <p>{{ $fr ? 'Il a expiré ou a été modifié. Pas d\'inquiétude : contactez-nous et nous vous enverrons un nouveau lien par courriel.' : 'It has expired or was changed. No worries: contact us and we will email you a new link.' }}</p>
  @if (config('mail.devis_destinataire'))<p><a href="mailto:{{ config('mail.devis_destinataire') }}">{{ config('mail.devis_destinataire') }}</a></p>@endif
  @if (config('app.contact_telephone'))<p><a href="tel:{{ preg_replace('/[^\d+]/', '', config('app.contact_telephone')) }}">{{ config('app.contact_telephone') }}</a></p>@endif
</main>
</body>
</html>
