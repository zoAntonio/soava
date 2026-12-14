@extends('admin.gabarit')
@section('titre', 'Connexion')
@section('contenu')
  <div class="connexion">
    <p class="marque">Soava · admin</p>
    <form method="post" action="/admin/connexion" class="carte">
      @csrf
      <h1>Connexion</h1>
      <p class="discret">Réservé à l'équipe Soava.</p>
      <label for="email">Courriel</label>
      <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email">
      <label for="password">Mot de passe</label>
      <input id="password" type="password" name="password" required autocomplete="current-password">
      <label class="souvenir"><input type="checkbox" name="souvenir" value="1">Rester connecté</label>
      <button class="plein">Se connecter</button>
    </form>
  </div>
@endsection
