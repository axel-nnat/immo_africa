<?php

use App\Enums\BoostOrderStatus;
use App\Enums\BoostPlan;
use App\Events\ListingBoosted;
use App\Models\BoostOrder;
use App\Models\Listing;
use App\Services\Listings\BoostOrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

it('crée une commande en pending avec la durée et le montant du plan choisi', function () {
    $listing = Listing::factory()->create();

    $order = app(BoostOrderService::class)->createOrder($listing, BoostPlan::OneWeek);

    expect($order->status)->toBe(BoostOrderStatus::Pending);
    expect($order->duration_days)->toBe(7);
    expect($order->amount)->toBe(1000);
    expect($order->owner_id)->toBe($listing->owner_id);
});

it('active une commande, met à jour boosted_until sur l\'annonce et déclenche l\'événement', function () {
    Event::fake([ListingBoosted::class]);

    $listing = Listing::factory()->create();
    $order = app(BoostOrderService::class)->createOrder($listing, BoostPlan::ThreeDays);

    $activated = app(BoostOrderService::class)->activate($order);

    expect($activated->status)->toBe(BoostOrderStatus::Active);
    expect($activated->starts_at)->not->toBeNull();
    expect((int) $activated->starts_at->diffInDays($activated->ends_at))->toBe(3);
    expect($listing->fresh()->boosted_until->timestamp)->toBe($activated->ends_at->timestamp);

    Event::assertDispatched(ListingBoosted::class, fn ($e) => $e->boostOrder->is($activated));
});

it('expire les commandes actives dont ends_at est dépassé et nettoie boosted_until', function () {
    $listing = Listing::factory()->create();
    $order = BoostOrder::create([
        'listing_id' => $listing->id,
        'owner_id' => $listing->owner_id,
        'duration_days' => 3,
        'amount' => 500,
        'status' => 'active',
        'starts_at' => now()->subDays(5),
        'ends_at' => now()->subDays(2), // déjà expiré
    ]);
    $listing->update(['boosted_until' => $order->ends_at]);

    $expiredCount = app(BoostOrderService::class)->expireDue();

    expect($expiredCount)->toBe(1);
    expect($order->fresh()->status)->toBe(BoostOrderStatus::Expired);
    expect($listing->fresh()->boosted_until)->toBeNull();
});

it('ne touche pas boosted_until si un boost plus récent a déjà pris sa place', function () {
    $listing = Listing::factory()->create();

    $oldOrder = BoostOrder::create([
        'listing_id' => $listing->id,
        'owner_id' => $listing->owner_id,
        'duration_days' => 3,
        'amount' => 500,
        'status' => 'active',
        'starts_at' => now()->subDays(10),
        'ends_at' => now()->subDays(7), // expiré depuis longtemps
    ]);

    $newEndsAt = now()->addDays(5);
    $listing->update(['boosted_until' => $newEndsAt]); // un boost plus récent est déjà en place

    app(BoostOrderService::class)->expireDue();

    expect($oldOrder->fresh()->status)->toBe(BoostOrderStatus::Expired);
    expect($listing->fresh()->boosted_until->timestamp)->toBe($newEndsAt->timestamp);
});

it('n\'expire pas les commandes déjà pending ou déjà expirées', function () {
    $listing = Listing::factory()->create();
    BoostOrder::create([
        'listing_id' => $listing->id,
        'owner_id' => $listing->owner_id,
        'duration_days' => 3,
        'amount' => 500,
        'status' => 'pending',
        'starts_at' => null,
        'ends_at' => null,
    ]);

    expect(app(BoostOrderService::class)->expireDue())->toBe(0);
});
