<?php

namespace App\Services;

use App\Models\Devis;
use Stripe\StripeClient;
use Throwable;

/** Seul point de contact avec l'API Stripe. */
class PaiementStripe
{
    /** Page de paiement Stripe pour cette commande ; le montant vient toujours de la base. */
    public function creerSession(Devis $devis): string
    {
        $site = config('app.site_url').($devis->langue === 'en' ? '/en' : '');

        return $this->client()->checkout->sessions->create([
            'mode' => 'payment',
            'allowed_payment_method_types' => ['card'],
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'cad',
                    'unit_amount' => $devis->colis->total * 100,
                    'product_data' => ['name' => "Colis {$devis->reference}"],
                ],
            ]],
            'client_reference_id' => $devis->reference,
            'metadata' => ['devis' => $devis->reference],
            'payment_intent_data' => ['description' => "Colis {$devis->reference}", 'metadata' => ['devis' => $devis->reference]],
            'customer_email' => $devis->client_courriel,
            'expires_at' => now()->addMinutes(30)->timestamp, // minimum Stripe : une page oubliée ouverte ne peut plus payer
            'locale' => $devis->langue === 'en' ? 'en' : 'fr-CA',
            'success_url' => "$site/paiement/merci?numero={$devis->reference}&session_id={CHECKOUT_SESSION_ID}",
            'cancel_url' => "$site/paiement/annule",
        ])->url;
    }

    /** Session relue chez Stripe (source de vérité) ; null si Stripe ne la connaît pas ou ne répond pas. */
    public function session(string $id): ?object
    {
        try {
            return $this->client()->checkout->sessions->retrieve($id);
        } catch (Throwable $ex) {
            report($ex);

            return null;
        }
    }

    /** Commission et net en cents, et lien du reçu ; nulls si Stripe ne les a pas encore. */
    public function frais(?string $paymentIntent): array
    {
        try {
            $charge = $this->client()->paymentIntents->retrieve($paymentIntent, ['expand' => ['latest_charge.balance_transaction']])->latest_charge;
            $t = $charge?->balance_transaction;

            return ['commission' => $t?->fee, 'net' => $t?->net, 'receipt_url' => $charge?->receipt_url];
        } catch (Throwable $ex) {
            report($ex);

            return ['commission' => null, 'net' => null, 'receipt_url' => null];
        }
    }

    private function client(): StripeClient
    {
        return new StripeClient(config('services.stripe.secret'));
    }
}
