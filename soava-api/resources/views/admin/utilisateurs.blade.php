@extends('admin.gabarit')
@section('titre', 'Équipe')
@section('largeur', 'large')
@section('contenu')
  <h1>Équipe</h1>
  <p class="discret">Seul l'administrateur voit cette page. Un compte « Équipe » traite les commandes ; un « Administrateur » gère aussi les comptes.</p>

  <div class="carte">
    <h2>Ajouter une personne</h2>
    <form method="post" action="/admin/equipe">
      @csrf
      <label for="name">Nom</label>
      <input id="name" name="name" value="{{ old('name') }}" required maxlength="80" autocomplete="off">
      <label for="email">Courriel (identifiant de connexion)</label>
      <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="off">
      <label for="password">Mot de passe provisoire (12 caractères au moins)</label>
      <input id="password" type="password" name="password" required minlength="12" autocomplete="new-password">
      <label for="role">Rôle</label>
      <select id="role" name="role">
        <option value="equipe" @selected(old('role') !== 'admin')>Équipe : traite les commandes</option>
        <option value="admin" @selected(old('role') === 'admin')>Administrateur : gère aussi les comptes</option>
      </select>
      <button>Créer le compte</button>
    </form>
  </div>

  <div class="carte">
    <table>
      <thead><tr><th>Nom</th><th>Rôle</th><th>État</th><th>Actions</th></tr></thead>
      <tbody>
        @foreach ($utilisateurs as $u)
          <tr>
            <td data-titre="Nom">{{ $u->name }}<br><span class="discret">{{ $u->email }}</span></td>
            <td data-titre="Rôle">{{ $u->role === 'admin' ? 'Administrateur' : 'Équipe' }}</td>
            <td data-titre="État"><span class="badge {{ $u->actif ? 'arrive' : 'annule' }}">{{ $u->actif ? 'Actif' : 'Désactivé' }}</span></td>
            <td data-titre="Actions">
              @unless ($u->is(auth()->user()))
                <form method="post" action="/admin/equipe/{{ $u->id }}/actif">@csrf<button class="secondaire">{{ $u->actif ? 'Désactiver' : 'Réactiver' }}</button></form>
              @endunless
              <form method="post" action="/admin/equipe/{{ $u->id }}/mot-de-passe">
                @csrf
                <input type="password" name="password" required minlength="12" placeholder="Nouveau mot de passe" aria-label="Nouveau mot de passe de {{ $u->name }}" autocomplete="new-password">
                <button class="secondaire">Changer</button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <p class="discret">Page {{ $utilisateurs->currentPage() }} sur {{ $utilisateurs->lastPage() }} · {{ $utilisateurs->total() }} compte(s)</p>
    @if ($utilisateurs->previousPageUrl())<a class="bouton secondaire" href="{{ $utilisateurs->previousPageUrl() }}">Précédents</a>@endif
    @if ($utilisateurs->nextPageUrl())<a class="bouton secondaire" href="{{ $utilisateurs->nextPageUrl() }}">Suivants</a>@endif
  </div>
@endsection
