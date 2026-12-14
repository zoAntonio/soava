<?php

namespace Tests\Feature;

use App\Mail\Bordereau;
use App\Mail\DemandeDevisRecue;
use App\Mail\FinaliserPaiement;
use App\Models\User;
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

    private $stripe;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $stripe = $this->stripe = $this->mock(PaiementStripe::class);
        $stripe->shouldReceive('frais')->andReturn(['commission' => 1828, 'net' => 60172, 'receipt_url' => 'https://pay.stripe.com/receipts/r1']);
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

        // Lien expiré mais commande déjà payée : le client va vers « merci », pas vers une erreur.
        $this->travel(15)->days();
        $this->get($lien)->assertRedirect('https://site.test/paiement/merci?numero='.$d->reference);
    }

    public function test_un_lien_expire_affiche_l_avertissement_avec_les_contacts(): void
    {
        config(['mail.devis_destinataire' => 'equipe@example.com', 'app.contact_telephone' => '514 555 1234']);
        $d = $this->commande();
        $lien = URL::temporarySignedRoute('paiement', now()->addDays(3), ['devis' => $d->reference]);

        $this->travel(4)->days();
        $this->get($lien)->assertForbidden()->assertSee('equipe@example.com')->assertSee('514 555 1234');
    }

    public function test_un_lien_expire_pour_une_commande_payee_redirige_vers_merci(): void
    {
        $d = $this->commande();
        $lien = URL::temporarySignedRoute('paiement', now()->addDays(3), ['devis' => $d->reference]);
        $d->changerStatut('paye');

        $this->travel(4)->days();
        $this->get($lien)->assertRedirect('https://site.test/paiement/merci?numero='.$d->reference);
    }

    private function equipe(): User
    {
        $u = User::factory()->create();
        $this->actingAs($u);

        return $u;
    }

    public function test_l_admin_renvoie_un_lien_de_paiement(): void
    {
        $this->equipe();
        $d = $this->commande();

        $this->post("/admin/commandes/{$d->reference}/lien-paiement")->assertRedirect()->assertSessionHas('message');

        Mail::assertSent(FinaliserPaiement::class, fn ($m) => $m->hasTo('jean@example.com'));
        $this->assertSame(1, $d->modifications()->where('champ', 'Lien de paiement')->count());
    }

    public function test_pas_de_renvoi_si_payee_ou_annulee(): void
    {
        $this->equipe();
        foreach (['paye', 'annule'] as $statut) {
            $d = $this->commande();
            $d->changerStatut($statut);
            $this->post("/admin/commandes/{$d->reference}/lien-paiement")->assertStatus(409);
        }
        Mail::assertNothingSent();
    }

    public function test_le_webhook_garde_l_url_du_recu_et_la_fiche_la_montre(): void
    {
        $this->equipe();
        $d = $this->commande();
        $this->webhook($d)->assertOk();

        $this->assertSame('https://pay.stripe.com/receipts/r1', Paiement::sole()->receipt_url);
        $this->get("/admin/commandes/{$d->reference}")->assertSee('Voir le reçu Stripe')->assertSee('https://pay.stripe.com/receipts/r1');
    }

    public function test_la_fiche_n_a_pas_de_lien_de_recu_pour_un_ancien_paiement(): void
    {
        $this->equipe();
        $d = $this->commande();
        Paiement::create(['devis_id' => $d->id, 'stripe_session_id' => 'cs_old', 'montant' => 62000, 'devise' => 'cad', 'paye_le' => now()]);

        $this->get("/admin/commandes/{$d->reference}")->assertDontSee('Voir le reçu Stripe');
    }

    public function test_la_commande_recupere_les_recus_manquants(): void
    {
        $d = $this->commande();
        $p = Paiement::create(['devis_id' => $d->id, 'stripe_session_id' => 'cs_old', 'stripe_payment_intent' => 'pi_old', 'montant' => 62000, 'devise' => 'cad', 'paye_le' => now()]);

        $this->artisan('paiements:recus')->assertSuccessful();

        $this->assertSame('https://pay.stripe.com/receipts/r1', $p->fresh()->receipt_url);
    }

    /** Session Stripe telle que l'API la renvoie, pour la vérification depuis la page « merci ». */
    private function sessionStripe(Devis $d, array $sur = []): object
    {
        return json_decode(json_encode(['id' => 'cs_ok', 'payment_status' => 'paid', 'payment_intent' => 'pi_1', 'amount_total' => 62000, 'currency' => 'cad', 'metadata' => ['devis' => $d->reference], ...$sur]));
    }

    private function etatAvec(Devis $d, ?string $session, ?string $reference = null)
    {
        return $this->withHeaders(['X-Api-Key' => 'cle-de-test', 'Accept' => 'application/json'])
            ->postJson('/api/paiement/etat', ['reference' => $reference ?? $d->reference, 'session_id' => $session]);
    }

    public function test_la_page_merci_confirme_seule_un_paiement_que_stripe_atteste(): void
    {
        $d = $this->commande();
        $this->stripe->shouldReceive('session')->with('cs_ok')->andReturn($this->sessionStripe($d));

        $this->etatAvec($d, 'cs_ok')->assertOk()->assertExactJson(['paye' => true]);

        $this->assertSame('paye', $d->fresh()->statut);
        $this->assertSame(62000, Paiement::sole()->montant);
        Mail::assertSent(Bordereau::class, 1);
    }

    public function test_la_verification_et_le_webhook_ne_paient_qu_une_fois(): void
    {
        $d = $this->commande();
        $this->stripe->shouldReceive('session')->andReturn($this->sessionStripe($d));

        $this->etatAvec($d, 'cs_ok')->assertOk();
        $this->etatAvec($d, 'cs_ok')->assertOk()->assertExactJson(['paye' => true]);
        $this->webhook($d, ['id' => 'cs_ok'])->assertOk();

        $this->assertSame(1, Paiement::count());
        Mail::assertSent(Bordereau::class, 1);
        Mail::assertNotSent(SecondPaiement::class);
    }

    public function test_une_session_non_payee_ou_au_mauvais_montant_ne_confirme_rien(): void
    {
        $d = $this->commande();
        $this->stripe->shouldReceive('session')->with('cs_impaye')->andReturn($this->sessionStripe($d, ['payment_status' => 'unpaid']));
        $this->stripe->shouldReceive('session')->with('cs_petit')->andReturn($this->sessionStripe($d, ['amount_total' => 100]));
        $this->stripe->shouldReceive('session')->with('cs_usd')->andReturn($this->sessionStripe($d, ['currency' => 'usd']));

        foreach (['cs_impaye', 'cs_petit', 'cs_usd'] as $id) {
            $this->etatAvec($d, $id)->assertExactJson(['paye' => false]);
        }
        $this->assertSame(0, Paiement::count());
        $this->assertSame('en_attente_paiement', $d->fresh()->statut);
    }

    public function test_la_session_d_une_autre_commande_ne_valide_pas_celle_ci(): void
    {
        $payee = $this->commande();
        $autre = $this->commande();
        $this->stripe->shouldReceive('session')->andReturn($this->sessionStripe($payee));

        $this->etatAvec($autre, 'cs_ok')->assertExactJson(['paye' => false]);

        $this->assertSame(0, Paiement::count());
    }

    public function test_une_session_introuvable_ou_mal_formee_ne_confirme_rien(): void
    {
        $d = $this->commande();
        $this->stripe->shouldReceive('session')->with('cs_inconnu')->andReturn(null);
        $this->stripe->shouldNotReceive('session')->with('pas-une-session');

        $this->etatAvec($d, 'cs_inconnu')->assertExactJson(['paye' => false]);
        $this->etatAvec($d, 'pas-une-session')->assertStatus(422);
        $this->assertSame(0, Paiement::count());
    }
}
