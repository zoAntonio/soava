<?php

use App\Http\Middleware\AdminSeul;
use App\Http\Middleware\EnTetesAdmin;
use App\Http\Middleware\VerifierCleApi;
use App\Http\Middleware\VerifierTurnstile;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Models\Devis;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['admin.seul' => AdminSeul::class, 'admin.entetes' => EnTetesAdmin::class, 'cle.api' => VerifierCleApi::class, 'turnstile' => VerifierTurnstile::class]);
        // La clé API d'abord : sans elle, X-Client-Ip n'est pas fiable et n'a pas à compter dans la limitation.
        $middleware->prependToPriorityList(before: ThrottleRequests::class, prepend: VerifierCleApi::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Lien de paiement expiré ou modifié : jamais une erreur brute pour le client.
        $exceptions->render(function (InvalidSignatureException $e, $request) {
            if ($request->route()?->getName() !== 'paiement') {
                return null;
            }
            $ref = $request->route('devis');
            $devis = $ref instanceof Devis ? $ref : Devis::firstWhere('reference', $ref);
            $site = config('app.site_url').($devis?->langue === 'en' ? '/en' : '');
            if ($devis && ! in_array($devis->statut, ['en_attente_paiement', 'annule'])) {
                return redirect()->away("$site/paiement/merci?numero={$devis->reference}");
            }

            return response()->view('paiement-expire', ['fr' => $devis?->langue !== 'en'], 403);
        });
    })->create();
