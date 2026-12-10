<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Le site Next transmet l'IP du visiteur (X-Client-Ip, fiable car la clé API est déjà vérifiée) ;
        // sans elle, tous les visiteurs partageraient l'IP du serveur Next.
        $ip = fn (Request $r) => $r->header('X-Client-Ip') ?: $r->ip();

        RateLimiter::for('estimation', fn (Request $r) => Limit::perMinute(30)->by('est:'.$ip($r)));
        RateLimiter::for('suivi', fn (Request $r) => Limit::perMinute(20)->by('suivi:'.$ip($r)));
        RateLimiter::for('devis', fn (Request $r) => [
            Limit::perHour(5)->by('devis:'.$ip($r)),
            Limit::perHour(100)->by('devis:global'), // plafond d'alertes : protège la boîte mail et les quotas d'envoi
        ]);
    }
}
