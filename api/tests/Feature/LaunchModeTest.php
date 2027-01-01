<?php

use App\Enums\ListingStatus;
use App\Models\ContactRequest;
use App\Models\Listing;
use App\Models\User;
use App\Services\Listings\ListingModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/*
| Phase de lancement : connexion de l'administrateur par mot de passe,
| demandes « Être rappelé » des visiteurs, publication par l'équipe.
*/

function launchAdmin(string $password = 'un-mot-de-passe-solide'): User
{
    return User::factory()->create([
        'phone' => '+237690000099',
        'role' => 'admin',
        'password' => $password,
        'phone_verified_at' => now(),
    ]);
}

it("connecte l'administrateur avec le bon mot de passe", function () {
    launchAdmin();

    $this->postJson('/api/v1/auth/admin-login', [
        'phone' => '+237690000099',
        'password' => 'un-mot-de-passe-solide',
    ])->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.role', 'admin')
        ->assertJsonStructure(['data' => ['token']]);
});

it('refuse un mauvais mot de passe avec un message neutre', function () {
    launchAdmin();

    $this->postJson('/api/v1/auth/admin-login', [
        'phone' => '+237690000099',
        'password' => 'pas-le-bon',
    ])->assertStatus(422)
        ->assertJsonPath('message', 'Numéro ou mot de passe incorrect.');
});

it("refuse la connexion par mot de passe d'un compte qui n'est pas admin", function () {
    User::factory()->create([
        'phone' => '+237690000098',
        'role' => 'owner',
        'password' => 'un-mot-de-passe-solide',
    ]);

    $this->postJson('/api/v1/auth/admin-login', [
        'phone' => '+237690000098',
        'password' => 'un-mot-de-passe-solide',
    ])->assertStatus(422)
        ->assertJsonPath('message', 'Numéro ou mot de passe incorrect.');
});

it("refuse un administrateur qui n'a pas encore de mot de passe", function () {
    User::factory()->create(['phone' => '+237690000097', 'role' => 'admin', 'password' => null]);

    $this->postJson('/api/v1/auth/admin-login', [
        'phone' => '+237690000097',
        'password' => '',
    ])->assertStatus(422);

    $this->postJson('/api/v1/auth/admin-login', [
        'phone' => '+237690000097',
        'password' => 'nimporte-quoi',
    ])->assertStatus(422)
        ->assertJsonPath('message', 'Numéro ou mot de passe incorrect.');
});

it('bloque les essais répétés de mot de passe', function () {
    launchAdmin();

    foreach (range(1, 5) as $ignored) {
        $this->postJson('/api/v1/auth/admin-login', ['phone' => '+237690000099', 'password' => 'faux'])
            ->assertStatus(422);
    }

    $this->postJson('/api/v1/auth/admin-login', ['phone' => '+237690000099', 'password' => 'un-mot-de-passe-solide'])
        ->assertStatus(429);
});

it('enregistre une demande « Être rappelé » sans compte, rattachée à une annonce publiée', function () {
    $listing = Listing::factory()->create(['status' => ListingStatus::Published->value]);

    $this->postJson('/api/v1/contact-requests', [
        'name' => '  Awa  ',
        'phone' => '+237690000011',
        'message' => 'Je veux visiter samedi.',
        'listing_id' => $listing->id,
    ])->assertCreated()->assertJsonPath('success', true);

    $saved = ContactRequest::sole();
    expect($saved->name)->toBe('Awa')
        ->and($saved->listing_id)->toBe($listing->id)
        ->and($saved->handled_at)->toBeNull();
});

it("ne rattache pas une demande à une annonce qui n'est pas publiée", function () {
    $draft = Listing::factory()->draft()->create();

    $this->postJson('/api/v1/contact-requests', [
        'name' => 'Awa',
        'phone' => '+237690000011',
        'listing_id' => $draft->id,
    ])->assertCreated();

    expect(ContactRequest::sole()->listing_id)->toBeNull();
});

it('refuse un numéro mal formé et le piège à robots rempli', function () {
    $this->postJson('/api/v1/contact-requests', ['name' => 'Awa', 'phone' => '690000011'])
        ->assertStatus(422);

    $this->postJson('/api/v1/contact-requests', [
        'name' => 'Robot',
        'phone' => '+237690000011',
        'website' => 'https://spam.example',
    ])->assertStatus(422);

    expect(ContactRequest::count())->toBe(0);
});

it("réserve la liste des demandes à l'administrateur et permet de les suivre jusqu'à la location", function () {
    $request = ContactRequest::create(['name' => 'Awa', 'phone' => '+237690000011']);

    $this->getJson('/api/v1/admin/contact-requests')->assertUnauthorized();

    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));
    $this->getJson('/api/v1/admin/contact-requests')->assertForbidden();

    Sanctum::actingAs(launchAdmin());
    $this->getJson('/api/v1/admin/contact-requests')
        ->assertOk()
        ->assertJsonPath('data.meta.total', 1)
        ->assertJsonPath('data.items.0.phone', '+237690000011');

    // « Traitée » = rappelée : la demande reste à suivre jusqu'à « Loué » ou « Pas intéressé ».
    $this->postJson("/api/v1/admin/contact-requests/{$request->id}/handled")->assertOk();
    expect($request->fresh()->handled_at)->not->toBeNull()
        ->and($request->fresh()->status)->toBe('called');

    $this->putJson("/api/v1/admin/contact-requests/{$request->id}", ['status' => 'won'])->assertOk();
    $this->getJson('/api/v1/admin/contact-requests')->assertJsonPath('data.meta.total', 0);
    $this->getJson('/api/v1/admin/contact-requests?status=closed')->assertJsonPath('data.meta.total', 1);
    $this->getJson('/api/v1/admin/contact-requests?status=all')->assertJsonPath('data.meta.total', 1);
});

