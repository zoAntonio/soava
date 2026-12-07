<?php

namespace Tests\Unit;

use App\Services\Estimateur;
use Tests\TestCase;

class EstimateurTest extends TestCase
{
    public function test_le_poids_reel_l_emporte_sur_le_volumetrique(): void
    {
        $e = Estimateur::estimer(1, 10, 10, 10, 10);
        $this->assertSame(10.0, $e['facture']);
        // 700 000 transport + 336 000 carburant + 265 000 marge
        $this->assertSame(1_301_000, $e['total']);
    }

    public function test_le_volumetrique_l_emporte_pour_un_colis_leger_et_encombrant(): void
    {
        $e = Estimateur::estimer(8, 2, 50, 40, 30);
        $this->assertSame(12.0, $e['facture']);
        $this->assertSame((int) (ceil((140000 * 12 * 1.48 + 105000 + 12 * 16000) / 100) * 100), $e['total']);
    }

    public function test_zones(): void
    {
        $this->assertCount(233, config('tarifs.zones'));
        $this->assertSame(2, Estimateur::zone('FR'));
        $this->assertSame(4, Estimateur::zone('CA'));
        $this->assertNull(Estimateur::zone('MG'));
    }
}
