<?php

use App\Enums\DisputeStatus;
use App\Enums\TerminationInitiator;
use App\Models\Application;
use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\Lease;
use App\Models\Listing;
use App\Models\Message;
use App\Models\RentPayment;
use App\Models\User;
use App\Notifications\DisputeStatusChangedNotification;
use App\Services\Leases\LeaseTerminationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
        ->postJson("/api/v1/disputes/{$dispute->id}/status", [
            'status' => 'resolved',
            'resolution_outcome' => 'shared',
            'retained_amount' => 100000,
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'resolved');

    $this->actingAs($lease->landlord)
        ->postJson("/api/v1/lease-terminations/{$termination->id}/return-deposit")
        ->assertOk()
        ->assertJsonPath('data.deposit_return_status', 'returned');

    Notification::assertSentTo($lease->tenant, DisputeStatusChangedNotification::class);
});

it('retourne au mediateur les messages paiements et photos reels du dossier', function () {
    $lease = makeMediationLease();
    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);
    app(LeaseTerminationService::class)->recordMoveOutInspection(
        $termination,
        [['url' => 'https://example.test/move-out.jpg']],
    );
    $conversation = Conversation::factory()->create([
        'listing_id' => $lease->listing_id,
        'participant_one_id' => min($lease->tenant_id, $lease->landlord_id),
        'participant_two_id' => max($lease->tenant_id, $lease->landlord_id),
    ]);
    Message::factory()->create([
        'conversation_id' => $conversation->id,
        'sender_id' => $lease->tenant_id,
        'content' => 'Message de preuve pour le litige',
    ]);
    RentPayment::factory()->create([
        'lease_id' => $lease->id,
        'rent_amount' => 250000,
    ]);

    $this->actingAs($lease->tenant)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Un motif suffisamment long pour consulter le dossier.'],
    );
    $dispute = Dispute::firstOrFail();
    $mediator = User::factory()->create(['role' => 'mediator']);

    $response = $this->actingAs($mediator)->getJson("/api/v1/disputes/{$dispute->id}");

    $response->assertOk()
        ->assertJsonPath('case_data.move_out_photos.0.url', 'https://example.test/move-out.jpg')
        ->assertJsonPath('case_data.messages.0.content', 'Message de preuve pour le litige')
        ->assertJsonPath('case_data.payments.0.rent_amount', 250000);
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
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$dispute->id}/status", [
        'status' => 'resolved',
        'resolution_outcome' => 'tenant',
        'retained_amount' => 0,
    ]);
    $this->actingAs($mediator)
        ->postJson("/api/v1/disputes/{$dispute->id}/status", ['status' => 'in_progress'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('status');
});

it('ouvre un litige de reservation et refuse le double litige ou le tiers', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->create(['owner_id' => $owner->id]);
    $booking = Booking::factory()->create(['listing_id' => $listing->id, 'seeker_id' => $seeker->id]);
    $other = User::factory()->create(['role' => 'seeker']);

    $this->actingAs($seeker)
        ->postJson("/api/v1/bookings/{$booking->id}/disputes", ['reason' => 'Un problème de réservation suffisamment long.'])
        ->assertCreated();

    $this->actingAs($seeker)
        ->postJson("/api/v1/bookings/{$booking->id}/disputes", ['reason' => 'Un second motif de litige suffisamment long.'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('dispute');

    $this->actingAs($other)
        ->postJson("/api/v1/bookings/{$booking->id}/disputes", ['reason' => 'Tentative tierce suffisamment longue.'])
        ->assertForbidden();
});

it('suspend le délai de sept jours pendant le litige puis le reprend', function () {
    Carbon::setTestNow('2026-11-04 10:00:00');
    $lease = makeMediationLease();
    $service = app(LeaseTerminationService::class);
    $termination = $service->giveNotice($lease, TerminationInitiator::Tenant);
    $service->recordMoveOutInspection($termination, [['url' => 'https://example.test/photo.jpg']]);

    Carbon::setTestNow('2026-11-06 10:00:00');
    $this->actingAs($lease->tenant)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Suspension du délai pour vérification.'],
    );
    $dispute = Dispute::firstOrFail();

    Carbon::setTestNow('2026-11-09 10:00:00');
    $mediator = User::factory()->create(['role' => 'mediator']);
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$dispute->id}/status", [
        'status' => 'in_progress',
    ]);
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$dispute->id}/status", [
        'status' => 'resolved',
        'resolution_outcome' => 'tenant',
        'retained_amount' => 0,
    ])->assertOk();

    $termination = $termination->fresh();
    expect($termination->depositDeadlineAt()->toDateString())->toBe('2026-11-14');

    Carbon::setTestNow('2026-11-11 10:00:00');
    expect($service->finalizeReturn($termination)->wasReturnedWithinDeadline())->toBeTrue();
    Carbon::setTestNow();
});

it('escalade automatiquement un litige arrivé à échéance', function () {
    Carbon::setTestNow('2026-11-04 10:00:00');
    $lease = makeMediationLease();
    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);
    $this->actingAs($lease->tenant)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Escalade automatique du dossier.'],
    );
    $dispute = Dispute::firstOrFail();
    $dispute->update(['escalation_due_at' => now()->subHour()]);

    $this->artisan('disputes:escalate-overdue')->assertExitCode(0);

    expect($dispute->fresh()->status)->toBe(DisputeStatus::Escalated);
    Carbon::setTestNow();
});
