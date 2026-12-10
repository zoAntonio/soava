<?php

namespace App\Http\Controllers;

use App\Models\Devis;
use App\Models\Statut;
use App\Services\Estimateur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    /** Toutes les commandes par pages, avec le nombre par état, un filtre et une recherche. */
    public function liste(Request $request): View
    {
        $etat = Statut::liste()->firstWhere('code', $request->query('etat'));
        $q = trim((string) $request->query('q'));
        $comme = '%'.addcslashes($q, '%_\\').'%';

        $commandes = Devis::with(['client', 'colis', 'ramassage', 'destinataire'])
            ->when($etat, fn ($r) => $r->where('statut_id', $etat->id))
            ->when($q !== '', fn ($r) => $r->where(fn ($r) => $r
                ->where('reference', 'like', $comme)
                ->orWhere('numero_dhl', 'like', $comme)
                ->orWhereHas('client', fn ($r) => $r->where('nom', 'like', $comme)->orWhere('courriel', 'like', $comme)->orWhere('telephone', 'like', $comme))
                ->orWhereHas('destinataire', fn ($r) => $r->where('nom', 'like', $comme))))
            ->latest('id')->paginate(20)->withQueryString();

        return view('admin.liste', [
            'commandes' => $commandes,
            'etat' => $etat,
            'q' => $q,
            'compteurs' => Devis::selectRaw('statut_id, count(*) as n')->groupBy('statut_id')->pluck('n', 'statut_id'),
        ]);
    }

    public function fiche(Devis $devis): View
    {
        return view('admin.fiche', [
            'd' => $devis,
            'evenements' => $devis->evenements()->with('auteur')->latest('id')->limit(30)->get(),
            'modifications' => $devis->modifications()->with('auteur')->latest('id')->paginate(20, ['*'], 'historique'),
        ]);
    }

    public function photo(Devis $devis, int $n): StreamedResponse
    {
        $chemin = $devis->photos[$n]->chemin ?? null;
        abort_unless($chemin && Storage::disk('local')->exists($chemin), 404);

        return Storage::disk('local')->response($chemin);
    }

    /** État et numéro DHL. */
    public function modifier(Request $request, Devis $devis): RedirectResponse
    {
        $d = $request->validate([
            'statut_id' => ['required', Rule::in(Statut::liste()->where('ordre', '>', 0)->pluck('id'))],
            'numero_dhl' => 'nullable|string|max:40',
        ]);
        DB::transaction(function () use ($devis, $d) {
            $numero = $d['numero_dhl'] ?? null;
            $this->tracer($devis, ['Numéro DHL' => (string) $devis->numero_dhl], ['Numéro DHL' => (string) $numero]);
            $devis->update(['numero_dhl' => $numero]);
            $devis->changerStatut(Statut::codeDe((int) $d['statut_id']));
        });

        return back()->with('message', 'Commande mise à jour.');
    }

    public function details(Devis $devis): View
    {
        return view('admin.details', ['d' => $devis]);
    }

    /** Correction des détails : chaque valeur changée est gardée dans l'historique. */
    public function enregistrerDetails(Request $request, Devis $devis): RedirectResponse
    {
        // Les lignes d'article laissées vides sont ignorées.
        $request->merge(['articles' => array_values(array_filter(
            (array) $request->input('articles'),
            fn ($a) => filled($a['description'] ?? null) || filled($a['quantite'] ?? null) || filled($a['valeur'] ?? null),
        ))]);
        $d = $request->validate(DevisController::reglesDetails());

        DB::transaction(function () use ($devis, $d) {
            // Même verrou que le webhook : le paiement ne peut pas arriver au milieu de la correction.
            $commande = Devis::lockForUpdate()->findOrFail($devis->id);
            $avant = $commande->details();

            $mesures = DevisController::mesures($d);
            $colis = $commande->colis;
            if (collect($mesures)->contains(fn ($v, $k) => (float) $v !== (float) $colis->$k)) {
                $e = Estimateur::estimer($d['poids'], $d['longueur'], $d['largeur'], $d['hauteur']);
                $colis->fill($mesures + ['poids_volumetrique' => $e['volumetrique'], 'poids_facture' => $e['facture']]);
                // Déjà payée : le montant reste celui payé, l'écart se réclame hors du site.
                if (! $commande->paiement) {
                    $colis->fill(['prix_kg' => $e['prix_kg'], 'total' => $e['total']]);
                }
                $colis->save();
            }
            $commande->ramassage()->updateOrCreate([], DevisController::ramassage($d));
            $commande->destinataire()->updateOrCreate([], DevisController::destinataire($d) + ['pays' => $commande->destinataire->pays ?? 'MG']);
            $commande->articles()->delete();
            $commande->articles()->createMany($d['articles']);
            $commande->update([
                'motif' => $d['motif'],
                'remarque' => $d['remarque'] ?? null,
                'valeur_declaree' => DevisController::valeurDeclaree($d['articles']),
            ]);

            $this->tracer($commande, $avant, $commande->unsetRelations()->details());
        });

        return redirect("/admin/commandes/{$devis->reference}")->with('message', 'Détails enregistrés.');
    }

    private function tracer(Devis $devis, array $avant, array $apres): void
    {
        foreach ($apres as $champ => $nouvelle) {
            if ($nouvelle !== $avant[$champ]) {
                $devis->modifications()->create(['champ' => $champ, 'ancienne' => $avant[$champ], 'nouvelle' => $nouvelle, 'user_id' => auth()->id()]);
            }
        }
    }
}
