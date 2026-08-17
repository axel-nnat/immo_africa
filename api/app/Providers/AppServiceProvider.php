<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);
        // Limiteur général API : 60 req/min par utilisateur authentifié,
        // sinon par IP. Appliqué au groupe de middleware "api" par défaut.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Limiteur dédié OTP (branché sur les endpoints d'auth à l'Étape 1) :
        // volontairement plus strict, par numéro soumis ET par IP, pour
        // suivre l'exigence "expiration 5 min, blocage après 3 échecs, rate
        // limiting par IP et par utilisateur" (Tome III 6.1). Défini dès
        // maintenant pour ne pas y revenir à l'Étape 1.
        RateLimiter::for('otp', function (Request $request) {
            $phoneKey = $request->input('phone', 'unknown');

            return [
                Limit::perMinute(3)->by('otp-phone:'.$phoneKey),
                Limit::perMinute(10)->by('otp-ip:'.$request->ip()),
            ];
        });
    }
}
