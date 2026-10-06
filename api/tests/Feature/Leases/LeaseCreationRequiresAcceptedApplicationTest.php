<?php

use App\Enums\ApplicationStatus;
use App\Exceptions\LeaseCreationNotAllowedException;
use App\Models\Application;
use App\Models\Listing;
use App\Models\User;
use App\Services\Leases\LeaseCreationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeLeaseTestApplication(string $status): Application
{
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
        'price' => 185000,
    ]);

    return Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => $status,
        'is_diaspora' => false,
        'documents' => ['id_document' => 'x', 'income_proof' => 'y'],
        'security_deposit_months' => 2,
    ]);
}

it('refuses to create a lease from a non-accepted application', function (string $status) {
    $application = makeLeaseTestApplication($status);

    expect(fn () => app(LeaseCreationService::class)->createFromAcceptedApplication($application))
        ->toThrow(LeaseCreationNotAllowedException::class);
})->with(['draft', 'submitted', 'under_review', 'forwarded_to_owner', 'rejected']);

it('creates a lease and advances the application to lease_signed', function () {
    $application = makeLeaseTestApplication('accepted');

    $lease = app(LeaseCreationService::class)->createFromAcceptedApplication($application);

    expect($lease->exists)->toBeTrue()
        ->and($lease->monthly_rent)->toBe(185000)
        ->and($lease->deposit_amount)->toBe(370000) // 2 mois x 185 000
        ->and($lease->tenant_id)->toBe($application->seeker_id)
        ->and($lease->landlord_id)->toBe($application->listing->owner_id)
        ->and($lease->pdf_path)->not->toBeNull()
        ->and($application->fresh()->status)->toBe(ApplicationStatus::LeaseSigned)
        ->and($application->fresh()->lease_pdf_path)->toBe($lease->pdf_path);
});

it('defaults the deposit to one month of rent when security_deposit_months is undetermined (diaspora)', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
        'price' => 200000,
    ]);

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => 'accepted',
        'is_diaspora' => true,
        'documents' => ['id_document' => 'x', 'income_proof' => 'y'],
        'guarantor_info' => ['full_name' => 'G', 'phone' => '+237600000001'],
        'security_deposit_months' => null, // "à déterminer"
    ]);

    $lease = app(LeaseCreationService::class)->createFromAcceptedApplication($application);

    expect($lease->deposit_amount)->toBe(200000);
});

it('cannot create a second lease once the application has already moved to lease_signed', function () {
    $application = makeLeaseTestApplication('accepted');
    app(LeaseCreationService::class)->createFromAcceptedApplication($application);

    expect(fn () => app(LeaseCreationService::class)->createFromAcceptedApplication($application->fresh()))
        ->toThrow(LeaseCreationNotAllowedException::class);
});
