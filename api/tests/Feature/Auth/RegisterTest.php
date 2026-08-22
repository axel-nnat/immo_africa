<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('complète nom et rôle pour un compte fraîchement vérifié', function () {
    $user = User::factory()->create(['role' => null, 'phone_verified_at' => now()]);
    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->postJson('/api/v1/auth/register', [
        'name' => 'Axel Tresor',
        'role' => 'owner',
    ]);

    $response->assertOk()->assertJsonPath('data.role', 'owner');
    expect($user->fresh()->name)->toBe('Axel Tresor');
});

it("rejette le rôle admin à l'inscription publique (Tome II 1.2 : accès strictement interne)", function () {
    $user = User::factory()->create(['role' => null]);
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/register', [
        'name' => 'Test',
        'role' => 'admin',
    ])->assertStatus(422);
});

it('refuse un second appel une fois le rôle déjà choisi', function () {
    $user = User::factory()->create(['role' => 'seeker']);
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/register', [
        'name' => 'Autre nom',
        'role' => 'owner',
    ])->assertStatus(409);
});

it('accepte un mot de passe optionnel', function () {
    $user = User::factory()->create(['role' => null, 'password' => null]);
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/register', [
        'name' => 'Test',
        'role' => 'seeker',
        'password' => 'un-mot-de-passe-solide',
    ])->assertOk();

    expect($user->fresh()->password)->not->toBeNull();
});
