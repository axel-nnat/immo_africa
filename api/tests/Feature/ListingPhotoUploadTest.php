<?php

use App\Enums\ListingStatus;
use App\Jobs\ProcessListingPhoto;
use App\Jobs\UploadListingVideo;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * @return array{0: User, 1: Listing}
 */
function ownerWithListing(): array
{
    $owner = User::factory()->create(['role' => 'owner']);
    // withoutPhotos() : la factory pose 2 photo_urls par défaut pour les
    // autres suites ; les tests d'upload veulent une annonce vierge pour
    // raisonner sur des comptes exacts (régression déjà corrigée avant le
    // Lot 2C, réappliquée ici car ce fichier réécrit tout le test).
    $listing = Listing::factory()->withoutPhotos()->for($owner, 'owner')->create();

    return [$owner, $listing];
}

function blankPhotoEntry(string $status = 'processed'): array
{
    return [
        'id' => (string) Str::uuid(),
        'order' => 0,
        'status' => $status,
        'original_key' => 'listings/x/photos/x/original.jpg',
        'thumbnail_url' => null,
        'medium_url' => null,
        'large_url' => null,
    ];
}

it('accepte l\'upload de plusieurs photos et crée des entrées en attente', function () {
    Storage::fake('local');
    Storage::fake('r2');
    Queue::fake();
    [$owner, $listing] = ownerWithListing();
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/photos", [
        'photos' => [
            UploadedFile::fake()->image('a.jpg', 800, 600),
            UploadedFile::fake()->image('b.jpg', 800, 600),
        ],
    ]);

    $response->assertCreated();
    $response->assertJsonPath('success', true);

    $listing->refresh();
    expect($listing->status)->toBe(ListingStatus::PendingModeration)
        ->and($listing->moderation_submitted_at)->not->toBeNull();
    expect($listing->photo_urls)->toHaveCount(2);
    expect($listing->photo_urls[0]['status'])->toBe('pending');
    expect($listing->photo_urls[0]['thumbnail_url'])->toBeNull();

    Queue::assertPushed(ProcessListingPhoto::class, 2);
});

it('refuse de dépasser 20 photos au total sur l\'annonce', function () {
    Storage::fake('local');
    Storage::fake('r2');
    Queue::fake();
    [$owner, $listing] = ownerWithListing();
    $listing->update(['photo_urls' => array_fill(0, 19, blankPhotoEntry())]);
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/photos", [
        'photos' => [
            UploadedFile::fake()->image('a.jpg'),
            UploadedFile::fake()->image('b.jpg'),
        ],
    ]);

    $response->assertStatus(422);
    expect($listing->fresh()->photo_urls)->toHaveCount(19);
});

it('refuse l\'upload à un tiers qui n\'est pas propriétaire de l\'annonce', function () {
    Storage::fake('local');
    Storage::fake('r2');
    [, $listing] = ownerWithListing();
    $intruder = User::factory()->create(['role' => 'owner']);
    Sanctum::actingAs($intruder);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/photos", [
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ]);

    $response->assertStatus(403);
});

it('refuse une photo détectée comme infectée par l\'antivirus (mock)', function () {
    Storage::fake('local');
    Storage::fake('r2');
    Queue::fake();
    [$owner, $listing] = ownerWithListing();
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/photos", [
        'photos' => [UploadedFile::fake()->image('infected.jpg')],
    ]);

    $response->assertStatus(422);
    expect($listing->fresh()->photo_urls ?? [])->toBeEmpty();
    Queue::assertNotPushed(ProcessListingPhoto::class);
});

it('ne conserve aucune photo si une seule du lot est infectée (tout ou rien)', function () {
    Storage::fake('local');
    Storage::fake('r2');
    Queue::fake();
    [$owner, $listing] = ownerWithListing();
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/photos", [
        'photos' => [
            UploadedFile::fake()->image('propre.jpg'),
            UploadedFile::fake()->image('infected.jpg'),
        ],
    ]);

    $response->assertStatus(422);
    expect($listing->fresh()->photo_urls ?? [])->toBeEmpty();
});

it('traite une photo en job et génère les 3 variantes sur le disk r2', function () {
    Storage::fake('r2');
    [, $listing] = ownerWithListing();

    $photoId = (string) Str::uuid();
    $originalKey = "listings/{$listing->id}/photos/{$photoId}/original.jpg";
    // Référence explicite conservée : un UploadedFile::fake() anonyme peut
    // être garbage-collecté (et son fichier temp Windows supprimé) entre
    // sa création et la lecture via getPathname() plus loin dans la ligne.
    $fakeFile = UploadedFile::fake()->image('x.jpg', 2000, 1500);
    $bytes = file_get_contents($fakeFile->getPathname());
    Storage::disk('r2')->put($originalKey, $bytes);

    $listing->update([
        'status' => ListingStatus::PendingModeration,
        'photo_urls' => [[
            'id' => $photoId,
            'order' => 0,
            'status' => 'pending',
            'original_key' => $originalKey,
            'thumbnail_url' => null,
            'medium_url' => null,
            'large_url' => null,
        ]],
    ]);

    (new ProcessListingPhoto($listing->id, $photoId, $originalKey))->handle();

    $entry = $listing->fresh()->photo_urls[0];
    expect($entry['status'])->toBe('processed');
    expect($entry['thumbnail_url'])->not->toBeNull();
    expect($entry['medium_url'])->not->toBeNull();
    expect($entry['large_url'])->not->toBeNull();
    expect($listing->fresh()->status)->toBe(ListingStatus::PendingModeration);

    Storage::disk('r2')->assertExists("listings/{$listing->id}/photos/{$photoId}/thumbnail.jpg");
    Storage::disk('r2')->assertExists("listings/{$listing->id}/photos/{$photoId}/medium.jpg");
    Storage::disk('r2')->assertExists("listings/{$listing->id}/photos/{$photoId}/large.jpg");
});

