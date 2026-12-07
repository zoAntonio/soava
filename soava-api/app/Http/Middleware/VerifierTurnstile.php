<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Anti-bot : le jeton Turnstile est vérifié auprès de Cloudflare à chaque demande. Sans clé secrète ou si Cloudflare ne répond pas, on refuse. */
class VerifierTurnstile
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.turnstile.secret');
        $jeton = $request->input('jeton');
        abort_unless($secret !== '' && is_string($jeton) && $jeton !== '' && strlen($jeton) <= 2048, 403, 'Vérification anti-robot manquante.');

        try {
            $ok = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret,
                'response' => $jeton,
                'remoteip' => $request->header('X-Client-Ip') ?: $request->ip(),
            ])->json('success') === true;
        } catch (Throwable $ex) {
            report($ex);
            $ok = false;
        }
        abort_unless($ok, 403, 'Vérification anti-robot échouée.');

        return $next($request);
    }
}
