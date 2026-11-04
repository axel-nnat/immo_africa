<?php

use App\Enums\TerminationInitiator;
use App\Models\Application;
use App\Models\Dispute;
use App\Models\Lease;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\DisputeStatusChangedNotification;
use App\Services\Leases\LeaseTerminationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

function makeMediationLease(): Lease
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

it('ouvre un litige, bloque la restitution et la debloque apres resolution', function () {
    Notification::fake();
    $lease = makeMediationLease();
    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);
    app(LeaseTerminationService::class)->recordMoveOutInspection(
        $termination,
        [['url' => 'https://example.test/photo1.jpg']],
        100000,
        'Mur endommage',
    );

    $response = $this->actingAs($lease->tenant)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Je conteste la deduction appliquee a ma caution.'],
    );

    $response->assertCreated()->assertJsonPath('data.status', 'open');
    $dispute = Dispute::firstOrFail();

    $this->actingAs($lease->landlord)
        ->postJson("/api/v1/lease-terminations/{$termination->id}/return-deposit")
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'DEPOSIT_RETURN_BLOCKED_BY_DISPUTE');

    $this->actingAs(User::factory()->create(['role' => 'mediator']))
        ->postJson("/api/v1/disputes/{$dispute->id}/status", ['status' => 'in_progress'])
        ->assertOk()
        ->assertJsonPath('data.status', 'in_progress');

    $mediator = User::where('role', 'mediator')->firstOrFail();
    $this->actingAs($mediator)
        ->postJson("/api/v1/disputes/{$dispute->id}/status", ['status' => 'resolved'])
        ->assertOk()
        ->assertJsonPath('data.status', 'resolved');

    $this->actingAs($lease->landlord)
        ->postJson("/api/v1/lease-terminations/{$termination->id}/return-deposit")
        ->assertOk()
        ->assertJsonPath('data.deposit_return_status', 'returned');

    Notification::assertSentTo($lease->tenant, DisputeStatusChangedNotification::class);
});

it('refuse a un tiers de voir le dossier et interdit une transition aux parties', function () {
    $lease = makeMediationLease();
    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);
    $response = $this->actingAs($lease->tenant)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Un motif suffisamment long pour le dossier.'],
    );
    $dispute = Dispute::firstOrFail();
    $other = User::factory()->create(['role' => 'seeker']);

    $this->actingAs($other)->getJson("/api/v1/disputes/{$dispute->id}")->assertForbidden();
    $this->actingAs($lease->tenant)
        ->postJson("/api/v1/disputes/{$dispute->id}/status", ['status' => 'in_progress'])
        ->assertForbidden();
    $response->assertCreated();
});

it('refuse une transition interdite apres resolution', function () {
    $lease = makeMediationLease();
    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);
    $this->actingAs($lease->tenant)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Un motif suffisamment long pour le dossier.'],
    );
    $dispute = Dispute::firstOrFail();
    $mediator = User::factory()->create(['role' => 'mediator']);

    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$dispute->id}/status", ['status' => 'in_progress']);
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$dispute->id}/status", ['status' => 'resolved']);
    $this->actingAs($mediator)
        ->postJson("/api/v1/disputes/{$dispute->id}/status", ['status' => 'in_progress'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('status');
});
