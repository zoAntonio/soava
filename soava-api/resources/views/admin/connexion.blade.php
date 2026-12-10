@extends('admin.gabarit')
@section('titre', 'Connexion')
@section('contenu')
  <form method="post" action="/admin/connexion" class="carte">
    @csrf
    <h1>Connexion</h1>
    <label for="email">Courriel</label>
    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
    <label for="password">Mot de passe</label>
    <input id="password" type="password" name="password" required autocomplete="current-password">
    <label><input type="checkbox" name="souvenir" value="1">Rester connecté</label>
    <button>Se connecter</button>
  </form>
@endsection
