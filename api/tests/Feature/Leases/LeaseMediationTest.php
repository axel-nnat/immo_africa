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
use App\Models\Payment;
use App\Models\RentPayment;
use App\Models\User;
use App\Notifications\DisputeStatusChangedNotification;
use App\Services\Leases\LeaseTerminationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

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
    $this->actingAs($mediator)
        ->getJson("/api/v1/disputes/{$dispute->id}")
        ->assertJsonPath('refund_amount', 200000)
        ->assertJsonPath('retained_amount', 100000);

    $this->actingAs($lease->landlord)
        ->postJson("/api/v1/lease-terminations/{$termination->id}/return-deposit")
        ->assertOk()
        ->assertJsonPath('data.deposit_return_status', 'returned');

    Notification::assertSentTo($lease->tenant, DisputeStatusChangedNotification::class);
});

it('permet a une partie de televerser une preuve de reservation sans exposer son chemin', function () {
    Storage::fake('local');
    $owner = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->create(['owner_id' => $owner->id]);
    $booking = Booking::factory()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
    ]);
    $photo = UploadedFile::fake()->image('preuve.jpg', 100, 100);

    $response = $this->actingAs($seeker)->post(
        "/api/v1/bookings/{$booking->id}/disputes/evidence",
        ['photo' => $photo],
    );

    $response->assertCreated()
        ->assertJsonPath('data.original_name', 'preuve.jpg')
        ->assertJsonMissingPath('data.storage_key');
    $evidenceId = $response->json('data.id');
    $booking = $booking->fresh();
    expect($booking->dispute_evidence_photos[0]['id'])->toBe($evidenceId);
    Storage::disk('local')->assertExists($booking->dispute_evidence_photos[0]['storage_key']);

    $this->actingAs(User::factory()->create(['role' => 'mediator']))
        ->post("/api/v1/bookings/{$booking->id}/disputes/evidence", ['photo' => UploadedFile::fake()->image('other.jpg')])
        ->assertForbidden();
    $this->actingAs(User::factory()->create(['role' => 'seeker']))
        ->post("/api/v1/bookings/{$booking->id}/disputes/evidence", ['photo' => UploadedFile::fake()->image('other.jpg')])
        ->assertForbidden();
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
    $booking = Booking::factory()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
        'dispute_evidence_photos' => [['url' => 'https://example.test/booking-evidence.jpg']],
    ]);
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

it('retourne au mediateur les messages paiements et photos reels dune reservation', function () {
    Notification::fake();
    Storage::fake('local');
    $owner = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->create(['owner_id' => $owner->id]);
    $booking = Booking::factory()->create([
        'listing_id' => $listing->id,
        'seeker_id' => $seeker->id,
    ]);
    $upload = $this->actingAs($seeker)->post(
        "/api/v1/bookings/{$booking->id}/disputes/evidence",
        ['photo' => UploadedFile::fake()->image('booking-evidence.jpg')],
    );
    $upload->assertCreated();
    $booking = $booking->fresh();
    $conversation = Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_one_id' => min($seeker->id, $owner->id),
        'participant_two_id' => max($seeker->id, $owner->id),
    ]);
    Message::factory()->create([
        'conversation_id' => $conversation->id,
        'sender_id' => $seeker->id,
        'content' => 'Preuve de réservation',
    ]);
    Payment::create([
        'payer_id' => $seeker->id,
        'payable_type' => $booking->getMorphClass(),
        'payable_id' => $booking->id,
        'type' => 'other',
        'amount' => 125000,
        'provider' => 'manual',
        'status' => 'completed',
    ]);

    $this->actingAs($seeker)->postJson(
        "/api/v1/bookings/{$booking->id}/disputes",
        ['reason' => 'Litige de réservation avec éléments de preuve.'],
    );
    $dispute = Dispute::firstOrFail();
    $mediator = User::factory()->create(['role' => 'mediator']);

    $this->actingAs($mediator)->getJson("/api/v1/disputes/{$dispute->id}")
        ->assertOk()
        ->assertJsonPath('case_data.move_out_photos.0.original_name', 'booking-evidence.jpg')
        ->assertJsonMissingPath('case_data.move_out_photos.0.storage_key')
        ->assertJsonPath('case_data.messages.0.content', 'Preuve de réservation')
        ->assertJsonPath('case_data.payments.0.amount', 125000);

    Notification::assertSentTo($owner, DisputeStatusChangedNotification::class);
    Notification::assertSentTo($seeker, DisputeStatusChangedNotification::class);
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

