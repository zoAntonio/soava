<?php

namespace Tests\Feature;

use App\Mail\DemandeDevisRecue;
use App\Mail\FinaliserPaiement;
use App\Models\Devis;
use App\Services\PaiementStripe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DevisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Réponse de Cloudflare modifiable par test (le premier faux enregistré l'emporte, d'où la fermeture).
        Http::fake(fn () => Http::response($this->cloudflare ?? ['success' => true], $this->cloudflareStatut));
        Storage::fake('local');
        $this->mock(PaiementStripe::class)->shouldReceive('creerSession')->andReturn('https://checkout.test/s');
    }

    private ?array $cloudflare = null;

    private int $cloudflareStatut = 200;

    private function demande(array $sur = []): array
    {
        return [
            'jeton' => 'jeton-de-test',
            'cle' => '3f1c1c36-6a43-4a43-9f7b-0a1a5f0d9c11',
            'packing_slip' => $this->photo(),
            'expAppartement' => '4B', 'expAcces' => 'Code 1234',
            'expRue' => '10 rue Rideau', 'expVille' => 'Ottawa', 'expProvince' => 'ON', 'expCodePostal' => 'K1N 5W8',
            'poids' => 10, 'longueur' => 10, 'largeur' => 10, 'hauteur' => 10,
            'nom' => 'Jean Client', 'courriel' => 'jean@example.com', 'telephone' => '514 555 0000',
            'destNom' => 'Rivo', 'destTelephone' => '034 00 000 00', 'destRue' => '1 rue X', 'destVille' => 'Tana', 'destCode' => '101',
            'motif' => 'cadeau',
            'articles' => [['description' => 'Livres', 'quantite' => 2, 'valeur' => 12.5]],
            ...$sur,
        ];
    }

    // Vrai petit PNG : le contrôle du type lit le contenu, et l'extension gd n'est pas requise.
    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('colis.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    // Vrai UploadedFile : le faux de Laravel déduit le type du nom, pas du contenu.
    private function fauxPng(): UploadedFile
    {
        file_put_contents($f = tempnam(sys_get_temp_dir(), 'faux'), 'pas une image');

        return new UploadedFile($f, 'faux.png', 'image/png', null, true);
    }

    // post() et non postJson() : les photos partent en multipart.
    private function appeler(string $url, array $corps, string $cle = 'cle-de-test', array $entetes = [])
    {
        return $this->withHeaders(['X-Api-Key' => $cle, 'Accept' => 'application/json', ...$entetes])->post($url, $corps);
    }

    public function test_sans_cle_api_l_acces_est_refuse(): void
    {
        $this->appeler('/api/devis', $this->demande(), 'mauvaise')->assertUnauthorized();
        $this->appeler('/api/estimation', [], '')->assertUnauthorized();
    }

    public function test_sans_jeton_anti_robot_valide_rien_n_est_enregistre(): void
    {
        Mail::fake();

        $this->appeler('/api/devis', $this->demande(['jeton' => '']))->assertForbidden();

        $this->cloudflare = ['success' => false];
        $this->appeler('/api/devis', $this->demande())->assertForbidden();

        $this->cloudflare = []; // Cloudflare en panne : on refuse
        $this->cloudflareStatut = 500;
        $this->appeler('/api/devis', $this->demande())->assertForbidden();

        $this->assertSame(0, Devis::count());
        Mail::assertNothingSent();
    }

    public function test_les_demandes_sont_limitees_par_visiteur(): void
    {
        Mail::fake();
        $depuis = fn (string $ip, int $n) => $this->appeler('/api/devis', $this->demande(['cle' => fake()->uuid(), 'courriel' => "c$n@example.com"]), entetes: ['X-Client-Ip' => $ip]);

        foreach (range(1, 5) as $n) {
            $depuis('1.1.1.1', $n)->assertCreated();
        }
        $depuis('1.1.1.1', 6)->assertTooManyRequests();
        $depuis('2.2.2.2', 7)->assertCreated(); // un autre visiteur n'est pas bloqué
    }

    public function test_sans_la_bonne_cle_on_ne_peut_pas_user_le_quota_d_un_visiteur(): void
    {
        Mail::fake();
        foreach (range(1, 8) as $n) {
            $this->appeler('/api/devis', [], 'mauvaise', ['X-Client-Ip' => '3.3.3.3'])->assertUnauthorized();
        }
        $this->appeler('/api/devis', $this->demande(), entetes: ['X-Client-Ip' => '3.3.3.3'])->assertCreated();
    }

    public function test_l_estimation_ne_montre_que_le_total_et_les_poids(): void
    {
        $this->appeler('/api/estimation', ['poids' => 10, 'longueur' => 10, 'largeur' => 10, 'hauteur' => 10])
            ->assertOk()
            ->assertExactJson(['volumetrique' => 0.2, 'facture' => 10, 'total' => 620]);
    }

    public function test_une_commande_est_enregistree_en_attente_de_paiement(): void
    {
        Mail::fake();

        $this->appeler('/api/devis', $this->demande(['total' => 1, 'pays' => 'FR']))
            ->assertCreated()->assertJsonPath('total', 620)->assertJsonPath('url', 'https://checkout.test/s');

        $devis = Devis::sole();
        $this->assertSame(620, $devis->colis->total); // le prix envoyé par le navigateur est ignoré
        $this->assertSame('MG', $devis->destinataire->pays);
        $this->assertSame('en_attente_paiement', $devis->statut);
        $this->assertSame('K1N 5W8', $devis->ramassage->code_postal);
        $this->assertCount(0, $devis->photos); // les photos viennent après le paiement
        Storage::disk('local')->assertExists($devis->packing_slip);
        $this->assertSame('4B', $devis->ramassage->appartement);
        $this->assertSame('Code 1234', $devis->ramassage->acces);
        $this->assertSame(1, $devis->evenements()->count());
        Mail::assertSent(FinaliserPaiement::class, fn ($m) => $m->hasTo('jean@example.com') && str_contains($m->render(), '/paiement/'.$devis->reference));
        Mail::assertNotSent(DemandeDevisRecue::class); // l'équipe n'est prévenue qu'au paiement
    }

    public function test_les_reponses_en_json_dans_donnees_sont_lues(): void
    {
        Mail::fake();
        $d = $this->demande();

        $this->appeler('/api/devis', ['jeton' => $d['jeton'], 'packing_slip' => $d['packing_slip'], 'donnees' => json_encode(array_diff_key($d, ['packing_slip' => 1, 'jeton' => 1]))])
            ->assertCreated();
    }

    public function test_stripe_en_panne_garde_la_commande(): void
    {
        Mail::fake();
        $this->mock(PaiementStripe::class)->shouldReceive('creerSession')->andThrow(new \RuntimeException('stripe'));

        $this->appeler('/api/devis', $this->demande())->assertCreated()->assertJsonPath('url', null);

        $this->assertSame(1, Devis::count());
    }

    public function test_le_packing_slip_et_l_adresse_sont_exigees(): void
    {
        Mail::fake();

        foreach ([
            ['packing_slip' => null],
            ['packing_slip' => $this->fauxPng()],
            ['packing_slip' => UploadedFile::fake()->create('lourd.pdf', 1025, 'application/pdf')],
            ['expRue' => ''],
            ['expCodePostal' => '75001'],
        ] as $i => $cas) {
            $this->appeler('/api/devis', $this->demande($cas), entetes: ['X-Client-Ip' => "9.9.9.$i"])->assertUnprocessable();
        }

        $this->assertSame(0, Devis::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_un_double_envoi_n_enregistre_ni_ne_previent_deux_fois(): void
    {
        Mail::fake();

        $a = $this->appeler('/api/devis', $this->demande())->assertCreated()->json('reference');
        $b = $this->appeler('/api/devis', $this->demande())->assertOk()->json('reference');

        $this->assertSame($a, $b);
        $this->assertSame(1, Devis::count());
        Mail::assertSent(FinaliserPaiement::class, 1);
    }

    public function test_chaque_commande_garde_ses_propres_coordonnees(): void
    {
        Mail::fake();

        $this->appeler('/api/devis', $this->demande());
        $this->appeler('/api/devis', $this->demande(['cle' => '9b2e5d6a-1c1f-4d6e-8a52-5d9c0a7f3b22', 'nom' => 'Jean C.']));

        // Même courriel, autre nom : la première commande n'est pas modifiée.
        $this->assertSame(['Jean Client', 'Jean C.'], Devis::orderBy('id')->pluck('client_nom')->all());
    }

    public function test_une_demande_invalide_ne_stocke_rien(): void
    {
        Mail::fake();

        $this->appeler('/api/devis', $this->demande(['motif' => 'autre']))->assertUnprocessable();
        $this->appeler('/api/devis', $this->demande(['articles' => []]))->assertUnprocessable();

        $this->assertSame(0, Devis::count());
        Mail::assertNothingSent();
    }

    public function test_un_courriel_en_echec_garde_la_commande(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('smtp'));

        $this->appeler('/api/devis', $this->demande())->assertCreated();

        $this->assertSame('en_attente_paiement', Devis::sole()->statut);
    }
}
