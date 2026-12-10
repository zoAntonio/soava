<?php

namespace App\Http\Controllers;

use App\Models\Devis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    public function connexion(): View
    {
        return view('admin.connexion');
    }

    public function connecter(Request $request): RedirectResponse
    {
        $d = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($d, $request->boolean('souvenir'))) {
            return back()->withErrors(['email' => 'Courriel ou mot de passe incorrect.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended('/admin');
    }

    public function deconnecter(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/connexion');
    }

    public function liste(): View
    {
        return view('admin.liste', ['commandes' => Devis::with('client')->latest('id')->paginate(20)]);
    }

    public function fiche(Devis $devis): View
    {
        return view('admin.fiche', ['d' => $devis]);
    }

    public function photo(Devis $devis, int $n): StreamedResponse
    {
        $chemin = $devis->photos[$n] ?? null;
        abort_unless($chemin && Storage::disk('local')->exists($chemin), 404);

        return Storage::disk('local')->response($chemin);
    }

    public function modifier(Request $request, Devis $devis): RedirectResponse
    {
        $d = $request->validate([
            'statut' => ['required', Rule::in(array_keys(Devis::STATUTS))],
            'numero_dhl' => 'nullable|string|max:40',
        ]);
        $devis->update(['numero_dhl' => $d['numero_dhl'] ?? null]);
        $devis->changerStatut($d['statut']);

        return back()->with('message', 'Commande mise à jour.');
    }
}
