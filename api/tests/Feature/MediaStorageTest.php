<?php

use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

// Storage::fake('r2') crée le disque à la volée et masquait son absence de la
// configuration : ces tests vérifient la configuration réelle.
it('construit le disque r2 avec le pilote S3', function () {
    config(['filesystems.disks.r2' => [
        ...config('filesystems.disks.s3'),
        'key' => 'k', 'secret' => 's', 'region' => 'auto', 'bucket' => 'immoafrica',
        'endpoint' => 'https://compte.r2.cloudflarestorage.com', 'url' => 'https://medias.example.com',
    ]]);

    expect(Storage::disk('r2')->url('listings/1/a.jpg'))->toBe('https://medias.example.com/listings/1/a.jpg');
});

it('déclare le disque r2 utilisé par les annonces', function () {
    expect(config('filesystems.disks.r2.driver'))->toBeIn(['s3', 'local'])
        ->and(config('filesystems.disks.r2.throw'))->toBeTrue();
});

it('enregistre des photos homonymes sans en perdre une', function () {
    Storage::fake('local');
    Storage::fake('r2');
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->withoutPhotos()->for($owner, 'owner')->create();
    Sanctum::actingAs($owner);

    $this->postJson("/api/v1/listings/{$listing->id}/photos", [
        'photos' => [
            UploadedFile::fake()->image('image.jpg', 100, 80),
            UploadedFile::fake()->image('image.jpg', 200, 160),
        ],
    ])->assertCreated();

    $widths = array_map(
        fn (array $photo) => getimagesizefromstring(Storage::disk('r2')->get($photo['original_key']))[0],
        $listing->fresh()->photo_urls,
    );
    expect($widths)->toBe([100, 200]);
});

it('autorise le site web local à appeler la modération', function () {
    $this->call('OPTIONS', '/api/v1/admin/moderation/listings', server: [
        'HTTP_ORIGIN' => 'http://localhost:3000',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization',
    ])->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

    $refused = $this->call('OPTIONS', '/api/v1/admin/moderation/listings', server: [
        'HTTP_ORIGIN' => 'https://site-inconnu.example',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
    ]);
    expect($refused->headers->get('Access-Control-Allow-Origin'))->toBeNull();
});
