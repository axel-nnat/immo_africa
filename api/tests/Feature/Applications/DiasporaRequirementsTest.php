<?php

use App\Enums\ApplicationStatus;
use App\Exceptions\InvalidApplicationTransitionException;
use App\Models\Application;
use App\Models\Listing;
use App\Models\User;
use App\Services\Applications\ApplicationDocumentRequirements;
use App\Services\Applications\ApplicationStateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeListingForApplication(): Listing
{
    $owner = User::factory()->create(['role' => 'owner']);

    return Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);
}

it('does not require a guarantor for a resident applicant', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = makeListingForApplication();

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::Draft,
        'is_diaspora' => false,
        'documents' => [
            'id_document' => 'docs/cni.pdf',
            'income_proof' => 'docs/fiches-paie.pdf',
        ],
        'guarantor_info' => null, // recommandé, pas obligatoire
    ]);

    expect(app(ApplicationDocumentRequirements::class)->isComplete($application))->toBeTrue();
});

it('requires a guarantor for a diaspora applicant', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = makeListingForApplication();

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::Draft,
        'is_diaspora' => true,
        'documents' => [
            'id_document' => 'docs/passeport.pdf',
            'income_proof' => 'docs/releves-bancaires.pdf',
        ],
        'guarantor_info' => null,
    ]);

    $requirements = app(ApplicationDocumentRequirements::class);

    expect($requirements->isComplete($application))->toBeFalse()
        ->and($requirements->validate($application))->toContain('guarantor_info');

    $machine = app(ApplicationStateMachine::class);
    $machine->transition($application, ApplicationStatus::Submitted);
    $machine->transition($application, ApplicationStatus::UnderReview);

    expect(fn () => $machine->transition($application, ApplicationStatus::ForwardedToOwner))
        ->toThrow(InvalidApplicationTransitionException::class);
});

it('accepts a diaspora applicant once a guarantor is provided', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = makeListingForApplication();

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::Draft,
        'is_diaspora' => true,
        'documents' => [
            'id_document' => 'docs/passeport.pdf',
            'income_proof' => 'docs/releves-bancaires.pdf',
        ],
        'guarantor_info' => [
            'full_name' => 'Marie Garant',
            'phone' => '+237677000000',
        ],
    ]);

    expect(app(ApplicationDocumentRequirements::class)->isComplete($application))->toBeTrue();
});

it('leaves security_deposit_months nullable for diaspora ("à déterminer")', function () {
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = makeListingForApplication();

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::Draft,
        'is_diaspora' => true,
        'documents' => ['id_document' => 'x', 'income_proof' => 'y'],
        'guarantor_info' => ['full_name' => 'G', 'phone' => '+237600000001'],
        'security_deposit_months' => null,
    ]);

    expect($application->security_deposit_months)->toBeNull();
});
