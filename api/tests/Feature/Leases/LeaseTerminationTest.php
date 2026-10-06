<?php

use App\Enums\DepositReturnStatus;
use App\Enums\DepositStatus;
use App\Enums\LeaseStatus;
use App\Enums\TerminationInitiator;
use App\Models\Application;
use App\Models\Lease;
use App\Models\Listing;
use App\Models\User;
use App\Services\Leases\LeaseTerminationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeActiveLeaseForTermination(): Lease
{
    $tenant = User::factory()->create(['role' => 'seeker']);
    $landlord = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create([
        'owner_id' => $landlord->id,
        'usage_class' => 'residential',
        'price_period' => 'month',
    ]);

    $application = Application::create([
        'listing_id' => $listing->id,
        'seeker_id' => $tenant->id,
        'status' => 'lease_signed',
        'is_diaspora' => false,
        'documents' => ['id_document' => 'x', 'income_proof' => 'y'],
    ]);

    return Lease::factory()->create([
        'application_id' => $application->id,
        'listing_id' => $listing->id,
        'tenant_id' => $tenant->id,
        'landlord_id' => $landlord->id,
        'deposit_amount' => 300000,
        'tenant_notice_days' => 30,
        'landlord_notice_days' => 90,
        'status' => 'active',
    ]);
}

it('gives the tenant a 30-day notice period (Tome II §3.7)', function () {
    $lease = makeActiveLeaseForTermination();

    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);

    expect($termination->effective_date->toDateString())
        ->toBe($termination->notice_given_at->copy()->addDays(30)->toDateString())
        ->and($lease->fresh()->status)->toBe(LeaseStatus::NoticeGiven);
});

it('gives the landlord a 90-day notice period (Tome II §3.7)', function () {
    $lease = makeActiveLeaseForTermination();

    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Landlord);

    expect($termination->effective_date->toDateString())
        ->toBe($termination->notice_given_at->copy()->addDays(90)->toDateString());
});

it('requires a deduction reason via the API when a deduction amount is claimed', function () {
    $lease = makeActiveLeaseForTermination();
    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);

    $response = $this->actingAs($lease->landlord)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/move-out-inspection",
        [
            'photos' => [['url' => 'https://example.test/photo1.jpg']],
            'deduction_amount' => 50000,
            // deduction_reason volontairement absent
        ]
    );

    $response->assertStatus(422)->assertJsonValidationErrors('deduction_reason');
});

it('accepts a move-out inspection with no deduction and no reason required', function () {
    $lease = makeActiveLeaseForTermination();
    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);

    $response = $this->actingAs($lease->landlord)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/move-out-inspection",
        [
            'photos' => [['url' => 'https://example.test/photo1.jpg']],
        ]
    );

    $response->assertStatus(200)->assertJsonPath('data.deposit_deduction_amount', 0);
});

it('refuses to finalize the deposit return before a move-out inspection exists', function () {
    $lease = makeActiveLeaseForTermination();
    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);

    $response = $this->actingAs($lease->landlord)->postJson("/api/v1/lease-terminations/{$termination->id}/return-deposit");

    $response->assertStatus(422)->assertJsonPath('error.code', 'INSPECTION_REQUIRED');
});

it('returns the deposit and marks the lease terminated once inspected', function () {
    $lease = makeActiveLeaseForTermination();
    $service = app(LeaseTerminationService::class);
    $termination = $service->giveNotice($lease, TerminationInitiator::Tenant);
    $service->recordMoveOutInspection($termination, [['url' => 'https://example.test/photo1.jpg']]);

    $result = $service->finalizeReturn($termination->fresh());

    expect($result->deposit_return_status)->toBe(DepositReturnStatus::Returned)
        ->and($result->deposit_returned_at)->not->toBeNull()
        ->and($result->wasReturnedWithinDeadline())->toBeTrue()
        ->and($lease->fresh()->status)->toBe(LeaseStatus::Terminated)
        ->and($lease->fresh()->deposit_status)->toBe(DepositStatus::Returned);
});

it('flags the return as outside the 7-day deadline when it happens later', function () {
    $lease = makeActiveLeaseForTermination();
    $service = app(LeaseTerminationService::class);
    $termination = $service->giveNotice($lease, TerminationInitiator::Tenant);
    $service->recordMoveOutInspection($termination, [['url' => 'https://example.test/photo1.jpg']]);

    $this->travel(9)->days();

    $result = $service->finalizeReturn($termination->fresh());

    expect($result->wasReturnedWithinDeadline())->toBeFalse();
});

it('lets the tenant dispute a deduction instead of accepting the return', function () {
    $lease = makeActiveLeaseForTermination();
    $service = app(LeaseTerminationService::class);
    $termination = $service->giveNotice($lease, TerminationInitiator::Tenant);
    $service->recordMoveOutInspection($termination, [['url' => 'https://example.test/photo1.jpg']], 100000, 'Mur endommagé');

    $result = $service->markDisputed($termination->fresh());

    expect($result->deposit_return_status)->toBe(DepositReturnStatus::Disputed)
        ->and($lease->fresh()->status)->toBe(LeaseStatus::Disputed);
});
