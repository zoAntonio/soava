<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>@yield('titre') · Soava admin</title>
  <style>
    body{margin:0;font:16px/1.5 Arial,Helvetica,sans-serif;background:#f6f8fa;color:#0a192f}
    main{max-width:720px;margin:0 auto;padding:16px}
    .carte{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px;margin-bottom:12px}
    a{color:#0a192f}
    a.carte{display:block;text-decoration:none}
    label{display:block;font-weight:700;margin-top:12px}
    input,select{box-sizing:border-box;width:100%;min-height:44px;padding:10px;border:1px solid #cbd5e1;border-radius:8px;font:inherit}
    input[type=checkbox]{width:20px;min-height:20px;margin-right:8px;vertical-align:middle}
    button,.bouton{display:inline-block;box-sizing:border-box;min-height:44px;margin-top:12px;padding:10px 24px;border:0;border-radius:999px;background:#0c7b5a;color:#fff;font:700 15px Arial;text-decoration:none;cursor:pointer}
    img{max-width:100%;height:auto;border-radius:8px;display:block;margin-bottom:8px}
    .erreur{color:#b91c1c}.discret{color:#475569;font-size:14px}
    dt{color:#475569;font-size:14px;margin-top:8px}dd{margin:0;font-weight:700;overflow-wrap:anywhere}
  </style>
</head>
<body>
<main>
  @if (session('message'))<p class="carte" role="status">{{ session('message') }}</p>@endif
  @foreach ($errors->all() as $e)<p class="erreur" role="alert">{{ $e }}</p>@endforeach
  @yield('contenu')
</main>
</body>
</html>
