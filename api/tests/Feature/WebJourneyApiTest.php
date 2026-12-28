<?php

use App\Enums\ListingStatus;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

it('revokes only the token used to log out', function () {
    $user = User::factory()->create();
    $current = $user->createToken('web')->plainTextToken;
    $user->createToken('mobile');

    $this->withToken($current)->postJson('/api/v1/auth/logout')->assertOk();

    expect($user->tokens()->pluck('name')->all())->toBe(['mobile']);
});

it('refuses to log out without a token', function () {
    $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
});

it('shows a shortened owner name and an approximate position to visitors', function () {
    $owner = User::factory()->cniVerified()->create(['name' => 'Mireille Ngo Ndongo']);
    $listing = Listing::factory()->create([
        'owner_id' => $owner->id, 'lat' => 4.0912345, 'lng' => 9.7398765,
    ]);

    $response = $this->getJson("/api/v1/listings/{$listing->id}")
        ->assertOk()
        ->assertJsonPath('data.owner', ['display_name' => 'Mireille N.', 'identity_verified' => true])
        ->assertJsonPath('data.lat', 4.091)
        ->assertJsonPath('data.lng', 9.74);

    expect($response->getContent())->not->toContain('Ndongo')->not->toContain($owner->phone);
});

it('keeps the exact position for the owner', function () {
    $listing = Listing::factory()->create(['lat' => 4.0912345, 'lng' => 9.7398765]);
    Sanctum::actingAs($listing->owner);

    $this->getJson("/api/v1/listings/{$listing->id}")->assertOk()->assertJsonPath('data.lat', '4.0912345');
});

it('names the other participant and the listing in conversations', function () {
    $owner = User::factory()->create(['name' => 'Mireille Ndongo']);
    $seeker = User::factory()->create(['name' => 'Aline']);
    $listing = Listing::factory()->create(['owner_id' => $owner->id, 'title' => 'Studio à Akwa']);
    Conversation::factory()->create([
        'listing_id' => $listing->id,
        'participant_one_id' => $owner->id,
        'participant_two_id' => $seeker->id,
    ]);

    $this->actingAs($seeker)->getJson('/api/v1/conversations')
        ->assertOk()
        ->assertJsonPath('data.0.other_participant.display_name', 'Mireille N.')
        ->assertJsonPath('data.0.listing_title', 'Studio à Akwa');
});

function photoEntry(string $id, int $order): array
{
    return ['id' => $id, 'order' => $order, 'status' => 'processed', 'original_key' => "x/{$id}"];
}

it('lets the owner remove a photo, deletes its files and sends a published listing back to review', function () {
    Storage::fake('r2');
    [$first, $second] = [(string) Str::uuid(), (string) Str::uuid()];
    $listing = Listing::factory()->create(['photo_urls' => [photoEntry($first, 0), photoEntry($second, 1)]]);
    Storage::disk('r2')->put("listings/{$listing->id}/photos/{$first}/medium.jpg", 'a');
    Storage::disk('r2')->put("listings/{$listing->id}/photos/{$second}/medium.jpg", 'b');
    Sanctum::actingAs($listing->owner);

    $this->deleteJson("/api/v1/listings/{$listing->id}/photos/{$first}")
        ->assertOk()
        ->assertJsonCount(1, 'data.photo_urls')
        ->assertJsonPath('data.photo_urls.0.id', $second)
        ->assertJsonPath('data.photo_urls.0.order', 0);

    expect($listing->fresh()->status)->toBe(ListingStatus::PendingModeration);
    Storage::disk('r2')->assertMissing("listings/{$listing->id}/photos/{$first}/medium.jpg");
    Storage::disk('r2')->assertExists("listings/{$listing->id}/photos/{$second}/medium.jpg");
});

it('refuses to remove a photo from someone else’s listing or an unknown photo', function () {
    Storage::fake('r2');
    $id = (string) Str::uuid();
    $listing = Listing::factory()->create(['photo_urls' => [photoEntry($id, 0)]]);

    Sanctum::actingAs(User::factory()->create());
    $this->deleteJson("/api/v1/listings/{$listing->id}/photos/{$id}")->assertForbidden();

    Sanctum::actingAs($listing->owner);
    $this->deleteJson("/api/v1/listings/{$listing->id}/photos/".Str::uuid())->assertNotFound();

    expect($listing->fresh()->photo_urls)->toHaveCount(1);
});

it('creates an administrator from the command line only with a valid number', function () {
    $this->artisan('immoafrica:make-admin', ['phone' => '699'])->assertFailed();
    $this->artisan('immoafrica:make-admin', ['phone' => '+237699000001', '--name' => 'Josnel'])->assertSuccessful();

    expect(User::where('phone', '+237699000001')->first())
        ->role->toBe('admin')->name->toBe('Josnel');
});

it('asks before replacing an existing role', function () {
    $owner = User::factory()->withRole('owner')->create();

    $this->artisan('immoafrica:make-admin', ['phone' => $owner->phone])
        ->expectsConfirmation('Ce compte a déjà le rôle « owner ». Le remplacer ?', 'no')
        ->assertFailed();

    expect($owner->fresh()->role)->toBe('owner');
});
