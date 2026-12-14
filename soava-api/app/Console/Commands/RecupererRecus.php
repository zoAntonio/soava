<?php

namespace App\Console\Commands;

use App\Models\Paiement;
use App\Services\PaiementStripe;
use Illuminate\Console\Command;

class RecupererRecus extends Command
{
    protected $signature = 'paiements:recus';

    protected $description = 'Récupère chez Stripe le reçu des paiements qui n\'en ont pas encore.';

    public function handle(PaiementStripe $stripe): int
    {
        $n = 0;
        Paiement::whereNull('receipt_url')->whereNotNull('stripe_payment_intent')->chunkById(100, function ($paiements) use ($stripe, &$n) {
            foreach ($paiements as $p) {
                if ($url = $stripe->frais($p->stripe_payment_intent)['receipt_url'] ?? null) {
                    $p->update(['receipt_url' => $url]);
                    $n++;
                }
            }
        });
        $this->info("$n reçu(s) récupéré(s).");

        return self::SUCCESS;
    }
}
