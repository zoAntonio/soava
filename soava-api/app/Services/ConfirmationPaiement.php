<?php

namespace App\Services;

use App\Mail\Bordereau;
use App\Mail\DemandeDevisRecue;
use App\Mail\SecondPaiement;
use App\Models\Devis;
use App\Models\Paiement;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Enregistre un paiement Stripe déjà attesté par Stripe (webhook signé ou session relue chez Stripe).
 * Une seule logique pour les deux voies : mêmes contrôles de montant, jamais deux paiements.
 */
class ConfirmationPaiement
{
    public function __construct(private PaiementStripe $stripe) {}

    /** @return string 'paye' | 'doublon' | 'a_rembourser' | 'refuse' */
    public function enregistrer(object $session): string
    {
        $devis = Devis::firstWhere('reference', $session->metadata->devis ?? null);
        if (! $devis || $session->currency !== 'cad' || $session->amount_total !== $devis->colis->total * 100) {
            Log::error('Paiement Stripe sans commande ou au mauvais montant', ['session' => $session->id]);
            // Prix corrigé pendant que la page de paiement était ouverte : l'argent est pris, il faut le rendre.
            if ($devis) {
                $this->envoyer(config('mail.devis_destinataire'), new SecondPaiement($devis, (string) $session->payment_intent));
            }

            return 'refuse';
        }

        $frais = $this->stripe->frais($session->payment_intent);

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

        return $suite;
    }

    // Un courriel perdu ne doit pas faire échouer l'enregistrement : le paiement est déjà noté.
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
