<?php

use App\Enums\ApplicationStatus;
use App\Exceptions\InvalidApplicationTransitionException;
use App\Models\Application;
use App\Models\Listing;
use App\Models\User;
use App\Services\Applications\ApplicationStateMachine;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeCompleteApplication(bool $diaspora = false): Application
{
    $seeker = User::factory()->create(['role' => 'seeker']);
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    return Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'status' => ApplicationStatus::Draft,
        'is_diaspora' => $diaspora,
        'documents' => [
            'id_document' => 'docs/cni-test.pdf',
            'income_proof' => 'docs/payslip-test.pdf',
        ],
        'guarantor_info' => $diaspora ? [
            'full_name' => 'Jean Test',
            'phone' => '+237600000000',
        ] : null,
    ]);
}

it('allows draft to submitted', function () {
    $application = makeCompleteApplication();
    $machine = app(ApplicationStateMachine::class);

    $result = $machine->transition($application, ApplicationStatus::Submitted);

    expect($result->status)->toBe(ApplicationStatus::Submitted)
        ->and($result->submitted_at)->not->toBeNull();
});

it('allows submitted to under_review', function () {
    $application = makeCompleteApplication();
    $machine = app(ApplicationStateMachine::class);
    $machine->transition($application, ApplicationStatus::Submitted);

    $result = $machine->transition($application, ApplicationStatus::UnderReview);

    expect($result->status)->toBe(ApplicationStatus::UnderReview);
});

it('allows under_review to forwarded_to_owner when documents are complete', function () {
    $application = makeCompleteApplication();
    $machine = app(ApplicationStateMachine::class);
    $machine->transition($application, ApplicationStatus::Submitted);
    $machine->transition($application, ApplicationStatus::UnderReview);

    $result = $machine->transition($application, ApplicationStatus::ForwardedToOwner);

    expect($result->status)->toBe(ApplicationStatus::ForwardedToOwner);
});

it('refuses under_review to forwarded_to_owner when documents are incomplete', function () {
    $application = makeCompleteApplication();
    $application->update(['documents' => ['id_document' => 'docs/cni-test.pdf']]); // income_proof manquant
    $machine = app(ApplicationStateMachine::class);
    $machine->transition($application, ApplicationStatus::Submitted);
    $machine->transition($application, ApplicationStatus::UnderReview);

    expect(fn () => $machine->transition($application, ApplicationStatus::ForwardedToOwner))
        ->toThrow(InvalidApplicationTransitionException::class);

    expect($application->fresh()->status)->toBe(ApplicationStatus::UnderReview);
});

it('allows forwarded_to_owner to accepted', function () {
    $application = makeCompleteApplication();
    $machine = app(ApplicationStateMachine::class);
    $machine->transition($application, ApplicationStatus::Submitted);
    $machine->transition($application, ApplicationStatus::UnderReview);
    $machine->transition($application, ApplicationStatus::ForwardedToOwner);

    $result = $machine->transition($application, ApplicationStatus::Accepted, ['note' => 'Dossier solide']);

    expect($result->status)->toBe(ApplicationStatus::Accepted)
        ->and($result->owner_decided_at)->not->toBeNull()
        ->and($result->decision_note)->toBe('Dossier solide');
});

it('allows forwarded_to_owner to rejected', function () {
    $application = makeCompleteApplication();
    $machine = app(ApplicationStateMachine::class);
    $machine->transition($application, ApplicationStatus::Submitted);
    $machine->transition($application, ApplicationStatus::UnderReview);
    $machine->transition($application, ApplicationStatus::ForwardedToOwner);

    $result = $machine->transition($application, ApplicationStatus::Rejected, ['note' => 'Revenus insuffisants']);

    expect($result->status)->toBe(ApplicationStatus::Rejected);
});

it('allows accepted to lease_signed', function () {
    $application = makeCompleteApplication();
    $machine = app(ApplicationStateMachine::class);
    $machine->transition($application, ApplicationStatus::Submitted);
    $machine->transition($application, ApplicationStatus::UnderReview);
    $machine->transition($application, ApplicationStatus::ForwardedToOwner);
    $machine->transition($application, ApplicationStatus::Accepted);

    $result = $machine->transition($application, ApplicationStatus::LeaseSigned);

    expect($result->status)->toBe(ApplicationStatus::LeaseSigned);
});

it('allows withdrawal from any pre-decision state', function (string $reachState) {
    $application = makeCompleteApplication();
    $machine = app(ApplicationStateMachine::class);

    $path = match ($reachState) {
        'draft' => [],
        'submitted' => [ApplicationStatus::Submitted],
        'under_review' => [ApplicationStatus::Submitted, ApplicationStatus::UnderReview],
        'forwarded_to_owner' => [ApplicationStatus::Submitted, ApplicationStatus::UnderReview, ApplicationStatus::ForwardedToOwner],
    };

    foreach ($path as $step) {
        $machine->transition($application, $step);
    }

    $result = $machine->transition($application, ApplicationStatus::Withdrawn);

    expect($result->status)->toBe(ApplicationStatus::Withdrawn);
})->with(['draft', 'submitted', 'under_review', 'forwarded_to_owner']);

it('refuses every transition out of a final state', function (string $finalState) {
    $application = makeCompleteApplication();
    $application->update(['status' => $finalState]);
    $application->refresh();
    $machine = app(ApplicationStateMachine::class);

    foreach (ApplicationStatus::cases() as $target) {
        if ($target->value === $finalState) {
            continue;
        }

        expect(fn () => $machine->transition($application, $target))
            ->toThrow(InvalidApplicationTransitionException::class);
    }
})->with(['rejected', 'withdrawn', 'lease_signed']);

it('refuses to skip states, e.g. draft directly to accepted', function () {
    $application = makeCompleteApplication();
    $machine = app(ApplicationStateMachine::class);

    expect(fn () => $machine->transition($application, ApplicationStatus::Accepted))
        ->toThrow(InvalidApplicationTransitionException::class);

    expect($application->fresh()->status)->toBe(ApplicationStatus::Draft);
});
