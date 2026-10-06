<?php

declare(strict_types=1);

use App\Contracts\PreauthorizationGateway;
use App\Enums\BookingStatus;
use App\Enums\PreauthorizationStatus;
use App\Jobs\Bookings\AuthorizeBookingPrepayment;
use App\Models\Booking;
use App\Models\BookingPreauthorization;
use App\Services\Bookings\SimulatedPreauthorizationGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('moves a requested booking to preauthorized after a confirmed simulated result', function () {
    $booking = Booking::factory()->create(['total_amount' => 20600]);
    config(['bookings.simulated_authorization_result' => 'confirmed']);

    (new AuthorizeBookingPrepayment($booking->id))->handle(app(SimulatedPreauthorizationGateway::class));

    expect($booking->fresh()->status)->toBe(BookingStatus::Preauthorized)
        ->and($booking->fresh()->response_due_at)->not->toBeNull()
        ->and(BookingPreauthorization::query()->firstOrFail()->status)->toBe(PreauthorizationStatus::Confirmed);
});

it('moves a rejected authorization to payment_failed', function () {
    $booking = Booking::factory()->create(['total_amount' => 20600]);
    config(['bookings.simulated_authorization_result' => 'declined']);

    (new AuthorizeBookingPrepayment($booking->id))->handle(app(SimulatedPreauthorizationGateway::class));

    expect($booking->fresh()->status)->toBe(BookingStatus::PaymentFailed)
        ->and(BookingPreauthorization::query()->firstOrFail()->status)->toBe(PreauthorizationStatus::Declined);
});

it('keeps a pending simulated authorization requested until it is checked', function () {
    $booking = Booking::factory()->create(['total_amount' => 20600]);
    config(['bookings.simulated_authorization_result' => 'pending']);

    (new AuthorizeBookingPrepayment($booking->id))->handle(app(SimulatedPreauthorizationGateway::class));

    expect($booking->fresh()->status)->toBe(BookingStatus::Requested)
        ->and(BookingPreauthorization::query()->firstOrFail()->status)->toBe(PreauthorizationStatus::Pending);
});

it('refuses to resolve the simulated payment gateway in production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(PreauthorizationGateway::class))
        ->toThrow(LogicException::class, 'interdite en production');
});
