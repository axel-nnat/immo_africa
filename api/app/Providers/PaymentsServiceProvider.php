<?php

namespace App\Providers;

use App\Console\Commands\ApplyLatePenalties;
use App\Jobs\Payments\RetryPendingPayments;
use App\Models\Payment;
use App\Policies\PaymentPolicy;
use App\Services\Payments\CinetPayClient;
use App\Services\Payments\CinetPaySignatureVerifier;
use App\Services\Payments\Contracts\PaymentGateway;
use App\Services\Payments\Contracts\SignatureVerifier;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * À enregistrer dans bootstrap/providers.php (action manuelle, voir le résumé de session).
 */
class PaymentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Résolution paresseuse : la configuration est lue au moment de l'usage (utile en test).
        $this->app->bind(PaymentGateway::class, fn () => new CinetPayClient(config('cinetpay')));

        $this->app->bind(SignatureVerifier::class, fn () => new CinetPaySignatureVerifier(
            (string) config('cinetpay.secret_key'),
            (array) config('cinetpay.signature_fields'),
        ));
    }

    public function boot(): void
    {
        // Limiteurs dédiés : toute route POST doit avoir le sien (règle du projet).
        RateLimiter::for('cinetpay-webhook', fn (Request $request) => Limit::perMinute(120)->by((string) $request->ip()));
        RateLimiter::for('payments-read', fn (Request $request) => Limit::perMinute(60)->by((string) ($request->user()?->getKey() ?? $request->ip())));

        Gate::policy(Payment::class, PaymentPolicy::class);

        $this->loadRoutesFrom(base_path('routes/payments.php'));

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) {
            $schedule->job(new RetryPendingPayments)->everyFiveMinutes()->withoutOverlapping();
            $schedule->command(ApplyLatePenalties::class)
                ->dailyAt('06:00')
                ->withoutOverlapping();
        });
    }
}
