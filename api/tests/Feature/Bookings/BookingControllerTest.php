<?php

declare(strict_types=1);

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function bookingRequestPayload(Listing $listing, int $startOffset = 3, int $duration = 2): array
{
    $timezone = config('bookings.timezone', 'Africa/Douala');

    return [
        'listing_id' => $listing->id,
        'start_at' => now($timezone)->addDays($startOffset)->toDateString(),
        'end_at' => now($timezone)->addDays($startOffset + $duration)->toDateString(),
        'guests_count' => 4,
    ];
}

it('creates a short-stay booking with a fixed price quote and initial history', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create([
        'owner_id' => $owner->id,
        'price' => 10000,
    ]);

    $response = $this->actingAs($seeker)->postJson('/api/v1/bookings', bookingRequestPayload($listing), [
        'Idempotency-Key' => 'booking-create-001',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.status', BookingStatus::Requested->value)
        ->assertJsonPath('data.price.units', 2)
        ->assertJsonPath('data.price.unit_price', 10000)
        ->assertJsonPath('data.price.subtotal', 20000)
        ->assertJsonPath('data.price.seeker_fee', 600)
        ->assertJsonPath('data.price.owner_fee', 1400)
        ->assertJsonPath('data.price.total_payable', 20600)
        ->assertJsonPath('data.price.owner_net', 18600)
        ->assertJsonPath('data.price.agent_commission_included', false);

    expect(Booking::query()->count())->toBe(1)
        ->and(BookingStatusHistory::query()->firstOrFail()->to_status)->toBe(BookingStatus::Requested->value);
});

it('returns an existing booking when the same idempotency key and payload are repeated', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create();
    $payload = bookingRequestPayload($listing);
    $headers = ['Idempotency-Key' => 'booking-create-002'];

    $this->actingAs($seeker)->postJson('/api/v1/bookings', $payload, $headers)->assertCreated();
    $response = $this->postJson('/api/v1/bookings', $payload, $headers)
        ->assertOk()
        ->assertJsonPath('data.status', BookingStatus::Preauthorized->value);

    expect(Booking::query()->count())->toBe(1)
        ->and(BookingStatusHistory::query()->count())->toBe(2);
});

it('rejects reuse of an idempotency key with a different payload', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create();
    $headers = ['Idempotency-Key' => 'booking-create-003'];

    $this->actingAs($seeker)
        ->postJson('/api/v1/bookings', bookingRequestPayload($listing), $headers)
        ->assertCreated();

    $differentPayload = bookingRequestPayload($listing, 5);
    $this->postJson('/api/v1/bookings', $differentPayload, $headers)->assertConflict();
});

it('rejects overlapping reservations but permits adjacent half-open date ranges', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create();
    $payload = bookingRequestPayload($listing);

    $this->actingAs($seeker)
        ->postJson('/api/v1/bookings', $payload, ['Idempotency-Key' => 'booking-create-004'])
        ->assertCreated();

    $overlapping = bookingRequestPayload($listing, 4, 2);
    $this->postJson('/api/v1/bookings', $overlapping, ['Idempotency-Key' => 'booking-create-005'])
        ->assertConflict();

    $adjacent = bookingRequestPayload($listing, 5, 2);
    $this->postJson('/api/v1/bookings', $adjacent, ['Idempotency-Key' => 'booking-create-006'])
        ->assertCreated();
});

it('rejects own listing, non-event listings, unpublished listings and dates that are too soon', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $ownListing = Listing::factory()->event()->create(['owner_id' => $seeker->id]);
    $this->actingAs($seeker)->postJson('/api/v1/bookings', bookingRequestPayload($ownListing), [
        'Idempotency-Key' => 'booking-create-007',
    ])->assertConflict();

    $monthlyListing = Listing::factory()->create();
    $this->postJson('/api/v1/bookings', bookingRequestPayload($monthlyListing), [
        'Idempotency-Key' => 'booking-create-008',
    ])->assertConflict();

    $draftListing = Listing::factory()->event()->draft()->create();
    $this->postJson('/api/v1/bookings', bookingRequestPayload($draftListing), [
        'Idempotency-Key' => 'booking-create-009',
    ])->assertConflict();

    $listing = Listing::factory()->event()->create();
    $tooSoon = bookingRequestPayload($listing, 1);
    $this->postJson('/api/v1/bookings', $tooSoon, [
        'Idempotency-Key' => 'booking-create-010',
    ])->assertConflict();
});

it('requires a seeker role and a valid idempotency header', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->event()->create();

    $this->actingAs($owner)
        ->postJson('/api/v1/bookings', bookingRequestPayload($listing), [
            'Idempotency-Key' => 'booking-create-011',
        ])
        ->assertForbidden();

    $seeker = User::factory()->create(['role' => 'seeker']);
    $this->actingAs($seeker)
        ->postJson('/api/v1/bookings', bookingRequestPayload($listing))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('idempotency_key');
});

it('shows bookings only to their seeker, listing owner or administrators', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $outsider = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create(['owner_id' => $owner->id]);
    $booking = Booking::factory()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
    ]);

    $this->actingAs($seeker)->getJson("/api/v1/bookings/{$booking->id}")->assertOk();
    $this->actingAs($owner)->getJson("/api/v1/bookings/{$booking->id}")->assertOk();
    $this->actingAs($outsider)->getJson("/api/v1/bookings/{$booking->id}")->assertForbidden();
});

it('exposes only blocked date ranges from the public availability endpoint', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create();
    $payload = bookingRequestPayload($listing);
    $this->actingAs($seeker)->postJson('/api/v1/bookings', $payload, [
        'Idempotency-Key' => 'booking-create-012',
    ])->assertCreated();

    $this->getJson('/api/v1/listings/'.$listing->id.'/availability?start_at='.$payload['start_at'].'&end_at='.$payload['end_at'])
        ->assertOk()
        ->assertJsonPath('data.available', false)
        ->assertJsonPath('data.blocked_ranges.0.start_at', $payload['start_at'])
        ->assertJsonPath('data.blocked_ranges.0.end_at', $payload['end_at']);
});
