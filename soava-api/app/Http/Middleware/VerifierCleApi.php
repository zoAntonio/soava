<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Seul le serveur du site (Next.js) connaît cette clé ; le navigateur n'appelle jamais Laravel. */
class VerifierCleApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $cle = (string) config('services.site.cle');
        abort_unless($cle !== '' && hash_equals($cle, (string) $request->header('X-Api-Key')), 401);

        return $next($request);
    }
}
