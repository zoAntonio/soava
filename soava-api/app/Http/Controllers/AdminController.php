<?php

namespace App\Http\Controllers;

use App\Mail\Bordereau;
use App\Mail\FinaliserPaiement;
use App\Mail\RamassagePlanifie;
use App\Models\Devis;
use App\Models\Paiement;
use App\Models\Statut;
use App\Services\Estimateur;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminController extends Controller
{
    public function connexion(): View
    {
        return view('admin.connexion');
    }

    public function connecter(Request $request): RedirectResponse
    {
        $d = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        // Blocage par compte, en plus de la limite par adresse IP des routes.
        $cle = 'admin-login:'.Str::lower($d['email']);
        if (RateLimiter::tooManyAttempts($cle, 5)) {
            $min = (int) ceil(RateLimiter::availableIn($cle) / 60);

            return back()->withErrors(['email' => "Trop d'essais. Réessayez dans $min minute(s)."])->onlyInput('email');
        }
        try {
            $ok = Auth::attempt($d + ['actif' => true], $request->boolean('souvenir'));
        } catch (QueryException $e) {
            report($e);

            return back()->withErrors(['email' => 'Connexion impossible pour le moment : la base de données ne répond pas. Réessayez dans un instant ou contactez l\'administrateur.'])->onlyInput('email');
        }
        if (! $ok) {
            RateLimiter::hit($cle, 900);

            return back()->withErrors(['email' => 'Courriel ou mot de passe incorrect.'])->onlyInput('email');
        }
        RateLimiter::clear($cle);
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

    /** Tuiles du tableau de bord : clé de filtre => libellé et états regroupés (« payees » = paiement reçu). */
    private const GROUPES = [
        'en_attente_paiement' => ['En attente de paiement', ['en_attente_paiement']],
        'payees' => ['Payées', []],
        'paye' => ['En attente des photos', ['paye']],
        'relance' => ['À relancer (48 h sans photos)', ['paye']],
        'photos_recues' => ['À planifier (date de ramassage)', ['photos_recues']],
        'en_cours' => ['En route (transit)', ['ramassage_planifie', 'ramasse', 'en_transit']],
        'arrive' => ['Arrivés', ['arrive']],
        'annule' => ['Annulées', ['annule']],
    ];

    /** Tableau de bord : chiffres clés, puis les commandes par pages avec filtre et recherche. */
    public function liste(Request $request): View
    {
        $filtre = (string) $request->query('etat');
        $codes = self::GROUPES[$filtre][1] ?? [$filtre];
        $ids = Statut::liste()->whereIn('code', $codes)->pluck('id');
        if ($filtre !== 'payees' && $ids->isEmpty()) {
            $filtre = '';
        }
        $q = trim((string) $request->query('q'));
        $comme = '%'.addcslashes($q, '%_\\').'%';

        $commandes = Devis::with(['colis', 'ramassage', 'destinataire', 'paiement'])
            ->when($filtre === 'payees', fn ($r) => $r->has('paiement'))
            ->when($filtre === 'relance', fn ($r) => $r->whereHas('paiement', fn ($p) => $p->where('paye_le', '<', now()->subHours(48))))
            ->when($filtre !== '' && $filtre !== 'payees', fn ($r) => $r->whereIn('statut_id', $ids))
            ->when($q !== '', fn ($r) => $r->where(fn ($r) => $r
                ->where('reference', 'like', $comme)
                ->orWhere('numero_dhl', 'like', $comme)
                ->orWhere('client_nom', 'like', $comme)
                ->orWhere('client_courriel', 'like', $comme)
                ->orWhere('client_telephone', 'like', $comme)
                ->orWhereHas('destinataire', fn ($r) => $r->where('nom', 'like', $comme))))
            ->latest('id')->paginate(10)->withQueryString();

        $parStatut = Devis::selectRaw('statut_id, count(*) as n')->groupBy('statut_id')->pluck('n', 'statut_id');
        $tuiles = ['' => ['Dernières commandes', $parStatut->sum()]];
        foreach (self::GROUPES as $cle => [$nom, $groupe]) {
            $tuiles[$cle] = [$nom, match ($cle) {
                'payees' => Paiement::count(),
                'relance' => Devis::where('statut_id', Statut::idDe('paye'))
                    ->whereHas('paiement', fn ($p) => $p->where('paye_le', '<', now()->subHours(48)))->count(),
                default => Statut::liste()->whereIn('code', $groupe)->sum(fn ($s) => $parStatut[$s->id] ?? 0),
            }];
        }

        return view('admin.liste', [
            'commandes' => $commandes,
            'filtre' => $filtre,
            'q' => $q,
            'tuiles' => $tuiles,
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

    public function photo(Devis $devis, int $n): Response
    {
        $photo = $devis->photos()->addSelect('contenu')->skip($n)->first();
        abort_unless($photo?->contenu, 404);

        return response($photo->contenu, 200, ['Content-Type' => $photo->mime ?? 'image/jpeg']);
    }

    public function packingSlip(Devis $devis): StreamedResponse
    {
        abort_unless($devis->packing_slip && Storage::disk('local')->exists($devis->packing_slip), 404);

        return Storage::disk('local')->response($devis->packing_slip);
    }

    /** Une seule action après les photos : numéro DHL et date de ramassage, puis courriel au client (date seulement). */
    public function planifier(Request $request, Devis $devis): RedirectResponse
    {
        abort_unless(in_array($devis->statut, ['photos_recues', 'ramassage_planifie']), 409);
        $d = $request->validate(['numero_dhl' => 'required|string|max:40', 'date_ramassage' => 'required|date|after_or_equal:today']);

        DB::transaction(function () use ($devis, $d) {
            $this->noterDhl($devis, $d['numero_dhl']);
            $this->tracer($devis, ['Date de ramassage' => (string) $devis->date_ramassage?->toDateString()], ['Date de ramassage' => $d['date_ramassage']]);
            $devis->update(['date_ramassage' => $d['date_ramassage']]);
            $devis->changerStatut('ramassage_planifie');
        });

        try {
            Mail::to($devis->client_courriel)->send(new RamassagePlanifie($devis->refresh()));
        } catch (\Throwable $ex) {
            report($ex);

            return redirect("/admin/commandes/{$devis->reference}")->with('message', 'Ramassage planifié, mais le courriel au client n\'est pas parti : renvoyez-le en enregistrant de nouveau.');
        }

        return redirect("/admin/commandes/{$devis->reference}")->with('message', 'Ramassage planifié : le client est prévenu par courriel.');
    }

    public function renvoyerBordereau(Devis $devis): RedirectResponse
    {
        abort_unless($devis->paiement, 409);
        Mail::to($devis->client_courriel)->send(new Bordereau($devis));

        return redirect("/admin/commandes/{$devis->reference}")->with('message', 'Bordereau renvoyé au client.');
    }

    /** Le client a perdu ou laissé expirer son lien : nouveau lien de 3 jours par courriel. */
    public function renvoyerLienPaiement(Devis $devis): RedirectResponse
    {
        abort_unless($devis->statut === 'en_attente_paiement', 409);
        Mail::to($devis->client_courriel)->send(new FinaliserPaiement($devis));
        $this->tracer($devis, ['Lien de paiement' => ''], ['Lien de paiement' => 'renvoyé le '.now()->format('Y-m-d H:i')]);

        return redirect("/admin/commandes/{$devis->reference}")->with('message', 'Nouveau lien de paiement envoyé au client.');
    }

    /** État et numéro DHL. */
    public function modifier(Request $request, Devis $devis): RedirectResponse
    {
        $d = $request->validate([
            'statut_id' => ['required', Rule::in(Statut::liste()->where('ordre', '>', 0)->pluck('id'))],
            'numero_dhl' => 'nullable|string|max:40',
        ]);
        DB::transaction(function () use ($devis, $d) {
            $this->noterDhl($devis, $d['numero_dhl'] ?? null);
            $devis->changerStatut(Statut::codeDe((int) $d['statut_id']));
        });

        return redirect("/admin/commandes/{$devis->reference}")->with('message', 'Commande mise à jour.');
    }

    private function noterDhl(Devis $devis, ?string $numero): void
    {
        $this->tracer($devis, ['Numéro DHL' => (string) $devis->numero_dhl], ['Numéro DHL' => (string) $numero]);
        $devis->update(['numero_dhl' => $numero]);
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
            fn ($a) => filled($a['description'] ?? null) || filled($a['quantite'] ?? null),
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
            $commande->update(DevisController::client($d) + [
                'motif' => $d['motif'],
                'remarque' => $d['remarque'] ?? null,
                'valeur_declaree' => $d['valeurTotale'],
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
