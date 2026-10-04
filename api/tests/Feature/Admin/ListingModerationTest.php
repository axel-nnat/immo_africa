<?php

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\ListingModerationDecisionNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('allows an administrator to approve a listing and records the decision', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $listing = Listing::factory()->create([
        'status' => ListingStatus::PendingModeration,
        'landmark' => 'Près du marché',
    ]);
    Notification::fake();
    Sanctum::actingAs($admin);

    $response = $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/approve");

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.status', ListingStatus::Published->value);

    expect($listing->fresh()->published_at)->not->toBeNull()
        ->and($listing->fresh()->owner->land_title_verified)->toBeFalse();

    $log = DB::table('admin_logs')
        ->where('admin_id', $admin->id)
        ->where('action', 'listing.moderation.approve')
        ->first();

    expect($log)->not->toBeNull()
        ->and(json_decode($log->metadata, true))->toMatchArray([
            'status_before' => ListingStatus::PendingModeration->value,
            'status_after' => ListingStatus::Published->value,
            'reason_code' => null,
            'message' => null,
        ]);

    Notification::assertSentTo($listing->owner, ListingModerationDecisionNotification::class);
});

it('lists and returns only listings awaiting moderation', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $pending = Listing::factory()->create([
        'status' => ListingStatus::PendingModeration,
        'moderation_submitted_at' => now()->subMinutes(90),
    ]);
    Listing::factory()->draft()->create();
    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/admin/moderation/listings')
        ->assertOk()
        ->assertJsonCount(1, 'data.data')
        ->assertJsonPath('data.data.0.id', $pending->id)
        ->assertJsonPath('data.data.0.sla.state', 'warning')
        ->assertJsonPath('data.data.0.flags.0.code', 'few_photos');

    $this->getJson("/api/v1/admin/moderation/listings/{$pending->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $pending->id)
        ->assertJsonPath('data.owner.id', $pending->owner_id)
        ->assertJsonPath('data.sla.state', 'warning')
        ->assertJsonPath('data.flags.0.code', 'few_photos');
});

it('rejects a listing with a reason and message in the audit log', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $listing = Listing::factory()->create(['status' => ListingStatus::PendingModeration]);
    Sanctum::actingAs($admin);

    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/reject", [
        'reason_code' => 'title_unverifiable',
        'message' => 'Veuillez fournir un justificatif de propriété.',
    ])->assertOk()
        ->assertJsonPath('data.status', ListingStatus::Rejected->value)
        ->assertJsonPath('data.moderation_reason_code', 'title_unverifiable')
        ->assertJsonPath('data.moderation_message', 'Veuillez fournir un justificatif de propriété.');

    $this->assertDatabaseHas('admin_logs', [
        'admin_id' => $admin->id,
        'action' => 'listing.moderation.reject',
        'subject_type' => Listing::class,
        'subject_id' => $listing->id,
    ]);

    $metadata = DB::table('admin_logs')
        ->where('action', 'listing.moderation.reject')
        ->where('subject_id', $listing->id)
        ->value('metadata');
    expect(json_decode($metadata, true))->toMatchArray([
        'status_before' => ListingStatus::PendingModeration->value,
        'status_after' => ListingStatus::Rejected->value,
        'reason_code' => 'title_unverifiable',
        'message' => 'Veuillez fournir un justificatif de propriété.',
    ]);
});

it('returns a listing requiring correction to draft and records the message', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $listing = Listing::factory()->create(['status' => ListingStatus::PendingModeration]);
    Sanctum::actingAs($admin);

    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/request-correction", [
        'message' => 'Ajoutez le nombre de chambres dans la description.',
    ])->assertOk()
        ->assertJsonPath('data.status', ListingStatus::Draft->value)
        ->assertJsonPath('data.moderation_message', 'Ajoutez le nombre de chambres dans la description.');

    expect($listing->fresh()->moderation_reason_code)->toBeNull();
    $this->assertDatabaseHas('admin_logs', [
        'admin_id' => $admin->id,
        'action' => 'listing.moderation.request_correction',
        'subject_type' => Listing::class,
        'subject_id' => $listing->id,
    ]);
});

it('returns the standard forbidden response to a non-administrator', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create(['status' => ListingStatus::PendingModeration]);
    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/approve")
        ->assertForbidden()
        ->assertExactJson([
            'success' => false,
            'message' => 'Action non autorisée.',
            'data' => null,
            'errors' => null,
        ]);
});

it('checks administrator access before validating moderation decision input', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create(['status' => ListingStatus::PendingModeration]);
    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/reject", [])
        ->assertForbidden()
        ->assertJsonPath('success', false)
        ->assertJsonPath('errors', null);
});

it('returns conflict when an administrator tries to process an already published listing', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $listing = Listing::factory()->create(['status' => ListingStatus::Published]);
    Sanctum::actingAs($admin);

    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/approve")
        ->assertStatus(409)
        ->assertJsonPath('success', false)
        ->assertJsonPath('data', null);

    $this->assertDatabaseMissing('admin_logs', [
        'action' => 'listing.moderation.approve',
        'subject_id' => $listing->id,
    ]);
});

