<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Réserve une route à l'administrateur ; coupe aussi la session d'un compte désactivé depuis sa connexion. */
class AdminSeul
{
    public function handle(Request $request, Closure $next, string $exige = ''): Response
    {
        $user = $request->user();
        if (! $user->actif) {
            auth()->logout();
            $request->session()->invalidate();

            return redirect('/admin/connexion');
        }
        abort_if($exige === 'admin' && $user->role !== 'admin', 403);

        return $next($request);
    }
}
