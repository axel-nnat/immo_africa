<?php

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
| Visite virtuelle 360° : une photo panoramique par pièce, et des passages.
*/

beforeEach(function () {
    Storage::fake('r2');
    Storage::fake('local');
});

function tourListing(): array
{
    $admin = User::factory()->create(['role' => 'admin']);
    $listing = Listing::factory()->create(['owner_id' => $admin->id, 'status' => ListingStatus::Published]);
    Sanctum::actingAs($admin);

    return [$admin, $listing];
}

function addRoom(Listing $listing, string $room, int $width = 2400, int $height = 1200): TestResponse
{
    return test()->post("/api/v1/listings/{$listing->id}/panoramas", [
        'room' => $room,
        'panorama' => UploadedFile::fake()->image('piece.jpg', $width, $height),
    ], ['Accept' => 'application/json']);
}

it('ajoute une pièce 360° avec son aperçu, visible sur l’annonce', function () {
    [, $listing] = tourListing();

    addRoom($listing, 'Salon')
        ->assertCreated()
        ->assertJsonPath('data.panoramas.0.room', 'Salon')
        ->assertJsonCount(1, 'data.panoramas');

    $panorama = $listing->fresh()->panoramas[0];
    Storage::disk('r2')->assertExists("listings/{$listing->id}/panoramas/{$panorama['id']}/panorama.jpg");
    Storage::disk('r2')->assertExists("listings/{$listing->id}/panoramas/{$panorama['id']}/preview.jpg");

    auth()->forgetGuards();
    $this->getJson("/api/v1/listings/{$listing->id}")->assertJsonPath('data.panoramas.0.room', 'Salon');
});

it('refuse une photo qui n’est pas au format 360°', function () {
    [, $listing] = tourListing();

    addRoom($listing, 'Salon', 2400, 1600)->assertStatus(422);
    expect($listing->fresh()->panoramas)->toBeNull();
});

it('enregistre l’ordre, les noms, la vue de départ et les passages', function () {
    [, $listing] = tourListing();
    addRoom($listing, 'Salon');
    addRoom($listing, 'Cuisine');
    [$salon, $cuisine] = $listing->fresh()->panoramas;

    $this->putJson("/api/v1/listings/{$listing->id}/panoramas", [
        'panoramas' => [
            ['id' => $cuisine['id'], 'room' => 'Cuisine équipée', 'yaw' => 1.2, 'links' => [['to' => $salon['id'], 'yaw' => 3.1, 'pitch' => -0.2]]],
            ['id' => $salon['id'], 'room' => 'Salon', 'yaw' => 0, 'links' => [
                ['to' => $cuisine['id'], 'yaw' => 0.5, 'pitch' => -0.1],
                ['to' => $salon['id'], 'yaw' => 0.5, 'pitch' => 0], // vers elle-même : ignoré
            ]],
        ],
    ])->assertOk();

    $saved = $listing->fresh()->panoramas;
    expect($saved[0]['room'])->toBe('Cuisine équipée')
        ->and($saved[0]['yaw'])->toBe(1.2)
        ->and($saved[0]['links'][0]['to'])->toBe($salon['id'])
        ->and($saved[1]['links'])->toHaveCount(1);
});

it('refuse une mise à jour qui ne correspond plus aux pièces enregistrées', function () {
    [, $listing] = tourListing();
    addRoom($listing, 'Salon');

    $this->putJson("/api/v1/listings/{$listing->id}/panoramas", [
        'panoramas' => [['id' => 'inconnue', 'room' => 'X', 'yaw' => 0, 'links' => []]],
    ])->assertStatus(409);
});

it('retire une pièce et les passages qui y menaient', function () {
    [, $listing] = tourListing();
    addRoom($listing, 'Salon');
    addRoom($listing, 'Chambre');
    [$salon, $chambre] = $listing->fresh()->panoramas;
    $this->putJson("/api/v1/listings/{$listing->id}/panoramas", [
        'panoramas' => [
            ['id' => $salon['id'], 'room' => 'Salon', 'yaw' => 0, 'links' => [['to' => $chambre['id'], 'yaw' => 1, 'pitch' => 0]]],
            ['id' => $chambre['id'], 'room' => 'Chambre', 'yaw' => 0, 'links' => []],
        ],
    ])->assertOk();

    $this->deleteJson("/api/v1/listings/{$listing->id}/panoramas/{$chambre['id']}")->assertOk();

    $saved = $listing->fresh()->panoramas;
    expect($saved)->toHaveCount(1)->and($saved[0]['links'])->toBe([]);
    Storage::disk('r2')->assertMissing("listings/{$listing->id}/panoramas/{$chambre['id']}/panorama.jpg");
});

it('réserve la visite au propriétaire de l’annonce et à l’équipe', function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create(['owner_id' => $owner->id, 'status' => ListingStatus::Published]);
    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));

    addRoom($listing, 'Salon')->assertForbidden();
});
