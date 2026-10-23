<?php

declare(strict_types=1);

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use App\Services\Chat\PhoneVisibilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('reports phone numbers as not visible by default', function () {
    $conversation = Conversation::factory()->create();

    expect(app(PhoneVisibilityService::class)->phoneNumbersVisible($conversation))->toBeFalse();
});

it('marks a conversation as revealed', function () {
    $conversation = Conversation::factory()->create();

    app(PhoneVisibilityService::class)->revealForConversation($conversation);

    expect(app(PhoneVisibilityService::class)->phoneNumbersVisible($conversation->fresh()))->toBeTrue();
});

it('does not move the reveal timestamp forward on a second call', function () {
    $conversation = Conversation::factory()->create();
    $service = app(PhoneVisibilityService::class);

    $service->revealForConversation($conversation);
    $firstTimestamp = $conversation->fresh()->phone_numbers_revealed_at;

    $this->travel(1)->hours();
    $service->revealForConversation($conversation->fresh());

    expect($conversation->fresh()->phone_numbers_revealed_at->eq($firstTimestamp))->toBeTrue();
});

it('bulk-reveals only conversations matching the given listing and seeker', function () {
    $listing = Listing::factory()->create();
    $seeker = User::factory()->create();
    $otherSeeker = User::factory()->create();

    $matching = Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_two_id' => $seeker->id,
    ]);
    $wrongSeeker = Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_two_id' => $otherSeeker->id,
    ]);

    app(PhoneVisibilityService::class)->revealForListingAndSeeker($listing->id, $seeker->id);

    expect($matching->fresh()->phone_numbers_revealed_at)->not->toBeNull()
        ->and($wrongSeeker->fresh()->phone_numbers_revealed_at)->toBeNull();
});
