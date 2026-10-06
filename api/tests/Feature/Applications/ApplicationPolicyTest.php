<?php

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets the owner decide only once the application is forwarded', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::UnderReview,
        'is_diaspora' => false,
        'documents' => ['id_document' => 'x', 'income_proof' => 'y'],
    ]);

    expect($owner->can('decide', $application))->toBeFalse();

    $application->update(['status' => ApplicationStatus::ForwardedToOwner]);
    $application->refresh();

    expect($owner->can('decide', $application))->toBeTrue();
});

it('never lets the seeker decide on their own application', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::ForwardedToOwner,
        'is_diaspora' => false,
        'documents' => ['id_document' => 'x', 'income_proof' => 'y'],
    ]);

    expect($seeker->can('decide', $application))->toBeFalse();
});

it('stops the owner from viewing a draft application', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::Draft,
        'is_diaspora' => false,
        'documents' => ['id_document' => 'x', 'income_proof' => 'y'],
    ]);

    expect($owner->can('view', $application))->toBeFalse();
});

it('lets the seeker withdraw while pending but not after a lease is signed', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::Submitted,
        'is_diaspora' => false,
        'documents' => ['id_document' => 'x', 'income_proof' => 'y'],
    ]);

    expect($seeker->can('withdraw', $application))->toBeTrue();

    $application->update(['status' => ApplicationStatus::LeaseSigned]);
    $application->refresh();

    expect($seeker->can('withdraw', $application))->toBeFalse();
});