it('les variantes générées respectent les largeurs maximales définies (critère spécifique Étape 2)', function () {
    Storage::fake('r2');
    [, $listing] = ownerWithListing();

    $photoId = (string) Str::uuid();
    $originalKey = "listings/{$listing->id}/photos/{$photoId}/original.jpg";
    $fakeFile = UploadedFile::fake()->image('x.jpg', 2000, 1500);
    $bytes = file_get_contents($fakeFile->getPathname());
    Storage::disk('r2')->put($originalKey, $bytes);

    $listing->update([
        'photo_urls' => [[
            'id' => $photoId, 'order' => 0, 'status' => 'pending', 'original_key' => $originalKey,
            'thumbnail_url' => null, 'medium_url' => null, 'large_url' => null,
        ]],
    ]);

    (new ProcessListingPhoto($listing->id, $photoId, $originalKey))->handle();

    $r2 = Storage::disk('r2');
    $thumbnailPath = $r2->path("listings/{$listing->id}/photos/{$photoId}/thumbnail.jpg");
    $mediumPath = $r2->path("listings/{$listing->id}/photos/{$photoId}/medium.jpg");
    $largePath = $r2->path("listings/{$listing->id}/photos/{$photoId}/large.jpg");

    [$thumbWidth] = getimagesize($thumbnailPath);
    [$mediumWidth] = getimagesize($mediumPath);
    [$largeWidth] = getimagesize($largePath);

    expect($thumbWidth)->toBeLessThanOrEqual(320);
    expect($mediumWidth)->toBeLessThanOrEqual(900);
    expect($largeWidth)->toBeLessThanOrEqual(1600);

    // Poids réellement réduit, pas seulement redimensionné en apparence.
    expect(filesize($thumbnailPath))->toBeLessThan(filesize($largePath));
});

it('marque une photo en échec si l\'original est introuvable sur r2', function () {
    Storage::fake('r2');
    [, $listing] = ownerWithListing();

    $photoId = (string) Str::uuid();
    $originalKey = "listings/{$listing->id}/photos/{$photoId}/original.jpg"; // jamais uploadé

    $listing->update([
        'photo_urls' => [[
            'id' => $photoId,
            'order' => 0,
            'status' => 'pending',
            'original_key' => $originalKey,
            'thumbnail_url' => null,
            'medium_url' => null,
            'large_url' => null,
        ]],
    ]);

    (new ProcessListingPhoto($listing->id, $photoId, $originalKey))->handle();

    expect($listing->fresh()->photo_urls[0]['status'])->toBe('failed');
});

it('accepte l\'upload vidéo et met en file le transfert vers r2', function () {
    Storage::fake('local');
    Queue::fake();
    [$owner, $listing] = ownerWithListing();
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/video", [
        'video' => UploadedFile::fake()->create('clip.mp4', 5000, 'video/mp4'),
    ]);

    $response->assertStatus(202);
    expect($listing->fresh()->status)->toBe(ListingStatus::PendingModeration)
        ->and($listing->fresh()->moderation_submitted_at)->not->toBeNull();
    Queue::assertPushed(UploadListingVideo::class, 1);
});

it('refuse une vidéo au-delà de 50 Mo', function () {
    Storage::fake('local');
    [$owner, $listing] = ownerWithListing();
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/video", [
        'video' => UploadedFile::fake()->create('trop-gros.mp4', 60000, 'video/mp4'),
    ]);

    $response->assertStatus(422);
});

it('refuse une vidéo détectée comme infectée par l\'antivirus (mock)', function () {
    Storage::fake('local');
    Queue::fake();
    [$owner, $listing] = ownerWithListing();
    Sanctum::actingAs($owner);

    $response = $this->postJson("/api/v1/listings/{$listing->id}/video", [
        'video' => UploadedFile::fake()->create('infected.mp4', 5000, 'video/mp4'),
    ]);

    $response->assertStatus(422);
    Queue::assertNotPushed(UploadListingVideo::class);
});

it('ne change pas le statut de modération lorsqu’un job vidéo se termine', function (): void {
    Storage::fake('local');
    Storage::fake('r2');
    $listing = Listing::factory()->create([
        'status' => ListingStatus::PendingModeration,
        'video_processing_status' => 'pending',
    ]);
    $tempPath = 'tmp/listing-videos/completed.mp4';
    Storage::disk('local')->put($tempPath, 'video-bytes');

    (new UploadListingVideo($listing->id, $tempPath, "listings/{$listing->id}/video.mp4"))->handle();

    expect($listing->fresh()->status)->toBe(ListingStatus::PendingModeration)
        ->and($listing->fresh()->video_processing_status)->toBe('processed');
});

it('marque une vidéo en échec si son fichier temporaire a disparu', function (): void {
    Storage::fake('local');
    Storage::fake('r2');
    $listing = Listing::factory()->create([
        'status' => ListingStatus::PendingModeration,
        'video_processing_status' => 'pending',
    ]);

    (new UploadListingVideo($listing->id, 'tmp/listing-videos/missing.mp4', "listings/{$listing->id}/video.mp4"))->handle();

    expect($listing->fresh()->status)->toBe(ListingStatus::PendingModeration)
        ->and($listing->fresh()->video_processing_status)->toBe('failed');
});
