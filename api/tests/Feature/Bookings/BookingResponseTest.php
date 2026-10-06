<?php

declare(strict_types=1);

use App\Enums\BookingStatus;
use App\Enums\PreauthorizationStatus;
use App\Models\Booking;
use App\Models\BookingPreauthorization;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function preauthorizedBooking(): array
{
    $owner = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create(['owner_id' => $owner->id]);
    $booking = Booking::factory()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => BookingStatus::Preauthorized,
        'total_amount' => 20600,
        'response_hours' => 24,
        'response_due_at' => now()->addHours(24),
    ]);
    BookingPreauthorization::query()->create([
        'booking_id' => $booking->id,
        'gateway' => 'simulated',
        'reference' => 'SIM-'.strtoupper(fake()->bothify('??????????????')),
        'status' => PreauthorizationStatus::Confirmed,
        'amount' => 20600,
    ]);

    return [$owner, $seeker, $booking];
}

it('captures a confirmed simulated authorization when the owner accepts', function () {
    [$owner, $seeker, $booking] = preauthorizedBooking();

    $this->actingAs($owner)
        ->putJson("/api/v1/bookings/{$booking->id}/respond", ['decision' => 'accept'])
        ->assertOk()
        ->assertJsonPath('data.status', BookingStatus::Accepted->value);

    expect($booking->fresh()->accepted_at)->not->toBeNull()
        ->and($booking->fresh()->owner_responded_at)->not->toBeNull()
        ->and(BookingPreauthorization::query()->firstOrFail()->status)->toBe(PreauthorizationStatus::Captured);
});

it('voids a confirmed simulated authorization when the owner declines', function () {
    [$owner, $seeker, $booking] = preauthorizedBooking();

    $this->actingAs($owner)
        ->putJson("/api/v1/bookings/{$booking->id}/respond", ['decision' => 'decline'])
        ->assertOk()
        ->assertJsonPath('data.status', BookingStatus::Declined->value);

    expect(BookingPreauthorization::query()->firstOrFail()->status)->toBe(PreauthorizationStatus::Voided);
});

it('auto-declines at the response deadline even if the scheduled command has not run', function () {
    [$owner, $seeker, $booking] = preauthorizedBooking();
    $this->travelTo($booking->response_due_at);

    $this->actingAs($owner)
        ->putJson("/api/v1/bookings/{$booking->id}/respond", ['decision' => 'accept'])
        ->assertConflict();

    expect($booking->fresh()->status)->toBe(BookingStatus::AutoDeclined);
});

it('does not allow an unrelated user to respond to the booking', function () {
    [, , $booking] = preauthorizedBooking();
    $outsider = User::factory()->create(['role' => 'owner']);

    $this->actingAs($outsider)
        ->putJson("/api/v1/bookings/{$booking->id}/respond", ['decision' => 'accept'])
        ->assertForbidden();
});

it('lets the seeker cancel before acceptance and releases the preauthorization', function () {
    [, $seeker, $booking] = preauthorizedBooking();

    $this->actingAs($seeker)
        ->postJson("/api/v1/bookings/{$booking->id}/cancel")
        ->assertOk()
        ->assertJsonPath('data.status', BookingStatus::Cancelled->value);

    expect(BookingPreauthorization::query()->firstOrFail()->status)->toBe(PreauthorizationStatus::Voided);
});

it('rejects acceptance when the simulated capture fails', function () {
    [$owner, , $booking] = preauthorizedBooking();
    config(['bookings.simulated_capture_succeeds' => false]);

    $this->actingAs($owner)
        ->putJson("/api/v1/bookings/{$booking->id}/respond", ['decision' => 'accept'])
        ->assertConflict();

    expect($booking->fresh()->status)->toBe(BookingStatus::PaymentFailed);
});
