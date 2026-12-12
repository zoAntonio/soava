<?php

namespace Tests\Feature;

use App\Mail\Bordereau;
use App\Mail\DemandeDevisRecue;
use App\Mail\SecondPaiement;
use App\Models\Devis;
use App\Models\Paiement;
use App\Services\PaiementStripe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PaiementTest extends TestCase
{
    use CreeUneCommande, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $stripe = $this->mock(PaiementStripe::class);
        $stripe->shouldReceive('frais')->andReturn(['commission' => 1828, 'net' => 60172]);
        $stripe->shouldReceive('creerSession')->andReturn('https://checkout.test/s');
    }

    private function webhook(Devis $d, array $session = [], ?string $secret = 'whsec_test')
    {
        $corps = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => 'checkout.session.completed', 'data' => ['object' => [
            'id' => 'cs_1', 'object' => 'checkout.session', 'payment_status' => 'paid', 'payment_intent' => 'pi_1',
            'amount_total' => 62000, 'currency' => 'cad', 'metadata' => ['devis' => $d->reference], ...$session,
        ]]]);
        $t = time();
        $entetes = ['CONTENT_TYPE' => 'application/json'];
        if ($secret) {
            $entetes['HTTP_STRIPE_SIGNATURE'] = "t=$t,v1=".hash_hmac('sha256', "$t.$corps", $secret);
        }

        return $this->call('POST', '/api/stripe/webhook', [], [], [], $entetes, $corps);
    }

    public function test_sans_signature_valide_rien_n_est_paye(): void
    {
        $d = $this->commande();

        $this->webhook($d, secret: null)->assertStatus(400);
        $this->webhook($d, secret: 'whsec_faux')->assertStatus(400);
        config(['services.stripe.webhook' => '']);
        $this->webhook($d, secret: 'x')->assertStatus(400);

        $this->assertSame(0, Paiement::count());
        $this->assertSame('en_attente_paiement', $d->fresh()->statut);
    }

    public function test_la_page_merci_ne_voit_le_paiement_qu_apres_le_webhook(): void
    {
        $d = $this->commande();
        $etat = fn () => $this->withHeaders(['X-Api-Key' => 'cle-de-test', 'Accept' => 'application/json'])->postJson('/api/paiement/etat', ['reference' => $d->reference]);

        $etat()->assertOk()->assertExactJson(['paye' => false]);
        $this->webhook($d)->assertOk();
        $etat()->assertOk()->assertExactJson(['paye' => true]);
    }

    public function test_le_paiement_confirme_la_commande_une_seule_fois(): void
    {
        $d = $this->commande();

        $this->webhook($d)->assertOk();
        $this->webhook($d)->assertOk();

        $this->assertSame('paye', $d->fresh()->statut);
        $p = Paiement::sole();
        $this->assertSame([62000, 1828, 60172, 'cad'], [$p->montant, $p->commission, $p->net, $p->devise]);
        $this->assertSame(2, $d->evenements()->count());
        Mail::assertSent(Bordereau::class, 1);
        Mail::assertSent(Bordereau::class, fn ($m) => $m->hasTo('jean@example.com') && str_contains($m->render(), $d->reference) && str_contains($m->render(), '620,00 CAD') && str_contains($m->render(), '/colis?numero='.$d->reference));
        Mail::assertSent(DemandeDevisRecue::class, fn ($m) => $m->hasTo('equipe@example.com') && str_contains($m->render(), '10 rue Rideau')
            && str_contains($m->render(), 'Livres') && ! str_contains($m->render(), 'Marge')
            && str_contains(view('mail.devis', ['devis' => $d])->render(), '10 rue Rideau'));
        Mail::assertNotSent(SecondPaiement::class);
    }

    public function test_le_courriel_a_l_equipe_n_execute_pas_le_texte_du_client(): void
    {
        $d = $this->commande(['remarque' => '<script>alert(1)</script>']);

        $html = (new DemandeDevisRecue($d))->render();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_un_montant_different_est_refuse(): void
    {
        $d = $this->commande();

        $this->webhook($d, ['amount_total' => 100])->assertOk();
        $this->webhook($d, ['currency' => 'usd'])->assertOk();
        $this->webhook($d, ['payment_status' => 'unpaid'])->assertOk();

        $this->assertSame(0, Paiement::count());
    }

    public function test_un_second_paiement_previent_l_equipe(): void
    {
        $d = $this->commande();

        $this->webhook($d)->assertOk();
        $this->webhook($d, ['id' => 'cs_2', 'payment_intent' => 'pi_2'])->assertOk();

        $this->assertSame(1, Paiement::count());
        Mail::assertSent(SecondPaiement::class, fn ($m) => $m->hasTo('equipe@example.com') && str_contains($m->render(), 'pi_2'));
    }

    public function test_le_lien_de_reprise_doit_etre_signe_et_ne_fait_pas_payer_deux_fois(): void
    {
        $d = $this->commande();
        $lien = URL::temporarySignedRoute('paiement', now()->addDays(3), ['devis' => $d->reference]);

        $this->get("/paiement/{$d->reference}")->assertForbidden();
        $this->get($lien)->assertRedirect('https://checkout.test/s');

        $d->changerStatut('paye');
        $this->get($lien)->assertRedirect('https://site.test/paiement/merci?numero='.$d->reference);

        $this->travel(15)->days();
        $this->get($lien)->assertForbidden();
    }
}
