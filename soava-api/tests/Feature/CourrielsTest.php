<?php

namespace Tests\Feature;

use App\Mail\Bordereau;
use App\Mail\FinaliserPaiement;
use App\Models\Paiement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourrielsTest extends TestCase
{
    use CreeUneCommande, RefreshDatabase;

    private function payee(array $sur = [])
    {
        $d = $this->commande($sur);
        Paiement::create(['devis_id' => $d->id, 'stripe_session_id' => 'cs_x', 'montant' => 62000, 'devise' => 'cad', 'paye_le' => now()]);

        return $d->refresh();
    }

    public function test_le_bordereau_est_une_liste_a_puces(): void
    {
        $html = (new Bordereau($this->payee()))->render();

        $this->assertStringContainsString('<ul', $html);
        $this->assertStringContainsString('<li', $html);
        $this->assertStringContainsString('Numéro de colis', $html);
        $this->assertStringNotContainsString('width:40%', $html);
    }

    public function test_les_valeurs_longues_se_coupent_sur_telephone(): void
    {
        $html = (new Bordereau($this->payee(['client_nom' => str_repeat('a', 80)])))->render();

        $this->assertStringContainsString('overflow-wrap:anywhere', $html);
        $this->assertStringContainsString('font:16px', $html);
    }

    public function test_le_courriel_de_finalisation_utilise_la_liste(): void
    {
        $html = (new FinaliserPaiement($this->commande()))->render();

        $this->assertStringContainsString('<li', $html);
        $this->assertStringContainsString('620,00 CAD', $html);
    }
}