it('refuse un montant retenu superieur a la caution et accepte le montant egal', function () {
    $lease = makeMediationLease();
    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);
    app(LeaseTerminationService::class)->recordMoveOutInspection($termination, [['url' => 'https://example.test/photo.jpg']]);
    $this->actingAs($lease->tenant)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Montant retenu a verifier par le mediateur.'],
    );
    $dispute = Dispute::firstOrFail();
    $mediator = User::factory()->create(['role' => 'mediator']);

    $this->actingAs($mediator)
        ->postJson("/api/v1/disputes/{$dispute->id}/status", [
            'status' => 'in_progress',
        ])
        ->assertOk();
    $this->actingAs($mediator)
        ->postJson("/api/v1/disputes/{$dispute->id}/status", [
            'status' => 'resolved',
            'resolution_outcome' => 'landlord',
            'retained_amount' => 300001,
        ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('retained_amount');

    $this->actingAs($mediator)
        ->postJson("/api/v1/disputes/{$dispute->id}/status", [
            'status' => 'resolved',
            'resolution_outcome' => 'landlord',
            'retained_amount' => 300000,
        ])
        ->assertOk()
        ->assertJsonPath('data.retained_amount', 300000);
});

it('garde la caution bloquee et le mediateur en lecture seule apres escalade', function () {
    Carbon::setTestNow('2026-11-04 10:00:00');
    $lease = makeMediationLease();
    $service = app(LeaseTerminationService::class);
    $termination = $service->giveNotice($lease, TerminationInitiator::Tenant);
    $service->recordMoveOutInspection($termination, [['url' => 'https://example.test/photo.jpg']]);
    $this->actingAs($lease->tenant)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Escalade et suspension du délai.'],
    );
    $dispute = Dispute::firstOrFail();
    $dispute->update(['escalation_due_at' => now()->subMinute()]);
    $this->artisan('disputes:escalate-overdue')->assertExitCode(0);
    $mediator = User::factory()->create(['role' => 'mediator']);

    $this->actingAs($mediator)
        ->postJson("/api/v1/lease-terminations/{$termination->id}/return-deposit")
        ->assertForbidden();
    $this->actingAs($mediator)
        ->postJson("/api/v1/disputes/{$dispute->id}/status", ['status' => 'resolved'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('resolution_outcome');
    Carbon::setTestNow();
});

it('notifie les parties a chaque changement detat du litige', function () {
    Notification::fake();
    $lease = makeMediationLease();
    $termination = app(LeaseTerminationService::class)->giveNotice($lease, TerminationInitiator::Tenant);

    $this->actingAs($lease->tenant)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Notifications de chaque état du litige.'],
    );
    $dispute = Dispute::firstOrFail();
    $mediator = User::factory()->create(['role' => 'mediator']);
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$dispute->id}/status", ['status' => 'in_progress']);
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$dispute->id}/status", ['status' => 'escalated']);
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$dispute->id}/status", [
        'status' => 'resolved',
        'resolution_outcome' => 'shared',
        'retained_amount' => 0,
    ]);

    Notification::assertSentTo($lease->tenant, DisputeStatusChangedNotification::class, 4);
    Notification::assertSentTo($lease->landlord, DisputeStatusChangedNotification::class, 4);
});

it('cumule la suspension du délai pour deux litiges successifs', function () {
    Carbon::setTestNow('2026-11-04 10:00:00');
    $lease = makeMediationLease();
    $service = app(LeaseTerminationService::class);
    $termination = $service->giveNotice($lease, TerminationInitiator::Tenant);
    $service->recordMoveOutInspection($termination, [['url' => 'https://example.test/photo.jpg']]);
    $mediator = User::factory()->create(['role' => 'mediator']);

    Carbon::setTestNow('2026-11-05 10:00:00');
    $this->actingAs($lease->tenant)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Premier litige successif.'],
    );
    $first = Dispute::firstOrFail();
    Carbon::setTestNow('2026-11-07 10:00:00');
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$first->id}/status", ['status' => 'in_progress']);
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$first->id}/status", [
        'status' => 'resolved',
        'resolution_outcome' => 'tenant',
        'retained_amount' => 0,
    ]);

    Carbon::setTestNow('2026-11-08 10:00:00');
    $this->actingAs($lease->landlord)->postJson(
        "/api/v1/lease-terminations/{$termination->id}/dispute",
        ['reason' => 'Deuxieme litige successif.'],
    );
    $second = Dispute::latest('id')->firstOrFail();
    Carbon::setTestNow('2026-11-10 10:00:00');
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$second->id}/status", ['status' => 'in_progress']);
    $this->actingAs($mediator)->postJson("/api/v1/disputes/{$second->id}/status", [
        'status' => 'resolved',
        'resolution_outcome' => 'landlord',
        'retained_amount' => 0,
    ]);

    expect($termination->fresh()->depositDeadlineAt()->toDateString())->toBe('2026-11-15');
    Carbon::setTestNow();
});
