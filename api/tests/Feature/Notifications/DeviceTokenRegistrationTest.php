<?php

declare(strict_types=1);

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('registers a new device token for the authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/v1/users/me/device-tokens', ['token' => 'fcm-token-abc', 'platform' => 'android'])
        ->assertCreated();

    expect(DeviceToken::where('token', 'fcm-token-abc')->first())
        ->user_id->toBe($user->id)
        ->platform->toBe('android');
});

it('reassigns an existing token to whoever registers it most recently', function () {
    $previousOwner = User::factory()->create();
    $newOwner = User::factory()->create();

    DeviceToken::factory()->create(['token' => 'shared-device-token', 'user_id' => $previousOwner->id]);

    $this->actingAs($newOwner)
        ->postJson('/api/v1/users/me/device-tokens', ['token' => 'shared-device-token', 'platform' => 'ios'])
        ->assertCreated();

    expect(DeviceToken::where('token', 'shared-device-token')->count())->toBe(1)
        ->and(DeviceToken::where('token', 'shared-device-token')->first()->user_id)->toBe($newOwner->id);
});

it('rejects an invalid platform value', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/v1/users/me/device-tokens', ['token' => 'x', 'platform' => 'windows-phone'])
        ->assertStatus(422);
});

it('lets a user delete their own device token', function () {
    $user = User::factory()->create();
    $deviceToken = DeviceToken::factory()->create(['user_id' => $user->id, 'token' => 'to-delete']);

    $this->actingAs($user)
        ->deleteJson('/api/v1/users/me/device-tokens/to-delete')
        ->assertNoContent();

    expect(DeviceToken::find($deviceToken->id))->toBeNull();
});

it('does not let a user delete a token belonging to someone else', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $deviceToken = DeviceToken::factory()->create(['user_id' => $owner->id, 'token' => 'not-yours']);

    $this->actingAs($intruder)
        ->deleteJson('/api/v1/users/me/device-tokens/not-yours')
        ->assertNoContent(); // suppression silencieusement no-op : rien ne correspond à user_id=intruder

    expect(DeviceToken::find($deviceToken->id))->not->toBeNull();
});
