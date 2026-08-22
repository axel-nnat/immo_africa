<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

it("vérifie automatiquement une CNI quand l'OCR mock réussit", function () {
    $user = User::factory()->create(['role' => 'owner']);
    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->post('/api/v1/users/me/documents', [
        'cni_front' => UploadedFile::fake()->image('front.jpg'),
        'cni_back' => UploadedFile::fake()->image('back.jpg'),
    ]);

    $response->assertOk();
    expect($user->fresh()->cni_verified_at)->not->toBeNull()
        ->and($user->fresh()->cni_review_status->value)->toBe('verified');
});

it("passe en relecture manuelle quand l'OCR mock échoue", function () {
    $user = User::factory()->create(['role' => 'owner']);
    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->post('/api/v1/users/me/documents', [
        'cni_front' => UploadedFile::fake()->image('fail-front.jpg'),
        'cni_back' => UploadedFile::fake()->image('fail-back.jpg'),
    ]);

    $response->assertOk();
    expect($user->fresh()->cni_verified_at)->toBeNull()
        ->and($user->fresh()->cni_review_status->value)->toBe('pending_manual_review');
});

it("rejette un fichier refusé par l'antivirus mock", function () {
    $user = User::factory()->create(['role' => 'owner']);
    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->post('/api/v1/users/me/documents', [
        'cni_front' => UploadedFile::fake()->image('infected-front.jpg'),
        'cni_back' => UploadedFile::fake()->image('back.jpg'),
    ]);

    $response->assertStatus(422);
    expect($user->fresh()->cni_verified_at)->toBeNull();
});

it('rejette un type de fichier non autorisé', function () {
    $user = User::factory()->create(['role' => 'owner']);
    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->post('/api/v1/users/me/documents', [
        'cni_front' => UploadedFile::fake()->create('front.exe', 10),
        'cni_back' => UploadedFile::fake()->image('back.jpg'),
    ]);

    $response->assertStatus(422);
});

it('refuse un nouvel envoi une fois la CNI déjà vérifiée', function () {
    $user = User::factory()->create(['role' => 'owner', 'cni_review_status' => 'verified', 'cni_verified_at' => now()]);
    $token = $user->createToken('test')->plainTextToken;

    $response = $this->withToken($token)->post('/api/v1/users/me/documents', [
        'cni_front' => UploadedFile::fake()->image('front.jpg'),
        'cni_back' => UploadedFile::fake()->image('back.jpg'),
    ]);

    $response->assertStatus(409);
});
