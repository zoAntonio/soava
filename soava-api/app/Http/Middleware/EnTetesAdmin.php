<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pages d'administration : jamais mises en cache, jamais dans un cadre, jamais indexées. */
class EnTetesAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $r = $next($request);
        $r->headers->add([
            'Cache-Control' => 'no-store, private',
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Content-Security-Policy' => "default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'",
        ]);

        return $r;
    }
}
