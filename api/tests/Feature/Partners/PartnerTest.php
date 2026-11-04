<?php

use App\Models\Booking;
use App\Models\Listing;
use App\Models\Partner;
use App\Models\User;
use App\Notifications\NotificationAuditRegistry;
use App\Notifications\PartnerAssignedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('expose uniquement les champs publics des partenaires actifs', function () {
    $partner = Partner::create([
        'type' => 'bank',
        'name' => 'Banque séquestre Douala',
        'contact_phone' => '+237600000000',
        'contact_email' => 'secret@example.test',
        'coverage_cities' => ['Douala'],
        'status' => 'active',
        'notes' => 'Confidentiel',
    ]);

    $this->actingAs(User::factory()->create(['role' => 'seeker']))
        ->getJson('/api/v1/partners')
        ->assertOk()
        ->assertJsonPath('0.name', $partner->name)
        ->assertJsonMissingPath('0.contact_email')
        ->assertJsonMissingPath('0.notes');
});

it('reserve la gestion et le rattachement aux administrateurs et notifie les parties', function () {
    Notification::fake();
    $admin = User::factory()->create(['role' => 'admin']);
    $owner = User::factory()->create(['role' => 'owner']);
    $seeker = User::factory()->create(['role' => 'seeker']);
    $listing = Listing::factory()->create(['owner_id' => $owner->id]);
    $booking = Booking::factory()->create(['listing_id' => $listing->id, 'seeker_id' => $seeker->id]);

    $partnerResponse = $this->actingAs($admin)->postJson('/api/v1/admin/partners', [
        'type' => 'notary',
        'name' => 'Notaire Douala',
        'coverage_cities' => ['Douala'],
    ])->assertCreated();
    $partnerId = $partnerResponse->json('data.id');

    $this->actingAs($seeker)
        ->postJson('/api/v1/admin/partners/assign', [
            'partner_id' => $partnerId,
            'assignable_type' => 'booking',
            'assignable_id' => $booking->id,
        ])->assertForbidden();

    $this->actingAs($admin)->postJson('/api/v1/admin/partners/assign', [
        'partner_id' => $partnerId,
        'assignable_type' => 'booking',
        'assignable_id' => $booking->id,
    ])->assertCreated();

    Notification::assertSentTo($owner, PartnerAssignedNotification::class);
    Notification::assertSentTo($seeker, PartnerAssignedNotification::class);
    expect(collect(NotificationAuditRegistry::audit())->pluck('class'))
        ->toContain(PartnerAssignedNotification::class);
});

it('refuse un second partenaire bancaire de sequestration', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $first = Partner::create(['type' => 'bank', 'name' => 'Banque A', 'coverage_cities' => ['Douala'], 'status' => 'active']);
    $second = Partner::create(['type' => 'bank', 'name' => 'Banque B', 'coverage_cities' => ['Douala'], 'status' => 'active']);
    $booking = Booking::factory()->create();

    $this->actingAs($admin)->postJson('/api/v1/admin/partners/assign', [
        'partner_id' => $first->id,
        'assignable_type' => 'booking',
        'assignable_id' => $booking->id,
    ])->assertCreated();
    $this->actingAs($admin)->postJson('/api/v1/admin/partners/assign', [
        'partner_id' => $second->id,
        'assignable_type' => 'booking',
        'assignable_id' => $booking->id,
    ])->assertStatus(422)->assertJsonPath('error.code', 'ESCROW_PARTNER_ALREADY_CONFIGURED');
});
