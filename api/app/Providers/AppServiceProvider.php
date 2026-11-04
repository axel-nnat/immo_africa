<?php

namespace App\Providers;

use App\Contracts\PreauthorizationGateway;
use App\Events\PreauthorizationConfirmed;
use App\Events\PreauthorizationFailed;
use App\Listeners\ApplyPreauthorizationResult;
use App\Models\Booking;
use App\Models\Dispute;
use App\Models\User;
use App\Policies\BookingPolicy;
use App\Policies\DisputePolicy;
use App\Services\Bookings\SimulatedPreauthorizationGateway;
use App\Services\Otp\MockSmsProvider;
use App\Services\Otp\SmsProviderContract;
use App\Services\Security\AntivirusScannerContract;
use App\Services\Security\MockAntivirusScanner;
use App\Services\Verification\MockOcrService;
use App\Services\Verification\OcrServiceContract;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->assertExternalDriversAreSafe();

        // Chaque interface ci-dessous est bindée sur son unique driver
        // actuel (mock). Point d'extension (Tome II 1.3, Tome III 6.1) :
        // ajouter un driver réel, puis remplacer ce binding fixe par un
        // switch sur config('immoafrica.*.driver') (déjà piloté par
        // SMS_DRIVER / OCR_DRIVER / ANTIVIRUS_DRIVER en .env).
        $this->app->bind(SmsProviderContract::class, MockSmsProvider::class);
        $this->app->bind(OcrServiceContract::class, MockOcrService::class);
        $this->app->bind(AntivirusScannerContract::class, MockAntivirusScanner::class);
        $this->app->bind(PreauthorizationGateway::class, function () {
            if ($this->app->environment('production')) {
                throw new \LogicException('La préautorisation simulée est interdite en production.');
            }

            return new SimulatedPreauthorizationGateway;
        });
    }

    private function assertExternalDriversAreSafe(): void
    {
        $drivers = [
            'SMS' => (string) config('immoafrica.sms.driver', 'mock'),
            'OCR' => (string) config('immoafrica.ocr.driver', 'mock'),
            'antivirus' => (string) config('immoafrica.antivirus.driver', 'mock'),
        ];

        foreach ($drivers as $name => $driver) {
            if ($driver !== 'mock') {
                throw new \LogicException("Le driver {$name} « {$driver} » n'est pas implémenté.");
            }

            if ($this->app->environment('production')) {
                throw new \LogicException("Le driver mock {$name} est interdit en production.");
            }
        }
    }

    public function boot(): void
    {
        Schema::defaultStringLength(191);
        // Limiteur général API : 60 req/min par utilisateur authentifié,
        // sinon par IP. Appliqué au groupe de middleware "api" par défaut.
        RateLimiter::for('applications', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('conversations', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('messages', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('cinetpay-webhook', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('bookings-create', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('bookings-respond', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('bookings-qr-verify', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('moderation-write', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
        });

        JsonResource::withoutWrapping();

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

        // Étape 1 — limiteur distinct pour la vérification elle-même : la
        // règle des 3 tentatives est déjà portée par OtpService (blocage
        // métier), ce limiteur est une couche infra supplémentaire contre
        // l'abus automatisé, avec un budget plus large que `otp` puisqu'il
        // ne protège pas l'envoi de SMS (qui a un coût direct par unité).
        RateLimiter::for('otp-verify', function (Request $request) {
            $phoneKey = $request->input('phone', 'unknown');

            return [
                Limit::perMinute(6)->by('otp-verify-phone:'.$phoneKey),
                Limit::perMinute(20)->by('otp-verify-ip:'.$request->ip()),
            ];
        });

        // Étape 1 — Tome II 1.2 : "Administrateur : accès strictement
        // interne" et "Agent immobilier : badge de certification
        // obligatoire avant d'agir comme tel".
        Gate::define('access-admin', fn (User $user) => $user->role === 'admin');
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(Dispute::class, DisputePolicy::class);
        Event::listen(
            PreauthorizationConfirmed::class,
            [ApplyPreauthorizationResult::class, 'confirmed'],
        );
        Event::listen(
            PreauthorizationFailed::class,
            [ApplyPreauthorizationResult::class, 'failed'],
        );

        Gate::define('act-as-agent', fn (User $user) => $user->role === 'agent'
            && $user->agent_certification_status === 'certified');
    }
}
