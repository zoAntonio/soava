<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Comptes de l'espace admin : seul l'administrateur les voit (middleware admin.seul:admin). */
class UtilisateursController extends Controller
{
    public function liste(): View
    {
        return view('admin.utilisateurs', ['utilisateurs' => User::orderBy('name')->paginate(20)]);
    }

    public function creer(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'name' => 'required|string|max:80',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => 'required|string|min:12|max:200',
            'role' => ['required', Rule::in(['admin', 'equipe'])],
        ]);
        $u = new User(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['password']]);
        $u->role = $d['role'];
        $u->save();

        return back()->with('message', "Compte créé pour {$d['email']}.");
    }

    public function basculer(Request $request, User $user): RedirectResponse
    {
        // Un admin ne peut pas se couper lui-même : il resterait peut-être sans aucun accès.
        abort_if($user->is($request->user()), 422, 'Vous ne pouvez pas désactiver votre propre compte.');
        $user->actif = ! $user->actif;
        $user->save();

        return back()->with('message', $user->actif ? 'Compte réactivé.' : 'Compte désactivé : il est déconnecté à sa prochaine action.');
    }

    public function motDePasse(Request $request, User $user): RedirectResponse
    {
        $d = $request->validate(['password' => 'required|string|min:12|max:200']);
        $user->password = $d['password'];
        $user->save();

        return back()->with('message', 'Mot de passe changé.');
    }
}