it("laisse l'administrateur publier des annonces sans limite gratuite", function () {
    $admin = launchAdmin();
    Listing::factory()->count(3)->create(['owner_id' => $admin->id, 'status' => ListingStatus::Published->value]);

    Sanctum::actingAs($admin);

    $this->postJson('/api/v1/listings', [
        'usage_class' => 'residential',
        'property_type' => 'studio',
        'price_period' => 'month',
        'title' => 'Studio meublé à Bonamoussadi',
        'price' => 85000,
        'city' => 'Douala',
        'neighborhood' => 'Bonamoussadi',
        'lat' => 4.0669,
        'lng' => 9.7370,
    ])->assertCreated()->assertJsonPath('data.status', ListingStatus::Draft->value);
});

it("met en ligne directement l'annonce soumise par l'administrateur", function () {
    $admin = launchAdmin();
    $listing = Listing::factory()->draft()->withoutPhotos()->create(['owner_id' => $admin->id]);

    Sanctum::actingAs($admin);
    $this->postJson("/api/v1/listings/{$listing->id}/submit")
        ->assertOk()
        ->assertJsonPath('message', 'Annonce publiée.')
        ->assertJsonPath('data.status', ListingStatus::Published->value);

    expect($listing->fresh()->published_at)->not->toBeNull();
});

it("attend la fin du traitement des photos avant de publier l'annonce de l'administrateur", function () {
    $admin = launchAdmin();
    $listing = Listing::factory()->draft()->create([
        'owner_id' => $admin->id,
        'photo_urls' => [['id' => 'p1', 'status' => 'pending']],
    ]);

    Sanctum::actingAs($admin);
    $this->postJson("/api/v1/listings/{$listing->id}/submit")
        ->assertOk()
        ->assertJsonPath('data.status', ListingStatus::PendingModeration->value);

    $listing->forceFill(['photo_urls' => [['id' => 'p1', 'status' => 'processed']]])->save();
    app(ListingModerationService::class)->publishIfTeamListing($listing);

    expect($listing->fresh()->status)->toBe(ListingStatus::Published);
});

it('garde la modération pour les annonces des propriétaires', function () {
    $owner = User::factory()->create(['role' => 'owner', 'phone_verified_at' => now()]);
    $listing = Listing::factory()->draft()->withoutPhotos()->create(['owner_id' => $owner->id]);

    Sanctum::actingAs($owner);
    $this->postJson("/api/v1/listings/{$listing->id}/submit")
        ->assertOk()
        ->assertJsonPath('data.status', ListingStatus::PendingModeration->value);
});

it("ne renvoie pas en modération une annonce de l'administrateur qu'il modifie", function () {
    $admin = launchAdmin();
    $listing = Listing::factory()->create(['owner_id' => $admin->id, 'status' => ListingStatus::Published->value, 'published_at' => now()]);

    Sanctum::actingAs($admin);
    $this->putJson("/api/v1/listings/{$listing->id}", ['title' => 'Studio rénové à Bonamoussadi'])->assertOk();

    expect($listing->fresh()->status)->toBe(ListingStatus::Published);
});

it("retient l'adresse du visiteur transmise par le relais seulement avec la bonne clé", function () {
    config(['immoafrica.relay_key' => 'cle-du-relais']);
    Route::middleware('api')->get('/api/v1/_test-ip', fn (Request $request) => ['ip' => $request->ip()]);

    $this->getJson('/api/v1/_test-ip', ['X-Immo-Client-IP' => '41.202.207.10', 'X-Immo-Proxy-Key' => 'cle-du-relais'])
        ->assertJsonPath('ip', '41.202.207.10');

    $this->getJson('/api/v1/_test-ip', ['X-Immo-Client-IP' => '41.202.207.10', 'X-Immo-Proxy-Key' => 'mauvaise-cle'])
        ->assertJsonPath('ip', '127.0.0.1');

    $this->getJson('/api/v1/_test-ip', ['X-Immo-Client-IP' => 'pas-une-adresse', 'X-Immo-Proxy-Key' => 'cle-du-relais'])
        ->assertJsonPath('ip', '127.0.0.1');
});

it("ignore l'en-tête du relais tant qu'aucune clé n'est configurée", function () {
    config(['immoafrica.relay_key' => '']);
    Route::middleware('api')->get('/api/v1/_test-ip', fn (Request $request) => ['ip' => $request->ip()]);

    $this->getJson('/api/v1/_test-ip', ['X-Immo-Client-IP' => '41.202.207.10', 'X-Immo-Proxy-Key' => ''])
        ->assertJsonPath('ip', '127.0.0.1');
});

it('permet de supprimer une annonce publiée : elle disparaît du site', function () {
    $admin = launchAdmin();
    $listing = Listing::factory()->create(['owner_id' => $admin->id, 'status' => ListingStatus::Published]);
    Sanctum::actingAs($admin);

    $this->deleteJson("/api/v1/listings/{$listing->id}")->assertOk();

    expect(Listing::find($listing->id))->toBeNull();
    $this->getJson("/api/v1/listings/{$listing->id}")->assertNotFound();
});

it("laisse un autre membre de l'équipe supprimer l'annonce, mais pas un propriétaire étranger", function () {
    $owner = User::factory()->create(['role' => 'owner']);
    $listing = Listing::factory()->create(['owner_id' => $owner->id, 'status' => ListingStatus::Published]);

    Sanctum::actingAs(User::factory()->create(['role' => 'owner']));
    $this->deleteJson("/api/v1/listings/{$listing->id}")->assertForbidden();

    Sanctum::actingAs(launchAdmin());
    $this->deleteJson("/api/v1/listings/{$listing->id}")->assertOk();
});
