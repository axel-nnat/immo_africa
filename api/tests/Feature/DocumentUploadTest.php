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

it('conserve le recto et le verso quand les deux fichiers portent le même nom', function () {
    $user = User::factory()->create(['role' => 'owner']);
    $token = $user->createToken('test')->plainTextToken;
    $front = UploadedFile::fake()->image('image.jpg', 30, 20);
    $back = UploadedFile::fake()->image('image.jpg', 60, 40);

    $this->withToken($token)->post('/api/v1/users/me/documents', [
        'cni_front' => $front,
        'cni_back' => $back,
    ])->assertOk();

    [$frontPath, $backPath] = $user->fresh()->cni_document_paths;
    expect($frontPath)->not->toBe($backPath)
        ->and(getimagesizefromstring(Storage::disk('local')->get($frontPath))[0])->toBe(30)
        ->and(getimagesizefromstring(Storage::disk('local')->get($backPath))[0])->toBe(60);
});

it('supprime les anciens fichiers quand la CNI est renvoyée', function () {
    $user = User::factory()->create(['role' => 'owner']);
    $token = $user->createToken('test')->plainTextToken;
    $send = fn () => $this->withToken($token)->post('/api/v1/users/me/documents', [
        'cni_front' => UploadedFile::fake()->image('fail.jpg'),
        'cni_back' => UploadedFile::fake()->image('fail.jpg'),
    ])->assertOk();

    $send();
    $send();

    expect(Storage::disk('local')->allFiles("cni/{$user->id}"))
        ->toEqualCanonicalizing($user->fresh()->cni_document_paths);
});

it("n'accorde jamais le badge identité automatiquement hors développement", function (string $environment) {
    $user = User::factory()->create(['role' => 'owner']);
    $token = $user->createToken('test')->plainTextToken;
    $this->app['env'] = $environment;

    $this->withToken($token)->post('/api/v1/users/me/documents', [
        'cni_front' => UploadedFile::fake()->image('front.jpg'),
        'cni_back' => UploadedFile::fake()->image('back.jpg'),
    ])->assertOk();

    expect($user->fresh()->cni_verified_at)->toBeNull()
        ->and($user->fresh()->cni_review_status->value)->toBe('pending_manual_review');
})->with(['production', 'staging']);
