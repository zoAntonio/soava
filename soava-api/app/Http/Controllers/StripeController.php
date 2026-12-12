<?php

namespace App\Http\Controllers;

use App\Mail\Bordereau;
use App\Mail\DemandeDevisRecue;
use App\Mail\SecondPaiement;
use App\Models\Devis;
use App\Models\Paiement;
use App\Services\PaiementStripe;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use Throwable;
use UnexpectedValueException;

class StripeController extends Controller
{
    /** Lien signé envoyé par courriel : la session Stripe est créée au clic, elle n'expire donc pas avant. */
    public function payer(Devis $devis, PaiementStripe $stripe): RedirectResponse
    {
        if ($devis->statut !== 'en_attente_paiement') {
            $site = config('app.site_url').($devis->langue === 'en' ? '/en' : '');

            // Une commande annulée n'est pas un paiement reçu.
            return redirect()->away($devis->statut === 'annule' ? "$site/colis" : "$site/paiement/merci?numero={$devis->reference}");
        }

        return redirect()->away($stripe->creerSession($devis), 303);
    }

    /** La page « merci » demande si le webhook est bien arrivé : seul un oui/non, rien d'autre. */
    public function etat(Request $request): JsonResponse
    {
        $d = $request->validate(['reference' => 'required|string|max:40']);
        $devis = Devis::where('reference', strtoupper($d['reference']))->firstOrFail();

        return response()->json(['paye' => $devis->paiement()->exists()]);
    }

    /** Seule voie qui marque une commande payée. */
    public function webhook(Request $request, PaiementStripe $stripe): Response
    {
        $secret = (string) config('services.stripe.webhook');
        // Sans secret, n'importe qui pourrait signer un faux événement.
        abort_if($secret === '', 400);

        try {
            $evenement = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (UnexpectedValueException|SignatureVerificationException) {
            abort(400);
        }

        $session = $evenement->data->object;
        if ($evenement->type !== 'checkout.session.completed' || $session->payment_status !== 'paid') {
            return response('ignoré');
        }

        $devis = Devis::firstWhere('reference', $session->metadata->devis ?? null);
        if (! $devis || $session->currency !== 'cad' || $session->amount_total !== $devis->colis->total * 100) {
            Log::error('Paiement Stripe sans commande ou au mauvais montant', ['session' => $session->id]);
            // Prix corrigé pendant que la page de paiement était ouverte : l'argent est pris, il faut le rendre.
            if ($devis) {
                $this->envoyer(config('mail.devis_destinataire'), new SecondPaiement($devis, (string) $session->payment_intent));
            }

            return response('refusé');
        }

        $frais = $stripe->frais($session->payment_intent);

        $suite = DB::transaction(function () use ($devis, $session, $frais) {
            $verrouille = Devis::lockForUpdate()->find($devis->id);
            if ($existant = $verrouille->paiement) {
                return $existant->stripe_session_id === $session->id ? 'doublon' : 'a_rembourser';
            }

            Paiement::create([
                'devis_id' => $verrouille->id,
                'stripe_session_id' => $session->id,
                'stripe_payment_intent' => $session->payment_intent,
                'montant' => $session->amount_total,
                'devise' => $session->currency,
                'paye_le' => now(),
                ...$frais,
            ]);

            // Commande annulée entre-temps : l'argent est noté, l'équipe doit rembourser.
            if ($verrouille->statut !== 'en_attente_paiement') {
                return 'a_rembourser';
            }
            $verrouille->changerStatut('paye');

            return 'paye';
        });

        $devis->refresh();
        if ($suite === 'paye') {
            $this->envoyer($devis->client_courriel, new Bordereau($devis));
            if ($this->envoyer(config('mail.devis_destinataire'), new DemandeDevisRecue($devis))) {
                $devis->update(['alerte_envoyee_le' => now()]);
            }
        } elseif ($suite === 'a_rembourser') {
            $this->envoyer(config('mail.devis_destinataire'), new SecondPaiement($devis, (string) $session->payment_intent));
        }

        return response('ok');
    }

    // Un courriel perdu ne doit pas faire échouer le webhook : le paiement est déjà enregistré.
    private function envoyer(string $a, Mailable $courriel): bool
    {
        try {
            Mail::to($a)->send($courriel);

            return true;
        } catch (Throwable $ex) {
            report($ex);

            return false;
        }
    }
}
