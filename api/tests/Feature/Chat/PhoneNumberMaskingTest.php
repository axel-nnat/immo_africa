<?php

declare(strict_types=1);

use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use App\Services\Chat\PhoneVisibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('never exposes the other participant phone number before revelation', function () {
    $owner = User::factory()->create(['phone' => '+237690000001', 'phone_verified_at' => now()]);
    $seeker = User::factory()->create(['phone' => '+237690000002', 'phone_verified_at' => now()]);
    $listing = Listing::factory()->create();

    $conversation = Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_one_id' => $owner->id,
        'participant_two_id' => $seeker->id,
    ]);

    $response = $this->actingAs($seeker)
        ->getJson("/api/v1/conversations/{$conversation->id}")
        ->assertOk();

    $response->assertJsonPath('other_participant.phone', null);
    $response->assertJsonPath('phone_numbers_visible', false);

    // Ceinture et bretelles : même la valeur brute ne doit apparaître nulle
    // part dans le corps de la réponse (pas seulement au chemin attendu).
    expect($response->getContent())->not->toContain('+237690000001');
});

it('reveals phone numbers to both participants once the conversation is marked revealed', function () {
    $owner = User::factory()->create(['phone' => '+237690000001', 'phone_verified_at' => now()]);
    $seeker = User::factory()->create(['phone' => '+237690000002', 'phone_verified_at' => now()]);
    $listing = Listing::factory()->create();

    $conversation = Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_one_id' => $owner->id,
        'participant_two_id' => $seeker->id,
    ]);

    app(PhoneVisibilityService::class)->revealForConversation($conversation);

    $this->actingAs($seeker)
        ->getJson("/api/v1/conversations/{$conversation->id}")
        ->assertOk()
        ->assertJsonPath('other_participant.phone', $owner->phone);

    $this->actingAs($owner)
        ->getJson("/api/v1/conversations/{$conversation->id}")
        ->assertOk()
        ->assertJsonPath('other_participant.phone', $seeker->phone);
});

it('automatically reveals phone numbers when a matching booking is confirmed', function () {
    $owner = User::factory()->create(['phone_verified_at' => now()]);
    $seeker = User::factory()->create(['phone_verified_at' => now()]);
    $listing = Listing::factory()->create();

    $conversation = Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_one_id' => $owner->id,
        'participant_two_id' => $seeker->id,
    ]);

    $booking = Booking::factory()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => Booking::STATUS_REQUESTED,
    ]);

    expect($conversation->fresh()->phone_numbers_revealed_at)->toBeNull();

    $booking->update(['status' => Booking::STATUS_ACCEPTED]);

    expect($conversation->fresh()->phone_numbers_revealed_at)->not->toBeNull();
});

it('does not reveal phone numbers for a booking status change that is not confirmed', function () {
    $listing = Listing::factory()->create();
    $seeker = User::factory()->create();

    $conversation = Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_two_id' => $seeker->id,
    ]);

    $booking = Booking::factory()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => Booking::STATUS_REQUESTED,
    ]);

    $booking->update(['status' => 'cancelled']);

    expect($conversation->fresh()->phone_numbers_revealed_at)->toBeNull();
});

it('does not leak into an unrelated conversation about a different listing', function () {
    $seeker = User::factory()->create();
    $bookedListing = Listing::factory()->create();
    $unrelatedListing = Listing::factory()->create();

    $unrelatedConversation = Conversation::factory()->create([
        'listing_id' => $unrelatedListing->id,
        'participant_two_id' => $seeker->id,
    ]);

    $booking = Booking::factory()->create([
        'listing_id' => $bookedListing->id,
        'seeker_id' => $seeker->id,
        'status' => Booking::STATUS_REQUESTED,
    ]);

    $booking->update(['status' => Booking::STATUS_ACCEPTED]);

    expect($unrelatedConversation->fresh()->phone_numbers_revealed_at)->toBeNull();
});

it('does not leak into a conversation about the same listing with a different seeker', function () {
    $listing = Listing::factory()->create();
    $confirmedSeeker = User::factory()->create();
    $otherSeeker = User::factory()->create();

    $otherConversation = Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_two_id' => $otherSeeker->id,
    ]);

    $booking = Booking::factory()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $confirmedSeeker->id,
        'status' => Booking::STATUS_REQUESTED,
    ]);

    $booking->update(['status' => Booking::STATUS_ACCEPTED]);

    expect($otherConversation->fresh()->phone_numbers_revealed_at)->toBeNull();
});
