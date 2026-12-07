<?php

namespace Tests\Feature;

use App\Mail\DemandeDevisRecue;
use App\Models\Client;
use App\Models\Devis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DevisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Réponse de Cloudflare modifiable par test (le premier faux enregistré l'emporte, d'où la fermeture).
        Http::fake(fn () => Http::response($this->cloudflare ?? ['success' => true], $this->cloudflareStatut));
    }

    private ?array $cloudflare = null;

    private int $cloudflareStatut = 200;

    private function demande(array $sur = []): array
    {
        return [
            'jeton' => 'jeton-de-test',
            'cle' => '3f1c1c36-6a43-4a43-9f7b-0a1a5f0d9c11',
            'pays' => 'FR', 'poids' => 10, 'longueur' => 10, 'largeur' => 10, 'hauteur' => 10,
            'nom' => 'Jean Client', 'courriel' => 'jean@example.com', 'telephone' => '514 555 0000',
            'destNom' => 'Rivo', 'destTelephone' => '034 00 000 00', 'destRue' => '1 rue X', 'destVille' => 'Tana', 'destCode' => '101',
            'motif' => 'cadeau', 'interdit' => true,
            'articles' => [['description' => 'Livres', 'quantite' => 2, 'valeur' => 12.5]],
            ...$sur,
        ];
    }

    private function appeler(string $url, array $corps, string $cle = 'cle-de-test')
    {
        return $this->withHeader('X-Api-Key', $cle)->postJson($url, $corps);
    }

    public function test_sans_cle_api_l_acces_est_refuse(): void
    {
        $this->appeler('/api/devis', $this->demande(), 'mauvaise')->assertUnauthorized();
        $this->appeler('/api/estimation', ['pays' => 'FR'], '')->assertUnauthorized();
    }

    public function test_sans_jeton_anti_robot_valide_rien_n_est_enregistre(): void
    {
        Mail::fake();

        $this->appeler('/api/devis', $this->demande(['jeton' => null]))->assertForbidden();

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
        $depuis = fn (string $ip, int $n) => $this->withHeaders(['X-Api-Key' => 'cle-de-test', 'X-Client-Ip' => $ip])
            ->postJson('/api/devis', $this->demande(['cle' => fake()->uuid(), 'courriel' => "c$n@example.com"]));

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
            $this->withHeaders(['X-Api-Key' => 'mauvaise', 'X-Client-Ip' => '3.3.3.3'])->postJson('/api/devis', [])->assertUnauthorized();
        }
        $this->withHeaders(['X-Api-Key' => 'cle-de-test', 'X-Client-Ip' => '3.3.3.3'])->postJson('/api/devis', $this->demande())->assertCreated();
    }

    public function test_l_estimation_ne_montre_que_le_total_et_les_poids(): void
    {
        $this->appeler('/api/estimation', ['pays' => 'FR', 'poids' => 10, 'longueur' => 10, 'largeur' => 10, 'hauteur' => 10])
            ->assertOk()
            ->assertExactJson(['volumetrique' => 0.2, 'facture' => 10, 'total' => 1_375_000]);
    }


    public function test_une_demande_est_enregistree_et_l_equipe_prevenue(): void
    {
        Mail::fake();

        $this->appeler('/api/devis', $this->demande(['total' => 1]))->assertCreated()->assertJsonPath('total', 1_375_000);

        $devis = Devis::sole();
        $this->assertSame(1_375_000, $devis->total); // le prix envoyé par le navigateur est ignoré
        $this->assertSame(25.0, (float) $devis->valeur_declaree);
        $this->assertNotNull($devis->alerte_envoyee_le);
        $this->assertSame('jean@example.com', $devis->client->courriel);
        Mail::assertSent(DemandeDevisRecue::class, fn ($m) => str_contains($m->render(), 'Livres') && str_contains($m->render(), '12,50 CAD')
            && str_contains(view('mail.devis', ['devis' => $devis])->render(), '1. Livres : 2 × 12,50 CAD') // version texte de secours
            && $m->hasTo('equipe@example.com') && $m->hasReplyTo('jean@example.com')
            && $m->hasSubject("Demande de devis {$devis->reference} : Jean Client")
            && str_contains($m->render(), 'France') && ! str_contains($m->render(), 'zone') && ! str_contains($m->render(), 'Marge'));
    }

    public function test_le_courriel_html_n_execute_pas_le_texte_du_client(): void
    {
        Mail::fake();

        $this->appeler('/api/devis', $this->demande(['remarque' => '<script>alert(1)</script>']))->assertCreated();

        Mail::assertSent(DemandeDevisRecue::class, fn ($m) => ! str_contains($m->render(), '<script>') && str_contains($m->render(), '&lt;script&gt;'));
    }

    public function test_un_double_envoi_n_enregistre_ni_ne_previent_deux_fois(): void
    {
        Mail::fake();

        $a = $this->appeler('/api/devis', $this->demande())->assertCreated()->json('reference');
        $b = $this->appeler('/api/devis', $this->demande())->assertOk()->json('reference');

        $this->assertSame($a, $b);
        $this->assertSame(1, Devis::count());
        Mail::assertSent(DemandeDevisRecue::class, 1);
    }

    public function test_un_meme_client_garde_une_seule_fiche(): void
    {
        Mail::fake();

        $this->appeler('/api/devis', $this->demande());
        $this->appeler('/api/devis', $this->demande(['cle' => '9b2e5d6a-1c1f-4d6e-8a52-5d9c0a7f3b22', 'nom' => 'Jean C.']));

        $this->assertSame(1, Client::count());
        $this->assertSame(2, Devis::count());
        $this->assertSame('Jean C.', Client::sole()->nom);
    }

    public function test_une_demande_invalide_ne_stocke_rien(): void
    {
        Mail::fake();

        $this->appeler('/api/devis', $this->demande(['pays' => 'MG']))->assertUnprocessable();
        $this->appeler('/api/devis', $this->demande(['interdit' => false]))->assertUnprocessable();
        $this->appeler('/api/devis', $this->demande(['articles' => []]))->assertUnprocessable();

        $this->assertSame(0, Devis::count() + Client::count());
        Mail::assertNothingSent();
    }

    public function test_un_courriel_en_echec_garde_la_demande(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('smtp'));

        $this->appeler('/api/devis', $this->demande())->assertCreated();

        $this->assertNull(Devis::sole()->alerte_envoyee_le);
    }
}
