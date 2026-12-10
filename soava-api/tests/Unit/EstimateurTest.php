<?php

namespace Tests\Unit;

use App\Services\Estimateur;
use Tests\TestCase;

class EstimateurTest extends TestCase
{
    public function test_le_poids_reel_l_emporte_sur_le_volumetrique(): void
    {
        $e = Estimateur::estimer(10, 10, 10, 10);
        $this->assertSame(10.0, $e['facture']);
        $this->assertSame(620, $e['total']); // 10 kg × 62 $
    }

    public function test_le_volumetrique_l_emporte_pour_un_colis_leger_et_encombrant(): void
    {
        $e = Estimateur::estimer(2, 50, 40, 30); // 60 000 / 5000 = 12 kg
        $this->assertSame(12.0, $e['facture']);
        $this->assertSame(744, $e['total']);
    }

    public function test_le_poids_facture_est_arrondi_au_demi_kilo_superieur(): void
    {
        $this->assertSame(2.5, Estimateur::estimer(2.1, 10, 10, 10)['facture']);
        $this->assertSame(2.0, Estimateur::estimer(2.0, 10, 10, 10)['facture']);
        $this->assertSame(1.5, Estimateur::estimer(1.1, 10, 10, 10)['facture']);
        $this->assertSame(155, Estimateur::estimer(2.1, 10, 10, 10)['total']);
    }

    public function test_un_petit_colis_paie_le_minimum(): void
    {
        $this->assertSame(80, Estimateur::estimer(0.3, 10, 10, 10)['total']); // 0,5 kg × 62 = 31 $ < 80 $
    }

}
