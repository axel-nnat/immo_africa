<?php

declare(strict_types=1);

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use App\Notifications\BookingReviewReminderNotification;
use App\Services\Bookings\BookingQrTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('issues a signed QR for an accepted booking and lets its owner verify it', function () {
    config(['bookings.qr_key' => 'test-only-booking-qr-secret']);
    $owner = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create(['owner_id' => $owner->id]);
    $booking = Booking::factory()->accepted()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'reference' => 'IA-QR-TEST-0001',
    ]);

    $voucher = $this->actingAs($seeker)
        ->getJson("/api/v1/bookings/{$booking->id}/qr-code")
        ->assertOk()
        ->assertJsonPath('data.reference', $booking->reference)
        ->json('data');

    expect($voucher['qr_svg'])->toContain('<svg');
    $this->actingAs($owner)
        ->postJson('/api/v1/bookings/verify-qr', ['token' => $voucher['token']])
        ->assertOk()
        ->assertJsonPath('data.reference', $booking->reference);
});

it('rejects forged QR tokens and prevents a non-owner from verifying one', function () {
    config(['bookings.qr_key' => 'test-only-booking-qr-secret']);
    $owner = User::factory()->create(['role' => 'owner']);
    $outsider = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create(['owner_id' => $owner->id]);
    $booking = Booking::factory()->accepted()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'reference' => 'IA-QR-TEST-0002',
    ]);
    $token = app(BookingQrTokenService::class)->issue($booking);

    $this->actingAs($owner)
        ->postJson('/api/v1/bookings/verify-qr', ['token' => $token.'tampered'])
        ->assertUnprocessable();
    $this->actingAs($outsider)
        ->postJson('/api/v1/bookings/verify-qr', ['token' => $token])
        ->assertForbidden();
});

it('allows each booking participant to review the other exactly once after completion', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create(['owner_id' => $owner->id]);
    $booking = Booking::factory()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => BookingStatus::Completed,
        'completed_at' => now()->subDays(2),
    ]);

    $this->actingAs($seeker)
        ->postJson("/api/v1/bookings/{$booking->id}/reviews", ['rating' => 5, 'comment' => 'Très bien'])
        ->assertCreated()
        ->assertJsonPath('data.reviewee_id', $owner->id);
    $this->actingAs($seeker)
        ->postJson("/api/v1/bookings/{$booking->id}/reviews", ['rating' => 4])
        ->assertConflict();
    $this->actingAs($owner)
        ->postJson("/api/v1/bookings/{$booking->id}/reviews", ['rating' => 4])
        ->assertCreated()
        ->assertJsonPath('data.reviewee_id', $seeker->id);

    expect(Review::query()->where('booking_id', $booking->id)->count())->toBe(2)
        ->and($booking->fresh()->mutual_review_completed_at)->not->toBeNull();
});

it('blocks a new booking when the seeker has a completed stay without a review past the deadline', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $pastListing = Listing::factory()->event()->create(['owner_id' => $owner->id]);
    Booking::factory()->create([
        'listing_id' => $pastListing->id,
        'seeker_id' => $seeker->id,
        'status' => BookingStatus::Completed,
        'completed_at' => now()->subDays(8),
    ]);
    $newListing = Listing::factory()->event()->create();
    $timezone = config('bookings.timezone', 'Africa/Douala');

    $this->actingAs($seeker)->postJson('/api/v1/bookings', [
        'listing_id' => $newListing->id,
        'start_at' => now($timezone)->addDays(3)->toDateString(),
        'end_at' => now($timezone)->addDays(5)->toDateString(),
        'guests_count' => 2,
    ], ['Idempotency-Key' => 'review-overdue-booking-request'])->assertConflict();
});

it('sends at most one SMS reminder per participant at each review milestone', function () {
    Notification::fake();
    $owner = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->event()->create(['owner_id' => $owner->id]);
    $booking = Booking::factory()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => BookingStatus::Completed,
        'completed_at' => now()->subDays(4),
        'reference' => 'IA-REVIEW-TEST-0001',
    ]);

    $this->artisan('bookings:review-reminders')->assertSuccessful();
    $this->artisan('bookings:review-reminders')->assertSuccessful();

    Notification::assertSentTo($owner, BookingReviewReminderNotification::class, 2);
    Notification::assertSentTo($seeker, BookingReviewReminderNotification::class, 2);
    expect(DB::table('booking_review_reminders')->where('booking_id', $booking->id)->count())->toBe(4);
});

it('completes only accepted bookings whose checkout date and local completion time have passed', function () {
    config(['bookings.completion_local_time' => '12:00', 'bookings.timezone' => 'Africa/Douala']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->event()->create(['owner_id' => $owner->id]);
    $past = Booking::factory()->accepted()->create([
        'listing_id' => $listing->id,
        'end_at' => now('Africa/Douala')->subDay()->startOfDay(),
    ]);
    $future = Booking::factory()->accepted()->create([
        'listing_id' => $listing->id,
        'end_at' => now('Africa/Douala')->addDay()->startOfDay(),
    ]);

    $this->artisan('bookings:complete')->assertSuccessful();

    expect($past->fresh()->status)->toBe(BookingStatus::Completed)
        ->and($past->fresh()->completed_at)->not->toBeNull()
        ->and($future->fresh()->status)->toBe(BookingStatus::Accepted);
});
