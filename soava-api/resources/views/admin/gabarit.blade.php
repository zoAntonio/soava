<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>@yield('titre') · Soava admin</title>
  <style>
    :root{--nuit:#0a192f;--vert:#0c7b5a;--fond:#f1f5f9;--trait:#e2e8f0;--doux:#475569}
    *{box-sizing:border-box}
    body{margin:0;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;background:var(--fond);color:var(--nuit)}
    .haut{background:var(--nuit);color:#fff}
    .haut div{max-width:1100px;margin:0 auto;padding:0 16px;display:flex;align-items:center;gap:4px;flex-wrap:wrap}
    .haut b{margin-right:auto;padding:12px 0;font-size:18px;letter-spacing:.3px}
    .haut a,.haut button{display:inline-flex;align-items:center;min-height:44px;padding:0 14px;margin:0;border:0;border-radius:8px;background:none;color:#cbd5e1;font:600 15px inherit;text-decoration:none;cursor:pointer}
    .haut a:hover,.haut button:hover,.haut a[aria-current]{background:#ffffff1f;color:#fff}
    .haut form{margin:0}
    main{max-width:720px;margin:0 auto;padding:20px 16px 40px}
    main.large{max-width:1100px}
    h1{font-size:26px;margin:8px 0 16px}
    .carte{background:#fff;border:1px solid var(--trait);border-radius:14px;padding:18px;margin-bottom:14px;box-shadow:0 1px 2px #0a192f0d}
    a{color:var(--nuit)}
    a.carte{display:block;text-decoration:none}
    label{display:block;font-weight:700;margin-top:12px}
    input,select{width:100%;min-height:44px;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit;background:#fff}
    input:focus,select:focus,textarea:focus{outline:3px solid #0c7b5a55;border-color:var(--vert)}
    input[type=checkbox]{width:20px;min-height:20px;margin-right:8px;vertical-align:middle}
    textarea{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font:inherit}
    button,.bouton{display:inline-flex;align-items:center;justify-content:center;min-height:44px;margin-top:12px;padding:10px 24px;border:0;border-radius:999px;background:var(--vert);color:#fff;font:700 15px system-ui,Arial;text-decoration:none;cursor:pointer;transition:transform .1s,filter .15s}
    button:hover,.bouton:hover{filter:brightness(1.1)}button:active,.bouton:active{transform:scale(.97)}
    .secondaire{background:#fff;color:var(--nuit);border:1px solid #cbd5e1}
    .danger{background:#b91c1c}
    img{max-width:100%;height:auto;border-radius:10px;display:block;margin-bottom:8px}
    .erreur{color:#b91c1c;background:#fee2e2;border-radius:10px;padding:10px 14px}.discret{color:var(--doux);font-size:14px}
    .message{background:#d1fae5;border-color:#6ee7b7}
    .tuiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px}
    .tuiles>*{display:block;margin:0;text-decoration:none;transition:transform .15s,box-shadow .15s}
    .tuiles a:hover{transform:translateY(-2px);box-shadow:0 6px 16px #0a192f1a}
    .tuiles b{display:block;white-space:nowrap;font-size:28px;line-height:1.2}
    .tuiles a[aria-current]{border-color:var(--vert);box-shadow:0 0 0 2px var(--vert)}
    .tuiles .agir{border-left:5px solid #f59e0b}.tuiles .agir b{color:#b45309}
    .recherche{display:flex;flex-wrap:wrap;gap:8px;align-items:end;margin-bottom:16px}
    .recherche div{flex:1 1 220px}.recherche label{margin-top:0}.recherche button{margin:0}
    table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:12px 8px;border-bottom:1px solid var(--trait);vertical-align:middle}
    th{font-size:13px;color:var(--doux);text-transform:uppercase;letter-spacing:.4px}tbody tr:hover{background:#f8fafc}
    td a{display:inline-flex;align-items:center;min-height:44px;font-weight:700}
    td .barre{margin:6px 0 0;max-width:140px}
    @media (max-width:760px){thead{display:none}tr{display:block;padding:8px 0;border-bottom:1px solid #cbd5e1}td{display:flex;justify-content:space-between;gap:12px;border:0;padding:2px 0}td::before{content:attr(data-titre);color:var(--doux);font-size:13px}.haut b{width:100%}}
    .badge{display:inline-block;padding:2px 10px;border-radius:999px;background:var(--trait);font-size:13px;font-weight:700}
    .badge.en_attente_paiement{background:#fef3c7}.badge.paye{background:#dbeafe}.badge.photos_recues{background:#fde68a}.badge.ramassage_planifie{background:#e0e7ff}.badge.arrive{background:#d1fae5}.badge.annule{background:#fee2e2}
    .barre{display:flex;gap:4px;margin:10px 0}.barre i{flex:1;height:6px;border-radius:3px;background:var(--trait)}.barre i.fait{background:var(--vert)}
    dt{color:var(--doux);font-size:14px;margin-top:8px}dd{margin:0;font-weight:700;overflow-wrap:anywhere}
    @media (prefers-reduced-motion:reduce){*{transition:none!important}}
  </style>
</head>
<body>
@auth
<header class="haut"><div>
  <b>Soava · admin</b>
  <a href="/admin" @if (request()->is('admin', 'admin/commandes/*')) aria-current="page" @endif>Commandes</a>
  @if (auth()->user()->role === 'admin')<a href="/admin/equipe" @if (request()->is('admin/equipe*')) aria-current="page" @endif>Équipe</a>@endif
  <form method="post" action="/admin/deconnexion">@csrf<button>Se déconnecter</button></form>
</div></header>
@endauth
<main class="@yield('largeur')">
  @if (session('message'))<p class="carte message" role="status">{{ session('message') }}</p>@endif
  @foreach ($errors->all() as $e)<p class="erreur" role="alert">{{ $e }}</p>@endforeach
  @yield('contenu')
</main>
</body>
</html>