it('rejects every moderation decision when the listing is not pending', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $listing = Listing::factory()->create(['status' => ListingStatus::Published]);
    Sanctum::actingAs($admin);
    Notification::fake();

    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/reject", [
        'reason_code' => 'title_unverifiable',
        'message' => 'Le titre de propriété ne peut pas être vérifié.',
    ])->assertStatus(409);

    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/request-correction", [
        'message' => 'Veuillez ajouter une information manquante.',
    ])->assertStatus(409);

    $this->assertDatabaseMissing('admin_logs', [
        'subject_type' => Listing::class,
        'subject_id' => $listing->id,
    ]);
});

it('returns a published listing to moderation when its owner changes material content', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->create([
        'status' => ListingStatus::Published,
        'price' => 85000,
        'sla_warning_sent_at' => now()->subMinutes(5),
        'sla_breach_sent_at' => now()->subMinutes(2),
    ]);
    Sanctum::actingAs($owner);

    $this->putJson("/api/v1/listings/{$listing->id}", [
        'price' => 92000,
        'property_type' => 'villa',
    ])
        ->assertOk()
        ->assertJsonPath('data.status', ListingStatus::PendingModeration->value)
        ->assertJsonPath('data.price', 92000)
        ->assertJsonPath('data.property_type', 'villa');

    expect($listing->fresh()->moderation_submitted_at)->not->toBeNull()
        ->and($listing->fresh()->sla_warning_sent_at)->toBeNull()
        ->and($listing->fresh()->sla_breach_sent_at)->toBeNull();
});

it('blocks approval for either pending or processing photo/video', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $listing = Listing::factory()->create([
        'status' => ListingStatus::PendingModeration,
        'photo_urls' => [['id' => 'photo', 'status' => 'processing']],
    ]);
    Sanctum::actingAs($admin);

    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/approve")
        ->assertStatus(409)
        ->assertJsonPath('errors.code', 'media_processing');

    $listing->update([
        'photo_urls' => [],
        'video_processing_status' => 'pending',
    ]);
    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/approve")
        ->assertStatus(409)
        ->assertJsonPath('errors.code', 'media_processing');
});

it('declares both critical notification channels and keeps the SMS within one segment', function () {
    $notification = new ListingModerationDecisionNotification(
        7,
        'Appartement à Douala',
        'rejected',
        'Veuillez ajouter un justificatif.',
    );

    expect($notification->via(User::factory()->make()))
        ->toBe([SmsChannel::class, PushChannel::class])
        ->and(mb_strlen($notification->toSms(User::factory()->make())))->toBeLessThanOrEqual(160);
});

it('exposes internal moderation data only to the owner or an administrator', function (): void {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->for($owner, 'owner')->create([
        'status' => ListingStatus::Published,
        'risk_score' => 55,
        'moderation_submitted_at' => now()->subHour(),
        'moderation_decided_at' => now()->subMinutes(30),
        'moderation_reason_code' => 'title_unverifiable',
        'moderation_message' => 'Ajoutez un justificatif.',
    ]);
    $internalFields = [
        'risk_score',
        'moderation_submitted_at',
        'moderation_decided_at',
        'moderation_reason_code',
        'moderation_message',
    ];

    $visitorResponse = $this->getJson("/api/v1/listings/{$listing->id}")->assertOk();
    foreach ($internalFields as $field) {
        $visitorResponse->assertJsonMissingPath("data.{$field}");
    }

    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));
    $thirdPartyResponse = $this->getJson("/api/v1/listings/{$listing->id}")->assertOk();
    foreach ($internalFields as $field) {
        $thirdPartyResponse->assertJsonMissingPath("data.{$field}");
    }

    Sanctum::actingAs($owner);
    $ownerResponse = $this->getJson("/api/v1/listings/{$listing->id}")->assertOk();
    $ownerResponse->assertJsonMissingPath('data.risk_score')
        ->assertJsonMissingPath('data.moderation_submitted_at')
        ->assertJsonMissingPath('data.moderation_decided_at')
        ->assertJsonPath('data.moderation_reason_code', 'title_unverifiable')
        ->assertJsonPath('data.moderation_message', 'Ajoutez un justificatif.');

    Sanctum::actingAs(User::factory()->create(['role' => 'admin']));
    $adminResponse = $this->getJson("/api/v1/listings/{$listing->id}")->assertOk();
    $adminResponse->assertJsonPath('data.risk_score', 55)
        ->assertJsonPath('data.moderation_reason_code', 'title_unverifiable')
        ->assertJsonPath('data.moderation_message', 'Ajoutez un justificatif.');
});

it('blocks approval during pending media processing but allows a permanent media failure', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $listing = Listing::factory()->create([
        'status' => ListingStatus::PendingModeration,
        'photo_urls' => [
            ['id' => 'pending-photo', 'status' => 'pending'],
            ['id' => 'failed-photo', 'status' => 'failed'],
        ],
        'video_processing_status' => 'processing',
    ]);
    Notification::fake();
    Sanctum::actingAs($admin);

    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/approve")
        ->assertStatus(409)
        ->assertJsonPath('errors.code', 'media_processing');

    $listing->update([
        'photo_urls' => [
            ['id' => 'pending-photo', 'status' => 'processed'],
            ['id' => 'failed-photo', 'status' => 'failed'],
        ],
        'video_processing_status' => 'failed',
    ]);

    $this->getJson("/api/v1/admin/moderation/listings/{$listing->id}")
        ->assertOk()
        ->assertJsonPath('data.media.failed_count', 2);

    $this->postJson("/api/v1/admin/moderation/listings/{$listing->id}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', ListingStatus::Published->value);
});
