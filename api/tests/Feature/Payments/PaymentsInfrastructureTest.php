<?php

use App\Jobs\Payments\RetryPendingPayments;
use App\Models\Payment;
use App\Policies\PaymentPolicy;
use App\Providers\AppServiceProvider;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Gate;

it('enregistre le provider de paiement et sa policy', function () {
    expect(Gate::getPolicyFor(Payment::class))->toBeInstanceOf(PaymentPolicy::class);
});

it('planifie les traitements de paiement avec les cadences attendues', function () {
    $events = collect(app(Schedule::class)->events());

    $retry = $events->first(
        static fn ($event): bool => $event instanceof CallbackEvent
            && str_contains($event->description, RetryPendingPayments::class)
    );
    $penalties = $events->first(
        static fn ($event): bool => $event instanceof ScheduledEvent
            && str_contains($event->command, 'payments:apply-late-penalties')
    );

    expect($retry)->toBeInstanceOf(CallbackEvent::class)
        ->and($retry->expression)->toBe('*/5 * * * *')
        ->and($retry->withoutOverlapping)->toBeTrue()
        ->and($penalties)->toBeInstanceOf(ScheduledEvent::class)
        ->and($penalties->expression)->toBe('0 6 * * *')
        ->and($penalties->withoutOverlapping)->toBeTrue();
});

it('ne duplique aucune route de paiement ou d’échéancier', function () {
    $routes = collect(app('router')->getRoutes()->getRoutes())
        ->map(static fn ($route): string => implode('|', $route->methods()).' '.$route->uri())
        ->countBy()
        ->filter(static fn (int $count): bool => $count > 1);

    expect($routes)->toBeEmpty();
});

it('refuse les drivers mock lorsque l’application est en production', function () {
    $application = app();
    $environment = $application->environment();
    $application->detectEnvironment(static fn (): string => 'production');

    try {
        expect(fn () => (new AppServiceProvider($application))->register())
            ->toThrow(LogicException::class, 'mock');
    } finally {
        $application->detectEnvironment(static fn () => $environment);
    }
});
