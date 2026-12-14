<?php

namespace App\Http\Controllers;

use App\Models\Devis;
use App\Services\ConfirmationPaiement;
use App\Services\PaiementStripe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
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

    /**
     * La page « merci » demande si le paiement est enregistré : seul un oui/non, rien d'autre.
     * Si le webhook tarde, la session est relue chez Stripe (jamais crue sur parole : Stripe atteste, le montant et la commande sont revérifiés).
     */
    public function etat(Request $request, PaiementStripe $stripe, ConfirmationPaiement $confirmation): JsonResponse
    {
        $d = $request->validate([
            'reference' => 'required|string|max:40',
            'session_id' => ['nullable', 'string', 'max:200', 'regex:/^cs_[A-Za-z0-9_]+$/'],
        ]);
        $devis = Devis::where('reference', strtoupper($d['reference']))->firstOrFail();

        if (! empty($d['session_id']) && $devis->statut === 'en_attente_paiement' && ! $devis->paiement()->exists()) {
            $session = $stripe->session($d['session_id']);
            if ($session && $session->payment_status === 'paid' && ($session->metadata->devis ?? null) === $devis->reference) {
                $confirmation->enregistrer($session);
            }
        }

        return response()->json(['paye' => $devis->paiement()->exists()]);
    }

    /** Voie principale : seul un événement signé par Stripe est cru. */
    public function webhook(Request $request, ConfirmationPaiement $confirmation): Response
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

        return response($confirmation->enregistrer($session) === 'refuse' ? 'refusé' : 'ok');
    }
}
