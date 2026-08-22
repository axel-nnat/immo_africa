<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it("affiche le profil de l'utilisateur connecté", function () {
    $user = User::factory()->create(['role' => 'seeker']);
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/users/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);
});

it('marque le profil complet une fois nom, rôle et whatsapp réunis (Tome II 1.3, étape 5)', function () {
    $user = User::factory()->create(['role' => 'seeker', 'name' => 'Test']);
    $token = $user->createToken('test')->plainTextToken;

    expect($user->profile_completed_at)->toBeNull();

    $this->withToken($token)->patchJson('/api/v1/users/me', [
        'whatsapp_number' => '+237677777777',
    ])->assertOk();

    expect($user->fresh()->profile_completed_at)->not->toBeNull();
});

it('ne marque pas le profil complet tant que le whatsapp manque', function () {
    $user = User::factory()->create(['role' => null, 'name' => null]);
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->patchJson('/api/v1/users/me', [
        'name' => 'Test Partiel',
    ])->assertOk();

    expect($user->fresh()->profile_completed_at)->toBeNull();
});

it('rejette un accès sans authentification', function () {
    $this->getJson('/api/v1/users/me')->assertStatus(401);
});
