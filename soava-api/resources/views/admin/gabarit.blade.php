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
    textarea{box-sizing:border-box;width:100%;padding:10px;border:1px solid #cbd5e1;border-radius:8px;font:inherit}
    .secondaire{background:#fff;color:#0a192f;border:1px solid #cbd5e1}
    main.large{max-width:1100px}
    .tuiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(138px,1fr));gap:12px;margin-bottom:16px}
    .tuiles>*{display:block;margin:0;text-decoration:none}
    .tuiles b{display:block;white-space:nowrap;font-size:24px;line-height:1.2}
    .tuiles a[aria-current]{border-color:#0c7b5a;box-shadow:0 0 0 2px #0c7b5a}
    .recherche{display:flex;flex-wrap:wrap;gap:8px;align-items:end;margin-bottom:16px}
    .recherche div{flex:1 1 220px}.recherche label{margin-top:0}.recherche button{margin:0}
    table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:10px 8px;border-bottom:1px solid #e2e8f0;vertical-align:middle}
    th{font-size:13px;color:#475569}td a{display:inline-flex;align-items:center;min-height:44px;font-weight:700}
    td .barre{margin:6px 0 0;max-width:140px}
    @media (max-width:760px){thead{display:none}tr{display:block;padding:8px 0;border-bottom:1px solid #cbd5e1}td{display:flex;justify-content:space-between;gap:12px;border:0;padding:2px 0}td::before{content:attr(data-titre);color:#475569;font-size:13px}}
    .badge{display:inline-block;padding:2px 10px;border-radius:999px;background:#e2e8f0;font-size:13px;font-weight:700}
    .badge.en_attente_paiement{background:#fef3c7}.badge.paye{background:#dbeafe}.badge.photos_recues{background:#fde68a}.badge.ramassage_planifie{background:#e0e7ff}.badge.arrive{background:#d1fae5}.badge.annule{background:#fee2e2}
    .barre{display:flex;gap:4px;margin:10px 0}.barre i{flex:1;height:6px;border-radius:3px;background:#e2e8f0}.barre i.fait{background:#0c7b5a}
    dt{color:#475569;font-size:14px;margin-top:8px}dd{margin:0;font-weight:700;overflow-wrap:anywhere}
  </style>
</head>
<body>
<main class="@yield('largeur')">
  @if (session('message'))<p class="carte" role="status">{{ session('message') }}</p>@endif
  @foreach ($errors->all() as $e)<p class="erreur" role="alert">{{ $e }}</p>@endforeach
  @yield('contenu')
</main>
</body>
</html>
