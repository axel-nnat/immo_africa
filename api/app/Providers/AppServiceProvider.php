<?php

namespace App\Providers;

use App\Contracts\PreauthorizationGateway;
use App\Events\PreauthorizationConfirmed;
use App\Events\PreauthorizationFailed;
use App\Listeners\ApplyPreauthorizationResult;
use App\Models\Booking;
use App\Models\User;
use App\Policies\BookingPolicy;
use App\Services\Bookings\SimulatedPreauthorizationGateway;
use App\Services\Otp\MockSmsProvider;
use App\Services\Otp\SmsProviderContract;
use App\Services\Payments\CinetPayClient;
use App\Services\Payments\CinetPaySignatureVerifier;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Contracts\SignatureVerifier;
use App\Services\Payments\PaymentAvailability;
use App\Services\Payments\SimulatedPaymentGateway;
use App\Services\Security\AntivirusScannerContract;
use App\Services\Security\MockAntivirusScanner;
use App\Services\Verification\ManualReviewOcrService;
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
        // Chaque interface ci-dessous est bindée sur son unique driver
        // actuel (mock). Point d'extension (Tome II 1.3, Tome III 6.1) :
        // ajouter un driver réel, puis remplacer ce binding fixe par un
        // switch sur config('immoafrica.*.driver') (déjà piloté par
        // SMS_DRIVER / OCR_DRIVER / ANTIVIRUS_DRIVER en .env).
        $this->app->bind(SmsProviderContract::class, MockSmsProvider::class);
        // L'OCR simulé valide n'importe quelle image : jamais hors du poste de
        // développement et des tests, sinon le badge « Identité confirmée »
        // ne prouve rien. Ailleurs, chaque CNI passe en relecture manuelle.
        $this->app->bind(OcrServiceContract::class, fn () => $this->app->environment('local', 'testing')
            ? new MockOcrService
            : new ManualReviewOcrService);
        $this->app->bind(AntivirusScannerContract::class, MockAntivirusScanner::class);
        $this->app->bind(PaymentGateway::class, fn () => PaymentAvailability::simulated()
            ? new SimulatedPaymentGateway
            : new CinetPayClient(config('cinetpay')));
        $this->app->bind(SignatureVerifier::class, fn () => new CinetPaySignatureVerifier(
            (string) config('cinetpay.secret_key'),
            (array) config('cinetpay.signature_fields'),
        ));
        $this->app->bind(PreauthorizationGateway::class, function () {
            if ($this->app->environment('production')) {
                throw new \LogicException('La préautorisation simulée est interdite en production.');
            }

            return new SimulatedPreauthorizationGateway;
        });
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

        RateLimiter::for('payments-read', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
        RateLimiter::for('payments-write', function (Request $request) {
            return Limit::perMinute(20)->by($request->user()?->id ?: $request->ip());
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

        // Connexion admin par mot de passe : peu d'essais, par numéro et par
        // IP, pour rendre une attaque par essais successifs impraticable.
        RateLimiter::for('admin-login', function (Request $request) {
            $phoneKey = $request->input('phone', 'unknown');

            return [
                Limit::perMinute(5)->by('admin-login-phone:'.$phoneKey),
                Limit::perHour(20)->by('admin-login-phone-hour:'.$phoneKey),
                Limit::perMinute(10)->by('admin-login-ip:'.$request->ip()),
            ];
        });

        // Formulaire public « Être rappelé » : assez large pour un vrai
        // visiteur, trop étroit pour remplir la base de fausses demandes.
        // Nominatim demande au plus une requête par seconde : on reste bien en dessous.
        RateLimiter::for('geocode', function (Request $request) {
            return [
                Limit::perMinute(20)->by('geocode-user:'.($request->user()->id ?? $request->ip())),
                Limit::perMinute(40)->by('geocode-all'),
            ];
        });

        RateLimiter::for('track', function (Request $request) {
            return Limit::perMinute(120)->by('track-ip:'.$request->ip());
        });

        RateLimiter::for('contact-requests', function (Request $request) {
            return [
                Limit::perMinute(3)->by('contact-ip:'.$request->ip()),
                Limit::perDay(20)->by('contact-ip-day:'.$request->ip()),
            ];
        });

        // Étape 1 — Tome II 1.2 : "Administrateur : accès strictement
        // interne" et "Agent immobilier : badge de certification
        // obligatoire avant d'agir comme tel".
        Gate::define('access-admin', fn (User $user) => $user->role === 'admin');
        Gate::policy(Booking::class, BookingPolicy::class);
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
