<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>@yield('titre') · Soava admin</title>
  @vite('resources/css/app.css')
</head>
<body>
<div class="coque">
@auth
<nav class="menu" aria-label="Menu principal">
  <b>Soava · admin</b>
  <a href="/admin" @if (request()->is('admin/commandes/*') || (request()->is('admin') && ! request('etat'))) aria-current="page" @endif>Commandes</a>
  @foreach (['paye' => 'En attente des photos', 'photos_recues' => 'À planifier', 'en_cours' => 'En route', 'arrive' => 'Arrivés'] as $cle => $nom)
    <a class="sous" href="/admin?etat={{ $cle }}" @if (request()->is('admin') && request('etat') === $cle) aria-current="page" @endif>{{ $nom }}</a>
  @endforeach
  @if (auth()->user()->role === 'admin')<a href="/admin/equipe" @if (request()->is('admin/equipe*')) aria-current="page" @endif>Équipe</a>@endif
  <form method="post" action="/admin/deconnexion">@csrf<button>Se déconnecter</button></form>
</nav>
@endauth
<main class="page @yield('largeur')">
  @if (session('message'))<p class="carte message" role="status">{{ session('message') }}</p>@endif
  @foreach ($errors->all() as $e)<p class="erreur" role="alert">{{ $e }}</p>@endforeach
  @yield('contenu')
</main>
</div>
</body>
</html>
