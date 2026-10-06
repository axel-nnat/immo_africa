<?php

use App\Enums\DepositStatus;
use App\Enums\RentEscrowStatus;
use App\Models\Lease;
use App\Services\Escrow\EscrowService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('starts a lease with both deposit and first rent pending', function () {
    $lease = Lease::factory()->create();

    expect($lease->deposit_status)->toBe(DepositStatus::Pending)
        ->and($lease->first_rent_status)->toBe(RentEscrowStatus::Pending)
        ->and($lease->keys_handed_over_at)->toBeNull();
});

it('holds the deposit once received, and key handover never touches it', function () {
    $lease = Lease::factory()->create();
    $service = app(EscrowService::class);

    $updated = $service->markDepositReceived($lease);

    expect($updated->deposit_status)->toBe(DepositStatus::Held)
        ->and($updated->deposit_received_at)->not->toBeNull();

    $service->confirmKeyHandover($updated);

    expect($updated->fresh()->deposit_status)->toBe(DepositStatus::Held)
        ->and($updated->fresh()->deposit_released_at)->toBeNull();
});

it('never releases the first rent before key handover is confirmed', function () {
    $lease = Lease::factory()->create();
    $service = app(EscrowService::class);

    $withRent = $service->markFirstRentReceived($lease);

    expect($withRent->first_rent_status)->toBe(RentEscrowStatus::Held)
        ->and($withRent->first_rent_released_at)->toBeNull()
        ->and($withRent->fresh()->first_rent_status)->toBe(RentEscrowStatus::Held);
});

it('releases the first rent only once key handover is confirmed', function () {
    $lease = Lease::factory()->create();
    $service = app(EscrowService::class);

    $service->markFirstRentReceived($lease);
    $result = $service->confirmKeyHandover($lease->fresh());

    expect($result->first_rent_status)->toBe(RentEscrowStatus::Released)
        ->and($result->first_rent_released_at)->not->toBeNull()
        ->and($result->keys_handed_over_at)->not->toBeNull();
});

it('does not fabricate a rent release if the key handover happens before rent was ever received', function () {
    $lease = Lease::factory()->create();
    $service = app(EscrowService::class);

    $result = $service->confirmKeyHandover($lease);

    expect($result->first_rent_status)->toBe(RentEscrowStatus::Pending)
        ->and($result->first_rent_released_at)->toBeNull()
        ->and($result->keys_handed_over_at)->not->toBeNull();
});
